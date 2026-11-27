<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import { home } from '@/routes';

const props = defineProps<{
    status: 403 | 404 | 500 | 503;
}>();

const content = computed(
    () =>
        ({
            403: {
                emoji: '🔒',
                color: 'bg-sky-200 dark:bg-sky-900/60',
                title: 'Accès refusé',
                text: 'Vous n’avez pas accès à cette page.',
            },
            404: {
                emoji: '🧭',
                color: 'bg-amber-200 dark:bg-amber-900/60',
                title: 'Page introuvable',
                text: 'Cette page n’existe pas, ou plus.',
            },
            500: {
                emoji: '🫖',
                color: 'bg-rose-200 dark:bg-rose-900/60',
                title: 'Oups, une erreur',
                text: 'Quelque chose s’est mal passé de notre côté. Réessayez dans un instant.',
            },
            503: {
                emoji: '🛠️',
                color: 'bg-emerald-200 dark:bg-emerald-900/60',
                title: 'Petite pause',
                text: 'L’application est en maintenance. Revenez bientôt.',
            },
        })[props.status],
);
</script>

<template>
    <Head :title="content.title" />

    <main
        class="flex min-h-svh items-center justify-center bg-background px-6 py-12 text-foreground"
    >
        <div class="max-w-sm text-center">
            <span
                aria-hidden="true"
                class="mx-auto flex size-24 animate-pop-in items-center justify-center rounded-full text-5xl"
                :class="content.color"
                >{{ content.emoji }}</span
            >
            <p
                class="mt-6 font-display text-6xl font-extrabold text-primary/30"
            >
                {{ status }}
            </p>
            <h1 class="mt-2 text-2xl font-bold">{{ content.title }}</h1>
            <p class="mt-2 text-muted-foreground">{{ content.text }}</p>
            <Link
                :href="home()"
                class="mt-8 inline-flex h-12 items-center justify-center rounded-full bg-primary px-6 font-semibold text-primary-foreground hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
            >
                Retour à l’accueil
            </Link>
        </div>
    </main>
</template>
