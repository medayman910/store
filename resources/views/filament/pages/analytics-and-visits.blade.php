<x-filament-panels::page>
    <div class="adrin-analytics-wrap" wire:poll.15s>
        <!-- Period Filter Pills + Live Status Pill -->
        <div class="ops-queue-bar" style="padding:0;">
            <div class="adrin-period-bar">
                @foreach(['today' => 'Aujourd’hui', '7d' => '7 jours', '30d' => '30 jours', 'all' => 'Tout'] as $key => $label)
                    <button
                        type="button"
                        wire:click="setPeriod('{{ $key }}')"
                        class="adrin-period-btn {{ $period === $key ? 'active' : '' }}"
                    >
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <div class="live-status-pill">
                <span class="live-pulse-dot"></span>
                <span><strong>{{ $liveVisitors }}</strong> visiteur(s) actif(s) en ce moment (5 min)</span>
            </div>
        </div>

        <!-- 5-KPI Operational Strip (including Live Active Visitors) -->
        <div class="adrin-kpi-grid adrin-kpi-5">
            <div class="adrin-kpi-card live-card">
                <span class="kpi-label"><span class="live-pulse-dot"></span> En ligne maintenant</span>
                <strong class="kpi-val">{{ $liveVisitors }}</strong>
                <span class="kpi-sub">
                    @if($liveActivePages->isNotEmpty())
                        Actif sur <code>{{ $liveActivePages->first()->path }}</code>
                    @else
                        Mise à jour auto toutes les 15s
                    @endif
                </span>
            </div>
            <div class="adrin-kpi-card">
                <span class="kpi-label">Pages vues &amp; Visites</span>
                <strong class="kpi-val">{{ number_format($pageViews, 0, ',', ' ') }}</strong>
                <span class="kpi-sub">{{ $uniqueVisitors }} visiteur(s) unique(s) · {{ $mobileShare }}% Mobile</span>
            </div>
            <div class="adrin-kpi-card">
                <span class="kpi-label">Entonnoir (Funnel)</span>
                <strong class="kpi-val">{{ $addToCarts }} / {{ $checkouts }}</strong>
                <span class="kpi-sub">Ajouts panier / Checkouts initiés</span>
            </div>
            <div class="adrin-kpi-card">
                <span class="kpi-label">Commandes &amp; Conversion</span>
                <strong class="kpi-val">{{ $ordersCount }} <small>({{ $conversionRate }}%)</small></strong>
                <span class="kpi-sub">Taux visiteurs → commandes</span>
            </div>
            <div class="adrin-kpi-card accent">
                <span class="kpi-label">Chiffre d’affaires</span>
                <strong class="kpi-val">{{ number_format($revenue, 0, ',', ' ') }} MAD</strong>
                <span class="kpi-sub">Commandes actives</span>
            </div>
        </div>

        <!-- Top Traffic Sources + Top Moroccan Cities -->
        <div class="adrin-two-col">
            <div class="adrin-panel-card">
                <h3 class="panel-title">Sources de trafic principales</h3>
                @if($topSources->isEmpty())
                    <p class="ops-muted">Aucune visite enregistrée sur cette période.</p>
                @else
                    <div class="analytics-bars-list">
                        @foreach($topSources as $src)
                            <div class="analytics-bar-row">
                                <div class="analytics-bar-head">
                                    <strong>{{ $src['source'] }}</strong>
                                    <span>{{ $src['visits'] }} visites ({{ $src['share'] }}%)</span>
                                </div>
                                <div class="analytics-bar-track">
                                    <div class="analytics-bar-fill" style="width: {{ max(4, $src['share']) }}%;"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="adrin-panel-card">
                <h3 class="panel-title">Villes les plus actives (Maroc)</h3>
                @if($topCities->isEmpty())
                    <p class="ops-muted">Aucune commande sur cette période.</p>
                @else
                    <div class="analytics-bars-list">
                        @foreach($topCities as $city)
                            <div class="analytics-bar-row">
                                <div class="analytics-bar-head">
                                    <strong>{{ $city['city'] }}</strong>
                                    <span>{{ $city['orders_count'] }} cmd ({{ $city['share'] }}%) · <strong>{{ number_format($city['total_revenue'], 0, ',', ' ') }} MAD</strong></span>
                                </div>
                                <div class="analytics-bar-track">
                                    <div class="analytics-bar-fill fill-carbon" style="width: {{ max(6, $city['share']) }}%;"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <!-- Most Viewed Products Report -->
        <div class="adrin-panel-card">
            <h3 class="panel-title">Produits les plus visités (Vues, Paniers &amp; Commandes)</h3>
            <table class="adrin-mini-table">
                <thead>
                    <tr>
                        <th>Modèle</th>
                        <th>Collection</th>
                        <th>Vues produit</th>
                        <th>Ajouts panier</th>
                        <th>Commandés</th>
                        <th>Stock</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($topProducts as $prod)
                        @php $vPct = round(($prod['views'] / $maxProdViews) * 100); @endphp
                        <tr>
                            <td>
                                <div style="display:flex;align-items:center;gap:0.65rem;">
                                    <img src="{{ $prod['thumb'] }}" alt="{{ $prod['name'] }}" style="width:36px;height:40px;object-fit:cover;border-radius:4px;" />
                                    <div>
                                        <strong>{{ $prod['name'] }}</strong><br/>
                                        <small class="ops-muted">{{ number_format($prod['price'], 0, ',', ' ') }} MAD</small>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $prod['collection'] }}</td>
                            <td style="min-width:140px;">
                                <strong>{{ $prod['views'] }}</strong>
                                <div class="analytics-bar-track" style="margin-top:4px;">
                                    <div class="analytics-bar-fill" style="width: {{ max(3, $vPct) }}%;"></div>
                                </div>
                            </td>
                            <td>{{ $prod['carts'] }}</td>
                            <td><strong>{{ $prod['sold'] }}</strong></td>
                            <td>{{ $prod['stock'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- 7-Day Activity Chart + Recent Live Log -->
        <div class="adrin-two-col">
            <div class="adrin-panel-card">
                <h3 class="panel-title">Évolution des visites (7 derniers jours)</h3>
                <div class="adrin-bar-chart">
                    @foreach($dailySeries as $pt)
                        @php $pct = max(8, round(($pt['visits'] / $maxDailyVisits) * 100)); @endphp
                        <div class="bar-col">
                            <span class="bar-num">{{ $pt['visits'] }}</span>
                            <div class="bar-track">
                                <div class="bar-fill" style="height: {{ $pct }}%;"></div>
                            </div>
                            <span class="bar-day">{{ $pt['label'] }}</span>
                            @if($pt['orders'] > 0)
                                <span class="bar-ord">{{ $pt['orders'] }} cmd</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="adrin-panel-card">
                <h3 class="panel-title">Flux récent des visites &amp; événements</h3>
                <table class="adrin-mini-table">
                    <thead>
                        <tr>
                            <th>Page</th>
                            <th>Événement</th>
                            <th>Appareil</th>
                            <th>Il y a</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentVisits->take(8) as $v)
                            <tr>
                                <td><code>{{ $v->path }}</code></td>
                                <td><span class="ev-badge ev-{{ $v->event_type }}">{{ $v->event_type }}</span></td>
                                <td>{{ ucfirst($v->device_type) }}</td>
                                <td>{{ $v->created_at?->diffForHumans() }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
