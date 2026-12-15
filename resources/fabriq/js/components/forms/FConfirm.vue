<template>
    <FModal
        :name
        @opened="focusDismiss"
    >
        <template #title="">
            {{ header }}
        </template>

        <template #default>
            <div class="w-screen max-w-sm overflow-visible">
                <div class="w-full">
                    <div
                        v-if="text"
                        class="py-8 text-sm font-semibold"
                        v-text="text"
                    />
                    <!-- eslint-disable vue/no-v-html -->
                    <div
                        v-if="htmlText"
                        v-html="htmlText"
                    />
                    <slot />
                </div>
            </div>
        </template>

        <template #actions="{ close }">
            <div class="rounded-b-lg">
                <div class>
                    <div class="flex justify-between">
                        <button
                            ref="dismissButton"
                            class="px-8 py-2.5 transition-all fabriq-btn btn-outline-royal"
                            @click="close"
                        >
                            {{ dismissText }}
                        </button>
                        <button
                            class="px-8 py-2.5 fabriq-btn btn-red"
                            @click="onConfirm"
                        >
                            {{ confirmText }}
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </FModal>
</template>

<script setup>
import FModal from '@fabriq/components/forms/FModal.vue'
import { useTemplateRef } from 'vue'

const props = defineProps({
    name: {
        type: String,
        required: false,
        default: () => {
            return Math.random().toString(20).substr(2, 6)
        },
    },
    header: {
        type: String,
        default: 'Bekräfta ditt val',
        required: false,
    },
    text: {
        type: String,
        default: null,
    },
    htmlText: {
        type: String,
        default: null,
    },
    dismissText: {
        type: String,
        default: 'Avbryt',
    },
    confirmText: {
        type: String,
        default: 'Bekräfta',
    },
    onConfirm: {
        type: Function,
        default: () => null,
    },
})

const dismissButtonRef = useTemplateRef('dismissButton')

function focusDismiss () {
    dismissButtonRef.value.focus()
}
</script>
