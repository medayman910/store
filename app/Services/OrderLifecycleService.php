<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusLog;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OrderLifecycleService
{
    public const ALLOWED_TRANSITIONS = [
        'commercial' => [
            'new' => ['confirmation_pending', 'confirmed', 'cancelled'],
            'confirmation_pending' => ['confirmed', 'cancelled'],
            'confirmed' => ['completed', 'cancelled'],
            'completed' => [],
            'cancelled' => ['confirmation_pending'],
        ],
        'fulfillment' => [
            'stock_allocation' => ['production_required', 'preparation'],
            'production_required' => ['preparation'],
            'preparation' => ['quality_control', 'packed'],
            'quality_control' => ['packed', 'preparation'],
            'packed' => ['ready_for_shipment'],
            'ready_for_shipment' => [],
        ],
        'logistics' => [
            'not_shipped' => ['pickup_pending', 'shipped'],
            'pickup_pending' => ['shipped', 'not_shipped'],
            'shipped' => ['in_transit', 'out_for_delivery', 'delivered', 'refused', 'failed', 'returned'],
            'in_transit' => ['out_for_delivery', 'delivered', 'refused', 'failed', 'returned'],
            'out_for_delivery' => ['delivered', 'refused', 'failed', 'returned'],
            'failed' => ['out_for_delivery', 'returned'],
            'refused' => ['returned'],
            'delivered' => ['returned'],
            'returned' => [],
        ],
        'financial' => [
            'unpaid' => ['cod_collected', 'settlement_pending', 'settled', 'refunded'],
            'cod_collected' => ['settlement_pending', 'settled', 'refunded'],
            'settlement_pending' => ['settled', 'refunded'],
            'settled' => ['refunded'],
            'refunded' => [],
        ],
    ];

    public function transition(Order $order, string $pillar, string $toStatus, ?string $reason = null, bool $strict = false): Order
    {
        $column = $pillar . '_status';
        if (! in_array($pillar, ['commercial', 'fulfillment', 'logistics', 'financial'], true)) {
            throw new InvalidArgumentException("Pilier invalide : {$pillar}");
        }

        return DB::transaction(function () use ($order, $pillar, $column, $toStatus, $reason, $strict): Order {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $fromStatus = (string) ($locked->{$column} ?? '');

            if ($fromStatus === $toStatus) {
                return $locked;
            }

            if ($strict && isset(self::ALLOWED_TRANSITIONS[$pillar][$fromStatus])) {
                $allowed = self::ALLOWED_TRANSITIONS[$pillar][$fromStatus];
                if (! in_array($toStatus, $allowed, true)) {
                    throw new InvalidArgumentException("Transition non autorisée ({$pillar}) : {$fromStatus} → {$toStatus}");
                }
            }

            $locked->{$column} = $toStatus;
            if ($pillar === 'commercial' && $toStatus === 'cancelled' && filled($reason)) {
                $locked->cancellation_reason = $reason;
            }
            if ($pillar === 'logistics' && $toStatus === 'delivered') {
                $locked->commercial_status = 'completed';
                if ($locked->financial_status === 'unpaid') {
                    $locked->financial_status = 'cod_collected';
                }
            }

            $locked->status = $this->deriveLegacyStatus($locked);
            $locked->save();

            OrderStatusLog::create([
                'order_id' => $locked->id,
                'user_id' => Auth::id(),
                'pillar' => $pillar,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'reason' => $reason,
                'created_at' => now(),
            ]);

            return $locked->fresh();
        });
    }

    public function logConfirmationAttempt(
        Order $order,
        string $outcome,
        ?string $note = null,
        ?CarbonInterface $callbackAt = null
    ): Order {
        return DB::transaction(function () use ($order, $outcome, $note, $callbackAt): Order {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $locked->confirmation_attempts = (int) $locked->confirmation_attempts + 1;
            if ($callbackAt) {
                $locked->callback_at = $callbackAt;
            }
            if ($locked->commercial_status === 'new') {
                $locked->commercial_status = 'confirmation_pending';
                $locked->status = $this->deriveLegacyStatus($locked);
            }
            $locked->save();

            OrderStatusLog::create([
                'order_id' => $locked->id,
                'user_id' => Auth::id(),
                'pillar' => 'confirmation',
                'from_status' => 'attempt_' . ($locked->confirmation_attempts - 1),
                'to_status' => $outcome,
                'reason' => trim(($note ?? '') . ($callbackAt ? ' · Rappel prévu : ' . $callbackAt->format('d/m H:i') : '')),
                'created_at' => now(),
            ]);

            return $locked->fresh();
        });
    }

    public function cancelAndArchive(Order $order, string $reason, bool $archive = true): Order
    {
        return DB::transaction(function () use ($order, $reason, $archive): Order {
            $locked = $this->transition($order, 'commercial', 'cancelled', $reason);
            if ($archive) {
                $locked->archived_at = now();
                $locked->save();

                OrderStatusLog::create([
                    'order_id' => $locked->id,
                    'user_id' => Auth::id(),
                    'pillar' => 'archive',
                    'from_status' => 'active',
                    'to_status' => 'archived',
                    'reason' => $reason,
                    'created_at' => now(),
                ]);
            }

            return $locked->fresh();
        });
    }

    protected function deriveLegacyStatus(Order $order): string
    {
        if ($order->logistics_status === 'returned') {
            return 'retournee';
        }
        if ($order->commercial_status === 'cancelled') {
            return 'annulee';
        }
        if ($order->logistics_status === 'delivered' || $order->commercial_status === 'completed') {
            return 'livree';
        }
        if (in_array($order->logistics_status, ['shipped', 'in_transit', 'out_for_delivery', 'pickup_pending'], true)) {
            return 'expediee';
        }
        if (in_array($order->fulfillment_status, ['preparation', 'quality_control', 'packed', 'ready_for_shipment', 'production_required'], true)) {
            return 'en_preparation';
        }
        if ($order->commercial_status === 'confirmed') {
            return 'confirmee';
        }
        if ($order->commercial_status === 'confirmation_pending') {
            return 'a_confirmer';
        }

        return 'nouvelle';
    }
}
