<template>
    <SidebarItem
        class="flex gap-3 justify-between w-(--menu-item-width-expanded) overflow-hidden"
        as="button"
        @click="showSupportModal"
    >
        <LifeBuoyIcon />
        Support
    </SidebarItem>
</template>

<script setup>
import SupportModal from '@fabriq/components/modals/SupportModal.vue'
import { SidebarItem } from '@fabriq/components/navigation/sidebar/index'
import { createModal } from '@fabriq/helpers/utils'
import { LifeBuoyIcon } from '@lucide/vue'


function showSupportModal() {
    const modal = createModal(SupportModal, {

    })
}
</script>