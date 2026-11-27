<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { CalendarDays, CalendarRange, QrCode, Star, Sun } from '@lucide/vue';
import { computed } from 'vue';
import RecipientAvatar from '@/components/RecipientAvatar.vue';
import { recipientColor } from '@/lib/colors';
import { formatDateTime } from '@/lib/dates';
import { formatEuros } from '@/lib/money';
import { dashboard } from '@/routes';
import { index as qrCodesIndex } from '@/routes/qr-codes';
import { index as tipsIndex } from '@/routes/tips';

type Total = { amount: number; count: number };

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Tableau de bord', href: dashboard() }],
    },
});

const props = defineProps<{
    totals: { today: Total; week: Total; month: Total };
    byEmployee: {
        employee_id: number | null;
        name: string;
        is_active: boolean;
        month: number;
        all_time: number;
    }[];
    recent: {
        id: number;
        amount: number;
        employee: string | null;
        message: string | null;
        rating: number | null;
        paid_at: string;
    }[];
}>();

const page = usePage();
const firstName = computed(() => page.props.auth.user.name.split(' ')[0]);

const today = new Intl.DateTimeFormat('fr-FR', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    timeZone: 'Europe/Paris',
}).format(new Date());

const periods = [
    {
        key: 'today',
        label: 'Aujourd’hui',
        icon: Sun,
        card: 'border-amber-200 bg-amber-50 dark:border-amber-900/60 dark:bg-amber-950/30',
        chip: 'bg-amber-300 text-amber-950',
    },
    {
        key: 'week',
        label: 'Cette semaine',
        icon: CalendarDays,
        card: 'border-emerald-200 bg-emerald-50 dark:border-emerald-900/60 dark:bg-emerald-950/30',
        chip: 'bg-emerald-300 text-emerald-950',
    },
    {
        key: 'month',
        label: 'Ce mois-ci',
        icon: CalendarRange,
        card: 'border-sky-200 bg-sky-50 dark:border-sky-900/60 dark:bg-sky-950/30',
        chip: 'bg-sky-300 text-sky-950',
    },
] as const;

/** Bars are relative to the best recipient of the month. */
const bestMonth = computed(() =>
    Math.max(1, ...props.byEmployee.map((row) => row.month)),
);

function tipsCount(count: number): string {
    return `${count} pourboire${count > 1 ? 's' : ''}`;
}
</script>

<template>
    <Head title="Tableau de bord" />

    <div class="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-8 p-4 md:p-6">
        <header>
            <p class="text-sm text-muted-foreground first-letter:uppercase">
                {{ today }}
            </p>
            <h1 class="mt-1 text-3xl font-bold md:text-4xl">
                Bonjour, {{ firstName }}
                <span aria-hidden="true">👋</span>
            </h1>
            <p class="mt-1 text-muted-foreground">
                Voici les pourboires payés de votre équipe, hors remboursements.
            </p>
        </header>

        <section aria-labelledby="totals-title">
            <h2 id="totals-title" class="sr-only">Totaux par période</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <Link
                    v-for="period in periods"
                    :key="period.key"
                    :href="
                        tipsIndex({
                            query: { period: period.key, status: 'paid' },
                        })
                    "
                    class="group rounded-2xl border p-4 transition-transform hover:-translate-y-0.5 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none sm:p-5"
                    :class="period.card"
                >
                    <div class="flex items-center justify-between">
                        <p class="font-medium">{{ period.label }}</p>
                        <span
                            class="flex size-9 items-center justify-center rounded-full transition-transform group-hover:rotate-12"
                            :class="period.chip"
                        >
                            <component
                                :is="period.icon"
                                class="size-5"
                                aria-hidden="true"
                            />
                        </span>
                    </div>
                    <p
                        class="mt-2 font-display text-3xl font-extrabold tracking-tight tabular-nums sm:mt-4 sm:text-4xl"
                    >
                        {{ formatEuros(totals[period.key].amount) }}
                    </p>
                    <p class="mt-1 text-sm text-muted-foreground">
                        {{ tipsCount(totals[period.key].count) }}
                    </p>
                </Link>
            </div>
        </section>

        <div class="grid gap-6 lg:grid-cols-5">
            <section
                aria-labelledby="by-employee-title"
                class="rounded-2xl border bg-card p-5 lg:col-span-3"
            >
                <div
                    class="flex flex-wrap items-baseline justify-between gap-x-4"
                >
                    <h2 id="by-employee-title" class="text-lg font-bold">
                        Par destinataire
                    </h2>
                    <p class="text-xs text-muted-foreground">
                        ce mois-ci · depuis le début
                    </p>
                </div>

                <ul class="mt-4 flex flex-col gap-1">
                    <li
                        v-for="row in byEmployee"
                        :key="row.employee_id ?? 'pot'"
                    >
                        <Link
                            :href="
                                tipsIndex({
                                    query: {
                                        period: 'all',
                                        status: 'paid',
                                        employee: row.employee_id ?? 'pot',
                                    },
                                })
                            "
                            class="-mx-2 flex items-center gap-3 rounded-xl p-2 transition-colors hover:bg-muted focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                        >
                            <RecipientAvatar
                                :name="
                                    row.employee_id === null ? null : row.name
                                "
                            />
                            <div class="min-w-0 flex-1">
                                <div
                                    class="flex items-baseline justify-between gap-3"
                                >
                                    <p class="truncate font-medium">
                                        {{ row.name }}
                                        <span
                                            v-if="!row.is_active"
                                            class="text-xs font-normal text-muted-foreground"
                                            >(inactif)</span
                                        >
                                    </p>
                                    <p class="shrink-0 text-sm tabular-nums">
                                        <span class="font-semibold">{{
                                            formatEuros(row.month)
                                        }}</span>
                                        <span class="text-muted-foreground">
                                            · {{ formatEuros(row.all_time) }}
                                        </span>
                                    </p>
                                </div>
                                <div
                                    class="mt-1.5 h-2 overflow-hidden rounded-full bg-muted"
                                    aria-hidden="true"
                                >
                                    <div
                                        class="h-full rounded-full transition-[width] duration-700"
                                        :class="
                                            recipientColor(
                                                row.employee_id === null
                                                    ? null
                                                    : row.name,
                                            ).bar
                                        "
                                        :style="{
                                            width: `${(row.month / bestMonth) * 100}%`,
                                        }"
                                    />
                                </div>
                            </div>
                        </Link>
                    </li>
                </ul>
            </section>

            <section
                aria-labelledby="recent-title"
                class="rounded-2xl border bg-card p-5 lg:col-span-2"
            >
                <div class="flex items-baseline justify-between gap-4">
                    <h2 id="recent-title" class="text-lg font-bold">
                        Derniers mercis
                    </h2>
                    <Link
                        :href="tipsIndex({ query: { period: 'all' } })"
                        class="text-sm font-medium text-primary underline-offset-4 hover:underline"
                    >
                        Tout voir
                    </Link>
                </div>

                <div
                    v-if="recent.length === 0"
                    class="mt-6 flex flex-col items-center gap-3 rounded-xl border border-dashed p-6 text-center"
                >
                    <span
                        class="flex size-12 items-center justify-center rounded-full bg-accent text-primary"
                    >
                        <QrCode class="size-6" aria-hidden="true" />
                    </span>
                    <p class="text-sm text-muted-foreground">
                        Aucun pourboire payé pour l’instant. Imprimez un QR code
                        et posez-le sur une table pour commencer.
                    </p>
                    <Link
                        :href="qrCodesIndex()"
                        class="text-sm font-medium text-primary underline-offset-4 hover:underline"
                    >
                        Voir les QR codes
                    </Link>
                </div>

                <ul v-else class="mt-4 flex flex-col gap-4">
                    <li v-for="tip in recent" :key="tip.id" class="flex gap-3">
                        <RecipientAvatar :name="tip.employee" size="sm" />
                        <div class="min-w-0 flex-1">
                            <div
                                class="flex items-baseline justify-between gap-2"
                            >
                                <p class="truncate text-sm">
                                    <span class="font-semibold">{{
                                        formatEuros(tip.amount)
                                    }}</span>
                                    pour
                                    {{ tip.employee ?? 'toute l’équipe' }}
                                </p>
                                <span
                                    v-if="tip.rating"
                                    class="flex shrink-0 items-center gap-0.5 text-xs text-muted-foreground"
                                >
                                    <Star
                                        class="size-3.5 fill-amber-400 text-amber-500"
                                        aria-hidden="true"
                                    />
                                    {{ tip.rating }}/5
                                </span>
                            </div>
                            <p
                                v-if="tip.message"
                                class="mt-1.5 rounded-xl rounded-tl-sm bg-accent px-3 py-2 text-sm break-words text-accent-foreground"
                            >
                                « {{ tip.message }} »
                            </p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                {{ formatDateTime(tip.paid_at) }}
                            </p>
                        </div>
                    </li>
                </ul>
            </section>
        </div>
    </div>
</template>
