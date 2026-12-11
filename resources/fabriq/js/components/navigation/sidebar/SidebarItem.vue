<template>
    <div
        data-slot="item"
        :class="[
            '**:text-gray-800',
        ]"
    >
        <Tooltip>
            <TooltipTrigger
                :as="!!href ? RouterLink : 'span'"
                :to="{ name: href }"
                data-slot="link"
                active-class="text-royal-700 bg-royal-50"
                :class="[
                    'flex items-center p-3 gap-3 lg:py-2.5 rounded-lg hover:bg-slate-100 duration-50! transition-colors text-sm font-normal w-full overflow-hidden whitespace-nowrap',
                ]"
            >
                <div
                    v-if="icon || $slots.icon"
                    class="flex justify-center items-center"
                >
                    <slot name="icon">
                        <Component
                            :is="icon"
                            class="h-5 aspect-square text-gray-800 group-hover:text-gray-500"
                        />
                    </slot>
                </div>
                <slot>{{ label }}</slot>
            </TooltipTrigger>
            <TooltipContent
                side="right"
                :side-offset="5"
            >
                <slot>{{ label }}</slot>
            </TooltipContent>
        </Tooltip>
    </div>
</template>

<script setup>
import { TooltipContent, TooltipTrigger, Tooltip } from '@fabriq/components/ui/tooltip'
import { useSidebarStore } from '@fabriq/stores/sidebarStore'
import { computed } from 'vue'
import { RouterLink } from 'vue-router'

const props = defineProps({
    href: {
        type: String,
        default: null,
    },
    icon: {
        type: null,
        default: null,
    },
    label: {
        type: String,
        default: null,
    },
})

const active =  computed(() => {
    if(!props.href) {
        return false
    }

    // const pathName = new URL(props.href).pathname
    // const routePathName = window.location.pathname

    // return routePathName.startsWith(pathName)
})

const sidebar = useSidebarStore()
</script>
