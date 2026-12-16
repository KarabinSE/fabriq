<template>
    <div>
        <div class="flex items-center justify-between">
            <div class="flex items-center">
                <h3 class="text-xl font-light ">
                    {{ labels.title }}
                </h3>
            </div>

            <div
                v-show="children.length > 0"
                class="flex justify-end"
            >
                <button
                    :disabled="children.length >= max"
                    class="flex items-center text-sm link disabled:opacity-60"
                    @click="addChild"
                >
                    <PlusIcon
                        v-if="children.length < max"
                        class="size-5 mr-2 "
                    />
                    {{ children.length < max ? labels.add : labels.max }}
                </button>
            </div>
        </div>

        <Draggable
            v-model="children"
            handle=".handle"
            v-bind="{
                ...dragOptions,
                ...$attrs,
            }"
            :item-key="(item) => item.content.id"
            @start="drag = true"
            @end="drag = false"
        >
            <template #item="{element: child, index: childIndex}">
                <UiCard
                    is-child
                    collapsible
                    no-shadow
                    header-classes=" py-2 px-3!"
                >
                    <template #header>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center flex-1 space-x-5">
                                <GripVerticalIcon class="block size-5 text-gray-400 handle" />
                                <span class="inline-flex text-xs sm:text-sm font-medium text-gray-500">
                                    <slot
                                        name="title"
                                        :child="child"
                                    >
                                        {{ child.name ?? child.content.heading ?? child.content.header }}
                                    </slot>
                                </span>
                            </div>
                            <TooltipProvider
                                :delay-duration="500"
                            >
                                <div class="flex items-center gap-1">
                                    <BlockActionButton
                                        v-if="canClone"
                                        :disabled="children.length >= max"
                                        tooltip="Klona"
                                        @click.stop="cloneChild(child)"
                                    >
                                        <CopyPlusIcon class="size-4.5" />
                                    </BlockActionButton>

                                    <BlockActionButton
                                        v-if="canCopy"
                                        tooltip="Kopiera ID"
                                        @click.stop="copyChildId(child.id)"
                                    >
                                        <LinkInterlockedIcon class="size-5" />
                                    </BlockActionButton>

                                    <FButtonSwitch
                                        v-if="canHide"
                                        v-model="child.hidden"
                                    />

                                    <FConfirmDropdown
                                        confirm-question="Vill du ta bort servicen?"
                                        @confirmed="deleteChild(childIndex)"
                                    >
                                        <BlockActionButton tooltip="Radera">
                                            <TrashIcon class="size-4.5 duration-150 transition-colors hover:text-red-500" />
                                        </BlockActionButton>
                                    </FConfirmDropdown>
                                    <div class="w-px h-5 mx-2 bg-gray-300" />
                                </div>
                            </TooltipProvider>
                        </div>
                    </template>

                    <slot
                        :child="child"
                        :index="childIndex"
                    />
                </UiCard>
            </template>
        </Draggable>

        <UiDashedBox
            v-show="children?.length <= 0"
            size="min-h-24"
        >
            <template #header>
                <h4 class="mb-2 text-base font-light">
                    {{ labels.empty }}
                </h4>
            </template>
            <template #link>
                <div class="flex justify-center">
                    <button
                        class="flex items-center text-sm font-semibold focus:outline-none"
                        type="button"
                        @click="addChild"
                    >
                        <PlusIcon class="size-5 mr-2 " />{{ labels.add }}
                    </button>
                </div>
            </template>
        </UiDashedBox>
    </div>
</template>

<script setup>
import FButtonSwitch from '@fabriq/components/forms/FButtonSwitch.vue'
import FConfirmDropdown from '@fabriq/components/forms/FConfirmDropdown.vue'
import UiCard from '@fabriq/components/ui/UiCard.vue'
import UiDashedBox from '@fabriq/components/ui/UiDashedBox.vue'

import Draggable from 'vuedraggable'
import { useClipboard } from '@vueuse/core'
import { Block } from '@fabriq/models/Block'
import { toast } from '@fabriq/components/toast/toast'
import { TooltipProvider } from '@fabriq/components/ui/tooltip/index'
import { computed } from 'vue'
import {
    LinkInterlockedIcon, TrashIcon, CopyPlusIcon, GripVerticalIcon, PlusIcon,
} from '@lucide/vue'
import BlockActionButton from '@fabriq/blocks/BlockActionButton.vue'

defineOptions({ inheritAttrs: false })

const { copy } = useClipboard({
    legacy: true,
})

const props = defineProps({
    modelValue: {
        type: Array,
        default: () => [],
    },
    parent: {
        type: Object,
        default: () => ({}),
    },
    labels: {
        type: Object,
        default: () => ({
            title: 'Låda',
            add: 'Lägg till låda',
            empty: 'Ingen låda har lagts till ännu',
            max: 'Max antal uppnått',
        }),
    },
    canClone: {
        type: Boolean,
        default: true,
    },
    canCopy: {
        type: Boolean,
        default: true,
    },
    canHide: {
        type: Boolean,
        default: true,
    },
    max: {
        type: Number,
        default: Infinity,
    },
    itemContent: {
        type: Object,
        default: () => ({}),
    },
    dragOptions: {
        type: Object,
        default: () => ({
            animation: 200,
            group: 'description',
            disabled: false,
            ghostClass: 'ghost',
        }),
    },
})

const children = computed(() => props.parent.children)

function addChild () {
    const child = new Block({
        name: `${props.labels.title} ${((props.children?.length ?? 0) + 1)}`,
        content: props.itemContent,
    })

    props.parent.addChild(child)
}

function cloneChild(child) {
    props.parent.addChild(child.clone())
}

function deleteChild (index) {
    props.parent.removeChild(index)
}

async function copyChildId(id) {
    await copy('#' + id)

    toast.success({
        title: `${props.labels.title}-ID har kopierats`,
        message: 'Klistra in som en extern länk i fältet till kontrollen du önskar länka blocket till.',
    })
}
</script>