<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { HandCoins, LayoutGrid, QrCode, Store, Users } from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index as employees } from '@/routes/employees';
import { edit as establishment } from '@/routes/establishment';
import { index as qrCodes } from '@/routes/qr-codes';
import { index as tips } from '@/routes/tips';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Tableau de bord',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Pourboires',
        href: tips(),
        icon: HandCoins,
    },
    {
        title: 'Employés',
        href: employees(),
        icon: Users,
    },
    {
        title: 'QR codes',
        href: qrCodes(),
        icon: QrCode,
    },
    {
        title: 'Établissement',
        href: establishment(),
        icon: Store,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
