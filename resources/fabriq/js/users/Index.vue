<template>
    <div>
        <CreateModal
            name="createUserModal"
            @opened="$refs.nameInput.$refs.input.focus()"
            @closed="resetCreateModal"
            @validated="createUser"
        >
            <template #title>
                Lägg till användare
            </template>
            <div class="grid grid-cols-2 gap-6">
                <FInput
                    ref="nameInput"
                    v-model="newUser.name"
                    label="Namn"
                    rules="required"
                    validation-mode="passive"
                />
                <FInput
                    v-model="newUser.email"
                    label="E-post"
                    rules="required|email"
                />
                <FSwitch
                    v-model="newUser.admin"
                    column-layout
                >
                    Admin
                </FSwitch>
                <hr class="col-span-2">
                <div class="col-span-2 mb-4">
                    <FSwitch
                        v-model="newUser.sendActivation"
                        help-text="Ett e-postmeddelande skickas med instruktioner för att aktivera kontot."
                        column-layout
                    >
                        Skicka aktivering
                    </FSwitch>
                </div>
            </div>
        </CreateModal>

        <UiSectionHeader class="mb-4">
            Användare
            <template #tools>
                <button
                    type="button"
                    class="fabriq-btn btn-royal py-2.5 px-4 inline-flex items-center"
                    @click="vfm.open('createUserModal')"
                >
                    Lägg till användare
                </button>
            </template>
        </UiSectionHeader>


        <div class="flex items-center border-b border-gray-100">
            <SearchIcon class="size-6 text-gray-300" />
            <FSearchInput
                v-model="queryParams['filter[search]']"
                placeholder="Sök…"
                class="flex-1 px-6 py-4 text-sm text-gray-600 appearance-none focus:outline-none"
                @perform-search="fetchUsers"
                @clear-search="clearSearch"
            />
        </div>

        <UiCard :padding="false">
            <div class="max-w-full overflow-auto">
                <FTable
                    :columns="columns"
                    :options="{clickableRows: true, defaultSort: 'name', sortDescending: false, shadow: false, search: true}"
                    :pagination="pagination"
                    :rows="users"
                    :search-query="searchQuery"
                    paginated
                    @search="setSearch"
                    @change-page="setPage"
                    @row-clicked="editUser"
                    @sort="setSort"
                >
                    <template #default="{ row: item, prop }">
                        <span v-if="prop == 'updated_at'">{{ formatLocalTime(item.updated_at) }}</span>
                        <span
                            v-else-if="prop == 'roles'"
                            class="space-x-2"
                        >
                            <UiBadge
                                v-for="role in item.roles.data"
                                :key="item.id + role.id"
                                color="royal"
                            >{{ role.display_name }}</UiBadge>
                        </span>
                        <span
                            v-else-if="prop == 'email_verified_at'"
                            @click.stop
                        >
                            <div
                                v-if="item.email_verified_at"
                                class="flex justify-end"
                            >
                                <CircleCheckIcon
                                    class="w-5 text-green-500"
                                />
                            </div>
                            <div v-else>
                                <FButton
                                    v-if="!item.invitation || !item.invitation.data.is_valid"
                                    :click="() => sendActivation(item.id)"
                                    class="px-2 py-1 text-xs leading-none cursor-pointer link fabriq-button btn-royal whitespace-nowrap"
                                >Skicka aktivering</FButton>
                                <div v-else>
                                    <div
                                        class="flex items-center justify-end space-x-2"
                                    >

                                        <FButton
                                            size="xs"
                                            :click="() => sendActivation(item.id)"
                                            class="px-2 py-1 text-xs leading-none cursor-pointer link fabriq-button btn-royal whitespace-nowrap"
                                        >Skicka igen </FButton>
                                        <FButton
                                            :click="() => cancelActivation(item.id)"
                                            class="px-2 py-1 text-xs leading-none border border-red-500 cursor-pointer link fabriq-button btn-outline-red whitespace-nowrap"
                                            spinner-color="text-red-400"
                                        >Avbryt</FButton>
                                    </div>
                                    <div class="mt-1 text-xs text-neutral-500">Skickad {{ formatLocalTime(item.invitation.data.created_at) }}</div>
                                </div>
                            </div>
                        </span>
                        <span
                            v-else-if="prop == 'edit'"
                            class="flex items-start justify-end gap-1"
                        >
                            <TooltipProvider>
                                <BlockActionButton
                                    tooltip="Redigera"
                                    :as="RouterLink"
                                    :to="{name: 'users.edit', params: { id: item.id }}"
                                    class="flex items-center justify-end link"
                                >
                                    <EditIcon class="size-5" />
                                </BlockActionButton>

                                <BlockActionButton
                                    tooltip="Ta bort"
                                    :as="FConfirmDropdown"
                                    confirm-question="Vill du ta bort användaren?"
                                    @confirmed="deleteUser(item)"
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
import FSwitch from '@fabriq/components/forms/FSwitch.vue'
import CreateModal from '@fabriq/components/modals/CreateModal.vue'
import FTable from '@fabriq/components/table/FTable.vue'
import UiBadge from '@fabriq/components/ui/UiBadge.vue'
import UiCard from '@fabriq/components/ui/UiCard.vue'
import UiSectionHeader from '@fabriq/components/ui/UiSectionHeader.vue'

import User from '@fabriq/models/User.js'
import Invitation from '@fabriq/models/Invitation.js'
import { formatLocalTime } from '@fabriq/utils/formatters'
import { useVfm } from 'vue-final-modal'
import { toast } from '@fabriq/components/toast/toast'
import { onActivated, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { EditIcon } from '@lucide/vue'
import { TooltipProvider } from '@fabriq/components/ui/tooltip/index'
import BlockActionButton from '@fabriq/blocks/BlockActionButton.vue'
import TrashIcon from '@fabriq/icons/TrashIcon.vue'


const newUserObject = () => ({
    name: '',
    email: '',
    admin: false,
    sendActivation: true,
    role_list: [],
})
const vfm = useVfm()
const router = useRouter()

const users = ref([])
const pagination = ref({})

const searchQuery = ref('')
const queryParams = ref({
    number: 50,
    include: 'roles,invitation',
    sort: 'name',
    'filter[search]': '',
})

const newUser = ref(newUserObject())

const columns = ref([
    {
        title: 'Namn',
        key: 'name',
        sortable: true,
    },
    {
        title: 'E-post',
        key: 'email',
        sortable: true,
        tdClasses: 'font-medium',
    },
    {
        title: 'Roller',
        key: 'roles',
        sortable: false,
    },
    {
        title: 'Uppdaterad',
        key: 'updated_at',
        sortable: true,
    },
    {
        title: 'Aktiverad',
        key: 'email_verified_at',
        sortable: false,
        tdClasses: 'text-right',
        thClasses: 'text-right',
    },
    {
        title: '',
        key: 'edit',
        tdClasses: 'text-right',
    },
])

onActivated(() => {
    fetchUsers()
})

function clearSearch () {
    queryParams.value['filter[search]'] = ''
    queryParams.value.page = 1
    fetchUsers()
}

async function fetchUsers () {
    try {
        const payload = {
            params: queryParams.value,
        }
        const { data, meta } = await User.index(payload)

        users.value = data
        pagination.value = meta
    } catch (error) {
        console.error(error)
    }
}

async function deleteUser (user) {
    try {
        await User.destroy(user.id)
        toast.success({
            title: 'Användaren har raderats',
        })
        fetchUsers()
    } catch (error) {
        console.error(error)
    }
}

function setSort (sort) {
    queryParams.value.sort = sort
    fetchUsers()
}

function setPage (pageNumber) {
    queryParams.value.page = pageNumber
    fetchUsers()
}

function editUser (row) {
    router.push({
        name: 'users.edit',
        params: {
            id: row.id,
        },
    })
}

function setSearch (value) {
    searchQuery.value = value
}

async function sendActivation (id) {
    await Invitation.store(id)
    // await $store.dispatch('Invitation/store', { userId: id })
    toast.success({
        title: 'Aktivering skickad!',
    })
    fetchUsers()
}

async function cancelActivation (id) {
    try {
        await Invitation.destroy(id)
        fetchUsers()
        toast.success({
            title: 'Inbjudan har tagits bort',
        })
    } catch (error) {
        console.error(error)
    }
}

async function createUser () {
    try {
        const shouldSendActivation = newUser.value.sendActivation

        if(newUser.value.admin) {
            newUser.value.role_list.push('admin')
        }

        const { data } = await User.store(newUser)

        toast.success({
            title: 'Användaren har skapats!',
            buttonText: 'Gå till användaren',
            onClick: () => router.push({
                name: 'users.edit',
                params: {
                    id: data.id,
                },
            }),
        })
        vfm.close('createUserModal')

        if(shouldSendActivation) {
            await sendActivation(data.id)
        }

        resetCreateModal()
        fetchUsers()
    } catch (error) {
        console.error(error)
    }
}

function resetCreateModal () {
    setTimeout(() => {
        newUser.value = {
            ...newUserObject(),
        }
    }, 200)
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
