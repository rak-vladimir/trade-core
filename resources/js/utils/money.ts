import i18n from '@/i18n';

import type { Currency } from '@/types/catalog';

type MoneyCurrency = Pick<Currency, 'symbol' | 'decimal_places'> | null;

const DECIMAL_PLACES = 4;
const AMOUNT_SCALE = 4;

function getScale(decimalPlaces: number): bigint {
    return 10n ** BigInt(decimalPlaces);
}

export function parseDecimal(value: string, decimalPlaces = DECIMAL_PLACES): bigint | null {
    const match = /^(\d+)(?:\.(\d*))?$/.exec(value.trim());

    if (!match) {
        return null;
    }

    const fraction = match[2] ?? '';

    if (fraction.length > decimalPlaces) {
        return null;
    }

    const scale = getScale(decimalPlaces);

    return BigInt(match[1]) * scale + BigInt(fraction.padEnd(decimalPlaces, '0') || '0');
}

export function calculateLineAmount(price: string, quantity: string): bigint | null {
    const scaledPrice = parseDecimal(price);
    const scaledQuantity = parseDecimal(quantity);

    if (scaledPrice === null || scaledQuantity === null || scaledQuantity <= 0n) {
        return null;
    }

    const amount = scaledPrice * scaledQuantity;
    const divisor = getScale(DECIMAL_PLACES);

    return (amount + divisor / 2n) / divisor;
}

export function formatMoney(amount: bigint, currency: MoneyCurrency, locale: string = i18n.global.locale.value): string {
    const decimalPlaces = currency?.decimal_places ?? 2;

    if (!Number.isInteger(decimalPlaces) || decimalPlaces < 0 || decimalPlaces > AMOUNT_SCALE) {
        throw new RangeError('Currency decimal places must be between 0 and 4.');
    }

    const divisor = getScale(AMOUNT_SCALE - decimalPlaces);
    const rounded = (amount + divisor / 2n) / divisor;
    const scale = getScale(decimalPlaces);

    const integer = rounded / scale;
    const fraction = (rounded % scale).toString().padStart(decimalPlaces, '0');

    const formattedInteger = new Intl.NumberFormat(locale, {
        maximumFractionDigits: 0,
    }).format(integer);

    const decimalSeparator = new Intl.NumberFormat(locale).formatToParts(1.1).find((part) => part.type === 'decimal')?.value ?? '.';

    const formattedAmount = decimalPlaces > 0 ? `${formattedInteger}${decimalSeparator}${fraction}` : formattedInteger;

    return currency?.symbol ? `${formattedAmount} ${currency.symbol}` : formattedAmount;
}

export function formatMoneyValue(value: string | null, currency: MoneyCurrency): string {
    if (value === null) {
        return '—';
    }

    const amount = parseDecimal(value);

    return amount === null ? '—' : formatMoney(amount, currency);
}
