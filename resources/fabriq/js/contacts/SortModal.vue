<template>
    <FModal
        v-model="show"
        name="sort-contact-modal"
        width="max-w-lg"
        overflow="overflow-auto"
        :esc-to-close="false"
        @before-open="initModal"
    >
        <template #title>
            <div class="flex items-center justify-between flex-1">
                <div class="flex items-end space-x-4">
                    <span
                        class="text-xl text-gray-700"
                        v-text="'Sortera kontakter'"
                    />
                </div>
            </div>
        </template>

        <Draggable
            v-model="contacts"
            handle=".handle"
            item-key="id"
            v-bind="dragOptions"
            class="list-group border rounded-lg overflow-hidden border-gray-200 flex flex-col divide-y"
            @end="saveSortOrder"
        >
            <template #item="{ element: contact }">
                <li class="flex text-sm items-center gap-4 border-gray-200 px-3 py-4">
                    <GripVerticalIcon class="block h-5 text-gray-300 cursor-grab handle" />

                    {{ contact.name }}

                    <UiBadge class="ml-auto">
                        {{ contact.sortindex }}
                    </UiBadge>
                </li>
            </template>
        </Draggable>
    </FModal>
</template>

<script>
import FModal from '@fabriq/components/forms/FModal.vue'
import UiBadge from '@fabriq/components/ui/UiBadge.vue'

import { route } from '@/generated/helpers/route'
import { toast } from '@fabriq/components/toast/toast'
import Contact from '@fabriq/models/Contact'
import axios from 'axios'
import Draggable from 'vuedraggable'

export default {
    name: 'SortModal',

    components: { Draggable, FModal, UiBadge },

    props: {
        item: {
            type: Object,
            default: () => { },
        },
    },

    emits: ['updated'],

    data()  {
        return {
            show: false,
            contacts: [],
        }
    },

    computed: {
        dragOptions () {
            return {
                animation: 200,
                group: 'description',
                ghostClass: 'ghost',
            }
        },
    },

    methods: {
        async fetchContacts () {
            try {
                const payload = {
                    params: {
                        sort: 'sortindex',
                        number: 1500,
                    },
                }

                const { data, meta } = await Contact.index(payload)

                this.contacts = data
            } catch (error) {
                console.error(error)
            }
        },

        async saveSortOrder(stuff) {
            console.log(stuff, this.contacts)
            this.contacts.forEach((item, index) => {
                item.sortindex = (index + 1) * 10
            })

            try {
                await axios.post(route('contacts.sort'), {
                    contacts: this.contacts,
                })
                this.$emit('updated')
                toast.success({
                    title: 'Kontakterna har sorterats!',
                })
            } catch (error) {
                toast.error({
                    title: 'Kontakterna kunde inte sorteras',
                })
                console.error(error)
            }
        },

        async initModal (parameters) {
            try {
                const promises = [
                    this.fetchContacts(),
                ]

                await Promise.all(promises)
            } catch (error) {
                console.error(error)
            }
        },
    },
}
</script>
