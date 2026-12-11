// import {
//     faBookOpenLines, faBoxes, faContainerStorage, faFileInvoice, faHouse, faList, faPeopleGroup, faUserCrown,
// } from '@fortawesome/pro-solid-svg-icons'
// import { usePage } from '@inertiajs/vue3'
import {
    UsersIcon,
    FilesIcon,
    ImageIcon,
    BookUserIcon,
    NewspaperIcon,
    PlayingCardsFanIcon,
    ClapperboardIcon,
    BrushIcon,
    ListTreeIcon,
    GaugeIcon,
    GlobeCodeIcon,
} from '@lucide/vue'
import { computed } from 'vue'

// const page = usePage()

// const user = computed((): page.props.auth.user)

// const hasRole = (roleName): user.value.roles.find(role: role.name === roleName)

export { default as Sidebar } from './Sidebar.vue'

export { default as SidebarCollection } from './SidebarCollection.vue'

export { default as SidebarContent } from './SidebarContent.vue'

export { default as SidebarGroup } from './SidebarGroup.vue'

export { default as SidebarItem } from './SidebarItem.vue'

export { default as SidebarFooter } from './SidebarFooter.vue'

export { default as SidebarHeader } from './SidebarHeader.vue'

export const navitems = [
    {
        label: 'Applikation',
        items: [
            {
                label: 'Dashboard',
                enabled: import.meta.env.FABRIQ_ANALYTICS ?? true,
                roles: ['admin'],
                icon: GaugeIcon,
                href: 'home.index',
            },
            {
                label: 'Sidor',
                enabled: import.meta.env.FABRIQ_PAGES ?? true,
                roles: ['admin'],
                icon: PlayingCardsFanIcon,
                href: 'pages.index',
            },
            {
                label: 'Smarta block',
                href: 'smartBlocks.index',
                enabled: import.meta.env.FABRIQ_SMART_BLOCKS ?? false,
                icon: BrushIcon,
                roles: ['admin'],
            },
            {
                label: 'Nyheter',
                href: 'articles.index',
                enabled: import.meta.env.FABRIQ_ARTICLES ?? false,
                icon: NewspaperIcon,
                roles: ['admin'],
            },
            {
                label: 'Menyer',
                href: 'menus.index',
                enabled: import.meta.env.FABRIQ_MENUS ?? true,
                icon: ListTreeIcon,
                roles: ['admin'],
            },

        ],
    },
    {
        label: 'Resurser',
        items: [
            {
                label: 'Bilder',
                href: 'images.index',
                enabled: import.meta.env.FABRIQ_IMAGES ?? true,
                icon: ImageIcon,
                roles: ['admin'],
            },
            {
                label: 'Videos',
                href: 'videos.index',
                enabled: import.meta.env.FABRIQ_VIDEOS ?? true,
                icon: ClapperboardIcon,
                roles: ['admin'],
            },
            {
                label: 'Filer',
                href: 'files.index',
                enabled: import.meta.env.FABRIQ_FILES ?? true,
                icon: FilesIcon,
                roles: ['admin'],
            },
            {
                label: 'Kontakter',
                href: 'contacts.index',
                enabled: import.meta.env.FABRIQ_CONTACTS ?? true,
                icon: BookUserIcon,
                roles: ['admin'],
            },
        ],
    },
    {
        label: 'Inställningar',
        items: [
            {
                label: 'Globala inställningar',
                enabled: import.meta.env.FABRIQ_GLOBALS ?? false,
                roles: ['admin'],
                icon: GlobeCodeIcon,
                href: 'globals.index',
            },
            {
                label: 'Användare',
                href: 'users.index',
                enabled: import.meta.env.FABRIQ_USERS ?? true,
                icon: UsersIcon,
                roles: ['admin'],
            },
        ],
    },
]
