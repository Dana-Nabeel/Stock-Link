const STATUSES = ['confirmed', 'ready', 'completed', 'rejected', 'cancelled'];
const DEACTIVATIONS = ['supplier_deactivated', 'store_deactivated'];

/** The sentence of a live notification, built from its type and data (ADR-0005) in the words the API uses. */
export function noticeText(t, type, data) {
    if (type === 'order.submitted') {
        return t('notifications.texts.order.submitted', data);
    }
    if (type === 'order.status_changed' && STATUSES.includes(data.status)) {
        return t(`notifications.texts.order.status_changed.${data.status}`, data);
    }
    if (type === 'order.cancelled_account_deactivated' && DEACTIVATIONS.includes(data.reason_code)) {
        return t(`notifications.cancellations.${data.reason_code}`, data);
    }
    if (type === 'registration.submitted') {
        return t('notifications.texts.registration.submitted');
    }

    return t('notifications.texts.other');
}

/** The sentence cut around its order reference: [before, reference, after]. The reference is '' when it has none. */
export function noticeParts(text) {
    const [reference = ''] = /SL-\d{8}-\d+/.exec(text) ?? [];
    const at = reference === '' ? text.length : text.indexOf(reference);

    return [text.slice(0, at), reference, text.slice(at + reference.length)];
}

const ORDER_TYPES = ['order.submitted', 'order.status_changed', 'order.cancelled_account_deactivated'];

/**
 * The page a notification opens, or null when it has none. Suppliers and stores both hear of a cancelled order, so an
 * order opens on the page of the reader's own role; new orders are only ever told to suppliers.
 */
export function noticePath(item, role) {
    if (ORDER_TYPES.includes(item.type)) {
        const side = role === 'supplier' || item.type === 'order.submitted' ? 'supplier' : 'store';

        return `/${side}/orders/${item.order_id}`;
    }
    if (item.type === 'registration.submitted') {
        return `/admin/registrations/${item.registration_id}`;
    }

    return null;
}

const UNITS = [
    ['minute', 60],
    ['hour', 3600],
    ['day', 86400],
];

/** "5 minutes ago" for the last week, then the date. */
export function noticeTime(createdAt, language, now = Date.now()) {
    const locale = language === 'ar' ? 'ar-u-nu-latn' : 'en-GB';
    const seconds = Math.max(0, (now - new Date(createdAt).getTime()) / 1000);
    if (seconds >= 7 * 86400) {
        return new Intl.DateTimeFormat(locale, { dateStyle: 'long' }).format(new Date(createdAt));
    }
    const relative = new Intl.RelativeTimeFormat(locale, { numeric: 'auto' });
    const [unit, size] = UNITS.findLast(([, length]) => seconds >= length) ?? ['second', 0];

    return relative.format(size === 0 ? 0 : -Math.floor(seconds / size), unit);
}
