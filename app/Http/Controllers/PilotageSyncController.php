<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PilotageSyncController extends Controller
{
    /**
     * Strictly Read-Only endpoint for unidirectional sync (adrin.store -> ADRIN PILOTAGE).
     * Protected by Bearer token (PILOTAGE_API_TOKEN) and rate limiting.
     */
    public function orders(Request $request): JsonResponse
    {
        $expectedToken = trim((string) config('services.pilotage.api_token', ''));
        if ($expectedToken === '') {
            return response()->json(['message' => 'Pilotage Read-Only API non configurée.'], 503);
        }

        $providedToken = trim((string) $request->bearerToken());
        if ($providedToken === '' || ! hash_equals($expectedToken, $providedToken)) {
            return response()->json(['message' => 'Non autorisé.'], 401);
        }

        $perPage = min(100, max(1, (int) $request->query('per_page', 50)));
        $updatedSince = $request->query('updated_since');

        $query = Order::with(['items.product', 'items.variant.color'])
            ->when(filled($updatedSince), fn ($q) => $q->where('updated_at', '>=', $updatedSince))
            ->orderBy('updated_at', 'asc');

        $paginated = $query->paginate($perPage);

        $data = collect($paginated->items())->map(function (Order $order): array {
            $statusMap = [
                'nouvelle' => 'recue',
                'a_confirmer' => 'a_confirmer',
                'confirmee' => 'confirmee',
                'en_preparation' => 'en_preparation',
                'expediee' => 'expediee',
                'livree' => 'livree',
                'annulee' => 'annulee',
                'retournee' => 'retournee',
            ];

            return [
                'external_order_id' => (string) $order->id,
                'order_number' => $order->reference,
                'ordered_at' => $order->created_at?->toIso8601String(),
                'customer_name' => $order->customer_name,
                'customer_phone' => $order->customer_phone,
                'city' => $order->city,
                'address' => $order->address,
                'subtotal' => (float) $order->subtotal,
                'discount_amount' => (float) $order->discount_amount,
                'shipping_charged' => (float) $order->shipping_fee,
                'total_amount' => (float) $order->total,
                'commercial_status' => $statusMap[$order->status] ?? 'recue',
                'carrier_name' => $order->carrier_name ?? null,
                'tracking_number' => $order->tracking_number ?? null,
                'marketing_source' => $order->order_type ?? 'web_cod',
                'updated_at' => $order->updated_at?->toIso8601String(),
                'items' => $order->items->map(fn ($item) => [
                    'product_name' => $item->product_name,
                    'sku' => $item->sku ?: $item->variant?->sku,
                    'size' => null,
                    'color' => $item->color_name ?: $item->variant?->color?->name_fr,
                    'quantity' => (int) $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                    'line_total' => (float) $item->line_total,
                ])->values()->all(),
            ];
        })->values()->all();

        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'total' => $paginated->total(),
                'synced_at' => now()->toIso8601String(),
            ],
        ]);
    }
}
