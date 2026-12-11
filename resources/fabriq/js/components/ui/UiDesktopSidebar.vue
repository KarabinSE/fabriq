<template>
    <!-- Static sidebar for desktop -->
    <div class="hidden lg:flex md:shrink-0">
        <div class="flex flex-col w-64">
            <!-- Sidebar component, swap this element with another sidebar if you like -->
            <div
                class="flex flex-col grow pt-5 pb-0 overflow-y-auto bg-white border-r border-gray-200"
            >
                <div class="flex items-center shrink-0 px-4">
                    <img
                        alt="Fabriq CMS Logotyp"
                        class="h-12 px-2"
                        src="@/../fabriq/images/fabriq-cms-logo.svg"
                    >
                </div>
                <div class="flex flex-col grow mt-5">
                    <!-- <pre>{{ isDev }}</pre> -->
                    <nav class="flex-1 px-2 space-y-1 bg-white">
                        <RouterLink
                            v-for="(item, index) in menuItems"
                            :key="`ds${index}`"
                            :to="{ name: item.route }"
                            class="sidebar-item"
                        >
                            <Component
                                :is="item.icon"
                                :thin="true"
                                class="w-6 h-6 mr-3 text-gray-800 group-hover:text-gray-500"
                            />
                            {{ item.title }}
                        </RouterLink>
                    </nav>
                    <div
                        v-if="isDev"
                        class="px-4 mb-4 text-sm"
                    >
                        <div v-if="devMode">
                            <FButton
                                class="w-full py-2 my-4 fabriq-btn btn-outline-red"
                                :click="bustCache"
                            >
                                💥  &nbsp; Nuke cache
                            </FButton>
                        </div>
                        <FSwitch v-model="devMode">
                            Dev mode?
                        </FSwitch>
                    </div>
                    <div class="flex items-center justify-between shrink-0 p-4 border-t border-gray-200 bg-gray-50">
                        <RouterLink
                            :to="{name: 'profile.settings'}"
                            class="flex"
                        >
                            <GearIcon
                                class="w-7"
                                thin
                            />
                        </RouterLink>
                        <div>
                            <LogoutForm />
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import FButton from '@fabriq/components/forms/FButton.vue'
import FSwitch from '@fabriq/components/forms/FSwitch.vue'

import LogoutForm from '@fabriq/components/LogoutForm.vue'
import { toast } from '@fabriq/components/toast/toast'
import Developer from '@fabriq/models/Developer.js'
import { useConfigStore, useUserStore, useMenuStore } from '@fabriq/stores'
import { computed } from 'vue'
import { RouterLink } from 'vue-router'

const configStore = useConfigStore()

const userStore = useUserStore()

const menuStore = useMenuStore()

const devMode = computed({
    get: () => configStore.devMode,
    set: (value) =>  configStore.setDevMode(value),
})

const isDev = computed(() => userStore.isDev)
const menuItems = computed(() => menuStore.fullMenuItems)
const user = computed(() => userStore.user)

const notifications = computed(() => userStore.notifications)

async function bustCache () {
    try {
        await Developer.bustCache()
        toast.success({
            title: 'Cache was nuked successfully! 😵',
        })
    } catch (error) {
        console.error(error)
    }
}
</script>
