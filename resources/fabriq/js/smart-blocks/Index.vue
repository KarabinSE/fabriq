<template>
    <div>
        <CreateModal
            name="createSmartBlockModal"
            @validated="createSmartBlock"
            @opened="$refs.nameInput.$refs.input.focus()"
        >
            <template #title>
                Lägg till smart block
            </template>
            <FInput
                ref="nameInput"
                v-model="newSmartBlock.name"
                label="Namn"
                rules="required"
                class="mb-6"
                name="name"
            />
        </CreateModal>

        <UiSectionHeader class="mb-4">
            Smarta block
            <template #tools>
                <button
                    type="button"
                    class="fabriq-btn btn-royal py-2.5 px-4 inline-flex items-center"
                    @click="vfm.open('createSmartBlockModal')"
                >
                    Lägg till smart block
                </button>
            </template>
        </UiSectionHeader>

        <UiCard :padding="false">
            <FTable
                :columns="columns"
                :options="{shadow: false, clickableRows: true}"
                :pagination="pagination"
                :rows="blocks"
                paginated
                @row-clicked="handleRowClicked"
                @change-page="setPage"
                @sort="setSort"
            >
                <template #default="{ row: item, prop }">
                    <span v-if="prop == 'updated_at'">{{ formatLocalTime(item.updated_at) }}</span>
                    <span
                        v-else-if="prop == 'edit'"
                        class="flex items-start justify-end gap-1"
                    >
                        <TooltipProvider>
                            <BlockActionButton
                                tooltip="Redigera"
                                :as="RouterLink"
                                :to="{name: 'smartBlocks.edit', params: { id: item.id }}"
                                class="flex items-center justify-end link"
                            >
                                <EditIcon class="size-5" />
                            </BlockActionButton>
                            <BlockActionButton
                                tooltip="Ta bort"
                                :as="FConfirmDropdown"
                                confirm-question="Vill du ta bort blocket?"
                                @confirmed="deleteSmartBlock(item)"
                            >
                                <TrashIcon class="size-5 hover:text-red-500" />
                            </BlockActionButton>
                        </TooltipProvider>
                    </span>
                </template>
            </FTable>
        </UiCard>
    </div>
</template>

<script setup>
import FConfirmDropdown from '@fabriq/components/forms/FConfirmDropdown.vue'
import FInput from '@fabriq/components/forms/FInput.vue'
import CreateModal from '@fabriq/components/modals/CreateModal.vue'
import FTable from '@fabriq/components/table/FTable.vue'
import UiCard from '@fabriq/components/ui/UiCard.vue'
import UiSectionHeader from '@fabriq/components/ui/UiSectionHeader.vue'

import { toast } from '@fabriq/components/toast/toast'
import SmartBlock from '@fabriq/models/SmartBlock.js'
import { formatLocalTime } from '@fabriq/utils/formatters'
import { useVfm } from 'vue-final-modal'
import { onActivated, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { TooltipProvider } from '@fabriq/components/ui/tooltip/index'
import { EditIcon } from '@lucide/vue'
import TrashIcon from '@fabriq/icons/TrashIcon.vue'
import BlockActionButton from '@fabriq/blocks/BlockActionButton.vue'

const defaultCreationObject = () => ({
    name: '',
})
const vfm = useVfm()
const router = useRouter()

const blocks = ref([])
const pagination = ref({})

const newSmartBlock = ref({
    name: '',
})

const queryParams = ref({
    number: 50,
    page: 1,
})

const columns = ref([
    {
        title: 'Namn',
        key: 'name',
        sortable: true,
    },
    {
        title: 'Uppdaterad',
        key: 'updated_at',
        sortable: true,
    },
    {
        title: '',
        key: 'edit',
        tdClasses: 'text-right',
    },
])

onActivated(() => {
    fetchItems()
})

async function fetchItems () {
    try {
        const payload = {
            params: queryParams.value,
        }
        const { data, meta } = await SmartBlock.index(payload)

        blocks.value = data
        pagination.value = meta
    } catch (error) {
        console.error(error)
    }
}

function setSort (sort) {
    queryParams.value.sort = sort
    fetchItems()
}

function setPage (pageNumber) {
    queryParams.value.page = pageNumber
    fetchItems()
}

async function deleteSmartBlock (block) {
    try {
        await SmartBlock.destroy(block.id)
        toast.success({
            title: 'Det smarta blocket har tagits bort',
        })
        fetchItems()
    } catch (error) {
        console.error(error)
    }
}

async function createSmartBlock () {
    try {
        const { data } = await SmartBlock.store(newSmartBlock)

        toast.success({
            title: 'Det smarta blocket har skapats!',
            buttonText: 'Gå till blocket',
            onClick: () => router.push({
                name: 'smartBlocks.edit',
                params: {
                    id: data.id,
                },
            }),
        })
        vfm.close('createSmartBlockModal')
        resetCreateModal()
        fetchItems()
    } catch (error) {
        // if (error.response.status === 422) {
        //     $refs.observer?.validate()
        // }

        console.error(error)
    }
}

function handleRowClicked (row) {
    router.push({
        name: 'smartBlocks.edit',
        params: {
            id: row.id,
        },
    })
}

function resetCreateModal () {
    setTimeout(() => {
        newSmartBlock.value = defaultCreationObject()
    }, 200)
}
</script>
