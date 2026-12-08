<x-filament-panels::page>
    @php
        /** @var \App\Models\Order $order */
        $order = $this->record;
        $dupCount = $this->getDuplicateCount();
        $custOrders = $order->customer?->orders ?? collect();
        $deliveredCount = $custOrders->where('logistics_status', 'delivered')->count();
        $refusedCount = $custOrders->whereIn('logistics_status', ['refused', 'returned'])->count();
        $cleanPhone = preg_replace('/[^0-9+]/', '', (string) $order->customer_phone);
    @endphp

    <div class="ops-workspace">
        @if($dupCount > 0)
            <div class="ops-alert ops-alert-warn">
                <strong>Alerte doublon :</strong> {{ $dupCount }} autre(s) commande(s) détectée(s) avec ce numéro au cours des 7 derniers jours.
            </div>
        @endif

        @if($order->archived_at)
            <div class="ops-alert ops-alert-muted">
                <strong>Commande archivée</strong> le {{ $order->archived_at->format('d/m/Y à H:i') }}
                @if($order->cancellation_reason) · Motif : {{ $order->cancellation_reason }} @endif
            </div>
        @endif

        <!-- 4-Pillar Operational Lifecycle Bar -->
        <div class="ops-pillars-grid">
            <div class="ops-pillar-card">
                <span class="ops-pillar-label">01 · COMMERCIAL</span>
                <strong class="ops-pillar-val">{{ \App\Models\Order::COMMERCIAL_STATUSES[$order->commercial_status] ?? $order->commercial_status }}</strong>
                <div class="ops-pillar-actions">
                    @if(in_array($order->commercial_status, ['new', 'confirmation_pending']))
                        <button type="button" wire:click="quickTransition('commercial', 'confirmed', 'Confirmation rapide')" class="ops-mini-btn primary">Confirmer</button>
                        <button type="button" wire:click="logAttempt('pas_de_reponse')" class="ops-mini-btn">Rappel +2h</button>
                    @endif
                </div>
            </div>

            <div class="ops-pillar-card">
                <span class="ops-pillar-label">02 · ATELIER & STOCK</span>
                <strong class="ops-pillar-val">{{ \App\Models\Order::FULFILLMENT_STATUSES[$order->fulfillment_status] ?? $order->fulfillment_status }}</strong>
                <div class="ops-pillar-actions">
                    @if($order->fulfillment_status === 'stock_allocation')
                        <button type="button" wire:click="quickTransition('fulfillment', 'preparation', 'Lancement préparation')" class="ops-mini-btn">Préparer</button>
                    @elseif($order->fulfillment_status === 'preparation')
                        <button type="button" wire:click="quickTransition('fulfillment', 'quality_control', 'Contrôle qualité')" class="ops-mini-btn">Contrôle QC</button>
                    @elseif($order->fulfillment_status === 'quality_control')
                        <button type="button" wire:click="quickTransition('fulfillment', 'ready_for_shipment', 'Emballée & prête')" class="ops-mini-btn primary">Prête expédition</button>
                    @endif
                </div>
            </div>

            <div class="ops-pillar-card">
                <span class="ops-pillar-label">03 · LOGISTIQUE</span>
                <strong class="ops-pillar-val">{{ \App\Models\Order::LOGISTICS_STATUSES[$order->logistics_status] ?? $order->logistics_status }}</strong>
                <div class="ops-pillar-actions">
                    @if(in_array($order->logistics_status, ['not_shipped', 'pickup_pending']))
                        <button type="button" wire:click="quickTransition('logistics', 'shipped', 'Expédiée')" class="ops-mini-btn">Expédier</button>
                    @elseif(in_array($order->logistics_status, ['shipped', 'in_transit', 'out_for_delivery']))
                        <button type="button" wire:click="quickTransition('logistics', 'delivered', 'Livraison confirmée')" class="ops-mini-btn primary">Marquer livrée</button>
                        <button type="button" wire:click="quickTransition('logistics', 'refused', 'Colis refusé client')" class="ops-mini-btn danger">Refusée</button>
                    @endif
                </div>
            </div>

            <div class="ops-pillar-card">
                <span class="ops-pillar-label">04 · FINANCE COD</span>
                <strong class="ops-pillar-val">{{ \App\Models\Order::FINANCIAL_STATUSES[$order->financial_status] ?? $order->financial_status }}</strong>
                <div class="ops-pillar-actions">
                    @if($order->financial_status === 'cod_collected')
                        <button type="button" wire:click="quickTransition('financial', 'settled', 'Virement transporteur rapproché')" class="ops-mini-btn primary">Marquer réglée</button>
                    @elseif($order->financial_status === 'unpaid' && $order->logistics_status === 'delivered')
                        <button type="button" wire:click="quickTransition('financial', 'cod_collected', 'COD encaissé')" class="ops-mini-btn">COD encaissé</button>
                    @endif
                </div>
            </div>
        </div>

        <!-- Main 2-Column Operational Workspace -->
        <div class="ops-main-grid">
            <!-- Left: Products + Totals + Chronological Audit Trail -->
            <div class="ops-col-main">
                <section class="ops-card">
                    <div class="ops-card-head">
                        <h3>Articles commandés ({{ $order->items->sum('quantity') }})</h3>
                        <span class="ops-meta-tag">{{ $order->order_type_label }} · {{ $order->created_at->format('d/m/Y H:i') }}</span>
                    </div>

                    <div class="ops-items-list">
                        @foreach($order->items as $item)
                            @php
                                $thumb = $item->product ? $item->product->imageUrl($item->product->primary_image) : asset('images/adrin/adrin-classic.jpg');
                            @endphp
                            <div class="ops-item-row">
                                <img src="{{ $thumb }}" alt="{{ $item->product_name }}" class="ops-item-thumb" />
                                <div class="ops-item-info">
                                    <strong>{{ $item->product_name }}</strong>
                                    <span>{{ $item->color_name ?: 'Standard' }} @if($item->sku) · SKU : {{ $item->sku }} @endif</span>
                                </div>
                                <div class="ops-item-qty">×{{ $item->quantity }}</div>
                                <div class="ops-item-price">{{ number_format((float) $item->line_total, 0, ',', ' ') }} MAD</div>
                            </div>
                        @endforeach
                    </div>

                    <div class="ops-totals-box">
                        <div><span>Sous-total</span><strong>{{ number_format((float) $order->subtotal, 0, ',', ' ') }} MAD</strong></div>
                        @if((float) $order->discount_amount > 0)
                            <div><span>Remise ({{ $order->discount_code ?: 'Code' }})</span><strong>-{{ number_format((float) $order->discount_amount, 0, ',', ' ') }} MAD</strong></div>
                        @endif
                        <div><span>Frais de livraison</span><strong>{{ number_format((float) $order->shipping_fee, 0, ',', ' ') }} MAD</strong></div>
                        <div class="ops-total-final"><span>Total à encaisser (COD)</span><strong>{{ number_format((float) $order->total, 0, ',', ' ') }} MAD</strong></div>
                    </div>
                </section>

                <!-- Chronological Audit Trail -->
                <section class="ops-card">
                    <div class="ops-card-head">
                        <h3>Historique d’audit chronologique</h3>
                        <span class="ops-meta-tag">{{ $order->statusLogs->count() }} événement(s)</span>
                    </div>

                    @if($order->statusLogs->isEmpty())
                        <p class="ops-muted">Aucune transition enregistrée pour le moment. Chaque action sur cette commande sera tracée ici.</p>
                    @else
                        <div class="ops-timeline">
                            @foreach($order->statusLogs as $log)
                                <div class="ops-timeline-item">
                                    <div class="ops-timeline-dot"></div>
                                    <div class="ops-timeline-body">
                                        <div class="ops-timeline-top">
                                            <span class="ops-pill-tag">{{ strtoupper($log->pillar) }}</span>
                                            <strong>{{ $log->from_status }} → {{ $log->to_status }}</strong>
                                            <span class="ops-time">{{ $log->created_at?->format('d/m/Y H:i') }}</span>
                                        </div>
                                        @if($log->reason)
                                            <p>{{ $log->reason }}</p>
                                        @endif
                                        <small>Par : {{ $log->user?->name ?? 'Système' }}</small>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            </div>

            <!-- Right: Customer, Contact Actions, Shipping & Notes -->
            <div class="ops-col-side">
                <section class="ops-card">
                    <div class="ops-card-head">
                        <h3>Client & Livraison</h3>
                        <span class="ops-meta-tag">{{ $custOrders->count() }} cmd</span>
                    </div>
                    <div class="ops-kv">
                        <div><span>Nom</span><strong>{{ $order->customer_name }}</strong></div>
                        <div><span>Téléphone</span><strong>{{ $order->customer_phone }}</strong></div>
                        <div><span>Ville</span><strong>{{ $order->city }}</strong></div>
                        <div><span>Adresse</span><strong>{{ $order->address }}</strong></div>
                        <div><span>Historique client</span><strong>{{ $deliveredCount }} livrée(s) · {{ $refusedCount }} refus/retour</strong></div>
                        <div><span>Tentatives confirmation</span><strong>{{ (int) $order->confirmation_attempts }} @if($order->callback_at) · Rappel {{ $order->callback_at->format('d/m H:i') }} @endif</strong></div>
                    </div>

                    <div class="ops-contact-btns">
                        <a href="tel:{{ $cleanPhone }}" class="ops-btn-call">Appeler le client</a>
                        <a href="{{ $order->whatsapp_confirm_url }}" target="_blank" rel="noopener" class="ops-btn-wa">WhatsApp Confirmation</a>
                    </div>
                </section>

                <section class="ops-card">
                    <div class="ops-card-head">
                        <h3>Documents & Impression</h3>
                        <span class="ops-meta-tag">{{ $order->documents->count() }} émis</span>
                    </div>
                    <div class="ops-print-grid">
                        <a href="{{ route('admin.print.order', ['order' => $order->id, 'type' => 'invoice']) }}" target="_blank" class="ops-print-btn primary">Facture (A4)</a>
                        <a href="{{ route('admin.print.order', ['order' => $order->id, 'type' => 'shipping_label']) }}" target="_blank" class="ops-print-btn">Étiquette 100×150</a>
                        <a href="{{ route('admin.print.order', ['order' => $order->id, 'type' => 'preparation_slip']) }}" target="_blank" class="ops-print-btn">Bon Préparation & QC</a>
                        <a href="{{ route('admin.print.order', ['order' => $order->id, 'type' => 'delivery_note']) }}" target="_blank" class="ops-print-btn">Bon de Livraison</a>
                    </div>
                    @if($order->documents->isNotEmpty())
                        <div class="ops-doc-history">
                            @foreach($order->documents as $doc)
                                <div>
                                    <strong>{{ $doc->document_number }}</strong>
                                    <span>{{ $doc->issued_at?->format('d/m H:i') }} @if($doc->reprint_count > 0) · {{ $doc->reprint_count }} réimp. @endif</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>

                <section class="ops-card">
                    <div class="ops-card-head">
                        <h3>Transporteur & Suivi</h3>
                    </div>
                    <div class="ops-kv">
                        <div><span>Transporteur</span><strong>{{ $order->carrier_name ?: 'Non assigné' }}</strong></div>
                        <div><span>N° de suivi</span><strong>{{ $order->tracking_number ?: '—' }}</strong></div>
                    </div>
                </section>

                @if($order->notes)
                <section class="ops-card">
                    <div class="ops-card-head">
                        <h3>Notes internes / client</h3>
                    </div>
                    <p style="font-size:0.86rem;line-height:1.55;margin:0;">{{ $order->notes }}</p>
                </section>
                @endif
            </div>
        </div>
    </div>
</x-filament-panels::page>
