import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import AuthenticatedUser from '@fabriq/models/AuthenticatedUser.js'
import Notification from '@fabriq/models/Notification.js'

export const useUserStore = defineStore('user', () => {
    const user = ref({
        id: 0,
        email: '',
        created_at: '',
        updated_at: '',
        role_list: [],
        image: {
            data: {},
        },
        timezone: 'Europe/Stockholm',
    })

    const users = ref([])

    const roles = computed(() => user.value.role_list)

    const isDev = computed(() => user.value.role_list.includes('dev'))

    const timezone = computed(() => user.value.timezone)

    async function index () {
        const { data } = await AuthenticatedUser.index()

        user.value = data
    }

    function setUser (data) {
        user.value = data
    }

    function setUsers ( data ) {
        users.value = data
    }

    return {
        user,
        users,
        roles,
        isDev,
        timezone,
        index,
        setUser,
        setUsers,
    }
})