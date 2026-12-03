@props(['title' => null, 'bodyClass' => ''])
@php($locale = app()->getLocale())
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ $title ? $title.' — ' : '' }}{{ \App\Support\Storefront\StoreData::store()['name'] }}</title>
@vite('resources/js/store.ts')
@livewireStyles
</head>
<body class="{{ $bodyClass }}">
{{ $slot }}
{{-- One small toast for every storefront message ("Address saved.", "Added to bag") --}}
<p class="co-toast" role="status" x-data="toast(@js(session('status')))" x-show="text" x-text="text" x-transition.opacity x-cloak
   @toast.window="show($event.detail.message ?? $event.detail)"></p>
@livewireScriptConfig
</body>
</html>
