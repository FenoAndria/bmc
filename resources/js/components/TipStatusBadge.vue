<script setup lang="ts">
import type { TipStatus } from '@/types';

defineProps<{
    status: TipStatus;
    label: string;
}>();

const classes: Record<TipStatus, string> = {
    paid: 'bg-emerald-100 text-emerald-900 dark:bg-emerald-950 dark:text-emerald-200',
    pending:
        'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200',
    refunded: 'bg-sky-100 text-sky-900 dark:bg-sky-950 dark:text-sky-200',
    expired:
        'bg-stone-100 text-stone-700 dark:bg-stone-800 dark:text-stone-300',
    failed: 'bg-red-100 text-red-900 dark:bg-red-950 dark:text-red-200',
};
</script>

<template>
    <span
        class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap"
        :class="classes[status]"
    >
        {{ label }}
    </span>
</template>
