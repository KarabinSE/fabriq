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
        <UiCard
            :padding="false"
            class="pb-6 mb-4"
        >
            <template #header>
                <div class="px-6">
                    Smarta block
                </div>
            </template>
            <FTable
                :columns="columns"
                :options="{shadow: false, clickableRows: true}"
                :pagination="pagination"
                :rows="blocks"
                class="mb-8"
                paginated
                @row-clicked="handleRowClicked"
                @change-page="setPage"
                @sort="setSort"
            >
                <template #default="{ row: item, prop }">
                    <span v-if="prop == 'updated_at'">{{ formatLocalTime(item.updated_at) }}</span>
                    <span
                        v-else-if="prop == 'edit'"
                        class="flex items-start justify-end space-x-5"
                    >
                        <RouterLink
                            :to="{name: 'smartBlocks.edit', params: { id: item.id }}"
                            class="flex items-center justify-end link"
                        >
                            <PenToSquareIcon
                                thin
                                class="w-6 h-6 text-gray-800"
                            />
                        </RouterLink>
                        <FConfirmDropdown
                            confirm-question="Vill du ta bort blocket?"
                            @confirmed="deleteSmartBlock(item)"
                        >
                            <TrashIcon
                                class="w-6 h-6 text-gray-800 hover:text-red-500"
                                thin
                            />
                        </FConfirmDropdown>
                    </span>
                </template>
            </FTable>
        </UiCard>
    </div>
</template>

<script>
import FConfirmDropdown from '@fabriq/components/forms/FConfirmDropdown.vue'
import FInput from '@fabriq/components/forms/FInput.vue'
import CreateModal from '@fabriq/components/modals/CreateModal.vue'
import FTable from '@fabriq/components/table/FTable.vue'
import UiCard from '@fabriq/components/ui/UiCard.vue'
import UiSectionHeader from '@fabriq/components/ui/UiSectionHeader.vue'

import { toast } from '@fabriq/components/toast/toast'
import SmartBlock from '@fabriq/models/SmartBlock.js'
import * as formatters from '@fabriq/utils/formatters'
import { useVfm } from 'vue-final-modal'

function defaultCreationObject () {
    return {
        name: '',
    }
}

export default {
    components: { FConfirmDropdown, FInput, CreateModal, FTable, UiCard, UiSectionHeader },
    name: 'SmartBlocksIndex',

    setup() {
        const vfm = useVfm()

        return {
            vfm,
        }
    },

    data () {
        return {
            email: '',
            blocks: [],
            pagination: {},

            newSmartBlock: {
                name: '',
            },

            queryParams: {
                number: 50,
                page: 1,
            },

            columns: [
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
            ],
        }
    },

    activated () {
        this.fetchItems()
    },

    methods: {
        ...formatters,
        async fetchItems () {
            try {
                const payload = {
                    params: this.queryParams,
                }
                const { data, meta } = await SmartBlock.index(payload)

                this.blocks = data
                this.pagination = meta
            } catch (error) {
                console.error(error)
            }
        },

        setSort (sort) {
            this.queryParams.sort = sort
            this.fetchItems()
        },

        setPage (pageNumber) {
            this.queryParams.page = pageNumber
            this.fetchItems()
        },

        async deleteSmartBlock (block) {
            try {
                await SmartBlock.destroy(block.id)
                toast.success({
                    title: 'Det smarta blocket har tagits bort',
                })
                this.fetchItems()
            } catch (error) {
                console.error(error)
            }
        },

        async createSmartBlock () {
            try {
                const { data } = await SmartBlock.store(this.newSmartBlock)

                toast.success({
                    title: 'Det smarta blocket har skapats!',
                    buttonText: 'Gå till blocket',
                    onClick: () => this.$router.push({
                        name: 'smartBlocks.edit',
                        params: {
                            id: data.id,
                        },
                    }),
                })
                this.vfm.close('createSmartBlockModal')
                this.resetCreateModal()
                this.fetchItems()
            } catch (error) {
                if (error.response.status === 422) {
                    this.$refs.observer?.validate()
                }

                console.error(error)
            }
        },

        handleRowClicked (row) {
            this.$router.push({
                name: 'smartBlocks.edit',
                params: {
                    id: row.id,
                },
            })
        },

        resetCreateModal () {
            setTimeout(() => {
                this.newSmartBlock = {
                    ...defaultCreationObject(),
                }
            }, 200)
        },
    },
}
</script>
