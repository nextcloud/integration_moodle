<template>
	<div id="moodle_prefs" class="section">
		<h2>
			<MoodleIcon class="icon" />
			{{ t('integration_moodle', 'Moodle integration') }}
		</h2>
		<div id="moodle-content">
			<NcNoteCard type="info">
				{{ t('integration_moodle', 'Your password is not stored. It is just used once to get an access token which will be used to interact with your Moodle account.') }}
			</NcNoteCard>
			<div id="moodle-connect-block">
				<NcTextField
					v-model="state.url"
					:label="t('integration_moodle', 'Moodle instance address')"
					:placeholder="t('integration_moodle', 'Moodle instance address')"
					:disabled="connected === true"
					:show-trailing-button="!!state.url"
					@trailing-button-click="state.url = ''; onInput()"
					@update:model-value="onInput">
					<template #icon>
						<EarthIcon :size="20" />
					</template>
				</NcTextField>
				<NcTextField v-if="!connected"
					v-model="login"
					:label="t('integration_moodle', 'Moodle login')"
					:placeholder="t('integration_moodle', 'Your user name')"
					:disabled="connected === true"
					:show-trailing-button="!!login"
					@trailing-button-click="login = ''"
					@update:model-value="onValidate">
					<template #icon>
						<AccountOutlineIcon :size="20" />
					</template>
					>
				</NcTextField>
				<NcTextField v-if="!connected"
					v-model="password"
					type="password"
					:label="t('integration_moodle', 'Moodle password')"
					:placeholder="t('integration_moodle', 'Your password')"
					:disabled="connected === true"
					:show-trailing-button="!!password"
					@trailing-button-click="password = ''"
					@keyup.enter="onValidate">
					<template #icon>
						<KeyOutlineIcon :size="20" />
					</template>
				</NcTextField>
				<br>
				<NcButton v-if="!connected"
					id="moodle-connect"
					:disabled="loading === true || (!(login && password))"
					@click="onValidate">
					<template #icon>
						<NcLoadingIcon v-if="loading" />
						<OpenInNewIcon v-else :size="20" />
					</template>
					{{ t('integration_moodle', 'Connect to Moodle') }}
				</NcButton>
				<div v-else class="line">
					<label class="moodle-connected">
						<CheckIcon :size="20" class="icon" />
						{{ t('integration_moodle', 'Connected as {user}', { user: state.user_name }) }}
					</label>
					<NcButton id="moodle-rm-cred" @click="onLogoutClick">
						<template #icon>
							<CloseIcon :size="20" />
						</template>
						{{ t('integration_moodle', 'Disconnect from Moodle') }}
					</NcButton>
				</div>
			</div>
			<br>
			<NcFormBox>
				<NcFormBoxSwitch
					v-model="state.check_ssl"
					@update:model-value="onCheckSslChange">
					{{ t('integration_moodle', 'Check SSL certificate') }}
				</NcFormBoxSwitch>
				<NcFormBoxSwitch v-if="connected && !state.search_disabled"
					v-model="state.search_courses_enabled"
					@update:model-value="onSearchCoursesChange">
					{{ t('integration_moodle', 'Enable searching for courses') }}
				</NcFormBoxSwitch>
				<NcFormBoxSwitch v-if="connected && !state.search_disabled"
					v-model="state.search_modules_enabled"
					@update:model-value="onSearchModulesChange">
					{{ t('integration_moodle', 'Enable searching for course modules') }}
				</NcFormBoxSwitch>
				<NcFormBoxSwitch v-if="connected && !state.search_disabled"
					v-model="state.search_upcoming_enabled"
					@update:model-value="onSearchUpcomingChange">
					{{ t('integration_moodle', 'Enable searching for upcoming events') }}
				</NcFormBoxSwitch>
			</NcFormBox>
			<NcNoteCard v-if="connected && searchEnabled"
				type="info">
				{{ t('integration_moodle', 'Warning, everything you type in the search bar will be sent to your Moodle instance.') }}
			</NcNoteCard>
		</div>
	</div>
</template>

<script>
import AccountOutlineIcon from 'vue-material-design-icons/AccountOutline.vue'
import KeyOutlineIcon from 'vue-material-design-icons/KeyOutline.vue'
import OpenInNewIcon from 'vue-material-design-icons/OpenInNew.vue'
import CloseIcon from 'vue-material-design-icons/Close.vue'
import EarthIcon from 'vue-material-design-icons/Earth.vue'
import CheckIcon from 'vue-material-design-icons/Check.vue'

import MoodleIcon from './icons/MoodleIcon.vue'

import NcButton from '@nextcloud/vue/components/NcButton'
import NcNoteCard from '@nextcloud/vue/components/NcNoteCard'
import NcFormBox from '@nextcloud/vue/components/NcFormBox'
import NcFormBoxSwitch from '@nextcloud/vue/components/NcFormBoxSwitch'
import NcTextField from '@nextcloud/vue/components/NcTextField'
import NcLoadingIcon from '@nextcloud/vue/components/NcLoadingIcon'

import { loadState } from '@nextcloud/initial-state'
import { generateUrl } from '@nextcloud/router'
import axios from '@nextcloud/axios'
import { showSuccess, showError } from '@nextcloud/dialogs'
import { delay } from '../utils.js'

export default {
	name: 'PersonalSettings',

	components: {
		MoodleIcon,
		NcNoteCard,
		NcFormBox,
		NcFormBoxSwitch,
		NcButton,
		NcTextField,
		NcLoadingIcon,
		OpenInNewIcon,
		CloseIcon,
		EarthIcon,
		CheckIcon,
		KeyOutlineIcon,
		AccountOutlineIcon,
	},

	props: [],

	data() {
		return {
			state: loadState('integration_moodle', 'user-config'),
			loading: false,
			login: '',
			password: '',
		}
	},

	computed: {
		connected() {
			return !!this.state.token
				&& !!this.state.url
				&& !!this.state.user_name
		},
		searchEnabled() {
			return (this.state.search_courses_enabled || this.state.search_modules_enabled || this.state.search_upcoming_enabled) && !this.state.search_disabled
		},
	},

	mounted() {
		console.error(this.state)
	},

	methods: {
		onLogoutClick() {
			this.state.user_name = ''
			this.saveOptions({ user_name: '', token: '' })
		},
		onCheckSslChange() {
			this.saveOptions({ check_ssl: this.state.check_ssl ? '1' : '0' })
		},
		onSearchCoursesChange() {
			this.saveOptions({ search_courses_enabled: this.state.search_courses_enabled ? '1' : '0' })
		},
		onSearchModulesChange() {
			this.saveOptions({ search_modules_enabled: this.state.search_modules_enabled ? '1' : '0' })
		},
		onSearchUpcomingChange() {
			this.saveOptions({ search_upcoming_enabled: this.state.search_upcoming_enabled ? '1' : '0' })
		},
		onInput() {
			delay(() => {
				if (!this.state.url.startsWith('https://') && !this.state.url.startsWith('http://')) {
					this.state.url = 'https://' + this.state.url.replace(/^[a-zA-Z]*:\/\//, '')
				}
				this.saveOptions({ url: this.state.url })
			}, 2000)()
		},
		saveOptions(values) {
			const req = {
				values,
			}
			const url = generateUrl('/apps/integration_moodle/config')
			axios.put(url, req)
				.then((response) => {
					showSuccess(t('integration_moodle', 'Moodle options saved'))
				})
				.catch((error) => {
					showError(
						t('integration_moodle', 'Failed to save Moodle options')
						+ ': ' + error.response?.request?.responseText
					)
				})
				.then(() => {
				})
		},
		onValidate() {
			this.connecting = true
			const req = {
				login: this.login,
				password: this.password,
			}
			const url = generateUrl('/apps/integration_moodle/get-token')
			axios.post(url, req)
				.then((response) => {
					this.state.user_name = response.data.user_name
					this.password = ''
					showSuccess(t('integration_moodle', 'Successfully connected to Moodle!'))
				})
				.catch((error) => {
					let errorText = ''
					if (error.response?.request?.responseText) {
						const jsonError = JSON.parse(error.response.request.responseText)
						errorText = ': ' + jsonError.error
					}
					showError(
						t('integration_moodle', 'Failed to authenticate to Moodle')
						+ errorText
					)
				})
				.then(() => {
					this.connecting = false
				})
		},

	},
}
</script>

<style scoped lang="scss">
#moodle_prefs {
	h2 {
		display: flex;
		justify-content: start;
		gap: 8px;
	}
	#moodle-content {
		margin-left: 40px;
		display: flex;
		flex-direction: column;
		gap: 8px;
		max-width: 800px;

		#moodle-connect {
			margin-top: 8px;
		}

		.line {
			display: flex;
			align-items: center;

			> label {
				width: 300px;
				display: flex;
				align-items: center;
			}
		}
	}
}
</style>
