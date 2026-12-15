<?php

namespace App\Services;

use App\Models\BlacklistedEntry;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;

class OrderAntiFakeService
{
    public function normalizePhone(string $raw): string
    {
        $digits = preg_replace('/[^0-9]/', '', $raw);
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        if (str_starts_with($digits, '0') && strlen($digits) === 10) {
            $digits = '212' . substr($digits, 1);
        }

        return $digits;
    }

    /**
     * Checks whether phone or IP is on the active blacklist.
     * Increments blocked_attempts atomically if matched.
     */
    public function checkBlacklist(string $rawPhone, ?string $ip): ?BlacklistedEntry
    {
        $normalized = $this->normalizePhone($rawPhone);
        $suffix = strlen($normalized) >= 9 ? substr($normalized, -9) : $normalized;

        $entry = BlacklistedEntry::query()
            ->where('is_active', true)
            ->where(function ($q) use ($normalized, $suffix, $ip) {
                if ($normalized !== '') {
                    $q->where(function ($pq) use ($normalized, $suffix) {
                        $pq->where('type', 'phone')
                            ->where(function ($inner) use ($normalized, $suffix) {
                                $inner->where('value', $normalized);
                                if (strlen($suffix) === 9) {
                                    $inner->orWhere('value', 'like', "%{$suffix}");
                                }
                            });
                    });
                }
                if (filled($ip)) {
                    $q->orWhere(function ($iq) use ($ip) {
                        $iq->where('type', 'ip')->where('value', trim((string) $ip));
                    });
                }
            })
            ->first();

        if ($entry) {
            $entry->increment('blocked_attempts');
            $entry->update(['last_blocked_at' => now()]);
        }

        return $entry;
    }

    /**
     * Rejects obviously bogus phone numbers (repeated single digit like 0600000000 / 0611111111, or too short).
     */
    public function validatePhoneIntegrity(string $rawPhone): ?string
    {
        $digits = $this->normalizePhone($rawPhone);
        if (strlen($digits) < 9 || strlen($digits) > 15) {
            return app()->getLocale() === 'ar'
                ? 'يرجى إدخال رقم هاتف مغربي صحيح (مثال: 06 XX XX XX XX).'
                : 'Veuillez saisir un numéro de téléphone marocain valide (ex : 06 XX XX XX XX).';
        }

        // Check if last 8 digits are identical (e.g. 0600000000, 0611111111, 0699999999)
        $tail8 = substr($digits, -8);
        if (preg_match('/^(\d)\1{7}$/', $tail8)) {
            return app()->getLocale() === 'ar'
                ? 'رقم الهاتف المدخل غير صحيح، يرجى التأكد منه لإتمام التوصيل.'
                : 'Le numéro de téléphone saisi semble invalide. Merci de le vérifier.';
        }

        return null;
    }

    /**
     * Anti-duplicate guard: blocks duplicate orders from the same phone within $windowMinutes.
     */
    public function findRecentDuplicate(string $rawPhone, int $windowMinutes = 10): ?Order
    {
        $digits = $this->normalizePhone($rawPhone);
        if (strlen($digits) < 9) {
            return null;
        }
        $suffix = substr($digits, -9);

        return Order::query()
            ->where('created_at', '>=', now()->subMinutes($windowMinutes))
            ->whereNotIn('commercial_status', ['cancelled'])
            ->where(function ($q) use ($digits, $suffix) {
                $q->where('customer_phone', 'like', "%{$suffix}%")
                    ->orWhere('customer_phone', $digits);
            })
            ->latest('id')
            ->first();
    }

    /**
     * Computes customer delivery / return history across all previous orders for this phone.
     */
    public function customerReliability(string $rawPhone, ?int $excludeOrderId = null): array
    {
        $digits = $this->normalizePhone($rawPhone);
        if (strlen($digits) < 9) {
            return ['total' => 0, 'delivered' => 0, 'returned' => 0, 'cancelled' => 0, 'rate' => null, 'badge' => 'Nouveau'];
        }
        $suffix = substr($digits, -9);

        $orders = Order::query()
            ->when($excludeOrderId, fn ($q) => $q->where('id', '!=', $excludeOrderId))
            ->where(function ($q) use ($digits, $suffix) {
                $q->where('customer_phone', 'like', "%{$suffix}%")
                    ->orWhere('customer_phone', $digits);
            })
            ->get(['commercial_status', 'logistics_status']);

        $total = $orders->count();
        $delivered = $orders->filter(fn ($o) => $o->logistics_status === 'delivered' || $o->commercial_status === 'completed')->count();
        $returned = $orders->filter(fn ($o) => in_array($o->logistics_status, ['refused', 'returned'], true))->count();
        $cancelled = $orders->filter(fn ($o) => $o->commercial_status === 'cancelled')->count();
        $decided = $delivered + $returned;
        $rate = $decided > 0 ? (int) round(($delivered / $decided) * 100) : null;

        $badge = match (true) {
            $returned >= 2 => 'Risque élevé',
            $returned === 1 || $cancelled >= 2 => 'À vérifier',
            $delivered >= 2 && $returned === 0 => 'Client VIP',
            $delivered >= 1 && $returned === 0 => 'Fiable',
            default => 'Nouveau',
        };

        return [
            'total' => $total,
            'delivered' => $delivered,
            'returned' => $returned,
            'cancelled' => $cancelled,
            'rate' => $rate,
            'badge' => $badge,
        ];
    }

    /**
     * Assesses risk score (0..100), risk level (low|medium|high), and human flags for a new order.
     */
    public function assessOrderRisk(string $rawPhone, string $address, ?string $ip): array
    {
        $score = 0;
        $flags = [];
        $digits = $this->normalizePhone($rawPhone);
        $history = $this->customerReliability($rawPhone);

        if ($history['returned'] >= 2) {
            $score += 55;
            $flags[] = "⚠️ {$history['returned']} retours/refus précédents";
        } elseif ($history['returned'] === 1) {
            $score += 30;
            $flags[] = '⚠️ 1 retour/refus précédent';
        }

        if ($history['cancelled'] >= 2) {
            $score += 20;
            $flags[] = "{$history['cancelled']} commandes annulées";
        }

        if ($history['delivered'] >= 1 && $history['returned'] === 0) {
            $score = max(0, $score - 20);
            $flags[] = "✓ Client fidèle ({$history['delivered']} livrée(s))";
        }

        if (filled($ip)) {
            $ipRecent = Order::where('source_ip', $ip)
                ->where('created_at', '>=', now()->subDay())
                ->count();
            if ($ipRecent >= 3) {
                $score += 25;
                $flags[] = "Même IP ({$ipRecent} cmd / 24h)";
            }
        }

        if (mb_strlen(trim($address)) < 8) {
            $score += 15;
            $flags[] = 'Adresse très courte';
        }

        if (! preg_match('/^212[567]\d{8}$/', $digits)) {
            $score += 15;
            $flags[] = 'Format téléphone atypique';
        }

        $score = max(0, min(100, $score));
        $level = $score >= 60 ? 'high' : ($score >= 30 ? 'medium' : 'low');

        return [
            'risk_score' => $score,
            'risk_level' => $level,
            'risk_flags' => $flags,
        ];
    }

    /**
     * 1-click Blacklist from Admin Orders or Confirmation Center.
     */
    public function blacklistPhone(string $rawPhone, ?string $reason = null, ?string $ip = null): BlacklistedEntry
    {
        $normalized = $this->normalizePhone($rawPhone) ?: trim($rawPhone);

        $entry = BlacklistedEntry::updateOrCreate(
            ['type' => 'phone', 'value' => $normalized],
            [
                'reason' => $reason ?: 'Client bloqué depuis ADRIN Admin (Anti-Fake / Retours)',
                'is_active' => true,
                'created_by' => Auth::id(),
            ]
        );

        if (filled($ip)) {
            BlacklistedEntry::firstOrCreate(
                ['type' => 'ip', 'value' => trim($ip)],
                [
                    'reason' => "IP associée au numéro {$normalized} (" . ($reason ?: 'Anti-Fake') . ')',
                    'is_active' => true,
                    'created_by' => Auth::id(),
                ]
            );
        }

        return $entry;
    }
}
