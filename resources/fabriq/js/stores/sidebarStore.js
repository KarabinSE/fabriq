import { useBreakpoints } from '@vueuse/core'
import { breakpointsTailwind } from '@vueuse/core'
import { useStorage } from '@vueuse/core'
import { defineStore } from 'pinia'
import { computed, ref } from 'vue'

const lg = 'var(--menu-expanded)'
const sm = 'var(--menu-collapsed)'

export const useSidebarStore = defineStore('sidebar', () => {
    const breakpoints = useBreakpoints(breakpointsTailwind)

    const expanded = useStorage('side-bar-expanded', false)
    const mobileOpen = ref(false)

    const isMobile = computed(() => breakpoints.smallerOrEqual('lg').value)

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
        isMobile,

        //functions
        collapse,
        expand,
        toggle,
        mobileOpen,
        close,
    }
})