<template>
    <div>
        <div class=" flex flex-col gap-y-3">
            <div class="flex gap-5 justify-between">
                <FSelect
                    v-model="media.type"
                    label="Mediatyp"
                    class="flex-1"
                    :name="name"
                    :clearable="false"
                    :options="[
                        {
                            value: 'image',
                            label: 'Bild',
                        },
                        {
                            value: 'video',
                            label: 'Video',
                        }
                    ]"
                />
                <slot />
            </div>
            <FImageInput
                v-if="media.type === 'image'"
                v-model="media.image"
                name="firstMediaImage"
            />
            <FVideoInput
                v-if="media.type === 'video'"
                v-model="media.video"
                name="firstMediaVideo"
            />
        </div>
    </div>
</template>

<script setup>
import FImageInput from '@fabriq/components/forms/FImageInput.vue'
import FSelect from '@fabriq/components/forms/FSelect.vue'
import FVideoInput from '@fabriq/components/forms/FVideoInput.vue'

import { Media } from '@fabriq/models/Media'

defineOptions({
    name: 'FMediaInput',
})
const  props = defineProps({
    name: {
        type: String,
        required: true,
    },
})

const media = defineModel({
    type: Object,
})

media.value ??= new Media
</script>
