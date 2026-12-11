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
            </div>
            <div
                :class="[
                    'duration-500 overflow-hidden w-10',
                    sidebar.expanded ? 'h-0' : 'h-0 lg:h-10'
                ]"
            >
                <button
                    class="size-full p-1"
                    type="button"
                    @click="sidebar.toggle"
                >
                    <SidebarIcon class="text-gray-800 size-5 mx-auto" />
                </button>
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
        <!-- <UserMenuItem /> -->
        </SidebarFooter>
    </Sidebar>
    <!-- <pre class="fixed inset-x-20 inset-y-0 z-100">{{ navitems }}</pre> -->
</template>

<script setup>
import Logo from '@fabriq/components/Logo.vue'
import {
    navitems,
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarHeader,
    SidebarItem,
    SidebarCollection,
} from '@fabriq/components/navigation/sidebar'
import { useConfigStore, useMenuStore } from '@fabriq/stores'
// import UserMenuItem from '@fabriq/components/navigation/UserMenuItem.vue'
import { useSidebarStore } from '@fabriq/stores/sidebarStore'
import { SidebarIcon } from '@lucide/vue'
import { computed } from 'vue'

const sidebar = useSidebarStore()
const config = useConfigStore()

const menu = useMenuStore()

// const navitems = computed(() => menu.menuItems)
</script>
