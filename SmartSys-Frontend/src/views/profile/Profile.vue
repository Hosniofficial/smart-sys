<template>
  <div
    class="min-h-screen bg-[#fafafa] text-slate-900 font-sans antialiased selection:bg-blue-100"
    dir="rtl"
  >
    <PageLoadingBar :active="profileLoading || passwordLoading" />

    <div class="max-w-[1600px] mx-auto p-6 lg:p-10 space-y-8">
      <PageHeader
        :breadcrumb="breadcrumb"
        title="الملف الشخصي"
        description="إدارة بياناتك الشخصية ومعلومات الحساب."
        :branches="[]"
      />

      <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
          <div class="flex items-center gap-4">
            <div
              class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-blue-50 text-lg font-bold text-blue-700"
            >
              {{ userInitials }}
            </div>
            <div class="min-w-0">
              <h2 class="truncate text-lg font-semibold text-slate-900">
                {{ profileForm.name || authUser?.name || 'مستخدم النظام' }}
              </h2>
            </div>
          </div>

          <dl
            class="grid grid-cols-1 gap-3 border-t border-slate-100 pt-4 text-sm sm:grid-cols-2 sm:border-r sm:border-t-0 sm:pr-6 sm:pt-0"
          >
            <div>
              <dt class="text-slate-500">اسم المستخدم</dt>
              <dd class="mt-1 font-medium text-slate-800">
                {{ authUser?.username || 'غير محدد' }}
              </dd>
            </div>
            <div>
              <dt class="text-slate-500">رقم الحساب</dt>
              <dd class="mt-1 font-medium text-slate-800">#{{ authUser?.id || '—' }}</dd>
            </div>
          </dl>
        </div>
      </section>

      <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-2">
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 space-y-5">
          <div class="flex items-center gap-3 pb-4 border-b border-slate-100">
            <div
              class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-xs"
            >
              <i class="fas fa-user-gear"></i>
            </div>
            <div>
              <h2 class="text-base font-semibold text-slate-900">المعلومات الشخصية</h2>
              <p class="mt-1 text-sm text-slate-500">الاسم وبيانات التواصل</p>
            </div>
          </div>

          <form @submit.prevent="updateProfile" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div class="space-y-1.5">
                <label class="text-sm font-medium text-slate-700">
                  الاسم الكامل <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                  <input
                    v-model.trim="profileForm.name"
                    type="text"
                    class="filter-input"
                    placeholder="أدخل اسمك الكامل"
                    autocomplete="name"
                  />
                  <i
                    class="fas fa-signature absolute right-3 top-1/2 -translate-y-1/2 text-slate-300 text-[10px]"
                  ></i>
                </div>
              </div>

              <div class="space-y-1.5">
                <label class="text-sm font-medium text-slate-700">البريد الإلكتروني</label>
                <div class="relative">
                  <input
                    v-model.trim="profileForm.email"
                    type="email"
                    class="filter-input font-mono"
                    placeholder="example@mail.com"
                    autocomplete="email"
                  />
                  <i
                    class="fas fa-envelope absolute right-3 top-1/2 -translate-y-1/2 text-slate-300 text-[10px]"
                  ></i>
                </div>
              </div>

              <div class="md:col-span-2 space-y-1.5">
                <label class="text-sm font-medium text-slate-700">رقم الهاتف</label>
                <div class="relative">
                  <input
                    v-model.trim="profileForm.phone"
                    type="text"
                    class="filter-input font-mono"
                    placeholder="01XXXXXXXXX"
                    autocomplete="tel"
                  />
                  <i
                    class="fas fa-phone absolute right-3 top-1/2 -translate-y-1/2 text-slate-300 text-[10px]"
                  ></i>
                </div>
              </div>
            </div>

            <div
              class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-4 border-t border-slate-50"
            >
              <LoadingButton
                type="submit"
                text="حفظ التعديلات"
                loadingText="جارٍ الحفظ..."
                icon="fas fa-save"
                :isLoading="profileLoading"
                class="h-9 rounded-md px-6 text-xs shadow-sm"
              />

              <div
                v-if="profileMessage"
                :class="[
                  profileMessageType === 'success'
                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                    : 'bg-rose-50 text-rose-700 border-rose-200',
                ]"
                class="px-3 py-2 rounded-md text-sm font-medium border inline-flex items-center gap-2"
              >
                <i
                  :class="
                    profileMessageType === 'success'
                      ? 'fas fa-check-circle'
                      : 'fas fa-triangle-exclamation'
                  "
                ></i>
                <span>{{ profileMessage }}</span>
              </div>
            </div>
          </form>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 space-y-5">
          <div class="flex items-center gap-3 pb-4 border-b border-slate-100">
            <div
              class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center text-xs"
            >
              <i class="fas fa-lock"></i>
            </div>
            <div>
              <h2 class="text-base font-semibold text-slate-900">تغيير كلمة المرور</h2>
              <p class="mt-1 text-sm text-slate-500">
                أدخل كلمة المرور الحالية ثم اختر كلمة مرور جديدة.
              </p>
            </div>
          </div>

          <form @submit.prevent="changePassword" class="space-y-4">
            <input
              type="text"
              :value="authUser?.username"
              autocomplete="username"
              class="hidden"
              readonly
            />

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div class="md:col-span-2 space-y-1.5">
                <label class="text-sm font-medium text-slate-700">
                  كلمة المرور الحالية <span class="text-rose-500">*</span>
                </label>
                <div class="relative">
                  <input
                    v-model="passwordForm.currentPassword"
                    type="password"
                    class="filter-input font-mono"
                    autocomplete="current-password"
                  />
                  <i
                    class="fas fa-key absolute right-3 top-1/2 -translate-y-1/2 text-slate-300 text-[10px]"
                  ></i>
                </div>
              </div>

              <div class="space-y-1.5">
                <label class="text-sm font-medium text-slate-700">كلمة المرور الجديدة</label>
                <div class="relative">
                  <input
                    v-model="passwordForm.newPassword"
                    type="password"
                    class="filter-input font-mono"
                    autocomplete="new-password"
                  />
                  <i
                    class="fas fa-lock absolute right-3 top-1/2 -translate-y-1/2 text-slate-300 text-[10px]"
                  ></i>
                </div>
              </div>

              <div class="space-y-1.5">
                <label class="text-sm font-medium text-slate-700">تأكيد كلمة المرور</label>
                <div class="relative">
                  <input
                    v-model="passwordForm.confirmPassword"
                    type="password"
                    class="filter-input font-mono"
                    autocomplete="new-password"
                  />
                  <i
                    class="fas fa-lock-open absolute right-3 top-1/2 -translate-y-1/2 text-slate-300 text-[10px]"
                  ></i>
                </div>
              </div>
            </div>

            <div
              class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-4 border-t border-slate-50"
            >
              <LoadingButton
                type="submit"
                text="تحديث كلمة المرور"
                loadingText="جارٍ التحديث..."
                icon="fas fa-key"
                :isLoading="passwordLoading"
                class="h-9 rounded-md px-6 text-xs shadow-sm"
              />

              <div
                v-if="passwordMessage"
                :class="[
                  passwordMessageType === 'success'
                    ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                    : 'bg-rose-50 text-rose-700 border-rose-200',
                ]"
                class="px-3 py-2 rounded-md text-sm font-medium border inline-flex items-center gap-2"
              >
                <i
                  :class="
                    passwordMessageType === 'success'
                      ? 'fas fa-check-circle'
                      : 'fas fa-triangle-exclamation'
                  "
                ></i>
                <span>{{ passwordMessage }}</span>
              </div>
            </div>
          </form>
        </section>

        <div
          class="xl:col-span-2 rounded-lg border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600"
        >
          <i class="fas fa-circle-info ml-2 text-slate-400" aria-hidden="true"></i>
          قد يطلب منك النظام تسجيل الدخول مرة أخرى بعد تغيير البريد الإلكتروني.
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth/authStore'
import { useUserStore } from '@/stores/user/userStore'
import LoadingButton from '@/components/ui/LoadingButton.vue'
import PageHeader from '@/components/PageHeader.vue'

const authStore = useAuthStore()
const userStore = useUserStore()
const breadcrumb = {
  parent: { label: 'الرئيسية', path: '/dashboard' },
  current: 'الملف الشخصي',
}

const profileLoading = ref(false)
const profileMessage = ref('')
const profileMessageType = ref('success')

const passwordLoading = ref(false)
const passwordMessage = ref('')
const passwordMessageType = ref('success')

const profileForm = reactive({ name: '', email: '', phone: '' })
const passwordForm = reactive({ currentPassword: '', newPassword: '', confirmPassword: '' })

const authUser = computed(() => {
  const fromPinia = authStore?.user || null
  if (fromPinia) return fromPinia
  try {
    const raw = localStorage.getItem('user')
    return raw ? JSON.parse(raw) : null
  } catch (e) {
    return null
  }
})

const userInitials = computed(() => {
  const name = (profileForm.name || authUser.value?.name || authUser.value?.username || '').trim()
  if (!name) return 'U'
  const parts = name.split(' ').filter(Boolean)
  const a = parts[0]?.[0] || ''
  const b = parts[1]?.[0] || ''
  return (a + b).toUpperCase() || (name[0] ? name[0].toUpperCase() : 'U')
})

async function fetchMe() {
  try {
    const me = await userStore.fetchCurrentUserProfile()
    if (!me) return
    profileForm.name = me?.name || profileForm.name
    profileForm.email = me?.email || ''
    profileForm.phone = me?.phone || ''
    const merged = { ...(authStore?.user || authUser.value || {}), ...me }
    localStorage.setItem('user', JSON.stringify(merged))
    if (authStore) authStore.user = merged
  } catch (e) {
    /* ignore */
  }
}

async function updateProfile() {
  profileMessage.value = ''
  profileMessageType.value = 'success'
  if (!profileForm.name) {
    profileMessageType.value = 'error'
    profileMessage.value = 'الاسم الكامل حقل مطلوب'
    return
  }
  profileLoading.value = true
  try {
    const res = await userStore.updateCurrentUserProfile({
      name: profileForm.name,
      email: profileForm.email,
      phone: profileForm.phone,
    })
    profileMessage.value = res?.message || 'تم تحديث البيانات بنجاح'
    if (res?.data) {
      const merged = { ...(authUser.value || {}), ...res.data }
      localStorage.setItem('user', JSON.stringify(merged))
      if (authStore) authStore.user = merged
    }
  } catch (e) {
    profileMessageType.value = 'error'
    profileMessage.value = e?.response?.data?.message || 'فشل التحديث'
  } finally {
    profileLoading.value = false
  }
}

async function changePassword() {
  passwordMessage.value = ''
  passwordMessageType.value = 'success'
  if (!passwordForm.currentPassword || !passwordForm.newPassword) {
    passwordMessageType.value = 'error'
    passwordMessage.value = 'يرجى إدخال كلمات المرور'
    return
  }
  if (passwordForm.newPassword !== passwordForm.confirmPassword) {
    passwordMessageType.value = 'error'
    passwordMessage.value = 'كلمتا المرور غير متطابقتين'
    return
  }
  passwordLoading.value = true
  try {
    const res = await userStore.changeCurrentUserPassword({
      currentPassword: passwordForm.currentPassword,
      newPassword: passwordForm.newPassword,
    })
    const accessToken = res?.data?.accessToken
    if (!accessToken) {
      authStore.clearAuthData()
      passwordMessageType.value = 'error'
      passwordMessage.value =
        'تم تغيير كلمة المرور، لكن تعذر تحديث الجلسة. يرجى تسجيل الدخول مجددًا.'
      window.setTimeout(() => window.location.replace('/'), 1500)
      return
    }

    authStore.setAuthData(authUser.value, accessToken)
    passwordMessage.value = res?.message || 'تم تغيير كلمة المرور'
    passwordForm.currentPassword = ''
    passwordForm.newPassword = ''
    passwordForm.confirmPassword = ''
  } catch (e) {
    passwordMessageType.value = 'error'
    passwordMessage.value = e?.response?.data?.message || 'فشل تغيير كلمة المرور'
  } finally {
    passwordLoading.value = false
  }
}

onMounted(() => {
  const u = authUser.value
  profileForm.name = u?.name || ''
  profileForm.email = u?.email || ''
  profileForm.phone = u?.phone || ''
  fetchMe()
})
</script>

<style scoped>
.filter-input {
  @apply h-9 w-full rounded-md border border-slate-200 bg-white pr-9 pl-4 text-xs font-bold text-slate-700 outline-none transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-500/10;
}
</style>
