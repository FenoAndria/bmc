<script setup lang="ts">
import { Head, Link, usePoll } from '@inertiajs/vue3';
import { CircleX } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import ConfettiBurst from '@/components/ConfettiBurst.vue';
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
        class="relative flex min-h-svh items-center justify-center overflow-hidden bg-background px-6 py-12 text-foreground"
    >
        <div
            class="relative z-10 w-full max-w-sm text-center"
            aria-live="polite"
        >
            <template v-if="tip.status === 'paid'">
                <ConfettiBurst />

                <div
                    class="mx-auto flex size-24 animate-pop-in items-center justify-center rounded-full bg-emerald-500 shadow-[0_10px_30px_-8px] shadow-emerald-500/60"
                >
                    <svg
                        viewBox="0 0 52 52"
                        class="size-14 text-white"
                        aria-hidden="true"
                    >
                        <path
                            d="M14 27l8 8 16-17"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="5"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            class="animate-draw-check"
                        />
                    </svg>
                </div>

                <h1
                    class="mt-6 animate-rise-in text-3xl font-extrabold"
                    style="animation-delay: 0.5s"
                >
                    Merci beaucoup !
                </h1>

                <p
                    class="mt-3 animate-rise-in font-display text-5xl font-extrabold text-primary tabular-nums"
                    style="animation-delay: 0.65s"
                >
                    {{ formatEuros(tip.amount) }}
                </p>
                <p
                    class="mt-2 animate-rise-in text-muted-foreground"
                    style="animation-delay: 0.75s"
                >
                    <template v-if="tip.employee"
                        >pour {{ tip.employee }}</template
                    >
                    <template v-else>pour toute l’équipe</template>
                    · {{ establishment }}
                </p>

                <figure
                    v-if="thankYouMessage"
                    class="relative mt-8 animate-rise-in rounded-2xl border border-amber-200 bg-amber-50 p-5 text-left text-amber-950 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-50"
                    style="animation-delay: 0.95s"
                >
                    <span
                        class="absolute -top-3 left-5 rounded-full bg-amber-300 px-2.5 py-0.5 text-xs font-semibold text-amber-950"
                        >Un mot de l’équipe</span
                    >
                    <blockquote class="whitespace-pre-line">
                        {{ thankYouMessage }}
                    </blockquote>
                </figure>

                <p
                    class="mt-8 animate-rise-in text-xs text-muted-foreground"
                    style="animation-delay: 1.1s"
                >
                    Vous pouvez fermer cette page.
                </p>
            </template>

            <template v-else-if="tip.status === 'pending'">
                <div
                    class="mx-auto flex size-20 items-center justify-center rounded-full bg-amber-300 text-amber-950"
                    :class="{ 'animate-coin-float': !stillPending }"
                >
                    <AppLogoIcon class="size-12" aria-hidden="true" />
                </div>
                <h1 class="mt-6 text-2xl font-bold">
                    Paiement en cours de confirmation
                </h1>
                <p class="mt-2 text-muted-foreground">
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
                <div
                    class="mx-auto flex size-20 items-center justify-center rounded-full bg-muted text-muted-foreground"
                >
                    <CircleX class="size-10" aria-hidden="true" />
                </div>
                <h1 class="mt-6 text-2xl font-bold">
                    <template v-if="tip.status === 'refunded'"
                        >Pourboire remboursé</template
                    >
                    <template v-else>Le paiement n’a pas abouti</template>
                </h1>
                <p class="mt-2 text-muted-foreground">
                    <template v-if="tip.status === 'refunded'">
                        Ce pourboire de {{ formatEuros(tip.amount) }} a été
                        remboursé.
                    </template>
                    <template v-else>Aucun montant n’a été débité.</template>
                </p>
                <Link
                    v-if="token && tip.status !== 'refunded'"
                    :href="create(token)"
                    class="mt-6 inline-flex h-12 items-center justify-center rounded-full bg-primary px-6 font-semibold text-primary-foreground hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
                >
                    Réessayer
                </Link>
            </template>
        </div>
    </main>
</template>
