<template>
    <div class="flex h-screen overflow-hidden antialiased bg-gray-50">
        <UiSidebar />
        <UiDesktopSidebar />
        <UiTopbar />
        <ModalsContainer />
        <ToastArea />

        <div class="flex flex-col flex-1 w-0 mt-12 overflow-hidden lg:mt-0">
            <main
                class="relative flex-1 overflow-y-auto focus:outline-none scrollbar-gutter-stable"
                tabindex="0"
            >
                <div class="py-6">
                    <div class="px-4 pb-24 mx-auto max-w-10xl sm:px-6 md:px-8">
                        <RouterView v-slot="{ Component }">
                            <Transition
                                mode="out-in"
                                name="fade"
                            >
                                <KeepAlive>
                                    <component
                                        :is="Component"
                                        :key="$route.fullPath"
                                    />
                                </KeepAlive>
                            </Transition>
                        </RouterView>
                    </div>
                </div>
            </main>
        </div>
    </div>
</template>

<script>
import UiSidebar from '@fabriq/components/ui/UiSidebar.vue'
import UiTopbar from '@fabriq/components/ui/UiTopbar.vue'
import UiDesktopSidebar from '@fabriq/components/ui/UiDesktopSidebar.vue'
import { useConfigStore, useUserStore } from '@fabriq/stores'
import { KeepAlive } from 'vue'
import { ModalsContainer } from 'vue-final-modal'
import ToastArea from '@fabriq/components/toast/ToastArea.vue'
import { useEventBus } from '@fabriq/services/eventBus'

export default {
    name: 'App',
    components: {
        UiSidebar,
        UiDesktopSidebar,
        UiTopbar,
        ModalsContainer,
        ToastArea,
    },

    setup () {
        const userStore = useUserStore()
        const eventBus = useEventBus()
        const configStore = useConfigStore()

        return {
            userStore,
            configStore,
            eventBus,
        }
    },

    data () {
        return {
            countdown: 0,
            cancelReload: false,
        }
    },

    computed: {
        user () {
            return this.userStore.user
        },

        userRoles () {
            return this.userStore.roles
        },

        activeLocale: {
            get () {
                return this.configStore.activeLocale
            },

            set (value) {
                this.configStore.setActiveLocale(value)
            },
        },
    },

    async created () {
        this.activeLocale = 'sv'
        await this.userStore.index()
        this.configStore.index()
        this.startPoll()
    },

    methods: {
        startPoll () {
            if(this.$echo) {
                // Listen to private user events

                this.listenToEchoEvents()

                return
            }
        },

        listenToEchoEvents() {
            const wsPrefix = window.fabriqCms.pusher.ws_prefix

            this.$echo.channel(`${wsPrefix}.media`)
                .listen('.media-finished-processing', (event) => {
                    console.log(event)
                    this.eventBus.emit('media-finished-processing', event)
                })
        },
    },
}
</script>