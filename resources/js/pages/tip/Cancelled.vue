<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { create } from '@/routes/tips';

defineProps<{
    token: string;
    establishment: string;
}>();
</script>

<template>
    <Head :title="`Paiement annulé · ${establishment}`" />

    <main
        class="flex min-h-svh items-center justify-center bg-stone-50 px-6 py-12 text-stone-900 dark:bg-stone-950 dark:text-stone-100"
    >
        <div class="w-full max-w-sm text-center">
            <h1 class="text-2xl font-semibold tracking-tight">
                Paiement annulé
            </h1>
            <p class="mt-2 text-stone-600 dark:text-stone-400">
                Pas de souci, aucun montant n’a été débité.
            </p>
            <Link
                :href="create(token)"
                class="mt-6 inline-flex h-12 items-center justify-center rounded-xl bg-amber-700 px-6 font-semibold text-white hover:bg-amber-800 focus-visible:ring-2 focus-visible:ring-amber-700 focus-visible:ring-offset-2 focus-visible:outline-none"
            >
                Laisser un pourboire
            </Link>
        </div>
    </main>
</template>
