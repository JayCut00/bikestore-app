const euroFormat = new Intl.NumberFormat('de-DE', { style: 'currency', currency: 'EUR' });

/** 1250 → "12,50 €" */
export const formatCents = (cents) => euroFormat.format(cents / 100);

/** 1250 → "12,50", for editing in an input. */
export const centsToInput = (cents) => (cents === null ? '' : (cents / 100).toFixed(2).replace('.', ','));

/** "12,50", "12.5" or "12" → 1250; null when it is not a valid price. */
export function inputToCents(value) {
    const text = value.trim().replace(',', '.');

    return /^\d+(\.\d{1,2})?$/.test(text) ? Math.round(Number(text) * 100) : null;
}

/** "ab 45,00 €", "60,00 € / Stunde" or "15,00 € · jede weitere 5,00 €" */
export function formatServicePrice(service) {
    const price = formatCents(service.price_cents);
    if (service.price_type === 'hourly') {
        return `${price} / Stunde`;
    }
    const base = service.price_type === 'from' ? `ab ${price}` : price;

    return service.additional_unit_price_cents === null
        ? base
        : `${base} · jede weitere ${formatCents(service.additional_unit_price_cents)}`;
}
