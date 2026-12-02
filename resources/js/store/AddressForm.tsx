import { useForm } from '@inertiajs/react';
import { Briefcase, Home, MapPin } from 'lucide-react';
import type { FormEvent } from 'react';
import { translator, type Address, type City } from './shared';

/** Add or edit a saved address (used on the account page and at checkout). */
export default function AddressForm({ locale, cities, address, onDone, onCancel, compact }: {
    locale: string; cities: City[]; address?: Address | null; onDone?: () => void; onCancel?: () => void; compact?: boolean;
}) {
    const t = translator(locale);
    const form = useForm({
        city_id: address ? String(address.city_id) : '', area_id: address ? String(address.area_id) : '',
        street_name: address?.street_name ?? '', building_name: address?.building_name ?? '', floor_number: address?.floor_number ?? '',
        apartment_number: address?.apartment_number ?? '', notes: address?.notes ?? '', type: address?.type ?? 'home',
        is_default: address?.is_default ?? false, locale,
    });
    const areas = cities.find(c => String(c.id) === form.data.city_id)?.areas ?? [];
    const types = [['home', t('Home', 'المنزل'), Home], ['work', t('Work', 'العمل'), Briefcase], ['other', t('Other', 'أخرى'), MapPin]] as const;

    function submit(event: FormEvent) {
        event.preventDefault();
        const options = { preserveScroll: true, preserveState: true, onSuccess: () => { if (!address) form.reset(); onDone?.(); } };
        if (address) form.put(`/account/addresses/${address.id}`, options);
        else form.post('/account/addresses', options);
    }
    const err = (key: keyof typeof form.data) => form.errors[key] && <em>{form.errors[key]}</em>;

    return <form className={'co-fields co-address-form' + (compact ? ' is-compact' : '')} onSubmit={submit} noValidate>
        <div className="co-chips is-wide" role="radiogroup" aria-label={t('Address type', 'نوع العنوان')}>
            {types.map(([value, label, Icon]) => <button type="button" key={value} role="radio" aria-checked={form.data.type === value}
                onClick={() => form.setData('type', value)}><Icon size={14}/>{label}</button>)}
        </div>
        <label><span>{t('City', 'المدينة')}</span>
            <select value={form.data.city_id} aria-invalid={!!form.errors.city_id || undefined}
                onChange={e => form.setData(d => ({ ...d, city_id: e.target.value, area_id: '' }))}>
                <option value="" disabled>{t('Choose city', 'اختر المدينة')}</option>
                {cities.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}
            </select>{err('city_id')}</label>
        <label><span>{t('Area', 'المنطقة')}</span>
            <select value={form.data.area_id} disabled={!areas.length} aria-invalid={!!form.errors.area_id || undefined}
                onChange={e => form.setData('area_id', e.target.value)}>
                <option value="" disabled>{t('Choose area', 'اختر المنطقة')}</option>
                {areas.map(a => <option key={a.id} value={a.id}>{a.name}</option>)}
            </select>{err('area_id')}</label>
        <label className="is-wide"><span>{t('Street & landmark', 'الشارع وعلامة مميزة')}</span>
            <input value={form.data.street_name} autoComplete="street-address" aria-invalid={!!form.errors.street_name || undefined}
                onChange={e => form.setData('street_name', e.target.value)}/>{err('street_name')}</label>
        <div className="co-row3">
            <label><span>{t('Building', 'العمارة')}</span><input value={form.data.building_name} onChange={e => form.setData('building_name', e.target.value)}/></label>
            <label><span>{t('Floor', 'الدور')}</span><input inputMode="numeric" value={form.data.floor_number} onChange={e => form.setData('floor_number', e.target.value)}/></label>
            <label><span>{t('Apartment', 'الشقة')}</span><input value={form.data.apartment_number} onChange={e => form.setData('apartment_number', e.target.value)}/></label>
        </div>
        <label className="is-wide"><span>{t('Notes for the courier (optional)', 'ملاحظات للمندوب (اختياري)')}</span>
            <input value={form.data.notes} onChange={e => form.setData('notes', e.target.value)}/></label>
        <label className="co-check is-wide"><input type="checkbox" checked={form.data.is_default} onChange={e => form.setData('is_default', e.target.checked)}/>
            <span>{t('Use as my default address', 'اجعله عنواني الافتراضي')}</span></label>
        <div className="co-form-actions is-wide">
            {onCancel && <button type="button" className="co-ghost" onClick={onCancel}>{t('Cancel', 'إلغاء')}</button>}
            <button type="submit" className="co-cta is-small" disabled={form.processing}>
                {form.processing ? t('Saving…', 'جارٍ الحفظ…') : address ? t('Save changes', 'حفظ التغييرات') : t('Save address', 'حفظ العنوان')}
            </button>
        </div>
    </form>;
}
