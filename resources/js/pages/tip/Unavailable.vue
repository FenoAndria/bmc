<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <Head title="QR code indisponible" />

    <main
        class="flex min-h-svh items-center justify-center bg-stone-50 px-6 text-stone-900 dark:bg-stone-950 dark:text-stone-100"
    >
        <div class="max-w-sm text-center">
            <h1 class="text-xl font-semibold">Ce QR code n’est pas actif</h1>
            <p class="mt-3 text-stone-600 dark:text-stone-400">
                Il a peut-être été remplacé. N’hésitez pas à demander au
                personnel un autre QR code.
            </p>
        </div>
    </main>
</template>
