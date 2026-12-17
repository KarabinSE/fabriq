<template>
    <div
        :class="[
            'duration-500',
            sidebar.expanded ? 'p-3 pt-0' : 'p-3 pt-0 lg:px-2 lg:py-3'
        ]"
    >
        <div
            :class="[
                // 'pt-3 border-t ',
                'duration-500 flex flex-col gap-4',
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