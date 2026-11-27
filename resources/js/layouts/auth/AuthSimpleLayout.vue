<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();

const name = usePage().props.name;

/** Decorative coins on the brand panel. */
const coins = [
    {
        label: '2 €',
        class: 'top-[14%] left-[12%] size-20 bg-amber-300 text-amber-950',
        delay: '0s',
    },
    {
        label: '5 €',
        class: 'top-[30%] right-[14%] size-24 bg-orange-400 text-orange-950',
        delay: '0.8s',
    },
    {
        label: '10 €',
        class: 'bottom-[26%] left-[20%] size-28 bg-emerald-300 text-emerald-950',
        delay: '1.6s',
    },
    {
        label: '♥',
        class: 'top-[56%] right-[16%] size-16 bg-rose-300 text-rose-950',
        delay: '2.2s',
    },
];
</script>

<template>
    <div class="grid min-h-svh bg-background lg:grid-cols-2">
        <aside
            class="relative hidden overflow-hidden bg-sidebar text-sidebar-foreground lg:flex lg:flex-col lg:justify-between lg:p-12"
        >
            <Link :href="home()" class="relative z-10 flex items-center gap-3">
                <span
                    class="flex size-10 items-center justify-center rounded-xl bg-sidebar-primary text-sidebar-primary-foreground"
                >
                    <AppLogoIcon class="size-7" />
                </span>
                <span class="font-display text-xl font-bold">{{ name }}</span>
            </Link>

            <div aria-hidden="true">
                <span
                    v-for="coin in coins"
                    :key="coin.label"
                    class="absolute flex animate-coin-float items-center justify-center rounded-full font-display text-xl font-extrabold shadow-[inset_0_-6px_0_rgb(0_0_0/0.12)]"
                    :class="coin.class"
                    :style="{ animationDelay: coin.delay }"
                >
                    {{ coin.label }}
                </span>
            </div>

            <div class="relative z-10 max-w-sm">
                <p class="font-display text-4xl leading-tight font-bold">
                    Les pourboires,
                    <span class="text-sidebar-primary">en un scan.</span>
                </p>
                <p class="mt-3 text-sidebar-foreground/70">
                    Vos clients remercient l’équipe en quelques secondes. Vous
                    suivez tout ici.
                </p>
            </div>
        </aside>

        <main class="flex flex-col items-center justify-center p-6 md:p-10">
            <div class="w-full max-w-sm">
                <div class="flex flex-col gap-8">
                    <div class="flex flex-col items-center gap-4">
                        <Link
                            :href="home()"
                            class="flex size-12 items-center justify-center rounded-2xl bg-primary text-primary-foreground lg:hidden"
                        >
                            <AppLogoIcon class="size-8" />
                            <span class="sr-only">{{ name }}</span>
                        </Link>
                        <div class="space-y-2 text-center">
                            <h1 class="text-2xl font-bold">{{ title }}</h1>
                            <p class="text-sm text-muted-foreground">
                                {{ description }}
                            </p>
                        </div>
                    </div>
                    <slot />
                </div>
            </div>
        </main>
    </div>
</template>
