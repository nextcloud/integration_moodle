<template>
	<div id="moodle_prefs" class="section">
		<h2>
			<MoodleIcon class="icon" />
			{{ t('integration_moodle', 'Moodle integration') }}
		</h2>
		<div id="moodle-content">
			<NcFormBox>
				<NcFormBoxSwitch
					v-model="state.search_disabled"
					@update:model-value="onCheckSearchChange">
					{{ t('integration_moodle', 'Disable search for all users') }}
				</NcFormBoxSwitch>
			</NcFormBox>
		</div>
	</div>
</template>

<script>

import MoodleIcon from './icons/MoodleIcon.vue'

import NcFormBox from '@nextcloud/vue/components/NcFormBox'
import NcFormBoxSwitch from '@nextcloud/vue/components/NcFormBoxSwitch'

import { loadState } from '@nextcloud/initial-state'
import { generateUrl } from '@nextcloud/router'
import axios from '@nextcloud/axios'
import { showSuccess, showError } from '@nextcloud/dialogs'

export default {
	name: 'AdminSettings',

	components: {
		MoodleIcon,
		NcFormBox,
		NcFormBoxSwitch,
	},

	props: [],

	data() {
		return {
			state: loadState('integration_moodle', 'admin-config'),
		}
	},

	watch: {
	},

	mounted() {
		console.error(this.state)
	},

	methods: {
		onCheckSearchChange() {
			this.saveOptions({ search_disabled: this.state.search_disabled ? '1' : '0' })
		},
		saveOptions(values) {
			const req = {
				values,
			}
			const url = generateUrl('/apps/integration_moodle/admin-config')
			axios.put(url, req)
				.then((response) => {
					showSuccess(t('integration_moodle', 'Moodle admin options saved'))
				})
				.catch((error) => {
					showError(
						t('integration_moodle', 'Failed to save Moodle admin options')
						+ ': ' + (error.response?.request?.responseText ?? ''),
					)
					console.debug(error)
				})
				.then(() => {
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
