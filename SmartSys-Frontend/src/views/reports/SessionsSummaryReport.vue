<template>
  <div
    class="min-h-screen bg-[#fafafa] text-slate-900 font-sans antialiased selection:bg-blue-100"
    dir="rtl"
  >
    <PageLoadingBar :active="isLoading" />

    <div class="max-w-[1600px] mx-auto p-6 lg:p-10 space-y-8">
      <PageHeader
        :breadcrumb="breadcrumb"
        title="تقرير ملخص الجلسات"
        description="تحليل أداء الورديات، التدفقات النقدية، وفروقات الخزينة اليومية"
        :branches="branches"
        :selectedBranch="selectedBranch === 'all' ? null : selectedBranch"
        :hasExplicitSelection="true"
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
            @click="fetchSessions"
          />
        </template>
      </PageHeader>

      <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <StatCardB
          v-for="kpi in [
            {
              label: 'إجمالي الجلسات',
              val: totalItems,
              icon: 'fa-layer-group',
              color: 'text-blue-600',
              bg: 'bg-blue-50',
            },
            {
              label: 'المبيعات المتوقعة',
              val: formatCurrency(sessions.reduce((s, v) => s + (v.expectedCash || 0), 0)),
              icon: 'fa-cash-register',
              color: 'text-emerald-600',
              bg: 'bg-emerald-50',
            },
            {
              label: 'صافي الفروقات',
              val: formatCurrency(sessions.reduce((s, v) => s + (v.varianceAmount || 0), 0)),
              icon: 'fa-scale-unbalanced',
              color: 'text-rose-600',
              bg: 'bg-rose-50',
            },
            {
              label: 'جلسات نشطة',
              val: sessions.filter((s) => s.status === 'open').length,
              icon: 'fa-clock',
              color: 'text-amber-600',
              bg: 'bg-amber-50',
            },
          ]"
          :key="kpi.label"
          :label="kpi.label"
          :value="kpi.val"
          :icon="kpi.icon"
          :bg="kpi.bg"
          :color="kpi.color"
          mono
        />
      </section>

      <section class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="p-6 space-y-6">
          <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div class="space-y-1.5 group">
              <label class="metadata-label">من تاريخ</label>
              <div class="relative">
                <input
                  ref="fromDateRef"
                  type="date"
                  v-model="fromDate"
                  class="filter-input-v3 font-mono"
                  style="padding-left: 2rem"
                />
                <i
                  @click="fromDateRef?.showPicker?.()"
                  class="fas fa-calendar absolute left-3 top-1/2 -translate-y-1/2 text-slate-300 group-hover:text-blue-500 transition-colors text-[10px] cursor-pointer hover:text-blue-600"
                ></i>
              </div>
            </div>
            <div class="space-y-1.5 group">
              <label class="metadata-label">إلى تاريخ</label>
              <div class="relative">
                <input
                  ref="toDateRef"
                  type="date"
                  v-model="toDate"
                  class="filter-input-v3 font-mono"
                  style="padding-left: 2rem"
                />
                <i
                  @click="toDateRef?.showPicker?.()"
                  class="fas fa-calendar-check absolute left-3 top-1/2 -translate-y-1/2 text-slate-300 group-hover:text-blue-500 transition-colors text-[10px] cursor-pointer hover:text-blue-600"
                ></i>
              </div>
            </div>
            <div class="space-y-1.5">
              <label class="metadata-label">الفرع / المستودع</label>
              <select
                v-if="canSelectBranch"
                v-model="branchId"
                class="filter-input-v3 appearance-none font-bold"
              >
                <option value="">كل الفروع</option>
                <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option>
              </select>
              <input
                v-else
                :value="
                  branches.find((branch) => String(branch.id) === String(branchId))?.name ||
                  'فرع المستخدم'
                "
                class="filter-input-v3 font-bold"
                disabled
              />
            </div>
            <div class="space-y-1.5">
              <label class="metadata-label">الموظف (الكاشير)</label>
              <select v-model="cashierId" class="filter-input-v3 appearance-none font-bold">
                <option value="">كل الموظفين</option>
                <option v-for="c in cashiers" :key="c.id" :value="c.id">{{ c.name }}</option>
              </select>
            </div>
          </div>

          <div
            class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end pt-4 border-t border-slate-50"
          >
            <div class="space-y-1.5">
              <label class="metadata-label">جهاز نقطة البيع</label>
              <select v-model="terminalId" class="filter-input-v3 appearance-none font-bold">
                <option value="">كل الأجهزة</option>
                <option v-for="t in terminals" :key="t.id" :value="t.id">{{ t.name }}</option>
              </select>
            </div>
            <div class="space-y-1.5">
              <label class="metadata-label">حالة المطابقة</label>
              <select v-model="hasVariance" class="filter-input-v3 appearance-none font-bold">
                <option value="">الكل</option>
                <option value="true">يوجد عجز أو زيادة</option>
                <option value="false">مطابق تماماً</option>
              </select>
            </div>
            <div class="flex items-center gap-2">
              <button
                @click="resetFilters"
                class="h-9 px-4 rounded-md bg-slate-100 text-slate-600 text-[11px] font-bold hover:bg-slate-200 transition-all uppercase tracking-widest"
              >
                مسح
              </button>
              <button
                @click="fetchSessions"
                class="h-9 flex-1 bg-slate-900 text-white rounded-md text-[11px] font-bold uppercase tracking-widest hover:bg-black transition-all shadow-sm"
              >
                تطبيق الفلترة
              </button>
            </div>
          </div>
        </div>
      </section>

      <div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-sm relative">
        <div class="overflow-x-auto">
          <table class="w-full text-right border-collapse">
            <thead>
              <tr class="bg-slate-50/50 border-b border-slate-200">
                <th
                  class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest"
                >
                  الوقت والتاريخ والمدة
                </th>
                <th
                  class="px-4 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest"
                >
                  الموقع والمحطة
                </th>
                <th
                  class="px-4 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest"
                >
                  الموظف
                </th>
                <th
                  class="px-4 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-center"
                >
                  الافتتاحي
                </th>
                <th
                  class="px-4 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-center"
                >
                  المتوقع
                </th>
                <th
                  class="px-4 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-center"
                >
                  الفعلي
                </th>
                <th
                  class="px-4 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-center"
                >
                  الفرق
                </th>
                <th
                  class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-center"
                >
                  الحالة
                </th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 font-medium text-xs">
              <template v-if="isLoading && !isExporting">
                <tr v-for="n in 6" :key="n" class="animate-pulse">
                  <td v-for="m in 8" :key="m" class="px-6 py-4">
                    <div class="h-3 bg-slate-100 rounded w-full"></div>
                  </td>
                </tr>
              </template>

              <tr
                v-for="session in paginatedSessions"
                :key="session.id"
                class="hover:bg-blue-50/20 transition-all group"
              >
                <td class="px-6 py-4">
                  <div class="flex flex-col gap-1">
                    <span class="font-bold text-slate-900">{{
                      formatDate(session.startTime)
                    }}</span>
                    <span
                      class="text-[9px] font-bold text-slate-400 uppercase font-mono tracking-tighter"
                    >
                      DURATION: {{ formatDuration(session.startTime, session.endTime) }}
                    </span>
                  </div>
                </td>
                <td class="px-4 py-4">
                  <div class="flex flex-col gap-1">
                    <span class="text-slate-700 font-bold">{{
                      getSessionBranchName(session)
                    }}</span>
                    <span
                      class="text-[10px] text-blue-500 font-bold uppercase tracking-widest flex items-center gap-1.5"
                    >
                      <i class="fas fa-desktop opacity-30"></i> {{ session.terminalName || '-' }}
                    </span>
                  </div>
                </td>
                <td class="px-4 py-4">
                  <div class="font-bold text-slate-800">{{ session.cashierName || '-' }}</div>
                  <div
                    v-if="session.closedByName"
                    class="text-[9px] text-slate-400 font-medium mt-1"
                  >
                    بإشراف: {{ session.closedByName }}
                  </div>
                </td>
                <td class="px-4 py-4 text-center font-mono font-bold text-slate-400">
                  {{ formatCurrency(session.openingCashAmount) }}
                </td>
                <td class="px-4 py-4 text-center font-mono font-bold text-slate-600">
                  {{ formatCurrency(session.expectedCash) }}
                </td>
                <td
                  class="px-4 py-4 text-center font-mono font-bold text-slate-900 bg-slate-50/50 group-hover:bg-white transition-colors"
                >
                  {{ formatCurrency(session.actualCash) }}
                </td>
                <td class="px-4 py-4 text-center">
                  <div
                    :class="[
                      session.varianceAmount === 0
                        ? 'text-slate-300'
                        : session.varianceAmount < 0
                          ? 'text-rose-600'
                          : 'text-emerald-600',
                    ]"
                    class="font-bold font-mono tracking-tighter text-sm"
                  >
                    {{ formatCurrency(session.varianceAmount) }}
                  </div>
                </td>
                <td class="px-6 py-4">
                  <div class="flex items-center justify-center gap-3">
                    <span
                      :class="[
                        session.status === 'closed'
                          ? 'bg-slate-100 text-slate-600 border-slate-200'
                          : 'bg-amber-50 text-amber-600 border-amber-200',
                      ]"
                      class="px-2 py-0.5 rounded text-[9px] font-bold border uppercase tracking-tighter"
                    >
                      {{ session.status === 'closed' ? 'مؤرشفة' : 'نشطة' }}
                    </span>
                    <div class="flex items-center gap-1.5">
                      <button
                        @click="viewSessionDetails(session)"
                        class="w-8 h-8 rounded-lg border border-slate-200 text-slate-400 hover:text-blue-600 hover:border-blue-200 transition-all flex items-center justify-center"
                      >
                        <i class="fas fa-eye text-[10px]"></i>
                      </button>
                      <button
                        @click="exportSession(session)"
                        :disabled="isExporting"
                        class="w-8 h-8 rounded-lg border border-slate-200 text-slate-400 hover:text-emerald-600 hover:border-emerald-200 transition-all flex items-center justify-center"
                      >
                        <i class="fas fa-file-export text-[10px]"></i>
                      </button>
                    </div>
                  </div>
                </td>
              </tr>

              <!-- Empty State: لا توجد جلسات -->
              <tr v-if="!paginatedSessions.length && !isLoading" class="text-center">
                <td colspan="8" class="py-24 text-slate-300">
                  <i class="fas fa-receipt text-3xl mb-4 opacity-20"></i>
                  <p class="text-xs font-bold uppercase tracking-widest">
                    لا توجد جلسات مسجلة لهذه الفترة
                  </p>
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
            إجمالي <span class="text-slate-900">{{ totalItems }}</span> جلسة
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
      </div>
    </div>

    <BaseModal
      :show="showTransactionDetails && !!selectedSession"
      @close="closeSessionDetails"
      maxWidth="4xl"
      variant="modern"
    >
      <template #header>
        <div class="flex items-center gap-4">
          <div
            class="w-10 h-10 rounded-lg border border-blue-100 bg-blue-50 flex items-center justify-center text-blue-600 shadow-sm shrink-0"
          >
            <i class="fas fa-receipt text-base"></i>
          </div>
          <div>
            <h3 class="text-sm font-bold text-slate-700 uppercase">
              تحليل الجلسة المالية #{{ selectedSession?.session.id }}
            </h3>
            <p class="text-[9px] text-slate-400 font-mono mt-1 uppercase tracking-tighter">
              {{ formatDateTime(selectedSession?.session.startTime) }}
            </p>
          </div>
        </div>
      </template>

      <div class="space-y-10">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
          <div
            v-for="info in [
              { l: 'الفرع', v: getSessionBranchName(selectedSession?.session) },
              { l: 'المحطة', v: selectedSession?.session.deviceName || 'غير محدد' },
              { l: 'الموظف المسئول', v: selectedSession?.session.closedByName || 'غير محدد' },
              {
                l: 'الحالة',
                v: selectedSession?.session.status === 'closed' ? 'مغلقة ومرحلة' : 'نشطة حالياً',
                b:
                  selectedSession?.session.status === 'closed'
                    ? 'bg-slate-100 text-slate-600'
                    : 'bg-amber-50 text-amber-600',
              },
            ]"
            :key="info.l"
            class="p-4 rounded-xl bg-slate-50 border border-slate-200 flex flex-col justify-center space-y-1"
          >
            <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest">
              {{ info.l }}
            </p>
            <span
              v-if="info.b"
              :class="[info.b]"
              class="px-2 py-0.5 rounded text-[9px] font-bold border w-fit uppercase"
              >{{ info.v }}</span
            >
            <p v-else class="text-xs font-bold text-slate-900">{{ info.v }}</p>
          </div>
        </div>

        <!-- Financial Reconciliation: Professional Logic Box -->
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-sm">
          <div
            class="px-6 py-3 bg-slate-50/50 border-b border-slate-100 flex items-center justify-between"
          >
            <h4
              class="text-[10px] font-bold text-slate-900 uppercase tracking-[0.2em] flex items-center gap-2"
            >
              <i class="fas fa-calculator text-blue-500"></i> موازنة الدرج (Cash Audit)
            </h4>
          </div>
          <div class="p-8 grid grid-cols-1 md:grid-cols-3 gap-10">
            <div class="space-y-4">
              <div class="flex justify-between items-center text-[11px] font-medium">
                <span class="text-slate-400">الرصيد الافتتاحي</span
                ><span class="text-slate-900 font-mono">{{
                  formatCurrency(selectedSession?.calculated.openingBalance)
                }}</span>
              </div>
              <div
                class="flex justify-between items-center text-[11px] font-medium text-emerald-600"
              >
                <span>المتحصلات النقدية (+)</span
                ><span class="font-mono"
                  >+{{ formatCurrency(selectedSession?.totals.cashIn) }}</span
                >
              </div>
              <div
                class="flex justify-between items-center text-[11px] font-medium text-rose-500 pb-3 border-b border-slate-50"
              >
                <span>إجمالي المصروفات (-)</span
                ><span class="font-mono"
                  >-{{ formatCurrency(selectedSession?.totals.cashOut) }}</span
                >
              </div>
            </div>

            <div
              class="flex flex-col items-center justify-center text-center p-6 bg-slate-50 rounded-xl border border-slate-100 shadow-inner"
            >
              <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mb-2">
                النقد المتوقع محاسبياً
              </p>
              <p class="text-2xl font-bold font-mono tracking-tighter text-slate-900">
                {{ formatCurrency(selectedSession?.calculated.expectedCash) }}
              </p>
            </div>

            <div
              class="flex flex-col items-center justify-center text-center p-6 bg-slate-900 rounded-xl text-white shadow-xl relative overflow-hidden"
            >
              <div
                class="absolute top-0 right-0 w-20 h-20 bg-white/5 rounded-full -translate-x-4 -translate-y-4"
              ></div>
              <p class="text-[9px] font-bold text-blue-400 uppercase tracking-widest mb-2">
                النقد الفعلي المستلم
              </p>
              <p class="text-2xl font-bold font-mono tracking-tighter leading-none">
                {{ formatCurrency(selectedSession?.session.closingCashAmount) }}
              </p>
              <div
                class="mt-4 pt-3 border-t border-white/10 w-full flex items-center justify-center gap-2"
              >
                <span
                  :class="[
                    selectedSession?.calculated.varianceAmount === 0
                      ? 'text-white/40'
                      : 'text-rose-400',
                  ]"
                  class="text-[10px] font-bold uppercase tracking-tight"
                  >الفرق: {{ formatCurrency(selectedSession?.calculated.varianceAmount) }}</span
                >
                <i
                  :class="
                    selectedSession?.calculated.varianceAmount === 0
                      ? 'fas fa-check-circle text-emerald-400'
                      : 'fas fa-triangle-exclamation text-rose-400'
                  "
                  class="text-[9px]"
                ></i>
              </div>
            </div>
          </div>
          <div v-if="selectedSession?.session.varianceReason" class="px-8 pb-6">
            <div
              class="p-4 bg-amber-50 border border-amber-100 rounded-lg text-xs font-bold text-amber-800 italic leading-relaxed"
            >
              <i class="fas fa-quote-right ml-2 opacity-30"></i> تبرير الفرق:
              {{ selectedSession?.session.varianceReason }}
            </div>
          </div>
        </div>

        <div class="space-y-4">
          <h4 class="text-[10px] font-bold text-slate-400 uppercase tracking-[0.2em] px-1">
            سجل حركات دفتر اليومية للجلسة
          </h4>
          <div class="border border-slate-200 rounded-xl overflow-hidden shadow-sm">
            <table class="w-full text-right text-[11px] font-medium border-collapse">
              <thead>
                <tr
                  class="bg-slate-50/80 border-b border-slate-200 text-slate-400 font-bold uppercase tracking-widest"
                >
                  <th class="px-6 py-4">الوقت</th>
                  <th class="px-4 py-4">نوع الحركة</th>
                  <th class="px-4 py-4 text-left">المبلغ</th>
                  <th class="px-6 py-4">المرجع</th>
                  <th class="px-6 py-4">الملاحظات</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <template v-if="!selectedSession?.transactions?.length">
                  <tr>
                    <td colspan="5" class="py-12 text-center text-slate-300">
                      <i class="fas fa-inbox text-2xl mb-2 opacity-20"></i>
                      <p class="text-[10px] font-bold uppercase tracking-widest">
                        لا توجد حركات مالية مسجلة لهذه الجلسة
                      </p>
                    </td>
                  </tr>
                </template>
                <tr
                  v-for="tx in selectedSession?.transactions"
                  :key="tx.id"
                  class="hover:bg-slate-50 transition-colors"
                >
                  <td class="px-6 py-3 font-mono font-bold text-slate-400">
                    {{ formatDateTime(tx.createdAt) }}
                  </td>
                  <td class="px-4 py-3">
                    <span
                      class="px-2 py-0.5 rounded bg-slate-100 text-[10px] font-bold text-slate-600 uppercase"
                      >{{ getTransactionTypeLabel(tx.type) }}</span
                    >
                  </td>
                  <td
                    class="px-4 py-3 text-left font-mono font-bold"
                    :class="isExpense(tx.type) ? 'text-rose-600' : 'text-emerald-600'"
                  >
                    {{ isExpense(tx.type) ? '-' : '+' }}{{ formatCurrency(tx.amount) }}
                  </td>
                  <td class="px-6 py-3 font-bold text-blue-600 uppercase">
                    <span v-if="tx.referenceType && tx.referenceId" class="font-mono"
                      >{{ tx.referenceType }}#{{ tx.referenceId }}</span
                    ><span v-else class="text-slate-400">--</span>
                  </td>
                  <td class="px-6 py-3 text-slate-500 italic max-w-xs truncate">
                    {{ tx.notes || '--' }}
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <template #footer>
        <div class="flex items-center justify-end w-full">
          <div class="flex gap-2">
            <button @click="closeSessionDetails" class="px-6 h-9 text-xs font-bold text-slate-500">
              إغلاق
            </button>
            <button
              v-if="selectedSession?.session.status === 'closed'"
              @click="exportSession(selectedSession?.session)"
              :disabled="isExporting"
              class="px-8 h-9 bg-slate-900 text-white rounded-md text-[10px] font-bold uppercase tracking-widest shadow-lg active:scale-95 transition-all flex items-center gap-2"
            >
              <i v-if="!isExporting" class="fas fa-file-csv"></i>
              <i v-else class="fas fa-spinner fa-spin"></i>
              تصدير التقرير
            </button>
          </div>
        </div>
      </template>
    </BaseModal>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import BaseModal from '@/components/BaseModal.vue'
import StatCardB from '@/components/ui/StatCardB.vue'
import { formatCurrency, getLocalDateISO, formatDateTime } from '@/utils'

import { useSessionStore } from '@/stores/session/sessionStore'
import { downloadCSV } from '@/utils'
import { useToast } from '@/composables/useToast'
import { useBranchStore } from '@/stores/branch/branchStore'
import { useBranchIsolation } from '@/composables/useBranchIsolation'
import { useAuthStore } from '@/stores/auth/authStore'
import { useBreadcrumb } from '@/composables/useBreadcrumb'
import { useTableFilters } from '@/composables/useTableFilters'
import PageHeader from '@/components/PageHeader.vue'
import LoadingButton from '@/components/ui/LoadingButton.vue'
import PaginationControls from '@/components/ui/PaginationControls.vue'

const toast = useToast()
const { showToast } = toast
const branchStore = useBranchStore()
const authStore = useAuthStore()
const canSelectBranch = useBranchIsolation().isExempt
const sessionStore = useSessionStore()
const { breadcrumb } = useBreadcrumb()

const isLoading = ref(true)
const error = ref(null)
const sessions = ref([])
const totalItems = ref(0)

// Pagination (using useTableFilters composable)
const filters = useTableFilters('sessions_summary_filters')

const selectedSession = ref(null)
const showTransactionDetails = ref(false)
const isExporting = ref(false)

const fromDate = ref('')
const toDate = ref('')
const fromDateRef = ref(null)
const toDateRef = ref(null)
const branchId = computed({
  get: () =>
    canSelectBranch.value ? (branchStore.selectedBranchId ?? '') : (authStore.user?.branchId ?? ''),
  set: (value) => {
    if (canSelectBranch.value) {
      branchStore.setSelectedBranch(value === '' ? null : value)
    }
  },
})
const cashierId = ref('')
const terminalId = ref('')
const hasVariance = ref('')

const branches = computed(() => branchStore.branches)
const getSessionBranchName = (session) => {
  if (session?.branchName) return session.branchName
  const sessionBranchId = session?.branchId ?? session?.branch_id
  return branches.value.find((branch) => String(branch.id) === String(sessionBranchId))?.name || '—'
}
const selectedBranch = computed({
  get: () => branchId.value || 'all',
  set: (value) => {
    branchId.value = value === 'all' ? '' : value
  },
})
const cashiers = ref([])
const terminals = ref([])

// Keep pagination total in sync without a side effect inside a computed.
watch(
  sessions,
  (list) => {
    filters.totalCount.value = list.length
  },
  { immediate: true },
)

const paginatedSessions = computed(() => {
  const start = (filters.page.value - 1) * filters.perPage.value
  const end = start + filters.perPage.value
  return sessions.value.slice(start, end)
})

const formatDate = (dateString) => {
  if (!dateString) return ''
  return new Date(dateString).toLocaleDateString('en-US', {
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
  })
}
const formatDuration = (start, end) => {
  if (!start || !end) return '-'
  const startDate = new Date(start)
  const endDate = new Date(end)
  const diffMs = endDate - startDate
  const hours = Math.floor(diffMs / (1000 * 60 * 60))
  const minutes = Math.floor((diffMs % (1000 * 60 * 60)) / (1000 * 60))
  return `${hours} س ${minutes} د`
}

const fetchSessions = async () => {
  try {
    isLoading.value = true
    error.value = null
    const params = {
      page: filters.page.value,
      perPage: filters.perPage.value,
      fromDate: fromDate.value || undefined,
      toDate: toDate.value || undefined,
      branchId: branchId.value || undefined,
      cashierId: cashierId.value || undefined,
      terminalId: terminalId.value || undefined,
      hasVariance: hasVariance.value || undefined,
    }
    const result = await sessionStore.fetchSessions(params)
    if (result.status === 'success') {
      sessions.value = result.data || []
      totalItems.value = result.total || sessions.value.length
    } else {
      error.value = result.message || 'فشل تحميل الجلسات'
      showToast(error.value, 'error')
    }
  } catch (err) {
    error.value = 'حدث خطأ أثناء جلب بيانات الجلسات'
    showToast(error.value, 'error')
  } finally {
    isLoading.value = false
  }
}

const viewSessionDetails = async (session) => {
  try {
    isLoading.value = true
    const result = await sessionStore.getSessionSummary(session.id)
    if (result.status === 'success') {
      selectedSession.value = { session: session, ...result.data }
      showTransactionDetails.value = true
    } else {
      showToast(result.message || 'فشل في تحميل تفاصيل الجلسة', 'error')
    }
  } catch (err) {
    showToast('فشل في تحميل تفاصيل الجلسة', 'error')
  } finally {
    isLoading.value = false
  }
}

const closeSessionDetails = () => {
  showTransactionDetails.value = false
  selectedSession.value = null
}

const exportSession = async (session) => {
  try {
    isExporting.value = true
    const result = await sessionStore.fetchSessions()
    if (result.status === 'success' && Array.isArray(result.data)) {
      const sessionData = result.data.find((s) => s.id === session.id)
      if (sessionData) {
        const fileName = `session_${session.id}_${getLocalDateISO(new Date())}.csv`
        const csvContent = `Session ID,Date,Status,Amount\n${session.id},${session.date},${session.status},${session.amount}`
        downloadCSV(csvContent, fileName)
        showToast('تم تصدير الجلسة بنجاح', 'success')
      }
    }
  } catch (err) {
    showToast('فشل في تصدير الجلسة', 'error')
  } finally {
    isExporting.value = false
  }
}

const getTransactionTypeLabel = (type) => {
  const types = {
    sale: 'بيع',
    expense: 'مصروف',
    income: 'إيراد',
    return_payment: 'رد نقدي لمرتجع مبيعات',
    returnPayment: 'رد نقدي لمرتجع مبيعات',
    return_receipt: 'تحصيل مرتجع مشتريات',
    returnReceipt: 'تحصيل مرتجع مشتريات',
    withdrawal: 'سحب',
    deposit: 'إيداع',
  }
  return types[type] || type
}

const isExpense = (type) => {
  return ['expense', 'return_payment', 'withdrawal'].includes(type)
}

const fetchDropdownData = async () => {
  try {
    cashiers.value = []
    terminals.value = []
  } catch (err) {
    console.error(err)
  }
}

const resetFilters = () => {
  fromDate.value = ''
  toDate.value = ''
  branchId.value = ''
  cashierId.value = ''
  terminalId.value = ''
  hasVariance.value = ''
  filters.page.value = 1
  fetchSessions()
}

onMounted(async () => {
  const endDate = new Date()
  const startDate = new Date()
  startDate.setDate(startDate.getDate() - 30)
  fromDate.value = getLocalDateISO(startDate)
  toDate.value = getLocalDateISO(endDate)
  await branchStore.initialize()
  await Promise.all([fetchSessions(), fetchDropdownData()])
})
</script>

<style scoped>
.filter-input-v3 {
  @apply h-9 w-full bg-white border border-slate-200 rounded-md px-3 text-[11px] font-bold text-slate-700 focus:ring-4 focus:ring-blue-500/5 focus:border-blue-500 outline-none transition-all;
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
.animate-modalIn {
  animation: modalIn 0.2s cubic-bezier(0.16, 1, 0.3, 1);
}
</style>
