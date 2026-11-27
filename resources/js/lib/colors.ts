export type RecipientColor = {
    /** Avatar background and text. */
    avatar: string;
    /** Progress bar fill. */
    bar: string;
};

const palette: RecipientColor[] = [
    {
        avatar: 'bg-amber-200 text-amber-900 dark:bg-amber-900/60 dark:text-amber-100',
        bar: 'bg-amber-400',
    },
    {
        avatar: 'bg-emerald-200 text-emerald-900 dark:bg-emerald-900/60 dark:text-emerald-100',
        bar: 'bg-emerald-400',
    },
    {
        avatar: 'bg-sky-200 text-sky-900 dark:bg-sky-900/60 dark:text-sky-100',
        bar: 'bg-sky-400',
    },
    {
        avatar: 'bg-rose-200 text-rose-900 dark:bg-rose-900/60 dark:text-rose-100',
        bar: 'bg-rose-400',
    },
    {
        avatar: 'bg-teal-200 text-teal-900 dark:bg-teal-900/60 dark:text-teal-100',
        bar: 'bg-teal-400',
    },
    {
        avatar: 'bg-lime-200 text-lime-900 dark:bg-lime-900/60 dark:text-lime-100',
        bar: 'bg-lime-400',
    },
];

const commonPot: RecipientColor = {
    avatar: 'bg-orange-600 text-white dark:bg-orange-500 dark:text-orange-950',
    bar: 'bg-orange-500',
};

/**
 * A stable color per person, derived from their name, so Camille is always the same color.
 */
export function recipientColor(name: string | null): RecipientColor {
    if (name === null) {
        return commonPot;
    }

    let hash = 0;

    for (const char of name) {
        hash = (hash * 31 + char.charCodeAt(0)) >>> 0;
    }

    return palette[hash % palette.length];
}
