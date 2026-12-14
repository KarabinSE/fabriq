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

        <SidebarFooter class="overflow-hidden">
            <div class="flex gap-3 justify-between w-[calc(var(--menu-expanded)-var(--spacing)*6)]">
                <component
                    :is="sidebar.expanded ? RouterLink : DropdownMenu"
                    class="flex gap-3 flex-1 overflow-hidden"
                    :to="{ name: 'profile.settings' }"
                >
                    <component
                        :is="sidebar.expanded ? 'div' : DropdownMenuTrigger"
                        as-child
                    >
                        <UiAvatar :user />
                        <!-- <div
                            class="rounded-full bg-gold-400 text-royal-500 flex justify-center items-center font-semibold size-10 aspect-square"
                            :style="{
                                // '--avatar-color': `hsl(${user.name?.toLowerCase().split().reduce((a, c) => a + c.charCodeAt(0), 0) % 360}, 70%, 50%)`
                            }"
                        >
                            {{ user.name?.split(' ').map(w => w[0]).join('').toUpperCase() }}
                        </div> -->
                    </component>

                    <DropdownMenuContent
                        v-if="!sidebar.expanded"
                        align="end"
                        side="right"
                        :side-offset="15"
                        :align-offset="5"
                        class="min-w-52"
                    >
                        <DropdownMenuLabel class="flex flex-col min-w-0 truncate">
                            <span class="text-sm/tight text-royal-700 font-medium">{{ user.name }}</span>
                            <span class="text-xs/tight text-gray-500 font-normal">{{ user.email }}</span>
                        </DropdownMenuLabel>

                        <DropdownMenuSeparator />

                        <DropdownMenuItem
                            class="w-full flex justify-between font-normal text-gray-800"
                            :as="RouterLink"
                            :to="{ name: 'profile.settings' }"
                        >
                            Gå till profil
                            <ExternalLinkIcon />
                        </DropdownMenuItem>
                        <DropdownMenuItem
                            as="button"
                            aria-roledescription="logout"
                            class="w-full flex justify-between font-normal text-gray-800"
                            @click="logout"
                        >
                            Logga ut
                            <LogOutIcon />
                        </DropdownMenuItem>
                    </DropdownMenuContent>

                    <div class="flex-1 flex flex-col place-self-center whitespace-nowrap min-w-0 *:truncate">
                        <span class="block w-full text-sm/tight text-royal-700 font-medium">{{ user.name }}</span>
                        <span class="block w-full text-xs/tight text-gray-500 font-normal">{{ user.email }}</span>
                    </div>
                </component>

                <button
                    v-tooltip.right="{content: 'Logga ut', distance: 15}"
                    aria-roledescription="logout"
                    @click="logout"
                >
                    <LogOutIcon />
                </button>
            </div>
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
    SidebarCollection,
} from '@fabriq/components/navigation/sidebar'
import { navitems } from '@fabriq/components/navigation'
import { useSidebarStore } from '@fabriq/stores/sidebarStore'
import { SidebarIcon } from '@lucide/vue'
import { Tooltip, TooltipContent, TooltipTrigger } from '@fabriq/components/ui/tooltip'
import UiAvatar from '@fabriq/components/ui/UiAvatar.vue'
import { useUserStore } from '@fabriq/stores'
import { computed } from 'vue'
import { LogOutIcon } from '@lucide/vue'
import {
    DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuLabel, DropdownMenuSeparator, DropdownMenuTrigger,
} from '@fabriq/components/ui/dropdown-menu'
import { RouterLink } from 'vue-router'
import { ExternalLinkIcon } from '@lucide/vue'
import { route } from '@/generated/helpers/route'
import axios from 'axios'
import Cookies from 'js-cookie'

const sidebar = useSidebarStore()
const userStore = useUserStore()

const user = computed(() => userStore.user)

async function logout() {
    const payload = {
        headers: {
            'X-XSRF-TOKEN': Cookies.get('XSRF-TOKEN'),
        },
    }

    await axios.post(route('logout'), payload)
    window.location.reload()
}
</script>
