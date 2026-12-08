<x-filament-panels::page>
    @php
        $orders = $this->getOrders();
        $idsQuery = implode(',', array_map('intval', $this->selectedIds));
    @endphp

    <div class="ops-workspace">
        <div class="ops-card ops-queue-bar">
            <div class="ops-queue-meta">
                <strong>Impression individuelle ou groupée (A4, A5, Thermique 100×150 mm)</strong>
                <span>Sélectionnez une ou plusieurs commandes pour générer vos factures, étiquettes ou manifeste d’expédition.</span>
            </div>
            <div style="display:flex;flex-wrap:wrap;gap:0.5rem;">
                @if(filled($idsQuery))
                    <a href="{{ route('admin.print.bulk', ['ids' => $idsQuery, 'type' => 'invoice']) }}" target="_blank" class="ops-print-btn primary">Factures ({{ count($this->selectedIds) }})</a>
                    <a href="{{ route('admin.print.bulk', ['ids' => $idsQuery, 'type' => 'shipping_label']) }}" target="_blank" class="ops-print-btn">Étiquettes 100×150 ({{ count($this->selectedIds) }})</a>
                    <a href="{{ route('admin.print.bulk', ['ids' => $idsQuery, 'type' => 'manifest']) }}" target="_blank" class="ops-print-btn">Manifeste groupé</a>
                @else
                    <span class="ops-meta-tag">Cochez des commandes pour l’impression groupée</span>
                @endif
            </div>
        </div>

        <div class="ops-card" style="padding:0;overflow-x:auto;">
            <table class="ops-print-table">
                <thead>
                    <tr>
                        <th style="width:40px;"><input type="checkbox" wire:click="toggleAll" /></th>
                        <th>Commande</th>
                        <th>Client & Ville</th>
                        <th>Total COD</th>
                        <th>Documents émis</th>
                        <th>Actions d’impression</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($orders as $order)
                        <tr>
                            <td><input type="checkbox" wire:model.live="selectedIds" value="{{ $order->id }}" /></td>
                            <td>
                                <strong>{{ $order->reference }}</strong><br/>
                                <small class="ops-muted">{{ $order->created_at->format('d/m/Y H:i') }}</small>
                            </td>
                            <td>
                                <strong>{{ $order->customer_name }}</strong><br/>
                                <small class="ops-muted">{{ $order->city }} · {{ $order->customer_phone }}</small>
                            </td>
                            <td><strong>{{ number_format((float) $order->total, 0, ',', ' ') }} MAD</strong></td>
                            <td>
                                @if($order->documents->isEmpty())
                                    <span class="ops-muted">Aucun</span>
                                @else
                                    @foreach($order->documents as $doc)
                                        <span class="ops-pill-tag">{{ $doc->document_number }}</span>
                                    @endforeach
                                @endif
                            </td>
                            <td>
                                <div style="display:flex;flex-wrap:wrap;gap:0.35rem;">
                                    <a href="{{ route('admin.print.order', ['order' => $order->id, 'type' => 'invoice']) }}" target="_blank" class="ops-mini-btn primary">Facture</a>
                                    <a href="{{ route('admin.print.order', ['order' => $order->id, 'type' => 'shipping_label']) }}" target="_blank" class="ops-mini-btn">Étiquette</a>
                                    <a href="{{ route('admin.print.order', ['order' => $order->id, 'type' => 'preparation_slip']) }}" target="_blank" class="ops-mini-btn">Prépa QC</a>
                                    <a href="{{ route('admin.print.order', ['order' => $order->id, 'type' => 'delivery_note']) }}" target="_blank" class="ops-mini-btn">BL</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="text-align:center;padding:2rem;" class="ops-muted">Aucune commande active à imprimer.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
