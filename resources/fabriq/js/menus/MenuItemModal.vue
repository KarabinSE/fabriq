<template>
    <FModal
        v-model="show"
        name="menu-item-modal"
        width="max-w-2xl"
        :click-to-close="false"
        @before-open="initModal"
    >
        <template #title>
            <span
                class="text-gray-700"
                v-text="isCreating ? 'Skapa menypunkt' : 'Redigera menypunkt'"
            />
        </template>

        <template #actions="{ close }">
            <div class="flex justify-end space-x-4">
                <button
                    class="px-8 py-2.5 leading-none fabriq-btn btn-link"
                    @click="close"
                >
                    Stäng
                </button>
                <FButton
                    v-if="! isCreating"
                    :click="updateMenuItem"
                    class="px-8 py-2.5 leading-none fabriq-btn btn-royal"
                >
                    Spara
                </FButton>
                <FButton
                    v-else
                    :click="createMenuItem"
                    class="px-8 py-2.5 leading-none fabriq-btn btn-royal"
                >
                    Skapa menypunkt
                </FButton>
            </div>
        </template>

        <div class="relative py-2 duration-300">
            <!-- Menu item type -->
            <div class="flex flex-col gap-6">
                <FLinkTypePicker
                    v-model="mItem.type"
                    label="Länktyp"
                    :options="linkTypeOptions"
                    :columns="2"
                />

                <!-- Conditional inputs -->
                <div class="h-22">
                    <FSelect
                        v-if="mItem.type === 'internal'"
                        v-model="mItem.page_id"
                        value-key="id"
                        label="Länkas till sidan"
                        :options="pages"
                        option-label="name"
                        rules="required"
                        name="pageSelect"
                        @input="onPageChange"
                    >
                        <template #prefix="option">
                            <div
                                v-for="index in option.depth"
                                :key="index"
                            >
                                <div class="mr-3" />
                            </div>
                        </template>
                    </FSelect>

                    <FInput
                        v-if="mItem.type === 'external'"
                        v-model="content.external_url"
                        label="URL"
                        placeholder="https://exempel.se"
                        help-text="Ange en relativ URL för att länka till en sida på webbplatsen."
                        name="URL"
                        :rules="isCreating ? '' : 'required'"
                        type="url"
                        class="w-full"
                    />

                    <FFileInput
                        v-if="mItem.type === 'file'"
                        v-model="content.file"
                        label="Fil"
                        name="Fil"
                        rules="required"
                    />
                </div>

                <div class="rounded-md border border-gray-200 p-4">
                    <div class="flex items-start justify-between gap-6">
                        <div>
                            <div class="text-sm font-medium text-gray-700">
                                Menytitel
                            </div>
                            <p class="mt-1 text-sm text-gray-500">
                                {{ mItem.type === 'internal' ? 'Sidans översatta titel används automatiskt.' : 'Ange texten som ska visas i menyn.' }}
                            </p>
                        </div>
                        <FSwitch
                            v-if="mItem.type === 'internal'"
                            v-model="useCustomTitle"
                            name="custom-title"
                        >
                            Egen titel
                        </FSwitch>
                    </div>
                    <div
                        v-if="mItem.type === 'internal' && !useCustomTitle"
                        class="mt-4 rounded ring ring-gray-100 bg-gray-50 min-h-10 px-4 py-2.5 text-sm h-10 text-gray-600"
                    >
                        {{ placeholder || 'Välj en sida för att se dess titel.' }}
                    </div>
                    <div
                        v-else
                        class="mt-4"
                    >
                        <FInput
                            v-model="content.title"
                            :placeholder="placeholder"
                            :help-text="mItem.type === 'internal' ? 'Ange en egen titel för den här menypunkten.' : 'Texten visas i menyer.'"
                            name="title"
                            :rules="mItem.type === 'internal' || isCreating ? '' : 'required'"
                        />
                    </div>
                </div>

                <FEditor
                    :key="'html' + mItem.Id"
                    v-model="content.body"
                    label="Menytext"
                />

                <Transition name="menu-item-spinner">
                    <div
                        v-if="!ready"
                        key="spinner"
                        class="absolute z-10 inset-0 flex justify-center items-center bg-white"
                    >
                        <SpinIcon class="animate-spin size-10" />
                    </div>
                </Transition>
            </div>
        </div>
    </FModal>
</template>

<script setup>
import FButton from '@fabriq/components/forms/FButton.vue'
import FEditor from '@fabriq/components/forms/FEditor.vue'
import FFileInput from '@fabriq/components/forms/FFileInput.vue'
import FInput from '@fabriq/components/forms/FInput.vue'
import FModal from '@fabriq/components/forms/FModal.vue'
import FSelect from '@fabriq/components/forms/FSelect.vue'
import FSwitch from '@fabriq/components/forms/FSwitch.vue'

import { toast } from '@fabriq/components/toast/toast'
import MenuItem from '@fabriq/models/MenuItem.js'
import PageTree from '@fabriq/models/PageTree.js'
import FLinkTypePicker from '@fabriq/components/forms/FLinkTypePicker.vue'
import { ref, computed } from 'vue'
import { useVfm } from 'vue-final-modal'
import { useRoute } from 'vue-router'

const defaultCreationObject = () => ({
    id: 0,
    type: 'internal',
    content: {
        title: '',
    },
})

const vfm = useVfm()
const route = useRoute()

defineOptions({ name: 'MenuItemModal' })

const linkTypeOptions = [
    {
        label: 'Intern',
        value: 'internal',
        description: 'Välj en sida att länka till',
    },
    {
        label: 'Extern',
        value: 'external',
        description: 'Ange en relativ URL eller en extern webbadress',
    },
    {
        label: 'Fil',
        value: 'file',
        description: 'Välj en fil som besökare kan ladda ner',
    },
    {
        label: 'Rubrik',
        value: 'heading',
        description: 'Använd som överordnad menypunkt för att gruppera andra menypunkter.',
    },
]

const props = defineProps({
    item: {
        type: [null, Object],
        default: null,
    },
})
const emit = defineEmits(['updated'])

const show = ref(true)
const pages = ref([])
const content = ref({})

const ready = ref(false)
const placeholder = ref(null)
const useCustomTitle = ref(false)
const mItem = ref({
    id: 0,
    type: 'internal',
    content: {
        title: '',
    },
})

const isCreating = computed(() => !props.item)

async function initModal () {
    if (props.item) {
        mItem.value.id = props.item.id
        await Promise.all([
            fetchPages(),
            fetchMenuItem(),
        ])
    } else {
        fetchPages()
        content.value = {
            title: null,
            url: null,
            external_url: null,
            body: null,
        }
    }

    ready.value = true
}

async function validate() {
    // TODO: Implement new validation in Vue 3
    return true
}

async function fetchPages () {
    try {
        const payload = {
            params: {
                // field: 'id,name',
                selectOptions: true,
            },
        }
        const { data } = await PageTree.index(payload)

        pages.value = data
    } catch (error) {
        console.error(error)
    }
}

async function createMenuItem () {
    try {
        await validate()

        const payload = {
            item: mItem.value,
            has_custom_title: useCustomTitle.value,
            content: {
                ...content.value,
                title: content.value.title ?? placeholder.value,
            },
        }

        await MenuItem.store(route.params.id, payload)
        emit('updated')
        toast.success({
            title: 'Menypunkten har skapats!',
        })
        vfm.close('menu-item-modal')
        show.value = false
    } catch (error) {
        console.error(error)
    }
}

async function updateMenuItem () {
    try {
        await validate()
    } catch (error) {
        toast.warning({
            title: 'Kontrollera uppgifterna',
            message: 'Fyll i alla obligatoriska fält korrekt.',
        })

        return
    }

    try {
        const payload = {
            item: mItem.value,
            has_custom_title: useCustomTitle.value,
            content: {
                ...content.value,
                title: content.value.title ?? placeholder.value,
            },
        }

        await MenuItem.update(mItem.value.id, payload)
        emit('updated')
        toast.success({ title: 'Menypunkten har uppdaterats!' })
        vfm.close('menu-item-modal')
    } catch (error) {
        console.error(error)
    }
}

async function fetchMenuItem () {
    try {
        const payload = {
            params: {
                include: 'content',
            },
        }
        const { data } = await MenuItem.show(mItem.value.id, payload)

        mItem.value = data
        useCustomTitle.value = Boolean(data.has_custom_title)

        if(!Array.isArray(data.content.data)) {
            content.value = data.content.data
        }

        if (mItem.value.type === 'internal' && !useCustomTitle.value) {
            content.value.title = null
            placeholder.value = data.title
        } else if (!content.value.title) {
            placeholder.value = data.title || pages.value.find(page => page.id === mItem.value.page_id)?.name || ''
        }
    } catch (error) {
        console.error(error)
    }
}

function onPageChange(pageId) {
    const pageTitle = pages.value.find(page => page.id === pageId)?.page_title ?? ''

    placeholder.value = pageTitle
}
</script>

<style>
.menu-item-spinner-enter-active {
    transition: all 150ms ease;
}
.menu-item-spinner-leave-active {
    transition: all 150ms cubic-bezier(1, 0.5, 0.8, 1);
}
.menu-item-spinner-enter
/* .menu-item-spinner-leave-active below version 2.1.8 */ {
    opacity: 0;
}
.menu-item-spinner-leave-to
/* .menu-item-spinner-leave-active below version 2.1.8 */ {
    opacity: 0;
}
</style>
