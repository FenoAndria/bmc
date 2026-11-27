<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

type Props = {
    className?: HTMLAttributes['class'];
};

defineProps<Props>();
</script>

<template>
    <!-- A coin with a heart: a tip given with care. -->
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 32 32"
        fill="none"
        :class="className"
        v-bind="$attrs"
    >
        <circle
            cx="16"
            cy="16"
            r="13"
            stroke="currentColor"
            stroke-width="2.5"
        />
        <circle
            cx="16"
            cy="16"
            r="9"
            stroke="currentColor"
            stroke-width="1.25"
            stroke-dasharray="2 2.5"
            opacity="0.6"
        />
        <path
            fill="currentColor"
            d="M16 21.5s-5-3.1-5-6.6a2.9 2.9 0 0 1 5-2 2.9 2.9 0 0 1 5 2c0 3.5-5 6.6-5 6.6Z"
        />
    </svg>
</template>
