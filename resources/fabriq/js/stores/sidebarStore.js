import { useStorage } from '@vueuse/core'
import { defineStore } from 'pinia'
import { ref } from 'vue'

const lg = 'var(--menu-expanded)'
const sm = 'var(--menu-collapsed)'

export const useSidebarStore = defineStore('sidebar', () => {
    const expanded = useStorage('side-bar-expanded', false)
    const mobileOpen = ref(false)

    function collapse() {
        expanded.value = false
        setNavWidth(sm)
    }

    function expand() {
        expanded.value = true
        setNavWidth(lg)
    }

    function toggle() {
        expanded.value = !expanded.value
        setNavWidth(expanded.value ? lg : sm)
    }

    function setNavWidth(size) {
        document.documentElement.style.setProperty('--nav-width', size)
    }

    function close() {
        mobileOpen.value = false
    }

    setNavWidth(expanded.value ? lg : sm)

    return {
        expanded,
        mobileOpen,

        //functions
        collapse,
        expand,
        toggle,
        mobileOpen,
        close,
    }
})