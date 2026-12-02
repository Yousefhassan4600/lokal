import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Check, Lock, Minus, Plus, Tag, Trash2 } from 'lucide-react';
import { useMemo, useState, type FormEvent } from 'react';
import './checkout.css';

type Item = {
    id: number; name: string; image: string | null; color: { name: string; hex: string } | null; size: string | null;
    price: number; was: number | null; quantity: number; total: number; max: number;
};
type Cart = { items: Item[]; count: number; subtotal: number; discount: number; delivery: number; tax: number; total: number; coupon: string | null };
type Props = {
    locale: string; currency: string; store: { name: string; logo: string | null }; cart: Cart;
    cities: { id: number; name: string; areas: { id: number; name: string }[] }[];
    payments: { id: number; name: string; fee: number; details: string[] }[];
};
type Form = Record<'name' | 'phone' | 'email' | 'city_id' | 'area_id' | 'street_name' | 'building_name' | 'floor_number' | 'apartment_number' | 'notes', string>;

const xsrf = () => decodeURIComponent(document.cookie.split('; ').find(c => c.startsWith('XSRF-TOKEN='))?.slice(11) ?? '');

/** Light checkout: no 3D, one small CSS file, every change saved straight to the session cart. */
export default function Checkout({ locale, currency, store, cart: initial, cities, payments }: Props) {
    const ar = locale === 'ar';
    const t = (en: string, arabic: string) => ar ? arabic : en;
    const money = useMemo(() => new Intl.NumberFormat(ar ? 'ar-EG' : 'en-US', { maximumFractionDigits: 2 }), [ar]);
    const price = (value: number) => <>{money.format(value)} <small>{currency}</small></>;

    const [cart, setCart] = useState(initial);
    const [busy, setBusy] = useState<string | null>(null);
    const [error, setError] = useState<string | null>(null);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [code, setCode] = useState('');
    const [payment, setPayment] = useState(payments[0]?.id ?? 0);
    const [done, setDone] = useState<{ invoice: string; total: number } | null>(null);
    const [form, setForm] = useState<Form>({ name: '', phone: '', email: '', city_id: '', area_id: '', street_name: '', building_name: '', floor_number: '', apartment_number: '', notes: '' });
    const areas = cities.find(c => String(c.id) === form.city_id)?.areas ?? [];
    const fee = payments.find(p => p.id === payment)?.fee ?? 0;
    const chosen = payments.find(p => p.id === payment);

    async function send<T>(key: string, url: string, method: string, body: object): Promise<T | null> {
        setBusy(key); setError(null);
        try {
            const response = await fetch(`${url}?locale=${locale}`, {
                method, credentials: 'same-origin', body: JSON.stringify(body),
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-XSRF-TOKEN': xsrf() },
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                if (data.errors) setErrors(Object.fromEntries(Object.entries(data.errors as Record<string, string[]>).map(([k, v]) => [k, v[0]])));
                throw new Error(data.message || t('Something went wrong. Please try again.', 'حدث خطأ، حاول مرة أخرى.'));
            }
            return data as T;
        } catch (e) {
            setError(e instanceof Error ? e.message : String(e));
            return null;
        } finally { setBusy(null); }
    }

    const setQuantity = async (item: Item, quantity: number) => {
        const next = await send<Cart>(`item-${item.id}`, `/cart/items/${item.id}`, 'PATCH', { quantity });
        if (next) setCart(next);
    };
    const applyCoupon = async (value: string) => {
        const next = await send<Cart>('coupon', '/cart/coupon', 'POST', { code: value });
        if (next) { setCart(next); setCode(''); }
    };
    const field = (key: keyof Form) => ({
        value: form[key], 'aria-invalid': !!errors[key] || undefined,
        onChange: (e: { target: { value: string } }) => {
            setForm(f => ({ ...f, [key]: e.target.value, ...(key === 'city_id' ? { area_id: '' } : {}) }));
            setErrors(({ [key]: _, ...rest }) => rest);
        },
    });
    async function placeOrder(event: FormEvent) {
        event.preventDefault(); setErrors({});
        const result = await send<{ invoice: string; total: number }>('place', '/checkout', 'POST', { ...form, payment_method_id: payment });
        if (result) { setDone(result); window.scrollTo({ top: 0, behavior: 'smooth' }); }
    }

    // Back links land straight in the hall (no street, no walk-in).
    const shop = `/${locale}?in`;
    const header = <header className="co-top">
        <Link href={shop} className="co-back"><ArrowLeft size={17}/>{t('Back to shop', 'العودة للمتجر')}</Link>
        <Link href={shop} className="co-brand">{store.logo ? <img src={store.logo} alt={store.name}/> : store.name}</Link>
        <span className="co-secure"><Lock size={13}/>{t('Secure checkout', 'دفع آمن')}</span>
    </header>;

    if (done) return <main className="co" dir={ar ? 'rtl' : 'ltr'}>
        <Head title={t('Order placed', 'تم الطلب')}/>{header}
        <section className="co-done">
            <div className="co-done-mark"><Check size={38} strokeWidth={2.4}/></div>
            <p className="co-eyebrow">{t('Order confirmed', 'تم تأكيد الطلب')}</p>
            <h1>{t('Thank you!', 'شكراً لك!')}</h1>
            <p>{t('We received your order and will call you to confirm delivery.', 'استلمنا طلبك وسنتصل بك لتأكيد التوصيل.')}</p>
            <dl><div><dt>{t('Order number', 'رقم الطلب')}</dt><dd>{done.invoice}</dd></div><div><dt>{t('Total', 'الإجمالي')}</dt><dd>{price(done.total)}</dd></div></dl>
            <Link href={shop} className="co-cta">{t('Continue shopping', 'متابعة التسوق')}</Link>
        </section>
    </main>;

    if (!cart.items.length) return <main className="co" dir={ar ? 'rtl' : 'ltr'}>
        <Head title={t('Your bag', 'حقيبتك')}/>{header}
        <section className="co-done co-empty">
            <img src="/showroom/bag.webp" alt="" width={96} height={140}/>
            <h1>{t('Your bag is empty', 'حقيبتك فارغة')}</h1>
            <p>{t('Walk back into the shop and pick something you love.', 'عد إلى المتجر واختر ما يعجبك.')}</p>
            <Link href={shop} className="co-cta">{t('Back to shop', 'العودة للمتجر')}</Link>
        </section>
    </main>;

    return <main className="co" dir={ar ? 'rtl' : 'ltr'}>
        <Head title={t('Checkout', 'إتمام الطلب')}/>{header}
        <div className="co-title">
            <p className="co-eyebrow">{t('Checkout', 'إتمام الطلب')}</p>
            <h1>{t('Your bag', 'حقيبتك')} <span>{cart.count}</span></h1>
        </div>
        <form className="co-grid" onSubmit={placeOrder} noValidate>
            <div className="co-main">
                <section className="co-card">
                    <h2><i>01</i>{t('Items', 'المنتجات')}</h2>
                    <ul className="co-items">{cart.items.map(item => <li key={item.id} className={busy === `item-${item.id}` ? 'is-busy' : ''}>
                        <div className="co-thumb">{item.image && <img src={item.image} alt="" loading="lazy" decoding="async"/>}</div>
                        <div className="co-info">
                            <strong>{item.name}</strong>
                            <span className="co-meta">
                                {item.color && <span><i style={{ background: item.color.hex }}/>{item.color.name}</span>}
                                {item.size && <span className="co-size">{item.size}</span>}
                            </span>
                            <span className="co-unit">{price(item.price)}{item.was && <s>{money.format(item.was)}</s>}</span>
                        </div>
                        <div className="co-qty" aria-label={t('Quantity', 'الكمية')}>
                            <button type="button" onClick={() => setQuantity(item, item.quantity - 1)} disabled={!!busy} aria-label={t('Less', 'أقل')}>{item.quantity > 1 ? <Minus size={14}/> : <Trash2 size={14}/>}</button>
                            <output>{item.quantity}</output>
                            <button type="button" onClick={() => setQuantity(item, item.quantity + 1)} disabled={!!busy || item.quantity >= item.max} aria-label={t('More', 'أكثر')}><Plus size={14}/></button>
                        </div>
                        <b className="co-line">{price(item.total)}</b>
                    </li>)}</ul>
                </section>

                <section className="co-card">
                    <h2><i>02</i>{t('Delivery', 'التوصيل')}</h2>
                    <div className="co-fields">
                        <label className="is-wide"><span>{t('Full name', 'الاسم بالكامل')}</span><input autoComplete="name" required {...field('name')}/>{errors.name && <em>{errors.name}</em>}</label>
                        <label><span>{t('Phone', 'رقم الهاتف')}</span><input type="tel" inputMode="tel" autoComplete="tel" dir="ltr" required {...field('phone')}/>{errors.phone && <em>{errors.phone}</em>}</label>
                        <label><span>{t('Email (optional)', 'البريد (اختياري)')}</span><input type="email" autoComplete="email" dir="ltr" {...field('email')}/>{errors.email && <em>{errors.email}</em>}</label>
                        <label><span>{t('City', 'المدينة')}</span><select required {...field('city_id')}>
                            <option value="" disabled>{t('Choose city', 'اختر المدينة')}</option>
                            {cities.map(c => <option key={c.id} value={c.id}>{c.name}</option>)}
                        </select>{errors.city_id && <em>{errors.city_id}</em>}</label>
                        <label><span>{t('Area', 'المنطقة')}</span><select required disabled={!areas.length} {...field('area_id')}>
                            <option value="" disabled>{t('Choose area', 'اختر المنطقة')}</option>
                            {areas.map(a => <option key={a.id} value={a.id}>{a.name}</option>)}
                        </select>{errors.area_id && <em>{errors.area_id}</em>}</label>
                        <label className="is-wide"><span>{t('Street & landmark', 'الشارع وعلامة مميزة')}</span><input autoComplete="street-address" required {...field('street_name')}/>{errors.street_name && <em>{errors.street_name}</em>}</label>
                        <div className="co-row3">
                            <label><span>{t('Building', 'العمارة')}</span><input {...field('building_name')}/></label>
                            <label><span>{t('Floor', 'الدور')}</span><input inputMode="numeric" {...field('floor_number')}/></label>
                            <label><span>{t('Apartment', 'الشقة')}</span><input {...field('apartment_number')}/></label>
                        </div>
                        <label className="is-wide"><span>{t('Notes for the courier (optional)', 'ملاحظات للمندوب (اختياري)')}</span><textarea rows={2} {...field('notes')}/></label>
                    </div>
                </section>

                <section className="co-card">
                    <h2><i>03</i>{t('Payment', 'الدفع')}</h2>
                    <div className="co-pay" role="radiogroup">{payments.map(p => <label key={p.id} className={p.id === payment ? 'is-on' : ''}>
                        <input type="radio" name="payment" checked={p.id === payment} onChange={() => setPayment(p.id)}/>
                        <span className="co-dot"/>
                        <span>{p.name}{p.fee > 0 && <small>+ {money.format(p.fee)} {currency}</small>}</span>
                    </label>)}</div>
                    {chosen && chosen.details.length > 0 && <p className="co-note">{t('Transfer to', 'حوّل إلى')}: <b dir="ltr">{chosen.details.join(' · ')}</b></p>}
                </section>
            </div>

            <aside className="co-summary">
                <h2>{t('Summary', 'الملخص')}</h2>
                <dl>
                    <div><dt>{t('Subtotal', 'المجموع الفرعي')}</dt><dd>{price(cart.subtotal)}</dd></div>
                    {cart.discount > 0 && <div className="is-save"><dt>{t('Coupon', 'الكوبون')} · {cart.coupon}<button type="button" onClick={() => applyCoupon('')}>{t('Remove', 'إزالة')}</button></dt><dd>− {price(cart.discount)}</dd></div>}
                    <div><dt>{t('Delivery', 'التوصيل')}</dt><dd>{cart.delivery > 0 ? price(cart.delivery) : t('Free', 'مجاني')}</dd></div>
                    {fee > 0 && <div><dt>{t('Payment fee', 'رسوم الدفع')}</dt><dd>{price(fee)}</dd></div>}
                    <div className="co-total"><dt>{t('Total', 'الإجمالي')}</dt><dd>{price(cart.total + fee)}</dd></div>
                </dl>
                {cart.tax > 0 && <p className="co-tax">{t('Includes VAT', 'شامل ضريبة القيمة المضافة')} {money.format(cart.tax)} {currency}</p>}
                {!cart.coupon && <div className="co-coupon">
                    <Tag size={15}/>
                    <input value={code} onChange={e => setCode(e.target.value)} placeholder={t('Coupon code', 'كود الخصم')} dir="ltr"
                        onKeyDown={e => { if (e.key === 'Enter') { e.preventDefault(); if (code.trim()) applyCoupon(code.trim()); } }}/>
                    <button type="button" disabled={!code.trim() || !!busy} onClick={() => applyCoupon(code.trim())}>{t('Apply', 'تطبيق')}</button>
                </div>}
                {error && <p className="co-error" role="alert">{error}</p>}
                <button type="submit" className="co-cta" disabled={!!busy}>
                    {busy === 'place' ? t('Placing order…', 'جارٍ تنفيذ الطلب…') : <>{t('Place order', 'تأكيد الطلب')} · {price(cart.total + fee)}</>}
                </button>
            </aside>
        </form>
    </main>;
}
