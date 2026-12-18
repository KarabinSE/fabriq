<template>
    <div>
        <SortModal @updated="fetchContacts" />

        <UiSectionHeader class="mb-4">
            Kontakter
            <template #tools>
                <FButton
                    without-loader
                    :click="() => vfm.open('sort-contact-modal')"
                    spinner-color="text-royal-500"
                    class="px-6 py-2.5 leading-none text-sm fabriq-btn btn-outline-royal"
                >
                    Sortera kontakter
                </FButton>
                <button
                    type="button"
                    class="fabriq-btn ml-4  btn-royal py-2.5 px-4 inline-flex items-center"
                    @click="vfm.open('createContactModal')"
                >
                    Lägg till kontakt
                </button>
            </template>
        </UiSectionHeader>

        <CreateModal
            name="createContactModal"
            @validated="createContact"
            @closed="resetCreateModal"
            @opened="$refs.nameInput.$refs.input.focus()"
        >
            <template #title>
                Lägg till kontakt
            </template>
            <FInput
                ref="nameInput"
                v-model="creationObject.name"
                label="Namn"
                rules="required"
                class="mb-6"
                name="name"
            />
        </CreateModal>


        <div class="flex items-center border-b border-gray-100">
            <SearchIcon class="size-6 text-gray-300" />
            <FSearchInput
                v-model="queryParams['filter[search]']"
                placeholder="Sök…"
                class="flex-1 px-6 py-4 text-sm text-gray-600 appearance-none focus:outline-none"
                @perform-search="fetchContacts"
                @clear-search="clearSearch"
            />
        </div>

        <UiCard :padding="false">
            <div class="max-w-full overflow-auto">
                <FTable
                    :columns="columns"
                    :options="{clickableRows: true, defaultSort: 'sortindex', sortDescending: false, shadow: false, search: true}"
                    :pagination="pagination"
                    :rows="contacts"
                    :search-query="searchQuery"
                    paginated
                    @search="setSearch"
                    @change-page="setPage"
                    @row-clicked="editContact"
                    @sort="setSort"
                >
                    <template #default="{ row: item, prop }">
                        <RouterLink
                            v-if="prop == 'name'"
                            class="flex items-center "
                            :to="{name: 'contacts.edit', params: { id: item.id }}"
                        >
                            <CircleUserIcon
                                v-if="!item.content?.data?.image"
                                thin
                                class="items-center w-6 h-6 mr-4"
                            />
                            <div v-else>
                                <UiImagePresenter
                                    class="object-cover w-6 h-6 mr-4 rounded-full"
                                    :image="item.content.data.image"
                                />
                            <!-- {{ item.image }} -->
                            </div>
                            {{ item.name }}
                        </RouterLink>
                        <span
                            v-else-if="prop == 'tags'"
                            class="flex space-x-2"
                        >
                            <UiBadge
                                v-for="(tag, index) in item.tags"
                                :key="index"
                            >{{ tag.name }}</UiBadge>
                        </span>
                        <span v-else-if="prop == 'sortindex'">
                            <UiBadge>{{ item.sortindex }}</UiBadge>
                        </span>
                        <span
                            v-else-if="prop == 'published'"
                            class="flex justify-center"
                        >
                            <CircleCheckIcon
                                v-if="item.published"
                                class="w-5 text-green-500"
                            />
                            <XMarkIcon
                                v-else
                                class="w-3 text-red-400"
                            />
                        </span>

                        <span
                            v-else-if="prop == 'edit'"
                            class="flex items-start justify-end gap-1"
                        >
                            <TooltipProvider>
                                <BlockActionButton
                                    tooltip="Redigera"
                                    :as="RouterLink"
                                    :to="{name: 'contacts.edit', params: { id: item.id }}"
                                    class="flex items-center justify-end link"
                                >
                                    <EditIcon class="size-5" />
                                </BlockActionButton>

                                <BlockActionButton
                                    tooltip="Ta bort"
                                    :as="FConfirmDropdown"
                                    confirm-question="Vill du ta bort kontakten?"
                                    @confirmed="deleteContact(item)"
                                >
                                    <TrashIcon class="size-5 hover:text-red-500" />
                                </BlockActionButton>
                            </TooltipProvider>
                        </span>
                    </template>
                </FTable>
            </div>
        </UiCard>
    </div>
</template>

<script setup>
import FButton from '@fabriq/components/forms/FButton.vue'
import FConfirmDropdown from '@fabriq/components/forms/FConfirmDropdown.vue'
import FInput from '@fabriq/components/forms/FInput.vue'
import FSearchInput from '@fabriq/components/forms/FSearchInput.vue'
import CreateModal from '@fabriq/components/modals/CreateModal.vue'
import FTable from '@fabriq/components/table/FTable.vue'
import UiBadge from '@fabriq/components/ui/UiBadge.vue'
import UiCard from '@fabriq/components/ui/UiCard.vue'
import UiImagePresenter from '@fabriq/components/ui/UiImagePresenter.vue'
import UiSectionHeader from '@fabriq/components/ui/UiSectionHeader.vue'

import Contact from '@fabriq/models/Contact.js'
import SortModal from './SortModal.vue'
import { useVfm } from 'vue-final-modal'
import { toast } from '@fabriq/components/toast/toast.js'
import { TooltipProvider } from '@fabriq/components/ui/tooltip/index'
import { EditIcon, TrashIcon } from '@lucide/vue'
import BlockActionButton from '@fabriq/blocks/BlockActionButton.vue'
import { onActivated, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'

const defaultCreationObject =  () => ({
    name: '',
})

const vfm = useVfm()
const router = useRouter()

const contacts =ref([])
const pagination =ref({})

const searchQuery =ref('')
const creationObject =ref(defaultCreationObject())
const queryParams =ref({
    number: 50,
    sort: 'sortindex',
    'filter[search]': '',
    include: 'tags,content',
    append: 'image',
})

const columns =ref([
    {
        title: 'Namn',
        key: 'name',
        sortable: true,
        tdClasses: 'font-medium',
    },
    {
        title: 'E-post',
        key: 'email',
        sortable: true,
    },
    {
        title: 'Telefonnummer',
        key: 'phone',
        sortable: true,
    },
    {
        title: 'Sorteringsindex',
        key: 'sortindex',
        sortable: true,
    },
    {
        title: 'Visas',
        key: 'published',
        sortable: true,
    },
    {
        title: 'Taggar',
        key: 'tags',
        // thClasses: 'text-right'
    },
    {
        title: '',
        key: 'edit',
        tdClasses: 'text-right',
    },
])

onActivated(() => {
    fetchContacts()
})

function clearSearch () {
    queryParams.value['filter[search]'] = ''
    queryParams.value.page = 1
    fetchContacts()
}

async function fetchContacts () {
    try {
        const payload = {
            params: queryParams.value,
        }
        const { data, meta } = await Contact.index(payload)

        contacts.value = data
        pagination.value = meta
    } catch (error) {
        console.error(error)
    }
}

async function deleteContact (contact) {
    try {
        await Contact.destroy(contact.id)
        toast.success({
            title: 'Kontakten har raderats',
        })
        fetchContacts()
    } catch (error) {
        console.error(error)
    }
}

function setSort (sort) {
    queryParams.value.sort = sort
    fetchContacts()
}

function setPage (pageNumber) {
    queryParams.value.page = pageNumber
    fetchContacts()
}

function editContact (row) {
    router.push({
        name: 'contacts.edit',
        params: {
            id: row.id,
        },
    })
}

function setSearch (value) {
    searchQuery.value = value
}

function resetCreateModal () {
    setTimeout(() => {
        creationObject.value = defaultCreationObject()
    }, 200)
}

async function createContact () {
    try {
        const { data } = await Contact.store(creationObject)

        toast.success({
            title: 'Kontakten har skapats!',
            buttonText: 'Gå till kontakten',
            onClick: () => router.push({
                name: 'contacts.edit',
                params: {
                    id: data.id,
                },
            }),
        })
        vfm.close('createContactModal')
        resetCreateModal()
        fetchContacts()
    } catch (error) {
        console.error(error)
    }
}
</script>

<style>

input::-webkit-search-cancel-button {
    cursor: pointer;
    -webkit-appearance: none;
    height: 1.5rem;
    width: 1.5rem;
    background-repeat: no-repeat;
    background-image: url("data:image/svg+xml, %3Csvg aria-hidden='true' focusable='false' role='img' viewBox='0 0 384 512' xmlns='http://www.w3.org/2000/svg' %3E%3Cpath d='M347 411C341 418 331 418 325 411L192 279L59 411C53 418 43 418 37 411C30 405 30 395 37 389L169 256L37 123C30 117 30 107 37 101C43 94 53 94 59 101L192 233L325 101C331 94 341 94 347 101C354 107 354 117 347 123L215 256L347 389C354 395 354 405 347 411Z' fill='%239CA3AF' /%3E%3C/svg%3E");
}

</style>
