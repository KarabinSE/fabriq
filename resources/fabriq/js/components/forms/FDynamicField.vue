<template>
    <FInput
        v-if="field.type == 'text'"
        v-model="model"
        :label="field.name"
        :name="field.key"
        v-bind="$attrs"
    />

    <FInput
        v-else-if="field.type == 'textarea'"
        v-model="model"
        :label="field.name"
        :name="field.key"
        input-type="textarea"
        v-bind="$attrs"
    />

    <FEditor
        v-else-if="field.type == 'html'"
        v-model="model"
        :label="field.name"
        :name="field.key"
        v-bind="$attrs"
    />

    <FImageInput
        v-else-if="field.type == 'image'"
        v-model="model"
        :label="field.name"
        :group="field.options.group"
        :name="field.key"
        :field-key="field.key"
        :model-id
        v-bind="$attrs"
    />

    <FVideoInput
        v-else-if="field.type == 'video'"
        v-model="model"
        :label="field.name"
        :name="field.key"
        :group="field.options.group"
        :field-key="field.key"
        :model-id
        v-bind="$attrs"
    />

    <div
        v-else-if="field.type == 'button'"
    >
        <FLabel :name="field.key">
            Knapp
        </FLabel>
        <FButtonItem
            v-model="model"
            class="col-span-12 lg:col-span-8"
            v-bind="$attrs"
        />
    </div>

    <FSwitch
        v-else-if="field.type == 'switch'"
        v-model="model"
        column-layout
    >
        {{ field.name }}
    </FSwitch>
</template>

<script setup>
import FButtonItem from '@fabriq/components/forms/FButtonItem.vue'
import FEditor from '@fabriq/components/forms/FEditor.vue'
import FImageInput from '@fabriq/components/forms/FImageInput.vue'
import FInput from '@fabriq/components/forms/FInput.vue'
import FLabel from '@fabriq/components/forms/FLabel.vue'
import FSwitch from '@fabriq/components/forms/FSwitch.vue'
import FVideoInput from '@fabriq/components/forms/FVideoInput.vue'

defineOptions({
    name: 'FDynamicField',
    inheritAttrs: false,
})

const model = defineModel({
    type: undefined,
    required: true,
})

const props = defineProps({
    modelId: {
        type: Number,
        required: true,
    },
    field: {
        type: Object,
        required: true,
    },
})
</script>