<template>
    <div>
        <EventModal
            :event="activeEvent"
            :creating="creatingEvent"
            @updated="fetchEvents"
        />
        <UiSectionHeader class="mb-4">
            Kalender
            <template #tools>
                <button
                    class="block px-6 py-2.5 leading-none text-sm fabriq-btn btn-royal"
                    type="button"
                    @click="openCreateEventModal"
                >
                    Lägg till händelse
                </button>
            </template>
        </UiSectionHeader>
        <UiCard :padding="false">
            <div class="lg-cal">
                <!-- eslint-disable-next-line -->
                <VCalendar
                    class="max-w-full"
                    :masks="masks"
                    :attributes="events"
                    disable-page-swiped
                    is-expanded
                    @update:to-page="setCurrentMonthFilter"
                >
                    <template #header-left-button>
                        <ArrowRightLongIcon class="w-6 h-6 mx-5 text-gray-800 transform -rotate-180" />
                    </template>
                    <template #header-right-button>
                        <ArrowRightLongIcon class="w-6 h-6 mx-5 my-5 text-gray-800 transform rotate-0" />
                    </template>
                    <template #day-content="{ day, attributes }">
                        <div class="z-10 flex flex-col h-full overflow-hidden">
                            <span class="text-sm font-bold text-gray-400 day-label">{{ day.day }}</span>
                            <UiPopover
                                v-for="(attr, index) in attributes"
                                :key="day.id + index"
                                :distance="0"
                                class="w-full"
                                :class="attr.customData.class"
                                @apply-show="fetchEvent(attr.customData.data.id)"
                            >
                                <template #popper>
                                    <div class="text-gray-800 bg-white border border-gray-200 rounded-md shadow-lg w-96">
                                        <div class="">
                                            <div class="mb-4 border-b header">
                                                <div class="flex items-center justify-between px-6 py-5 font-bold">
                                                    <div class="pr-6">
                                                        {{ attr.customData.title }}
                                                    </div>
                                                    <div class="flex items-start space-x-4 text-gray-500">
                                                        <button
                                                            v-close-popper.all
                                                            class="focus:outline-none"
                                                            @click="editEvent(attr.customData.data)"
                                                        >
                                                            <PenToSquareIcon
                                                                thin
                                                                class="w-6 h-6"
                                                            />
                                                        </button>
                                                        <FConfirmDropdown
                                                            confirm-question="Vill du ta bort händelsen?"
                                                            @confirmed="deleteEvent(attr.customData.data.id)"
                                                        >
                                                            <TrashIcon
                                                                thin
                                                                class="w-6 h-6"
                                                            />
                                                        </FConfirmDropdown>
                                                    </div>
                                                </div>
                                            </div>
                                            <div
                                                v-if="Object.keys(eventData).length > 0"
                                                class="flex flex-col px-6 space-y-4 text-sm pb-7 body"
                                            >
                                                <p>
                                                    <span v-if="attr.customData.data.start != attr.customData.data.end">
                                                        {{ formatLocalTime(attr.customData.data.start, 'd MMMM yyyy') }} -
                                                        {{ formatLocalTime(attr.customData.data.end, 'd MMMM yyyy') }}
                                                    </span>
                                                    <span v-else>
                                                        {{ formatLocalTime(attr.customData.data.start, 'd MMMM yyyy') }}
                                                    </span>
                                                    <span v-if="attr.customData.data.start_time || attr.customData.data.end_time">{{ attr.customData.data.start_time }} - {{ attr.customData.data.end_time }}</span>
                                                </p>
                                                <p
                                                    v-if="eventData.content.data.location"
                                                    class="flex items-center"
                                                >
                                                    <LocationIcon class="inline-flex size-5 mr-1 text-gray-500" />
                                                    {{ eventData.content.data.location }}
                                                </p>
                                                <p
                                                    class="whitespace-pre-line"
                                                    v-text="eventData.content.data.description"
                                                />
                                            </div>
                                        </div>
                                    </div>
                                </template>
                                <div class="flex flex-wrap w-full p-2 space-x-2 text-xs leading-tight text-white transition-colors duration-150 border border-gray-200 rounded-md cursor-pointer bg-royal-500 hover:bg-royal-700">
                                    <div
                                        v-if="attr.customData.data.start_time "
                                        class="mr-2 time"
                                    >
                                        {{ attr.customData.data.start_time }}
                                    </div>
                                    <div class="flex-1 font-semibold">
                                        {{ attr.customData.title }}
                                    </div>
                                </div>
                            </UiPopover>
                        </div>
                    </template>
                </VCalendar>
            </div>
        </UiCard>
    </div>
</template>

<script>
import FConfirmDropdown from '@fabriq/components/forms/FConfirmDropdown.vue'
import UiCard from '@fabriq/components/ui/UiCard.vue'
import UiSectionHeader from '@fabriq/components/ui/UiSectionHeader.vue'

import EventModal from '@fabriq/calendar/EventModal.vue'
import Event from '@fabriq/models/Event.js'
import { endOfMonth, format, startOfMonth } from 'date-fns'
import { useConfigStore } from '@fabriq/stores'
import * as formatters from '@fabriq/utils/formatters'
import { useVfm } from 'vue-final-modal'
import { toast } from '@fabriq/components/toast/toast'

export default {
    name: 'CalendarIndex',
    components: { EventModal, FConfirmDropdown, UiCard, UiSectionHeader },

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
            calendarItems: [],
            pagination: {},

            show: {
                eventCreateModal: false,
            },

            queryParams: {
                number: 300,
                page: 1,
                'filter[dateRange]': '1999-02-24,2021-03-04',
                append: 'title',
            },

            masks: {
                weekdays: 'WWWW',
            },

            eventsData: [],
            localesWithErrors: [],
            eventData: {},

            activeEvent: {},

            creatingEvent: true,
        }
    },

    computed: {
        locales () {
            return this.configStore.supportedLocales
        },

        events () {
            // Attributes for todos
            return [

                ...this.eventsData.map(eventItem => ({
                    dates: {
                        start: formatLocalTime(eventItem.start),
                        end: formatLocalTime(eventItem.end),
                        // dailyInterval: eventItem.daily_interval ? eventItem.daily_interval : 1
                        // months: 2,
                        // ordinalWeekdays: { 2: 1 }
                        // months: [1, 2, 3, 4, 5, 6]
                        // monthlyInterval: [1, 2, 3, 4, 5, 6, 7, 8]
                    },
                    customData: {
                        title: eventItem.title,
                        data: eventItem,
                        class: '',
                    },
                })),
                // {
                //     customData: {
                //         title: 'TEST',
                //         data: {},
                //         class: ''
                //     },
                //     // dates: { ordinalWeekdays: { 1: 3 } }
                // }
            ]
        },

    },

    activated () {
        this.fetchEvents()
    },

    methods: {
        ...formatters,
        setCurrentMonthFilter (payload) {
            const start = startOfMonth(new Date(payload.year, payload.month - 1))
            const end = endOfMonth(new Date(payload.year, payload.month - 1))

            this.queryParams['filter[dateRange]'] = `${format(start, 'yyyy-MM-dd')},${format(end, 'yyyy-MM-dd')}`
            this.fetchEvents()
        },

        async fetchEvents () {
            try {
                const payload = {
                    params: this.queryParams,
                }
                const { data } = await Event.index(payload)

                this.eventsData = data
            } catch (error) {
                console.error(error)
            }
        },

        async fetchEvent (id) {
            try {
                const payload = {
                    params: {
                        include: 'content,localizedContent',
                    },
                }
                const { data } = await Event.show(id, payload)

                this.eventData = data
            } catch (error) {
                console.error(error)
            }
        },

        async deleteEvent (id) {
            try {
                await Event.destroy(id)
                this.fetchEvents()
                toast.success({
                    title: 'Händelsen har tagits bort',
                })
            } catch (error) {
                console.error(error)
            }
        },

        editEvent (event) {
            this.activeEvent = {
                ...this.eventData,
            }
            this.creatingEvent = false
            this.vfm.open('event-create-modal')
        },

        openCreateEventModal () {
            this.creatingEvent = true
            this.vfm.open('event-create-modal')
        },
    },
}
</script>

<style>
</style>
