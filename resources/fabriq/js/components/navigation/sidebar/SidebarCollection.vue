<template>
    <div class="overflow-hidden">
        <div
            :class="[
                'duration-500',
                'font-semibold text-xs text-gray-600 mb-1 pl-2',
                sidebar.expanded ? '' : 'lg:-translate-y-4 lg:-mt-4'
            ]"
        >
            {{ label }}
        </div>

        <slot />
    </div>
</template>

<script setup>
import { TooltipProvider } from '@fabriq/components/ui/tooltip'
import { useSidebarStore } from '@fabriq/stores/sidebarStore'
const props = defineProps({
    label: {
        type: String,
        required: true,
    },
})

const sidebar = useSidebarStore()
</script>