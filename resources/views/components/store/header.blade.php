@props(['backHref' => null, 'backLabel' => null, 'secure' => false])
@php($locale = app()->getLocale())
@php($store = \App\Support\Storefront\StoreData::store())
<header class="co-top">
    <a href="{{ $backHref ?? "/{$locale}?in" }}" class="co-back"><x-store.icon name="arrow-left" :size="17" class="co-flip"/>{{ $backLabel ?? tr('Back to shop', 'العودة للمتجر') }}</a>
    <a href="/{{ $locale }}?in" class="co-brand">@if ($store['logo'])<img src="{{ $store['logo'] }}" alt="{{ $store['name'] }}">@else{{ $store['name'] }}@endif</a>
    <div class="co-top-end">
        @if ($secure)<span class="co-secure"><x-store.icon name="lock" :size="13"/>{{ tr('Secure checkout', 'دفع آمن') }}</span>@endif
        <x-store.account-icon/>
    </div>
</header>
