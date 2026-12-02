import { Head, Link, router, useForm } from '@inertiajs/react';
import { ChevronRight, LogOut, MapPin, Package, Pencil, Plus, Star, Trash2, UserRound } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import AddressForm from '../store/AddressForm';
import { Flash, money, StoreHeader, translator, type Address, type City, type Customer, type StoreInfo } from '../store/shared';
import './checkout.css';

type OrderRow = { id: number; invoice: string; date: string; total: number; status: string | null; slug: string | null; count: number; images: string[] };
type Props = {
    locale: string; currency: string; store: StoreInfo; tab: 'orders' | 'addresses' | 'profile';
    customer: Customer; addresses: Address[]; cities: City[]; orders: OrderRow[];
};

/** Shopper account: orders, saved addresses and profile in three tabs. */
export default function Account({ locale, currency, store, tab: initialTab, customer, addresses, cities, orders }: Props) {
    const t = translator(locale);
    const ar = locale === 'ar';
    const [tab, setTab] = useState(customer.complete ? initialTab : 'profile');
    const tabs = [
        ['orders', t('Orders', 'الطلبات'), Package, orders.length],
        ['addresses', t('Addresses', 'العناوين'), MapPin, addresses.length],
        ['profile', t('Profile', 'الملف الشخصي'), UserRound, null],
    ] as const;
    const go = (next: typeof tab) => { setTab(next); window.history.replaceState(window.history.state, '', `?tab=${next}`); };

    return <main className="co" dir={ar ? 'rtl' : 'ltr'}>
        <Head title={t('My account', 'حسابي')}/>
        <StoreHeader locale={locale} store={store}/>
        <div className="co-title co-account-title">
            <div>
                <p className="co-eyebrow">{t('My account', 'حسابي')}</p>
                <h1>{customer.first_name ? t(`Hi, ${customer.first_name}`, `أهلاً، ${customer.first_name}`) : t('Welcome', 'أهلاً بك')}</h1>
                <p className="co-sub" dir="ltr">{customer.phone}</p>
            </div>
            <button type="button" className="co-ghost" onClick={() => router.post('/auth/logout', { locale })}><LogOut size={16} className="co-flip"/>{t('Log out', 'تسجيل الخروج')}</button>
        </div>
        <div className="co-wrap">
            <nav className="co-tabs" role="tablist">{tabs.map(([key, label, Icon, n]) => <button key={key} type="button" role="tab"
                aria-selected={tab === key} onClick={() => go(key)}><Icon size={16}/>{label}{n !== null && n > 0 && <i>{n}</i>}</button>)}</nav>

            {!customer.complete && <p className="co-note-card">{t('Add your name to finish your profile — you need it to check out.', 'أضف اسمك لإكمال ملفك الشخصي — ستحتاجه لإتمام الطلب.')}</p>}

            {tab === 'orders' && <section className="co-card co-fade" key="orders">
                {orders.length ? <ul className="co-order-list">{orders.map(o => <li key={o.id}>
                    <Link href={`/${locale}/account/orders/${o.id}`}>
                        <div className="co-order-thumbs">{o.images.map((src, i) => <span key={i}><img src={src} alt="" loading="lazy"/></span>)}</div>
                        <div className="co-order-info">
                            <strong dir="ltr">{o.invoice}</strong>
                            <span>{o.date} · {o.count} {t(o.count === 1 ? 'item' : 'items', 'قطعة')}</span>
                        </div>
                        {o.status && <span className={`co-pill is-${o.slug ?? 'open'}`}>{o.status}</span>}
                        <b className="co-order-total">{money(locale).format(o.total)} <small>{currency}</small></b>
                        <ChevronRight size={18} className="co-flip co-chev"/>
                    </Link>
                </li>)}</ul> : <Empty locale={locale} icon={<Package size={30}/>} text={t('No orders yet — your first one will show up here.', 'لا توجد طلبات بعد — سيظهر أول طلب هنا.')}/>}
            </section>}

            {tab === 'addresses' && <Addresses key="addresses" locale={locale} addresses={addresses} cities={cities}/>}

            {tab === 'profile' && <Profile key="profile" locale={locale} customer={customer}/>}
        </div>
        <Flash/>
    </main>;
}

function Empty({ locale, icon, text }: { locale: string; icon: React.ReactNode; text: string }) {
    const t = translator(locale);
    return <div className="co-empty-state">{icon}<p>{text}</p><Link href={`/${locale}?in`} className="co-cta is-small">{t('Go shopping', 'تسوّق الآن')}</Link></div>;
}

function Addresses({ locale, addresses, cities }: { locale: string; addresses: Address[]; cities: City[] }) {
    const t = translator(locale);
    const [editing, setEditing] = useState<number | 'new' | null>(addresses.length ? null : 'new');
    const label = (type: Address['type']) => type === 'work' ? t('Work', 'العمل') : type === 'other' ? t('Other', 'أخرى') : t('Home', 'المنزل');
    const remove = (a: Address) => {
        if (window.confirm(t('Delete this address?', 'حذف هذا العنوان؟'))) router.delete(`/account/addresses/${a.id}`, { data: { locale }, preserveScroll: true });
    };

    return <section className="co-fade">
        <div className="co-addr-grid">
            {addresses.map(a => editing === a.id
                ? <div className="co-card co-addr-edit" key={a.id}><h2>{t('Edit address', 'تعديل العنوان')}</h2>
                    <AddressForm locale={locale} cities={cities} address={a} onDone={() => setEditing(null)} onCancel={() => setEditing(null)}/></div>
                : <article className={'co-addr' + (a.is_default ? ' is-default' : '')} key={a.id}>
                    <header><span className="co-tag"><MapPin size={13}/>{label(a.type)}</span>{a.is_default && <span className="co-tag is-gold"><Star size={12}/>{t('Default', 'افتراضي')}</span>}</header>
                    <strong>{a.place}</strong>
                    <p>{a.line}</p>
                    {a.notes && <p className="co-muted">{a.notes}</p>}
                    <footer>
                        <button type="button" onClick={() => setEditing(a.id)}><Pencil size={14}/>{t('Edit', 'تعديل')}</button>
                        {!a.is_default && <button type="button" onClick={() => router.post(`/account/addresses/${a.id}/default`, { locale }, { preserveScroll: true })}><Star size={14}/>{t('Make default', 'اجعله افتراضياً')}</button>}
                        <button type="button" className="is-danger" onClick={() => remove(a)}><Trash2 size={14}/>{t('Delete', 'حذف')}</button>
                    </footer>
                </article>)}
            {editing !== 'new' && <button type="button" className="co-addr co-addr-add" onClick={() => setEditing('new')}><Plus size={22}/>{t('Add a new address', 'أضف عنواناً جديداً')}</button>}
        </div>
        {editing === 'new' && <div className="co-card co-fade"><h2>{t('New address', 'عنوان جديد')}</h2>
            <AddressForm locale={locale} cities={cities} onDone={() => setEditing(null)} onCancel={addresses.length ? () => setEditing(null) : undefined}/></div>}
    </section>;
}

function Profile({ locale, customer }: { locale: string; customer: Customer }) {
    const t = translator(locale);
    const form = useForm({ first_name: customer.first_name ?? '', last_name: customer.last_name ?? '', email: customer.email ?? '', locale });
    const submit = (e: FormEvent) => { e.preventDefault(); form.put('/account/profile', { preserveScroll: true }); };
    const err = (key: 'first_name' | 'last_name' | 'email') => form.errors[key] && <em>{form.errors[key]}</em>;
    return <section className="co-card co-fade">
        <h2>{t('Your details', 'بياناتك')}</h2>
        <form className="co-fields" onSubmit={submit} noValidate>
            <label><span>{t('First name', 'الاسم الأول')}</span><input autoComplete="given-name" value={form.data.first_name} aria-invalid={!!form.errors.first_name || undefined} onChange={e => form.setData('first_name', e.target.value)}/>{err('first_name')}</label>
            <label><span>{t('Last name', 'اسم العائلة')}</span><input autoComplete="family-name" value={form.data.last_name} aria-invalid={!!form.errors.last_name || undefined} onChange={e => form.setData('last_name', e.target.value)}/>{err('last_name')}</label>
            <label><span>{t('Email (optional)', 'البريد الإلكتروني (اختياري)')}</span><input type="email" dir="ltr" autoComplete="email" value={form.data.email} aria-invalid={!!form.errors.email || undefined} onChange={e => form.setData('email', e.target.value)}/>{err('email')}</label>
            <label><span>{t('Phone (verified)', 'الهاتف (مؤكد)')}</span><input value={customer.phone} dir="ltr" readOnly disabled/></label>
            <div className="co-form-actions is-wide">
                {form.recentlySuccessful && <span className="co-saved">{t('Saved', 'تم الحفظ')}</span>}
                <button type="submit" className="co-cta is-small" disabled={form.processing || !form.isDirty}>{form.processing ? t('Saving…', 'جارٍ الحفظ…') : t('Save profile', 'حفظ البيانات')}</button>
            </div>
        </form>
    </section>;
}
