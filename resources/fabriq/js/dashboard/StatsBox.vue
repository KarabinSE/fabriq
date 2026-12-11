<template>
    <UiStatsCard>
        <template #title>
            {{ title }}
        </template>
        <div class="text-4xl font-black text-center" />
        <template #value>
            {{ number }}
        </template>
    </UiStatsCard>
</template>

<script>
import UiStatsCard from '@fabriq/components/ui/UiStatsCard.vue'

export default {
    components: { UiStatsCard },
    name: 'StatsBox',
    props: {
        number: {
            type: [Number, String],
            default: 0,
        },

        delay: {
            type: Number,
            default: 1,
        },

        title: {
            type: String,
            default: '',
        },
    },
}
</script>
