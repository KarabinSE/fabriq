<template>
    <div>
        <UiSectionHeader class="mb-4">
            Din information
            <template #subtitle>
                {{ localUser.name }}
            </template>
            <template #tools>
                <div class="space-x-4 whitespace-nowrap">
                    <FButton
                        class="px-6 py-2.5 leading-none fabriq-btn btn-link"
                        back-button="home.index"
                    >
                        Avbryt
                    </FButton>
                    <FButton
                        class="px-6 py-2.5 leading-none fabriq-btn btn-royal"
                        :click="updateUser"
                    >
                        Spara
                    </FButton>
                </div>
            </template>
        </UiSectionHeader>
        <UiCard>
            <template #header>
                Användarinformation
            </template>
            <div class="grid grid-cols-12 gap-6">
                <div class="col-span-4">
                    <FInput
                        v-model="localUser.name"
                        label="Namn"
                        rules="required|email"
                    />
                </div>
                <div class="col-span-4">
                    <FInput
                        v-model="localUser.email"
                        label="E-postadress"
                        rules="required|email"
                    />
                </div>
                <div class="flex flex-col justify-center col-span-4">
                    <FLabel>
                        Ändra profilbild
                    </FLabel>

                    <div class="flex items-center">
                        <FUpload
                            :ref="fileUploadRef"
                            endpoint="/api/user/image"
                            types="image/*"
                            class="flex-col w-auto"
                            upload-name="image"
                            without-loader
                            :max-items="1"
                            @error="handleImageUploadError($event)"
                            @added-file="fileAdded"
                            @upload-complete="userImageSaved()"
                        >
                            <button
                                class="px-6 leading-none py-2.5 text-sm font-semibold fabriq-btn btn-royal"
                                v-text="imageUrl ? 'Byt profilbild' : 'Välj profilbild'"
                            />
                        </FUpload>

                        <img
                            v-if="imageUrl"
                            :src="imageUrl"
                            alt=""
                            class="inline-block object-cover ml-4 border border-gray-200 rounded-lg h-9 w-9"
                        >

                        <button
                            v-if="imageUrl && !isUploading"
                            class="mt-auto ml-2 text-xs leading-none fabriq-btn btn-link"
                            @click="deleteUserImage()"
                        >
                            Ta bort
                        </button>
                        <div
                            v-else-if="isUploading"
                            class="mt-auto ml-2 text-xs leading-none fabriq-btn btn-link animate-pulse"
                            v-text="'Laddar upp...'"
                        />
                    </div>

                    <span
                        v-if="imageUploadError"
                        class="font-sans text-xs text-red-500"
                    >
                        <span class="inline-flex items-center mt-2 leading-none">
                            <CircleExclamationIcon class="size-5 mr-2" />
                            {{ imageUploadError }}
                        </span>
                    </span>
                </div>
                <hr class="w-full h-px col-span-12">
                <h3 class="col-span-12 text-lg text-gray-500">
                    Ändra lösenord
                </h3>
                <div class="col-span-4">
                    <FInput
                        v-model="passwordFields.password"
                        type="password"
                        label="Nytt lösenord"
                    />
                </div>
                <div class="col-span-4">
                    <FInput
                        v-model="passwordFields.password_confirmation"
                        type="password"
                        label="Bekräfta nytt lösenord"
                    />
                </div>
                <div class="col-span-4">
                    <FInput
                        v-model="passwordFields.current_password"
                        type="password"
                        label="Nuvarande lösenord"
                    />
                </div>
            </div>
        </UiCard>
    </div>
</template>

<script>
import FButton from '@fabriq/components/forms/FButton.vue'
import FInput from '@fabriq/components/forms/FInput.vue'
import FLabel from '@fabriq/components/forms/FLabel.vue'
import FUpload from '@fabriq/components/forms/FUpload.vue'
import UiCard from '@fabriq/components/ui/UiCard.vue'
import UiSectionHeader from '@fabriq/components/ui/UiSectionHeader.vue'

import { toast } from '@fabriq/components/toast/toast'
import AuthenticatedUser from '@fabriq/models/AuthenticatedUser.js'
import { useUserStore } from '@fabriq/stores'

export default {
    name: 'ProfileSettings',
    components: {
        FButton,
        FInput,
        FLabel,
        FUpload,
        UiCard,
        UiSectionHeader,
    },

    beforeRouteLeave (from, to, next) {
        next()
    },

    setup () {
        const userStore = useUserStore()

        return {
            userStore,
        }
    },

    data () {
        return {
            localUser: {
                image: {
                    data: {},
                },
            },

            passwordFields: {
                password: '',
                password_confirmation: '',
                current_password: '',
            },

            fileUploadRef: 'file-upload',
            imageUploadError: null,
            isUploading: false,
        }
    },

    computed: {
        user () {
            return this.userStore.user
        },

        imageUrl () {
            return this.localUser.image.data.thumb_src
        },
    },

    activated () {
        this.fetchUser()
    },

    methods: {
        handleImageUploadError (event) {
            this.isUploading = false
            this.imageUploadError = event.errors.image[0]
        },

        async fetchUser () {
            try {
                const { data } = await AuthenticatedUser.index()

                this.localUser = data

                this.userStore.setUser(data)
            } catch (error) {
                console.error(error)
            }
        },

        async sendVerificationRequest () {
            try {
                await AuthenticatedUser.sendVerificationRequest()
                toast.success({
                    title: 'E-postmeddelandet har skickats!',
                    message: 'Följ instruktionerna i mailet',
                })
            } catch (error) {
                console.error(error)
            }
        },

        async updateUser () {
            try {
                await AuthenticatedUser.update({
                    ...this.localUser,
                    ...this.passwordFields,
                })
                this.fetchUser()
                toast.success({
                    title: 'Ändringarna har sparats!',
                })
            } catch (error) {
                console.error(error)
            }
        },

        async deleteUserImage () {
            await AuthenticatedUser.deleteImage()
            this.fetchUser().then(() => {
                toast.success({
                    title: 'Profilbild borttagen',
                })
            })
        },

        userImageSaved () {
            this.isUploading = false
            this.fetchUser().then(() => {
                toast.success({
                    title: 'Profilbild uppdaterad',
                })
            })

            this.$refs[this.fileUploadRef].UploadDropzone.removeAllFiles()
        },

        fileAdded () {
            this.isUploading = true
            this.imageUploadError = null
        },
    },
}
</script>
