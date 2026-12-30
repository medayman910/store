<?php

namespace App\Http\Controllers;

use App\Models\AbandonedCheckout;
use App\Models\Customer;
use App\Models\DiscountCode;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PageVisit;
use App\Models\ProductBundle;
use App\Models\ProductVariant;
use App\Models\ShippingZone;
use App\Services\CartService;
use App\Services\OrderNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CartController extends Controller
{
    public function __construct(
        private readonly CartService $cart,
        private readonly OrderNotificationService $notifier,
    ) {}

    public function csrfToken(): JsonResponse
    {
        return response()
            ->json(['token' => csrf_token()])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('X-LiteSpeed-Cache-Control', 'no-cache');
    }

    public function index(): JsonResponse
    {
        return response()->json($this->cart->summary());
    }

    public function add(Request $request): JsonResponse
    {
        $data = $request->validate([
            'variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:10'],
        ]);

        try {
            $summary = $this->cart->add($data['variant_id'], $data['quantity'] ?? 1);
            $variant = ProductVariant::with('product')->find($data['variant_id']);

            $visitData = [
                'session_id' => $request->session()->getId(),
                'path' => '/cart/add',
                'route_name' => 'cart.add',
                'product_id' => $variant?->product_id,
                'event_type' => 'add_to_cart',
                'device_type' => str_contains(strtolower((string) $request->userAgent()), 'mobile') ? 'mobile' : 'desktop',
                'created_at' => now(),
            ];
            defer(static fn () => PageVisit::create($visitData))->name('track-add-to-cart');

            if ($variant?->product) {
                app(\App\Services\MetaConversionsService::class)->deferEvent(
                    eventName: 'AddToCart',
                    eventId: trim((string) $request->input('event_id', '')) ?: ('atc_' . \Illuminate\Support\Str::uuid()->toString()),
                    customData: [
                        'content_ids' => [$variant->sku ?: $variant->product->slug],
                        'content_name' => $variant->product->name_fr,
                        'content_type' => 'product',
                        'value' => round((float) $variant->effective_price * (int) ($data['quantity'] ?? 1), 2),
                    ],
                    request: $request
                );
            }

            return response()->json(['ok' => true, 'summary' => $summary]);
        } catch (\RuntimeException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'variant_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:0', 'max:20'],
        ]);

        return response()->json(['ok' => true, 'summary' => $this->cart->update($data['variant_id'], $data['quantity'])]);
    }

    public function remove(Request $request): JsonResponse
    {
        $data = $request->validate([
            'variant_id' => ['required', 'integer'],
        ]);

        return response()->json(['ok' => true, 'summary' => $this->cart->remove($data['variant_id'])]);
    }

    public function applyPromo(Request $request): JsonResponse
    {
        $result = $this->cart->applyPromo($request->input('code'));
        return response()->json($result, $result['valid'] ? 200 : 422);
    }

    public function shippingEstimate(Request $request): JsonResponse
    {
        return response()->json(ShippingZone::resolveForCity($request->query('city')));
    }

    public function trackEvent(Request $request): JsonResponse
    {
        $type = in_array($request->input('event_type'), ['initiate_checkout', 'add_to_cart'], true)
            ? $request->input('event_type')
            : 'initiate_checkout';

        $visitData = [
            'session_id' => $request->session()->getId(),
            'path' => '/' . ltrim((string) $request->input('path', 'checkout'), '/'),
            'route_name' => $type,
            'product_id' => $request->integer('product_id') ?: null,
            'event_type' => $type,
            'device_type' => str_contains(strtolower((string) $request->userAgent()), 'mobile') ? 'mobile' : 'desktop',
            'created_at' => now(),
        ];
        defer(static fn () => PageVisit::create($visitData))->name('track-store-event');

        if ($type === 'initiate_checkout') {
            app(\App\Services\MetaConversionsService::class)->deferEvent(
                eventName: 'InitiateCheckout',
                eventId: trim((string) $request->input('event_id', '')) ?: ('ic_' . \Illuminate\Support\Str::uuid()->toString()),
                customData: [
                    'value' => round((float) $request->input('value', 0), 2),
                    'content_type' => 'product',
                ],
                request: $request
            );
        }

        return response()->json(['ok' => true]);
    }

    public function saveCheckoutDraft(Request $request): JsonResponse
    {
        $data = $request->validate([
            'customer_name' => ['nullable', 'string', 'max:120'],
            'customer_phone' => ['required', 'string', 'max:40'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
            'source_url' => ['nullable', 'string', 'max:255'],
            'direct_variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'direct_quantity' => ['nullable', 'integer', 'min:1', 'max:10'],
            'bundle_id' => ['nullable', 'integer', 'exists:product_bundles,id'],
            'bundle_variant_ids' => ['nullable', 'array', 'min:2', 'max:3'],
            'bundle_variant_ids.*' => ['integer', 'exists:product_variants,id'],
        ]);

        $normPhone = AbandonedCheckout::normalizePhone((string) $data['customer_phone']);
        if (strlen($normPhone) < 8) {
            return response()->json(['ok' => true, 'saved' => false]);
        }

        // Skip if this customer just placed a real order in the last 10 minutes
        $antiFake = app(\App\Services\OrderAntiFakeService::class);
        if ($antiFake->findRecentDuplicate($data['customer_phone'], 10)) {
            return response()->json(['ok' => true, 'saved' => false]);
        }

        $items = [];
        $subtotal = 0.0;
        $discount = 0.0;

        if (! empty($data['bundle_id']) && ! empty($data['bundle_variant_ids'])) {
            $bundle = ProductBundle::with(['products' => fn ($q) => $q->where('is_active', true)])
                ->where('is_active', true)
                ->find($data['bundle_id']);
            if ($bundle) {
                $variants = ProductVariant::with(['product', 'color'])
                    ->whereIn('id', $data['bundle_variant_ids'])
                    ->where('is_active', true)
                    ->get();
                $pricing = $bundle->calculateServerPricing($variants);
                $subtotal = $pricing['subtotal'];
                $discount = $pricing['discount_amount'];
                foreach ($variants as $v) {
                    if (! $v->product) {
                        continue;
                    }
                    $items[] = [
                        'variant_id' => $v->id,
                        'product_id' => $v->product_id,
                        'name' => $v->product->name_fr,
                        'color' => $v->color?->name_fr,
                        'sku' => $v->sku,
                        'price' => (float) $v->effective_price,
                        'quantity' => 1,
                    ];
                }
            }
        } elseif (! empty($data['direct_variant_id'])) {
            $variant = ProductVariant::with(['product', 'color'])->find($data['direct_variant_id']);
            if ($variant && $variant->product) {
                $qty = max(1, (int) ($data['direct_quantity'] ?? 1));
                $price = (float) $variant->effective_price;
                $subtotal = $price * $qty;
                $discount = \App\Services\BundleOffer::discountForProduct($variant->product, $subtotal, $qty);
                $items[] = [
                    'variant_id' => $variant->id,
                    'product_id' => $variant->product_id,
                    'name' => $variant->product->name_fr,
                    'color' => $variant->color?->name_fr,
                    'sku' => $variant->sku,
                    'price' => $price,
                    'quantity' => $qty,
                ];
            }
        } else {
            $summary = $this->cart->summary();
            foreach ($summary['items'] ?? [] as $ci) {
                $items[] = [
                    'variant_id' => $ci['variant_id'] ?? null,
                    'product_id' => $ci['product_id'] ?? null,
                    'name' => $ci['name'] ?? 'Pièce ADRIN',
                    'color' => $ci['color'] ?? null,
                    'sku' => $ci['sku'] ?? null,
                    'price' => (float) ($ci['price'] ?? 0),
                    'quantity' => (int) ($ci['quantity'] ?? 1),
                ];
            }
            $subtotal = (float) ($summary['subtotal'] ?? 0);
            $discount = (float) ($summary['discount_amount'] ?? 0);
        }

        $shipping = ShippingZone::resolveForCity($data['city'] ?? null);
        $estimatedTotal = max(0, $subtotal - $discount) + (float) ($shipping['fee'] ?? 0);

        $summaryParts = array_map(function (array $it): string {
            $label = $it['name'];
            if (! empty($it['color'])) {
                $label .= " ({$it['color']})";
            }
            return "{$label} × {$it['quantity']}";
        }, array_slice($items, 0, 2));
        $primarySummary = implode(' + ', $summaryParts);
        if (count($items) > 2) {
            $primarySummary .= ' (+' . (count($items) - 2) . ')';
        }

        $sessionId = $request->session()->getId();
        $existing = AbandonedCheckout::query()
            ->whereIn('status', ['abandoned', 'contacted'])
            ->whereNull('converted_order_id')
            ->where('created_at', '>=', now()->subHours(24))
            ->where(function ($q) use ($sessionId, $normPhone) {
                $q->where('session_id', $sessionId)
                    ->orWhere('normalized_phone', $normPhone);
            })
            ->latest('id')
            ->first();

        $attrs = [
            'session_id' => $sessionId,
            'customer_name' => filled($data['customer_name'] ?? null) ? trim((string) $data['customer_name']) : ($existing?->customer_name),
            'customer_phone' => trim((string) $data['customer_phone']),
            'normalized_phone' => $normPhone,
            'city' => filled($data['city'] ?? null) ? trim((string) $data['city']) : ($existing?->city),
            'address' => filled($data['address'] ?? null) ? trim((string) $data['address']) : ($existing?->address),
            'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : ($existing?->notes),
            'locale' => app()->getLocale(),
            'items_json' => $items !== [] ? $items : ($existing?->items_json ?? []),
            'primary_item_summary' => $primarySummary !== '' ? $primarySummary : ($existing?->primary_item_summary),
            'estimated_total' => $estimatedTotal > 0 ? $estimatedTotal : ($existing?->estimated_total ?? 0),
            'source_url' => filled($data['source_url'] ?? null) ? substr((string) $data['source_url'], 0, 255) : ($existing?->source_url),
            'source_ip' => $request->ip(),
            'last_activity_at' => now(),
        ];

        if ($existing) {
            $existing->update($attrs);
            $draftId = $existing->id;
        } else {
            $draft = AbandonedCheckout::create(array_merge($attrs, ['status' => 'abandoned']));
            $draftId = $draft->id;
        }

        return response()->json(['ok' => true, 'saved' => true, 'draft_id' => $draftId]);
    }

    public function placeCodOrder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'min:2', 'max:120'],
            'customer_phone' => ['required', 'string', 'min:8', 'max:30'],
            'city' => ['required', 'string', 'min:2', 'max:100'],
            'address' => ['required', 'string', 'min:4', 'max:300'],
            'notes' => ['nullable', 'string', 'max:500'],
            'direct_variant_id' => ['nullable', 'integer', 'exists:product_variants,id'],
            'direct_quantity' => ['nullable', 'integer', 'min:1', 'max:10'],
            'bundle_id' => ['nullable', 'integer', 'exists:product_bundles,id'],
            'bundle_variant_ids' => ['nullable', 'array', 'min:2', 'max:3'],
            'bundle_variant_ids.*' => ['integer', 'exists:product_variants,id'],
        ]);

        // Anti-Fake COD Protection: Blacklist + Phone Integrity + Anti-Duplicate + Risk Assessment
        $antiFake = app(\App\Services\OrderAntiFakeService::class);
        if ($antiFake->checkBlacklist($data['customer_phone'], $request->ip())) {
            return response()->json([
                'ok' => false,
                'message' => app()->getLocale() === 'ar'
                    ? 'تعذر تسجيل الطلب حالياً. يرجى التواصل مع خدمة الزبناء عبر واتساب.'
                    : 'Impossible de valider votre commande en ligne. Veuillez contacter notre conciergerie WhatsApp.',
            ], 422);
        }

        if ($phoneError = $antiFake->validatePhoneIntegrity($data['customer_phone'])) {
            return response()->json(['ok' => false, 'message' => $phoneError], 422);
        }

        if ($dup = $antiFake->findRecentDuplicate($data['customer_phone'], 10)) {
            return response()->json([
                'ok' => false,
                'message' => app()->getLocale() === 'ar'
                    ? "تم تسجيل طلبك بالفعل برقم {$dup->reference}. سنتواصل معك قريباً لتأكيده."
                    : "Votre commande ({$dup->reference}) a déjà été enregistrée il y a quelques instants. Notre équipe vous contactera rapidement.",
            ], 422);
        }

        $risk = $antiFake->assessOrderRisk($data['customer_phone'], $data['address'], $request->ip());

        $orderItemsPayload = [];
        $isBundle = ! empty($data['bundle_id']);
        $isDirect = $isBundle || ! empty($data['direct_variant_id']);

        if ($isBundle) {
            $bundle = ProductBundle::with(['products' => fn ($q) => $q->where('is_active', true)])
                ->where('is_active', true)
                ->find($data['bundle_id']);

            if (! $bundle || $bundle->products->count() < 2) {
                return response()->json(['ok' => false, 'message' => 'Ce pack n’est plus disponible.'], 422);
            }

            $variantIds = array_values(array_unique(array_map('intval', $data['bundle_variant_ids'] ?? [])));
            $variants = ProductVariant::with(['product', 'color'])
                ->whereIn('id', $variantIds)
                ->where('is_active', true)
                ->get();

            $expectedProductIds = $bundle->products->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
            $actualProductIds = $variants->pluck('product_id')->map(fn ($id) => (int) $id)->sort()->values()->all();

            if ($variants->count() !== count($expectedProductIds) || $actualProductIds !== $expectedProductIds) {
                return response()->json(['ok' => false, 'message' => 'Veuillez sélectionner une teinte valide pour chaque pièce du pack.'], 422);
            }

            // Preserve bundle display order
            $variantsByProduct = $variants->keyBy('product_id');
            $orderedVariants = $bundle->products
                ->map(fn ($p) => $variantsByProduct->get($p->id))
                ->filter()
                ->values();

            foreach ($orderedVariants as $v) {
                $canPreorder = (bool) ($v->product?->allow_preorder);
                if ($v->stock_quantity < 1 && ! $canPreorder) {
                    return response()->json(['ok' => false, 'message' => "Rupture de stock pour {$v->product->name_fr}."], 422);
                }
                $orderItemsPayload[] = [
                    'variant' => $v,
                    'quantity' => 1,
                    'is_preorder' => $v->stock_quantity < 1,
                ];
            }

            $pricing = $bundle->calculateServerPricing($orderedVariants);
            $subtotal = $pricing['subtotal'];
            $discountAmount = $pricing['discount_amount'];
            $discountCode = $pricing['discount_code'];
        } elseif (! empty($data['direct_variant_id'])) {
            $variant = ProductVariant::with(['product', 'color'])->findOrFail($data['direct_variant_id']);
            $qty = max(1, (int) ($data['direct_quantity'] ?? 1));
            $canPreorder = (bool) ($variant->product?->allow_preorder);
            if ($variant->stock_quantity < $qty && ! $canPreorder) {
                return response()->json(['ok' => false, 'message' => 'Rupture de stock pour cette teinte.'], 422);
            }
            $orderItemsPayload[] = [
                'variant' => $variant,
                'quantity' => $qty,
                'is_preorder' => $variant->stock_quantity < $qty,
            ];
            $subtotal = $variant->effective_price * $qty;
            $discountAmount = \App\Services\BundleOffer::discountForProduct($variant->product, (float) $subtotal, $qty);
            $discountCode = $discountAmount > 0 ? \App\Services\BundleOffer::LABEL : null;
        } else {
            $summary = $this->cart->summary();
            if (empty($summary['items'])) {
                return response()->json(['ok' => false, 'message' => 'Votre panier est vide.'], 422);
            }
            foreach ($summary['items'] as $ci) {
                $variant = ProductVariant::with(['product', 'color'])->find($ci['variant_id']);
                $canPreorder = (bool) ($variant?->product?->allow_preorder);
                if (! $variant || ($variant->stock_quantity < $ci['quantity'] && ! $canPreorder)) {
                    return response()->json(['ok' => false, 'message' => "Rupture de stock pour {$ci['name']}."], 422);
                }
                $orderItemsPayload[] = [
                    'variant' => $variant,
                    'quantity' => $ci['quantity'],
                    'is_preorder' => $variant->stock_quantity < $ci['quantity'],
                ];
            }
            $subtotal = $summary['subtotal'];
            $discountCode = $summary['discount_code'];
            $discountAmount = $summary['discount_amount'];
        }

        $shipping = ShippingZone::resolveForCity($data['city']);
        $shippingFee = (float) $shipping['fee'];
        $total = max(0, $subtotal - $discountAmount) + $shippingFee;

        $order = DB::transaction(function () use (
            $data, $orderItemsPayload, $subtotal, $shippingFee, $discountAmount, $discountCode, $total, $request, $risk
        ) {
            $customer = Customer::firstOrCreate(
                ['phone' => trim($data['customer_phone'])],
                [
                    'full_name' => trim($data['customer_name']),
                    'city' => trim($data['city']),
                    'address' => trim($data['address']),
                ]
            );

            $totalCost = 0;
            $order = Order::create([
                'reference' => Order::generateReference(),
                'customer_id' => $customer->id,
                'customer_name' => trim($data['customer_name']),
                'customer_phone' => trim($data['customer_phone']),
                'city' => trim($data['city']),
                'address' => trim($data['address']),
                'notes' => $data['notes'] ?? null,
                'status' => 'nouvelle',
                'payment_method' => 'cod',
                'subtotal' => $subtotal,
                'shipping_fee' => $shippingFee,
                'discount_amount' => $discountAmount,
                'discount_code' => $discountCode,
                'total' => $total,
                'total_cost' => 0,
                'source_ip' => $request->ip(),
                'risk_score' => $risk['risk_score'],
                'risk_level' => $risk['risk_level'],
                'risk_flags' => $risk['risk_flags'],
            ]);

            foreach ($orderItemsPayload as $row) {
                /** @var ProductVariant $v */
                $v = $row['variant'];
                $qty = $row['quantity'];
                $unitPrice = $v->effective_price;
                $unitCost = $v->effective_cost;
                $totalCost += ($unitCost * $qty);

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $v->product_id,
                    'product_variant_id' => $v->id,
                    'product_name' => $v->product->name_fr,
                    'color_name' => $v->color?->name_fr,
                    'sku' => $v->sku,
                    'unit_price' => $unitPrice,
                    'unit_cost' => $unitCost,
                    'quantity' => $qty,
                    'line_total' => $unitPrice * $qty,
                ]);

                if ($v->stock_quantity >= $qty) {
                    $v->decrement('stock_quantity', $qty);
                } elseif ($v->stock_quantity > 0) {
                    $v->update(['stock_quantity' => 0]);
                }
            }

            $order->update(['total_cost' => $totalCost]);

            if ($discountCode) {
                $codes = array_filter(array_map('trim', explode('+', $discountCode)));
                if ($codes !== []) {
                    DiscountCode::whereIn('code', $codes)->increment('uses_count');
                }
            }

            $customer->increment('orders_count');
            $customer->increment('total_spent', $total);
            $customer->update([
                'full_name' => trim($data['customer_name']),
                'city' => trim($data['city']),
                'address' => trim($data['address']),
            ]);

            PageVisit::create([
                'session_id' => $request->session()->getId(),
                'path' => '/order/' . $order->reference,
                'route_name' => 'order.confirmation',
                'event_type' => 'purchase',
                'device_type' => str_contains(strtolower((string) $request->userAgent()), 'mobile') ? 'mobile' : 'desktop',
                'created_at' => now(),
            ]);

            return $order->load('items');
        });

        if (! $isDirect) {
            $this->cart->clear();
        }

        // Automatically mark any matching abandoned checkout draft as recovered
        $normPhone = AbandonedCheckout::normalizePhone($order->customer_phone);
        AbandonedCheckout::query()
            ->where('status', '!=', 'recovered')
            ->where('created_at', '>=', now()->subDays(7))
            ->where(function ($q) use ($request, $normPhone) {
                $q->where('session_id', $request->session()->getId());
                if ($normPhone !== '') {
                    $q->orWhere('normalized_phone', $normPhone);
                }
            })
            ->update([
                'status' => 'recovered',
                'converted_order_id' => $order->id,
            ]);

        // Persist browser Advanced Matching session BEFORE response flush
        $metaCapi = app(\App\Services\MetaConversionsService::class);
        $request->session()->put('adrin_meta_am', $metaCapi->buildBrowserAdvancedMatching([
            'phone' => $order->customer_phone,
            'name' => $order->customer_name,
            'city' => $order->city,
            'external_id' => $order->customer_id ? "adrin_c_{$order->customer_id}" : $order->reference,
        ]));

        // Defer external HTTP dispatches (Telegram, Web Push, WhatsApp Cloud API, Meta CAPI Purchase)
        // so the shopper redirects to the confirmation page instantly (~0ms external wait)
        $notifier = $this->notifier;
        defer(static fn () => $notifier->notifyNewOrder($order))->name('order-notifications');
        $metaCapi->deferPurchase($order, $request);

        return response()->json([
            'ok' => true,
            'reference' => $order->reference,
            'total' => (float) $order->total,
            'redirect_url' => route('order.confirmation', $order->reference),
        ]);
    }
}
