import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowRight, Phone, ShieldCheck } from 'lucide-react';
import { useEffect, useRef, useState, type FormEvent } from 'react';
import { Flash, StoreHeader, translator, type StoreInfo } from '../store/shared';
import './checkout.css';

type Props = {
    locale: string; screen: 'login' | 'register' | 'verify'; store: StoreInfo;
    phone: string | null; mode: 'login' | 'register'; resendIn: number; prefill: { phone?: string } | [];
};

/** Phone sign in: login / register → 4-digit code. Light page, no 3D. */
export default function Auth(props: Props) {
    const { locale, screen, store } = props;
    const t = translator(locale);
    const ar = locale === 'ar';
    const title = screen === 'login' ? t('Log in', 'تسجيل الدخول') : screen === 'register' ? t('Create account', 'إنشاء حساب') : t('Verify your number', 'تأكيد رقمك');

    return <main className="co co-auth-page" dir={ar ? 'rtl' : 'ltr'}>
        <Head title={title}/>
        <StoreHeader locale={locale} store={store}/>
        <div className="co-auth">
            <aside className="co-auth-art" aria-hidden="true">
                <p className="co-eyebrow">{store.name}</p>
                <h2>{screen === 'register' ? t('Your own corner of the shop.', 'ركنك الخاص في المتجر.') : t('Step back inside.', 'عُد إلى الداخل.')}</h2>
                <p>{t('Save your addresses, follow your orders and check out in seconds.', 'احفظ عناوينك، تابع طلباتك وأتمم الشراء في ثوانٍ.')}</p>
                <img src="/showroom/bag.webp" alt="" width={150} height={218}/>
                <i className="co-blob a"/><i className="co-blob b"/>
            </aside>
            <section className="co-auth-card" key={screen}>
                {screen === 'verify' ? <Verify {...props}/> : <PhoneForm {...props}/>}
            </section>
        </div>
        <Flash/>
    </main>;
}

function PhoneForm({ locale, screen, prefill }: Props) {
    const t = translator(locale);
    const register = screen === 'register';
    const form = useForm({
        mode: screen, locale, phone: (!Array.isArray(prefill) && prefill.phone) || '',
        first_name: '', last_name: '', email: '', terms: false,
    });
    const submit = (e: FormEvent) => { e.preventDefault(); form.post('/auth/send', { preserveScroll: true }); };
    const err = (key: 'phone' | 'first_name' | 'last_name' | 'email' | 'terms') => form.errors[key] && <em>{form.errors[key]}</em>;

    return <>
        <p className="co-eyebrow">{register ? t('New here', 'جديد هنا') : t('Welcome back', 'أهلاً بعودتك')}</p>
        <h1>{register ? t('Create your account', 'أنشئ حسابك') : t('Log in', 'تسجيل الدخول')}</h1>
        <p className="co-sub">{register ? t('It takes a minute — we’ll text you a code to confirm your number.', 'دقيقة واحدة — سنرسل لك رمزاً لتأكيد رقمك.')
            : t('Enter your phone number and we’ll send you a code.', 'أدخل رقم هاتفك وسنرسل لك رمزاً.')}</p>
        <form className="co-fields" onSubmit={submit} noValidate>
            {register && <>
                <label><span>{t('First name', 'الاسم الأول')}</span><input autoComplete="given-name" value={form.data.first_name}
                    aria-invalid={!!form.errors.first_name || undefined} onChange={e => form.setData('first_name', e.target.value)}/>{err('first_name')}</label>
                <label><span>{t('Last name', 'اسم العائلة')}</span><input autoComplete="family-name" value={form.data.last_name}
                    aria-invalid={!!form.errors.last_name || undefined} onChange={e => form.setData('last_name', e.target.value)}/>{err('last_name')}</label>
            </>}
            <label className="is-wide co-phone"><span>{t('Phone number', 'رقم الهاتف')}</span>
                <div><Phone size={16}/><input type="tel" inputMode="tel" autoComplete="tel" dir="ltr" placeholder="01xxxxxxxxx" autoFocus={!register}
                    value={form.data.phone} aria-invalid={!!form.errors.phone || undefined} onChange={e => form.setData('phone', e.target.value)}/></div>
                {err('phone')}</label>
            {register && <>
                <label className="is-wide"><span>{t('Email (optional)', 'البريد الإلكتروني (اختياري)')}</span><input type="email" dir="ltr" autoComplete="email"
                    value={form.data.email} aria-invalid={!!form.errors.email || undefined} onChange={e => form.setData('email', e.target.value)}/>{err('email')}</label>
                <label className="co-check is-wide"><input type="checkbox" checked={form.data.terms} onChange={e => form.setData('terms', e.target.checked)}/>
                    <span>{t('I agree to the store terms and privacy policy', 'أوافق على شروط المتجر وسياسة الخصوصية')}</span></label>
                {err('terms')}
            </>}
            <button type="submit" className="co-cta is-wide" disabled={form.processing}>
                {form.processing ? t('Sending code…', 'جارٍ الإرسال…') : <>{register ? t('Create account', 'إنشاء الحساب') : t('Send code', 'أرسل الرمز')}<ArrowRight size={17} className="co-flip"/></>}
            </button>
        </form>
        <p className="co-switch">{register
            ? <>{t('Already have an account?', 'لديك حساب بالفعل؟')} <Link href={`/${locale}/login`}>{t('Log in', 'سجّل الدخول')}</Link></>
            : <>{t('New to the shop?', 'جديد على المتجر؟')} <Link href={`/${locale}/register${form.data.phone ? `?phone=${encodeURIComponent(form.data.phone)}` : ''}`}>{t('Create an account', 'أنشئ حساباً')}</Link></>}</p>
    </>;
}

function Verify({ locale, phone, mode, resendIn }: Props) {
    const t = translator(locale);
    const [digits, setDigits] = useState(['', '', '', '']);
    const [wait, setWait] = useState(resendIn);
    const boxes = useRef<(HTMLInputElement | null)[]>([]);
    const form = useForm({ code: '', locale });

    useEffect(() => { setWait(resendIn); }, [resendIn]);
    useEffect(() => {
        if (wait <= 0) return;
        const timer = window.setTimeout(() => setWait(w => w - 1), 1000);
        return () => window.clearTimeout(timer);
    }, [wait]);
    useEffect(() => { boxes.current[0]?.focus(); }, []);
    useEffect(() => { // wrong code: clear the boxes and start again
        if (form.errors.code) { setDigits(['', '', '', '']); boxes.current[0]?.focus(); }
    }, [form.errors.code]);

    function submit(code: string) {
        form.transform(data => ({ ...data, code }));
        form.post('/auth/verify', { preserveScroll: true });
    }
    function put(index: number, value: string) {
        const clean = value.replace(/[^\d٠-٩]/g, '').replace(/[٠-٩]/g, d => String('٠١٢٣٤٥٦٧٨٩'.indexOf(d)));
        if (!clean) { const next = [...digits]; next[index] = ''; setDigits(next); return; }
        const next = [...digits];
        clean.slice(0, 4 - index).split('').forEach((d, k) => { next[index + k] = d; });
        setDigits(next);
        const filled = next.join('');
        if (filled.length === 4) submit(filled);
        else boxes.current[Math.min(3, index + clean.length)]?.focus();
    }

    return <>
        <div className="co-verify-mark"><ShieldCheck size={30} strokeWidth={1.8}/></div>
        <h1>{t('Enter your code', 'أدخل الرمز')}</h1>
        <p className="co-sub">{t('We sent a 4-digit code to', 'أرسلنا رمزاً من 4 أرقام إلى')} <b dir="ltr">{phone}</b></p>
        <form onSubmit={e => { e.preventDefault(); if (digits.join('').length === 4) submit(digits.join('')); }}>
            <div className="co-otp" dir="ltr">{digits.map((d, i) => <input key={i} ref={el => { boxes.current[i] = el; }}
                value={d} inputMode="numeric" autoComplete={i === 0 ? 'one-time-code' : 'off'} maxLength={4} aria-label={t(`Digit ${i + 1}`, `الرقم ${i + 1}`)}
                aria-invalid={!!form.errors.code || undefined} disabled={form.processing}
                onChange={e => put(i, e.target.value)}
                onKeyDown={e => { if (e.key === 'Backspace' && !d && i > 0) boxes.current[i - 1]?.focus(); }}/>)}</div>
            {form.errors.code && <p className="co-error" role="alert">{form.errors.code}</p>}
            <p className="co-hint">{t('Test mode: your code is', 'وضع التجربة: رمزك هو')} <b dir="ltr">1111</b></p>
            <button type="submit" className="co-cta" disabled={form.processing || digits.join('').length < 4}>
                {form.processing ? t('Checking…', 'جارٍ التحقق…') : t('Verify', 'تأكيد')}
            </button>
        </form>
        <p className="co-switch">
            {wait > 0 ? <>{t('Send a new code in', 'إرسال رمز جديد بعد')} <b>{wait}s</b></>
                : <button type="button" className="co-linkish" onClick={() => router.post('/auth/resend', { locale }, { preserveScroll: true, onSuccess: () => setWait(30) })}>
                    {t('Send a new code', 'أرسل رمزاً جديداً')}</button>}
            {' · '}<Link href={`/${locale}/${mode === 'register' ? 'register' : 'login'}`}>{t('Change number', 'تغيير الرقم')}</Link>
        </p>
    </>;
}
