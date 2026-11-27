<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Star } from '@lucide/vue';
import { reactive, watch } from 'vue';
import TipRefundController from '@/actions/App/Http/Controllers/TipRefundController';
import Heading from '@/components/Heading.vue';
import TipStatusBadge from '@/components/TipStatusBadge.vue';
import { Button } from '@/components/ui/button';
import { formatDateTime } from '@/lib/dates';
import { formatEuros } from '@/lib/money';
import { index } from '@/routes/tips';
import type { Paginated, TipRow, TipStatus } from '@/types';

type Filters = {
    period: string;
    from: string | null;
    to: string | null;
    employee: string | null;
    status: TipStatus | null;
};

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Pourboires', href: index() }],
    },
});

const props = defineProps<{
    tips: Paginated<TipRow>;
    filters: Filters;
    employees: { id: number; name: string }[];
    statuses: { value: TipStatus; label: string }[];
}>();

const periods = [
    { value: 'today', label: 'Aujourd’hui' },
    { value: 'week', label: 'Cette semaine' },
    { value: 'month', label: 'Ce mois-ci' },
    { value: 'all', label: 'Tout' },
    { value: 'custom', label: 'Dates personnalisées' },
];

const form = reactive({
    period: props.filters.period,
    from: props.filters.from ?? '',
    to: props.filters.to ?? '',
    employee: props.filters.employee ?? '',
    status: props.filters.status ?? '',
});

function applyFilters() {
    if (form.period === 'custom' && (!form.from || !form.to)) {
        return;
    }

    const query = Object.fromEntries(
        Object.entries({
            ...form,
            from: form.period === 'custom' ? form.from : '',
            to: form.period === 'custom' ? form.to : '',
        }).filter(([, value]) => value !== ''),
    );

    router.get(index.url(), query, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
}

watch(form, applyFilters);

function refund(tip: TipRow) {
    if (
        !confirm(
            `Rembourser ce pourboire de ${formatEuros(tip.amount)} ? Le client sera recrédité de la totalité.`,
        )
    ) {
        return;
    }

    router.visit(TipRefundController(tip.id), { preserveScroll: true });
}

const selectClass =
    'h-9 w-full rounded-md border border-input bg-transparent px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 dark:bg-input/30';
</script>

<template>
    <Head title="Pourboires" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <Heading
            title="Pourboires"
            description="Tous les pourboires laissés via vos QR codes, du plus récent au plus ancien."
        />

        <form
            class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4"
            role="search"
            aria-label="Filtrer les pourboires"
            @submit.prevent="applyFilters"
        >
            <div class="grid gap-1">
                <label for="filter-period" class="text-sm font-medium"
                    >Période</label
                >
                <select
                    id="filter-period"
                    v-model="form.period"
                    :class="selectClass"
                >
                    <option
                        v-for="period in periods"
                        :key="period.value"
                        :value="period.value"
                    >
                        {{ period.label }}
                    </option>
                </select>
            </div>

            <template v-if="form.period === 'custom'">
                <div class="grid gap-1">
                    <label for="filter-from" class="text-sm font-medium"
                        >Du</label
                    >
                    <input
                        id="filter-from"
                        v-model.lazy="form.from"
                        type="date"
                        :max="form.to || undefined"
                        :class="selectClass"
                    />
                </div>
                <div class="grid gap-1">
                    <label for="filter-to" class="text-sm font-medium"
                        >Au</label
                    >
                    <input
                        id="filter-to"
                        v-model.lazy="form.to"
                        type="date"
                        :min="form.from || undefined"
                        :class="selectClass"
                    />
                </div>
            </template>

            <div class="grid gap-1">
                <label for="filter-employee" class="text-sm font-medium"
                    >Destinataire</label
                >
                <select
                    id="filter-employee"
                    v-model="form.employee"
                    :class="selectClass"
                >
                    <option value="">Tous</option>
                    <option value="pot">Cagnotte commune</option>
                    <option
                        v-for="employee in employees"
                        :key="employee.id"
                        :value="String(employee.id)"
                    >
                        {{ employee.name }}
                    </option>
                </select>
            </div>

            <div class="grid gap-1">
                <label for="filter-status" class="text-sm font-medium"
                    >Statut</label
                >
                <select
                    id="filter-status"
                    v-model="form.status"
                    :class="selectClass"
                >
                    <option value="">Tous</option>
                    <option
                        v-for="status in statuses"
                        :key="status.value"
                        :value="status.value"
                    >
                        {{ status.label }}
                    </option>
                </select>
            </div>
        </form>

        <p
            v-if="tips.data.length === 0"
            class="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground"
        >
            Aucun pourboire ne correspond à ces filtres.
        </p>

        <template v-else>
            <div class="overflow-x-auto rounded-lg border">
                <table class="w-full min-w-[56rem] text-sm">
                    <caption class="sr-only">
                        Liste des pourboires
                    </caption>
                    <thead class="bg-muted/40 text-left text-muted-foreground">
                        <tr>
                            <th scope="col" class="px-4 py-2 font-medium">
                                Date
                            </th>
                            <th
                                scope="col"
                                class="px-4 py-2 text-right font-medium"
                            >
                                Montant
                            </th>
                            <th scope="col" class="px-4 py-2 font-medium">
                                Pour
                            </th>
                            <th scope="col" class="px-4 py-2 font-medium">
                                QR code
                            </th>
                            <th scope="col" class="px-4 py-2 font-medium">
                                Note
                            </th>
                            <th scope="col" class="px-4 py-2 font-medium">
                                Message
                            </th>
                            <th scope="col" class="px-4 py-2 font-medium">
                                Statut
                            </th>
                            <th scope="col" class="px-4 py-2">
                                <span class="sr-only">Actions</span>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr
                            v-for="tip in tips.data"
                            :key="tip.id"
                            class="align-top"
                        >
                            <td
                                class="px-4 py-3 whitespace-nowrap tabular-nums"
                            >
                                {{ formatDateTime(tip.created_at) }}
                            </td>
                            <td
                                class="px-4 py-3 text-right font-medium whitespace-nowrap tabular-nums"
                            >
                                {{ formatEuros(tip.amount) }}
                            </td>
                            <td class="px-4 py-3">
                                <span v-if="tip.employee">{{
                                    tip.employee
                                }}</span>
                                <span v-else class="text-muted-foreground"
                                    >Cagnotte commune</span
                                >
                            </td>
                            <td class="px-4 py-3">{{ tip.qr_code }}</td>
                            <td class="px-4 py-3">
                                <span
                                    v-if="tip.rating"
                                    class="inline-flex items-center gap-1 whitespace-nowrap"
                                >
                                    <Star
                                        class="size-4 fill-amber-500 text-amber-600"
                                        aria-hidden="true"
                                    />
                                    {{ tip.rating }}/5
                                </span>
                                <span v-else class="text-muted-foreground"
                                    >—</span
                                >
                            </td>
                            <td class="max-w-xs px-4 py-3">
                                <p
                                    v-if="tip.message"
                                    class="break-words whitespace-pre-line"
                                >
                                    {{ tip.message }}
                                </p>
                                <span v-else class="text-muted-foreground"
                                    >—</span
                                >
                            </td>
                            <td class="px-4 py-3">
                                <TipStatusBadge
                                    :status="tip.status"
                                    :label="tip.status_label"
                                />
                            </td>
                            <td class="px-4 py-3 text-right">
                                <Button
                                    v-if="tip.can_refund"
                                    variant="outline"
                                    size="sm"
                                    @click="refund(tip)"
                                >
                                    Rembourser
                                </Button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <nav
                class="flex items-center justify-between gap-4 text-sm"
                aria-label="Pagination"
            >
                <p class="text-muted-foreground">
                    {{ tips.from }}–{{ tips.to }} sur {{ tips.total }}
                </p>
                <div class="flex gap-2">
                    <Button
                        v-if="tips.prev_page_url"
                        variant="outline"
                        size="sm"
                        as-child
                    >
                        <Link :href="tips.prev_page_url" preserve-scroll
                            >Précédent</Link
                        >
                    </Button>
                    <Button
                        v-if="tips.next_page_url"
                        variant="outline"
                        size="sm"
                        as-child
                    >
                        <Link :href="tips.next_page_url" preserve-scroll
                            >Suivant</Link
                        >
                    </Button>
                </div>
            </nav>
        </template>
    </div>
</template>
