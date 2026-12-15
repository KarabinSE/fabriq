<template>
    <div
        :class="[
            'duration-500',
            sidebar.expanded ? 'p-3 pt-0' : 'p-3 pt-0 lg:px-2 lg:py-3'
        ]"
    >
        <div
            :class="[
                'duration-500 pt-3 border-t',
            ]"
        >
            <TooltipProvider
                :disabled="(sidebar.isMobile || sidebar.expanded)"
                :delay-duration="500"
            >
                <slot />
            </TooltipProvider>
        </div>
    </div>
</template>

<script setup>
import { TooltipProvider } from '@fabriq/components/ui/tooltip'
import { useSidebarStore } from '@fabriq/stores/sidebarStore'

const sidebar = useSidebarStore()
</script>