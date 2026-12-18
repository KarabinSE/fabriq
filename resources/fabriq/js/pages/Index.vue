<template>
    <div>
        <UiSectionHeader class="mb-4">
            Sidor
            <template #tools>
                <button
                    type="button"
                    class="fabriq-btn btn-royal py-2.5 px-4 inline-flex items-center"
                    @click="vfm.open('createPageModal')"
                >
                    Lägg till sida
                </button>
            </template>
        </UiSectionHeader>
        <CreateModal
            name="createPageModal"
            width="max-w-xl"
            @before-open="fetchTemplates"
            @closed="resetCreateModal"
            @validated="createPage"
            @opened="$refs.nameInput.$refs.input.focus()"
        >
            <template #title>
                Lägg till sida
            </template>
            <FInput
                ref="nameInput"
                v-model="newPage.name"
                label="Namn"
                rules="required"
                class="mb-6"
                name="name"
            />
            <FSelect
                v-model="newPage.template"
                name="template_id"
                :options="templates"
                placeholder="Vänligen välj"
                option-label="name"
                class="mb-6"
                rules="required"
                value-key="id"
                searchable
                label="Sidtyp"
                object
            />
        </CreateModal>

        <div
            v-if="pageTree.length === 0"
            class="flex items-center justify-center h-48 border-2 bg-white border-dashed rounded border-royal-200"
        >
            <div class="flex flex-col items-center">
                <div class="mb-4 text-xl font-light">
                    Inga sidor har lagts till ännu
                </div>
                <button
                    class="flex items-center text-sm link"
                    @click="vfm.open('createPageModal')"
                >
                    <PlusIcon class="size-5 mr-2" />Lägg till sida
                </button>
            </div>
        </div>

        <Draggable
            v-model="pageTree"
            tree-line
            trigger-class="drag-item"
            keep-placeholder
            @change="updateTree"
        >
            <template
                #default="{ node }"
            >
                <div class="flex items-center w-full justify-between  text-sm border border-gray-300 rounded group py-2 px-4 mb-2 bg-white">
                    <div class="flex items-center gap-2">
                        <GripVerticalIcon class="size-6 -my-5 text-gray-300 drag-item cursor-grab" />

                        <div
                            :class="node.published ? 'bg-green-400' : 'bg-gray-300'"
                            class="size-2 rounded-full mr-0.5"
                        />

                        <RouterLink :to="{ name: 'pages.edit', params: {id: node.id } }">
                            {{ node.name }}
                        </RouterLink>
                    </div>

                    <div class="flex items-center justify-end gap-1">
                        <UiBadge class="mr-8">
                            {{ node.template.name }}
                        </UiBadge>

                        <TooltipProvider>
                            <BlockActionButton
                                tooltip="Klona sida"
                                @click.stop="clonePage(item)"
                            >
                                <CopyPlusIcon class="size-5" />
                            </BlockActionButton>

                            <BlockActionButton
                                tooltip="Redigera sida"
                                :as="RouterLink"
                                :to="{ name: 'pages.edit', params: {id: node.id } }"
                            >
                                <EditIcon class="size-5" />
                            </BlockActionButton>

                            <BlockActionButton
                                :as="FConfirmDropdown"
                                tooltip="Ta bort"
                                confirm-question="Vill du ta bort denna sida?"
                                @confirmed="deletePage(node)"
                            >
                                <TrashIcon class="size-5 hover:text-red-500" />
                            </BlockActionButton>
                        </TooltipProvider>
                    </div>
                </div>
            </template>
        </Draggable>
    </div>
</template>

<script setup>
import FConfirmDropdown from '@fabriq/components/forms/FConfirmDropdown.vue'
import FInput from '@fabriq/components/forms/FInput.vue'
import FSelect from '@fabriq/components/forms/FSelect.vue'
import CreateModal from '@fabriq/components/modals/CreateModal.vue'
import UiBadge from '@fabriq/components/ui/UiBadge.vue'
import UiSectionHeader from '@fabriq/components/ui/UiSectionHeader.vue'

import { Draggable } from '@he-tree/vue'
import '@he-tree/vue/style/default.css'
import Page from '@fabriq/models/Page.js'
import PageTree from '@fabriq/models/PageTree.js'
import Template from '@fabriq/models/Template.js'
import { useVfm } from 'vue-final-modal'
import { toast } from '@fabriq/components/toast/toast'
import { GripVerticalIcon, CopyPlusIcon, EditIcon, TrashIcon } from '@lucide/vue'
import { TooltipProvider } from '@fabriq/components/ui/tooltip/index'
import BlockActionButton from '@fabriq/blocks/BlockActionButton.vue'
import { onActivated, ref } from 'vue'
import { RouterLink } from 'vue-router'

const defaultCreationObject =  () => ({
    name: '',
    template: null,
})

const vfm = useVfm()
const pageTree =  ref([])
const templates =  ref([])
const pageToClone =  ref({})
const newPage =  ref({
    name: '',
    template: null,
})


onActivated(() => {
    fetchPageTree()
})

async function fetchPageTree () {
    try {
        const { data } = await PageTree.index()

        pageTree.value = data
    } catch (error) {
        console.error(error)
    }
}

async function clonePage(page, parameters = {}) {
    await fetchPage(page.id)

    let localizedContent = {}

    Object.keys(pageToClone.value.localizedContent.data).forEach((item) => {
        localizedContent[item] = {
            ...pageToClone.value.localizedContent.data[item].content,
        }
    })
    const payload = {
        localizedContent: localizedContent,
    }

    await Page.clone(page.id, {
        ...payload,
        ...parameters,
    })
    toast.success({
        title: 'Sidan har klonats!',
    })
    fetchPageTree()
}

async function fetchPage (id) {
    const payload = {
        params: {
            include: 'localizedContent',
            locale: 'all',
            append: 'paths',
        },
    }

    try {
        const { data } = await Page.show(id, payload)

        pageToClone.value = data
    } catch (error) {
        console.error(error)
    }
}

async function deletePage (page) {
    if (page.children.length > 0) {
        toast.info({
            title: 'Kunde inte radera sidan',
            message: 'Sidan har sidor under sig, radera eller flytta dessa först',
        })

        return false
    }

    try {
        await Page.destroy(page.id)
        toast.success({
            title: 'Sidan har raderats ',
        })
        fetchPageTree()
    } catch (error) {
        console.error(error)
    }
}

async function fetchTemplates () {
    try {
        const payload = {
            params: {
                'filter[type]': 'page',
            },
        }
        const { data } = await Template.index(payload)

        templates.value = data
    } catch (error) {
        console.error(error)
    }
}

async function createPage () {
    try {
        if(newPage.value.template.locked) {
            await clonePage({
                id: newPage.value.template.source_model_id,
            }, {
                name: newPage.value.name,
            })
            vfm.close('createPageModal')
            resetCreateModal()

            return
        }

        newPage.value.template_id = newPage.value.template.id
        const { data } = await Page.store(newPage)

        toast.success({
            title: 'Sidan har skapats!',
            buttonText: 'Gå till sidan',
            onClick: () => $router.push({
                name: 'pages.edit',
                params: {
                    id: data.id,
                },
            }),
        })
        vfm.close('createPageModal')
        resetCreateModal()
        fetchPageTree()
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

    pageTree.value.forEach((item, index) => {
        item.sortindex = index * 10
        items.push(item)
        items = [...items, ...getSubItems(item)]
    })

    try {
        const payload = {
            tree: pageTree.value,
        }

        await PageTree.update(payload)
    } catch (error) {
        console.error(error)
    }
}

function resetCreateModal () {
    setTimeout(() => {
        newPage.value = defaultCreationObject()
    }, 200)
}
</script>

<style>
@reference 'tailwindcss';
.tree-hline {
    height: 1px;
    width: 10px;
}
.tree-vline {
    margin-top: -8px;
    width: 1px;
}

.drag-placeholder {
    height: 50px;
    @apply bg-gray-50 border-2 border-dotted border-gray-400 rounded-md;
}

.tree-node-inner {
    @apply mb-2;
}
</style>
