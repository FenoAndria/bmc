<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <Head title="QR code indisponible" />

    <main
        class="flex min-h-svh items-center justify-center bg-background px-6 text-foreground"
    >
        <div class="max-w-sm text-center">
            <span
                aria-hidden="true"
                class="mx-auto mb-6 flex size-20 items-center justify-center rounded-full bg-amber-200 text-4xl dark:bg-amber-900/60"
                >🔍</span
            >
            <h1 class="text-2xl font-bold">Ce QR code n’est pas actif</h1>
            <p class="mt-3 text-muted-foreground">
                Il a peut-être été remplacé. N’hésitez pas à demander au
                personnel un autre QR code.
            </p>
        </div>
    </main>
</template>
