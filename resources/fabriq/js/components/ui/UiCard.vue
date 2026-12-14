<template>
    <div
        :class="cn(
            'mt-4 bg-white rounded card @container/card ring ring-gray-200',
            noShadow ? '' : 'shadow-lg shadow-gray-200'
        )"
    >
        <Accordion
            v-if="collapsible"
            v-model="accordionValue"
            type="single"
            collapsible
            :unmount-on-hide="!hasMounted"
        >
            <AccordionItem
                value="card"
                class="border-0"
            >
                <AccordionTrigger
                    v-if="hasHeaderSlot"
                    :class="cn(
                        'flex items-center leading-none transition-colors duration-500 border-b justify-between rounded-none py-0 text-base @xl:text-xl font-light text-gray-700 hover:no-underline w-full',
                        padding && 'px-4 md:px-6',
                        collapsedActive ? 'border-gray-200' : 'border-transparent',
                        cHeaderClasses,
                    )"
                    :disabled="!hasHeaderSlot"
                >
                    <span class="w-full min-w-0">
                        <slot name="header" />
                    </span>
                </AccordionTrigger>

                <AccordionContent
                    :class="cn(padding && 'p-6', 'duration-500')"
                >
                    <slot />
                </AccordionContent>
            </AccordionItem>
        </Accordion>

        <template v-else>
            <div
                v-if="hasHeaderSlot"
                :class="cn(
                    'flex items-center leading-none transition-colors duration-500 border-b justify-between',
                    padding && 'px-4 md:px-6',
                    cHeaderClasses,
                )"
            >
                <div class="text-xl font-light text-gray-700 w-full min-w-0">
                    <slot name="header" />
                </div>
            </div>
            <div :class="cn(padding && 'p-6')">
                <slot />
            </div>
        </template>
    </div>
</template>

<script setup>
import { Accordion, AccordionContent, AccordionItem, AccordionTrigger } from '@fabriq/components/ui/accordion'
import { useUiStore } from '@fabriq/stores'
import { useEventBus } from '@fabriq/services/eventBus'
import { cn } from '@fabriq/helpers/utils'
import {
    onMounted, onUnmounted, ref, useSlots, computed,
} from 'vue'


defineOptions({
    name: 'UiCard',
})
const props = defineProps({
    padding: {
        type: Boolean,
        default: true,
    },
    collapsible: {
        type: Boolean,
        default: false,
    },
    headerClasses: {
        type: [String, Array],
        default: null,
    },
    noShadow: {
        type: Boolean,
        default: false,
    },
    isChild: {
        type: Boolean,
        default: false,
    },
    group: {
        type: String,
        default: null,
    },
    syncGroups: {
        type: Boolean,
        default: false,
    },
    openByDefault: {
        type: Boolean,
        default: false,
    },
    identifier: {
        type: String,
        default: null,
    },
})

const emit = defineEmits(['before-open', 'before-close'])
const hasMounted = ref(false)

onMounted(() => {
    // lazy load the content, since FEditor content mounts after height is calculated
    setTimeout(() => {
        hasMounted.value = true
    }, 1)
})

const uiStore = useUiStore()
const eventBus = useEventBus()
const slots = useSlots()

const open = ref(false)
const accordionValue = computed({
    get: () => open.value ? 'card' : '',
    set: value => {
        if (props.identifier) {
            uiStore.toggleOpenCard(props.identifier)
        }


        (value ? openCollapsible : closeCollapsible)()
    },
})

const hasHeaderSlot = computed(() => !!slots.header)
const collapsedActive = computed(() => props.collapsible && open.value)
const cHeaderClasses = computed(() => props.headerClasses || 'py-3 md:py-4')

onUnmounted(() => {
    eventBus.off('open-all-cards', openCollapsible)
    eventBus.off('close-all-cards', closeCollapsible)
    eventBus.off('open-synced-groups', matchGroupAndOpen)
    eventBus.off('close-synced-groups', matchGroupAndClose)
})
onMounted(() => {
    if (!props.isChild) {
        eventBus.on('open-all-cards', openCollapsible)
        eventBus.on('close-all-cards', closeCollapsible)
    }

    if (props.syncGroups) {
        eventBus.on('open-synced-groups', matchGroupAndOpen)
        eventBus.on('close-synced-groups', matchGroupAndClose)
    }

    if (props.collapsible && props.openByDefault) {
        open.value = true
    }

    if (props.identifier && uiStore.openCards.includes(props.identifier)) {
        open.value = true
    }
})

function matchGroupAndOpen (parameters) {
    if (props.group === parameters) {
        openCollapsible(false)
    }
}

function matchGroupAndClose (parameters) {
    if (props.group === parameters) {
        closeCollapsible(false)
    }
}

function openCollapsible (shouldEmit = true) {
    emit('before-open')

    if (props.syncGroups && shouldEmit) {
        eventBus.emit('open-synced-groups', props.group)
    }

    open.value = true
}

function closeCollapsible (shouldEmit = true) {
    emit('before-close')

    if (props.syncGroups && shouldEmit) {
        eventBus.emit('close-synced-groups', props.group)
    }

    open.value = false
}

</script>
