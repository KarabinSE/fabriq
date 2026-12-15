<template>
    <div class="overflow-x-auto md:overflow-x-visible">
        <div class="inline-block min-w-full">
            <div
                :class="{'shadow-md sm:rounded-lg': mergedOptions.shadow}"
                class="border-b border-gray-200 "
            >
                <slot name="search" />
                <table class="table min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th
                                v-if="mergedOptions.checkableRows"
                                class="w-12"
                            >
                                <!-- <input
                                    v-model="allRowsChecked"
                                    type="checkbox"
                                    class="size-5 mt-1 fabriq-checkbox form-checkbox focus:outline-none focus:ring-offset-3 focus:ring-1 focus:ring-royal-300"
                                    :indeterminate.prop="checkedRows.length > 0 && !allRowsChecked"
                                    @change="toggleAllRows"
                                > -->
                            </th>
                            <th
                                v-for="(column) in columns"
                                :key="column.key"
                                :class="[column.thClasses, {'cursor-pointer select-none': column.sortable, 'bg-gray-50': mergedOptions.shadow}, 'text-left px-4 py-3 text-sm font-medium text-gray-600 tracking-wide whitespace-nowrap']"
                                scope="col"
                                @click="thClicked(column)"
                            >
                                <span>{{ column.title }}</span>
                                <span
                                    v-if="column.sortable"
                                    class="inline-block ml-1 align-bottom"
                                >
                                    <span v-if="currentSortable.includes(column.key)">
                                        <ChevronUpIcon
                                            v-show="!descending"
                                            class="w-2 leading-none text-gray-400"
                                        />
                                        <ChevronDownIcon
                                            v-show="descending"
                                            class="w-2 text-gray-400"
                                        />
                                    </span>
                                    <span v-else>
                                        <ChevronSortIcon class="w-2" />
                                    </span>
                                </span>
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <tr
                            v-for="(row, index) in rows"
                            :key="index"
                            :class="{'cursor-pointer': mergedOptions.clickableRows}"
                            class="transition-colors duration-50 bg-white group hover:bg-gray-50"
                            @click="rowClicked(row)"
                        >
                            <td
                                v-if="mergedOptions.checkableRows"
                                class="w-8 px-4 text-center "
                            >
                                <input
                                    v-model="checkedRows"
                                    type="checkbox"
                                    class="size-5 fabriq-checkbox form-checkbox rounded-[4px] focus:outline-none focus:ring-offset-3 focus:ring-1 focus:ring-royal-300"
                                    :value="row[mergedOptions.rowKey]"
                                    @change="emit('check-row', checkedRows)"
                                    @click.stop
                                >
                            </td>
                            <td
                                v-for="prop in columns"
                                :key="prop.key"
                                :class="[prop.tdClasses, 'text-gray-500']"
                            >
                                <div class="px-4 py-3 text-sm whitespace-nowrap">
                                    <slot
                                        v-if="prop.dotNotated"
                                        :prop="prop.key"
                                        :row="row"
                                    >
                                        <!-- {{ row[prop.key] }} -->
                                        {{ prop.key.split('.').reduce((o,i)=>o[i], row) }}
                                    </slot>
                                    <slot
                                        v-else
                                        :prop="prop.key"
                                        :row="row"
                                    >
                                        {{ row[prop.key] }}
                                    </slot>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                    <tbody
                        v-if="rows.length === 0"
                        class="bg-white divide-y divide-gray-200"
                    >
                        <tr>
                            <td
                                class="py-4 text-sm font-semibold text-center text-gray-500"
                                colspan="100%"
                                v-text="mergedOptions.emptyText"
                            />
                        </tr>
                    </tbody>
                    <tfoot v-if="hasTableFooterSlot">
                        <tr class="bg-white">
                            <td
                                colspan="100%"
                                class="px-6 py-4 text-right whitespace-nowrap"
                            >
                                <slot name="footer" />
                            </td>
                        </tr>
                    </tfoot>
                </table>
                <FPaginator
                    v-if="paginated"
                    :pagination="pagination"
                    :position="options.paginationPosition"
                    @change-page="emitChangePage"
                />
            </div>
        </div>
    </div>
</template>

<script setup>
import FPaginator from '@fabriq/components/table/FPaginator.vue'
import { useEventBus } from '@fabriq/services/eventBus'
import {
    computed, onMounted, onUnmounted, reactive, ref, useSlots,
} from 'vue'

const eventBus = useEventBus()
const slots = useSlots()

const props = defineProps({
    columns: {
        type: Array,
        required: true,
    },
    rows: {
        type: Array,
        required: true,
    },
    options: {
        required: false,
        type: Object,
        default: () => ({}),
    },
    paginated: {
        type: Boolean,
        required: false,
        default: false,
    },
    pagination: {
        type: Object,
        required: false,
        default () {
            return {
                count: 0,
                current_page: 1,
                links: {},
                per_page: 0,
                total: 0,
                total_pages: 0,
            }
        },
    },
})

const emit = defineEmits([
    'change-page',
    'check-row',
    'check-row',
    'sort',
    'row-clicked',
    'check-row',
])

const defaultOptions = reactive({
    sortDescending: true,
    clickableRows: false,
    rowGroupHover: true,
    paginated: false,
    defaultSort: 'id',
    shadow: true,
    emptyText: 'Det finns ingen data att visa',
    checkableRows: false,
    rowKey: 'id',
    search: false,
    paginationPosition: 'right',
})

const currentSortable = ref('')
const currentDirection = ref('')
const currentSortClicks = ref(0)
const descending = ref(true)
const checkedRows = ref([])

const mergedOptions = computed(() => ({
    ...defaultOptions,
    ...props.options,
}))

const hasTableFooterSlot = computed(() => !!slots.footer)
const allRowsChecked = computed(() => {
    if (props.rows.length === 0) {
        return false
    }

    if (!mergedOptions.value.checkableRows) {
        return false
    }

    if (checkedRows.value.length === props.rows.length) {
        return true
    }

    return false
})


onMounted(() => {
    currentSortable.value = mergedOptions.value.defaultSort
    currentDirection.value = mergedOptions.value.sortDescending
    descending.value = mergedOptions.value.sortDescending
    eventBus.on('clear-checked-rows', clearCheckedRows)
})

onUnmounted(() => {
    eventBus.off('clear-checked-rows', clearCheckedRows)
})

function emitChangePage (pageNumber) {
    emit('change-page', pageNumber)
}

function toggleAllRows () {
    if (allRowsChecked.value) {
        clearCheckedRows()
    } else {
        checkedRows.value = [...props.rows].map(item => {
            return item.id
        })
        emit('check-row', checkedRows.value)
    }
}

function clearCheckedRows () {
    checkedRows.value = []
    emit('check-row', checkedRows.value)
}

function thClicked (column) {
    const sortKey = column.sortKey ?? column.key

    if (!column.sortable) {
        return
    }

    if (currentSortable.value === sortKey) {
        if (currentSortClicks.value >= 2) {
            currentSortable.value = ''
            currentSortClicks.value = 0
            emit('sort', '')

            return
        }

        currentSortClicks.value++
        descending.value = !descending.value
    } else {
        currentSortClicks.value = 1
    }

    currentSortable.value = sortKey
    const emitData = descending.value ? '-' + sortKey : sortKey

    emit('sort', emitData)
}

function rowClicked (row) {
    if (props.options.clickableRows) {
        emit('row-clicked', row)
    }
}

function checkRow (row) {
    emit('check-row', checkedRows.value)
}
</script>
