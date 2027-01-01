<template>
  <div
    class="min-h-screen bg-[#fafafa] text-slate-900 font-sans antialiased selection:bg-blue-100"
    dir="rtl"
  >
    <PageLoadingBar :active="isLoading" />

    <div class="max-w-[1600px] mx-auto p-6 lg:p-10 space-y-8">
      <PageHeader
        :breadcrumb="{
          parent: { label: 'التقارير', path: '/reports/sales-analytics' },
          current: 'تقرير الصرف والقبض',
        }"
        title="تقرير الصرف والقبض"
        description="تحليل السيولة والتدفقات النقدية اللحظية"
        :branches="canSelectBranch ? branches : []"
        :selectedBranch="selectedBranch === 'all' ? null : selectedBranch"
        branch-selection-mode="optional"
        @branch-changed="selectedBranch = $event === null ? 'all' : $event"
      >
        <template #controls>
          <LoadingButton
            text="تحديث التقرير"
            loadingText="جارٍ تحديث التقرير..."
            icon="fas fa-sync-alt"
            :isLoading="isLoading"
            variant="secondary"
            class="h-9 px-4 rounded-md border border-slate-200 bg-white text-slate-600 text-xs shadow-sm hover:bg-slate-50"
            @click="fetchReport"
          />
          <button
            class="h-9 px-4 rounded-md bg-blue-600 text-white text-xs font-bold shadow-sm hover:bg-blue-700 transition-all flex items-center gap-2"
          >
            <i class="fas fa-print text-[10px]"></i> طباعة التقرير
          </button>
        </template>
      </PageHeader>

      <div
        v-if="error"
        role="alert"
        class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-bold text-amber-800"
      >
        {{ error }}
      </div>

      <main class="space-y-8">
        <section class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-visible">
          <div class="p-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="space-y-1.5">
              <label class="metadata-label">من تاريخ</label>
              <div class="relative group">
                <input
                  ref="startDateRef"
                  type="date"
                  v-model="startDate"
                  class="filter-input-v2 font-mono"
                  style="padding-left: 2rem"
                />
                <i
                  @click="startDateRef?.showPicker?.()"
                  class="fas fa-calendar absolute left-3 top-1/2 -translate-y-1/2 text-slate-300 group-hover:text-blue-500 transition-colors cursor-pointer hover:text-slate-500 text-xs"
                ></i>
              </div>
            </div>

            <div class="space-y-1.5">
              <label class="metadata-label">إلى تاريخ</label>
              <div class="relative group">
                <input
                  ref="endDateRef"
                  type="date"
                  v-model="endDate"
                  class="filter-input-v2 font-mono"
                  style="padding-left: 2rem"
                />
                <i
                  @click="endDateRef?.showPicker?.()"
                  class="fas fa-calendar-check absolute left-3 top-1/2 -translate-y-1/2 text-slate-300 group-hover:text-blue-500 transition-colors cursor-pointer hover:text-slate-500 text-xs"
                ></i>
              </div>
            </div>

            <div class="space-y-1.5">
              <label class="metadata-label">نوع السند المالي</label>
              <select v-model="voucherType" class="filter-input-v2 appearance-none font-bold">
                <option value="all">كل أنواع السندات</option>
                <option value="receipt">سندات القبض (وارد)</option>
                <option value="payment">سندات الصرف (صادر)</option>
              </select>
            </div>

            <div class="space-y-1.5 group">
              <label class="metadata-label">البحث في السجلات</label>
              <div class="relative">
                <input
                  v-model="search"
                  type="text"
                  class="filter-input-v2 font-bold"
                  style="padding-right: 2rem"
                  placeholder="الوصف أو المرجع..."
                />
                <i
                  class="fas fa-search absolute right-3 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-blue-500 transition-colors text-[10px] pointer-events-none"
                ></i>
              </div>
            </div>
          </div>
        </section>

        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
          <div
            v-for="stat in [
              {
                label: 'إجمالي المقبوضات',
                val: summary.totalIn,
                icon: 'fa-arrow-down',
                color: 'text-emerald-600',
                bg: 'bg-emerald-50',
              },
              {
                label: 'إجمالي المدفوعات',
                val: summary.totalOut,
                icon: 'fa-arrow-up',
                color: 'text-rose-600',
                bg: 'bg-rose-50',
              },
              {
                label: 'صافي التدفق (الرصيد)',
                val: summary.balance,
                icon: 'fa-scale-balanced',
                color: 'text-blue-600',
                bg: 'bg-blue-50',
              },
            ]"
            :key="stat.label"
            class="bg-white border border-slate-200 p-6 rounded-xl flex items-center justify-between group hover:border-slate-300 transition-all shadow-sm"
          >
            <div>
              <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">
                {{ stat.label }}
              </p>
              <p
                :class="[stat.color, 'text-2xl font-bold font-mono tracking-tighter leading-none']"
              >
                {{ formatCurrency(stat.val) }}
              </p>
            </div>
            <div
              :class="[stat.bg, stat.color]"
              class="w-12 h-12 rounded-lg flex items-center justify-center text-lg opacity-80 group-hover:opacity-100 transition-opacity shadow-inner border border-transparent group-hover:border-current/10"
            >
              <i :class="['fas', stat.icon]"></i>
            </div>
          </div>
        </section>

        <div
          class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-sm relative min-h-[400px]"
        >
          <div
            class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/50"
          >
            <h3
              class="text-xs font-bold text-slate-900 uppercase tracking-widest flex items-center gap-2"
            >
              <i class="fas fa-list-ul text-slate-400"></i>
              سجل الحركات المالية التفصيلي
            </h3>
            <div class="flex items-center gap-2">
              <span class="w-2 h-2 rounded-full bg-blue-500 animate-pulse"></span>
              <span
                class="text-[10px] font-bold text-slate-400 uppercase font-mono tracking-tighter"
                >TOTAL RECORDS: {{ vouchers.length }}</span
              >
            </div>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
              <thead>
                <tr class="bg-slate-50/50 border-b border-slate-200">
                  <th
                    class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest w-40"
                  >
                    تاريخ السند
                  </th>
                  <th
                    class="px-4 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest"
                  >
                    الرقم المرجعي
                  </th>
                  <th
                    class="px-4 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-center"
                  >
                    النوع
                  </th>
                  <th
                    class="px-4 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest"
                  >
                    الحساب المتأثر
                  </th>
                  <th
                    class="px-4 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-left"
                  >
                    قيمة السند
                  </th>
                  <th
                    class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest"
                  >
                    البيان / الوصف
                  </th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 font-medium text-xs">
                <template v-if="isLoading">
                  <tr v-for="n in 6" :key="n" class="animate-pulse">
                    <td v-for="m in 6" :key="m" class="px-6 py-4">
                      <div class="h-3 bg-slate-100 rounded w-full"></div>
                    </td>
                  </tr>
                </template>

                <tr v-else-if="!vouchers.length" class="text-center">
                  <td colspan="6" class="py-24 text-slate-300">
                    <i class="fas fa-receipt text-3xl mb-4 opacity-20"></i>
                    <p class="text-xs font-bold uppercase tracking-widest">
                      لا توجد حركات مالية للفترة المحددة
                    </p>
                  </td>
                </tr>

                <tr
                  v-for="voucher in vouchers"
                  :key="voucher.id"
                  class="hover:bg-slate-50 transition-all group border-r-4 border-r-transparent"
                  :class="
                    voucher.type === 'receipt'
                      ? 'hover:border-r-emerald-500'
                      : 'hover:border-r-rose-500'
                  "
                >
                  <td
                    class="px-6 py-4 text-[10px] font-mono font-bold text-slate-400 group-hover:text-slate-900 transition-colors"
                  >
                    {{ formatDate(voucher.date) }}
                  </td>
                  <td class="px-4 py-4 font-bold text-slate-900 font-mono tracking-wider">
                    {{ voucher.reference || `#${voucher.id}` }}
                    <span
                      v-if="isCancelledCashVoucher(voucher)"
                      class="mr-1 rounded border border-slate-200 bg-slate-100 px-1.5 py-0.5 text-[9px] font-bold text-slate-500"
                      >ملغى</span
                    >
                  </td>
                  <td class="px-4 py-4 text-center">
                    <span
                      :class="[voucherTypeClass(voucher.type)]"
                      class="px-2 py-0.5 rounded text-[9px] font-bold border flex items-center justify-center gap-1.5 w-fit mx-auto"
                    >
                      <i
                        :class="[
                          voucher.type === 'receipt' || voucher.type === 'قبض'
                            ? 'fas fa-arrow-down'
                            : 'fas fa-arrow-up',
                          'text-[8px]',
                        ]"
                      ></i>
                      {{ voucherTypeLabel(voucher.type) }}
                    </span>
                  </td>
                  <td class="px-4 py-4">
                    <div class="flex items-center gap-3">
                      <div
                        class="w-7 h-7 rounded bg-slate-50 flex items-center justify-center text-slate-300 border border-slate-100 group-hover:border-blue-200 transition-all shadow-inner"
                      >
                        <i class="fas fa-university text-[10px]"></i>
                      </div>
                      <span class="text-xs font-bold text-slate-700 truncate max-w-[180px]">{{
                        voucher.accountName
                      }}</span>
                    </div>
                  </td>
                  <td class="px-4 py-4 text-left font-mono">
                    <span
                      class="text-sm font-bold tracking-tighter"
                      :class="
                        isCancelledCashVoucher(voucher)
                          ? 'text-slate-400 line-through'
                          : voucher.type === 'receipt' || voucher.type === 'قبض'
                            ? 'text-emerald-600'
                            : 'text-rose-600'
                      "
                    >
                      {{ voucher.type === 'receipt' || voucher.type === 'قبض' ? '+' : '-'
                      }}{{ formatCurrency(voucher.amount) }}
                    </span>
                  </td>
                  <td
                    class="px-6 py-4 text-[11px] text-slate-400 italic font-medium truncate max-w-[250px]"
                    :title="voucher.description"
                  >
                    {{ voucher.description || '—' }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </main>
    </div>
  </div>
</template>

<script setup>
// [بقاء المنطق البرمجي كما هو بنسبة 100%]
import { ref, computed, onMounted, watch } from 'vue'
import {
  Chart as ChartJS,
  Title,
  Tooltip,
  Legend,
  LineElement,
  CategoryScale,
  LinearScale,
  PointElement,
} from 'chart.js'

import { useCompanyCurrency } from '@/composables/useCompanyCurrency'
import { getLocalDateISO } from '@/utils'
import { formatDateUsingNativeLocale } from '@/utils/formatters/date'
import { useVoucherStore } from '@/stores/voucher/voucherStore'
import { useBranchStore } from '@/stores/branch/branchStore'
import { useBranchIsolation } from '@/composables/useBranchIsolation'
import { useAuthStore } from '@/stores/auth/authStore'
import PageHeader from '@/components/PageHeader.vue'
import LoadingButton from '@/components/ui/LoadingButton.vue'
import { isCancelledCashVoucher, summarizeCashVouchers } from '@/utils/cashVoucherSummary'

ChartJS.register(Title, Tooltip, Legend, LineElement, CategoryScale, LinearScale, PointElement)

const branchStore = useBranchStore()
const authStore = useAuthStore()
const branchIsolation = useBranchIsolation()
const canSelectBranch = branchIsolation.isExempt
const branches = computed(() => branchStore.branches)
const selectedBranch = computed({
  get: () => {
    if (!canSelectBranch.value) {
      return authStore.user?.branchId ? String(authStore.user.branchId) : null
    }
    return branchStore.selectedBranchId ?? null
  },
  set: (val) => {
    if (canSelectBranch.value) {
      const normalized = val === 'all' || val === null || val === undefined ? null : Number(val)
      const current = branchStore.selectedBranchId
      if (String(current ?? 'all') !== String(normalized ?? 'all')) {
        branchStore.setSelectedBranch(normalized)
      }
    }
  },
})
const voucherStore = useVoucherStore()
const { formatCurrencyLocale, fetchSettings } = useCompanyCurrency()
const isLoading = ref(true)
const error = ref(null)

const startDate = ref(getLocalDateISO(new Date(new Date().setDate(1))))
const endDate = ref(getLocalDateISO())
const startDateRef = ref(null)
const endDateRef = ref(null)
const voucherType = ref('all')
const search = ref('')
let debounceTimer = null
let isReportInitialized = false

const vouchers = ref([])

const summary = computed(() => summarizeCashVouchers(vouchers.value))

const fetchReport = async () => {
  isLoading.value = true
  error.value = null

  const userBranchId = authStore.user?.branchId ? String(authStore.user.branchId) : null
  const selectedBranchId = canSelectBranch.value
    ? selectedBranch.value && selectedBranch.value !== 'all'
      ? String(selectedBranch.value)
      : null
    : userBranchId

  const branchId =
    selectedBranchId ||
    userBranchId ||
    (branchStore.branches?.[0]?.id ? String(branchStore.branches[0].id) : null)

  try {
    const list = await voucherStore.fetchVouchersList({
      branchId,
      type: voucherType.value !== 'all' ? voucherType.value : undefined,
      dateFrom: startDate.value,
      dateTo: endDate.value,
      search: search.value || undefined,
    })
    vouchers.value = list?.items || []
  } catch (e) {
    error.value = e?.response?.data?.message || e?.message || 'حدث خطأ أثناء تحميل البيانات'
  } finally {
    isLoading.value = false
  }
}

const formatCurrency = formatCurrencyLocale
const formatDate = (v) => formatDateUsingNativeLocale(v, 'en-US')
const voucherTypeLabel = (t) => (t === 'receipt' || t === 'قبض' ? 'سند قبض' : 'سند صرف')
const voucherTypeClass = (t) =>
  t === 'receipt' || t === 'قبض'
    ? 'text-emerald-600 border-emerald-100 bg-emerald-50'
    : 'text-rose-600 border-rose-100 bg-rose-50'

watch([startDate, endDate, voucherType, search, selectedBranch], () => {
  if (!isReportInitialized) return
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(fetchReport, 500)
})

onMounted(async () => {
  await branchStore.initialize()
  isReportInitialized = true
  await Promise.all([fetchSettings(), fetchReport()])
})
</script>

<style scoped>
.filter-input-v2 {
  @apply focus:ring-4 focus:ring-blue-500/5;
}

.metadata-label {
  @apply mb-1;
}

.animate-fadeIn {
  animation: fadeInRise 0.4s ease-out;
}
</style>
