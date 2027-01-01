<template>
  <div
    class="min-h-screen bg-[#fafafa] text-slate-900 font-sans antialiased selection:bg-blue-100"
    dir="rtl"
  >
    <PageLoadingBar :active="loading || loadingCustomers || loadingSuppliers" />

    <div class="max-w-[1600px] mx-auto p-6 lg:p-10 space-y-8">
      <PageHeader
        :breadcrumb="{
          parent: { label: 'النظام والتدقيق', path: '/users' },
          current: 'سلامة البيانات',
        }"
        title="سلامة البيانات"
        description="راجع ارتباط حسابات العملاء والموردين بدليل الحسابات، وعالج السجلات التي تحتاج إلى ربط."
        :branches="[]"
        :selected-branch="null"
      >
        <template #controls>
          <LoadingButton
            text="تحديث البيانات"
            :isLoading="loading"
            loadingText="جارٍ تحديث البيانات..."
            icon="fas fa-sync-alt"
            variant="secondary"
            class="h-9 px-4 rounded-md border border-slate-200 bg-white text-slate-600 text-xs shadow-sm hover:bg-slate-50"
            @click="refreshAll"
          />
        </template>
      </PageHeader>

      <section class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div
          v-for="summary in [
            {
              label: 'عملاء بحاجة إلى ربط',
              count: customers.length,
              loading: loadingCustomers,
              icon: 'fa-user',
              color: 'text-rose-600',
              bg: 'bg-rose-50',
              border: 'hover:border-rose-200',
            },
            {
              label: 'موردون بحاجة إلى ربط',
              count: suppliers.length,
              loading: loadingSuppliers,
              icon: 'fa-truck',
              color: 'text-amber-600',
              bg: 'bg-amber-50',
              border: 'hover:border-amber-200',
            },
          ]"
          :key="summary.label"
          class="flex items-center justify-between rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition-all"
          :class="summary.border"
        >
          <div class="flex min-w-0 items-center gap-4">
            <div
              :class="[summary.bg, summary.color]"
              class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg text-sm"
            >
              <i :class="['fas', summary.icon]" aria-hidden="true"></i>
            </div>
            <div class="min-w-0">
              <p class="mb-1 text-[10px] font-bold uppercase tracking-widest text-slate-400">
                {{ summary.label }}
              </p>
              <p class="text-xl font-bold text-slate-900">{{ summary.count }}</p>
            </div>
          </div>
          <span
            :class="
              summary.loading
                ? 'border-slate-200 bg-slate-50 text-slate-500'
                : summary.count
                  ? 'border-amber-100 bg-amber-50 text-amber-700'
                  : 'border-emerald-100 bg-emerald-50 text-emerald-700'
            "
            class="shrink-0 rounded-full border px-3 py-1 text-[10px] font-bold"
          >
            {{ summary.loading ? 'جارٍ الفحص...' : summary.count ? 'يتطلب مراجعة' : 'سليم' }}
          </span>
        </div>
      </section>

      <div class="space-y-6">
        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
          <div
            class="flex flex-col gap-4 border-b border-slate-100 bg-white p-4 sm:flex-row sm:items-center sm:justify-between sm:px-5"
          >
            <div class="flex min-w-0 items-center gap-3">
              <div
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-rose-50 text-rose-600"
              >
                <i class="fas fa-user" aria-hidden="true"></i>
              </div>
              <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                  <h2 class="text-sm font-bold text-slate-900">ربط حسابات العملاء</h2>
                  <span
                    class="rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[10px] font-bold text-slate-600"
                    >{{ customers.length }}</span
                  >
                </div>
                <p class="mt-1 text-[11px] text-slate-500">
                  العملاء الذين لا يرتبطون بحساب في دليل الحسابات.
                </p>
              </div>
            </div>
            <div class="flex w-full shrink-0 items-center gap-2 sm:w-auto">
              <button
                type="button"
                :disabled="loadingCustomers"
                :aria-busy="loadingCustomers"
                aria-label="تحديث بيانات العملاء"
                title="تحديث بيانات العملاء"
                class="flex h-9 w-9 items-center justify-center rounded-md border border-slate-200 bg-white text-slate-500 shadow-sm transition-all hover:border-blue-200 hover:bg-blue-50 hover:text-blue-600 disabled:cursor-not-allowed disabled:opacity-60"
                @click="fetchCustomers"
              >
                <i
                  class="fas fa-sync-alt text-xs"
                  :class="{ 'animate-spin': loadingCustomers }"
                  aria-hidden="true"
                ></i>
              </button>
              <LoadingButton
                text="إصلاح الربط"
                :isLoading="bulkCustomersInProgress"
                :loadingText="`جاري المعالجة (${bulkCustomersDone}/${bulkCustomersTotal})`"
                :disabled="loadingCustomers || customers.length === 0"
                icon="fas fa-magic"
                variant="primary"
                class="h-9 min-w-[150px] flex-1 px-3 text-xs sm:flex-none"
                @click="fixAllCustomers"
              />
            </div>
          </div>

          <div
            v-if="errorCustomers"
            role="alert"
            class="flex items-center gap-2 border-b border-rose-100 bg-rose-50 p-4 text-xs font-bold text-rose-700"
          >
            <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
            {{ errorCustomers }}
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
              <thead>
                <tr
                  class="border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase tracking-widest text-slate-400"
                >
                  <th class="w-16 px-5 py-4">#</th>
                  <th class="px-4 py-4">اسم العميل</th>
                  <th class="px-4 py-4">رقم الهاتف</th>
                  <th class="px-4 py-4">الرصيد الدفتري</th>
                  <th class="w-36 px-5 py-4 text-center">الإجراء</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 text-xs">
                <template v-if="loadingCustomers">
                  <tr v-for="n in 4" :key="n" class="animate-pulse">
                    <td v-for="m in 5" :key="m" class="px-5 py-4">
                      <div class="h-3 w-full rounded bg-slate-100"></div>
                    </td>
                  </tr>
                </template>

                <tr v-else-if="customers.length === 0">
                  <td colspan="5" class="px-5 py-12 text-center">
                    <div class="mx-auto flex max-w-sm flex-col items-center gap-2">
                      <span
                        class="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-50 text-emerald-600"
                      >
                        <i class="fas fa-check" aria-hidden="true"></i>
                      </span>
                      <p class="text-xs font-bold text-slate-700">
                        لا توجد فجوات في ربط حسابات العملاء.
                      </p>
                      <p class="text-[11px] text-slate-400">
                        جميع سجلات العملاء مرتبطة بدليل الحسابات.
                      </p>
                    </div>
                  </td>
                </tr>

                <tr
                  v-for="(c, idx) in customers"
                  :key="c.id"
                  class="group transition-colors hover:bg-slate-50/70"
                >
                  <td class="px-5 py-3 font-mono text-[10px] font-bold text-slate-400">
                    {{ idx + 1 }}
                  </td>
                  <td class="px-4 py-3 font-bold text-slate-800">{{ c.name }}</td>
                  <td class="px-4 py-3 font-mono text-[11px] text-slate-500">
                    {{ c.phone || '—' }}
                  </td>
                  <td class="px-4 py-3 font-mono font-bold text-slate-800">
                    {{ formatCurrency(c.balance) }}
                  </td>
                  <td class="px-5 py-3 text-center">
                    <LoadingButton
                      text="إصلاح الربط"
                      :isLoading="processingCustomerIds.has(c.id)"
                      loadingText="جاري..."
                      variant="primary"
                      class="h-8 px-3"
                      @click="ensureCustomerAccount(c)"
                    />
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>

        <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
          <div
            class="flex flex-col gap-4 border-b border-slate-100 bg-white p-4 sm:flex-row sm:items-center sm:justify-between sm:px-5"
          >
            <div class="flex min-w-0 items-center gap-3">
              <div
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-amber-50 text-amber-600"
              >
                <i class="fas fa-truck" aria-hidden="true"></i>
              </div>
              <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                  <h2 class="text-sm font-bold text-slate-900">ربط حسابات الموردين</h2>
                  <span
                    class="rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[10px] font-bold text-slate-600"
                    >{{ suppliers.length }}</span
                  >
                </div>
                <p class="mt-1 text-[11px] text-slate-500">
                  الموردون الذين لا يرتبطون بحساب في دليل الحسابات.
                </p>
              </div>
            </div>
            <div class="flex w-full shrink-0 items-center gap-2 sm:w-auto">
              <button
                type="button"
                :disabled="loadingSuppliers"
                :aria-busy="loadingSuppliers"
                aria-label="تحديث بيانات الموردين"
                title="تحديث بيانات الموردين"
                class="flex h-9 w-9 items-center justify-center rounded-md border border-slate-200 bg-white text-slate-500 shadow-sm transition-all hover:border-blue-200 hover:bg-blue-50 hover:text-blue-600 disabled:cursor-not-allowed disabled:opacity-60"
                @click="fetchSuppliers"
              >
                <i
                  class="fas fa-sync-alt text-xs"
                  :class="{ 'animate-spin': loadingSuppliers }"
                  aria-hidden="true"
                ></i>
              </button>
              <LoadingButton
                text="إصلاح الربط"
                :isLoading="bulkSuppliersInProgress"
                :loadingText="`جاري المعالجة (${bulkSuppliersDone}/${bulkSuppliersTotal})`"
                :disabled="loadingSuppliers || suppliers.length === 0"
                icon="fas fa-magic"
                variant="primary"
                class="h-9 min-w-[150px] flex-1 px-3 text-xs sm:flex-none"
                @click="fixAllSuppliers"
              />
            </div>
          </div>

          <div
            v-if="errorSuppliers"
            role="alert"
            class="flex items-center gap-2 border-b border-rose-100 bg-rose-50 p-4 text-xs font-bold text-rose-700"
          >
            <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
            {{ errorSuppliers }}
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
              <thead>
                <tr
                  class="border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase tracking-widest text-slate-400"
                >
                  <th class="w-16 px-5 py-4">#</th>
                  <th class="px-4 py-4">اسم المورد</th>
                  <th class="px-4 py-4">رقم الهاتف</th>
                  <th class="px-4 py-4">الرصيد الدفتري</th>
                  <th class="w-36 px-5 py-4 text-center">الإجراء</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 text-xs">
                <template v-if="loadingSuppliers">
                  <tr v-for="n in 4" :key="n" class="animate-pulse">
                    <td v-for="m in 5" :key="m" class="px-5 py-4">
                      <div class="h-3 w-full rounded bg-slate-100"></div>
                    </td>
                  </tr>
                </template>

                <tr v-else-if="suppliers.length === 0">
                  <td colspan="5" class="px-5 py-12 text-center">
                    <div class="mx-auto flex max-w-sm flex-col items-center gap-2">
                      <span
                        class="flex h-10 w-10 items-center justify-center rounded-full bg-emerald-50 text-emerald-600"
                      >
                        <i class="fas fa-check" aria-hidden="true"></i>
                      </span>
                      <p class="text-xs font-bold text-slate-700">
                        لا توجد فجوات في ربط حسابات الموردين.
                      </p>
                      <p class="text-[11px] text-slate-400">
                        جميع سجلات الموردين مرتبطة بدليل الحسابات.
                      </p>
                    </div>
                  </td>
                </tr>

                <tr
                  v-for="(s, idx) in suppliers"
                  :key="s.id"
                  class="group transition-colors hover:bg-slate-50/70"
                >
                  <td class="px-5 py-3 font-mono text-[10px] font-bold text-slate-400">
                    {{ idx + 1 }}
                  </td>
                  <td class="px-4 py-3 font-bold text-slate-800">{{ s.name }}</td>
                  <td class="px-4 py-3 font-mono text-[11px] text-slate-500">
                    {{ s.phone || '—' }}
                  </td>
                  <td class="px-4 py-3 font-mono font-bold text-slate-800">
                    {{ formatCurrency(s.balance) }}
                  </td>
                  <td class="px-5 py-3 text-center">
                    <LoadingButton
                      text="إصلاح الربط"
                      :isLoading="processingSupplierIds.has(s.id)"
                      loadingText="جاري..."
                      variant="primary"
                      class="h-8 px-3"
                      @click="ensureSupplierAccount(s)"
                    />
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>
      </div>
    </div>
  </div>
</template>

<script setup>
// [بقاء المنطق البرمجي كما هو بنسبة 100%]
// تم الحفاظ على كافة الـ imports، الـ refs، الـ functions، والـ lifecycle hooks الأصلية.
import { ref, onMounted } from 'vue'
import { useAdminStore } from '@/stores/admin/adminStore'
import LoadingButton from '@/components/ui/LoadingButton.vue'
import PageHeader from '@/components/PageHeader.vue'
import { useCompanyCurrency } from '@/composables/useCompanyCurrency'

const adminStore = useAdminStore()
const { formatCurrencyLocale, fetchSettings } = useCompanyCurrency()
const customers = ref([])
const suppliers = ref([])
const loadingCustomers = ref(false)
const loadingSuppliers = ref(false)
const errorCustomers = ref('')
const errorSuppliers = ref('')
const processingCustomerIds = ref(new Set())
const processingSupplierIds = ref(new Set())

const loading = ref(false)
const bulkCustomersInProgress = ref(false)
const bulkSuppliersInProgress = ref(false)
const bulkCustomersDone = ref(0)
const bulkSuppliersDone = ref(0)
const bulkCustomersTotal = ref(0)
const bulkSuppliersTotal = ref(0)

const formatCurrency = formatCurrencyLocale

async function fetchCustomers() {
  loadingCustomers.value = true
  errorCustomers.value = ''
  const result = await adminStore.fetchCustomersMissingAccounts()
  if (result.status === 'success') {
    customers.value = result.data
  } else {
    errorCustomers.value = result.message
  }
  loadingCustomers.value = false
}

async function fetchSuppliers() {
  loadingSuppliers.value = true
  errorSuppliers.value = ''
  const result = await adminStore.fetchSuppliersMissingAccounts()
  if (result.status === 'success') {
    suppliers.value = result.data
  } else {
    errorSuppliers.value = result.message
  }
  loadingSuppliers.value = false
}

async function refreshAll() {
  loading.value = true
  try {
    await Promise.all([fetchCustomers(), fetchSuppliers()])
  } finally {
    loading.value = false
  }
}

onMounted(async () => {
  await fetchSettings()
  await refreshAll()
})

async function ensureCustomerAccount(c) {
  if (!c?.id) return
  processingCustomerIds.value.add(c.id)
  errorCustomers.value = ''
  const result = await adminStore.ensureCustomerAccount(c.id)
  if (result.status === 'success') {
    customers.value = customers.value.filter((item) => item.id !== c.id)
  } else {
    errorCustomers.value = result.message
  }
  processingCustomerIds.value.delete(c.id)
  processingCustomerIds.value = new Set(processingCustomerIds.value)
}

async function ensureSupplierAccount(s) {
  if (!s?.id) return
  processingSupplierIds.value.add(s.id)
  errorSuppliers.value = ''
  const result = await adminStore.ensureSupplierAccount(s.id)
  if (result.status === 'success') {
    suppliers.value = suppliers.value.filter((item) => item.id !== s.id)
  } else {
    errorSuppliers.value = result.message
  }
  processingSupplierIds.value.delete(s.id)
  processingSupplierIds.value = new Set(processingSupplierIds.value)
}

async function fixAllCustomers() {
  if (bulkCustomersInProgress.value || customers.value.length === 0) return
  bulkCustomersInProgress.value = true
  bulkCustomersDone.value = 0
  bulkCustomersTotal.value = customers.value.length
  errorCustomers.value = ''
  const toFix = [...customers.value]
  for (const c of toFix) {
    const result = await adminStore.ensureCustomerAccount(c.id)
    if (result.status === 'success') {
      customers.value = customers.value.filter((item) => item.id !== c.id)
    } else {
      const msg = result.message || 'فشل إصلاح عميل'
      errorCustomers.value =
        (errorCustomers.value ? errorCustomers.value + ' | ' : '') + `ID ${c.id}: ${msg}`
    }
    bulkCustomersDone.value++
  }
  bulkCustomersInProgress.value = false
}

async function fixAllSuppliers() {
  if (bulkSuppliersInProgress.value || suppliers.value.length === 0) return
  bulkSuppliersInProgress.value = true
  bulkSuppliersDone.value = 0
  bulkSuppliersTotal.value = suppliers.value.length
  errorSuppliers.value = ''
  const toFix = [...suppliers.value]
  for (const s of toFix) {
    const result = await adminStore.ensureSupplierAccount(s.id)
    if (result.status === 'success') {
      suppliers.value = suppliers.value.filter((item) => item.id !== s.id)
    } else {
      const msg = result.message || 'فشل إصلاح مورد'
      errorSuppliers.value =
        (errorSuppliers.value ? errorSuppliers.value + ' | ' : '') + `ID ${s.id}: ${msg}`
    }
    bulkSuppliersDone.value++
  }
  bulkSuppliersInProgress.value = false
}
</script>

<style scoped>
.metadata-label {
  @apply block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1.5;
}

.animate-fadeIn {
  animation: fadeInRise 0.4s ease-out;
}
</style>
