const dateTime = new Intl.DateTimeFormat('fr-FR', {
    dateStyle: 'short',
    timeStyle: 'short',
    timeZone: 'Europe/Paris',
});

/**
 * Format an ISO date from the server in the establishment's time zone: "27/11/2026 18:58".
 */
export function formatDateTime(iso: string): string {
    return dateTime.format(new Date(iso));
}
