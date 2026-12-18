<template>
    <div>
        <UiSectionHeader>
            Redigera meny
            <template #subtitle>
                {{ menu.name }}
            </template>
            <template #tools>
                <div class="space-x-4 whitespace-nowrap">
                    <RouterLink
                        :to="{name: 'menus.index'}"
                        class="inline-flex px-6 py-2.5 my-0 leading-none fabriq-btn btn-link"
                    >
                        Avbryt
                    </RouterLink>
                    <FButton
                        :click="updateTree"
                        class="px-6 py-2.5 leading-none fabriq-btn btn-royal"
                    >
                        Spara
                    </FButton>
                </div>
            </template>
        </UiSectionHeader>
        <FTabs
            v-if="Object.keys(locales).length > 0"
            @change="setLanguage"
        >
            <FTab
                v-for="(locale, code) in locales"
                :key="code"
                :value-key="code"
                :title="locale.native"
                class="py-0!"
            />
        </FTabs>

        <div class="flex flex-1 pt-8 pb-4">
            <FButton
                class="text-sm"
                text-button
                without-loader
                @click="showMenuItemModal(null)"
            >
                <PlusIcon class="w-4 h-4 mr-1" />Lägg till menypunkt
            </FButton>
        </div>
        <div>
            <div
                v-if="tree.length === 0"
                class="flex items-center justify-center h-48 border-2 border-dashed rounded border-royal-200"
            >
                <div class="flex flex-col items-center">
                    <div class="mb-4 text-xl font-light">
                        Inga menypunkter har lagts till ännu
                    </div>
                    <button
                        class="flex items-center text-sm link"
                        @click="showMenuItemModal(null)"
                    >
                        <PlusIcon class="size-5 mr-2" />Lägg till menypunkt
                    </button>
                </div>
            </div>

            <Draggable
                v-else
                v-model="tree"
                tree-line
                class="menu-tree"
                trigger-class="drag-item"
            >
                <template #default="{ node: item }">
                    <div
                        v-show="! deleteQueue.includes(item.id)"
                        class="bg-white flex items-center h-14 p-2 border border-gray-300 rounded group"
                    >
                        <div class="h-full flex justify-center items-center px-2 -ml-2 drag-item cursor-grab">
                            <GripVerticalIcon class="size-4 text-gray-300" />
                        </div>

                        <!-- Content -->
                        <div
                            class="flex-1 text-gray-700 flex flex-col gap-1 cursor-pointer overflow-hidden pr-3"
                            @click="showMenuItemModal(item)"
                        >
                            <div class="text-sm/tight font-semibold truncate">
                                {{ item.title }}
                            </div>
                            <div class="text-xs/none pb-px text-gray-400/80 group-hover:text-gray-600 duration-100 truncate">
                                <span v-if="item.type === 'internal'">{{ item.page?.name }}</span>
                                <span v-if="item.type === 'external'">{{ item.path }}</span>
                                <span v-if="item.type === 'file'">{{ item.content?.data?.file?.file_name ?? 'Ej angivet' }}</span>
                            </div>
                        </div>

                        <div class="flex items-center gap-1">
                            <UiBadge
                                v-if="item.type !== 'internal'"
                                class="flex gap-2 h-max mr-3"
                            >
                                <template v-if="item.type === 'external'">
                                    <ExternalLinkIcon class="size-3 stroke-2" />
                                    Extern länk
                                </template>
                                <template v-if="item.type === 'file'">
                                    <FileIcon class="size-3 stroke-2" />
                                    Fil
                                </template>
                                <template v-if="item.type === 'heading'">
                                    <ALargeSmallIcon class="size-4 stroke-2" />
                                    Rubrik
                                </template>
                            </UiBadge>

                            <TooltipProvider>
                                <BlockActionButton
                                    tooltip="Redigera meny"
                                    class="flex text-sm focus:outline-none text-gray-500 hover:text-gray-800 duration-100"
                                    @click="showMenuItemModal(item)"
                                >
                                    <EditIcon class="size-5" />
                                </BlockActionButton>

                                <BlockActionButton
                                    tooltip="Ta bort"
                                    :as="FConfirmDropdown"
                                    confirm-question="Vill du ta bort menypunkten?"
                                    class="text-gray-500 hover:text-gray-800 duration-100"
                                    @confirmed="deleteConfirmed(item.id)"
                                >
                                    <TrashIcon class="size-5" />
                                </BlockActionButton>
                            </TooltipProvider>
                        </div>
                    </div>
                </template>
            </Draggable>
        </div>
    </div>
</template>

<script setup>
import FButton from '@fabriq/components/forms/FButton.vue'
import FConfirmDropdown from '@fabriq/components/forms/FConfirmDropdown.vue'
import FTab from '@fabriq/components/forms/tabs/FTab.vue'
import FTabs from '@fabriq/components/forms/tabs/FTabs.vue'
import UiBadge from '@fabriq/components/ui/UiBadge.vue'
import UiCard from '@fabriq/components/ui/UiCard.vue'
import UiSectionHeader from '@fabriq/components/ui/UiSectionHeader.vue'

import { Draggable } from '@he-tree/vue'
import '@he-tree/vue/style/default.css'
import MenuItemModal from '@fabriq/menus/MenuItemModal.vue'
import Menu from '@fabriq/models/Menu.js'
import MenuItem from '@fabriq/models/MenuItem.js'
import { useConfigStore } from '@fabriq/stores'
import { useVfm } from 'vue-final-modal'
import { toast } from '@fabriq/components/toast/toast'
import { createModal } from '@fabriq/helpers/utils'
import { onBeforeRouteLeave, useRoute } from 'vue-router'
import { computed, onActivated, ref } from 'vue'
import { TooltipProvider } from '@fabriq/components/ui/tooltip/index'
import BlockActionButton from '@fabriq/blocks/BlockActionButton.vue'
import {
    GripVerticalIcon, ExternalLinkIcon, EditIcon, TrashIcon, ALargeSmallIcon, FileIcon,
} from '@lucide/vue'

const configStore = useConfigStore()
const route = useRoute()
const vfm = useVfm()

onBeforeRouteLeave((from, to) => {
    vfm.close('menu-item-modal')
})

const menu = ref({})

const id = ref(0)
const tree = ref([])

const deleteQueue = ref([])

const locales = computed(() => configStore.supportedLocales)


onActivated(()  => {
    id.value = route.params.id
    fetchMenu()
    fetchTree()
})

function setLanguage (locale) {
    configStore.setActiveLocale(locale)
    fetchTree()
}

async function fetchTree () {
    try {
        const { data } = await Menu.showTree(route.params.id)

        tree.value = data
    } catch (error) {
        console.error(error)
    }
}

async function fetchMenu () {
    try {
        const payload = {
            include: 'menuItems',
        }
        const { data } = await Menu.show(route.params.id, payload)

        menu.value = data
    } catch (error) {
        console.error(error)
    }
}

function getSubItems (item, items = []) {
    if (item.children) {
        item.children.forEach((index_, index) => {
            index_.parent_id = item.id
            index_.sortindex = index * 10
            items.push(index_)
            getSubItems(index_, items)
        })
    }

    return items
}

async function updateTree () {
    let items = []

    tree.value.forEach((item, index) => {
        item.sortindex = index * 10
        items.push(item)
        items = [...items, ...getSubItems(item)]
    })

    try {
        const payload = {
            tree: tree.value,
        }

        await Menu.updateTree(route.params.id, payload)
        toast.success({
            title: 'Menyn har uppdaterats!',
        })
        fetchTree()
    } catch (error) {
        console.error(error)
    }
}

async function showMenuItemModal (item = null) {
    createModal(MenuItemModal, {
        item: item,
        onCreated: fetchTree,
        onUpdated: fetchTree,
    })

}

async function deleteConfirmed (id) {
    try {
        await MenuItem.destroy(id)
        toast.success({
            title: 'Menypunkten har raderats',
        })
        fetchTree()
    } catch (error) {
        console.error(error)
    }
}
</script>

<style>
@reference 'tailwindcss';
.menu-tree .drag-placeholder {
    height: 56px;
}
</style>
