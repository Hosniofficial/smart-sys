import apiClient from '@/config/axios'

export const setupService = {
  save(setupData) {
    return apiClient.post('/setup/save', setupData)
  },

  getStatus() {
    return apiClient.get('/setup/status')
  },

  previewOpeningBalance(items) {
    return apiClient.post('/setup/opening-balance/preview', { items })
  },

  commitOpeningBalance(items, options = {}) {
    return apiClient.post('/setup/opening-balance/commit', { items, ...options })
  },
}

export default setupService
