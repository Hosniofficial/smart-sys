<template>
  <div
    class="min-h-screen bg-[#fafafa] text-slate-900 font-sans antialiased selection:bg-blue-100"
    dir="rtl"
  >
    <div class="max-w-[1600px] mx-auto p-6 lg:p-10 space-y-8">
      <PageHeader
        :breadcrumb="{
          parent: { label: 'التقارير', path: '/reports/sales-analytics' },
          current: 'تقرير حركة المخزون',
        }"
        title="تقرير حركة المخزون"
        description="تتبع الوارد والمنصرف واللوجستيات"
        :branches="branches"
        :selectedBranch="selectedBranch === 'all' ? null : selectedBranch"
        :hasExplicitSelection="true"
        @branch-changed="selectedBranch = $event === null ? 'all' : $event"
      >
        <template #controls>
          <button
            @click="exportCsv"
            class="h-9 px-4 rounded-md border border-slate-200 bg-white text-emerald-600 text-xs font-bold hover:bg-emerald-50 transition-all flex items-center gap-2"
          >
            <i class="fas fa-file-csv text-[10px]"></i> تصدير CSV
          </button>
        </template>
      </PageHeader>

      <main class="space-y-8">
        <section class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-visible">
          <div class="p-6 space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
              <div class="space-y-1.5 group">
                <label class="metadata-label">من تاريخ</label>
                <div class="relative">
                  <input
                    ref="startDateRef"
                    type="date"
                    v-model="startDate"
                    class="filter-input-v2 font-mono"
                    style="padding-left: 2rem"
                  />
                  <i
                    @click="startDateRef?.showPicker?.()"
                    class="fas fa-calendar absolute left-3 top-1/2 -translate-y-1/2 text-slate-300 group-hover:text-blue-500 transition-colors cursor-pointer hover:text-slate-500 text-[10px]"
                  ></i>
                </div>
              </div>

              <div class="space-y-1.5 group">
                <label class="metadata-label">إلى تاريخ</label>
                <div class="relative">
                  <input
                    ref="endDateRef"
                    type="date"
                    v-model="endDate"
                    class="filter-input-v2 font-mono"
                    style="padding-left: 2rem"
                  />
                  <i
                    @click="endDateRef?.showPicker?.()"
                    class="fas fa-calendar-check absolute left-3 top-1/2 -translate-y-1/2 text-slate-300 group-hover:text-blue-500 transition-colors cursor-pointer hover:text-slate-500 text-[10px]"
                  ></i>
                </div>
              </div>

              <div class="space-y-1.5">
                <label class="metadata-label">نوع الحركة</label>
                <select v-model="movementType" class="filter-input-v2 appearance-none font-bold">
                  <option value="all">كل الحركات</option>
                  <option value="purchase">مشتريات (وارد)</option>
                  <option value="sale">مبيعات (صادر)</option>
                  <option value="sale_cancel">إلغاء بيع (وارد)</option>
                  <option value="return">مرتجعات</option>
                  <option value="adjustment">تسويات</option>
                  <option value="transfer">تحويلات داخلية</option>
                </select>
              </div>

              <div class="flex gap-2 h-9">
                <button
                  @click="setDateRange('week')"
                  class="flex-1 rounded-md bg-slate-100 text-slate-600 text-[10px] font-bold uppercase hover:bg-slate-200 transition-all"
                >
                  أسبوع
                </button>
                <button
                  @click="setDateRange('month')"
                  class="flex-1 rounded-md bg-slate-100 text-slate-600 text-[10px] font-bold uppercase hover:bg-slate-200 transition-all"
                >
                  شهر
                </button>
              </div>
            </div>

            <div class="pt-6 border-t border-slate-100 space-y-3">
              <label class="metadata-label">تصفية حسب صنف محدد</label>
              <div class="relative max-w-xl group">
                <input
                  type="text"
                  v-model="productQuery"
                  class="filter-input-v2 h-10 w-full pr-10 text-[11px]"
                  placeholder="ابحث بالاسم أو الباركود..."
                  @input="onProductInput"
                  @focus="onProductFocus"
                />
                <i
                  class="fas fa-box absolute right-3 top-1/2 -translate-y-1/2 text-[10px] text-slate-300 group-focus-within:text-blue-500 transition-colors"
                ></i>

                <button
                  v-if="selectedProduct"
                  @click="clearSelectedProduct"
                  class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-300 hover:text-rose-500 transition-colors"
                >
                  <i class="fas fa-times-circle"></i>
                </button>

                <transition name="dropdown">
                  <div
                    v-if="showProductDropdown && productResults.length"
                    class="absolute z-50 mt-1 w-full bg-white border border-slate-200 rounded-lg shadow-2xl max-h-64 overflow-auto py-1"
                  >
                    <div
                      v-for="p in productResults"
                      :key="p.id"
                      @click="selectProduct(p)"
                      class="px-4 py-2.5 hover:bg-blue-50 cursor-pointer flex items-center justify-between border-b border-slate-50 last:border-0 group transition-colors"
                    >
                      <div class="flex flex-col">
                        <span class="font-bold text-slate-800 text-xs">{{ p.name }}</span>
                        <span class="text-[9px] text-slate-400 mt-1 font-mono tracking-tighter"
                          >{{ p.barcode || '-' }} • {{ p.code || '-' }}</span
                        >
                      </div>
                      <i
                        class="fas fa-plus text-[8px] text-slate-200 group-hover:text-blue-500"
                      ></i>
                    </div>
                  </div>
                </transition>
              </div>
              <div
                v-if="selectedProduct"
                class="inline-flex items-center gap-2 px-3 py-1 bg-blue-50 border border-blue-100 rounded-full animate-fadeIn"
              >
                <span class="w-1.5 h-1.5 rounded-full bg-blue-600 animate-pulse"></span>
                <span class="text-[10px] font-bold text-blue-700 uppercase tracking-tight"
                  >مقيد بالمنتج: {{ selectedProduct.name }}</span
                >
              </div>
            </div>
          </div>
        </section>

        <section class="grid grid-cols-1 lg:grid-cols-12 gap-8">
          <div class="lg:col-span-4 space-y-4">
            <div
              v-for="summary in summaryData"
              :key="summary.title"
              class="bg-white border border-slate-200 p-6 rounded-xl flex items-center gap-5 hover:border-slate-300 transition-all shadow-sm group"
            >
              <div
                :class="[
                  summary.iconClass,
                  'w-12 h-12 rounded-lg flex items-center justify-center text-lg opacity-80 group-hover:opacity-100 transition-all shadow-inner',
                ]"
              >
                <i :class="summary.icon"></i>
              </div>
              <div class="space-y-1">
                <p
                  class="text-[10px] font-bold text-slate-400 uppercase tracking-widest leading-none"
                >
                  {{ summary.title }}
                </p>
                <p
                  :class="[
                    summary.valueClass,
                    'text-xl font-bold font-mono leading-none tracking-tighter',
                  ]"
                >
                  {{
                    summary.format === 'currency'
                      ? formatCurrency(summary.value)
                      : formatNumber(summary.value)
                  }}
                </p>
              </div>
            </div>
          </div>

          <div
            class="lg:col-span-8 bg-white border border-slate-200 rounded-xl p-6 shadow-sm flex flex-col relative overflow-hidden group"
          >
            <div
              class="absolute top-0 right-0 w-32 h-32 bg-blue-500/5 rounded-full -translate-x-8 -translate-y-8 group-hover:scale-110 transition-transform duration-1000"
            ></div>

            <div class="flex items-center justify-between mb-8 relative z-10">
              <h2
                class="text-sm font-bold text-slate-900 uppercase tracking-widest flex items-center gap-2"
              >
                <i class="fas fa-chart-line text-blue-500"></i> منحنى تغير رصيد المخزون
              </h2>
              <span
                class="text-[9px] font-bold text-slate-400 bg-slate-50 px-2 py-1 rounded border border-slate-100"
                >تحليل تراكمي</span
              >
            </div>

            <div class="flex-grow relative z-10 h-64">
              <div
                v-if="isLoading"
                class="absolute inset-0 flex items-center justify-center bg-white/80 backdrop-blur-sm z-20"
              >
                <div class="flex items-center gap-1">
                  <div class="w-2 h-2 rounded-full bg-slate-400 animate-pulse"></div>
                  <div
                    class="w-2 h-2 rounded-full bg-slate-400 animate-pulse"
                    style="animation-delay: 0.2s"
                  ></div>
                  <div
                    class="w-2 h-2 rounded-full bg-slate-400 animate-pulse"
                    style="animation-delay: 0.4s"
                  ></div>
                </div>
              </div>
              <LineChart v-if="movements.length" :data="chartData" :options="chartOptions" />
              <div
                v-else
                class="h-full flex flex-col items-center justify-center text-slate-300 gap-3"
              >
                <i class="fas fa-bezier-curve text-2xl opacity-20"></i>
                <p class="text-[10px] font-bold uppercase tracking-widest">
                  بانتظار البيانات للتحليل
                </p>
              </div>
            </div>
          </div>
        </section>

        <section
          class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-sm relative"
        >
          <div
            class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/50"
          >
            <h3
              class="text-xs font-bold text-slate-900 uppercase tracking-widest flex items-center gap-2"
            >
              <i class="fas fa-list-ul text-slate-400"></i> سجل دفتر المخزن التفصيلي
            </h3>
            <span
              class="text-[10px] font-bold text-slate-400 bg-white border border-slate-200 px-3 py-1 rounded-full uppercase tracking-tighter"
            >
              الفرز: {{ sortOrder === 'asc' ? 'تصاعدي' : 'تنازلي' }} • {{ movements.length }} عملية
            </span>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full min-w-[1050px] text-right border-collapse">
              <thead>
                <tr
                  class="bg-slate-50/50 border-b border-slate-200 text-slate-400 font-bold uppercase text-[10px] tracking-widest"
                >
                  <th
                    @click="handleSort('date')"
                    class="px-4 py-4 text-right cursor-pointer hover:text-blue-600 transition-colors whitespace-nowrap"
                  >
                    <span class="inline-flex items-center gap-2">
                      تاريخ الحركة
                      <i
                        v-if="sortKey === 'date'"
                        class="fas"
                        :class="sortOrder === 'asc' ? 'fa-sort-up' : 'fa-sort-down'"
                        style="font-size: 8px"
                      ></i>
                    </span>
                  </th>
                  <th class="px-4 py-4">المرجع والنوع</th>
                  <th
                    @click="handleSort('product')"
                    class="px-4 py-4 text-right cursor-pointer hover:text-blue-600 transition-colors"
                  >
                    <span class="inline-flex items-center gap-2">
                      الصنف والتتبع
                      <i
                        v-if="sortKey === 'product'"
                        class="fas"
                        :class="sortOrder === 'asc' ? 'fa-sort-up' : 'fa-sort-down'"
                        style="font-size: 8px"
                      ></i>
                    </span>
                  </th>
                  <th class="px-4 py-4 text-center">الحركة والمسار</th>
                  <th class="px-4 py-4 text-center" title="الرصيد المتراكم بعد تسجيل هذه الحركة">
                    الرصيد بعد الحركة
                  </th>
                  <th class="px-4 py-4 text-left">القيمة</th>
                  <th class="px-6 py-4">البيان</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 font-medium text-xs">
                <template v-if="isLoading">
                  <tr v-for="n in 6" :key="n" class="animate-pulse">
                    <td v-for="m in 7" :key="m" class="px-6 py-4">
                      <div class="h-3 bg-slate-100 rounded w-full"></div>
                    </td>
                  </tr>
                </template>
                <tr v-else-if="!movements.length">
                  <td colspan="7" class="py-24 text-center text-slate-300">
                    <i class="fas fa-boxes-stacked text-3xl mb-4 opacity-20"></i>
                    <p class="text-xs font-bold uppercase tracking-widest">
                      لا توجد حركات مسجلة للفترة
                    </p>
                  </td>
                </tr>
                <tr
                  v-for="m in paginatedMovements"
                  :key="m.id"
                  class="hover:bg-blue-50/20 transition-all group border-r-2 border-r-transparent hover:border-r-blue-500"
                >
                  <td
                    class="px-4 py-4 text-[10px] font-mono font-bold text-slate-500 group-hover:text-slate-900 transition-colors whitespace-nowrap"
                  >
                    {{ formatDate(m.date, { hour: '2-digit', minute: '2-digit' }) }}
                  </td>
                  <td class="px-4 py-4 min-w-[150px]">
                    <div class="font-bold text-slate-700 text-[11px]">
                      <router-link
                        v-if="getReferenceRoute(m)"
                        :to="getReferenceRoute(m)"
                        class="text-blue-600 hover:underline decoration-blue-200"
                      >
                        {{ getReferenceLabel(m.reference) }}
                      </router-link>
                      <span v-else>{{ getReferenceLabel(m.reference) }}</span>
                    </div>
                    <span
                      :class="getMovementTypeClass(m.type)"
                      class="inline-flex mt-1 px-2 py-0.5 rounded text-[9px] font-bold border"
                    >
                      {{ getMovementTypeLabel(m.type) }}
                    </span>
                  </td>
                  <td class="px-4 py-4 min-w-[180px]">
                    <div
                      class="text-slate-800 font-bold text-xs max-w-[240px] truncate"
                      :title="m.product"
                    >
                      {{ m.product }}
                    </div>
                    <div
                      class="mt-1 text-[10px] text-slate-500 max-w-[280px] truncate"
                      :title="getMovementTrackingLabel(m)"
                    >
                      {{ getMovementTrackingLabel(m) }}
                    </div>
                    <div
                      v-if="hasSingleSerialForMultipleUnits(m)"
                      class="mt-1 inline-flex items-center gap-1 rounded-md border border-amber-200 bg-amber-50 px-2 py-0.5 text-[9px] font-bold text-amber-700"
                      :title="`الحركة مسجلة بكمية ${formatNumber(movementQuantity(m))} مع سيريال واحد فقط`"
                    >
                      <i class="fas fa-triangle-exclamation text-[8px]"></i>
                      سيريال واحد / {{ formatNumber(movementQuantity(m)) }} وحدات
                    </div>
                  </td>
                  <td class="px-4 py-4 text-center min-w-[150px]">
                    <span
                      v-if="m.in > 0"
                      class="inline-flex px-2.5 py-1 rounded-md bg-emerald-50 border border-emerald-100 text-emerald-700 font-mono font-bold text-xs"
                    >
                      +{{ formatNumber(m.in) }}
                    </span>
                    <span
                      v-else-if="m.out > 0"
                      class="inline-flex px-2.5 py-1 rounded-md bg-rose-50 border border-rose-100 text-rose-700 font-mono font-bold text-xs"
                    >
                      −{{ formatNumber(m.out) }}
                    </span>
                    <div
                      v-if="getMovementRouteLabel(m) !== '—'"
                      class="mt-1 mx-auto max-w-[190px] truncate text-[9px] font-bold text-slate-500"
                      :title="getMovementRouteLabel(m)"
                    >
                      {{ getMovementRouteLabel(m) }}
                    </div>
                  </td>
                  <td
                    class="px-4 py-4 text-center font-mono font-bold text-slate-900 bg-slate-50/50 group-hover:bg-white transition-all text-sm border-x border-slate-100 whitespace-nowrap"
                  >
                    {{ formatNumber(m.balance) }}
                  </td>
                  <td
                    class="px-4 py-4 text-left font-mono font-bold text-indigo-600 whitespace-nowrap"
                  >
                    {{ formatCurrency(movementValue(m)) }}
                  </td>
                  <td
                    class="px-6 py-4 text-[11px] text-slate-500 truncate max-w-[200px]"
                    :title="m.notes"
                  >
                    {{ m.notes || '—' }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <div
            class="px-6 py-4 bg-slate-50/50 border-t border-slate-200 flex items-center justify-between"
          >
            <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">
              صفحة <span class="text-slate-900">{{ filters.page.value }}</span> من
              <span class="text-slate-900">{{ filters.totalPages.value }}</span>
              <span class="mx-2 text-slate-200">|</span>
              إجمالي <span class="text-slate-900">{{ sortedMovements.length }}</span> عملية
            </div>
            <div class="flex items-center gap-3">
              <div class="flex items-center gap-2">
                <span class="text-[10px] font-bold text-slate-400 uppercase tracking-tighter"
                  >النتائج:</span
                >
                <select
                  v-model.number="filters.perPage.value"
                  class="h-8 border border-slate-200 rounded px-2 text-[10px] font-bold outline-none"
                >
                  <option :value="10">10</option>
                  <option :value="20">20</option>
                  <option :value="50">50</option>
                </select>
              </div>
              <PaginationControls
                :page="filters.page.value"
                :total-pages="filters.totalPages.value"
                @previous="filters.previousPage()"
                @next="filters.nextPage(filters.totalPages.value)"
              />
            </div>
          </div>
        </section>
      </main>
    </div>
  </div>
</template>

<script setup>
// [بقاء المنطق البرمجي كما هو بنسبة 100%]
import { ref, computed, onMounted, watch } from 'vue'
import { Line as LineChart } from 'vue-chartjs'
import {
  Chart as ChartJS,
  Title,
  Tooltip,
  Legend,
  LineElement,
  CategoryScale,
  LinearScale,
  PointElement,
  Filler,
} from 'chart.js'

import { getLocalDateISO, getLocalTimestamp } from '@/utils'
import { useTableFilters } from '@/composables/useTableFilters'
import { useReportsStore } from '@/stores/reports/reportsStore'
import { useBranchStore } from '@/stores/branch/branchStore'
import { useProductStore } from '@/stores/product/productStore'
import { useCompanyCurrency } from '@/composables/useCompanyCurrency'
import PageHeader from '@/components/PageHeader.vue'
import PaginationControls from '@/components/ui/PaginationControls.vue'
import { formatNumberEnUS } from '@/utils/formatters/numbers'
import { formatDateUsingNativeLocale } from '@/utils/formatters/date'

ChartJS.register(
  Title,
  Tooltip,
  Legend,
  LineElement,
  CategoryScale,
  LinearScale,
  PointElement,
  Filler,
)

const reportsStore = useReportsStore()
const branchStore = useBranchStore()
const productStore = useProductStore()
const { formatCurrencyLocale, fetchSettings } = useCompanyCurrency()
const isLoading = ref(true)

const startDate = ref(getLocalDateISO(new Date(Date.now() - 7 * 24 * 60 * 60 * 1000)))
const endDate = ref(getLocalDateISO())
const startDateRef = ref(null)
const endDateRef = ref(null)
const movementType = ref('all')
let debounceTimer = null

const movements = ref([])

// Pagination (using useTableFilters composable)
const filters = useTableFilters('inventory_movements_filters')

const openingBalance = ref(0)
const finalBalance = ref(0)
const currentValuation = ref(0)
const branches = computed(() => branchStore.branches)
const selectedBranch = computed({
  get: () => branchStore.selectedBranchId || 'all',
  set: (val) => branchStore.setSelectedBranch(val === 'all' ? null : val),
})
const productQuery = ref('')
const productResults = ref([])
const selectedProduct = ref(null)
const showProductDropdown = ref(false)

const sortKey = ref('date')
const sortOrder = ref('desc')
const isReportInitialized = ref(false)

const summaryData = computed(() => {
  const totalIn = movements.value.reduce((sum, item) => sum + (item.in || 0), 0)
  const totalOut = movements.value.reduce((sum, item) => sum + (item.out || 0), 0)
  return [
    {
      title: selectedProduct.value ? 'الرصيد الافتتاحي' : 'الرصيد الافتتاحي الإجمالي',
      value: openingBalance.value,
      icon: 'fas fa-box-open',
      iconClass: 'bg-indigo-50 text-indigo-600',
      valueClass: 'text-indigo-600',
      format: 'number',
    },
    {
      title: 'إجمالي الوارد (+)',
      value: totalIn,
      icon: 'fas fa-arrow-down',
      iconClass: 'bg-emerald-50 text-emerald-600',
      valueClass: 'text-emerald-600',
      format: 'number',
    },
    {
      title: 'إجمالي المنصرف (-)',
      value: totalOut,
      icon: 'fas fa-arrow-up',
      iconClass: 'bg-rose-50 text-rose-600',
      valueClass: 'text-rose-600',
      format: 'number',
    },
    {
      title: 'القيمة التقديرية الحالية',
      value: currentValuation.value,
      icon: 'fas fa-coins',
      iconClass: 'bg-blue-50 text-blue-600',
      valueClass: 'text-blue-600',
      format: 'currency',
    },
  ]
})

const sortedMovements = computed(() => {
  return [...movements.value].sort((a, b) => {
    let vA = a[sortKey.value],
      vB = b[sortKey.value]
    if (sortKey.value === 'date') {
      vA = new Date(vA)
      vB = new Date(vB)
    }
    if (vA < vB) return sortOrder.value === 'asc' ? -1 : 1
    if (vA > vB) return sortOrder.value === 'asc' ? 1 : -1
    if (sortKey.value === 'date') {
      const idOrder = Number(a.id) - Number(b.id)
      return sortOrder.value === 'asc' ? idOrder : -idOrder
    }
    return 0
  })
})

// Keep pagination total in sync without a side effect inside a computed.
watch(
  sortedMovements,
  (list) => {
    filters.totalCount.value = list.length
  },
  { immediate: true },
)

const paginatedMovements = computed(() => {
  const start = (filters.page.value - 1) * filters.perPage.value
  const end = start + filters.perPage.value
  return sortedMovements.value.slice(start, end)
})

const chartData = computed(() => {
  const reversed = [...sortedMovements.value].reverse()
  return {
    labels: reversed.map((m) => formatDate(m.date, { day: 'numeric', month: 'short' })),
    datasets: [
      {
        label: 'الرصيد',
        backgroundColor: 'rgba(59, 130, 246, 0.05)',
        borderColor: '#3b82f6',
        data: reversed.map((m) => m.balance),
        fill: true,
        tension: 0.4,
        pointRadius: 0,
        pointHoverRadius: 4,
        borderWidth: 2,
      },
    ],
  }
})

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: { display: false },
    tooltip: {
      backgroundColor: '#1e293b',
      padding: 12,
      titleFont: { family: 'Cairo', size: 12 },
      bodyFont: { family: 'Cairo', size: 11 },
      cornerRadius: 8,
    },
  },
  scales: {
    y: {
      grid: { color: '#f1f5f9', drawBorder: false },
      ticks: { font: { family: 'Cairo', size: 10, weight: 'bold' }, color: '#94a3b8' },
    },
    x: {
      grid: { display: false },
      ticks: { font: { family: 'Cairo', size: 10, weight: 'bold' }, color: '#94a3b8' },
    },
  },
}

const fetchReport = async () => {
  isLoading.value = true
  try {
    const pId = selectedProduct.value?.id || null
    const bId = selectedBranch.value !== 'all' ? String(selectedBranch.value) : undefined
    let apiData = await reportsStore.fetchInventoryMovements(
      startDate.value,
      endDate.value,
      pId,
      movementType.value,
      bId,
    )
    if (apiData?.data) apiData = apiData.data
    if (apiData?.data) apiData = apiData.data
    if (Array.isArray(apiData)) {
      movements.value = apiData
      openingBalance.value = 0
      finalBalance.value = movements.value.at(-1)?.balance || 0
      currentValuation.value = 0
    } else {
      movements.value = (apiData?.items || apiData?.movements || []).map((item) => ({
        ...item,
        quantity: Number(item.quantity) || 0,
        in: Number(item.in) || 0,
        out: Number(item.out) || 0,
        balance: Number(item.balance) || 0,
        cost: Number(item.cost) || 0,
      }))
      openingBalance.value = Number(apiData?.openingBalance) || 0
      finalBalance.value =
        Number(apiData?.finalBalance) || movements.value.at(-1)?.balance || openingBalance.value
      currentValuation.value = Number(apiData?.valuation) || 0
    }
  } catch (err) {
    console.error('[InventoryMovementsReport] load failed:', err)
    movements.value = []
    openingBalance.value = 0
    finalBalance.value = 0
    currentValuation.value = 0
  } finally {
    isLoading.value = false
  }
}

const exportCsv = () => {
  const columns = [
    ['date', 'التاريخ'],
    ['reference', 'المرجع'],
    ['product', 'المنتج'],
    ['tracking', 'السيريال / الدفعة والصلاحية'],
    ['route', 'مسار التحويل'],
    ['type', 'النوع'],
    ['in', 'وارد'],
    ['out', 'صادر'],
    ['balance', 'الرصيد'],
    ['notes', 'ملاحظات'],
    ['cost', 'التكلفة'],
  ]
  const escapeCsv = (value) => `"${String(value ?? '').replaceAll('"', '""')}"`
  const rows = [
    columns.map(([, label]) => escapeCsv(label)).join(','),
    ...sortedMovements.value.map((movement) =>
      columns
        .map(([key]) =>
          escapeCsv(
            key === 'route'
              ? getMovementRouteLabel(movement)
              : key === 'tracking'
                ? getMovementTrackingLabel(movement)
                : formatMovementField(movement, key),
          ),
        )
        .join(','),
    ),
  ]
  const blob = new Blob(['\uFEFF', rows.join('\r\n')], { type: 'text/csv;charset=utf-8' })
  const url = window.URL.createObjectURL(blob)
  const anchor = document.createElement('a')
  anchor.href = url
  anchor.download = `inventory_${getLocalTimestamp()}.csv`
  anchor.click()
  setTimeout(() => window.URL.revokeObjectURL(url), 0)
}

const formatCurrency = formatCurrencyLocale
const formatNumber = formatNumberEnUS
const formatDate = (v, o = {}) => formatDateUsingNativeLocale(v, 'en-US', o)
const movementValue = (mv) => (Number(mv.in || 0) - Number(mv.out || 0)) * Number(mv.cost || 0)
const movementQuantity = (movement) => Number(movement.in || 0) + Number(movement.out || 0)
const hasSingleSerialForMultipleUnits = (movement) =>
  Boolean(movement.serial) && movementQuantity(movement) > 1
const getMovementTypeClass = (t) =>
  ({
    purchase: 'text-emerald-600 border-emerald-100 bg-emerald-50',
    sale: 'text-blue-600 border-blue-100 bg-blue-50',
    saleCancel: 'text-rose-600 border-rose-100 bg-rose-50',
    sale_cancel: 'text-rose-600 border-rose-100 bg-rose-50',
    openingBalanceReversal: 'text-rose-600 border-rose-100 bg-rose-50',
    opening_balance_reversal: 'text-rose-600 border-rose-100 bg-rose-50',
    initialStock: 'text-indigo-600 border-indigo-100 bg-indigo-50',
    initial_stock: 'text-indigo-600 border-indigo-100 bg-indigo-50',
    return: 'text-amber-600 border-amber-100 bg-amber-50',
    adjustment: 'text-purple-600 border-purple-100 bg-purple-50',
    inventory_adjustment: 'text-purple-600 border-purple-100 bg-purple-50',
    transferIn: 'text-cyan-700 border-cyan-100 bg-cyan-50',
    transfer_in: 'text-cyan-700 border-cyan-100 bg-cyan-50',
    transferOut: 'text-violet-700 border-violet-100 bg-violet-50',
    transfer_out: 'text-violet-700 border-violet-100 bg-violet-50',
  })[t] || 'text-slate-400 bg-slate-50 border-slate-100'
const getMovementTypeLabel = (t) =>
  ({
    purchase: 'مشتريات',
    sale: 'مبيعات',
    saleCancel: 'إلغاء بيع',
    return: 'مرتجع',
    adjustment: 'تسوية مخزون',
    inventory_adjustment: 'تسوية مخزون',
    initialStock: 'إدخال مخزون أولي',
    openingBalance: 'رصيد افتتاحي',
    openingBalanceManual: 'رصيد افتتاحي يدوي',
    openingBalanceBulk: 'رصيد افتتاحي دفعي',
    openingBalanceReversal: 'عكس رصيد افتتاحي',
    transferIn: 'تحويل وارد',
    transferOut: 'تحويل صادر',
    sale_cancel: 'إلغاء بيع',
    opening_balance_reversal: 'عكس رصيد افتتاحي',
    opening_balance: 'رصيد افتتاحي',
    opening_balance_manual: 'رصيد افتتاحي يدوي',
    opening_balance_bulk: 'رصيد افتتاحي دفعي',
    initial_stock: 'إدخال مخزون أولي',
    transfer_in: 'تحويل وارد',
    transfer_out: 'تحويل صادر',
  })[t] || 'حركة أخرى'
const getReferenceLabel = (reference) => {
  if (!reference) return '—'
  const [kind, ...idParts] = String(reference || '').split('#')
  const labels = {
    sale: 'فاتورة مبيعات',
    purchase: 'فاتورة مشتريات',
    return: 'مرتجع',
    initialStock: 'إدخال مخزون أولي',
    openingBalance: 'رصيد افتتاحي',
    openingBalanceManual: 'رصيد افتتاحي يدوي',
    openingBalanceBulk: 'رصيد افتتاحي دفعي',
    openingBalanceReversal: 'عكس رصيد افتتاحي',
    transfer: 'تحويل مخزون',
    opening_balance: 'رصيد افتتاحي',
    opening_balance_manual: 'رصيد افتتاحي يدوي',
    opening_balance_bulk: 'رصيد افتتاحي دفعي',
    opening_balance_reversal: 'عكس رصيد افتتاحي',
    initial_stock: 'إدخال مخزون أولي',
    adjustment: 'تسوية مخزون',
    inventory_adjustment: 'تسوية مخزون',
  }
  const label = labels[kind] || 'مستند'
  return idParts.length ? `${label} #${idParts.join('#')}` : label
}
const formatMovementField = (movement, key) => {
  if (key === 'reference') return getReferenceLabel(movement.reference)
  if (key === 'type') return getMovementTypeLabel(movement.type)
  return movement[key]
}
const getMovementRouteLabel = (movement) => {
  if (!['transferIn', 'transferOut', 'transfer_in', 'transfer_out'].includes(movement.type))
    return '—'
  return `من ${movement.fromBranch || 'فرع المصدر'} إلى ${movement.toBranch || 'فرع الوجهة'}`
}
const getMovementTrackingLabel = (movement) =>
  [
    movement.serial ? `سيريال: ${movement.serial}` : '',
    movement.batchNumber ? `دفعة: ${movement.batchNumber}` : '',
    movement.expiryDate ? `الصلاحية: ${movement.expiryDate}` : '',
  ]
    .filter(Boolean)
    .join(' · ') || '—'
const handleSort = (key) => {
  if (sortKey.value === key) sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc'
  else {
    sortKey.value = key
    sortOrder.value = 'asc'
  }
}
const setDateRange = (r) => {
  const end = new Date()
  let start = new Date()
  if (r === 'week') start.setDate(end.getDate() - 7)
  else start.setMonth(end.getMonth() - 1)
  endDate.value = getLocalDateISO(end)
  startDate.value = getLocalDateISO(start)
}

let productSearchTimer = null
const onProductInput = async () => {
  showProductDropdown.value = true
  clearTimeout(productSearchTimer)
  productSearchTimer = setTimeout(async () => {
    try {
      const result = await productStore.searchProducts({
        query: productQuery.value,
        branchId: selectedBranch.value !== 'all' ? selectedBranch.value : undefined,
        limit: 50,
      })
      if (result.status === 'success' && Array.isArray(result.data))
        productResults.value = result.data
      else productResults.value = []
    } catch {
      productResults.value = []
    }
  }, 300)
}
const onProductFocus = () => {
  if (!productResults.value.length && productQuery.value) onProductInput()
  showProductDropdown.value = true
}
const selectProduct = (p) => {
  selectedProduct.value = p
  productQuery.value = p.name
  showProductDropdown.value = false
  fetchReport()
}
const clearSelectedProduct = () => {
  selectedProduct.value = null
  productQuery.value = ''
  showProductDropdown.value = false
  fetchReport()
}

const getReferenceRoute = (m) => {
  const ref = m.reference || ''
  if (!ref.includes('#')) return null
  const [kind, id] = ref.split('#')
  const map = { sale: 'SalesHistory', return: 'ReturnsHistory', purchase: 'PurchaseHistory' }
  return map[kind] ? { name: map[kind], query: { id: Number(id) } } : null
}

onMounted(async () => {
  await Promise.all([fetchSettings(), branchStore.fetchBranches().catch(() => {})])
  isReportInitialized.value = true
  fetchReport()
})

watch([startDate, endDate, movementType, selectedBranch], () => {
  if (!isReportInitialized.value) return
  clearTimeout(debounceTimer)
  debounceTimer = setTimeout(fetchReport, 700)
})
</script>

<style scoped>
.filter-input-v2 {
  @apply focus:ring-4 focus:ring-blue-500/5;
}

.metadata-label {
  @apply mb-1;
}

.status-badge {
  @apply px-2 py-0.5 rounded text-[9px] font-bold border inline-flex items-center justify-center;
}

.animate-fadeIn {
  animation: fadeInRise 0.4s ease-out;
}

/* Dropdown Animation */
.dropdown-enter-active {
  animation: dropdownIn 0.2s ease-out;
}
</style>
