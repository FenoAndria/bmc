const withCents = new Intl.NumberFormat('fr-FR', {
    style: 'currency',
    currency: 'EUR',
});

const wholeEuros = new Intl.NumberFormat('fr-FR', {
    style: 'currency',
    currency: 'EUR',
    maximumFractionDigits: 0,
});

/**
 * Format an amount in cents: "5 €", "7,50 €".
 */
export function formatEuros(cents: number): string {
    return cents % 100 === 0
        ? wholeEuros.format(cents / 100)
        : withCents.format(cents / 100);
}

/**
 * Parse a customer-typed amount ("7", "7,5", "7.50") into cents, or null.
 */
export function parseEurosToCents(value: string): number | null {
    const normalized = value.trim().replace(/\s|€/g, '').replace(',', '.');

    if (!/^\d+(\.\d{1,2})?$/.test(normalized)) {
        return null;
    }

    return Math.round(Number(normalized) * 100);
}
