<template>
    <Tooltip>
        <TooltipTrigger>
            <component
                :is="as"
                class="flex justify-center items-center hover:bg-royal-50 p-1.5 rounded duration-100 aspect-square text-gray-500 hover:[&_svg]:stroke-[1.5] active:shadow-inner"
                type="button"
                v-bind="$attrs"
            >
                <slot />
            </component>
        </TooltipTrigger>

        <TooltipContent :side-offset="0">
            {{ tooltip }}
        </TooltipContent>
    </Tooltip>
</template>

<script setup>
import { Tooltip, TooltipContent, TooltipTrigger } from '@fabriq/components/ui/tooltip/index'

defineOptions({ inheritAttrs: false })
const props = defineProps({
    tooltip: {
        type: String,
        required: true,
    },
    as: {
        type: [Object, String],
        default: 'button',
    },
})

</script>