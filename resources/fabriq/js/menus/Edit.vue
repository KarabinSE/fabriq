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
        <UiCard>
            <template #header>
                <div class="flex justify-between flex-1">
                    Menypunkter
                    <FButton
                        class="text-sm"
                        text-button
                        without-loader
                        @click="showMenuItemModal(null)"
                    >
                        <PlusIcon class="w-4 h-4 mr-1" />Lägg till menypunkt
                    </FButton>
                </div>
            </template>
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
                    v-model="tree"
                    tree-line
                    class="menu-tree"
                    trigger-class="drag-item"
                >
                    <template
                        #default="{ node: item }"
                    >
                        <div
                            v-show="! deleteQueue.includes(item.id)"
                            class="flex items-center h-14 p-2 border border-gray-300 rounded group"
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

                            <div class="flex space-x-3">
                                <div
                                    v-if="item.type !== 'internal'"
                                >
                                    <UiBadge>
                                        <template v-if="item.type === 'external'">
                                            <ExternalLinkIcon class="size-3 mr-1" />
                                            Extern länk
                                        </template>
                                        <template v-if="item.type === 'file'">
                                            <FileIcon class="size-3 mr-1" />
                                            Fil
                                        </template>
                                    </UiBadge>
                                </div>

                                <button
                                    class="flex text-sm focus:outline-none text-gray-500 hover:text-gray-800 duration-100"
                                    @click="showMenuItemModal(item)"
                                >
                                    <PenToSquareIcon
                                        class="size-5"
                                    />
                                </button>
                                <div class="pr-2">
                                    <FConfirmDropdown
                                        confirm-question="Vill du ta bort menypunkten?"
                                        class="text-gray-500 hover:text-gray-800 duration-100"
                                        @confirmed="deleteConfirmed(item.id)"
                                    >
                                        <TrashIcon
                                            class="size-5"
                                        />
                                    </FConfirmDropdown>
                                </div>
                            </div>
                        </div>
                    </template>
                </Draggable>
            </div>
        </UiCard>
    </div>
</template>

<script>
import FButton from '@fabriq/components/forms/FButton.vue'
import FConfirmDropdown from '@fabriq/components/forms/FConfirmDropdown.vue'
import FTab from '@fabriq/components/forms/tabs/FTab.vue'
import FTabs from '@fabriq/components/forms/tabs/FTabs.vue'
import UiBadge from '@fabriq/components/ui/UiBadge.vue'
import UiCard from '@fabriq/components/ui/UiCard.vue'
import UiSectionHeader from '@fabriq/components/ui/UiSectionHeader.vue'

import { Draggable } from '@he-tree/vue'
import '@he-tree/vue/style/default.css'
import FileIcon from '@fabriq/icons/FileIcon.vue'
import MenuItemModal from '@fabriq/menus/MenuItemModal.vue'
import Menu from '@fabriq/models/Menu.js'
import MenuItem from '@fabriq/models/MenuItem.js'
import { useConfigStore } from '@fabriq/stores'
import { useVfm } from 'vue-final-modal'
import { toast } from '@fabriq/components/toast/toast'
import { createModal } from '@fabriq/helpers/utils'

export default {
    name: 'MenusEdit',
    components: {
        Draggable,
        FButton,
        FConfirmDropdown,
        FTab,
        FTabs,
        UiBadge,
        UiCard,
        UiSectionHeader,
    },

    beforeRouteLeave (from, to, next) {
        this.vfm.close('menu-item-modal')

        return
    },

    setup () {
        const configStore = useConfigStore()
        const vfm = useVfm()

        return {
            configStore,
            vfm,
        }
    },

    data () {
        return {
            menu: {},

            id: 0,
            tree: [],
            show: false,
            activeItem: {},

            deleteQueue: [],
            confirm_id: 0,
        }
    },

    computed: {
        locales () {
            return this.configStore.supportedLocales
        },
    },

    activated () {
        this.id = this.$route.params.id
        this.fetchMenu()
        this.fetchTree()
    },

    methods: {
        setLanguage (locale) {
            this.configStore.setActiveLocale(locale)
            this.fetchTree()
        },

        async fetchTree () {
            try {
                const { data } = await Menu.showTree(this.id)

                this.tree = data
            } catch (error) {
                console.error(error)
            }
        },

        async fetchMenu () {
            try {
                const payload = {
                    include: 'menuItems',
                }
                const { data } = await Menu.show(this.id, payload)

                this.menu = data
            } catch (error) {
                console.error(error)
            }
        },

        getSubItems (item, items = []) {
            if (item.children) {
                item.children.forEach((index_, index) => {
                    index_.parent_id = item.id
                    index_.sortindex = index * 10
                    items.push(index_)
                    this.getSubItems(index_, items)
                })
            }

            return items
        },

        async updateTree () {
            let items = []

            this.tree.forEach((item, index) => {
                item.sortindex = index * 10
                items.push(item)
                items = [...items, ...this.getSubItems(item)]
            })

            try {
                const payload = {
                    tree: this.tree,
                }

                await Menu.updateTree(this.id, payload)
                toast.success({
                    title: 'Menyn har uppdaterats!',
                })
                this.fetchTree()
            } catch (error) {
                console.error(error)
            }
        },

        async showMenuItemModal (item = null) {
            createModal(MenuItemModal, {
                item: item,
                onCreated: this.fetchTree,
                onUpdated: this.fetchTree,
            })

        },

        async deleteConfirmed (id) {
            try {
                await MenuItem.destroy(id)
                toast.success({
                    title: 'Menypunkten har raderats',
                })
                this.fetchTree()
            } catch (error) {
                console.error(error)
            }
        },
    },
}
</script>

<style>
@reference 'tailwindcss';
.menu-tree .drag-placeholder {
    height: 56px;
}
</style>
