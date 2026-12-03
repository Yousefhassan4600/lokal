@props(['class' => 'co-account'])
@php
    $customer = auth('customer')->user();
    $customer = $customer?->phone_verified ? $customer : null;
    $initials = $customer ? collect(preg_split('/\s+/', trim((string) $customer->full_name)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('') : '';
    $locale = app()->getLocale();
@endphp
<a href="{{ $customer ? "/{$locale}/account" : "/{$locale}/login" }}" class="{{ $class }}"
   aria-label="{{ $customer ? tr('My account', 'حسابي') : tr('Log in', 'تسجيل الدخول') }}" title="{{ $customer?->full_name ?: tr('Log in', 'تسجيل الدخول') }}">
    @if ($initials)<span>{{ $initials }}</span>@else<x-store.icon name="user" :size="19" :stroke="1.8"/>@endif
</a>
