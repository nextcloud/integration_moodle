<template>
	<NcDashboardWidget :items="items"
		:show-more-url="showMoreUrl"
		:show-more-text="title"
		:loading="widgetState === 'loading'">
		<template #empty-content>
			<NcEmptyContent
				v-if="emptyContentMessage"
				:title="emptyContentMessage">
				<template #icon>
					<component :is="emptyContentIcon" />
				</template>
				<template #action>
					<div v-if="widgetState === 'no-token' || widgetState === 'error'" class="connect-button">
						<a
							:href="settingsUrl">
							<NcButton>
								<template #icon>
									<LoginVariantIcon />
								</template>
								{{ t('integration_moodle', 'Connect to Moodle') }}
							</NcButton>
						</a>
					</div>
				</template>
			</NcEmptyContent>
		</template>
	</NcDashboardWidget>
</template>

<script>
import LoginVariantIcon from 'vue-material-design-icons/LoginVariant.vue'
import CloseIcon from 'vue-material-design-icons/Close.vue'
import CheckIcon from 'vue-material-design-icons/Check.vue'

import MoodleIcon from '../components/icons/MoodleIcon.vue'

import axios from '@nextcloud/axios'
import { generateUrl, imagePath } from '@nextcloud/router'
import { showError } from '@nextcloud/dialogs'
import moment from '@nextcloud/moment'
import NcEmptyContent from '@nextcloud/vue/components/NcEmptyContent'
import NcButton from '@nextcloud/vue/components/NcButton'
import NcDashboardWidget from '@nextcloud/vue/components/NcDashboardWidget'

export default {
	name: 'Dashboard',

	components: {
		NcDashboardWidget,
		NcEmptyContent,
		NcButton,
		LoginVariantIcon,
	},

	props: {
		title: {
			type: String,
			required: true,
		},
	},

	data() {
		return {
			moodleUrl: null,
			upcomingEvents: [],
			recentItems: [],
			loop: null,
			widgetState: 'loading',
			settingsUrl: generateUrl('/settings/user/connected-accounts#moodle_prefs'),
			windowVisibility: true,
		}
	},

	computed: {
		showMoreUrl() {
			return this.moodleUrl + '/my'
		},
		notifications() {
			return this.upcomingEvents.concat(this.recentItems)
		},
		items() {
			return this.notifications.map((n) => {
				return {
					id: this.getUniqueKey(n),
					targetUrl: this.getNotificationTarget(n),
					avatarUrl: this.getAuthorAvatarUrl(n),
					avatarUsername: this.getSubline(n),
					avatarIsNoUser: true,
					overlayIconUrl: this.getNotificationTypeImage(n),
					mainText: this.getMainText(n),
					subText: this.getSubline(n),
				}
			})
		},
		lastDate() {
			const nbNotif = this.notifications.length
			return (nbNotif > 0) ? this.notifications[0].create_at : null
		},
		lastMoment() {
			return moment(this.lastDate)
		},
		emptyContentMessage() {
			if (this.widgetState === 'no-token') {
				return t('integration_moodle', 'No Moodle account connected')
			} else if (this.widgetState === 'error') {
				return t('integration_moodle', 'Error connecting to Moodle')
			} else if (this.widgetState === 'ok') {
				return t('integration_moodle', 'No Moodle notifications!')
			}
			return ''
		},
		emptyContentIcon() {
			if (this.widgetState === 'no-token') {
				return MoodleIcon
			} else if (this.widgetState === 'error') {
				return CloseIcon
			} else if (this.widgetState === 'ok') {
				return CheckIcon
			}
			return CheckIcon
		},
	},

	watch: {
		windowVisibility(newValue) {
			if (newValue) {
				this.launchLoop()
			} else {
				this.stopLoop()
			}
		},
	},

	beforeUnmount() {
		document.removeEventListener('visibilitychange', this.changeWindowVisibility)
	},

	beforeMount() {
		this.launchLoop()
		document.addEventListener('visibilitychange', this.changeWindowVisibility)
	},

	mounted() {
	},

	methods: {
		changeWindowVisibility() {
			this.windowVisibility = !document.hidden
		},
		stopLoop() {
			clearInterval(this.loop)
		},
		async launchLoop() {
			// get moodle URL first
			try {
				const response = await axios.get(generateUrl('/apps/integration_moodle/url'))
				this.moodleUrl = response.data.replace(/\/+$/, '')
			} catch (error) {
				console.debug(error)
			}
			// then launch the loop
			this.fetchNotifications()
			this.loop = setInterval(() => this.fetchNotifications(), 30000)
		},
		fetchNotifications() {
			const req = {}
			req.params = {
				recentSince: this.lastDate,
			}
			axios.get(generateUrl('/apps/integration_moodle/notifications'), req).then((response) => {
				this.processNotifications(response.data)
				this.widgetState = 'ok'
			}).catch((error) => {
				clearInterval(this.loop)
				if (error.response && error.response.status === 400) {
					this.widgetState = 'no-token'
				} else if (error.response && error.response.status === 401) {
					showError(t('integration_moodle', 'Failed to get Moodle notifications'))
					this.widgetState = 'error'
				} else {
					// there was an error in notif processing
					console.debug(error)
				}
			})
		},
		processNotifications(newNotifications) {
			// upcoming events: replace them inconditionally
			this.upcomingEvents = newNotifications.events

			// recent items: get the new ones
			if (this.lastDate) {
				// just add those which are more recent than our most recent one
				let i = 0
				while (i < newNotifications.recents.length && this.lastDate < newNotifications.recents[i].time) {
					i++
				}
				if (i > 0) {
					const toAdd = this.filterRecentItems(newNotifications.recents.slice(0, i))
					this.recentItems = toAdd.concat(this.recentItems)
				}
			} else {
				this.recentItems = newNotifications.recents
			}
		},
		filterRecentItems(recentItems) {
			return recentItems
		},
		filterUpcomingEvents(upcomingEvents) {
			return upcomingEvents
		},
		getNotificationTarget(n) {
			if (['event', 'recent'].includes(n.type)) {
				return n.viewurl
			}
			return ''
		},
		getMainText(n) {
			if (['recent'].includes(n.type)) {
				return n.name
			} else if (['event'].includes(n.type)) {
				return '[' + this.getFormattedDate(n) + '] ' + n.name
			}
			return ''
		},
		getSubline(n) {
			if (['recent'].includes(n.type)) {
				return n.coursename
			} else if (['event'].includes(n.type)) {
				return n.course.fullname
			}
			return ''
		},
		html2text(s) {
			if (!s || s === '') {
				return ''
			}
			const temp = document.createElement('template')
			s = s.trim()
			temp.innerHTML = s
			return temp.content.firstChild.textContent
		},
		getUniqueKey(n) {
			return n.id + ':' + n.create_at
		},
		getAuthorAvatarUrl(n) {
			if (['event'].includes(n.type)) {
				return n.course.courseimage
			} else if (['recent'].includes(n.type)) {
				return undefined
				// const el = document.createElement('img')
				// el.innerHTML = n.icon
				// const realUrl = el.firstChild.getAttribute('src')
				// return generateUrl('/apps/integration_moodle/avatar?') + encodeURIComponent('url') + '=' + encodeURIComponent(realUrl)
			}
			return ''
		},
		getNotificationTypeImage(n) {
			if (n.type === 'event') {
				return imagePath('integration_moodle', 'calendar.svg')
			} else if (['recent'].includes(n.type)) {
				return imagePath('integration_moodle', 'time.svg')
			}
			return ''
		},
		getFormattedDate(n) {
			return moment(n.create_at).format('LLL')
		},
	},
}
</script>

<style scoped lang="scss">
:deep(.connect-button) {
	margin-top: 10px;
}
</style>
