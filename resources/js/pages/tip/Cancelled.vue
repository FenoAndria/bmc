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
        class="flex min-h-svh items-center justify-center bg-background px-6 py-12 text-foreground"
    >
        <div class="w-full max-w-sm text-center">
            <span
                aria-hidden="true"
                class="mx-auto mb-6 flex size-20 items-center justify-center rounded-full bg-sky-200 text-4xl dark:bg-sky-900/60"
                >🙌</span
            >
            <h1 class="text-2xl font-bold">Paiement annulé</h1>
            <p class="mt-2 text-muted-foreground">
                Pas de souci, aucun montant n’a été débité.
            </p>
            <Link
                :href="create(token)"
                class="mt-6 inline-flex h-12 items-center justify-center rounded-full bg-primary px-6 font-semibold text-primary-foreground hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:outline-none"
            >
                Laisser un pourboire
            </Link>
        </div>
    </main>
</template>
