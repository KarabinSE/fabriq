import axios from 'axios'
import { route } from '@/generated/helpers/route'

export default {
    async show (id, payload) {
        const { data } = await axios.get(route('menu-items.show', { id }), payload)

        return data
    },

    async update (id, payload) {
        const { data } = await axios.patch(route('menu-items.update', { id }), payload)

        return data
    },

    async store (id, payload) {
        const { data } = await axios.post(route('menus.items.store', { id }), payload)

        return data
    },

    async destroy (id) {
        const { data } = await axios.delete(route('menu-items.destroy', { id }))

        return data
    },

}
