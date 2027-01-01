import { ref } from 'vue'
import { SessionsService } from '@/services/sessions'
import { useAuthStore } from '@/stores/auth/authStore'
import { settingsService } from '@/services/settings'
import { getDeviceIdentity } from '@/utils'
import AlertService from '@/services/AlertService'

/**
 * Cashier Session Guard
 * Ensures there is an open cashier session for a given branch before proceeding with cash actions.
 * Usage:
 *   const { ensureOpenSession, currentSession, loading, error } = useCashierSessionGuard();
 *   const ok = await ensureOpenSession(branchId, { autoOpen: true, opening_cash_amount: 0 });
 *   if (!ok) return; // block action
 */
export function useCashierSessionGuard() {
  const currentSession = ref(null)
  const loading = ref(false)
  const error = ref(null)
  const authStore = useAuthStore()
  const sessionsEnabled = ref(false)
  const enforceSessionForMe = ref(false)
  let policyLoaded = false

  const loadSettingsOnce = (() => {
    let done = false
    return async () => {
      if (done) return
      try {
        const { data } = await settingsService.getCashSessionPolicy()
        if (data?.status !== 'success' || !data.data) {
          throw new Error(data?.message || 'تعذر تحميل سياسة جلسات الكاشير.')
        }
        sessionsEnabled.value = Boolean(data.data.sessionsEnabled)
        enforceSessionForMe.value = Boolean(data.data.enforceForCurrentUser)
        policyLoaded = true
      } catch (e) {
        error.value = e?.response?.data?.message || e?.message || 'تعذر تحميل سياسة جلسات الكاشير.'
      } finally {
        done = true
      }
    }
  })()

  const ensureOpenSession = async (
    branchId,
    {
      autoOpen = true,
      openingCashAmount: opening_cash_amount = 0,
      prompt = true,
      sessionType: session_type = 'manual',
    } = {},
  ) => {
    error.value = null
    await loadSettingsOnce()
    if (!policyLoaded) {
      error.value = error.value || 'تعذر تحميل سياسة جلسات الكاشير.'
      return false
    }
    if (!sessionsEnabled.value) return true
    const cashierId = authStore?.user?.id || null
    if (!branchId && enforceSessionForMe.value) {
      error.value = 'الرجاء اختيار المخزن أولاً'
      return false
    }

    loading.value = true
    try {
      // Check current session
      // - Enforced roles: scoped by branch
      // - Non-enforced roles: always check global session for this cashier (no branch filter)
      const isEnforced = enforceSessionForMe.value
      const { deviceId: device_id } = getDeviceIdentity()
      currentSession.value = await SessionsService.getCurrent(
        isEnforced ? (branchId ?? undefined) : undefined,
        isEnforced ? undefined : cashierId,
        device_id,
      )
      if (currentSession.value) return true

      // Ask and open if allowed
      if (!autoOpen) return false
      // For non-enforced roles, do not prompt at all (even if a branch is selected)
      const shouldPrompt = enforceSessionForMe.value ? prompt : false
      if (shouldPrompt) {
        const msg =
          !branchId && !enforceSessionForMe.value
            ? 'لا توجد جلسة كاشير مفتوحة. هل تريد فتح جلسة الآن (بدون تحديد مخزن)؟'
            : 'لا توجد جلسة كاشير مفتوحة لهذا المخزن. هل تريد فتح جلسة الآن؟'
        const ok = await AlertService.confirm(msg, 'جلسة الكاشير', {
          confirmText: 'فتح الجلسة',
          cancelText: 'إلغاء',
        })
        if (!ok) return false
      }

      const { deviceId: devId, deviceName: device_name } = getDeviceIdentity()
      const opened = await SessionsService.openSession({
        // For non-enforced roles, open a global session (omit branch completely)
        branchId: enforceSessionForMe.value ? branchId : undefined,
        openingCashAmount: opening_cash_amount,
        sessionType: session_type,
        deviceId: devId,
        deviceName: device_name,
      })
      currentSession.value = opened
      return !!opened
    } catch (e) {
      error.value =
        e?.response?.data?.message || e?.message || 'حدث خطأ أثناء التحقق من جلسة الكاشير'
      return false
    } finally {
      loading.value = false
    }
  }

  return { ensureOpenSession, currentSession, loading, error }
}

export default useCashierSessionGuard

/**
 * useSessionExemption
 * Frontend mirror of backend exemption logic to skip cashier-session enforcement for privileged users.
 * Exempt if:
 *  - the user is a platform super-admin, or a privileged user within a tenant
 *  - settings contain cashier_session_exempt_users including my user id
 *  - settings contain cashier_session_exempt_roles including my role name/slug
 */
export function useSessionExemption() {
  const authStore = useAuthStore()
  const isExempt = ref(false)
  const loading = ref(false)
  const error = ref(null)

  const hasPrivilegedRole = () => {
    const role = String(authStore?.user?.role || '').toLowerCase()
    if (authStore.isSuperAdmin || authStore.isAdmin) return true
    return Number(authStore?.user?.tenantId) > 0 && role === 'manager'
  }

  const loadOnce = (() => {
    let done = false
    return async () => {
      if (done) return
      loading.value = true
      error.value = null
      try {
        // Fast-path: privileged role
        if (hasPrivilegedRole()) {
          isExempt.value = true
          done = true
          return
        }
        const { data } = await settingsService.getCashSessionPolicy()
        if (data?.status !== 'success' || !data.data) {
          throw new Error(data?.message || 'تعذر تحميل سياسة جلسات الكاشير.')
        }
        isExempt.value = Boolean(data.data.currentUserExempt)
      } catch (e) {
        error.value = e?.message || 'فشل تحميل إعدادات الإعفاء'
        isExempt.value = false
      } finally {
        loading.value = false
        done = true
      }
    }
  })()

  // public API
  return { isExempt, loading, error, ensureLoaded: loadOnce }
}
