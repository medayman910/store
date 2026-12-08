<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\StoreSetting;
use App\Services\OrderDocumentService;
use Illuminate\Http\Request;

class OrderDocumentController extends Controller
{
    public function single(Order $order, string $type, OrderDocumentService $service)
    {
        $order->load(['items.product', 'items.variant.color']);
        $doc = $service->issueOrReprint($order, $type);
        $settings = StoreSetting::allAsMap();

        return view('admin.print.document', [
            'mode' => 'single',
            'type' => $type,
            'records' => [[
                'order' => $order,
                'document' => $doc,
                'barcodeSvg' => $service->renderBarcodeSvg($order->reference),
            ]],
            'settings' => $settings,
        ]);
    }

    public function bulk(Request $request, OrderDocumentService $service)
    {
        $type = (string) $request->query('type', 'shipping_label');
        $rawIds = (string) $request->query('ids', '');
        $ids = collect(explode(',', $rawIds))
            ->map(fn ($v) => (int) trim($v))
            ->filter()
            ->unique()
            ->values();

        $orders = Order::with(['items.product', 'items.variant.color'])
            ->whereIn('id', $ids)
            ->orderByDesc('created_at')
            ->get();

        abort_if($orders->isEmpty(), 404, 'Aucune commande sélectionnée.');

        $settings = StoreSetting::allAsMap();

        if ($type === 'manifest') {
            return view('admin.print.document', [
                'mode' => 'manifest',
                'type' => 'manifest',
                'manifestNumber' => 'MAN-' . now()->format('Ymd-Hi'),
                'orders' => $orders,
                'barcodeSvg' => $service->renderBarcodeSvg('MAN-' . now()->format('Ymd')),
                'settings' => $settings,
            ]);
        }

        $records = $orders->map(function (Order $order) use ($type, $service) {
            return [
                'order' => $order,
                'document' => $service->issueOrReprint($order, $type),
                'barcodeSvg' => $service->renderBarcodeSvg($order->reference),
            ];
        })->all();

        return view('admin.print.document', [
            'mode' => 'bulk',
            'type' => $type,
            'records' => $records,
            'settings' => $settings,
        ]);
    }
}
