<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>ADRIN Impression — {{ strtoupper($type) }}</title>
  <style>
    @php
      $pageSize = match ($type) {
          'shipping_label' => '100mm 150mm',
          'preparation_slip' => 'A5 portrait',
          default => 'A4 portrait',
      };
    @endphp
    @page { size: {{ $pageSize }}; margin: {{ $type === 'shipping_label' ? '4mm' : '12mm' }}; }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
      color: #1A1A18;
      background: #E8E8E4;
      line-height: 1.45;
    }
    .print-toolbar {
      position: sticky;
      top: 0;
      z-index: 50;
      background: #242421;
      color: #F3F2ED;
      padding: 0.75rem 1.5rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 1rem;
    }
    .print-toolbar-left { font-size: 0.85rem; display: flex; align-items: center; gap: 0.75rem; }
    .print-badge { background: #B34D30; padding: 0.2rem 0.55rem; border-radius: 4px; font-size: 0.72rem; font-weight: 700; text-transform: uppercase; }
    .print-btn {
      background: #B34D30;
      color: #fff;
      border: none;
      padding: 0.55rem 1.25rem;
      border-radius: 6px;
      font-weight: 600;
      font-size: 0.84rem;
      cursor: pointer;
    }
    .print-btn.secondary { background: rgba(255,255,255,0.12); margin-inline-end: 0.5rem; text-decoration: none; }
    .sheet-wrap { padding: 1.5rem 1rem 3rem; display: grid; gap: 1.5rem; justify-items: center; }

    .sheet {
      background: #fff;
      width: {{ $type === 'shipping_label' ? '100mm' : ($type === 'preparation_slip' ? '148mm' : '210mm') }};
      min-height: {{ $type === 'shipping_label' ? '148mm' : ($type === 'preparation_slip' ? '200mm' : '270mm') }};
      padding: {{ $type === 'shipping_label' ? '5mm' : '14mm' }};
      box-shadow: 0 10px 30px rgba(0,0,0,0.12);
      page-break-after: always;
      position: relative;
    }
    .sheet:last-child { page-break-after: auto; }

    /* Standard A4/A5 Header */
    .doc-head { display: flex; justify-content: space-between; align-items: flex-start; padding-bottom: 14px; border-bottom: 2px solid #242421; margin-bottom: 18px; }
    .brand-mark { font-size: 1.5rem; font-weight: 700; letter-spacing: 0.28em; }
    .company-meta { font-size: 0.76rem; color: #555; margin-top: 4px; }
    .doc-title-box { text-align: right; }
    .doc-title { font-size: 1.2rem; font-weight: 800; color: #B34D30; text-transform: uppercase; letter-spacing: 0.04em; }
    .doc-num { font-size: 0.85rem; font-weight: 700; margin-top: 3px; }
    .doc-date { font-size: 0.75rem; color: #666; }

    .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 18px; }
    .info-box { border: 1px solid #DDD; padding: 10px 12px; border-radius: 4px; font-size: 0.8rem; }
    .info-box h4 { font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.1em; color: #77796D; margin-bottom: 6px; }
    .info-box strong { display: block; font-size: 0.9rem; margin-bottom: 2px; }

    table.doc-table { width: 100%; border-collapse: collapse; margin-bottom: 18px; font-size: 0.8rem; }
    table.doc-table th { background: #242421; color: #fff; text-align: left; padding: 8px 10px; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.06em; }
    table.doc-table td { padding: 9px 10px; border-bottom: 1px solid #E5E5E0; vertical-align: top; }
    table.doc-table .num { text-align: right; white-space: nowrap; }

    .totals-wrap { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; margin-top: 12px; }
    .totals-box { width: 250px; border-top: 1px solid #DDD; padding-top: 8px; font-size: 0.82rem; }
    .totals-row { display: flex; justify-content: space-between; padding: 3px 0; }
    .totals-row.grand { border-top: 2px solid #242421; margin-top: 6px; padding-top: 7px; font-size: 1rem; font-weight: 800; color: #B34D30; }

    .qc-box { margin-top: 16px; border: 1px dashed #999; padding: 10px 12px; font-size: 0.78rem; }
    .qc-box h4 { font-size: 0.72rem; text-transform: uppercase; margin-bottom: 6px; }
    .qc-list { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; }
    .qc-item { display: flex; align-items: center; gap: 6px; }
    .qc-square { width: 12px; height: 12px; border: 1.5px solid #242421; display: inline-block; }

    .doc-foot { margin-top: 24px; padding-top: 10px; border-top: 1px solid #DDD; font-size: 0.7rem; color: #666; display: flex; justify-content: space-between; }

    /* Thermal Shipping Label 100x150mm */
    .label-box { border: 2px solid #111; height: 100%; display: flex; flex-direction: column; justify-content: space-between; padding: 4mm; }
    .label-top { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #111; padding-bottom: 3mm; }
    .label-brand { font-size: 1.15rem; font-weight: 800; letter-spacing: 0.22em; }
    .label-carrier { font-size: 0.72rem; font-weight: 700; text-transform: uppercase; border: 1.5px solid #111; padding: 2px 6px; }
    .label-city { font-size: 1.35rem; font-weight: 900; text-transform: uppercase; letter-spacing: 0.04em; background: #111; color: #fff; padding: 2.5mm 3mm; text-align: center; margin: 3mm 0; }
    .label-dest { font-size: 0.8rem; border-bottom: 1.5px dashed #111; padding-bottom: 3mm; }
    .label-dest strong { display: block; font-size: 0.98rem; margin-bottom: 2px; }
    .label-cod { display: flex; justify-content: space-between; align-items: center; border: 2px solid #111; padding: 2.5mm 3mm; margin: 3mm 0; }
    .label-cod span { font-size: 0.7rem; font-weight: 700; text-transform: uppercase; }
    .label-cod strong { font-size: 1.25rem; font-weight: 900; }
    .label-items { font-size: 0.72rem; margin-bottom: 3mm; }
    .label-barcode { text-align: center; padding-top: 2mm; border-top: 1.5px solid #111; }
    .label-barcode small { display: block; font-size: 0.74rem; font-weight: 700; letter-spacing: 0.14em; margin-top: 2px; }

    @media print {
      body { background: #fff; }
      .print-toolbar { display: none !important; }
      .sheet-wrap { padding: 0; gap: 0; }
      .sheet { box-shadow: none; width: 100%; min-height: auto; padding: 0; }
    }
  </style>
</head>
<body>
  <div class="print-toolbar">
    <div class="print-toolbar-left">
      <span class="print-badge">{{ $type === 'manifest' ? 'Manifeste A4' : (\App\Models\OrderDocument::TYPES[$type] ?? $type) }}</span>
      <span>Prêt à imprimer ou enregistrer en PDF (Ctrl + P)</span>
    </div>
    <div>
      <a href="{{ url('/admin/orders') }}" class="print-btn secondary">← Retour Commandes</a>
      <button type="button" class="print-btn" onclick="window.print()">Imprimer / PDF</button>
    </div>
  </div>

  <div class="sheet-wrap">
    @if($mode === 'manifest')
      <!-- GROUPED SHIPPING MANIFEST (A4) -->
      <section class="sheet">
        <div class="doc-head">
          <div>
            <div class="brand-mark">{{ $settings['brand_name'] ?? 'ADRIN' }}</div>
            <div class="company-meta">
              {{ $settings['company_legal_name'] ?? 'ADRIN ATELIER' }} · {{ $settings['company_address'] ?? 'Casablanca, Maroc' }}
            </div>
          </div>
          <div class="doc-title-box">
            <div class="doc-title">Manifeste d’Expédition Groupé</div>
            <div class="doc-num">{{ $manifestNumber }}</div>
            <div class="doc-date">{{ now()->format('d/m/Y H:i') }} · {{ $orders->count() }} colis</div>
          </div>
        </div>

        <table class="doc-table">
          <thead>
            <tr>
              <th>#</th>
              <th>Référence</th>
              <th>Client & Téléphone</th>
              <th>Ville</th>
              <th>Articles</th>
              <th class="num">COD (MAD)</th>
            </tr>
          </thead>
          <tbody>
            @foreach($orders as $idx => $ord)
              <tr>
                <td>{{ $idx + 1 }}</td>
                <td><strong>{{ $ord->reference }}</strong></td>
                <td>{{ $ord->customer_name }}<br/><small>{{ $ord->customer_phone }}</small></td>
                <td><strong>{{ $ord->city }}</strong></td>
                <td>{{ $ord->items_summary }}</td>
                <td class="num"><strong>{{ number_format((float) $ord->total, 0, ',', ' ') }}</strong></td>
              </tr>
            @endforeach
          </tbody>
        </table>

        <div class="totals-wrap">
          <div>{!! $barcodeSvg !!}<small style="font-size:0.72rem;letter-spacing:0.12em;">{{ $manifestNumber }}</small></div>
          <div class="totals-box">
            <div class="totals-row"><span>Nombre total de colis</span><strong>{{ $orders->count() }}</strong></div>
            <div class="totals-row grand"><span>Total COD à encaisser</span><strong>{{ number_format((float) $orders->sum('total'), 0, ',', ' ') }} MAD</strong></div>
          </div>
        </div>

        <div class="info-grid" style="margin-top:24px;">
          <div class="info-box" style="min-height:70px;"><h4>Signature Atelier ADRIN</h4></div>
          <div class="info-box" style="min-height:70px;"><h4>Signature & Cachet Transporteur</h4></div>
        </div>
      </section>
    @else
      @foreach($records as $rec)
        @php
          $order = $rec['order'];
          $doc = $rec['document'];
          $snap = $doc->snapshot ?? [];
          $companyName = $snap['company_legal_name'] ?? ($settings['company_legal_name'] ?? 'ADRIN ATELIER');
          $companyAddr = $snap['company_address'] ?? ($settings['company_address'] ?? 'Casablanca, Maroc');
          $companyIce = $snap['company_ice'] ?? ($settings['company_ice'] ?? '');
          $companyRc = $snap['company_rc'] ?? ($settings['company_rc'] ?? '');
        @endphp

        @if($type === 'shipping_label')
          <!-- THERMAL SHIPPING LABEL 100x150mm -->
          <section class="sheet">
            <div class="label-box">
              <div>
                <div class="label-top">
                  <span class="label-brand">{{ $settings['brand_name'] ?? 'ADRIN' }}</span>
                  <span class="label-carrier">{{ $order->carrier_name ?: 'LIVRAISON COD' }}</span>
                </div>
                <div class="label-city">{{ $order->city }}</div>
                <div class="label-dest">
                  <small style="text-transform:uppercase;font-weight:700;color:#555;">Destinataire</small>
                  <strong>{{ $order->customer_name }}</strong>
                  <div>Tél : <strong>{{ $order->customer_phone }}</strong></div>
                  <div style="margin-top:3px;">{{ $order->address }}</div>
                </div>
                <div class="label-cod">
                  <span>Montant à encaisser (COD)</span>
                  <strong>{{ number_format((float) $order->total, 0, ',', ' ') }} MAD</strong>
                </div>
                <div class="label-items">
                  <strong>Contenu ({{ $order->items->sum('quantity') }}) :</strong> {{ $order->items_summary }}
                </div>
              </div>
              <div class="label-barcode">
                {!! $rec['barcodeSvg'] !!}
                <small>{{ $order->reference }} · {{ $doc->document_number }}</small>
                <div style="font-size:0.62rem;color:#555;margin-top:2px;">Expéditeur : {{ $companyName }} · {{ $companyAddr }}</div>
              </div>
            </div>
          </section>
        @else
          <!-- A4/A5 INVOICE / DELIVERY NOTE / PREPARATION SLIP -->
          <section class="sheet">
            <div class="doc-head">
              <div>
                <div class="brand-mark">{{ $settings['brand_name'] ?? 'ADRIN' }}</div>
                <div class="company-meta">
                  <strong>{{ $companyName }}</strong><br/>
                  {{ $companyAddr }}
                  @if($companyIce) · ICE : {{ $companyIce }} @endif
                  @if($companyRc) · RC : {{ $companyRc }} @endif
                </div>
              </div>
              <div class="doc-title-box">
                <div class="doc-title">
                  @if($type === 'invoice') Facture
                  @elseif($type === 'delivery_note') Bon de Livraison
                  @else Bon de Préparation & QC
                  @endif
                </div>
                <div class="doc-num">{{ $doc->document_number }}</div>
                <div class="doc-date">
                  Émis le {{ $doc->issued_at?->format('d/m/Y H:i') }}
                  @if($doc->reprint_count > 0) · Duplicata #{{ $doc->reprint_count }} @endif
                </div>
              </div>
            </div>

            <div class="info-grid">
              <div class="info-box">
                <h4>Client & Destination</h4>
                <strong>{{ $order->customer_name }}</strong>
                <div>Tél : {{ $order->customer_phone }}</div>
                <div>{{ $order->address }}</div>
                <div><strong>{{ $order->city }}</strong>, Maroc</div>
              </div>
              <div class="info-box">
                <h4>Détails Commande</h4>
                <strong>Réf : {{ $order->reference }}</strong>
                <div>Date : {{ $order->created_at->format('d/m/Y H:i') }}</div>
                <div>Paiement : Paiement à la livraison (COD)</div>
                @if($order->carrier_name)<div>Transporteur : {{ $order->carrier_name }} @if($order->tracking_number) ({{ $order->tracking_number }}) @endif</div>@endif
              </div>
            </div>

            <table class="doc-table">
              <thead>
                <tr>
                  <th>Désignation & Variante</th>
                  <th>SKU</th>
                  <th class="num">Qté</th>
                  @if($type !== 'preparation_slip')
                    <th class="num">Prix Unit.</th>
                    <th class="num">Total (MAD)</th>
                  @endif
                </tr>
              </thead>
              <tbody>
                @foreach($order->items as $item)
                  <tr>
                    <td><strong>{{ $item->product_name }}</strong><br/><small>{{ $item->color_name ?: 'Standard' }}</small></td>
                    <td>{{ $item->sku ?: '—' }}</td>
                    <td class="num"><strong>{{ $item->quantity }}</strong></td>
                    @if($type !== 'preparation_slip')
                      <td class="num">{{ number_format((float) $item->unit_price, 0, ',', ' ') }}</td>
                      <td class="num"><strong>{{ number_format((float) $item->line_total, 0, ',', ' ') }}</strong></td>
                    @endif
                  </tr>
                @endforeach
              </tbody>
            </table>

            <div class="totals-wrap">
              <div>
                {!! $rec['barcodeSvg'] !!}
                <small style="font-size:0.72rem;letter-spacing:0.14em;">{{ $order->reference }}</small>
              </div>

              @if($type !== 'preparation_slip')
              <div class="totals-box">
                <div class="totals-row"><span>Sous-total</span><strong>{{ number_format((float) $order->subtotal, 0, ',', ' ') }} MAD</strong></div>
                @if((float) $order->discount_amount > 0)
                  <div class="totals-row"><span>Remise</span><strong>-{{ number_format((float) $order->discount_amount, 0, ',', ' ') }} MAD</strong></div>
                @endif
                <div class="totals-row"><span>Frais de livraison</span><strong>{{ number_format((float) $order->shipping_fee, 0, ',', ' ') }} MAD</strong></div>
                <div class="totals-row grand"><span>Total Net à Payer</span><strong>{{ number_format((float) $order->total, 0, ',', ' ') }} MAD</strong></div>
              </div>
              @endif
            </div>

            @if($type === 'preparation_slip')
              <div class="qc-box">
                <h4>Checklist Contrôle Qualité Atelier</h4>
                <div class="qc-list">
                  <div class="qc-item"><span class="qc-square"></span> Conformité modèle & teinte</div>
                  <div class="qc-item"><span class="qc-square"></span> Coutures, matelassage & zip</div>
                  <div class="qc-item"><span class="qc-square"></span> Bouclerie & doublure intactes</div>
                  <div class="qc-item"><span class="qc-square"></span> Pochon ADRIN + emballage scellé</div>
                </div>
              </div>
            @endif

            <div class="doc-foot">
              <span>{{ $companyName }} · Designed &amp; Crafted in Morocco</span>
              <span>Document {{ $doc->document_number }} · {{ $order->reference }}</span>
            </div>
          </section>
        @endif
      @endforeach
    @endif
  </div>
</body>
</html>
