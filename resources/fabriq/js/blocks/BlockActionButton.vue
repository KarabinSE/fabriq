<template>
    <button
        class="flex justify-center items-center hover:bg-royal-50 p-1.5 rounded duration-100 aspect-square text-gray-500 hover:[&_svg]:stroke-[1.5] active:shadow-inner"
        type="button"
    >
        <Tooltip>
            <TooltipTrigger>
                <slot />
            </TooltipTrigger>
            <TooltipContent>
                {{ tooltip }}
            </TooltipContent>
        </Tooltip>
    </button>
</template>

<script setup>
import { Tooltip, TooltipContent, TooltipTrigger } from '@fabriq/components/ui/tooltip/index'

const props = defineProps({
    tooltip: {
        type: String,
        required: true,
    },
})

</script>