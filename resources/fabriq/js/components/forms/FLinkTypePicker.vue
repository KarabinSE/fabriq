<template>
    <div role="radiogroup" class="space-y-2">
        <div class="text-sm font-medium text-gray-700">
            {{ label }}
        </div>
        <div class="grid grid-cols-3 gap-4">
            <button
                v-for="option in options"
                :key="option.value"
                type="button"
                role="radio"
                :aria-checked="modelValue === option.value"
                :data-checked="modelValue === option.value || undefined"
                :disabled="disabled"
                class="group rounded-md ring focus:outline-none ring-gray-300 data-checked:ring-royal-500 border-b border-transparent data-checked:border-royal-500 p-3 data-checked:shadow transition duration-200 text-left disabled:cursor-not-allowed disabled:opacity-60"
                @click="$emit('update:modelValue', option.value)"
                @keydown.space.prevent="$emit('update:modelValue', option.value)"
                @keydown.enter.prevent="$emit('update:modelValue', option.value)"
            >
                <div class="flex gap-2 items-center font-medium">
                    <span class="p-1 size-4 border ring-gray-300 flex justify-center items-center rounded-full group-focus:outline-2 outline-offset-2 outline-gray-300!">
                        <span class="rounded-full size-full group-data-checked:bg-royal-500 aspect-square duration-200" />
                    </span>
                    {{ option.label }}
                </div>
                <div v-if="option.description" class="text-gray-500 text-sm mt-2">
                    {{ option.description }}
                </div>
            </button>
        </div>
    </div>
</template>

<script setup>
defineProps({
    modelValue: {
        type: String,
        required: true,
    },
    options: {
        type: Array,
        required: true,
    },
    label: {
        type: String,
        default: 'Länktyp',
    },
    disabled: {
        type: Boolean,
        default: false,
    },
})

defineEmits(['update:modelValue'])
</script>
