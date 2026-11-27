<script setup lang="ts">
import { Form, Head, router } from '@inertiajs/vue3';
import QrCodeController from '@/actions/App/Http/Controllers/QrCodeController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/qr-codes';
import type { QrCode } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'QR codes', href: index() }],
    },
});

defineProps<{
    qrCodes: QrCode[];
}>();

/** A different accent for each card, for a bit of color. */
const accents = [
    'bg-amber-300',
    'bg-emerald-300',
    'bg-sky-300',
    'bg-rose-300',
    'bg-lime-300',
    'bg-orange-300',
];

function toggleActive(qrCode: QrCode) {
    router.visit(QrCodeController.update(qrCode.id), {
        data: { is_active: !qrCode.is_active },
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="QR codes" />

    <div class="mx-auto flex w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
        <Heading
            title="QR codes"
            description="Imprimez un QR code par table ou par comptoir. Un QR code désactivé n’accepte plus de pourboires."
        />

        <Form
            v-bind="QrCodeController.store.form()"
            reset-on-success
            :options="{ preserveScroll: true }"
            class="flex flex-col gap-2 rounded-2xl border bg-card p-4"
            v-slot="{ errors, processing }"
        >
            <Label for="new-qr-code">Nouveau QR code</Label>
            <div class="flex gap-2">
                <Input
                    id="new-qr-code"
                    name="label"
                    required
                    maxlength="100"
                    placeholder="Ex. Table 5, Comptoir, Terrasse"
                    autocomplete="off"
                />
                <Button type="submit" :disabled="processing">Créer</Button>
            </div>
            <InputError :message="errors.label" />
        </Form>

        <p
            v-if="qrCodes.length === 0"
            class="rounded-2xl border border-dashed p-6 text-center text-sm text-muted-foreground"
        >
            Aucun QR code pour le moment. Créez-en un pour commencer à recevoir
            des pourboires.
        </p>

        <ul v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <li
                v-for="(qrCode, index) in qrCodes"
                :key="qrCode.id"
                class="relative flex flex-col gap-4 overflow-hidden rounded-2xl border bg-card p-4 pt-6"
                :class="{ 'bg-muted/40': !qrCode.is_active }"
            >
                <span
                    aria-hidden="true"
                    class="absolute inset-x-0 top-0 h-2"
                    :class="
                        qrCode.is_active
                            ? accents[index % accents.length]
                            : 'bg-muted'
                    "
                />
                <div class="flex items-center justify-between gap-2">
                    <h2 class="truncate text-lg font-bold">
                        {{ qrCode.label }}
                    </h2>
                    <Badge
                        :variant="qrCode.is_active ? 'secondary' : 'outline'"
                        :class="{
                            'bg-emerald-100 text-emerald-900 dark:bg-emerald-950 dark:text-emerald-200':
                                qrCode.is_active,
                        }"
                    >
                        {{ qrCode.is_active ? 'Actif' : 'Inactif' }}
                    </Badge>
                </div>

                <img
                    :src="qrCode.preview"
                    :alt="`QR code ${qrCode.label}`"
                    class="mx-auto aspect-square w-44 rounded-xl border bg-white p-2"
                    :class="{ 'opacity-40': !qrCode.is_active }"
                />

                <a
                    :href="qrCode.url"
                    target="_blank"
                    rel="noopener"
                    class="truncate text-xs text-muted-foreground underline-offset-4 hover:underline"
                >
                    {{ qrCode.url }}
                </a>

                <Form
                    v-bind="QrCodeController.update.form(qrCode.id)"
                    :options="{ preserveScroll: true }"
                    class="flex flex-col gap-1"
                    v-slot="{ errors, processing, isDirty }"
                >
                    <Label :for="`qr-code-${qrCode.id}`" class="sr-only">
                        Libellé de {{ qrCode.label }}
                    </Label>
                    <div class="flex gap-2">
                        <Input
                            :id="`qr-code-${qrCode.id}`"
                            name="label"
                            :default-value="qrCode.label"
                            required
                            maxlength="100"
                            autocomplete="off"
                        />
                        <Button
                            type="submit"
                            variant="outline"
                            :disabled="processing || !isDirty"
                        >
                            Renommer
                        </Button>
                    </div>
                    <InputError :message="errors.label" />
                </Form>

                <div class="mt-auto flex gap-2">
                    <Button as-child class="flex-1">
                        <a :href="QrCodeController.download.url(qrCode.id)">
                            Télécharger (PNG)
                        </a>
                    </Button>
                    <Button variant="ghost" @click="toggleActive(qrCode)">
                        {{ qrCode.is_active ? 'Désactiver' : 'Activer' }}
                    </Button>
                </div>
            </li>
        </ul>
    </div>
</template>
