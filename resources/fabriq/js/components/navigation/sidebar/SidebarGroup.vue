<template>
    <div class="relative ">
        <div
            :class="[
                'flex flex-col',
                sidebar.expanded ? '' : 'lg:hidden'
            ]"
        >
            <SidebarItem
                :icon
                :label
                @click="open = !open"
            >
                <slot />

                <Fa
                    :icon="['far', 'angle-down']"
                    :class="[
                        'duration-300 ease ml-auto ',
                        open ? 'rotate-0' : 'rotate-90'
                    ]"
                />
            </SidebarItem>

            <div
                v-auto-animate
                class="overflow-hidden w-full pl-5 px-2"
            >
                <div
                    v-if="open"
                    class="py-1 [&_[data-slot=item]]:border-l-2 [&_[data-slot=item]]:border-l-gray-100 [&_[data-slot=item]]:pl-2"
                >
                    <SidebarItem
                        v-for="item in items"
                        :key="`item-${item.id}`"
                        :href="item.href"
                        :label="item.label"
                    />
                </div>
            </div>
        </div>

        <DropdownMenu>
            <DropdownMenuTrigger
                :class="[
                    sidebar.expanded ? 'hidden' : 'hidden lg:block'
                ]"
                as-child
            >
                <SidebarItem
                    :icon
                    :label
                    @click="open = !open"
                >
                    <slot />
                </SidebarItem>
            </DropdownMenuTrigger>

            <DropdownMenuContent
                side="right"
                align="start"
                class="min-w-64"
                :side-offset="10"
                :collision-padding="10"
            >
                <div class="p-2 flex gap-2 items-center  font-semibold text-sm pr-12">
                    <Fa v-if="icon" :icon />
                    <slot />
                </div>

                <DropdownMenuSeparator />

                <div class="py-1">
                    <SidebarItem
                        v-for="item in items"
                        :key="`item-${item.id}`"
                        :href="item.href"
                    >
                        {{ item.label }}
                    </SidebarItem>
                </div>
                <DropdownMenuArrow class="fill-white drop-shadow-sm z-[500] -mr-3" />
            </DropdownMenuContent>
        </DropdownMenu>
    </div>
</template>

<script setup>
import { SidebarItem } from '@fabriq/components/navigation/sidebar'
import { DropdownMenu, DropdownMenuContent, DropdownMenuSeparator, DropdownMenuTrigger } from '@fabriq/components/ui/dropdown-menu'
import { useSidebarStore } from '@fabriq/stores/sidebarStore'
import { useStorage } from '@vueuse/core'
import { DropdownMenuArrow } from 'reka-ui'

const props = defineProps({
    label: {
        type: String,
        required: true,
    },
    icon: {
        type: Object,
        default: null,
    },
    items: {
        type: Array,
        default: () => [],
    },
})

const open = useStorage(props.label, false)
const sidebar = useSidebarStore()
</script>