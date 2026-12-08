<template>
    <div
        role="radiogroup"
        :aria-label="label"
        class="space-y-3"
    >
        <div class="text-sm font-semibold text-gray-800">
            {{ label }}
        </div>
        <div
            :style="{
                '--link-cols': columns
            }"
            class="grid grid-cols-1 sm:grid-cols-[repeat(var(--link-cols),minmax(0,1fr))] gap-3"
        >
            <button
                v-for="option in options"
                :key="option.value"
                type="button"
                role="radio"
                :aria-checked="model === option.value"
                :data-checked="model === option.value || undefined"
                :disabled="disabled"
                :class="[
                    'group relative min-h-24 rounded-xl ring focus:outline-none ring-gray-300 data-checked:ring-royal-500 border-b-2 border-transparent data-checked:border-royal-500 p-4 data-checked:shadow transition duration-200 text-left disabled:cursor-not-allowed disabled:opacity-60 data-checked:bg-royal-50/50'
                ]"
                @click="setValue(option)"
                @keydown.space.prevent="setValue(option)"
                @keydown.enter.prevent="setValue(option)"
            >
                <div class="flex items-center gap-3">
                    <span class="flex size-5 shrink-0 items-center justify-center rounded-full border border-gray-300 bg-white transition group-data-checked:border-royal-500 group-data-checked:ring-4 group-data-checked:ring-royal-100">
                        <span class="size-2 rounded-full bg-transparent transition group-data-checked:bg-royal-500" />
                    </span>
                    <span class="font-semibold text-gray-800">{{ option.label }}</span>
                </div>
                <div v-if="option.description" class="mt-2  text-sm leading-5 text-gray-500">
                    {{ option.description }}
                </div>
            </button>
        </div>
    </div>
</template>

<script setup>
defineProps({
    label: {
        type: String,
        default: 'Länktyp',
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    columns: {
        type: Number,
        default: 3,
    },
    options: {
        type: Array,
        default: () => [
            {
                label: 'Intern',
                value: 'internal',
                description: 'Välj en sida att länka till',
            },
            {
                label: 'Extern',
                value: 'external',
                description: 'Ange en relativ URL eller en extern webbadress',
            },
            {
                label: 'Fil',
                value: 'file',
                description: 'Välj en fil som besökare kan ladda ner',
            },
        ],
    },
})

const model = defineModel({
    type: String,
    required: true,
})

function setValue(option){
    model.value = option.value
}

</script>
