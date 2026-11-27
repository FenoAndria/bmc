<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { Star } from '@lucide/vue';
import { computed, nextTick, ref } from 'vue';
import TipController from '@/actions/App/Http/Controllers/TipController';
import { formatEuros, parseEurosToCents } from '@/lib/money';

const props = defineProps<{
    token: string;
    establishment: string;
    label: string;
    employees: { id: number; name: string }[];
    presetAmounts: number[];
    minAmount: number;
    maxAmount: number;
}>();

const MESSAGE_MAX = 280;

const page = usePage();
const recordedTip = computed(
    () => page.flash.tip as { amount: number } | undefined,
);

const choice = ref<number | 'custom'>(props.presetAmounts[1]);
const customAmount = ref('');
const customInput = ref<HTMLInputElement | null>(null);

const form = useForm({
    amount: null as number | null,
    employee_id: null as number | null,
    message: '',
    rating: null as number | null,
});

const amount = computed<number | null>(() =>
    choice.value === 'custom'
        ? parseEurosToCents(customAmount.value)
        : choice.value,
);

const amountIsValid = computed(
    () =>
        amount.value !== null &&
        amount.value >= props.minAmount &&
        amount.value <= props.maxAmount,
);

const showCustomHint = computed(
    () =>
        choice.value === 'custom' &&
        customAmount.value !== '' &&
        !amountIsValid.value,
);

async function chooseCustom() {
    choice.value = 'custom';
    await nextTick();
    customInput.value?.focus();
}

function submit() {
    if (!amountIsValid.value) {
        return;
    }

    form.amount = amount.value;

    form.post(TipController.store.url(props.token), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            choice.value = props.presetAmounts[1];
            customAmount.value = '';
        },
    });
}

const optionClass =
    'flex cursor-pointer items-center justify-center rounded-xl border-2 bg-white text-stone-900 transition-colors has-focus-visible:ring-2 has-focus-visible:ring-amber-600 has-focus-visible:ring-offset-2 dark:bg-stone-900 dark:text-stone-100 dark:has-focus-visible:ring-offset-stone-950';
const selectedClass =
    'border-amber-700 bg-amber-50 dark:border-amber-500 dark:bg-amber-950/50';
const idleClass =
    'border-stone-200 hover:border-stone-300 dark:border-stone-700 dark:hover:border-stone-600';
</script>

<template>
    <Head :title="`Pourboire · ${establishment}`" />

    <div
        class="min-h-svh bg-stone-50 text-stone-900 dark:bg-stone-950 dark:text-stone-100"
    >
        <main class="mx-auto flex max-w-md flex-col gap-8 px-4 pt-8 pb-32">
            <header class="text-center">
                <p class="text-sm text-stone-600 dark:text-stone-400">
                    Un pourboire pour
                </p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight">
                    {{ establishment }}
                </h1>
                <p
                    class="mt-3 inline-block rounded-full bg-stone-200/70 px-3 py-1 text-xs font-medium text-stone-700 dark:bg-stone-800 dark:text-stone-300"
                >
                    {{ label }}
                </p>
            </header>

            <div
                v-if="recordedTip"
                role="status"
                class="rounded-xl border border-emerald-300 bg-emerald-50 p-4 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-100"
            >
                Pourboire de {{ formatEuros(recordedTip.amount) }} enregistré.
                Le paiement par carte sera bientôt disponible.
            </div>

            <form
                id="tip-form"
                class="flex flex-col gap-8"
                novalidate
                @submit.prevent="submit"
            >
                <fieldset class="flex flex-col gap-3">
                    <legend class="mb-3 text-base font-medium">Montant</legend>

                    <div class="grid grid-cols-3 gap-3">
                        <label
                            v-for="preset in presetAmounts"
                            :key="preset"
                            :class="[
                                optionClass,
                                'h-16 text-xl font-semibold',
                                choice === preset ? selectedClass : idleClass,
                            ]"
                        >
                            <input
                                v-model="choice"
                                type="radio"
                                name="amount"
                                :value="preset"
                                class="sr-only"
                            />
                            {{ formatEuros(preset) }}
                        </label>
                    </div>

                    <label
                        :class="[
                            optionClass,
                            'h-12 font-medium',
                            choice === 'custom' ? selectedClass : idleClass,
                        ]"
                    >
                        <input
                            type="radio"
                            name="amount"
                            value="custom"
                            class="sr-only"
                            :checked="choice === 'custom'"
                            @change="chooseCustom"
                        />
                        Autre montant
                    </label>

                    <div v-if="choice === 'custom'" class="flex flex-col gap-1">
                        <label for="custom-amount" class="sr-only">
                            Montant libre en euros
                        </label>
                        <div class="relative">
                            <input
                                id="custom-amount"
                                ref="customInput"
                                v-model="customAmount"
                                type="text"
                                inputmode="decimal"
                                autocomplete="off"
                                placeholder="Ex. 7,50"
                                aria-describedby="custom-amount-hint"
                                :aria-invalid="showCustomHint"
                                class="h-14 w-full rounded-xl border-2 border-stone-200 bg-white pr-10 pl-4 text-xl font-semibold outline-none focus:border-amber-700 dark:border-stone-700 dark:bg-stone-900 dark:focus:border-amber-500"
                            />
                            <span
                                class="pointer-events-none absolute inset-y-0 right-4 flex items-center text-xl text-stone-500"
                                aria-hidden="true"
                                >€</span
                            >
                        </div>
                        <p
                            id="custom-amount-hint"
                            class="text-sm"
                            :class="
                                showCustomHint
                                    ? 'text-red-700 dark:text-red-400'
                                    : 'text-stone-600 dark:text-stone-400'
                            "
                        >
                            Entre {{ formatEuros(minAmount) }} et
                            {{ formatEuros(maxAmount) }}.
                        </p>
                    </div>

                    <p
                        v-if="form.errors.amount"
                        class="text-sm text-red-700 dark:text-red-400"
                    >
                        {{ form.errors.amount }}
                    </p>
                </fieldset>

                <fieldset v-if="employees.length" class="flex flex-col gap-2">
                    <legend class="mb-3 text-base font-medium">
                        Pour qui ?
                        <span
                            class="font-normal text-stone-500 dark:text-stone-400"
                            >(facultatif)</span
                        >
                    </legend>

                    <label
                        :class="[
                            optionClass,
                            'h-12 justify-start px-4',
                            form.employee_id === null
                                ? selectedClass
                                : idleClass,
                        ]"
                    >
                        <input
                            v-model="form.employee_id"
                            type="radio"
                            name="employee_id"
                            :value="null"
                            class="sr-only"
                        />
                        Toute l’équipe (cagnotte commune)
                    </label>
                    <label
                        v-for="employee in employees"
                        :key="employee.id"
                        :class="[
                            optionClass,
                            'h-12 justify-start px-4',
                            form.employee_id === employee.id
                                ? selectedClass
                                : idleClass,
                        ]"
                    >
                        <input
                            v-model="form.employee_id"
                            type="radio"
                            name="employee_id"
                            :value="employee.id"
                            class="sr-only"
                        />
                        {{ employee.name }}
                    </label>

                    <p
                        v-if="form.errors.employee_id"
                        class="text-sm text-red-700 dark:text-red-400"
                    >
                        {{ form.errors.employee_id }}
                    </p>
                </fieldset>

                <fieldset class="flex flex-col gap-2">
                    <legend class="mb-3 text-base font-medium">
                        Votre note
                        <span
                            class="font-normal text-stone-500 dark:text-stone-400"
                            >(facultatif)</span
                        >
                    </legend>

                    <div class="flex items-center gap-1">
                        <label
                            v-for="value in 5"
                            :key="value"
                            class="cursor-pointer rounded-lg p-1.5 has-focus-visible:ring-2 has-focus-visible:ring-amber-600"
                        >
                            <input
                                v-model="form.rating"
                                type="radio"
                                name="rating"
                                :value="value"
                                class="sr-only"
                            />
                            <span class="sr-only">
                                {{ value }} étoile{{ value > 1 ? 's' : '' }}
                            </span>
                            <Star
                                aria-hidden="true"
                                class="size-9 transition-colors"
                                :class="
                                    form.rating !== null && value <= form.rating
                                        ? 'fill-amber-500 text-amber-600'
                                        : 'text-stone-300 dark:text-stone-600'
                                "
                            />
                        </label>
                        <button
                            v-if="form.rating !== null"
                            type="button"
                            class="ml-2 text-sm text-stone-600 underline underline-offset-4 dark:text-stone-400"
                            @click="form.rating = null"
                        >
                            Effacer
                        </button>
                    </div>

                    <p
                        v-if="form.errors.rating"
                        class="text-sm text-red-700 dark:text-red-400"
                    >
                        {{ form.errors.rating }}
                    </p>
                </fieldset>

                <div class="flex flex-col gap-2">
                    <label for="message" class="text-base font-medium">
                        Un petit mot
                        <span
                            class="font-normal text-stone-500 dark:text-stone-400"
                            >(facultatif)</span
                        >
                    </label>
                    <textarea
                        id="message"
                        v-model="form.message"
                        rows="3"
                        :maxlength="MESSAGE_MAX"
                        aria-describedby="message-count"
                        placeholder="Merci pour le service !"
                        class="w-full rounded-xl border-2 border-stone-200 bg-white px-4 py-3 outline-none focus:border-amber-700 dark:border-stone-700 dark:bg-stone-900 dark:focus:border-amber-500"
                    />
                    <p
                        id="message-count"
                        class="text-right text-xs text-stone-500 dark:text-stone-400"
                    >
                        {{ form.message.length }} / {{ MESSAGE_MAX }}
                    </p>
                    <p
                        v-if="form.errors.message"
                        class="text-sm text-red-700 dark:text-red-400"
                    >
                        {{ form.errors.message }}
                    </p>
                </div>
            </form>
        </main>

        <div
            class="fixed inset-x-0 bottom-0 border-t border-stone-200 bg-stone-50/95 px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] backdrop-blur dark:border-stone-800 dark:bg-stone-950/95"
        >
            <div class="mx-auto max-w-md">
                <button
                    type="submit"
                    form="tip-form"
                    :disabled="!amountIsValid || form.processing"
                    class="h-14 w-full rounded-xl bg-amber-700 text-lg font-semibold text-white transition-colors hover:bg-amber-800 focus-visible:ring-2 focus-visible:ring-amber-700 focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:bg-stone-300 disabled:text-stone-600 dark:focus-visible:ring-offset-stone-950 dark:disabled:bg-stone-800 dark:disabled:text-stone-400"
                >
                    <template v-if="form.processing">Envoi…</template>
                    <template v-else-if="amountIsValid && amount !== null">
                        Laisser {{ formatEuros(amount) }}
                    </template>
                    <template v-else>Choisissez un montant</template>
                </button>
                <p
                    class="mt-2 text-center text-xs text-stone-500 dark:text-stone-400"
                >
                    Paiement sécurisé par Stripe · mode test, aucun débit réel
                </p>
            </div>
        </div>
    </div>
</template>
