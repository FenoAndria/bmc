<script setup lang="ts">
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { Star } from '@lucide/vue';
import { computed, nextTick, ref } from 'vue';
import TipController from '@/actions/App/Http/Controllers/TipController';
import RecipientAvatar from '@/components/RecipientAvatar.vue';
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
const paymentError = computed(() => page.props.errors.payment);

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

    // On success the server answers with an external redirect to Stripe Checkout.
    form.post(TipController.store.url(props.token), { preserveScroll: true });
}

const optionClass =
    'flex cursor-pointer items-center justify-center rounded-2xl border-2 bg-card text-card-foreground transition-all has-focus-visible:ring-2 has-focus-visible:ring-ring has-focus-visible:ring-offset-2 has-focus-visible:ring-offset-background';
const selectedClass = 'border-primary bg-accent shadow-sm';
const idleClass = 'border-border hover:border-primary/40';

/** Each preset gets its own color when selected, for a bit of fun. */
const presetColors = [
    'border-amber-500 bg-amber-100 text-amber-950 dark:bg-amber-900/50 dark:text-amber-50',
    'border-orange-500 bg-orange-100 text-orange-950 dark:bg-orange-900/50 dark:text-orange-50',
    'border-emerald-500 bg-emerald-100 text-emerald-950 dark:bg-emerald-900/50 dark:text-emerald-50',
];
</script>

<template>
    <Head :title="`Pourboire · ${establishment}`" />

    <div class="min-h-svh bg-background text-foreground">
        <main class="mx-auto flex max-w-md flex-col gap-8 px-4 pt-8 pb-32">
            <header class="flex flex-col items-center text-center">
                <span
                    aria-hidden="true"
                    class="flex size-16 rotate-[-4deg] items-center justify-center rounded-2xl bg-primary font-display text-3xl font-extrabold text-primary-foreground shadow-[0_8px_0_-2px] shadow-amber-300 dark:shadow-amber-700"
                    >{{ establishment.charAt(0) }}</span
                >
                <p class="mt-4 text-sm text-muted-foreground">
                    Un pourboire pour
                </p>
                <h1 class="mt-0.5 text-3xl font-extrabold">
                    {{ establishment }}
                </h1>
                <p
                    class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-secondary px-3 py-1 text-xs font-semibold text-secondary-foreground"
                >
                    <span
                        class="size-1.5 rounded-full bg-emerald-500"
                        aria-hidden="true"
                    />
                    {{ label }}
                </p>
            </header>

            <div
                v-if="paymentError"
                role="alert"
                class="rounded-xl border border-red-300 bg-red-50 p-4 text-sm text-red-900 dark:border-red-800 dark:bg-red-950/50 dark:text-red-100"
            >
                {{ paymentError }}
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
                            v-for="(preset, index) in presetAmounts"
                            :key="preset"
                            :class="[
                                optionClass,
                                'h-20 font-display text-2xl font-extrabold',
                                choice === preset
                                    ? [
                                          presetColors[
                                              index % presetColors.length
                                          ],
                                          'scale-[1.03] shadow-sm',
                                      ]
                                    : idleClass,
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
                                class="h-14 w-full rounded-2xl border-2 border-border bg-card pr-10 pl-4 font-display text-2xl font-bold outline-none focus:border-primary"
                            />
                            <span
                                class="pointer-events-none absolute inset-y-0 right-4 flex items-center text-xl text-muted-foreground"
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
                                    : 'text-muted-foreground'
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
                        <span class="font-normal text-muted-foreground"
                            >(facultatif)</span
                        >
                    </legend>

                    <label
                        :class="[
                            optionClass,
                            'h-14 justify-start px-3',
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
                        <RecipientAvatar :name="null" size="sm" class="mr-3" />
                        Toute l’équipe (cagnotte commune)
                    </label>
                    <label
                        v-for="employee in employees"
                        :key="employee.id"
                        :class="[
                            optionClass,
                            'h-14 justify-start px-3',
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
                        <RecipientAvatar
                            :name="employee.name"
                            size="sm"
                            class="mr-3"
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
                        <span class="font-normal text-muted-foreground"
                            >(facultatif)</span
                        >
                    </legend>

                    <div class="flex items-center gap-1">
                        <label
                            v-for="value in 5"
                            :key="value"
                            class="cursor-pointer rounded-lg p-1.5 has-focus-visible:ring-2 has-focus-visible:ring-ring"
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
                                        : 'text-muted-foreground/40'
                                "
                            />
                        </label>
                        <button
                            v-if="form.rating !== null"
                            type="button"
                            class="ml-2 text-sm text-muted-foreground underline underline-offset-4"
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
                        <span class="font-normal text-muted-foreground"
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
                        class="w-full rounded-2xl border-2 border-border bg-card px-4 py-3 outline-none focus:border-primary"
                    />
                    <p
                        id="message-count"
                        class="text-right text-xs text-muted-foreground"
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
            class="fixed inset-x-0 bottom-0 border-t bg-background px-4 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]"
        >
            <div class="mx-auto max-w-md">
                <button
                    type="submit"
                    form="tip-form"
                    :disabled="!amountIsValid || form.processing"
                    class="h-14 w-full rounded-full bg-primary font-display text-lg font-bold text-primary-foreground shadow-[0_6px_0_-1px] shadow-orange-900/40 transition-all hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-background focus-visible:outline-none active:translate-y-0.5 active:shadow-none disabled:cursor-not-allowed disabled:bg-muted disabled:text-muted-foreground disabled:shadow-none"
                >
                    <template v-if="form.processing">
                        Redirection vers le paiement…
                    </template>
                    <template v-else-if="amountIsValid && amount !== null">
                        Laisser {{ formatEuros(amount) }}
                    </template>
                    <template v-else>Choisissez un montant</template>
                </button>
                <p class="mt-2 text-center text-xs text-muted-foreground">
                    Paiement sécurisé par Stripe · mode test, aucun débit réel
                </p>
            </div>
        </div>
    </div>
</template>
