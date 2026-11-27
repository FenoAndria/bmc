<script setup lang="ts">
import { Head, Link, usePoll } from '@inertiajs/vue3';
import { CircleCheck, CircleX, Clock } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { formatEuros } from '@/lib/money';
import { create } from '@/routes/tips';

type TipStatus = 'pending' | 'paid' | 'expired' | 'failed' | 'refunded';

const props = defineProps<{
    tip: { status: TipStatus; amount: number; employee: string | null };
    establishment: string;
    thankYouMessage: string | null;
    token: string | null;
}>();

/** The webhook usually lands within seconds; stop checking after about 30 s. */
const MAX_POLLS = 15;
const polls = ref(0);

const { stop } = usePoll(
    2000,
    {
        only: ['tip'],
        onFinish: () => {
            polls.value++;

            if (polls.value >= MAX_POLLS) {
                stop();
            }
        },
    },
    { autoStart: props.tip.status === 'pending' },
);

watch(
    () => props.tip.status,
    (status) => {
        if (status !== 'pending') {
            stop();
        }
    },
);

const stillPending = computed(
    () => props.tip.status === 'pending' && polls.value >= MAX_POLLS,
);
</script>

<template>
    <Head :title="`Merci · ${establishment}`" />

    <main
        class="flex min-h-svh items-center justify-center bg-stone-50 px-6 py-12 text-stone-900 dark:bg-stone-950 dark:text-stone-100"
    >
        <div class="w-full max-w-sm text-center" aria-live="polite">
            <template v-if="tip.status === 'paid'">
                <CircleCheck
                    class="mx-auto size-14 text-emerald-600 dark:text-emerald-400"
                    aria-hidden="true"
                />
                <h1 class="mt-4 text-2xl font-semibold tracking-tight">
                    Merci pour votre pourboire !
                </h1>
                <p class="mt-2 text-stone-600 dark:text-stone-400">
                    {{ formatEuros(tip.amount) }}
                    <template v-if="tip.employee">
                        pour {{ tip.employee }}</template
                    >
                    <template v-else> pour toute l’équipe</template>
                    · {{ establishment }}
                </p>
                <blockquote
                    v-if="thankYouMessage"
                    class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-left whitespace-pre-line text-amber-950 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-50"
                >
                    {{ thankYouMessage }}
                </blockquote>
            </template>

            <template v-else-if="tip.status === 'pending'">
                <Clock
                    class="mx-auto size-14 text-amber-600 dark:text-amber-400"
                    :class="{ 'animate-pulse': !stillPending }"
                    aria-hidden="true"
                />
                <h1 class="mt-4 text-2xl font-semibold tracking-tight">
                    Paiement en cours de confirmation
                </h1>
                <p class="mt-2 text-stone-600 dark:text-stone-400">
                    <template v-if="!stillPending">
                        Cela ne prend que quelques secondes…
                    </template>
                    <template v-else>
                        La confirmation prend plus de temps que prévu. Votre
                        pourboire sera pris en compte dès que la banque l’aura
                        validé : vous pouvez fermer cette page.
                    </template>
                </p>
            </template>

            <template v-else>
                <CircleX
                    class="mx-auto size-14 text-stone-500"
                    aria-hidden="true"
                />
                <h1 class="mt-4 text-2xl font-semibold tracking-tight">
                    <template v-if="tip.status === 'refunded'"
                        >Pourboire remboursé</template
                    >
                    <template v-else>Le paiement n’a pas abouti</template>
                </h1>
                <p class="mt-2 text-stone-600 dark:text-stone-400">
                    <template v-if="tip.status === 'refunded'">
                        Ce pourboire de {{ formatEuros(tip.amount) }} a été
                        remboursé.
                    </template>
                    <template v-else>Aucun montant n’a été débité.</template>
                </p>
                <Link
                    v-if="token && tip.status !== 'refunded'"
                    :href="create(token)"
                    class="mt-6 inline-flex h-12 items-center justify-center rounded-xl bg-amber-700 px-6 font-semibold text-white hover:bg-amber-800 focus-visible:ring-2 focus-visible:ring-amber-700 focus-visible:ring-offset-2 focus-visible:outline-none"
                >
                    Réessayer
                </Link>
            </template>
        </div>
    </main>
</template>
