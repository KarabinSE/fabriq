import axios from 'axios'
import { useConfigStore, useSupportStore, useUserStore } from '@fabriq/stores'
import { toast } from '@fabriq/components/toast/toast'

export default function setup (vm) {
    axios.interceptors.request.use(request => {

        const configStore = useConfigStore()

        const userStore = useUserStore()

        request.headers['X-LOCALE'] = configStore.activeLocale

        request.headers['X-TIMEZONE'] = userStore.timezone

        // Important: request interceptors **must** return the request.
        return request
    })

    axios.interceptors.response.use(response => {
        return response
    }, async error => {
        useSupportStore().logError(error)

        if (error.response) {
            const { status, data } = error.response

            if (status >= 500) {
                console.error('Serverfel - ' + error.response.status)
                toast.error({
                    title: `Serverfel - ${status}`,
                    message: `${data.message}`,
                })
            }

            if (status === 422) {
                toast.warning({
                    title: 'Oj då!',
                    message: 'Något är tosigt med datan du försöker skicka.',
                })
            }

            if (status === 400) {
                toast.info({
                    title: 'Pst!',
                    message: data.error.message,
                })
            }

            if (status === 404) {
                toast.warning({
                    title: 'Hmm!',
                    message: 'Kunde inte hitta det du letade efter',
                })
            }

            if (status === 405) {
                toast.warning({
                    title: 'Oj!',
                    message: 'Det var ingen tillåten handling',
                })
            }

            if (status === 403) {
                toast.error({
                    title: 'Stopp!',
                    message: 'Du saknar behörighet för att göra detta.',
                })
            }

        }

        return Promise.reject(error)
    })

    axios.create({
        withCredentials: true,
    })
}
