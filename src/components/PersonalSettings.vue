<template>
	<div id="mastodon_prefs" class="section">
		<h2>
			<MastodonIcon :size="20" class="icon" />
			{{ t('integration_mastodon', 'Mastodon integration') }}
		</h2>
		<div id="mastodon-content">
			<NcFormBoxSwitch
				:model-value="state.navigation_enabled"
				@update:model-value="onCheckboxChanged($event, 'navigation_enabled')">
				{{ t('integration_mastodon', 'Enable navigation link') }}
			</NcFormBoxSwitch>
			<NcTextField
				v-model="state.url"
				:label="t('integration_mastodon', 'Mastodon instance address')"
				:readonly="connected === true"
				placeholder="https://example.social"
				@update:model-value="onInput">
				<template #icon>
					<EarthIcon :size="20" />
				</template>
			</NcTextField>
			<p class="settings-hint">
				{{ t('integration_mastodon', 'Use the instance root URL, not your profile URL (for example https://mastodon.social, not https://mastodon.social/@username).') }}
			</p>
			<p v-if="instanceUrlError" class="settings-hint instance-url-error">
				{{ instanceUrlError }}
			</p>
			<NcButton v-if="!connected"
				id="mastodon-oauth"
				:disabled="loading === true || !state.url || instanceUrlError !== ''"
				:class="{ loading }"
				@click="onConnectClick">
				<template #icon>
					<OpenInNewIcon :size="20" />
				</template>
				{{ t('integration_mastodon', 'Connect to Mastodon') }}
			</NcButton>
			<div v-if="connected" class="line">
				<label class="mastodon-connected">
					<CheckIcon :size="20" class="icon" />
					{{ t('integration_mastodon', 'Connected as {user}', { user: state.user_name }) }}
				</label>
				<NcButton @click="onLogoutClick">
					<template #icon>
						<CloseIcon :size="20" />
					</template>
					{{ t('integration_mastodon', 'Disconnect from Mastodon') }}
				</NcButton>
			</div>
			<div v-if="connected" class="connected-settings">
				<NcFormBox>
					<NcFormBoxSwitch
						:model-value="state.search_statuses_enabled"
						@update:model-value="onCheckboxChanged($event, 'search_statuses_enabled')">
						{{ t('integration_mastodon', 'Enable statuses search') }}
					</NcFormBoxSwitch>
					<NcFormBoxSwitch
						:model-value="state.search_accounts_enabled"
						@update:model-value="onCheckboxChanged($event, 'search_accounts_enabled')">
						{{ t('integration_mastodon', 'Enable accounts search') }}
					</NcFormBoxSwitch>
					<NcFormBoxSwitch
						:model-value="state.search_hashtags_enabled"
						@update:model-value="onCheckboxChanged($event, 'search_hashtags_enabled')">
						{{ t('integration_mastodon', 'Enable hashtags search') }}
					</NcFormBoxSwitch>
				</NcFormBox>
			</div>
		</div>
	</div>
</template>

<script>
import OpenInNewIcon from 'vue-material-design-icons/OpenInNew.vue'
import CheckIcon from 'vue-material-design-icons/Check.vue'
import CloseIcon from 'vue-material-design-icons/Close.vue'
import EarthIcon from 'vue-material-design-icons/Earth.vue'

import MastodonIcon from './icons/MastodonIcon.vue'

import NcButton from '@nextcloud/vue/components/NcButton'
import NcFormBoxSwitch from '@nextcloud/vue/components/NcFormBoxSwitch'
import NcFormBox from '@nextcloud/vue/components/NcFormBox'
import NcTextField from '@nextcloud/vue/components/NcInputField'

import { loadState } from '@nextcloud/initial-state'
import { generateUrl } from '@nextcloud/router'
import axios from '@nextcloud/axios'
import { showSuccess, showError } from '@nextcloud/dialogs'
import '@nextcloud/dialogs/style.css'
import { confirmPassword } from '@nextcloud/password-confirmation'

import { delay, mastodonInstanceUrlError, oauthConnect } from '../utils.js'

export default {
	name: 'PersonalSettings',

	components: {
		NcTextField,
		NcFormBoxSwitch,
		NcFormBox,
		MastodonIcon,
		NcButton,
		CloseIcon,
		CheckIcon,
		OpenInNewIcon,
		EarthIcon,
	},

	props: [],

	data() {
		return {
			state: loadState('integration_mastodon', 'user-config'),
			loading: false,
			redirect_uri: window.location.protocol + '//' + window.location.host + generateUrl('/apps/integration_mastodon/oauth-redirect'),
		}
	},

	computed: {
		connected() {
			return this.state.url && this.state.url !== ''
				&& this.state.token && this.state.token !== ''
				&& this.state.user_name && this.state.user_name !== ''
		},
		instanceUrlError() {
			const error = mastodonInstanceUrlError(this.state.url)
			return error === '' ? '' : t('integration_mastodon', error)
		},
	},

	mounted() {
		const paramString = window.location.search.slice(1)
		// eslint-disable-next-line
		const urlParams = new URLSearchParams(paramString)
		const mToken = urlParams.get('mastodonToken')
		if (mToken === 'success') {
			showSuccess(t('integration_mastodon', 'Successfully connected to Mastodon!'))
		} else if (mToken === 'error') {
			showError(t('integration_mastodon', 'Mastodon OAuth access token could not be obtained:') + ' ' + urlParams.get('message'))
		}
	},

	methods: {
		onLogoutClick() {
			this.state.token = ''
			this.saveOptions({ token: this.state.token })
		},
		onInput() {
			if (this.instanceUrlError !== '') {
				this.loading = false
				return
			}
			this.loading = true
			delay(() => {
				this.saveOptions({ url: this.state.url })
			}, 2000)()
		},
		onCheckboxChanged(newValue, key) {
			this.state[key] = newValue
			this.saveOptions({ [key]: this.state[key] ? '1' : '0' }, false)
		},
		async saveOptions(values, sensitive = true) {
			if (sensitive) {
				await confirmPassword()
			}
			const req = {
				values,
			}
			const url = sensitive
				? generateUrl('/apps/integration_mastodon/sensitive-config')
				: generateUrl('/apps/integration_mastodon/config')
			axios.put(url, req)
				.then((response) => {
					showSuccess(t('integration_mastodon', 'Mastodon options saved'))
					if (response.data.user_name !== undefined) {
						this.state.user_name = response.data.user_name
						if (response.data.user_name === '') {
							showError(t('integration_mastodon', 'Incorrect access token'))
						}
					}
				})
				.catch((error) => {
					showError(t('integration_mastodon', 'Failed to save Mastodon options')
						+ ': ' + error.response?.request?.responseText)
				})
				.then(() => {
					this.loading = false
				})
		},
		onConnectClick() {
			if (this.instanceUrlError !== '') {
				showError(this.instanceUrlError)
				return
			}
			if (this.state.use_popup) {
				oauthConnect(this.state.url, null, true)
					.then((data) => {
						this.state.token = 'dummyToken'
						this.state.user_name = data.userName
						this.state.user_displayname = data.userDisplayName
					})
			} else {
				oauthConnect(this.state.url, 'settings')
			}
		},
	},
}
</script>

<style scoped lang="scss">
#mastodon_prefs {
	#mastodon-content {
		margin-left: 40px;
		display: flex;
		flex-direction: column;
		gap: 8px;
		max-width: 800px;
	}

	h2 {
		display: flex;
		justify-content: start;
		gap: 8px;
	}

	.line {
		display: flex;
		gap: 8px;
		align-items: center;
		.mastodon-connected {
			display: flex;
			gap: 8px;
			align-items: center;
		}
	}

	.instance-url-error {
		color: var(--color-error);
	}
}
</style>
