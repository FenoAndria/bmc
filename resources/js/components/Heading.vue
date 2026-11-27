<script setup lang="ts">
type Props = {
    title: string;
    description?: string;
    variant?: 'default' | 'small';
};

withDefaults(defineProps<Props>(), {
    variant: 'default',
});
</script>

<template>
    <header :class="variant === 'small' ? '' : 'mb-2 space-y-1'">
        <h2
            :class="
                variant === 'small'
                    ? 'mb-0.5 text-lg font-bold'
                    : 'text-3xl font-bold md:text-4xl'
            "
        >
            {{ title }}
        </h2>
        <p
            v-if="description"
            :class="
                variant === 'small'
                    ? 'text-sm text-muted-foreground'
                    : 'text-muted-foreground'
            "
        >
            {{ description }}
        </p>
    </header>
</template>
