<template>
    <Sidebar
        :class="[
            'duration-500',
            'lg:w-(--nav-width)',
        ]"
    >
        <SidebarHeader>
            <div class="flex w-full justify-between gap-x-[10rem] gap-y-3">
                <RouterLink
                    to="home"
                    :class="[
                        'duration-500 shrink-0',
                        sidebar.expanded ? 'w-16' : 'w-16 lg:w-8 lg:mx-1',
                    ]"
                >
                    <Logo class="size-full" />
                </RouterLink>

                <Tooltip>
                    <TooltipTrigger>
                        <button
                            :class="[
                                'duration-500 overflow-hidden hidden lg:block w-10',
                                sidebar.expanded ? 'lg:size-10' : 'h-0 lg:size-10'
                            ]"
                            type="button"
                            @click="sidebar.toggle"
                        >
                            <SidebarIcon class="text-gray-800 size-5 mx-auto" />
                        </button>
                    </TooltipTrigger>
                    <TooltipContent
                        side="right"
                    >
                        Minimera meny
                    </TooltipContent>
                </Tooltip>
            </div>
            <div
                :class="[
                    'duration-500 overflow-hidden w-10 mx-auto',
                    sidebar.expanded ? 'h-0' : 'h-0 lg:h-10'
                ]"
            >
                <Tooltip>
                    <TooltipTrigger as-child>
                        <button
                            class="size-full p-1"
                            type="button"
                            @click="sidebar.toggle"
                        >
                            <SidebarIcon class="text-gray-800 size-5 mx-auto" />
                        </button>
                    </TooltipTrigger>
                    <TooltipContent
                        side="right"
                    >
                        Expandera meny
                    </TooltipContent>
                </Tooltip>
            </div>
        </SidebarHeader>

        <SidebarContent>
            <SidebarCollection
                v-for="collection in navitems"
                :key="`collection-${collection.id}`"
                :label="collection.label"
            >
                <template
                    v-for="group in collection.items"
                    :key="`group-${group.id}`"
                >
                    <SidebarGroup
                        v-if="group.items?.length"
                        :label="group.label"
                        :icon="group.icon"
                        :items="group.items"
                    >
                        {{ group.label }}
                    </SidebarGroup>

                    <SidebarItem
                        v-else
                        :key="`group-${group.id}`"
                        :href="group.href"
                        :icon="group.icon"
                        :label="group.label"
                    />
                </template>
            </SidebarCollection>
        </SidebarContent>

        <SidebarFooter>
            <SidebarItem
                class="-mb-2"
                as="button"
                :icon="LifeBuoyIcon"
                @click="() => createModal(SupportModal)"
            >
                Support
            </SidebarItem>

            <SidebarSeparator />

            <UserNavItem />
        </SidebarFooter>
    </Sidebar>
</template>

<script setup>
import Logo from '@fabriq/components/Logo.vue'
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarHeader,
    SidebarItem,
    SidebarSeparator,
    SidebarCollection,
} from '@fabriq/components/navigation/sidebar'
import { navitems } from '@fabriq/components/navigation'
import { useSidebarStore } from '@fabriq/stores/sidebarStore'
import { SidebarIcon } from '@lucide/vue'
import { Tooltip, TooltipContent, TooltipTrigger } from '@fabriq/components/ui/tooltip'
import { RouterLink } from 'vue-router'
import UserNavItem from '@fabriq/components/navigation/UserNavItem.vue'
import { LifeBuoyIcon } from '@lucide/vue'
import SupportModal from '@fabriq/components/modals/SupportModal.vue'
import { createModal } from '@fabriq/helpers/utils'

const sidebar = useSidebarStore()
</script>
