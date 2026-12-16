<template>
    <CollapsibleContent
        data-slot="collapsible-content"
        v-bind="props"
        class="data-[state=closed]:animate-collapsible-up data-[state=open]:animate-collapsible-down overflow-hidden text-sm ease-in-out duration-500 will-change-transform"
    >
        <div :class="cn('px-3 sm:px-4 py-3 sm:py-4', props.class)">
            <slot />
        </div>
    </CollapsibleContent>
</template>

<script setup>
import { cn } from '@fabriq/helpers/utils'
import { CollapsibleContent } from 'reka-ui'

const props = defineProps({
    forceMount: {
        type: Boolean,
        required: false,
    },
    asChild: {
        type: Boolean,
        required: false,
    },
    as: {
        type: [String, Object, Function],
        required: false,
    },
})
</script>
