<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import EstablishmentController from '@/actions/App/Http/Controllers/EstablishmentController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/establishment';
import type { Establishment } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Établissement', href: edit() }],
    },
});

const props = defineProps<{
    establishment: Establishment;
}>();

/** Drives the live preview of what the customer sees after paying. */
const message = ref(props.establishment.thank_you_message ?? '');
</script>

<template>
    <Head title="Établissement" />

    <div
        class="mx-auto grid w-full max-w-5xl flex-1 content-start gap-6 p-4 md:p-6 lg:grid-cols-2 lg:items-start"
    >
        <Heading
            title="Établissement"
            description="Ces informations sont visibles par vos clients."
            class="lg:col-span-2"
        />

        <Form
            v-bind="EstablishmentController.update.form()"
            :options="{ preserveScroll: true }"
            class="flex flex-col gap-6 rounded-2xl border bg-card p-5"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">Nom de l’établissement</Label>
                <Input
                    id="name"
                    name="name"
                    :default-value="establishment.name"
                    required
                    maxlength="255"
                    autocomplete="organization"
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="thank_you_message">Message de remerciement</Label>
                <textarea
                    id="thank_you_message"
                    name="thank_you_message"
                    v-model="message"
                    rows="4"
                    maxlength="500"
                    aria-describedby="thank_you_message_hint"
                    class="w-full rounded-xl border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive dark:bg-input/30"
                />
                <p
                    id="thank_you_message_hint"
                    class="text-xs text-muted-foreground"
                >
                    Affiché au client après son pourboire (500 caractères max).
                </p>
                <InputError :message="errors.thank_you_message" />
            </div>

            <div>
                <Button type="submit" :disabled="processing"
                    >Enregistrer</Button
                >
            </div>
        </Form>

        <aside
            aria-labelledby="preview-title"
            class="rounded-2xl border border-dashed bg-muted/40 p-5"
        >
            <h2
                id="preview-title"
                class="text-sm font-semibold text-muted-foreground"
            >
                Aperçu côté client
            </h2>
            <div class="mt-4 rounded-2xl bg-background p-6 text-center">
                <span
                    aria-hidden="true"
                    class="mx-auto flex size-14 items-center justify-center rounded-full bg-emerald-500 text-2xl text-white"
                    >✓</span
                >
                <p class="mt-3 font-display text-2xl font-extrabold">
                    Merci beaucoup !
                </p>
                <p
                    v-if="message.trim()"
                    class="mt-4 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-left whitespace-pre-line text-amber-950 dark:border-amber-900/60 dark:bg-amber-950/40 dark:text-amber-50"
                >
                    {{ message }}
                </p>
                <p v-else class="mt-4 text-sm text-muted-foreground">
                    Sans message, le client voit seulement « Merci beaucoup ! ».
                </p>
            </div>
        </aside>
    </div>
</template>
