<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Star } from '@lucide/vue';
import { reactive, watch } from 'vue';
import TipRefundController from '@/actions/App/Http/Controllers/TipRefundController';
import Heading from '@/components/Heading.vue';
import RecipientAvatar from '@/components/RecipientAvatar.vue';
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
    { value: 'custom', label: 'Dates…' },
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

const fieldClass =
    'h-10 w-full rounded-xl border border-input bg-card px-3 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50';
</script>

<template>
    <Head title="Pourboires" />

    <div class="mx-auto flex w-full max-w-4xl flex-1 flex-col gap-6 p-4 md:p-6">
        <Heading
            title="Pourboires"
            description="Tous les pourboires laissés via vos QR codes, du plus récent au plus ancien."
        />

        <form
            class="flex flex-col gap-4 rounded-2xl border bg-card p-4"
            role="search"
            aria-label="Filtrer les pourboires"
            @submit.prevent="applyFilters"
        >
            <fieldset>
                <legend class="mb-2 text-sm font-medium">Période</legend>
                <div class="flex flex-wrap gap-2">
                    <label
                        v-for="period in periods"
                        :key="period.value"
                        class="cursor-pointer rounded-full border px-3.5 py-1.5 text-sm font-medium transition-colors has-focus-visible:ring-2 has-focus-visible:ring-ring"
                        :class="
                            form.period === period.value
                                ? 'border-primary bg-primary text-primary-foreground'
                                : 'bg-background hover:bg-accent'
                        "
                    >
                        <input
                            v-model="form.period"
                            type="radio"
                            name="period"
                            :value="period.value"
                            class="sr-only"
                        />
                        {{ period.label }}
                    </label>
                </div>
            </fieldset>

            <div class="grid gap-3 sm:grid-cols-2">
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
                            :class="fieldClass"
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
                            :class="fieldClass"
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
                        :class="fieldClass"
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
                        :class="fieldClass"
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
            </div>
        </form>

        <div
            v-if="tips.data.length === 0"
            class="flex flex-col items-center gap-2 rounded-2xl border border-dashed p-10 text-center"
        >
            <span class="text-3xl" aria-hidden="true">🫙</span>
            <p class="font-medium">Aucun pourboire ici</p>
            <p class="text-sm text-muted-foreground">
                Essayez une autre période ou un autre filtre.
            </p>
        </div>

        <template v-else>
            <p class="text-sm text-muted-foreground">
                {{ tips.total }} pourboire{{ tips.total > 1 ? 's' : '' }}
            </p>

            <ul class="flex flex-col gap-3">
                <li
                    v-for="tip in tips.data"
                    :key="tip.id"
                    class="rounded-2xl border bg-card p-4 transition-shadow hover:shadow-sm"
                >
                    <div class="flex items-start gap-3">
                        <RecipientAvatar :name="tip.employee" />

                        <div class="min-w-0 flex-1">
                            <div
                                class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1"
                            >
                                <p class="font-medium">
                                    {{ tip.employee ?? 'Cagnotte commune' }}
                                </p>
                                <p
                                    class="font-display text-xl font-extrabold tabular-nums"
                                    :class="{
                                        'text-muted-foreground line-through decoration-2':
                                            tip.status === 'refunded',
                                    }"
                                >
                                    {{ formatEuros(tip.amount) }}
                                </p>
                            </div>

                            <p class="mt-0.5 text-sm text-muted-foreground">
                                {{ tip.qr_code }} ·
                                <time :datetime="tip.created_at">{{
                                    formatDateTime(tip.created_at)
                                }}</time>
                            </p>

                            <p
                                v-if="tip.message"
                                class="mt-3 rounded-xl rounded-tl-sm bg-accent px-3 py-2 text-sm break-words whitespace-pre-line text-accent-foreground"
                            >
                                « {{ tip.message }} »
                            </p>

                            <div
                                class="mt-3 flex flex-wrap items-center justify-between gap-2"
                            >
                                <div class="flex items-center gap-3">
                                    <TipStatusBadge
                                        :status="tip.status"
                                        :label="tip.status_label"
                                    />
                                    <span
                                        v-if="tip.rating"
                                        class="flex items-center gap-0.5"
                                        role="img"
                                        :aria-label="`Note : ${tip.rating} sur 5`"
                                    >
                                        <Star
                                            v-for="value in 5"
                                            :key="value"
                                            aria-hidden="true"
                                            class="size-3.5"
                                            :class="
                                                value <= tip.rating
                                                    ? 'fill-amber-400 text-amber-500'
                                                    : 'text-muted-foreground/40'
                                            "
                                        />
                                    </span>
                                </div>
                                <Button
                                    v-if="tip.can_refund"
                                    variant="outline"
                                    size="sm"
                                    class="rounded-full"
                                    @click="refund(tip)"
                                >
                                    Rembourser
                                </Button>
                            </div>
                        </div>
                    </div>
                </li>
            </ul>

            <nav
                v-if="tips.last_page > 1"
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
                        class="rounded-full"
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
                        class="rounded-full"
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
