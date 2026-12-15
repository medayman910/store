<x-filament-panels::page>
    @php
        $queue = $this->getQueue();
        $phoneCounts = $queue->groupBy('normalized_phone')->map->count();
    @endphp

    <div class="ops-workspace">
        <!-- Minimalist Top Queue Toolbar -->
        <div class="ops-card ops-queue-bar">
            <div class="ops-queue-meta">
                <strong>{{ $queue->count() }} commande(s) en attente de confirmation</strong>
                <span>Cliquez sur Appeler ou WhatsApp, puis enregistrez le résultat en 1 clic.</span>
            </div>
            <input
                type="search"
                wire:model.live.debounce.250ms="search"
                placeholder="Rechercher réf, nom, téléphone, ville..."
                class="ops-search-input"
            />
        </div>

        @if($queue->isEmpty())
            <div class="ops-card" style="text-align:center;padding:3rem 1.5rem;">
                <strong style="font-size:1.05rem;color:#242421;">File de confirmation vide</strong>
                <p class="ops-muted" style="margin-top:0.35rem;">Toutes les commandes actives ont été traitées.</p>
            </div>
        @else
            <div class="ops-confirm-grid">
                @foreach($queue as $order)
                    @php
                        $isDup = ($phoneCounts[$order->normalized_phone] ?? 0) > 1;
                        $custOrders = $order->customer?->orders ?? collect();
                        $deliveredCount = $custOrders->where('logistics_status', 'delivered')->count();
                        $refusedCount = $custOrders->whereIn('logistics_status', ['refused', 'returned'])->count();
                        $cleanPhone = preg_replace('/[^0-9+]/', '', (string) $order->customer_phone);
                    @endphp

                    <article class="ops-card ops-confirm-card">
                        <div class="ops-confirm-head">
                            <div>
                                <a href="{{ \App\Filament\Resources\Orders\OrderResource::getUrl('view', ['record' => $order]) }}" class="ops-ref-link">
                                    {{ $order->reference }}
                                </a>
                                <span class="ops-meta-tag">{{ $order->created_at->format('d/m H:i') }} · {{ $order->order_type_label }}</span>
                            </div>
                            <strong class="ops-confirm-total">{{ number_format((float) $order->total, 0, ',', ' ') }} MAD</strong>
                        </div>

                        @if($isDup)
                            <div class="ops-badge-warn">Doublon téléphone détecté dans la file</div>
                        @endif

                        @if($order->risk_level === 'high')
                            <div class="ops-badge-danger">
                                🚨 Risque élevé ({{ $order->risk_score }}/100) — {{ implode(' · ', (array) ($order->risk_flags ?? [])) }}
                            </div>
                        @elseif($order->risk_level === 'medium')
                            <div class="ops-badge-warn">
                                ⚠️ À vérifier ({{ $order->risk_score }}/100) — {{ implode(' · ', (array) ($order->risk_flags ?? [])) }}
                            </div>
                        @endif

                        @if($refusedCount > 0)
                            <div class="ops-badge-danger">Historique client : {{ $refusedCount }} refus / retour</div>
                        @elseif($deliveredCount > 0)
                            <div class="ops-badge-ok">✓ Client fidèle : {{ $deliveredCount }} commande(s) livrée(s)</div>
                        @endif

                        <div class="ops-confirm-product">
                            <img src="{{ $order->primary_thumbnail_url }}" alt="{{ $order->reference }}" class="ops-item-thumb" />
                            <div>
                                <strong>{{ $order->items_summary ?: 'Article ADRIN' }}</strong>
                                <span>{{ $order->customer_name }} · {{ $order->customer_phone }}</span>
                                <span>{{ $order->city }} — {{ $order->address }}</span>
                            </div>
                        </div>

                        <div class="ops-confirm-meta-row">
                            <span>Tentatives : <strong>{{ (int) $order->confirmation_attempts }}</strong></span>
                            @if($order->callback_at)
                                <span>Rappel : <strong>{{ $order->callback_at->format('d/m H:i') }}</strong></span>
                            @endif
                        </div>

                        <div class="ops-contact-btns">
                            <a href="tel:{{ $cleanPhone }}" class="ops-btn-call">Appeler</a>
                            <a href="{{ $order->whatsapp_confirm_url }}" target="_blank" rel="noopener" class="ops-btn-wa">WhatsApp</a>
                            <a href="{{ \App\Filament\Resources\Orders\OrderResource::getUrl('view', ['record' => $order]) }}" class="ops-btn-ghost">Fiche</a>
                        </div>

                        <div class="ops-confirm-actions">
                            <button type="button" wire:click="confirmOrder({{ $order->id }})" class="ops-action-btn confirm">
                                Confirmer COD
                            </button>
                            <button type="button" wire:click="logNoAnswer({{ $order->id }})" class="ops-action-btn retry">
                                Pas de réponse (+2h)
                            </button>
                        </div>

                        <div class="ops-cancel-row">
                            <select wire:model="cancelReasons.{{ $order->id }}" class="ops-select-sm">
                                @foreach(\App\Models\Order::CANCELLATION_REASONS as $val => $label)
                                    <option value="{{ $val }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <button type="button" wire:click="cancelOrder({{ $order->id }})" class="ops-action-btn cancel">
                                Annuler
                            </button>
                            <button
                                type="button"
                                wire:click="blacklistOrder({{ $order->id }})"
                                wire:confirm="Bloquer définitivement ce numéro et annuler cette commande ?"
                                class="ops-action-btn cancel"
                                style="background:#7f1d1d;color:#fff;border-color:#7f1d1d;"
                                title="Ajouter à la Liste Noire Anti-Fake"
                            >
                                🚫 Bloquer
                            </button>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-panels::page>
