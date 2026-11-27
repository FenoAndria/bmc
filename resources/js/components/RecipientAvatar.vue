<script setup lang="ts">
import { UsersRound } from '@lucide/vue';
import { computed } from 'vue';
import { recipientColor } from '@/lib/colors';

const props = withDefaults(
    defineProps<{
        /** Employee name, or null for the common pot. */
        name: string | null;
        size?: 'sm' | 'md';
    }>(),
    { size: 'md' },
);

const initials = computed(() =>
    (props.name ?? '')
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part[0]?.toUpperCase())
        .join(''),
);

const color = computed(() => recipientColor(props.name));
</script>

<template>
    <span
        aria-hidden="true"
        class="inline-flex shrink-0 items-center justify-center rounded-full font-display font-bold"
        :class="[
            color.avatar,
            size === 'sm' ? 'size-8 text-xs' : 'size-10 text-sm',
        ]"
    >
        <UsersRound v-if="name === null" class="size-1/2" />
        <template v-else>{{ initials }}</template>
    </span>
</template>
