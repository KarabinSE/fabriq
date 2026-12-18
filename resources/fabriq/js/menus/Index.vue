<template>
    <div>
        <UiSectionHeader class="mb-4">
            Menyer
        </UiSectionHeader>


        <ul v-auto-animate>
            <li
                v-if="menus.loading"
                class="px-6 py-8 text-center text-sm text-gray-500"
                aria-live="polite"
            >
                Hämtar menyer...
            </li>

            <li
                v-for="menu in menus"
                :key="menu.id"
                class="my-1 group"
            >
                <RouterLink
                    class="flex items-center w-full justify-between  text-sm border border-gray-300 rounded group py-2 px-4 mb-2 hover:bg-gray-50 h-12"
                    :to="{name: 'menus.edit', params: {id: menu.id }}"
                >
                    {{ menu.name }}
                    <span class="text-gray-400 transition-transform group-hover:translate-x-1 group-hover:text-royal-600" aria-hidden="true">→</span>
                </RouterLink>
            </li>
        </ul>
    </div>
</template>

<script setup>
import UiSectionHeader from '@fabriq/components/ui/UiSectionHeader.vue'

import Menu from '@fabriq/models/Menu.js'
import { onActivated, ref } from 'vue'

const menus = ref([])
const loading = ref(true)


onActivated(() => {
    fetchMenus()
})


async function fetchMenus () {
    loading.value = true

    try {
        const payload = {
            params: {
                number: 40,
                page: 1,
            },
        }
        const { data } = await Menu.index(payload)

        menus.value = data
    } catch (error) {
        console.error(error)
    } finally {
        loading.value = false
    }
}
</script>
