<template>
    <div>
        <FModal
            v-model="tagsModalOpen"
            name="add-tags-modal"
            width="max-w-xl"
            :click-to-close="false"
            @before-open="fetchFileTags"
        >
            <template #title>
                Kategorisera filer
            </template>
            <FSelect
                v-model="selectedTags"
                mode="tags"
                label="Taggar"
                name="tags"
                object
                :create-option="tag => ({ name: tag.name, value: null, type: 'images'})"
                value-key="name"
                option-label="name"
                :options="fileTags"
            />
            <template #actions>
                <div class="flex justify-end mt-4 space-x-4">
                    <div class="flex space-x-4">
                        <button
                            class="px-8 py-2.5 leading-none fabriq-btn btn-link"
                            @click="tagsModalOpen = false"
                        >
                            Stäng
                        </button>
                        <FButton
                            :click="addTagsToFiles"
                            class="px-8 py-2.5 leading-none fabriq-btn btn-royal"
                        >
                            Spara
                        </FButton>
                    </div>
                </div>
            </template>
        </FModal>

        <FConfirm
            v-model="deleteModalOpen"
            confirm-text="Ja, radera filer"
            dismiss-text="Nej, avbryt"
            html-text="Vill du ta bort de markerade filerna?"
            @confirm="deleteCheckedFiles"
        />

        <UiSectionHeader class="mb-4">
            Filer
            <template #tools>
                <FUpload
                    v-if="uploadInit"
                    class="mr-10"
                    endpoint="/api/admin/uploads/files"
                    upload-name="file"
                    @upload-queue-complete="fetchFiles"
                >
                    <template #button>
                        <button
                            type="button"
                            class="fabriq-btn ml-10 -mr-5 btn-royal py-2.5 px-4 inline-flex items-center"
                        >
                            Ladda upp filer
                        </button>
                    </template>
                </FUpload>
            </template>
        </UiSectionHeader>
        <UiCard
            :padding="false"
            class="pb-6"
        >
            <template #header>
                <div class="flex flex-wrap items-baseline justify-between gap-3 px-4 @md:px-6">
                    <div class="shrink-0 h-12">
                        Uppladdade filer
                        <Transition name="fade">
                            <p v-if="hasCheckedRows" class="text-sm text-gray-600">
                                Markerade filer ({{ checkedRows.length }})
                            </p>
                        </Transition>
                    </div>
                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <button
                                type="button"
                                class="rounded p-1 text-gray-600 hover:bg-gray-100 focus:outline-none @lg/card:hidden"
                                aria-label="Fler åtgärder"
                            >
                                <SettingsIcon class="size-6" />
                            </button>
                        </DropdownMenuTrigger>

                        <DropdownMenuContent
                            align="end"
                            class="w-52"
                        >
                            <DropdownMenuItem
                                :disabled="!hasCheckedRows"
                                @select="downloadCheckedItems"
                            >
                                <ArrowDownToLineIcon class="size-5" /> Ladda ner
                            </DropdownMenuItem>

                            <DropdownMenuItem
                                :disabled="!hasCheckedRows"
                                @select="showTagsModal"
                            >
                                <TagIcon class="h-5 w-5" thin /> Lägg till kategori
                            </DropdownMenuItem>

                            <DropdownMenuItem
                                :disabled="!hasCheckedRows"
                                @select="showDeleteModal"
                            >
                                <TrashIcon class="size-5" /> Ta bort
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                    <div
                        class="hidden items-center space-x-6 text-sm transition duration-300 @lg/card:flex"
                        :class="hasCheckedRows ? 'text-gray-700' : 'text-gray-300'"
                    >
                        <FButton
                            :click="downloadCheckedItems"
                            :disabled="!hasCheckedRows"
                            class="focus:outline-none"
                            spinner-color="text-royal-500"
                        >
                            <ArrowDownToLineIcon class="size-5 mr-2" />
                            <span class="font-semibold">
                                Ladda ner
                            </span>
                        </FButton>
                        <FButton
                            class="focus:outline-none"
                            without-loader
                            :disabled="!hasCheckedRows"
                            spinner-color="text-royal-500"
                            :click="showTagsModal"
                        >
                            <TagIcon class="size-5 mr-2" />
                            <span class="font-semibold">
                                Lägg till kategori
                            </span>
                        </FButton>
                        <FConfirmDropdown
                            confirm-question="Vill du ta bort de markerade filerna?"
                            :disabled="!hasCheckedRows"
                            @confirmed="deleteCheckedFiles()"
                        >
                            <div class="flex items-center space-x-3 font-semibold">
                                <TrashIcon class="size-5 mr-2" />
                                Ta bort
                            </div>
                        </FConfirmDropdown>
                    </div>
                </div>
            </template>
            <div class="max-w-full overflow-auto">
                <FTable
                    :columns="columns"
                    :rows="files"
                    paginated
                    :pagination="pagination"
                    :options="{shadow: false, defaultSort: 'created_at', sortDescending: true, clickableRows: true, checkableRows: true}"
                    @row-clicked="openFileModal"
                    @check-row="handleRowChecked"
                    @change-page="setPage"
                    @sort="setSort"
                >
                    <template #search>
                        <div class="px-6 border-b border-gray-100">
                            <div class="flex items-center ">
                                <SearchIcon class="size-5 mr-0 text-gray-300" />
                                <FSearchInput
                                    v-model="queryParams['filter[search]']"
                                    placeholder="Sök…"
                                    class="flex-1 px-6 py-4 text-sm text-gray-600 appearance-none focus:outline-none"
                                    @perform-search="performSearch"
                                    @clear-search="resetSearch"
                                />
                            </div>
                        </div>
                    </template>
                    <template #default="{ row: item, prop }">
                        <span
                            v-if="prop == 'file'"
                            class="block"
                            @click="vfm.open('file-modal', {id: item.id})"
                        >
                            <UiImagePresenter
                                v-if="item.thumb_src"
                                :image="item"
                                thumbnail
                                class="border cursor-pointer min-w-16"
                            />
                            <div v-else>
                                <span class=" items-center justify-center h-8 px-1 font-semibold font-mono text-xs rounded-full min-w-8 bg-royal-500 text-gold-300 inline-flex">
                                    {{ item.extension }}
                                </span>
                            </div>
                        </span>
                        <span v-else-if="prop == 'created_at'">
                            {{ formatLocalTime(item.created_at) }}
                        </span>
                        <span v-else-if="prop == 'file_name'">
                            <div class="truncate text-ellipsis max-w-64">
                                {{ item.c_name }}
                            </div>
                        </span>
                        <span
                            v-else-if="prop == 'tags'"
                            class="flex space-x-2"
                        >
                            <UiBadge
                                v-for="(tag, index) in item.tags"
                                :key="index"
                            >{{ tag.name }}</UiBadge>
                        </span>
                        <span v-else-if="prop == 'size'">
                            {{ formatFileSize(item.size) }}
                        </span>
                        <span
                            v-else-if="prop == 'edit'"
                            class="inline-flex gap-2 *:duration-50"
                        >
                            <button
                                class="p-1 hover:bg-gray-100 rounded hover:text-gray-700"
                                @click.stop="openFileModal(item)"
                            >
                                <EditIcon class="size-5" />
                            </button>
                            <FConfirmDropdown
                                confirm-question="Vill du ta bort denna filen?"
                                class="p-1 hover:bg-gray-100 rounded"
                                @confirmed="deleteFile(item.id)"
                            >
                                <TrashIcon
                                    class="size-5 hover:text-red-500"
                                />
                            </FConfirmDropdown>
                        </span>
                    </template>
                </FTable>
            </div>
        </UiCard>
    </div>
</template>

<script>
import FButton from '@fabriq/components/forms/FButton.vue'
import FConfirmDropdown from '@fabriq/components/forms/FConfirmDropdown.vue'
import FModal from '@fabriq/components/forms/FModal.vue'
import FSearchInput from '@fabriq/components/forms/FSearchInput.vue'
import FSelect from '@fabriq/components/forms/FSelect.vue'
import FUpload from '@fabriq/components/forms/FUpload.vue'
import FTable from '@fabriq/components/table/FTable.vue'
import UiBadge from '@fabriq/components/ui/UiBadge.vue'
import UiCard from '@fabriq/components/ui/UiCard.vue'
import UiImagePresenter from '@fabriq/components/ui/UiImagePresenter.vue'
import UiSectionHeader from '@fabriq/components/ui/UiSectionHeader.vue'
import { DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger } from '@fabriq/components/ui/dropdown-menu'

import {
    SettingsIcon, ArrowDownToLineIcon, TagIcon, TrashIcon, EditIcon,
} from '@lucide/vue'


import { toast } from '@fabriq/components/toast/toast'
import Download from '@fabriq/models/Download.js'
import File from '@fabriq/models/File.js'
import Tag from '@fabriq/models/Tag.js'
import * as formatters from '@fabriq/utils/formatters'
import { useVfm } from 'vue-final-modal'
import { useEventBus } from '@fabriq/services/eventBus'
import { createModal } from '@fabriq/helpers/utils'
import FileModal from '@fabriq/files/FileModal.vue'
import FConfirm from '@fabriq/components/forms/FConfirm.vue'

export default {
    name: 'FilesIndex',
    components: {
        FButton,
        FConfirmDropdown,
        FModal,
        FSearchInput,
        FSelect,
        FUpload,
        FTable,
        UiBadge,
        UiCard,
        UiImagePresenter,
        UiSectionHeader,
        DropdownMenu,
        DropdownMenuContent,
        DropdownMenuItem,
        DropdownMenuTrigger,
        SettingsIcon,
        ArrowDownToLineIcon,
        TagIcon,
        TrashIcon,
        EditIcon,
        FConfirm,
    },

    beforeRouteLeave (from, to) {
        this.eventBus.off('file-updated', this.fetchFiles)
        this.uploadInit = false
    },

    setup() {
        const vfm = useVfm()
        const eventBus = useEventBus()

        return {
            vfm,
            eventBus,
        }
    },

    data () {
        return {
            files: [],
            search: '',
            uploadInit: true,
            tagsModalOpen: false,
            deleteModalOpen: false,
            suppressToast: false,
            columns: [
                {
                    key: 'file',
                    title: '',
                    thClasses: 'w-5',
                    tdClasses: 'w-5',
                },
                {
                    key: 'file_name',
                    title: 'Namn',
                    tdClasses: 'text-gray-600 font-medium w-24',
                    sortable: true,
                },
                {
                    key: 'created_at',
                    title: 'Uppladdad',
                    sortable: true,
                },
                {
                    key: 'tags',
                    title: 'Taggar',
                    sortable: true,
                },
                {
                    key: 'size',
                    title: 'Storlek',
                    sortable: true,
                },
                {
                    key: 'edit',
                    title: '',
                    tdClasses: 'text-right',
                    thClasses: 'text-right',
                },
            ],

            pagination: {},

            queryParams: {
                number: 15,
                page: 1,
                sort: '-created_at',
                include: 'tags',
                'filter[search]': '',
            },

            checkedRows: [],
            fileTags: [],
            selectedTags: [],
        }
    },

    computed: {
        hasCheckedRows () {
            return this.checkedRows.length > 0
        },

        nameTags () {
            return this.selectedTags.map(item => {
                return item.name
            })
        },
    },

    activated () {
        this.fetchFiles()
        this.uploadInit = true
        this.eventBus.on('file-updated', this.fetchFiles)
    },

    methods: {
        ...formatters,
        resetSearch () {
            this.search = ''
            this.queryParams['filter[search]'] = ''
            this.queryParams.page = 1
            this.fetchFiles()
        },

        async fetchFiles () {
            try {
                const payload = {
                    params: this.queryParams,
                }
                const { data, meta } = await File.index(payload)

                this.files = data
                this.pagination = meta
            } catch (error) {
                console.error(error)
            }
        },

        async deleteFile (id) {
            try {
                await File.destroy(id)

                if (!this.suppressToast) {
                    toast.success({
                        title: 'Filen har tagits bort',
                    })
                    this.fetchFiles()
                }
            } catch (error) {
                console.error(error)
            }
        },

        setSort (sort) {
            this.queryParams.sort = sort
            this.fetchFiles()
        },

        performSearch () {
            this.queryParams.page = 1
            this.fetchFiles()
        },

        setPage (pageNumber) {
            this.queryParams.page = pageNumber
            this.fetchFiles()
        },

        openFileModal (item) {
            const modal = createModal(FileModal, {
                item,
                onItemDeleted: () => {
                    this.fetchFiles
                    modal.close()
                },
            })
        },

        async fetchFileTags () {
            this.selectedTags = []

            try {
                const payload = {
                    params: {
                        'filter[type]': 'files',
                    },
                }
                const { data } = await Tag.index(payload)

                this.fileTags = data
            } catch (error) {
                console.error(error)
            }
        },

        handleRowChecked (rows) {
            this.checkedRows = rows
        },

        showTagsModal () {
            this.tagsModalOpen = true
        },

        showDeleteModal () {
            this.deleteModalOpen = true
        },

        async addTagsToFiles () {
            try {
                const payload = {
                    models: this.checkedRows,
                    tags: this.nameTags,
                    model_type: 'files',
                }

                await Tag.store(payload)
                toast.success({
                    title: 'Taggarna har lagts till!',
                })
                this.fetchFiles()
                this.tagsModalOpen = false
            } catch (error) {
                console.error(error)
            }
        },

        async downloadCheckedItems () {
            try {
                const payload = {
                    params: {
                        items: this.checkedRows,
                        type: 'files',
                    },
                }
                const { data, headers } = await Download.index(payload)

                Download.handleBlobDownload(data, headers)
            } catch (error) {
                console.error(error)
            }
        },

        async deleteCheckedFiles () {
            this.suppressToast = true
            const promises = []

            this.checkedRows.forEach(row => {
                promises.push({
                    deleteFunction: this.deleteFile,
                    id: row,
                })
            })
            await Promise.all(
                promises.map(async promise => {
                    await promise.deleteFunction(promise.id)
                }),
            )
            this.suppressToast = false
            this.eventBus.emit('clear-checked-rows')
            toast.success({
                title: 'Filerna har tagits bort',
            })
            this.fetchFiles()
        },
    },
}
</script>
