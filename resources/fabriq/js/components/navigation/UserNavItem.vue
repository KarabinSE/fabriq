<template>
    <div class="flex gap-3 justify-between w-(--menu-item-width-expanded) overflow-hidden">
        <component
            :is="sidebar.expanded ? RouterLink : DropdownMenu"
            class="flex gap-3 flex-1 overflow-hidden cursor-pointer"
            :to="{ name: 'profile.settings' }"
            @click="sidebar.close()"
        >
            <component
                :is="sidebar.expanded ? 'div' : DropdownMenuTrigger"
                as-child
            >
                <UiAvatar :user class="size-(--menu-item-width-collapsed) rounded-md overflow-hidden" />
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
</template>

<script setup>
import { route } from '@/generated/helpers/route'
import axios from 'axios'
import Cookies from 'js-cookie'
import { computed } from 'vue'
import { useUserStore } from '@fabriq/stores'
import UiAvatar from '@fabriq/components/ui/UiAvatar.vue'
import { LogOutIcon, ExternalLinkIcon } from '@lucide/vue'
import { useSidebarStore } from '@fabriq/stores/sidebarStore'
import {
    DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuLabel, DropdownMenuSeparator, DropdownMenuTrigger,
} from '@fabriq/components/ui/dropdown-menu'
import { RouterLink } from 'vue-router'

const sidebar = useSidebarStore()
const userStore = useUserStore()

const props = defineProps({})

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