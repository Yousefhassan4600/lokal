import { Head } from '@inertiajs/react';
import { CreditCard, MapPin, StickyNote } from 'lucide-react';
import { money, StoreHeader, translator, type Address, type StoreInfo } from '../store/shared';
import './checkout.css';

type Item = { name: string; image: string | null; color: { name: string; hex: string } | null; size: string | null; quantity: number; price: number; total: number };
type Props = {
    locale: string; currency: string; store: StoreInfo;
    order: {
        invoice: string; date: string; status: string | null; slug: string | null; history: { name: string | null; at: string | null }[];
        items: Item[]; address: Address | null; payment: string | null; paid: boolean; notes: string | null;
        subtotal: number; discount: number; delivery: number; fee: number; tax: number; total: number;
    };
};

/** One order: status history, items, delivery address, payment and totals. */
export default function Order({ locale, currency, store, order }: Props) {
    const t = translator(locale);
    const fmt = money(locale);
    const price = (v: number) => <>{fmt.format(v)} <small>{currency}</small></>;

    return <main className="co" dir={locale === 'ar' ? 'rtl' : 'ltr'}>
        <Head title={order.invoice}/>
        <StoreHeader locale={locale} store={store} back={{ href: `/${locale}/account?tab=orders`, label: t('My orders', 'طلباتي') }}/>
        <div className="co-title co-account-title">
            <div>
                <p className="co-eyebrow">{t('Order', 'طلب')} · {order.date}</p>
                <h1 className="co-invoice" dir="ltr">{order.invoice}</h1>
            </div>
            {order.status && <span className={`co-pill is-big is-${order.slug ?? 'open'}`}>{order.status}</span>}
        </div>
        <div className="co-grid">
            <div className="co-main">
                {order.history.length > 0 && <section className="co-card">
                    <h2>{t('Progress', 'مراحل الطلب')}</h2>
                    <ol className="co-timeline">{order.history.map((h, i) => <li key={i} className={i === order.history.length - 1 ? 'is-now' : ''}>
                        <b>{h.name}</b><span>{h.at}</span></li>)}</ol>
                </section>}
                <section className="co-card">
                    <h2>{t('Items', 'المنتجات')}</h2>
                    <ul className="co-items">{order.items.map((item, i) => <li key={i}>
                        <div className="co-thumb">{item.image && <img src={item.image} alt="" loading="lazy" decoding="async"/>}</div>
                        <div className="co-info">
                            <strong>{item.name}</strong>
                            <span className="co-meta">
                                {item.color && <span><i style={{ background: item.color.hex }}/>{item.color.name}</span>}
                                {item.size && <span className="co-size">{item.size}</span>}
                            </span>
                            <span className="co-unit">{price(item.price)} × {item.quantity}</span>
                        </div>
                        <span/>
                        <b className="co-line">{price(item.total)}</b>
                    </li>)}</ul>
                </section>
            </div>
            <aside className="co-summary">
                <h2>{t('Summary', 'الملخص')}</h2>
                <dl>
                    <div><dt>{t('Subtotal', 'المجموع الفرعي')}</dt><dd>{price(order.subtotal)}</dd></div>
                    {order.discount > 0 && <div className="is-save"><dt>{t('Coupon', 'الكوبون')}</dt><dd>− {price(order.discount)}</dd></div>}
                    <div><dt>{t('Delivery', 'التوصيل')}</dt><dd>{order.delivery > 0 ? price(order.delivery) : t('Free', 'مجاني')}</dd></div>
                    {order.fee > 0 && <div><dt>{t('Payment fee', 'رسوم الدفع')}</dt><dd>{price(order.fee)}</dd></div>}
                    <div className="co-total"><dt>{t('Total', 'الإجمالي')}</dt><dd>{price(order.total)}</dd></div>
                </dl>
                {order.tax > 0 && <p className="co-tax">{t('Includes VAT', 'شامل ضريبة القيمة المضافة')} {fmt.format(order.tax)} {currency}</p>}
                <div className="co-facts">
                    {order.address && <p><MapPin size={16}/><span><b>{order.address.place}</b>{order.address.line}</span></p>}
                    {order.payment && <p><CreditCard size={16}/><span><b>{order.payment}</b>{order.paid ? t('Paid', 'مدفوع') : t('Not paid yet', 'لم يُدفع بعد')}</span></p>}
                    {order.notes && <p><StickyNote size={16}/><span>{order.notes}</span></p>}
                </div>
            </aside>
        </div>
    </main>;
}
