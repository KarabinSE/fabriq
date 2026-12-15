<template>
    <div
        :class="[
            'duration-500',
            'p-3 pb-0',
            sidebar.expanded ? '' : ' lg:p-1'
        ]"
    >
        <div
            :class="[
                'duration-500 overflow-hidden border-b py-3 px-2',
                sidebar.expanded ? '' : 'lg:px-0 lg:py-2'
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