<template>
    <div>
        <FModal
            v-model="show"
            :name="name"
            width="max-w-xl"
        >
            <template #title>
                Lägg till bild från URL
            </template>

            <form @submit.prevent="addImage">
                <FInput
                    v-model="imageUrl"
                    name="url"
                    class="mb-6"
                    validation-mode="aggressive"
                    label="Webbadress"
                    placeholder="https://via.placeholder.com/140x100.png"
                    rules="required|url"
                />
                <div class="flex justify-end">
                    <FButton
                        :click="addImage"
                        class="py-2.5 px-6 fabriq-btn btn-royal"
                    >
                        Lägg till
                    </FButton>
                </div>
            </form>
        </FModal>
    </div>
</template>

<script>
import FButton from '@fabriq/components/forms/FButton.vue'
import FInput from '@fabriq/components/forms/FInput.vue'
import FModal from '@fabriq/components/forms/FModal.vue'

import { toast } from '@fabriq/components/toast/toast'
import Image from '@fabriq/models/Image.js'

export default {
    name: 'AddImageFromUrlModal',
    components: {
        FButton,
        FInput,
        FModal,
    },

    props: {
        name: {
            type: String,
            required: true,
        },

        width: {
            type: String,
            default: 'max-w-xl',
        },
    },

    emits: ['image-added'],

    data () {
        return {
            show: false,
            imageUrl: '',
        }
    },

    methods: {
        async addImage () {
            const result = await this.$refs.observer?.validate()

            if (!result) {
                return
            }

            const payload = {
                url: this.imageUrl,
            }

            await Image.store(payload)
            this.$emit('image-added')
            toast.success({
                title: 'Bilden har lagts till!',
            })
            this.vfm.close(this.name)
            setTimeout(() => {
                this.imageUrl = ''
                this.$nextTick(() => {
                    this.$refs.observer?.reset()
                })
            }, 300)
        },
    },
}
</script>
