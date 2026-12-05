<x-filament-panels::page>
    <div class="adrin-analytics-wrap">
        <!-- Period Filter Pills -->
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

        <!-- KPI Row -->
        <div class="adrin-kpi-grid">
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
                <span class="kpi-sub">Taux de conversion visiteurs → commandes</span>
            </div>
            <div class="adrin-kpi-card accent">
                <span class="kpi-label">Chiffre d’affaires période</span>
                <strong class="kpi-val">{{ number_format($revenue, 0, ',', ' ') }} MAD</strong>
                <span class="kpi-sub">Commandes actives (hors annulées)</span>
            </div>
        </div>

        <!-- 7-Day Activity Chart + Top Cities -->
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
                <h3 class="panel-title">Villes les plus actives (Maroc)</h3>
                @if($topCities->isEmpty())
                    <p style="color:#6B625A;font-size:0.88rem;">Aucune commande sur cette période.</p>
                @else
                    <table class="adrin-mini-table">
                        <thead>
                            <tr><th>Ville</th><th>Commandes</th><th>CA (MAD)</th></tr>
                        </thead>
                        <tbody>
                            @foreach($topCities as $city)
                                <tr>
                                    <td><strong>{{ $city->city }}</strong></td>
                                    <td>{{ $city->orders_count }}</td>
                                    <td>{{ number_format((float) $city->total_revenue, 0, ',', ' ') }} MAD</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>

        <!-- Top Products Performance -->
        <div class="adrin-panel-card">
            <h3 class="panel-title">Performance par modèle (Vues vs Commandes)</h3>
            <table class="adrin-mini-table">
                <thead>
                    <tr>
                        <th>Modèle</th>
                        <th>Collection</th>
                        <th>Vues produit</th>
                        <th>Quantité commandée</th>
                        <th>Prix</th>
                        <th>Stock</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($topProducts as $prod)
                        <tr>
                            <td><strong>{{ $prod['name'] }}</strong></td>
                            <td>{{ $prod['collection'] }}</td>
                            <td>{{ $prod['views'] }}</td>
                            <td><strong>{{ $prod['sold'] }}</strong></td>
                            <td>{{ number_format($prod['price'], 0, ',', ' ') }} MAD</td>
                            <td>{{ $prod['stock'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Live Visits & Events Log -->
        <div class="adrin-panel-card">
            <h3 class="panel-title">Journal des visites &amp; événements récents</h3>
            <table class="adrin-mini-table">
                <thead>
                    <tr>
                        <th>Page / Chemin</th>
                        <th>Événement</th>
                        <th>Produit</th>
                        <th>Appareil</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentVisits as $v)
                        <tr>
                            <td><code>{{ $v->path }}</code></td>
                            <td><span class="ev-badge ev-{{ $v->event_type }}">{{ $v->event_type }}</span></td>
                            <td>{{ $v->product?->name_fr ?? '—' }}</td>
                            <td>{{ ucfirst($v->device_type) }}</td>
                            <td>{{ $v->created_at?->diffForHumans() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-filament-panels::page>
