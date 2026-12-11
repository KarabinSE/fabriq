<template>
    <div
        :class="[
            'duration-500',
            'flex flex-col lg:shadow-light rounded-l-xl  text-primary-700',
            sidebar.expanded ? 'lg:rounded-l-none lg:rounded-r-xl' : ''
        ]"
    >
        <TooltipProvider
            :disabled="sidebar.expanded"
            :delay-duration="500"
        >
            <slot />
        </TooltipProvider>
    </div>
</template>

<script setup>
import { TooltipProvider } from '@fabriq/components/ui/tooltip'
import { useSidebarStore } from '@fabriq/stores/sidebarStore'

const sidebar = useSidebarStore()
</script>