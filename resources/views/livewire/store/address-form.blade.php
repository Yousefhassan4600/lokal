<form @class(['co-fields', 'co-address-form', 'is-compact' => $compact]) wire:submit="save" novalidate>
    <div class="co-chips is-wide" role="radiogroup" aria-label="{{ tr('Address type', 'نوع العنوان') }}">
        @foreach (['home' => [tr('Home', 'المنزل'), 'home'], 'work' => [tr('Work', 'العمل'), 'briefcase'], 'other' => [tr('Other', 'أخرى'), 'pin']] as $value => [$label, $icon])
            <button type="button" role="radio" aria-checked="{{ $type === $value ? 'true' : 'false' }}" wire:click="$set('type', '{{ $value }}')"><x-store.icon :name="$icon" :size="14"/>{{ $label }}</button>
        @endforeach
    </div>
    <label><span>{{ tr('City', 'المدينة') }}</span>
        <select wire:model.live="city_id" @error('city_id') aria-invalid="true" @enderror>
            <option value="">{{ tr('Choose city', 'اختر المدينة') }}</option>
            @foreach ($cities as $c)<option value="{{ $c['id'] }}">{{ $c['name'] }}</option>@endforeach
        </select>@error('city_id')<em>{{ $message }}</em>@enderror</label>
    <label><span>{{ tr('Area', 'المنطقة') }}</span>
        <select wire:model="area_id" @disabled(! $areas) @error('area_id') aria-invalid="true" @enderror>
            <option value="">{{ tr('Choose area', 'اختر المنطقة') }}</option>
            @foreach ($areas as $a)<option value="{{ $a['id'] }}">{{ $a['name'] }}</option>@endforeach
        </select>@error('area_id')<em>{{ $message }}</em>@enderror</label>
    <label class="is-wide"><span>{{ tr('Street & landmark', 'الشارع وعلامة مميزة') }}</span>
        <input wire:model="street_name" autocomplete="street-address" @error('street_name') aria-invalid="true" @enderror>@error('street_name')<em>{{ $message }}</em>@enderror</label>
    <div class="co-row3">
        <label><span>{{ tr('Building', 'العمارة') }}</span><input wire:model="building_name"></label>
        <label><span>{{ tr('Floor', 'الدور') }}</span><input wire:model="floor_number" inputmode="numeric"></label>
        <label><span>{{ tr('Apartment', 'الشقة') }}</span><input wire:model="apartment_number"></label>
    </div>
    <label class="is-wide"><span>{{ tr('Notes for the courier (optional)', 'ملاحظات للمندوب (اختياري)') }}</span><input wire:model="notes"></label>
    <label class="co-check is-wide"><input type="checkbox" wire:model="is_default"><span>{{ tr('Use as my default address', 'اجعله عنواني الافتراضي') }}</span></label>
    <div class="co-form-actions is-wide">
        @if ($cancellable)<button type="button" class="co-ghost" wire:click="cancel">{{ tr('Cancel', 'إلغاء') }}</button>@endif
        <button type="submit" class="co-cta is-small" wire:loading.attr="disabled" wire:target="save">
            <span wire:loading.remove wire:target="save">{{ $addressId ? tr('Save changes', 'حفظ التغييرات') : tr('Save address', 'حفظ العنوان') }}</span>
            <span wire:loading wire:target="save">{{ tr('Saving…', 'جارٍ الحفظ…') }}</span>
        </button>
    </div>
</form>
