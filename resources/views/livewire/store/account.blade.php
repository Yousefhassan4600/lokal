<main class="co">
    <x-store.header/>
    <div class="co-title co-account-title">
        <div>
            <p class="co-eyebrow">{{ tr('My account', 'حسابي') }}</p>
            <h1>{{ $customer?->first_name ? tr('Hi, ', 'أهلاً، ').$customer->first_name : tr('Welcome', 'أهلاً بك') }}</h1>
            <p class="co-sub" dir="ltr">{{ $customer?->phone }}</p>
        </div>
        <button type="button" class="co-ghost" wire:click="logout"><x-store.icon name="logout" :size="16" class="co-flip"/>{{ tr('Log out', 'تسجيل الخروج') }}</button>
    </div>

    <div class="co-wrap">
        <nav class="co-tabs" role="tablist">
            @foreach (['orders' => [tr('Orders', 'الطلبات'), 'package', count($orders)], 'addresses' => [tr('Addresses', 'العناوين'), 'pin', count($addresses)], 'profile' => [tr('Profile', 'الملف الشخصي'), 'user', null]] as $key => [$label, $icon, $n])
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')">
                    <x-store.icon :name="$icon" :size="16"/>{{ $label }}@if ($n)<i>{{ $n }}</i>@endif
                </button>
            @endforeach
        </nav>

        @if ($customer && ! $customer->profile_completed)
            <p class="co-note-card">{{ tr('Add your name to finish your profile — you need it to check out.', 'أضف اسمك لإكمال ملفك الشخصي — ستحتاجه لإتمام الطلب.') }}</p>
        @endif

        @if ($tab === 'orders')
            <section class="co-card co-fade" wire:key="tab-orders">
                @if ($orders)
                    <ul class="co-order-list">
                        @foreach ($orders as $o)
                            <li wire:key="order-{{ $o['id'] }}"><a href="/{{ $locale }}/account/orders/{{ $o['id'] }}">
                                <div class="co-order-thumbs">@foreach ($o['images'] as $src)<span><img src="{{ $src }}" alt="" loading="lazy"></span>@endforeach</div>
                                <div class="co-order-info"><strong dir="ltr">{{ $o['invoice'] }}</strong><span>{{ $o['date'] }} · {{ $o['count'] }} {{ tr($o['count'] === 1 ? 'item' : 'items', 'قطعة') }}</span></div>
                                @if ($o['status'])<span class="co-pill is-{{ $o['slug'] ?? 'open' }}">{{ $o['status'] }}</span>@endif
                                <b class="co-order-total">{{ store_money($o['total']) }} <small>{{ $currency }}</small></b>
                                <x-store.icon name="chevron" :size="18" class="co-flip co-chev"/>
                            </a></li>
                        @endforeach
                    </ul>
                @else
                    <div class="co-empty-state"><x-store.icon name="package" :size="30"/><p>{{ tr('No orders yet — your first one will show up here.', 'لا توجد طلبات بعد — سيظهر أول طلب هنا.') }}</p>
                        <a href="/{{ $locale }}?in" class="co-cta is-small">{{ tr('Go shopping', 'تسوّق الآن') }}</a></div>
                @endif
            </section>
        @elseif ($tab === 'addresses')
            <section class="co-fade" wire:key="tab-addresses">
                <div class="co-addr-grid">
                    @foreach ($addresses as $a)
                        @if ($editing === $a['id'])
                            <div class="co-card co-addr-edit" wire:key="edit-{{ $a['id'] }}"><h2>{{ tr('Edit address', 'تعديل العنوان') }}</h2>
                                <livewire:store.address-form :locale="$locale" :address-id="$a['id']" wire:key="form-{{ $a['id'] }}"/></div>
                        @else
                            <article @class(['co-addr', 'is-default' => $a['is_default']]) wire:key="addr-{{ $a['id'] }}">
                                <header><span class="co-tag"><x-store.icon name="pin" :size="13"/>{{ ['work' => tr('Work', 'العمل'), 'other' => tr('Other', 'أخرى')][$a['type']] ?? tr('Home', 'المنزل') }}</span>
                                    @if ($a['is_default'])<span class="co-tag is-gold"><x-store.icon name="star" :size="12"/>{{ tr('Default', 'افتراضي') }}</span>@endif</header>
                                <strong>{{ $a['place'] }}</strong>
                                <p>{{ $a['line'] }}</p>
                                @if ($a['notes'])<p class="co-muted">{{ $a['notes'] }}</p>@endif
                                <footer>
                                    <button type="button" wire:click="edit({{ $a['id'] }})"><x-store.icon name="pencil" :size="14"/>{{ tr('Edit', 'تعديل') }}</button>
                                    @unless ($a['is_default'])<button type="button" wire:click="makeDefault({{ $a['id'] }})"><x-store.icon name="star" :size="14"/>{{ tr('Make default', 'اجعله افتراضياً') }}</button>@endunless
                                    <button type="button" class="is-danger" wire:click="deleteAddress({{ $a['id'] }})" wire:confirm="{{ tr('Delete this address?', 'حذف هذا العنوان؟') }}"><x-store.icon name="trash" :size="14"/>{{ tr('Delete', 'حذف') }}</button>
                                </footer>
                            </article>
                        @endif
                    @endforeach
                    @if ($editing !== 'new')
                        <button type="button" class="co-addr co-addr-add" wire:click="edit('new')"><x-store.icon name="plus" :size="22"/>{{ tr('Add a new address', 'أضف عنواناً جديداً') }}</button>
                    @endif
                </div>
                @if ($editing === 'new')
                    <div class="co-card co-fade"><h2>{{ tr('New address', 'عنوان جديد') }}</h2>
                        <livewire:store.address-form :locale="$locale" :cancellable="(bool) $addresses" wire:key="form-new"/></div>
                @endif
            </section>
        @else
            <section class="co-card co-fade" wire:key="tab-profile">
                <h2>{{ tr('Your details', 'بياناتك') }}</h2>
                <form class="co-fields" wire:submit="saveProfile" novalidate>
                    <label><span>{{ tr('First name', 'الاسم الأول') }}</span><input wire:model="first_name" autocomplete="given-name" @error('first_name') aria-invalid="true" @enderror>@error('first_name')<em>{{ $message }}</em>@enderror</label>
                    <label><span>{{ tr('Last name', 'اسم العائلة') }}</span><input wire:model="last_name" autocomplete="family-name" @error('last_name') aria-invalid="true" @enderror>@error('last_name')<em>{{ $message }}</em>@enderror</label>
                    <label><span>{{ tr('Email (optional)', 'البريد الإلكتروني (اختياري)') }}</span><input type="email" dir="ltr" wire:model="email" autocomplete="email" @error('email') aria-invalid="true" @enderror>@error('email')<em>{{ $message }}</em>@enderror</label>
                    <label><span>{{ tr('Phone (verified)', 'الهاتف (مؤكد)') }}</span><input value="{{ $customer?->phone }}" dir="ltr" readonly disabled></label>
                    <div class="co-form-actions is-wide">
                        <button type="submit" class="co-cta is-small" wire:loading.attr="disabled" wire:target="saveProfile">
                            <span wire:loading.remove wire:target="saveProfile">{{ tr('Save profile', 'حفظ البيانات') }}</span>
                            <span wire:loading wire:target="saveProfile">{{ tr('Saving…', 'جارٍ الحفظ…') }}</span>
                        </button>
                    </div>
                </form>
            </section>
        @endif
    </div>
</main>
