<template>
    <UiImagePresenter
        thumbnail
        :image="imageObject"
    />
</template>

<script setup>
import UiImagePresenter from '@fabriq/components/ui/UiImagePresenter.vue'
import { computed } from 'vue'

const props = defineProps({
    user: {
        type: Object,
        required: true,
    },
})

const imageObject = computed(() => {
    return {
        thumb_src: src.value,
        alt_text: `Profilbild för ${props.user.name}`,
        mime_type: 'image/avif',
    }
})

const fallbackUrl = computed(() => {
    return encodeURIComponent(`https://eu.ui-avatars.com/api?name=${props.user.name}&format=svg&bold=true&background=e2d3bb&color=0b3b5b`)
})

const src = computed(() => {
    return props.user.image.data.src ?? `https://unavatar.io/${props.user.email}?fallback=${fallbackUrl.value}`
})
</script>
