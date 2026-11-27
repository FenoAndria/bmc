<script setup lang="ts">
import { Form, Head, router } from '@inertiajs/vue3';
import EmployeeController from '@/actions/App/Http/Controllers/EmployeeController';
import Heading from '@/components/Heading.vue';
import RecipientAvatar from '@/components/RecipientAvatar.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/employees';
import type { Employee } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Employés', href: index() }],
    },
});

defineProps<{
    employees: Employee[];
    commonPotTipsCount: number;
}>();

function toggleActive(employee: Employee) {
    router.visit(EmployeeController.update(employee.id), {
        data: { is_active: !employee.is_active },
        preserveScroll: true,
    });
}

function destroy(employee: Employee) {
    if (!confirm(`Supprimer ${employee.name} ?`)) {
        return;
    }

    router.visit(EmployeeController.destroy(employee.id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Employés" />

    <div class="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-6 p-4 md:p-6">
        <Heading
            title="Employés"
            description="Les employés actifs peuvent être choisis par les clients au moment du pourboire."
        />

        <Form
            v-bind="EmployeeController.store.form()"
            reset-on-success
            :options="{ preserveScroll: true }"
            class="flex flex-col gap-2 rounded-2xl border bg-card p-4"
            v-slot="{ errors, processing }"
        >
            <Label for="new-employee">Ajouter un employé</Label>
            <div class="flex gap-2">
                <Input
                    id="new-employee"
                    name="name"
                    required
                    maxlength="100"
                    placeholder="Prénom"
                    autocomplete="off"
                />
                <Button type="submit" :disabled="processing">Ajouter</Button>
            </div>
            <InputError :message="errors.name" />
        </Form>

        <div
            class="flex items-center gap-3 rounded-2xl border border-orange-200 bg-orange-50 p-4 dark:border-orange-900/60 dark:bg-orange-950/30"
        >
            <RecipientAvatar :name="null" />
            <div class="flex-1">
                <p class="font-medium">Cagnotte commune</p>
                <p class="text-sm text-muted-foreground">
                    Pourboires laissés à toute l’équipe, sans employé choisi.
                </p>
            </div>
            <span class="text-xs whitespace-nowrap text-muted-foreground">
                {{ commonPotTipsCount }} pourboire{{
                    commonPotTipsCount > 1 ? 's' : ''
                }}
            </span>
        </div>

        <p
            v-if="employees.length === 0"
            class="rounded-2xl border border-dashed p-6 text-center text-sm text-muted-foreground"
        >
            Aucun employé pour le moment. Les pourboires iront dans la cagnotte
            commune.
        </p>

        <ul v-else class="divide-y rounded-2xl border bg-card">
            <li
                v-for="employee in employees"
                :key="employee.id"
                class="flex flex-col gap-3 p-4 sm:flex-row sm:items-start"
                :class="{ 'bg-muted/40': !employee.is_active }"
            >
                <RecipientAvatar
                    :name="employee.name"
                    class="hidden sm:inline-flex"
                    :class="{ 'opacity-50': !employee.is_active }"
                />
                <Form
                    v-bind="EmployeeController.update.form(employee.id)"
                    :options="{ preserveScroll: true }"
                    class="flex flex-1 flex-col gap-1"
                    v-slot="{ errors, processing, isDirty }"
                >
                    <Label :for="`employee-${employee.id}`" class="sr-only">
                        Nom de {{ employee.name }}
                    </Label>
                    <div class="flex gap-2">
                        <Input
                            :id="`employee-${employee.id}`"
                            name="name"
                            :default-value="employee.name"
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
                    <InputError :message="errors.name" />
                </Form>

                <div class="flex items-center gap-2 sm:h-9">
                    <Badge
                        :variant="employee.is_active ? 'secondary' : 'outline'"
                        :class="{
                            'bg-emerald-100 text-emerald-900 dark:bg-emerald-950 dark:text-emerald-200':
                                employee.is_active,
                        }"
                    >
                        {{ employee.is_active ? 'Actif' : 'Inactif' }}
                    </Badge>
                    <span
                        class="text-xs whitespace-nowrap text-muted-foreground"
                    >
                        {{ employee.tips_count }} pourboire{{
                            employee.tips_count > 1 ? 's' : ''
                        }}
                    </span>
                    <Button
                        variant="ghost"
                        size="sm"
                        @click="toggleActive(employee)"
                    >
                        {{ employee.is_active ? 'Désactiver' : 'Activer' }}
                    </Button>
                    <Button
                        v-if="employee.tips_count === 0"
                        variant="ghost"
                        size="sm"
                        class="text-destructive"
                        @click="destroy(employee)"
                    >
                        Supprimer
                    </Button>
                </div>
            </li>
        </ul>
    </div>
</template>
