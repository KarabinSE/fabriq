<template>
    <div class="mx-auto max-w-5xl">
        <UiSectionHeader class="mb-6">
            Din information
            <template #subtitle>
                {{ localUser.name }}
            </template>
            <template #tools>
                <div class="flex items-center gap-2 whitespace-nowrap">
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
        <UiCard class="mb-6">
            <template #header>
                <div>
                    <div class="font-medium text-gray-800">
                        Personuppgifter
                    </div>
                    <p class="mt-1 text-sm font-normal leading-relaxed text-gray-500">
                        Uppdatera namnet och e-postadressen som används för ditt konto.
                    </p>
                </div>
            </template>
            <div class="grid gap-6 lg:grid-cols-2">
                <div class="space-y-6">
                    <FInput
                        v-model="localUser.name"
                        label="Namn"
                        rules="required"
                    />

                    <FInput
                        v-model="localUser.email"
                        label="E-postadress"
                        rules="required|email"
                    />
                </div>

                <div class="rounded-xl border border-gray-200 bg-gray-50/70 p-5">
                    <div class="mb-4">
                        <FLabel>Profilbild</FLabel>
                        <p class="mt-1 text-sm text-gray-500">
                            Välj en bild som gör kontot lätt att känna igen.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <FUpload
                            ref="file-upload"
                            endpoint="/api/user/image"
                            types="image/*"
                            class="hidden"
                            upload-name="image"
                            without-loader
                            :max-items="1"
                            @error="handleImageUploadError($event)"
                            @added-file="fileAdded"
                            @upload-complete="userImageSaved()"
                        />

                        <img
                            v-if="imageUrl"
                            :src="imageUrl"
                            alt=""
                            class="order-first size-20 rounded-full border border-gray-200 object-cover"
                        >

                        <button
                            type="button"
                            class="px-5 py-2.5 text-sm font-semibold leading-none fabriq-btn btn-royal"
                            @click="uploadRef.openFileDialog()"
                        >
                            {{ imageUrl ? 'Byt profilbild' : 'Välj profilbild' }}
                        </button>

                        <button
                            v-if="imageUrl && !isUploading"
                            type="button"
                            class="text-sm leading-none fabriq-btn btn-link"
                            @click="deleteUserImage()"
                        >
                            Ta bort
                        </button>
                        <div
                            v-else-if="isUploading"
                            class="text-sm leading-none text-gray-500 animate-pulse"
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
            </div>
        </UiCard>

        <UiCard>
            <template #header>
                <div>
                    <div class="font-medium text-gray-800">
                        Byt lösenord
                    </div>
                    <p class="mt-1 text-sm font-normal leading-relaxed text-gray-500">
                        Lämna fälten tomma om du inte vill ändra lösenordet.
                    </p>
                </div>
            </template>
            <div class="grid gap-6 lg:grid-cols-3">
                <FInput
                    v-model="passwordFields.password"
                    type="password"
                    label="Nytt lösenord"
                />

                <FInput
                    v-model="passwordFields.password_confirmation"
                    type="password"
                    label="Bekräfta nytt lösenord"
                />

                <FInput
                    v-model="passwordFields.current_password"
                    type="password"
                    label="Nuvarande lösenord"
                />
            </div>
        </UiCard>
    </div>
</template>

<script setup>
import FButton from '@fabriq/components/forms/FButton.vue'
import FInput from '@fabriq/components/forms/FInput.vue'
import FLabel from '@fabriq/components/forms/FLabel.vue'
import FUpload from '@fabriq/components/forms/FUpload.vue'
import UiCard from '@fabriq/components/ui/UiCard.vue'
import UiSectionHeader from '@fabriq/components/ui/UiSectionHeader.vue'

import { toast } from '@fabriq/components/toast/toast'
import AuthenticatedUser from '@fabriq/models/AuthenticatedUser.js'
import { useUserStore } from '@fabriq/stores'
import {
    computed, onActivated, reactive, ref, useTemplateRef,
} from 'vue'
const userStore = useUserStore()

const localUser = ref({
    image: {
        data: {},
    },
})

const passwordFields = reactive({
    password: '',
    password_confirmation: '',
    current_password: '',
})

const uploadRef = useTemplateRef('file-upload')
const imageUploadError = ref(null)
const isUploading = ref(false)

const imageUrl = computed(() => {
    return localUser.value.image.data.thumb_src
})

onActivated(() => {
    fetchUser()
})

function handleImageUploadError (event) {
    isUploading.value = false
    imageUploadError.value = event.errors.image[0]
}

async function fetchUser () {
    try {
        const { data } = await AuthenticatedUser.index()

        localUser.value = data

        userStore.setUser(data)
    } catch (error) {
        console.error(error)
    }
}

async function updateUser () {
    try {
        await AuthenticatedUser.update({
            ...localUser.value,
            ...passwordFields,
        })
        fetchUser()
        toast.success({
            title: 'Ändringarna har sparats!',
        })
    } catch (error) {
        console.error(error)
    }
}

async function deleteUserImage () {
    await AuthenticatedUser.deleteImage()
    fetchUser().then(() => {
        toast.success({
            title: 'Profilbild borttagen',
        })
    })
}

function userImageSaved () {
    isUploading.value = false
    fetchUser().then(() => {
        toast.success({
            title: 'Profilbild uppdaterad',
        })
    })
}

function fileAdded () {
    isUploading.value = true
    imageUploadError.value = null
}
</script>
