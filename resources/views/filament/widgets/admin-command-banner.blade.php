<x-filament-widgets::widget>
    @php
        $pending = $this->getPendingCount();
    @endphp
    <div class="cmd-banner">
        <div class="cmd-banner-left">
            <span class="cmd-kicker">ADRIN · ATELIER OPERATIONS</span>
            <h2>Tableau de bord opérationnel</h2>
            <p>{{ now()->locale('fr')->translatedFormat('l d F Y') }} · Gestion COD, Atelier & Expéditions Maroc</p>
        </div>

        <div class="cmd-banner-actions">
            <a href="{{ url('/admin/confirmation-center') }}" class="cmd-btn cmd-btn-primary">
                Confirmation COD
                @if($pending > 0)<span class="cmd-count">{{ $pending }}</span>@endif
            </a>
            <a href="{{ url('/admin/orders') }}" class="cmd-btn">Commandes</a>
            <a href="{{ url('/admin/print-center') }}" class="cmd-btn">Factures & Impression</a>
            <a href="{{ url('/admin/brand-identity-settings') }}" class="cmd-btn">Logo & Identité</a>
            <button type="button" wire:click="refreshStoreCache" wire:loading.attr="disabled" class="cmd-btn" title="Vider et réchauffer le cache sans ralentir la boutique">
                <span wire:loading.remove wire:target="refreshStoreCache">⚡ Cache</span>
                <span wire:loading wire:target="refreshStoreCache">Réchauffage...</span>
            </button>
            <a href="{{ url('/') }}" target="_blank" class="cmd-btn cmd-btn-ghost">Boutique ↗</a>
        </div>
    </div>
</x-filament-widgets::widget>
