@extends('layouts.storefront')

@section('title', 'Confirmation ' . $order->reference . ' — ADRIN')

@section('content')
@php $isRtl = app()->getLocale() === 'ar'; @endphp
<section class="section-ivory" style="padding-block: 7rem 5rem;">
    <div class="container" style="max-width:680px;text-align:center;">
        <span class="section-index">{{ $isRtl ? 'تم تأكيد الطلب' : 'CONFIRMATION DE COMMANDE' }}</span>
        <h1 class="editorial-h2">{{ $isRtl ? 'شكراً لثقتكِ بدار ADRIN.' : 'Merci pour votre confiance.' }}</h1>
        <p class="editorial-body" style="margin-inline:auto;">
            {{ $isRtl ? "تم تسجيل طلبك بنجاح، سيتواصل معك فريقنا قريباً لتأكيد التوصيل إلى {$order->city}." : "Votre commande a été enregistrée. Notre équipe prépare votre pièce pour l’expédition vers {$order->city}." }}
        </p>

        <div class="cod-ref-badge">{{ $order->reference }}</div>

        <div class="cod-recap-box" style="text-align:start;margin-bottom:2rem;">
            @foreach($order->items as $item)
                <div class="recap-line">
                    <span>{{ $item->product_name }} ({{ $item->color_name }}) × {{ $item->quantity }}</span>
                    <strong>{{ number_format((float) $item->line_total, 0, ',', ' ') }} MAD</strong>
                </div>
            @endforeach
            <div class="recap-line">
                <span>{{ $isRtl ? 'التوصيل' : 'Livraison' }} ({{ $order->city }})</span>
                @if((float) $order->shipping_fee <= 0)
                    <strong class="is-free-text">{{ $isRtl ? 'مجاني · 0 MAD' : 'GRATUIT · 0 MAD' }}</strong>
                @else
                    <strong>{{ number_format((float) $order->shipping_fee, 0, ',', ' ') }} MAD</strong>
                @endif
            </div>
            @if((float) $order->discount_amount > 0)
                <div class="recap-line">
                    <span>{{ $isRtl ? 'الخصم' : 'Remise' }} ({{ $order->discount_code }})</span>
                    <strong>-{{ number_format((float) $order->discount_amount, 0, ',', ' ') }} MAD</strong>
                </div>
            @endif
            <div class="recap-line total">
                <span>{{ $isRtl ? 'المبلغ عند الاستلام' : 'Total à payer à la livraison' }}</span>
                <strong>{{ number_format((float) $order->total, 0, ',', ' ') }} MAD</strong>
            </div>
        </div>

        <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap;">
            <a href="{{ route('tracking', ['ref' => $order->reference]) }}" class="btn-editorial btn-espresso">{{ $isRtl ? 'تتبع طلبي' : 'Suivre ma commande' }}</a>
            <a href="{{ route('home') }}" class="btn-editorial btn-outline-dark">{{ $isRtl ? 'العودة للمتجر' : 'Retour à la boutique' }}</a>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
  document.addEventListener('DOMContentLoaded', () => {
    window.adrinTrack('Purchase', {
      value: {{ round((float) $order->total, 2) }},
      content_type: 'product',
      content_ids: @json($order->items->pluck('sku')->filter()->values()),
      num_items: {{ (int) $order->items->sum('quantity') }},
      order_id: @json($order->reference),
    }, @json('purchase_' . $order->reference));
  });
</script>
@endpush
