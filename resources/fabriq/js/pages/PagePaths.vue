<template>
    <FInput
        v-for="(path, index) in paths"
        :key="index"
        v-model="paths[index]"
        :label="pathLabelMap[index]"
        class="w-full"
        v-bind="$attrs"
        read-only
    >
        <template #buttonSuffix>
            <FButton
                :click="() => copyPath(path)"
                without-loader
                class="px-3 rounded-l-none py-2.5 leading-none text-sm fabriq-btn btn-royal"
            >
                <PasteIcon class="h-4" />
            </FButton>
        </template>
    </FInput>
</template>

<script setup>
import FButton from '@fabriq/components/forms/FButton.vue'
import FInput from '@fabriq/components/forms/FInput.vue'

import { toast } from '@fabriq/components/toast/toast'
import Page from '@fabriq/models/Page.js'
import { useClipboard } from '@vueuse/core'
import { useEventBus } from '@fabriq/services/eventBus'
import { onMounted, onUnmounted, ref } from 'vue'
import { useRoute } from 'vue-router'

defineOptions({
    name: 'PagePaths',
    inheritAttrs: false,
})

const route = useRoute()
const eventBus = useEventBus()
const { copy } = useClipboard({
    legacy: true,
})

const paths = ref({})
const pathLabelMap = ref({
    absolute_path: 'Absolut sökväg',
    permalink: 'Permalänk',
})

async function fetchPaths () {
    const { data } = await Page.paths(route.params.id)

    paths.value = data
}

onUnmounted(() => {
    eventBus.off('page-updated', fetchPaths)
})
onMounted(() => {
    fetchPaths()
    eventBus.on('page-updated', fetchPaths)
})

async function copyPath (id) {
    try {
        toast.success({
            title: 'Länken har kopierats',
        })

        await copy(id)

    } catch (error) {
        console.error(error)
    }
}
</script>
