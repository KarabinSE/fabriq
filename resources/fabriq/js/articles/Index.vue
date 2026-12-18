<template>
    <div>
        <CreateModal
            :show="showCreate"
            focus-ref="nameInput"
            name="createArticleModal"
            @opened="$refs.nameInput.$refs.input.focus()"
            @validated="createArticle"
        >
            <template #title>
                Lägg till nyhet
            </template>
            <FInput
                ref="nameInput"
                v-model="newArticle.name"
                label="Namn"
                rules="required"
                class="mb-6"
                name="name"
            />
        </CreateModal>

        <UiSectionHeader class="mb-4 lookie">
            Nyheter
            <template #tools>
                <button
                    type="button"
                    class="fabriq-btn btn-royal py-2.5 px-4 inline-flex items-center"
                    @click="vfm.open('createArticleModal')"
                >
                    Lägg till nyhet
                </button>
            </template>
        </UiSectionHeader>

        <div class="flex items-center border-b border-gray-100">
            <SearchIcon class="size-6 text-gray-300" />
            <FSearchInput
                v-model="queryParams['filter[search]']"
                placeholder="Sök…"
                class="flex-1 px-6 py-4 text-sm text-gray-600 appearance-none focus:outline-none"
                @perform-search="fetchArticles"
                @clear-search="clearSearch"
            />
        </div>

        <UiCard :padding="false">
            <FTable
                :columns="columns"
                :pagination="pagination"
                :options="tableOptions"
                :rows="articles"
                class="mb-0"
                paginated
                @change-page="setPage"
                @row-clicked="handleRowClick"
                @sort="setSort"
            >
                <template #default="{ row: item, prop }">
                    <span v-if="prop == 'updated_at'">{{ formatLocalTime(item.updated_at) }}</span>
                    <span v-else-if="prop == 'publishes_at'">
                        <span v-if="item.is_published">
                            <UiBadge color="gold">{{ formatLocalTime(item.publishes_at) }}</UiBadge>
                            <div
                                v-if="item.has_unpublished_time"
                                class="mt-1 text-xs italic text-gray-400"
                            >Avpubliceras {{ formatLocalTime(item.unpublishes_at) }}</div>
                        </span>
                        <span v-else-if="! item.has_unpublished_time">
                            <UiBadge v-if="item.publishes_at">Publiceras {{ formatLocalTime(item.publishes_at) }}</UiBadge>
                            <span
                                v-else
                                class="text-xs italic text-gray-400"
                            >Inte publicerad</span>
                        </span>
                        <span
                            v-else
                            class="text-xs italic text-gray-400"
                        >Inte publicerad</span>
                    </span>
                    <span
                        v-else-if="prop == 'edit'"
                        class="flex items-start justify-end gap-1"
                    >
                        <TooltipProvider>
                            <BlockActionButton
                                :as="RouterLink"
                                tooltip="Redigera"
                                :to="{name: 'articles.edit', params: {id: item.id }}"
                                class="flex items-center justify-end link"
                            >
                                <EditIcon class="size-5" />
                            </BlockActionButton>

                            <BlockActionButton
                                :as="FConfirmDropdown"
                                tooltip="Ta bort"
                                confirm-question="Vill du ta bort denna sida?"
                                @confirmed="deleteArticle(item)"
                            >
                                <TrashIcon
                                    class="size-5 hover:text-red-500"
                                />
                            </BlockActionButton>
                        </TooltipProvider>
                    </span>
                    <!-- <span v-else-if="prop == 'delete'" /> -->
                </template>
            </FTable>
        </UiCard>
    </div>
</template>

<script setup>
import FConfirmDropdown from '@fabriq/components/forms/FConfirmDropdown.vue'
import FInput from '@fabriq/components/forms/FInput.vue'
import FSearchInput from '@fabriq/components/forms/FSearchInput.vue'
import CreateModal from '@fabriq/components/modals/CreateModal.vue'
import FTable from '@fabriq/components/table/FTable.vue'
import UiBadge from '@fabriq/components/ui/UiBadge.vue'
import UiCard from '@fabriq/components/ui/UiCard.vue'
import UiSectionHeader from '@fabriq/components/ui/UiSectionHeader.vue'

import { toast } from '@fabriq/components/toast/toast'
import Article from '@fabriq/models/Article.js'
import { formatLocalTime } from '@fabriq/utils/formatters'
import { useVfm } from 'vue-final-modal'
import { ref, onActivated } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { TooltipProvider } from '@fabriq/components/ui/tooltip/index'
import { EditIcon } from '@lucide/vue'
import BlockActionButton from '@fabriq/blocks/BlockActionButton.vue'
import { TrashIcon } from '@lucide/vue'

const defaultCreationObject =  () => ({
    name: '',
})

const vfm = useVfm()

const email = ref('')
const articles = ref([])
const pagination = ref({})

const queryParams = ref({
    number: 20,
    page: 1,
    sort: '-publishes_at',
    'filter[search]': '',
})

const showCreate = ref(false)
const newArticle = ref({
    name: '',
})

const tableOptions = ref({
    defaultSort: 'publishes_at',
    sortDescending: true,
    clickableRows: true,
    shadow: false,
})

const columns = ref([
    {
        sortable: true,
        title: 'Namn',
        key: 'name',
    },
    {
        title: 'Publiceringstid',
        key: 'publishes_at',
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
        thClasses: 'text-right',
    },
])

const router = useRouter()

onActivated(() => {
    fetchArticles()
})

async function fetchArticles () {
    try {
        const payload = {
            params: queryParams.value,
        }
        const { data, meta } = await Article.index(payload)

        articles.value = data
        pagination.value = meta
    } catch (error) {
        console.error(error)
    }
}

async function deleteArticle (article) {
    try {
        await Article.destroy(article.id)
        fetchArticles()
    } catch (error) {
        console.error(error)
    }
}

async function createArticle () {
    try {
        const { data } = await Article.store(newArticle.value)

        toast.success({
            title: 'Nyheten har skapats!',
            buttonText: 'Gå till nyheten',
            onClick: () => $router.push({
                name: 'articles.edit',
                params: {
                    id: data.id,
                },
            }),
        })
        vfm.close('createArticleModal')
        resetCreateModal()
        fetchArticles()
    } catch (error) {
        // if (error.response.status === 422) {
        //     $refs.observer?.validate()
        // }

        console.error(error)
    }
}

function setSort (sort) {
    queryParams.value.sort = sort
    fetchArticles()
}

function setPage (pageNumber) {
    queryParams.value.page = pageNumber
    fetchArticles()
}

function handleRowClick (item) {
    router.push({
        name: 'articles.edit',
        params: {
            id: item.id,
        },
    })
}

function clearSearch () {
    queryParams.value['filter[search]'] = ''
    queryParams.value.page = 1
    fetchArticles()
}

function resetCreateModal () {
    setTimeout(() => {
        newArticle.value = {
            ...defaultCreationObject(),
        }
    }, 200)
}
</script>
