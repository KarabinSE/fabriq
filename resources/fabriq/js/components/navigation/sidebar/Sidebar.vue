<template>
    <div
        :class="[
            'duration-500 overflow-hidden',
            'flex flex-col lg:shadow-light rounded-l-xl  text-primary-700',
            sidebar.expanded ? 'lg:rounded-l-none lg:rounded-r-xl' : ''
        ]"
    >
        <slot />
    </div>
</template>

<script setup>
import { useSidebarStore } from '@fabriq/stores/sidebarStore'

const sidebar = useSidebarStore()
</script>