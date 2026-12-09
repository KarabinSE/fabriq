<template>
    <Transition
        name="preview-shell"
        :duration="{ enter: 600, leave: 500 }"
    >
        <div
            v-if="showModal"
            class="fixed inset-0 bg-gray-50 z-50 transition-colors duration-500 @container/preview overflow-y-auto"
        >
            <div class="flex flex-col size-full">
                <Transition
                    appear
                    name="slide-top"
                >
                    <div class="top-0 preview-panel-top min-h-20 bg-white shadow-md p-5 flex flex-col gap-5 @xl:flex-row justify-between">
                        <div class="flex items-center gap-2 min-w-0 h-10">
                            <div
                                :class="page.published ? 'bg-green-400' : 'bg-gray-300'"
                                class="size-2 aspect-square rounded-full transition-colors"
                            />
                            <h1 class="text-xl @xl:text-3xl whitespace-nowrap overflow-hidden text-ellipsis">
                                {{ page.name }}
                            </h1>
                        </div>

                        <div class="flex gap-4">
                            <button
                                spinner-color="text-royal-500"
                                class="flex-1 px-6 py-2.5 leading-none text-sm fabriq-btn btn-outline-royal"
                                @click="closePreview"
                            >
                                Stäng
                            </button>

                            <FButton
                                :click="updateContent"
                                class="flex-1 px-6 py-2.5 leading-none text-sm fabriq-btn btn-royal whitespace-nowrap"
                            >
                                <span v-text="saveButtonText" />
                            </FButton>
                        </div>
                    </div>
                </Transition>

                <div class="px-5 pt-12 flex-1 min-h-0">
                    <div class="size-full flex flex-col @4xl/preview:flex-row gap-x-2">
                        <Transition
                            appear
                            name="slide-left"
                        >
                            <div
                                class="preview-panel-left flex flex-col @4xl/preview:flex-1 @4xl/preview:min-w-sm"
                            >
                                <div class="overflow-y-auto flex-1 scrollbar-gutter-stable pr-2 pt-4">
                                    <BlockList
                                        :key="'preview-blocks-' + configStore.activeLocale"
                                        with-preview-block-locator
                                        class="-mt-4! pb-10"
                                    />
                                </div>
                            </div>
                        </Transition>

                        <Transition
                            appear
                            name="slide-right"
                        >
                            <div class="flex preview-panel-right relative @4xl/preview:min-w-sm">
                                <!-- resize handle -->
                                <div
                                    class="hidden @4xl/preview:flex items-center cursor-ew-resize pr-1.5 group"
                                    @mousedown="startResize"
                                >
                                    <div
                                        ref="resizeHandle"
                                        class="h-10 w-1.5 rounded-md bg-gray-200 group-hover:bg-gray-300 transition-colors"
                                    />
                                </div>

                                <div
                                    class=" flex flex-col pb-5 flex-1 h-dvh @4xl/preview:h-auto  pt-5 @4xl/preview:pt-0"
                                    :style="previewStyles"
                                >
                                    <div class="flex items-baseline justify-between mb-4">
                                        <h4 class="text-3xl font-light text-gray-700">
                                            Förhandsgranskning
                                        </h4>
                                    </div>

                                    <div
                                        class="rounded-lg border border-gray-300 shadow-xl flex-1 bg-white overflow-hidden"
                                    >
                                        <iframe
                                            ref="previewIframe"
                                            :src="previewUrl"
                                            class="size-full"
                                            title="Preview"
                                            @load="setPreviewIframe"
                                        />
                                    </div>
                                </div>
                            </div>
                        </Transition>
                    </div>
                </div>
            </div>
        </div>
    </Transition>
</template>

<script setup>
import { useConfigStore, usePageStore, usePreviewStore } from '@fabriq/stores'
import BlockList from '@fabriq/blocks/BlockList.vue'
import { useStorage } from '@vueuse/core'
import { useTemplateRef, computed, ref } from 'vue'

defineOptions({ name: 'PagePreview' })

const emit = defineEmits(['save'])

const pageStore = usePageStore()
const configStore = useConfigStore()
const previewStore = usePreviewStore()

const resizeStorage = useStorage('preview-resize-width', {
    width: 700,
})

const previewStyles = ref({
    width: resizeStorage.width + 'px',
})

const page = computed(() => pageStore.page)
const previewUrl = computed(() => previewStore.url)
const previewVisible = computed(() => previewStore.visible)
const showModal = computed(() => previewUrl.value && previewVisible.value)

const saveButtonText = computed(() => {
    if(!page.value.published && pageStore.wasInitiallyPublished) {
        return 'Spara & avpublicera'
    }

    if(page.value.published && !pageStore.wasInitiallyPublished) {
        return 'Spara & publicera'
    }

    return 'Spara'
})

async function updateContent() {
    emit('save')
}

const resizeHandle = useTemplateRef('resizeHandle')
const previewIframe = useTemplateRef('previewIframe')

function calcResize(event) {
    const mouseX = event.pageX

    const padding = 29 // gaps and padding etc. To align mouse with handle
    const newWidth = window.innerWidth - mouseX - padding

    // just use min-w on the elements to clamp it..
    previewStyles.value.width = `${newWidth}px`
    resizeStorage.value.width = newWidth
}

function startResize() {
    document.body.classList.add('cursor-ew-resize')
    document.body.classList.add('pointer-events-none')
    document.body.classList.add('select-none')
    resizeHandle.value.classList.add('bg-gray-400!')
    window.addEventListener('mousemove', calcResize)
    window.addEventListener('mouseup', stopResize)
}

function stopResize () {
    document.body.classList.remove('cursor-ew-resize')
    document.body.classList.remove('pointer-events-none')
    document.body.classList.remove('select-none')
    resizeHandle.value.classList.remove('bg-gray-400!')
    window.removeEventListener('mousemove', calcResize)
    window.removeEventListener('mouseup', stopResize)
}

function closePreview() {
    previewStore.hidePreview()
}

function setPreviewIframe() {
    previewStore.setIframe(previewIframe)
}

</script>

<style scoped>
.preview-shell-enter-active {
    transition: opacity 200ms ease;
}

.preview-shell-enter {
    opacity: 0;
}

.preview-shell-leave-active {
    transition: opacity 500ms ease;
}

.preview-shell-leave-to {
    opacity: 0;
}

.preview-shell-leave-active .preview-panel-top,
.preview-shell-leave-active .preview-panel-left,
.preview-shell-leave-active .preview-panel-right {
    opacity: 0;
    transition: opacity 300ms ease-out, transform 600ms ease-out;
}

.preview-shell-leave-active .preview-panel-top {
    transform: translateY(-100%);
}

.preview-shell-leave-active .preview-panel-left {
    transform: translateX(-5rem);
}

.preview-shell-leave-active .preview-panel-right {
    transform: translateX(5rem);
}

.slide-top-enter-active,
.slide-top-leave-active {
    transition: opacity 500ms ease, transform 500ms ease;
}
.slide-left-enter-active,
.slide-left-leave-active,
.slide-right-enter-active,
.slide-right-leave-active {
    transition: opacity 300ms ease, transform 300ms ease;
}

.slide-top-enter-active,
.slide-right-leave-active {
    transition-delay: 100ms;
}

.slide-right-enter-active,
.slide-top-leave-active,
.slide-left-enter-active,
.slide-left-leave-active {
    transition-delay: 200ms;
}

.slide-top-enter {
    opacity: 0;
    transform: translateY(-3rem);
}

.slide-top-leave-to {
    opacity: 1;
    transform: translateY(3rem);
}

.slide-left-enter {
    opacity: 0;
    transform: translateX(-3rem);
}

.slide-left-leave-to {
    opacity: 1;
    transform: translateX(3rem);
}

.slide-right-enter {
    opacity: 0;
    transform: translateX(3rem);
}

.slide-right-leave-to {
    opacity: 1;
    transform: translateX(-5rem);
}

@media (prefers-reduced-motion: reduce) {
    .preview-shell-enter-active,
    .preview-shell-leave-active,
    .slide-top-enter-active,
    .slide-top-leave-active,
    .slide-left-enter-active,
    .slide-left-leave-active,
    .slide-right-enter-active,
    .slide-right-leave-active {
        transition-duration: 0.01ms;
        transition-delay: 0ms;
    }
}
</style>
