import './bootstrap';
import { createApp, h } from 'vue'
import { createInertiaApp } from '@inertiajs/vue3'
import { ZiggyVue } from 'ziggy-js';
import '../css/app.css'
import Layout from './Shared/Layout.vue'

const pages = import.meta.glob('./Pages/**/*.vue', { eager: true })

createInertiaApp({
    resolve: name => {
        const page = pages[`./Pages/${name}.vue`].default
        page.layout ??= Layout
        return page
    },
    setup({ el, App, props, plugin }) {
        const vueApp = createApp({ render: () => h(App, props) })
        vueApp.use(plugin)
        vueApp.use(ZiggyVue, Ziggy)
        vueApp.mount(el)
        vueApp.mixin({
            computed: {
                $user() {
                    return this.$page?.props?.user || null
                },
            },
        })
    },
})
