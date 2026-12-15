<template>
    <div
        :class="[
            'duration-500 flex-1 relative',
            sidebar.expanded ? 'px-3' : 'px-3 lg:px-1',
        ]"
    >
        <div class="scrollbar-thin absolute inset-0 overflow-y-auto">
            <div
                :class="[
                    'duration-500 flex flex-col gap-5',
                    sidebar.expanded ? 'px-3 py-5' : 'py-5 lg:py-2 px-2',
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
    </div>
</template>

<script setup>
import { TooltipProvider } from '@fabriq/components/ui/tooltip'
import { useSidebarStore } from '@fabriq/stores/sidebarStore'

const sidebar = useSidebarStore()
</script>
