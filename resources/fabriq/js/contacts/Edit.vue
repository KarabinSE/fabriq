<template>
    <div>
        <UiSectionHeader>
            Redigera kontakt
            <template #subtitle>
                {{ contact.name }}
            </template>
            <template #tools>
                <div class="space-x-4 whitespace-nowrap">
                    <FButton
                        class="px-6 py-2.5 leading-none fabriq-btn btn-link"
                        back-button="contacts.index"
                    >
                        Avbryt
                    </FButton>
                    <FButton
                        class="px-6 py-2.5 leading-none fabriq-btn btn-royal"
                        :click="updateContact"
                    >
                        Spara
                    </FButton>
                </div>
            </template>
        </UiSectionHeader>

        <Transition
            name="fade"
            mode="out-in"
        >
            <div
                v-if="contact.id"
                class="relative flex flex-col-reverse gap-6 @4xl:flex-row @4xl:items-start"
            >
                <div class="min-w-0 flex-1">
                    <UiCard>
                        <template #header>
                            Information
                        </template>

                        <div class="space-y-10">
                            <div class="flex flex-wrap gap-10">
                                <div class="flex-1 basis-sm flex flex-col gap-6">
                                    <FInput
                                        v-model="contact.name"
                                        label="Namn"
                                        class="max-w-sm"
                                        name="name"
                                    />
                                    <FInput
                                        v-model="contact.email"
                                        label="E-post"
                                        type="email"
                                        class=""
                                        name="email"
                                    />
                                    <FInput
                                        v-model="contact.phone"
                                        label="Telefonnummer"
                                        class=""
                                        type="tel"
                                        name="phone"
                                    />
                                </div>

                                <FImageInput
                                    v-if="contact.id"
                                    v-model="content.image"
                                    name="image"
                                    class="basis-2xs flex-1"
                                    label="Kontaktbild"
                                />
                            </div>

                            <div>
                                <FTabs
                                    v-if="Object.keys(locales).length > 0"
                                    @change="configStore.setActiveLocale"
                                >
                                    <FTab
                                        v-for="(locale, lIndex) in locales"
                                        :key="lIndex"
                                        :value-key="lIndex"
                                        :title="locale.native"
                                        class="py-0!"
                                    />
                                </FTabs>

                                <div
                                    v-if="localizedContent[configStore.activeLocale]"
                                    class="flex flex-col gap-6 mt-6"
                                >
                                    <FInput
                                        v-model="localizedContent[configStore.activeLocale].position"
                                        name="position"
                                        label="Roll"
                                        class="max-w-sm"
                                    />

                                    <FEditor
                                        v-model="localizedContent[configStore.activeLocale].body"
                                        name="body"
                                        label="Text"
                                    />
                                </div>
                            </div>
                        </div>
                    </UiCard>
                </div>

                <aside class="w-full @4xl:max-w-sm">
                    <UiCard>
                        <template #header>
                            Inställningar
                        </template>

                        <div class="flex flex-col gap-5">
                            <section
                                aria-labelledby="contact-status-title"
                                class="space-y-4"
                            >
                                <div class="flex items-start justify-between gap-4">
                                    <div class="min-w-0">
                                        <h2
                                            id="contact-status-title"
                                            class="text-sm font-semibold text-gray-900"
                                        >
                                            Publiceringsstatus
                                        </h2>
                                        <p class="mt-1 text-sm leading-5 text-gray-500">
                                            {{ contact.published ? 'Kontakten är synlig för besökare.' : 'Kontakten är dold för besökare.' }}
                                        </p>
                                    </div>
                                    <span
                                        :class="[
                                            'inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium ring-1 ring-inset',
                                            contact.published ? 'bg-green-50 text-green-700 ring-green-600/20' : 'bg-gray-100 text-gray-600 ring-gray-500/10'
                                        ]"
                                    >
                                        <span
                                            :class="contact.published ? 'bg-green-500' : 'bg-gray-400'"
                                            class="size-1.5 rounded-full"
                                        />
                                        {{ contact.published ? 'Synlig' : 'Dold' }}
                                    </span>
                                </div>

                                <FLabel class="flex items-center justify-between gap-4 rounded-lg border border-gray-200 bg-gray-50/70 px-4 py-3">
                                    <span>
                                        <span class="block text-sm font-medium text-gray-800">
                                            Visa kontakt
                                        </span>
                                        <span class="mt-0.5 block text-xs font-normal text-gray-500">
                                            Gör kontakten synlig på webbplatsen
                                        </span>
                                    </span>
                                    <FSwitch id v-model="contact.published" />
                                </FLabel>
                            </section>

                            <FSelect
                                v-if="localesOptions.length > 1"
                                v-model="content.enabled_locales"
                                mode="tags"
                                label="Aktiverade språk"
                                name="locales"
                                value-key="iso_code"
                                option-label="native"
                                :options="localesOptions"
                            />

                            <FSelect
                                v-model="tags"
                                mode="tags"
                                label="Kontaktgrupp"
                                name="tags"
                                object
                                :create-option="tag => ({ name: tag.name, value: null, type: 'contacts'})"
                                value-key="name"
                                option-label="name"
                                :options="contactTags"
                            />

                            <div class="flex items-center justify-between">
                                <FLabel>Sorteringsindex</FLabel>
                                <UiBadge>{{ contact.sortindex }}</UiBadge>
                            </div>
                        </div>
                    </UiCard>

                    <div class="px-3 pt-3">
                        <p class="text-xs text-gray-500">
                            Senast uppdaterad:
                            <span
                                v-tooltip="formatLocalTime(contact.updated_at)"
                                class="cursor-help font-medium"
                            >{{ formatLocalTime(contact.updated_at, null, true) }}</span>
                        </p>
                    </div>
                </aside>
            </div>

            <div
                v-else
                key="spinner"
                class="flex justify-center items-center h-44"
            >
                <SpinIcon class="size-8 animate-spin" />
            </div>
        </Transition>
    </div>
</template>

<script setup>
import FButton from '@fabriq/components/forms/FButton.vue'
import FEditor from '@fabriq/components/forms/FEditor.vue'
import FImageInput from '@fabriq/components/forms/FImageInput.vue'
import FInput from '@fabriq/components/forms/FInput.vue'
import FLabel from '@fabriq/components/forms/FLabel.vue'
import FSelect from '@fabriq/components/forms/FSelect.vue'
import FSwitch from '@fabriq/components/forms/FSwitch.vue'
import FTab from '@fabriq/components/forms/tabs/FTab.vue'
import FTabs from '@fabriq/components/forms/tabs/FTabs.vue'
import UiBadge from '@fabriq/components/ui/UiBadge.vue'
import UiCard from '@fabriq/components/ui/UiCard.vue'
import UiSectionHeader from '@fabriq/components/ui/UiSectionHeader.vue'

import { toast } from '@fabriq/components/toast/toast'
import Contact from '@fabriq/models/Contact.js'
import Tag from '@fabriq/models/Tag.js'
import { useConfigStore } from '@fabriq/stores'
import { computed, onActivated, ref } from 'vue'
import { onBeforeRouteLeave, useRoute } from 'vue-router'
import { formatLocalTime } from '@fabriq/utils/formatters'

const configStore = useConfigStore()
const route = useRoute()


const contact = ref({
    name: '',
    hidden: false,
})

const tags = ref([])
const contactTags = ref([])
const content = ref({})

const localizedContent = ref({})

const locales = computed(() => configStore.supportedLocales)
const localesOptions = computed(() => Object.values(locales.value))

onBeforeRouteLeave(() => {
    contact.value = { name: '' }
})
const nameTags = computed(() =>  tags.value.map(item => item.name))

onActivated(() => {
    fetchContact()
    fetchTags()
})

function mapLocalizedContent (data) {
    Object.entries(data.localizedContent)
        .forEach(([k, v]) => localizedContent.value[k] = v.content)
}

async function fetchContact () {
    try {
        const payload = {
            params: {
                include: 'localizedContent,content,tags',
            },
        }
        const { data } = await Contact.show(route.params.id, payload)

        contact.value = data
        content.value = {
            ...data.content,
        }
        tags.value = [...data.tags]
        mapLocalizedContent(data)
    } catch (error) {
        console.error(error)
    }
}

async function updateContact () {
    try {
        contact.value = {
            ...contact.value,
            tags: { ...nameTags.value },
            content: { ...content.value },
            localizedContent: { ...localizedContent.value },
        }
        await Contact.update(route.params.id, contact.value)
        fetchContact()
        toast.success({
            title: 'Kontakten har uppdaterats!',
        })
    } catch (error) {
        console.error(error)
    }
}

async function fetchTags () {
    try {
        const payload = {
            params: {
                'filter[type]': 'contacts',
            },
        }
        const { data } = await Tag.index(payload)

        contactTags.value = data
    } catch (error) {
        console.error(error)
    }
}
</script>
