import { useStorage } from '@vueuse/core'
import { defineStore } from 'pinia'

const lg = 'var(--menu-expanded)'
const sm = 'var(--menu-collapsed)'
// --menu-mobile-height
// --menu-expanded
// --menu-collapsed

export const useSidebarStore = defineStore('sidebar', () => {
    const expanded = useStorage('side-bar-expanded', false)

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

    setNavWidth(expanded.value ? lg : sm)

    return {
        expanded,

        //functions
        collapse,
        expand,
        toggle,
    }
})