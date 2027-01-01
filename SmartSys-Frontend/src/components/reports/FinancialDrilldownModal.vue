<template>
  <BaseModal
    :show="show"
    maxWidth="6xl"
    ariaLabel="تفاصيل الحركة المحاسبية"
    @close="$emit('close')"
  >
    <template #header>
      <div class="space-y-1">
        <h2 class="text-base font-bold text-slate-900">
          {{ view === 'entry' ? 'تفاصيل قيد اليومية' : 'حركات التدفق النقدي' }}
        </h2>
        <p v-if="view === 'list' && cashFlowLine" class="text-xs text-slate-500">
          {{ cashFlowLine.label }} — {{ cashFlowLine.accountCode }}
        </p>
        <p v-else-if="entryDetails?.entry" class="text-xs text-slate-500">
          قيد رقم {{ entryDetails.entry.id }} — {{ entryDetails.entry.entryDate }}
        </p>
      </div>
    </template>

    <div v-if="loading" class="py-12 text-center text-sm font-bold text-slate-500" role="status">
      جاري تحميل التفاصيل...
    </div>

    <div
      v-else-if="error"
      class="rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700"
      role="alert"
    >
      <p class="font-bold">{{ error }}</p>
      <button
        type="button"
        class="mt-3 rounded bg-rose-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-rose-700"
        @click="retry"
      >
        إعادة المحاولة
      </button>
    </div>

    <template v-else-if="view === 'list'">
      <div v-if="!items.length" class="py-12 text-center text-sm text-slate-400">
        لا توجد قيود مطابقة لهذه الحركة والفلاتر.
      </div>
      <template v-else>
        <div class="overflow-x-auto">
          <table class="w-full min-w-[850px] text-right text-xs">
            <thead class="border-b border-slate-200 bg-slate-50 text-slate-500">
              <tr>
                <th class="px-3 py-3">التاريخ</th>
                <th class="px-3 py-3">القيد / البيان</th>
                <th class="px-3 py-3">المرجع</th>
                <th class="px-3 py-3 text-left">وارد</th>
                <th class="px-3 py-3 text-left">صادر</th>
                <th class="px-3 py-3 text-left">الصافي</th>
                <th class="px-3 py-3">التنقل</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="item in items" :key="item.journalEntryId" class="hover:bg-slate-50">
                <td class="whitespace-nowrap px-3 py-3 font-mono text-slate-500">
                  {{ item.entryDate }}
                </td>
                <td class="px-3 py-3">
                  <button
                    type="button"
                    class="font-bold text-blue-700 underline decoration-dotted underline-offset-2 hover:text-blue-900"
                    @click="loadEntry(item.journalEntryId)"
                  >
                    قيد {{ item.journalEntryId }}
                  </button>
                  <p class="mt-1 max-w-xs truncate text-slate-500">
                    {{ item.entryDescription || '—' }}
                  </p>
                </td>
                <td class="px-3 py-3 text-slate-600">
                  {{ item.referenceType }} #{{ item.referenceId ?? '—' }}
                </td>
                <td class="px-3 py-3 text-left font-mono text-emerald-700">
                  {{ formatAmount(item.inflow) }}
                </td>
                <td class="px-3 py-3 text-left font-mono text-rose-700">
                  {{ formatAmount(item.outflow) }}
                </td>
                <td class="px-3 py-3 text-left font-mono font-bold">
                  {{ formatAmount(item.net) }}
                </td>
                <td class="px-3 py-3">
                  <button
                    v-if="sourceRoute(item)"
                    type="button"
                    class="whitespace-nowrap rounded border border-slate-200 px-2 py-1 text-[10px] font-bold text-slate-700 hover:bg-white"
                    @click="openSource(item)"
                  >
                    فتح المصدر
                  </button>
                  <span v-else class="text-slate-300">—</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div
          class="mt-5 flex items-center justify-between border-t border-slate-100 pt-4 text-xs text-slate-500"
        >
          <span
            >إجمالي القيود: {{ pagination.total }} — الصفحة {{ pagination.page }} من
            {{ pagination.pages }}</span
          >
          <div class="flex gap-2">
            <button
              type="button"
              class="rounded border border-slate-200 px-3 py-1.5 font-bold disabled:opacity-40"
              :disabled="pagination.page <= 1"
              @click="loadList(pagination.page - 1)"
            >
              السابقة
            </button>
            <button
              type="button"
              class="rounded border border-slate-200 px-3 py-1.5 font-bold disabled:opacity-40"
              :disabled="pagination.page >= pagination.pages"
              @click="loadList(pagination.page + 1)"
            >
              التالية
            </button>
          </div>
        </div>
      </template>
    </template>

    <template v-else-if="entryDetails?.entry">
      <div class="mb-5 grid grid-cols-1 gap-3 rounded-lg bg-slate-50 p-4 text-xs sm:grid-cols-3">
        <div>
          <span class="text-slate-400">البيان:</span>
          <strong>{{ entryDetails.entry.description || '—' }}</strong>
        </div>
        <div>
          <span class="text-slate-400">نوع المرجع:</span>
          <strong>{{ entryDetails.entry.referenceType || '—' }}</strong>
        </div>
        <div>
          <span class="text-slate-400">الحالة:</span>
          <strong>{{ entryDetails.entry.status || '—' }}</strong>
        </div>
      </div>

      <div class="mb-4 flex flex-wrap gap-2">
        <button
          v-if="entryDetails.entry.linkedEntryId"
          type="button"
          class="rounded border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs font-bold text-indigo-700 hover:bg-indigo-100"
          @click="loadEntry(entryDetails.entry.linkedEntryId)"
        >
          فتح القيد المرتبط #{{ entryDetails.entry.linkedEntryId }}
        </button>
        <button
          v-if="sourceRoute(entryDetails.source)"
          type="button"
          class="rounded border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-bold text-blue-700 hover:bg-blue-100"
          @click="openSource(entryDetails)"
        >
          فتح السجل الأصلي #{{ entryDetails.source.id }}
        </button>
        <button
          v-if="cashFlowLine"
          type="button"
          class="rounded border border-slate-200 px-3 py-2 text-xs font-bold text-slate-600 hover:bg-slate-50"
          @click="backToList"
        >
          العودة إلى الحركات
        </button>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full min-w-[700px] text-right text-xs">
          <thead class="border-b border-slate-200 bg-slate-50 text-slate-500">
            <tr>
              <th class="px-3 py-3">الحساب</th>
              <th class="px-3 py-3">البيان</th>
              <th class="px-3 py-3 text-left">مدين</th>
              <th class="px-3 py-3 text-left">دائن</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="(line, index) in entryDetails.lines" :key="`${line.accountId}-${index}`">
              <td class="px-3 py-3 font-bold">{{ line.accountCode }} — {{ line.accountName }}</td>
              <td class="px-3 py-3 text-slate-500">{{ line.description || '—' }}</td>
              <td class="px-3 py-3 text-left font-mono text-rose-700">
                {{ formatAmount(line.debitAmount) }}
              </td>
              <td class="px-3 py-3 text-left font-mono text-emerald-700">
                {{ formatAmount(line.creditAmount) }}
              </td>
            </tr>
          </tbody>
          <tfoot class="border-t-2 border-slate-200 bg-slate-50 font-bold">
            <tr>
              <td colspan="2" class="px-3 py-3">الإجمالي</td>
              <td class="px-3 py-3 text-left font-mono text-rose-700">
                {{ formatAmount(entryDetails.debitTotal) }}
              </td>
              <td class="px-3 py-3 text-left font-mono text-emerald-700">
                {{ formatAmount(entryDetails.creditTotal) }}
              </td>
            </tr>
          </tfoot>
        </table>
      </div>
    </template>
  </BaseModal>
</template>

<script setup>
import { ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import BaseModal from '@/components/BaseModal.vue'
import { reportsService } from '@/services/reports'
import { getFinancialSourceRoute } from '@/utils/financialSourceRoute'

const props = defineProps({
  show: { type: Boolean, default: false },
  cashFlowLine: { type: Object, default: null },
  startDate: { type: String, default: '' },
  endDate: { type: String, default: '' },
  branchId: { type: [String, Number], default: null },
  initialJournalEntryId: { type: [String, Number], default: null },
})
const emit = defineEmits(['close'])
const router = useRouter()
const view = ref('list')
const loading = ref(false)
const error = ref('')
const items = ref([])
const entryDetails = ref(null)
const activeEntryId = ref(null)
const pagination = ref({ page: 1, perPage: 50, total: 0, pages: 0 })
let requestVersion = 0

function formatAmount(value) {
  const amount = Number(value)
  return Number.isFinite(amount)
    ? amount.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
    : '—'
}

function sourceRoute(record) {
  return getFinancialSourceRoute(record?.source || record)
}

async function openSource(record) {
  const route = sourceRoute(record)
  if (!route) return
  emit('close')
  await router.push(route)
}

async function loadList(page = 1) {
  if (
    !props.cashFlowLine?.referenceType ||
    (!props.cashFlowLine?.accountId && !props.cashFlowLine?.accountCode)
  ) {
    error.value = 'بيانات الحساب أو نوع المرجع غير مكتملة.'
    return
  }

  const version = ++requestVersion
  loading.value = true
  error.value = ''
  view.value = 'list'
  entryDetails.value = null
  try {
    const response = await reportsService.getCashFlowDetails({
      referenceType: props.cashFlowLine.referenceType,
      accountId: props.cashFlowLine.accountId || undefined,
      accountCode: props.cashFlowLine.accountCode,
      startDate: props.startDate || undefined,
      endDate: props.endDate || undefined,
      branchId: props.branchId || undefined,
      page,
      perPage: pagination.value.perPage,
    })
    if (version !== requestVersion) return
    const envelope = response?.data
    const data = envelope?.data
    const pageData = data?.pagination || envelope?.meta
    if (!Array.isArray(data?.items) || !pageData) {
      throw new Error('استجابة تفاصيل التدفق النقدي غير مكتملة.')
    }
    items.value = data.items
    pagination.value = {
      page: pageData.page ?? pageData.currentPage ?? pageData.current_page ?? 1,
      perPage: pageData.perPage ?? pageData.per_page ?? pagination.value.perPage,
      total: pageData.total,
      pages: pageData.pages ?? pageData.lastPage ?? pageData.last_page ?? 0,
    }
  } catch (requestError) {
    if (version === requestVersion) {
      error.value =
        requestError?.response?.data?.message ||
        requestError?.message ||
        'تعذر تحميل تفاصيل التدفق النقدي.'
    }
  } finally {
    if (version === requestVersion) loading.value = false
  }
}

async function loadEntry(entryId) {
  const id = Number(entryId)
  if (!Number.isSafeInteger(id) || id <= 0) {
    error.value = 'معرف القيد غير صالح.'
    return
  }

  const version = ++requestVersion
  loading.value = true
  error.value = ''
  view.value = 'entry'
  activeEntryId.value = id
  entryDetails.value = null
  try {
    const response = await reportsService.getJournalEntryDetails(id, props.branchId)
    if (version !== requestVersion) return
    const data = response?.data?.data
    if (!data?.entry || !Array.isArray(data?.lines)) {
      throw new Error('استجابة تفاصيل القيد غير مكتملة.')
    }
    entryDetails.value = data
  } catch (requestError) {
    if (version === requestVersion) {
      error.value =
        requestError?.response?.data?.message || requestError?.message || 'تعذر تحميل تفاصيل القيد.'
    }
  } finally {
    if (version === requestVersion) loading.value = false
  }
}

function backToList() {
  loadList(pagination.value.page || 1)
}

function retry() {
  if (view.value === 'entry' && activeEntryId.value) {
    loadEntry(activeEntryId.value)
  } else {
    loadList(pagination.value.page || 1)
  }
}

watch(
  () => [
    props.show,
    props.cashFlowLine?.referenceType,
    props.cashFlowLine?.accountCode,
    props.cashFlowLine?.accountId,
    props.startDate,
    props.endDate,
    props.branchId,
    props.initialJournalEntryId,
  ],
  ([isOpen]) => {
    if (!isOpen) {
      requestVersion += 1
      return
    }
    if (props.initialJournalEntryId) {
      loadEntry(props.initialJournalEntryId)
    } else {
      loadList(1)
    }
  },
  { immediate: true },
)
</script>
