import { Link, usePage } from '@inertiajs/react';
import { ArrowLeft, Lock, UserRound } from 'lucide-react';
import { useEffect, useState, type ReactNode } from 'react';

export type StoreInfo = { name: string; logo: string | null };
export type Customer = { id: number; name: string; first_name: string | null; last_name: string | null; email: string | null; phone: string; complete: boolean };
export type City = { id: number; name: string; areas: { id: number; name: string }[] };
export type Address = {
    id: number; type: 'home' | 'work' | 'other'; city_id: number; area_id: number; city: string | null; area: string | null;
    street_name: string; building_name: string | null; floor_number: string | null; apartment_number: string | null;
    notes: string | null; is_default: boolean; line: string; place: string;
};
type Shared = { auth?: { customer: Customer | null }; flash?: { status: string | null } };

/** English / Arabic picker for the light storefront pages. */
export const translator = (locale: string) => (en: string, ar: string) => locale === 'ar' ? ar : en;

export function useCustomer() {
    return (usePage().props as Shared).auth?.customer ?? null;
}

/** Always-visible account button: initials when signed in, a person icon otherwise. */
export function AccountIcon({ locale, className = 'co-account' }: { locale: string; className?: string }) {
    const customer = useCustomer();
    const t = translator(locale);
    const initials = customer?.name?.split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0]).join('').toUpperCase();
    return <Link href={customer ? `/${locale}/account` : `/${locale}/login`} className={className}
        aria-label={customer ? t('My account', 'حسابي') : t('Log in', 'تسجيل الدخول')} title={customer ? customer.name : t('Log in', 'تسجيل الدخول')}>
        {initials ? <span>{initials}</span> : <UserRound size={19} strokeWidth={1.8}/>}
    </Link>;
}

export function StoreHeader({ locale, store, back, secure }: { locale: string; store: StoreInfo; back?: { href: string; label: string }; secure?: boolean }) {
    const t = translator(locale);
    return <header className="co-top">
        <Link href={back?.href ?? `/${locale}?in`} className="co-back"><ArrowLeft size={17}/>{back?.label ?? t('Back to shop', 'العودة للمتجر')}</Link>
        <Link href={`/${locale}?in`} className="co-brand">{store.logo ? <img src={store.logo} alt={store.name}/> : store.name}</Link>
        <div className="co-top-end">
            {secure && <span className="co-secure"><Lock size={13}/>{t('Secure checkout', 'دفع آمن')}</span>}
            <AccountIcon locale={locale}/>
        </div>
    </header>;
}

/** One-off server message ("Address saved.") as a small toast. */
export function Flash({ extra }: { extra?: ReactNode }) {
    const status = (usePage().props as Shared).flash?.status;
    const [shown, setShown] = useState(status);
    useEffect(() => {
        setShown(status);
        if (!status) return;
        const timer = window.setTimeout(() => setShown(null), 3200);
        return () => window.clearTimeout(timer);
    }, [status]);
    return shown ? <p className="co-toast" role="status">{shown}{extra}</p> : null;
}

export const money = (locale: string) => new Intl.NumberFormat(locale === 'ar' ? 'ar-EG' : 'en-US', { maximumFractionDigits: 2 });
