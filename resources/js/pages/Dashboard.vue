<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Tableau de bord',
                href: dashboard(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Tableau de bord" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <Heading
            title="Tableau de bord"
            description="Suivez les pourboires reçus par votre établissement."
        />

        <p class="text-sm text-muted-foreground">
            Aucun pourboire pour le moment.
        </p>
    </div>
</template>
