<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderDocument;
use App\Models\StoreSetting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderDocumentService
{
    public function issueOrReprint(Order $order, string $type): OrderDocument
    {
        if (! array_key_exists($type, OrderDocument::PREFIXES)) {
            $type = 'invoice';
        }

        return DB::transaction(function () use ($order, $type): OrderDocument {
            $existing = OrderDocument::where('order_id', $order->id)
                ->where('document_type', $type)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $existing->increment('reprint_count');
                $existing->update(['last_printed_at' => now()]);

                return $existing->fresh();
            }

            $prefix = OrderDocument::PREFIXES[$type];
            $year = now()->format('Y');
            $seq = OrderDocument::where('document_type', $type)
                ->whereYear('created_at', $year)
                ->count() + 1;

            do {
                $number = sprintf('%s-%s-%04d', $prefix, $year, $seq);
                $seq++;
            } while (OrderDocument::where('document_number', $number)->exists());

            $order->loadMissing(['items.product', 'items.variant.color']);
            $settings = StoreSetting::allAsMap();

            return OrderDocument::create([
                'order_id' => $order->id,
                'document_type' => $type,
                'document_number' => $number,
                'reprint_count' => 0,
                'issued_by' => Auth::id(),
                'issued_at' => now(),
                'last_printed_at' => now(),
                'snapshot' => [
                    'company_legal_name' => $settings['company_legal_name'] ?? 'ADRIN ATELIER',
                    'company_address' => $settings['company_address'] ?? 'Casablanca, Maroc',
                    'company_ice' => $settings['company_ice'] ?? '',
                    'company_rc' => $settings['company_rc'] ?? '',
                    'customer_name' => $order->customer_name,
                    'customer_phone' => $order->customer_phone,
                    'city' => $order->city,
                    'address' => $order->address,
                    'subtotal' => (float) $order->subtotal,
                    'discount_amount' => (float) $order->discount_amount,
                    'shipping_fee' => (float) $order->shipping_fee,
                    'total' => (float) $order->total,
                    'items' => $order->items->map(fn ($i) => [
                        'name' => $i->product_name,
                        'color' => $i->color_name,
                        'sku' => $i->sku,
                        'qty' => (int) $i->quantity,
                        'unit_price' => (float) $i->unit_price,
                        'line_total' => (float) $i->line_total,
                    ])->values()->all(),
                ],
            ]);
        });
    }

    /**
     * Pure-PHP Code 39 machine-readable SVG barcode (zero external dependencies).
     */
    public function renderBarcodeSvg(string $code, int $height = 42): string
    {
        $map = [
            '0' => 'nnnwwnwnn', '1' => 'wnnwnnnnw', '2' => 'nnwwnnnnw', '3' => 'wnwwnnnnn',
            '4' => 'nnnwwnnnw', '5' => 'wnnwwnnnn', '6' => 'nnwwwnnnn', '7' => 'nnnwnnwnw',
            '8' => 'wnnwnnwnn', '9' => 'nnwwnnwnn', 'A' => 'wnnnnwnnw', 'B' => 'nnwnnwnnw',
            'C' => 'wnwnnwnnn', 'D' => 'nnnnwwnnw', 'E' => 'wnnnwwnnn', 'F' => 'nnwnwwnnn',
            'G' => 'nnnnnwwnw', 'H' => 'wnnnnwwnn', 'I' => 'nnwnnwwnn', 'J' => 'nnnnwwwnn',
            'K' => 'wnnnnnnww', 'L' => 'nnwnnnnww', 'M' => 'wnwnnnnwn', 'N' => 'nnnnwnnww',
            'O' => 'wnnnwnnwn', 'P' => 'nnwnwnnwn', 'Q' => 'nnnnnnwww', 'R' => 'wnnnnnwwn',
            'S' => 'nnwnnnwwn', 'T' => 'nnnnwnwwn', 'U' => 'wwnnnnnnw', 'V' => 'nwwnnnnnw',
            'W' => 'wwwnnnnnn', 'X' => 'nwnnwnnnw', 'Y' => 'wwnnwnnnn', 'Z' => 'nwwnwnnnn',
            '-' => 'nwnnnnwnw', '.' => 'wwnnnnwnn', ' ' => 'nwwnnnwnn', '*' => 'nwnnwnwnn',
        ];

        $clean = '*' . strtoupper(preg_replace('/[^A-Z0-9\-\.\s]/', '', $code)) . '*';
        $x = 0;
        $rects = '';
        $narrow = 1.6;
        $wide = 4.0;

        foreach (str_split($clean) as $ch) {
            $pattern = $map[$ch] ?? $map['-'];
            foreach (str_split($pattern) as $i => $w) {
                $width = $w === 'w' ? $wide : $narrow;
                if ($i % 2 === 0) {
                    $rects .= '<rect x="' . number_format($x, 1, '.', '') . '" y="0" width="' . number_format($width, 1, '.', '') . '" height="' . $height . '" fill="#111"/>';
                }
                $x += $width;
            }
            $x += $narrow;
        }

        $totalW = number_format($x, 1, '.', '');

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $totalW . ' ' . $height . '" style="width:100%;max-width:260px;height:' . $height . 'px;display:block;">' . $rects . '</svg>';
    }
}
