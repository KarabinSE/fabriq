<template>
    <ModalsContainer />
    <ToastArea />

    <div class="flex-1 lg:grid lg:grid-cols-[var(--nav-width)_auto] min-h-0 duration-500 overflow-hidden h-screen">
        <Navigation />

        <main
            class="relative flex-1 focus:outline-none rounded border bg-white/90 overflow-hidden m-2 ml-0"
            tabindex="0"
        >
            <div class="py-6 overflow-y-auto scrollbar-gutter-stable h-full">
                <div class="px-4 pb-24 mx-auto max-w-10xl sm:px-6 md:px-8">
                    <RouterView v-slot="{ Component }">
                        <Transition
                            mode="out-in"
                            name="fade"
                        >
                            <KeepAlive>
                                <component
                                    :is="Component"
                                    :key="route.fullPath"
                                />
                            </KeepAlive>
                        </Transition>
                    </RouterView>
                </div>
            </div>
        </main>
    </div>
</template>

<script setup>
import { useConfigStore, useUserStore } from '@fabriq/stores'
import { computed, KeepAlive, onBeforeMount } from 'vue'
import { ModalsContainer } from 'vue-final-modal'
import ToastArea from '@fabriq/components/toast/ToastArea.vue'
import { useRoute } from 'vue-router'
import Navigation from '@fabriq/components/navigation/Navigation.vue'

const userStore = useUserStore()
const configStore = useConfigStore()
const route = useRoute()

const activeLocale = computed({
    get: () => configStore.activeLocale,
    set: (value) =>  configStore.setActiveLocale(value),
})

onBeforeMount(async () => {
    activeLocale.value = 'sv'
    startPoll()
    await Promise.all([
        userStore.index(),
        configStore.index(),
    ])
})

function startPoll () {
    // if($echo) {
    //     // Listen to private user events

    //     listenToEchoEvents()

    //     return
    // }
}

function listenToEchoEvents() {
    // const wsPrefix = window.fabriqCms.pusher.ws_prefix

    // $echo.channel(`${wsPrefix}.media`)
    //     .listen('.media-finished-processing', (event) => {
    //         console.log(event)
    //         eventBus.emit('media-finished-processing', event)
    //     })
}
</script>