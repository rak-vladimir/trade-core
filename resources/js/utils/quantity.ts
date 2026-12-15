export function getQuantityStep(decimalPlaces: number): number {
    return 10 ** -decimalPlaces;
}

export function formatQuantity(quantity: string, locale: string, decimalPlaces = 0): string {
    const match = /^(-?)(\d+)(?:\.(\d+))?$/.exec(quantity);

    if (!match) {
        return quantity;
    }

    const [, sign, integerPart, fractionPart = ''] = match;
    const fraction = fractionPart.slice(0, decimalPlaces).replace(/0+$/, '');

    const formattedInteger = new Intl.NumberFormat(locale, {
        maximumFractionDigits: 0,
    }).format(BigInt(integerPart));

    const decimalSeparator = new Intl.NumberFormat(locale).formatToParts(1.1).find((part) => part.type === 'decimal')?.value ?? '.';

    return `${sign}${formattedInteger}${fraction ? decimalSeparator + fraction : ''}`;
}
