@extends('layouts.storefront')

@section('title', 'Suivi de commande — ADRIN')

@section('content')
@php $isRtl = app()->getLocale() === 'ar'; @endphp
<section class="section-ivory tracking-wrap">
    <div class="container tracking-box">
        <span class="section-index">{{ $isRtl ? 'تتبع الطلب' : 'SUIVI DE COMMANDE' }}</span>
        <h1 class="editorial-h2">{{ $isRtl ? 'تتبعي طلبكِ من ADRIN' : 'Suivre votre création ADRIN' }}</h1>
        <p class="editorial-body">{{ $isRtl ? 'أدخلي مرجع الطلب (مثال: ADR-2026-1042) للاطلاع على حالته الحالية.' : 'Saisissez votre référence de commande (ex : ADR-2026-1042) reçue lors de la confirmation.' }}</p>

        <form method="GET" action="{{ route('tracking') }}" class="tracking-form">
            <input type="text" name="ref" value="{{ $searched }}" placeholder="ADR-2026-XXXX" required />
            <button type="submit" class="btn-editorial btn-espresso">{{ $isRtl ? 'تحقق من الحالة' : 'Vérifier le statut' }}</button>
        </form>

        @if($searched !== '')
            <div class="tracking-result">
                @if($order)
                    <div style="margin-bottom:0.65rem;">
                        <strong>{{ $order->reference }}</strong> · {{ $isRtl ? 'الحالة:' : 'Statut :' }}
                        <strong style="color:var(--espresso);">{{ $order->status_label }}</strong>
                    </div>
                    <div style="font-size:0.88rem;color:var(--espresso-soft);">
                        {{ $order->customer_name }} · {{ $order->city }} ·
                        <strong>{{ number_format((float) $order->total, 0, ',', ' ') }} MAD</strong> (COD)
                    </div>
                @else
                    <p style="margin:0;">{{ $isRtl ? "لم يتم العثور على الطلب {$searched}." : "Aucune commande trouvée avec la référence {$searched}." }}</p>
                @endif
            </div>
        @endif
    </div>
</section>
@endsection
