<template>
    <!-- <div
        v-if="sm"
        class="flex justify-between items-center bg- borde-b shadow w-full p-5"
    >
        <RouterLink to="home">
            <Logo />
        </RouterLink>

        <Sheet>
            <SheetTrigger>
                <MenuIcon />
            </SheetTrigger>
            <SheetContent class="p-0 border-0 bg-transparent">
                <NavList class="h-full" />
            </SheetContent>
        </Sheet>
    </div> -->

    <NavList class="max-lg:hidden" />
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

const breakpoints = useBreakpoints(breakpointsTailwind)
const sm = breakpoints.smallerOrEqual('lg')
</script>
