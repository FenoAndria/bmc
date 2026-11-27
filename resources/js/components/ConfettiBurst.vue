<script setup lang="ts">
/**
 * A one-off confetti shower, pure CSS. Hidden when the visitor prefers reduced motion.
 */
const COLORS = [
    '#f59e0b',
    '#ea580c',
    '#10b981',
    '#0ea5e9',
    '#f43f5e',
    '#84cc16',
];
const COUNT = 48;

/** Small deterministic pseudo-random sequence: same shower on every render, no flicker. */
function random(seed: number): number {
    const x = Math.sin(seed * 9301 + 49297) * 233280;

    return x - Math.floor(x);
}

const pieces = Array.from({ length: COUNT }, (_, index) => {
    const r = (offset: number) => random(index * 7 + offset);

    return {
        left: `${r(1) * 100}%`,
        width: `${6 + r(2) * 8}px`,
        height: `${8 + r(3) * 10}px`,
        color: COLORS[index % COLORS.length],
        round: r(4) > 0.65,
        delay: `${r(5) * 0.9}s`,
        duration: `${2.6 + r(6) * 1.8}s`,
        drift: `${(r(7) - 0.5) * 160}px`,
        spin: `${360 + r(8) * 540}deg`,
    };
});
</script>

<template>
    <div
        aria-hidden="true"
        class="motion-safe-only pointer-events-none fixed inset-0 z-0 overflow-hidden"
    >
        <span
            v-for="(piece, index) in pieces"
            :key="index"
            class="absolute -top-6 block"
            :class="piece.round ? 'rounded-full' : 'rounded-[2px]'"
            :style="{
                left: piece.left,
                width: piece.width,
                height: piece.round ? piece.width : piece.height,
                backgroundColor: piece.color,
                animation: `confetti-fall ${piece.duration} cubic-bezier(0.25, 0.6, 0.45, 1) ${piece.delay} both`,
                '--drift': piece.drift,
                '--spin': piece.spin,
            }"
        />
    </div>
</template>
