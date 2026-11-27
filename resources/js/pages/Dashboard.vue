<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { formatEuros } from '@/lib/money';
import { dashboard } from '@/routes';
import { index as tipsIndex } from '@/routes/tips';

type Total = { amount: number; count: number };

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Tableau de bord',
                href: dashboard(),
            },
        ],
    },
});

defineProps<{
    totals: { today: Total; week: Total; month: Total };
    byEmployee: {
        employee_id: number | null;
        name: string;
        is_active: boolean;
        month: number;
        all_time: number;
    }[];
}>();

const periods = [
    { key: 'today', label: 'Aujourd’hui', filter: 'today' },
    { key: 'week', label: 'Cette semaine', filter: 'week' },
    { key: 'month', label: 'Ce mois-ci', filter: 'month' },
] as const;

function tipsCount(count: number): string {
    return `${count} pourboire${count > 1 ? 's' : ''}`;
}
</script>

<template>
    <Head title="Tableau de bord" />

    <div class="flex max-w-5xl flex-1 flex-col gap-8 p-4">
        <Heading
            title="Tableau de bord"
            description="Pourboires payés, hors remboursements. Semaine du lundi au dimanche, heure de Paris."
        />

        <section aria-labelledby="totals-title">
            <h2 id="totals-title" class="sr-only">Totaux par période</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <Link
                    v-for="period in periods"
                    :key="period.key"
                    :href="
                        tipsIndex({
                            query: { period: period.filter, status: 'paid' },
                        })
                    "
                    class="rounded-lg border p-4 transition-colors hover:bg-muted/50 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                >
                    <p class="text-sm text-muted-foreground">
                        {{ period.label }}
                    </p>
                    <p class="mt-1 text-3xl font-semibold tabular-nums">
                        {{ formatEuros(totals[period.key].amount) }}
                    </p>
                    <p class="mt-1 text-sm text-muted-foreground">
                        {{ tipsCount(totals[period.key].count) }}
                    </p>
                </Link>
            </div>
        </section>

        <section
            aria-labelledby="by-employee-title"
            class="flex flex-col gap-3"
        >
            <h2 id="by-employee-title" class="text-base font-medium">
                Par destinataire
            </h2>

            <div class="overflow-x-auto rounded-lg border">
                <table class="w-full text-sm">
                    <thead class="bg-muted/40 text-left text-muted-foreground">
                        <tr>
                            <th scope="col" class="px-4 py-2 font-medium">
                                Destinataire
                            </th>
                            <th
                                scope="col"
                                class="px-4 py-2 text-right font-medium"
                            >
                                Ce mois-ci
                            </th>
                            <th
                                scope="col"
                                class="px-4 py-2 text-right font-medium"
                            >
                                Depuis le début
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr
                            v-for="row in byEmployee"
                            :key="row.employee_id ?? 'pot'"
                        >
                            <th scope="row" class="px-4 py-2 font-normal">
                                <Link
                                    :href="
                                        tipsIndex({
                                            query: {
                                                period: 'all',
                                                status: 'paid',
                                                employee:
                                                    row.employee_id ?? 'pot',
                                            },
                                        })
                                    "
                                    class="underline-offset-4 hover:underline"
                                >
                                    {{ row.name }}
                                </Link>
                                <span
                                    v-if="!row.is_active"
                                    class="ml-2 text-xs text-muted-foreground"
                                    >(inactif)</span
                                >
                            </th>
                            <td class="px-4 py-2 text-right tabular-nums">
                                {{ formatEuros(row.month) }}
                            </td>
                            <td class="px-4 py-2 text-right tabular-nums">
                                {{ formatEuros(row.all_time) }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>
