<template>
    <div
        :class="[
            'duration-500 flex-1 relative',
            sidebar.expanded ? 'px-3' : 'px-3 lg:px-1',
        ]"
    >
        <div class="thinScrollbar absolute inset-0 overflow-y-auto">
            <div
                :class="[
                    'duration-500 p-1 flex flex-col gap-5',
                    sidebar.expanded ? 'py-5' : 'py-5 lg:py-2',
                ]"
            >
                <slot />
            </div>
        </div>
    </div>
</template>

<script setup>
import { useSidebarStore } from '@fabriq/stores/sidebarStore'

const sidebar = useSidebarStore()
</script>

<style scoped>
.thinScrollbar {
    scrollbar-width: thin;
}
</style>
