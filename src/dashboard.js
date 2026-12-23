document.addEventListener('DOMContentLoaded', () => {
	OCA.Dashboard.register('moodle_notifications', async (el, { widget }) => {
		const { createApp } = await import('vue')
		const { default: Dashboard } = await import(/* webpackChunkName: "dashboard-lazy" */'./views/Dashboard.vue')
		const app = createApp(Dashboard, {
			title: widget.title,
		})
		app.mixin({ methods: { t, n } })
		app.mount(el)
	})
})
