<template>
    <Tooltip>
        <TooltipTrigger>
            <slot />
        </TooltipTrigger>
        <TooltipContent>
            {{ tooltip }}
        </TooltipContent>
    </Tooltip>
</template>

<script setup>
import { Tooltip, TooltipTrigger, TooltipContent } from '@fabriq/components/ui/tooltip/index'

const props = defineProps({
    tooltip: String,
})
</script>