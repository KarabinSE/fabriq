<template>
    <div
        v-if="sm"
        class="flex justify-between items-center shadow w-full p-5 bg-white"
    >
        <RouterLink to="home">
            <Logo class="h-7" />
        </RouterLink>

        <Sheet
            v-model:open="sidebar.mobileOpen"
        >
            <SheetTrigger>
                <MenuIcon class="size-8" />
            </SheetTrigger>

            <SheetContent>
                <NavList class="h-full" />
            </SheetContent>
        </Sheet>
    </div>

    <NavList class="max-lg:hidden fixed left-0 inset-y-0" />
</template>

<script setup>
import {
    Sheet,
    SheetContent,
    SheetTrigger,
} from '@fabriq/components/ui/sheet'
import NavList from '@fabriq/components/navigation/NavList.vue'
import Logo from '@fabriq/components/Logo.vue'
import { breakpointsTailwind, useBreakpoints } from '@vueuse/core'
import { MenuIcon } from '@lucide/vue'
import { useSidebarStore } from '@fabriq/stores/sidebarStore'

const breakpoints = useBreakpoints(breakpointsTailwind)
const sm = breakpoints.smallerOrEqual('lg')
const sidebar = useSidebarStore()
</script>
