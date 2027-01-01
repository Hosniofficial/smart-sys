<template>
  <section class="space-y-6">
    <div
      class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs leading-6 text-amber-900"
    >
      إعدادات ETA مستقلة لكل منشأة. تُحفظ بيانات الدخول والشهادة مشفّرة، ولا تُعرض بعد الحفظ. لا تفعّل
      الإنتاج قبل اجتياز اختبارات PreProduction واعتماد الشهادة.
      <p v-if="!platformEnabled" class="mt-2 font-bold">
        مفتاح التشغيل العام ETA_ENABLED متوقف على الخادم؛ لن تُرسل المستندات حتى يفعّله مسؤول التشغيل.
      </p>
      <p v-if="!encryptionKeyConfigured" class="mt-2 font-bold">
        يلزم ضبط ETA_CONFIG_ENCRYPTION_KEY على الخادم قبل حفظ أي أسرار.
      </p>
    </div>

    <p
      v-if="errorMessage"
      class="rounded-lg border border-rose-200 bg-rose-50 p-3 text-xs font-bold text-rose-700"
    >
      {{ errorMessage }}
    </p>
    <p
      v-if="successMessage"
      class="rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-xs font-bold text-emerald-700"
    >
      {{ successMessage }}
    </p>

    <form
      class="space-y-6 rounded-xl border border-slate-200 bg-white p-6 shadow-sm"
      @submit.prevent="save"
    >
      <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h2 class="text-sm font-bold text-slate-900">ربط الممول مع ETA</h2>
          <p class="mt-1 text-[10px] text-slate-500">
            يُحفظ ملف الاعتماد والبيانات بشكل منفصل لكل Tenant.
          </p>
        </div>
        <label
          class="flex items-center gap-3 rounded-lg border border-slate-200 px-4 py-2 text-xs font-bold"
        >
          تفعيل لهذه المنشأة
          <input v-model="form.enabled" type="checkbox" class="ios-toggle" />
        </label>
      </div>

      <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <label class="space-y-1.5">
          <span class="metadata-label">بيئة ETA</span>
          <select v-model="form.environment" class="filter-input-v2 h-10" required>
            <option value="preproduction">PreProduction</option>
            <option value="production">Production</option>
          </select>
        </label>
        <label class="space-y-1.5">
          <span class="metadata-label">Client ID</span>
          <input v-model.trim="form.client_id" class="filter-input-v2 h-10 font-mono" required />
        </label>
        <label class="space-y-1.5">
          <span class="metadata-label">Client Secret (اتركه فارغًا للاحتفاظ بالمحفوظ)</span>
          <input
            v-model="clientSecretInput"
            type="password"
            autocomplete="new-password"
            class="filter-input-v2 h-10"
          />
        </label>
        <label class="space-y-1.5">
          <span class="metadata-label">رقم التسجيل الضريبي للممول</span>
          <input
            v-model.trim="form.registration_number"
            class="filter-input-v2 h-10 font-mono"
            required
          />
        </label>
        <label class="space-y-1.5">
          <span class="metadata-label">الاسم المسجل لدى ETA</span>
          <input v-model.trim="form.registration_name" class="filter-input-v2 h-10" required />
        </label>
        <label class="space-y-1.5">
          <span class="metadata-label">رمز نشاط الممول</span>
          <input
            v-model.trim="form.activity_code"
            class="filter-input-v2 h-10 font-mono"
            required
          />
        </label>
        <label class="space-y-1.5">
          <span class="metadata-label">رقم التسجيل عند العمل كوسيط (اختياري)</span>
          <input v-model.trim="form.on_behalf_of" class="filter-input-v2 h-10 font-mono" />
        </label>
        <label class="space-y-1.5">
          <span class="metadata-label">حد ETA لبيانات الشخص الطبيعي</span>
          <input
            v-model.number="form.person_receiver_min_amount"
            type="number"
            min="0.01"
            step="0.01"
            class="filter-input-v2 h-10"
            required
          />
          <span class="block text-[10px] text-slate-500"
            >أدخل الحد المأخوذ من ملف/إعداد ETA الرسمي، ولا تستخدم قيمة تقديرية.</span
          >
        </label>
      </div>

      <fieldset class="space-y-4 rounded-lg border border-slate-200 p-4">
        <legend class="px-2 text-xs font-bold text-slate-700">عنوان فرع الممول المسجل</legend>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
          <label class="space-y-1.5">
            <span class="metadata-label">المحافظة</span>
            <input v-model.trim="form.address.governate" class="filter-input-v2 h-10" required />
          </label>
          <label class="space-y-1.5">
            <span class="metadata-label">المنطقة / المدينة</span>
            <input v-model.trim="form.address.region_city" class="filter-input-v2 h-10" required />
          </label>
          <label class="space-y-1.5">
            <span class="metadata-label">الشارع</span>
            <input v-model.trim="form.address.street" class="filter-input-v2 h-10" required />
          </label>
          <label class="space-y-1.5">
            <span class="metadata-label">رقم المبنى</span>
            <input
              v-model.trim="form.address.building_number"
              class="filter-input-v2 h-10"
              required
            />
          </label>
          <label class="space-y-1.5">
            <span class="metadata-label">الرمز البريدي (اختياري)</span>
            <input v-model.trim="form.address.postal_code" class="filter-input-v2 h-10" />
          </label>
        </div>
      </fieldset>

      <fieldset class="space-y-4 rounded-lg border border-slate-200 p-4">
        <legend class="px-2 text-xs font-bold text-slate-700">شهادة eSeal</legend>
        <p class="text-[10px] text-slate-500">
          ارفع ملف PFX/P12؛ سيُشفّر قبل التخزين. الحد الأقصى 4MB.
          <span v-if="certificateConfigured"
            >شهادة محفوظة حاليًا؛ اترك الملف فارغًا للاحتفاظ بها.</span
          >
        </p>
        <input
          ref="certificateInput"
          type="file"
          accept=".pfx,.p12,application/x-pkcs12"
          class="filter-input-v2 h-auto py-2"
          @change="onCertificateSelected"
        />
        <label class="block max-w-xl space-y-1.5">
          <span class="metadata-label">كلمة مرور الشهادة</span>
          <input
            v-model="certificatePasswordInput"
            type="password"
            autocomplete="new-password"
            class="filter-input-v2 h-10"
          />
          <span class="block text-[10px] text-slate-500"
            >عند رفع ملف جديد، اكتب كلمة مروره. لا تُعرض كلمة المرور المحفوظة.</span
          >
        </label>
      </fieldset>

      <button
        type="submit"
        :disabled="isLoading || isSaving || !encryptionKeyConfigured"
        class="inline-flex h-10 items-center gap-2 rounded-md bg-blue-600 px-5 text-xs font-bold text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50"
      >
        <i :class="isSaving ? 'fas fa-spinner fa-spin' : 'fas fa-save'"></i>
        {{ isSaving ? 'جارٍ حفظ إعدادات ETA...' : 'حفظ إعدادات ETA' }}
      </button>
    </form>
  </section>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { settingsService } from '@/services/settings'

const isLoading = ref(false)
const isSaving = ref(false)
const errorMessage = ref('')
const successMessage = ref('')
const platformEnabled = ref(false)
const encryptionKeyConfigured = ref(false)
const certificateConfigured = ref(false)
const certificateInput = ref(null)
const certificateFile = ref(null)
const clientSecretInput = ref('')
const certificatePasswordInput = ref('')
const form = reactive({
  enabled: false,
  environment: 'preproduction',
  client_id: '',
  registration_number: '',
  registration_name: '',
  activity_code: '',
  on_behalf_of: '',
  person_receiver_min_amount: null,
  address: {
    country: 'EG',
    governate: '',
    region_city: '',
    street: '',
    building_number: '',
    postal_code: '',
  },
})

const responsePayload = (response) => response?.data?.data ?? response?.data ?? {}

const load = async () => {
  isLoading.value = true
  errorMessage.value = ''
  try {
    const result = responsePayload(await settingsService.getEtaConfig())
    platformEnabled.value = result.platform_enabled === true
    encryptionKeyConfigured.value = result.encryption_key_configured === true
    const config = result.configuration
    if (!config) return
    form.enabled = config.enabled === true
    form.environment = config.environment || 'preproduction'
    form.client_id = config.client_id || ''
    form.registration_number = config.registration_number || ''
    form.registration_name = config.registration_name || ''
    form.activity_code = config.activity_code || ''
    form.on_behalf_of = config.on_behalf_of || ''
    form.person_receiver_min_amount = config.person_receiver_min_amount
    Object.assign(form.address, config.address || {})
    certificateConfigured.value = config.certificate_configured === true
  } catch (error) {
    errorMessage.value =
      error?.response?.data?.message || error?.response?.data?.error || 'تعذر تحميل إعدادات ETA.'
  } finally {
    isLoading.value = false
  }
}

const onCertificateSelected = (event) => {
  certificateFile.value = event.target.files?.[0] || null
  if (certificateFile.value && certificateFile.value.size > 4 * 1024 * 1024) {
    errorMessage.value = 'حجم ملف الشهادة يتجاوز 4 ميجابايت.'
    certificateFile.value = null
    event.target.value = ''
  } else {
    errorMessage.value = ''
  }
}

const fileAsBase64 = (file) =>
  new Promise((resolve, reject) => {
    const reader = new FileReader()
    reader.onload = () => resolve(String(reader.result || '').split(',')[1] || '')
    reader.onerror = () => reject(new Error('تعذر قراءة ملف الشهادة.'))
    reader.readAsDataURL(file)
  })

const save = async () => {
  isSaving.value = true
  errorMessage.value = ''
  successMessage.value = ''
  try {
    const payload = {
      ...form,
      enabled: form.enabled,
      address: { ...form.address },
    }
    if (clientSecretInput.value !== '') payload.client_secret = clientSecretInput.value
    if (certificateFile.value) {
      payload.certificate_p12_base64 = await fileAsBase64(certificateFile.value)
      payload.certificate_password = certificatePasswordInput.value
    } else if (certificatePasswordInput.value !== '') {
      payload.certificate_password = certificatePasswordInput.value
    }

    const result = responsePayload(await settingsService.updateEtaConfig(payload))
    platformEnabled.value = result.platform_enabled === true
    encryptionKeyConfigured.value = result.encryption_key_configured === true
    certificateConfigured.value = result.configuration?.certificate_configured === true
    clientSecretInput.value = ''
    certificatePasswordInput.value = ''
    certificateFile.value = null
    if (certificateInput.value) certificateInput.value.value = ''
    successMessage.value = 'تم حفظ إعدادات ETA المشفرة لهذه المنشأة.'
  } catch (error) {
    errorMessage.value =
      error?.response?.data?.message ||
      error?.response?.data?.error ||
      error?.message ||
      'تعذر حفظ إعدادات ETA.'
  } finally {
    isSaving.value = false
  }
}

onMounted(load)
</script>
