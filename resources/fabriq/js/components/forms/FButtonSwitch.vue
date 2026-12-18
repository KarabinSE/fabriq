<template>
    <BlockActionButton
        :tooltip
        @click.stop="hidden = !hidden"
    >
        <template #default>
            <slot v-if="hidden" name="off">
                <EyeOffIcon class="size-5.5" />
            </slot>

            <slot v-else name="on">
                <EyeIcon class="size-5.5" />
            </slot>
        </template>
    </BlockActionButton>
</template>

<script setup>
import BlockActionButton from '@fabriq/blocks/BlockActionButton.vue'
import { EyeOffIcon, EyeIcon } from '@lucide/vue'
import { computed } from 'vue'

const hidden = defineModel({
    type: Boolean,
    required: true,
})

hidden.value ??= false

const tooltip = computed(() => !!hidden.value ? 'Visa' : 'Dölj')
</script>
