import { isSettingEnabled } from './validators/settings.js'

export async function fetchSetupCompletion(getStatus) {
  try {
    const response = await getStatus()
    const setupData = response?.data?.data || {}
    const setupTenant = setupData.tenant || setupData
    const completionFlag = setupTenant.isSetupComplete ?? setupTenant.is_setup_complete

    if (completionFlag === null || completionFlag === undefined) {
      return { state: 'unknown' }
    }

    return {
      state: isSettingEnabled(completionFlag) ? 'complete' : 'incomplete',
    }
  } catch (error) {
    return { state: 'unavailable', error }
  }
}
