<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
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

defineProps<{
    establishment: Establishment;
}>();
</script>

<template>
    <Head title="Établissement" />

    <div class="flex max-w-xl flex-1 flex-col gap-8 p-4">
        <Heading
            title="Établissement"
            description="Ces informations sont visibles par vos clients."
        />

        <Form
            v-bind="EstablishmentController.update.form()"
            :options="{ preserveScroll: true }"
            class="flex flex-col gap-6"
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
                    :value="establishment.thank_you_message ?? ''"
                    rows="4"
                    maxlength="500"
                    aria-describedby="thank_you_message_hint"
                    class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 aria-invalid:border-destructive dark:bg-input/30"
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
    </div>
</template>
