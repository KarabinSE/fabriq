<template>
    <ModalsContainer />
    <ToastArea />


    <ConfigProvider
        :scroll-body="false"
    >
        <div class="flex-1 flex flex-col lg:pl-(--nav-width) min-h-screen duration-500 transition-[width,padding]">
            <Navigation />

            <div class="relative m-2 lg:ml-0 rounded border bg-white/90 flex-1">
                <main
                    class="ui-container pb-24 pt-6 @container"
                >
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
                </main>
            </div>
        </div>
    </ConfigProvider>
</template>

<script setup>
import { useConfigStore, useUserStore } from '@fabriq/stores'
import { computed, KeepAlive, onBeforeMount } from 'vue'
import { ModalsContainer } from 'vue-final-modal'
import ToastArea from '@fabriq/components/toast/ToastArea.vue'
import { useRoute } from 'vue-router'
import Navigation from '@fabriq/components/navigation/Navigation.vue'
import { ConfigProvider } from 'reka-ui'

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
