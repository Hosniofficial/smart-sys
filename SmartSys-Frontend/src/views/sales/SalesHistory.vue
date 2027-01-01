<template>
  <div
    class="min-h-screen bg-[#fafafa] text-slate-900 font-sans antialiased selection:bg-blue-100"
    dir="rtl"
  >
    <PageLoadingBar :active="isLoadingList || isLoadingDetails" />

    <div class="max-w-[1600px] mx-auto p-6 lg:p-10 space-y-8">
      <!-- Data Stale Warning Banner -->
      <transition name="slide-down">
        <div
          v-if="isDataStale"
          class="p-4 rounded-lg border-l-4 border-amber-400 bg-amber-50 flex items-start gap-3"
        >
          <i class="fas fa-exclamation-triangle text-amber-600 text-lg mt-0.5"></i>
          <div class="flex-1">
            <p class="text-sm font-bold text-amber-900">⚠️ تحذير: البيانات قد تكون قديمة</p>
            <p class="text-xs text-amber-700 mt-1">
              فشل تحديث البيانات. البيانات المعروضة أسفله قد لا تعكس أحدث التغييرات.
              <span v-if="lastSuccessfulUpdate" class="text-amber-600 font-bold"
                >آخر تحديث ناجح: {{ formatDateTime(lastSuccessfulUpdate) }}</span
              >
            </p>
            <button
              @click="fetchSalesHistory"
              class="mt-2 px-3 py-1 bg-amber-600 text-white text-xs font-bold rounded hover:bg-amber-700 transition-colors"
            >
              <i class="fas fa-redo ml-1"></i> إعادة محاولة
            </button>
          </div>
        </div>
      </transition>

      <PageHeader
        :breadcrumb="breadcrumb"
        title="سجل عمليات البيع"
        description="تتبع، فلترة، وإدارة جميع الفواتير الصادرة من النظام."
        :branches="canSelectBranch ? branches : []"
        :selectedBranch="selectedBranch"
        :hasExplicitSelection="hasExplicitBranchSelection"
        @branch-changed="onBranchChange"
      >
        <template #controls>
          <button
            @click="filters.showFilters.value = !filters.showFilters.value"
            :class="[
              filters.showFilters.value
                ? 'bg-slate-900 text-white'
                : 'bg-white text-slate-700 border-slate-200',
            ]"
            class="h-9 px-4 rounded-md border text-xs font-bold transition-all flex items-center gap-2 shadow-sm"
          >
            <i class="fas fa-filter text-[10px]"></i>
            {{ filters.showFilters.value ? 'إخفاء أدوات التصفية' : 'تصفية النتائج' }}
          </button>
        </template>
      </PageHeader>

      <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6">
        <StatCardB
          v-for="kpi in [
            {
              label: isCursorPagination ? 'الفواتير في الصفحة' : 'عدد الفواتير',
              val: isCursorPagination ? sales.length : filters.total.value,
              icon: 'fa-clipboard-list',
              color: 'text-blue-600',
              bg: 'bg-blue-50',
              show: true,
            },
            {
              label: isCursorPagination ? 'المبيعات في الصفحة' : 'إجمالي المبيعات شامل الضريبة',
              val: formatPrice(filters.kpiSum.value),
              icon: 'fa-file-invoice-dollar',
              color: 'text-emerald-600',
              bg: 'bg-emerald-50',
              show: true,
            },
            {
              label: 'إجمالي ضريبة المبيعات',
              val: formatPrice(filters.kpiTax.value),
              icon: 'fa-percent',
              color: 'text-indigo-600',
              bg: 'bg-indigo-50',
              show: !isCursorPagination && filters.kpiTax.value != null,
            },
            {
              label: 'إجمالي الخصومات',
              val: formatPrice(filters.kpiDiscount.value),
              icon: 'fa-tags',
              color: 'text-rose-600',
              bg: 'bg-rose-50',
              show: !isCursorPagination && filters.kpiDiscount.value != null,
            },
          ].filter((k) => k.show)"
          :key="kpi.label"
          :label="kpi.label"
          :value="kpi.val"
          :icon="kpi.icon"
          :bg="kpi.bg"
          :color="kpi.color"
          :card-shadow="false"
        />
      </section>

      <transition name="slide-down">
        <div
          v-if="filters.showFilters.value"
          class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden animate-fadeIn"
        >
          <div class="p-6 space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
              <div class="space-y-1.5">
                <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider"
                  >بحث سريع</label
                >
                <div class="relative">
                  <input
                    v-model="filters.searchQuery.value"
                    type="text"
                    class="filter-input"
                    style="padding-right: 2rem"
                    placeholder="رقم الفاتورة أو العميل..."
                  />
                  <i
                    class="fas fa-search absolute right-3 top-1/2 -translate-y-1/2 text-slate-300 text-[10px] pointer-events-none"
                  ></i>
                </div>
              </div>

              <div class="space-y-1.5">
                <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider"
                  >من تاريخ</label
                >
                <div class="relative">
                  <input
                    ref="dateFromRefLocal"
                    type="date"
                    v-model="filters.dateFrom.value"
                    class="filter-input"
                    style="padding-left: 2rem"
                  />
                  <i
                    @click="dateFromRefLocal?.showPicker?.()"
                    class="fas fa-calendar absolute left-3 top-1/2 -translate-y-1/2 cursor-pointer text-slate-300 hover:text-slate-500 transition-colors text-[10px]"
                  ></i>
                </div>
              </div>

              <div class="space-y-1.5">
                <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider"
                  >إلى تاريخ</label
                >
                <div class="relative">
                  <input
                    ref="dateToRefLocal"
                    type="date"
                    v-model="filters.dateTo.value"
                    class="filter-input"
                    style="padding-left: 2rem"
                  />
                  <i
                    @click="dateToRefLocal?.showPicker?.()"
                    class="fas fa-calendar absolute left-3 top-1/2 -translate-y-1/2 cursor-pointer text-slate-300 hover:text-slate-500 transition-colors text-[10px]"
                  ></i>
                </div>
              </div>

              <div class="space-y-1.5">
                <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider"
                  >حالة السداد</label
                >
                <select v-model="filters.statusFilter.value" class="filter-input appearance-none">
                  <option v-for="opt in statusOptions" :key="opt.value" :value="opt.value">
                    {{ opt.label }}
                  </option>
                </select>
              </div>
            </div>

            <div
              class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end pt-4 border-t border-slate-50"
            >
              <div class="md:col-span-2 space-y-1.5 relative">
                <label class="text-[10px] font-bold text-slate-400 uppercase tracking-wider"
                  >تصفية حسب العميل</label
                >
                <div class="relative">
                  <input
                    v-model="filters.customerSearch.value"
                    type="text"
                    class="filter-input"
                    style="padding-right: 2rem"
                    placeholder="ابحث عن عميل..."
                    @focus="filters.showCustomerDropdown.value = true"
                    @blur="filters.hideCustomerDropdown()"
                  />
                  <i
                    class="fas fa-user-circle absolute right-3 top-1/2 -translate-y-1/2 text-slate-300 text-[10px] pointer-events-none"
                  ></i>

                  <div
                    v-if="filters.showCustomerDropdown.value"
                    class="absolute z-50 w-full mt-1 bg-white border border-slate-200 rounded-lg shadow-xl max-h-48 overflow-auto"
                  >
                    <button
                      @mousedown.prevent="filters.clearCustomerFilter()"
                      class="w-full text-right px-4 py-2 text-[11px] hover:bg-slate-50 border-b border-slate-50 text-blue-600 font-bold"
                    >
                      جميع العملاء
                    </button>
                    <button
                      v-for="c in filteredCustomers"
                      :key="c.id"
                      @mousedown.prevent="filters.setCustomerFilter(c.id, c.name || c.customerName)"
                      class="w-full text-right px-4 py-2 text-[11px] hover:bg-slate-50 border-b border-slate-50 last:border-0 font-medium"
                    >
                      {{ c.name || c.customerName }}
                    </button>
                  </div>
                </div>
              </div>

              <button
                @click="filters.clearAllFilters()"
                class="h-9 w-full rounded-md bg-slate-100 text-slate-600 text-[11px] font-bold hover:bg-slate-200 transition-all"
              >
                إعادة تعيين الفلاتر
              </button>
            </div>
          </div>
        </div>
      </transition>

      <div
        v-if="
          filters.hasActiveFilters.value ||
          filters.customerFilter.value ||
          (canSelectBranch && selectedBranch !== null)
        "
        class="flex flex-wrap gap-2 animate-fadeIn"
      >
        <div
          v-for="chip in [
            {
              show: filters.searchQuery.value,
              label: filters.searchQuery.value,
              clear: () => (filters.searchQuery.value = ''),
            },
            {
              show: filters.dateFrom.value,
              label: `من: ${filters.dateFrom.value}`,
              clear: () => (filters.dateFrom.value = ''),
            },
            {
              show: filters.dateTo.value,
              label: `إلى: ${filters.dateTo.value}`,
              clear: () => (filters.dateTo.value = ''),
            },
            {
              show: filters.statusFilter.value,
              label: getStatusLabel(filters.statusFilter.value),
              clear: () => (filters.statusFilter.value = ''),
            },
            {
              show: filters.customerFilter.value,
              label: filters.customerSearch.value,
              clear: () => filters.clearCustomerFilter(),
            },
            {
              show: canSelectBranch && selectedBranch !== null,
              label: `الفرع: ${branches.find((b) => String(b.id) === String(selectedBranch))?.name || selectedBranch}`,
              clear: () => onBranchChange(null),
            },
          ].filter((c) => c.show)"
          :key="chip.label"
          class="inline-flex items-center gap-2 px-2.5 py-1 bg-blue-50 border border-blue-100 rounded-md text-[10px] font-bold text-blue-700"
        >
          {{ chip.label }}
          <i
            @click="chip.clear"
            class="fas fa-times cursor-pointer hover:text-blue-900 opacity-60"
          ></i>
        </div>
      </div>

      <div
        class="bg-white rounded-xl overflow-hidden shadow-sm relative"
        :class="[isDataStale ? 'border-2 border-amber-300' : 'border border-slate-200']"
      >
        <transition name="slide-up">
          <div
            v-if="filters.selectedIds.value.length"
            class="absolute bottom-6 left-1/2 -translate-x-1/2 z-[50] bg-slate-900 text-white px-6 py-3 rounded-full shadow-2xl flex items-center gap-6 border border-white/10"
          >
            <div class="flex items-center gap-3 border-l border-white/10 pl-6">
              <span
                class="w-6 h-6 bg-blue-600 rounded-full flex items-center justify-center text-[10px] font-bold"
                >{{ filters.selectedIds.value.length }}</span
              >
              <span class="text-xs font-bold uppercase tracking-wider">فاتورة محددة</span>
            </div>
            <div class="flex items-center gap-4">
              <button
                @click="markSelectedAsPaid"
                :disabled="isMarkingPaid"
                class="text-xs font-bold text-emerald-400 hover:text-emerald-300 disabled:opacity-50 transition-colors"
              >
                <i class="fas fa-money-check-alt ml-1.5"></i> تسديد المحدد
              </button>
              <button
                @click="exportSelectedCsv"
                class="text-xs font-bold text-blue-300 hover:text-blue-200 transition-colors"
              >
                <i class="fas fa-download ml-1.5"></i> تصدير CSV
              </button>
              <button
                @click="printSelected"
                class="text-xs font-bold text-slate-300 hover:text-white transition-colors"
              >
                <i class="fas fa-print ml-1.5"></i> طباعة
              </button>
              <button
                @click="filters.clearSelection()"
                class="text-xs font-bold text-slate-500 hover:text-slate-300 transition-colors"
              >
                إلغاء
              </button>
            </div>
          </div>
        </transition>

        <div class="overflow-x-auto">
          <table class="w-full text-right border-collapse">
            <thead>
              <tr class="bg-slate-50 border-b border-slate-200">
                <th class="px-6 py-4 w-12">
                  <input
                    type="checkbox"
                    :checked="allSelected"
                    @change="toggleSelectAll"
                    class="rounded border-slate-300 text-blue-600 focus:ring-blue-500/20"
                  />
                </th>
                <th
                  @click="toggleSort('id')"
                  class="px-4 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest cursor-pointer group"
                >
                  الفاتورة
                  <i
                    :class="
                      filters.sortKey.value === 'id'
                        ? filters.sortAsc.value
                          ? 'fa-sort-up'
                          : 'fa-sort-down'
                        : 'fa-sort'
                    "
                    class="fas ml-1 opacity-20 group-hover:opacity-100 transition-opacity"
                  ></i>
                </th>
                <th
                  @click="toggleSort('created_at')"
                  class="px-4 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest cursor-pointer group"
                >
                  الوقت والتاريخ
                  <i
                    :class="
                      filters.sortKey.value === 'created_at'
                        ? filters.sortAsc.value
                          ? 'fa-sort-up'
                          : 'fa-sort-down'
                        : 'fa-sort'
                    "
                    class="fas ml-1 opacity-20 group-hover:opacity-100 transition-opacity"
                  ></i>
                </th>
                <th
                  class="px-4 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest"
                >
                  العميل
                </th>
                <th
                  class="px-4 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-center"
                >
                  الأصناف
                </th>
                <th
                  class="px-4 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest"
                >
                  الإجمالي
                </th>
                <th
                  class="px-4 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest"
                >
                  المدفوع / المتبقي
                </th>
                <th
                  class="px-4 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-center"
                >
                  الحالة
                </th>
                <th
                  class="px-4 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-center"
                >
                  إجراءات
                </th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <template v-if="isLoadingList">
                <tr v-for="n in 5" :key="n" class="animate-pulse">
                  <td v-for="m in 9" :key="m" class="px-6 py-4">
                    <div class="h-3 bg-slate-100 rounded w-full"></div>
                  </td>
                </tr>
              </template>
              <tr v-else-if="!sales.length">
                <td colspan="9" class="py-20 text-center text-slate-300">
                  <i class="fas fa-receipt text-3xl mb-4 opacity-20"></i>
                  <p class="text-xs font-bold uppercase tracking-widest">
                    لا توجد فواتير مبيعات حتى الآن
                  </p>
                </td>
              </tr>
              <tr
                v-for="sale in sales"
                :key="sale.id"
                class="hover:bg-blue-50/20 transition-all group"
              >
                <td class="px-6 py-3">
                  <input
                    type="checkbox"
                    :value="sale.id"
                    v-model="filters.selectedIds.value"
                    class="rounded border-slate-300 text-blue-600 focus:ring-blue-500/20"
                  />
                </td>
                <td class="px-4 py-3 text-[11px] font-bold text-slate-900">
                  {{ sale.invoiceNumber || '#' + sale.id }}
                </td>
                <td class="px-4 py-3 text-[10px] font-mono text-slate-400">
                  {{ formatDateTime(sale.createdAt) }}
                </td>
                <td class="px-4 py-3 text-[11px] font-bold text-slate-700 truncate max-w-[150px]">
                  {{ sale.customerName || 'عميل نقدي' }}
                </td>
                <td class="px-4 py-3 text-center">
                  <span
                    class="px-2 py-0.5 bg-slate-100 rounded text-[9px] font-bold text-slate-500"
                    >{{ sale.totalItems }}</span
                  >
                </td>
                <td class="px-4 py-3 text-[11px] font-bold text-blue-600">
                  {{ formatPrice(getSaleGross(sale)) }}
                </td>
                <td class="px-4 py-3 text-[9px] font-bold whitespace-nowrap">
                  <div class="text-emerald-700">مدفوع: {{ formatPrice(getSalePaid(sale)) }}</div>
                  <div class="text-rose-600 mt-1">
                    متبقي: {{ formatPrice(getSaleRemaining(sale)) }}
                  </div>
                </td>
                <td class="px-4 py-3 text-center">
                  <div class="flex items-center justify-center gap-2">
                    <span
                      :class="[getDynamicStatusClass(sale.dynamicStatus)]"
                      class="px-2 py-0.5 rounded text-[8px] font-bold border"
                    >
                      {{
                        getStatusLabel(sale.status === 'canceled' ? 'canceled' : sale.dynamicStatus)
                      }}
                    </span>
                    <span
                      v-if="getAgeBadge(sale)"
                      :class="[getAgeBadge(sale).cls]"
                      class="px-1.5 py-0.5 rounded text-[7px] font-bold border"
                    >
                      {{ getAgeBadge(sale).label }}
                    </span>
                  </div>
                </td>
                <td class="px-4 py-3 text-center">
                  <button
                    @click="openSaleDetails(sale.id)"
                    :disabled="isLoadingDetails"
                    class="w-8 h-8 rounded-lg border border-slate-200 text-slate-400 hover:text-blue-600 hover:border-blue-200 transition-all flex items-center justify-center mx-auto disabled:opacity-50"
                    :aria-label="`فتح تفاصيل فاتورة البيع ${sale.invoiceNumber || sale.id} في تبويب`"
                  >
                    <i class="fas fa-eye text-[10px]"></i>
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div
          class="px-6 py-4 bg-slate-50/50 border-t border-slate-200 flex items-center justify-between"
        >
          <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">
            <template v-if="isCursorPagination">
              صفحة <span class="text-slate-900">{{ filters.page.value }}</span>
              <span class="mx-2 text-slate-200">|</span>
              عرض <span class="text-slate-900">{{ sales.length }}</span> فاتورة
            </template>
            <template v-else>
              صفحة <span class="text-slate-900">{{ filters.page.value }}</span> من
              <span class="text-slate-900">{{ totalPages }}</span>
              <span class="mx-2 text-slate-200">|</span>
              إجمالي <span class="text-slate-900">{{ filters.total.value }}</span> فاتورة
            </template>
          </div>
          <div class="flex items-center gap-3">
            <div class="flex items-center gap-2">
              <span class="text-[10px] font-bold text-slate-400 uppercase">النتائج:</span>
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
              :total-pages="
                isCursorPagination
                  ? cursorPagination.hasNext
                    ? filters.page.value + 1
                    : filters.page.value
                  : totalPages
              "
              :show-page-indicator="!isCursorPagination"
              @previous="goToPreviousSalesPage"
              @next="goToNextSalesPage"
            />
          </div>
        </div>
      </div>
    </div>

    <HistoryDetailsModal
      :show="showDetailsModal && !!selectedSale"
      @close="closeSaleDetails"
      :title="`تفاصيل فاتورة البيع ${selectedSale?.invoiceNumber || '#' + selectedSale?.id}`"
      icon="fas fa-receipt"
    >
      <form v-if="isEditingSale" class="space-y-5" @submit.prevent="submitSaleEdit">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <label class="space-y-1.5">
            <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest"
              >تاريخ الفاتورة</span
            >
            <input v-model="saleEditForm.saleDate" type="date" required class="filter-input" />
          </label>
          <label class="space-y-1.5">
            <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest"
              >طريقة الدفع</span
            >
            <select
              v-model="saleEditForm.paymentMethodId"
              class="filter-input"
              :disabled="hasSalePayment"
            >
              <option value="" :disabled="!!selectedSale?.paymentMethodId">غير محددة</option>
              <option v-for="method in paymentMethods" :key="method.id" :value="String(method.id)">
                {{ method.name }}
              </option>
            </select>
            <span v-if="hasSalePayment" class="block text-[10px] text-amber-700">
              لا يمكن تغيير طريقة الدفع بعد تسجيل دفعة.
            </span>
          </label>
          <label v-if="canSelectBranch" class="space-y-1.5">
            <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest"
              >الفرع</span
            >
            <select
              v-model="saleEditForm.branchId"
              class="filter-input"
              @change="onSaleEditBranchChange"
            >
              <option v-for="branch in branches" :key="branch.id" :value="String(branch.id)">
                {{ branch.name }}
              </option>
            </select>
            <span class="block text-[10px] text-slate-500">
              نقل الفاتورة متاح قبل تسجيل أي تحصيل.
            </span>
          </label>
          <label class="space-y-1.5">
            <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest"
              >مركز التكلفة</span
            >
            <select
              v-model="saleEditForm.costCenterId"
              class="filter-input"
              :disabled="!costCenters.length"
            >
              <option value="">بدون مركز تكلفة</option>
              <option
                v-for="center in saleEditCostCenters"
                :key="center.id"
                :value="String(center.id)"
              >
                {{ center.name }}
              </option>
            </select>
            <span v-if="!costCenters.length" class="block text-[10px] text-amber-700">
              تعذر تحميل مراكز التكلفة؛ لن يتم تغيير المركز الحالي.
            </span>
          </label>
        </div>
        <section class="space-y-3 rounded-xl border border-slate-200 p-4">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h4 class="text-xs font-bold text-slate-800">أصناف الفاتورة</h4>
              <p class="mt-1 text-[10px] text-slate-500">
                عدّل الكمية أو السعر، أو ابحث لإضافة صنف. ستتم إعادة حساب الإجمالي والضريبة عند
                الحفظ.
              </p>
            </div>
            <span class="text-[10px] font-bold text-slate-500"
              >{{ saleEditForm.items.length }} أصناف</span
            >
          </div>
          <div class="flex gap-2">
            <input
              v-model="saleEditProductQuery"
              type="search"
              minlength="2"
              class="filter-input min-w-0 flex-1"
              placeholder="ابحث باسم المنتج أو الباركود"
              @keydown.enter.prevent="searchSaleEditProducts"
            />
            <button
              type="button"
              class="rounded-md border border-blue-200 px-3 text-xs font-bold text-blue-700 disabled:opacity-50"
              :disabled="isSearchingSaleEditProducts || saleEditProductQuery.trim().length < 2"
              @click="searchSaleEditProducts"
            >
              {{ isSearchingSaleEditProducts ? 'بحث...' : 'بحث' }}
            </button>
          </div>
          <p v-if="saleEditProductError" class="text-[10px] font-bold text-rose-600">
            {{ saleEditProductError }}
          </p>
          <div
            v-if="saleEditProductResults.length"
            class="max-h-36 space-y-1 overflow-y-auto rounded-lg border border-slate-100 p-1"
          >
            <button
              v-for="product in saleEditProductResults"
              :key="product.id"
              type="button"
              class="flex w-full items-center justify-between gap-3 rounded-md px-2.5 py-2 text-right hover:bg-blue-50"
              @click="addSaleEditProduct(product)"
            >
              <span class="min-w-0 truncate text-[11px] font-bold text-slate-700">{{
                product.name
              }}</span>
              <span class="shrink-0 text-[10px] font-mono text-blue-700">{{
                formatPrice(product.campaignPrice ?? product.salePrice)
              }}</span>
            </button>
          </div>
          <div class="overflow-x-auto rounded-lg border border-slate-100">
            <table class="w-full min-w-[620px] text-right text-xs">
              <thead class="bg-slate-50 text-[9px] font-bold text-slate-400">
                <tr>
                  <th class="px-2 py-2">المنتج</th>
                  <th class="px-2 py-2">الوحدة</th>
                  <th class="px-2 py-2">الكمية</th>
                  <th class="px-2 py-2">سعر الوحدة</th>
                  <th class="px-2 py-2">الإجمالي</th>
                  <th class="px-2 py-2"></th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <tr
                  v-for="(item, index) in saleEditForm.items"
                  :key="`${item.productId}-${item.unitId}-${index}`"
                >
                  <td class="px-2 py-2">
                    <p class="font-bold text-slate-700">{{ item.productName }}</p>
                    <input
                      v-if="item.hasSerialNumber"
                      v-model="item.serial"
                      class="filter-input mt-1 h-8"
                      placeholder="الرقم المسلسل مطلوب"
                    />
                    <input
                      v-if="item.hasBatchNumber"
                      v-model="item.batchNumber"
                      class="filter-input mt-1 h-8"
                      placeholder="رقم الدفعة (اختياري)"
                    />
                    <label class="mt-1 flex items-center gap-1 text-[9px] text-amber-700">
                      <input
                        v-model="item.priceOverrideConfirmed"
                        type="checkbox"
                        class="rounded border-amber-300"
                      />
                      تأكيد مراجعة السعر
                    </label>
                  </td>
                  <td class="px-2 py-2 text-[10px] text-slate-500">{{ item.unitName || '-' }}</td>
                  <td class="px-2 py-2">
                    <input
                      v-model.number="item.quantity"
                      type="number"
                      min="0.001"
                      step="0.001"
                      class="filter-input h-9 w-24"
                    />
                  </td>
                  <td class="px-2 py-2">
                    <input
                      v-model.number="item.salePrice"
                      type="number"
                      min="0"
                      step="0.01"
                      class="filter-input h-9 w-28"
                    />
                  </td>
                  <td class="px-2 py-2 font-mono font-bold text-slate-700">
                    {{ formatPrice(Number(item.quantity || 0) * Number(item.salePrice || 0)) }}
                  </td>
                  <td class="px-2 py-2">
                    <button
                      type="button"
                      class="flex h-8 w-8 items-center justify-center rounded-md text-rose-600 hover:bg-rose-50"
                      aria-label="حذف الصنف"
                      title="حذف الصنف"
                      @click="removeSaleEditItem(index)"
                    >
                      <i class="fas fa-trash text-[10px]"></i>
                    </button>
                  </td>
                </tr>
                <tr v-if="!saleEditForm.items.length">
                  <td colspan="6" class="px-3 py-6 text-center text-[10px] font-bold text-rose-600">
                    أضف صنفًا واحدًا على الأقل قبل الحفظ.
                  </td>
                </tr>
              </tbody>
              <tfoot class="border-t border-slate-200 bg-slate-50">
                <tr>
                  <td colspan="4" class="px-2 py-2 text-[10px] font-bold text-slate-600">
                    الإجمالي التقديري قبل الضريبة
                  </td>
                  <td colspan="2" class="px-2 py-2 font-mono text-xs font-black text-blue-700">
                    {{ formatPrice(saleEditSubtotal) }}
                  </td>
                </tr>
              </tfoot>
            </table>
          </div>
          <label
            v-if="saleEditForm.items.some((item) => item.priceOverrideConfirmed)"
            class="block space-y-1"
          >
            <span class="text-[10px] font-bold text-slate-500"
              >سبب اعتماد سعر منخفض (إن انطبق)</span
            >
            <textarea
              v-model="saleEditForm.belowCostReason"
              rows="2"
              maxlength="500"
              class="filter-input h-auto py-2"
              placeholder="اذكر السبب عند تجاوز تكلفة المنتج"
            ></textarea>
          </label>
        </section>
        <label class="block space-y-1.5">
          <span class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest"
            >ملاحظات الفاتورة</span
          >
          <textarea
            v-model="saleEditForm.notes"
            rows="3"
            class="filter-input h-auto py-2"
          ></textarea>
        </label>
        <p class="text-[10px] text-slate-500">
          تعديل الأصناف والأسعار متاح قبل الاعتماد والترحيل فقط. أي تعديل يعيد الفاتورة المعدّلة إلى
          قائمة الاعتماد، ولا يمكن تعديل فاتورة عليها تحصيل.
        </p>
      </form>

      <div v-else class="space-y-6">
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6">
          <div
            v-for="info in [
              { l: 'العميل', v: selectedSale?.customerName || 'عميل نقدي' },
              { l: 'الفرع', v: selectedSale?.branchName || '-' },
              {
                l: 'الوقت والتاريخ',
                v: formatDateTime(selectedSale?.saleDate || selectedSale?.createdAt),
              },
              { l: 'الكاشير', v: selectedSale?.createdByName || '-' },
              { l: 'طريقة الدفع', v: getPaymentMethodName(selectedSalePaymentMethodId) },
              {
                l: 'حالة الفاتورة',
                v: getStatusLabel(
                  selectedSale?.status === 'canceled' ? 'canceled' : selectedSale?.dynamicStatus,
                ),
              },
            ]"
            :key="info.l"
            class="min-w-0 space-y-1 rounded-lg border border-slate-100 bg-slate-50/60 px-2.5 py-2"
          >
            <p class="text-[9px] font-bold text-slate-400 uppercase tracking-wide">{{ info.l }}</p>
            <p class="break-words text-[11px] font-bold leading-4 text-slate-800">{{ info.v }}</p>
          </div>
        </div>

        <div
          v-if="getStatusMessage(selectedSale?.dynamicStatus)"
          class="p-4 rounded-lg border-l-4 border-blue-400 bg-blue-50"
        >
          <p class="text-xs font-bold text-blue-700">
            {{ getStatusMessage(selectedSale?.dynamicStatus) }}
          </p>
        </div>

        <section class="space-y-3 rounded-xl border border-slate-200 bg-white p-4">
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
              <h3 class="text-xs font-bold text-slate-800">الفاتورة الإلكترونية - ETA</h3>
              <p class="mt-1 text-[10px] text-slate-500">
                الحالة:
                <span class="font-bold text-slate-800">{{ etaStatusLabel }}</span>
                <span v-if="etaDetails?.eta_uuid" class="mr-2 font-mono">
                  UUID: {{ etaDetails.eta_uuid }}
                </span>
              </p>
            </div>
            <div class="flex flex-wrap gap-2">
              <button
                v-if="canSubmitEta"
                type="button"
                :disabled="
                  etaBusy ||
                  ![
                    'not_submitted',
                    'submission_failed',
                    'validation_failed',
                    'signature_failed',
                    'duplicate_submission',
                  ].includes(etaStatus)
                "
                @click="submitEtaInvoice"
                class="rounded-md bg-blue-600 px-3 py-2 text-[10px] font-bold text-white disabled:opacity-40"
              >
                {{ etaBusy ? 'جارٍ الإرسال...' : 'إرسال إلى ETA' }}
              </button>
              <button
                v-if="canPollEta && ['submitted', 'submission_incomplete'].includes(etaStatus)"
                type="button"
                :disabled="etaBusy"
                @click="pollEtaInvoice"
                class="rounded-md border border-blue-200 px-3 py-2 text-[10px] font-bold text-blue-700 disabled:opacity-40"
              >
                {{ etaBusy ? 'جارٍ الاستعلام...' : 'تحديث حالة ETA' }}
              </button>
              <button
                v-if="canPollEta"
                type="button"
                :disabled="etaBusy"
                @click="loadEtaStatus(selectedSale.id)"
                class="rounded-md border border-slate-200 px-3 py-2 text-[10px] font-bold text-slate-600 disabled:opacity-40"
              >
                إعادة تحميل الحالة
              </button>
            </div>
          </div>
          <p
            v-if="etaDetails?.last_error || etaDetails?.error"
            class="rounded-md bg-rose-50 p-3 text-[10px] leading-5 text-rose-700"
          >
            {{ etaDetails.last_error || etaDetails.error?.message || 'يوجد خطأ مسجل في دورة ETA.' }}
          </p>
          <p
            v-if="etaStatus === 'submission_unknown'"
            class="rounded-md bg-amber-50 p-3 text-[10px] leading-5 text-amber-800"
          >
            نتيجة الإرسال غير محسومة. أوقف النظام إعادة الإرسال التلقائي منعًا لتكرار المستند؛ يجب
            التحقق من ETA قبل أي إجراء يدوي.
          </p>
          <p
            v-if="etaDetails?.validation_results"
            class="rounded-md bg-slate-50 p-3 text-[10px] leading-5 text-slate-700"
          >
            نتائج التحقق: {{ JSON.stringify(etaDetails.validation_results) }}
          </p>
        </section>

        <div class="overflow-x-auto rounded-xl border border-slate-100 shadow-sm">
          <table class="w-full text-right text-xs">
            <thead>
              <tr class="bg-slate-50 border-b border-slate-100">
                <th class="px-2 py-3 text-[10px] font-bold text-slate-400 uppercase">المنتج</th>
                <th class="px-2 py-3 text-[10px] font-bold text-slate-400 uppercase text-center">
                  الكمية
                </th>
                <th class="px-2 py-3 text-[10px] font-bold text-slate-400 uppercase">سعر الوحدة</th>
                <th class="px-2 py-3 text-[10px] font-bold text-slate-400 uppercase">قبل الخصم</th>
                <th class="px-2 py-3 text-[10px] font-bold text-slate-400 uppercase">الخصم</th>
                <th class="px-2 py-3 text-[10px] font-bold text-slate-400 uppercase">الضريبة</th>
                <th class="px-2 py-3 text-[10px] font-bold text-slate-400 uppercase">
                  سعر بعد الخصم
                </th>
                <th class="px-2 py-3 text-[10px] font-bold text-slate-400 uppercase">صافي السطر</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
              <tr v-for="item in selectedSale?.items" :key="item.id">
                <td class="px-2 py-3">
                  <p class="font-bold text-slate-800">{{ item.productName }}</p>
                </td>
                <td class="px-2 py-3 text-center font-bold text-slate-500">{{ item.quantity }}</td>
                <td class="px-2 py-3 font-bold text-slate-700">
                  {{ formatPrice(item.salePrice) }}
                </td>
                <td class="px-2 py-3 font-bold text-slate-700">
                  {{ formatPrice((item.salePrice || 0) * (item.quantity || 0)) }}
                </td>
                <td class="px-2 py-3 font-bold text-rose-500">
                  {{ formatPrice(item.discountValue || 0) }}
                </td>
                <td class="px-2 py-3 font-bold text-indigo-500">
                  {{ formatPrice(getSaleItemTax(item)) }}
                </td>
                <td class="px-2 py-3 font-bold text-slate-700">
                  {{ formatPrice(getSaleItemNet(item) / (Number(item.quantity) || 1)) }}
                </td>
                <td class="px-2 py-3 font-bold text-slate-900">
                  {{ formatPrice(getSaleItemGross(item)) }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="flex flex-col md:flex-row gap-8">
          <div class="flex-1 p-5 rounded-xl bg-slate-50/50 border border-slate-100">
            <p class="text-[10px] font-bold text-slate-400 uppercase mb-2">ملاحظات الفاتورة</p>
            <p class="text-xs text-slate-600 italic">
              {{ selectedSale?.notes || 'لا توجد ملاحظات.' }}
            </p>
          </div>
          <div
            class="w-full md:w-72 space-y-2.5 bg-slate-50 border border-slate-200 p-5 rounded-xl"
          >
            <div class="flex justify-between text-[11px] font-medium text-slate-500">
              <span>المجموع</span
              ><span class="font-mono font-bold text-slate-700">{{
                formatPrice(subTotalNet)
              }}</span>
            </div>
            <div class="flex justify-between text-[11px] font-medium text-slate-500">
              <span>الخصومات</span
              ><span class="font-mono font-bold text-rose-500"
                >- {{ formatPrice(totalDiscount) }}</span
              >
            </div>
            <div
              class="flex justify-between text-[11px] font-medium text-slate-500 pb-2.5 border-b border-slate-200"
            >
              <span
                >الضريبة{{ detailTaxInclusive ? ' (ضمن السعر)' : '' }} ({{
                  detailTaxRateDisplay
                }}%)</span
              >
              <span class="font-mono font-bold text-slate-700">{{
                formatPrice(detailTaxAmount)
              }}</span>
            </div>
            <div
              class="flex justify-between items-center bg-blue-600 text-white px-4 py-3 rounded-lg"
            >
              <span class="text-[11px] font-bold uppercase tracking-widest opacity-80">{{
                detailTaxInclusive ? 'الإجمالي شامل الضريبة' : 'الإجمالي النهائي'
              }}</span>
              <span class="text-xl font-bold font-mono tracking-tighter">{{
                formatPrice(selectedSaleGrandTotal)
              }}</span>
            </div>
            <div class="pt-1 space-y-2">
              <div
                v-if="Number(selectedSale?.returnAmount || 0) > 0"
                class="flex justify-between text-[11px] font-medium text-slate-500"
              >
                <span>صافي الفاتورة بعد المرتجعات</span>
                <span class="font-mono font-bold text-slate-700">{{
                  formatPrice(
                    selectedSale.netInvoiceTotal ??
                      Math.max(0, selectedSaleGrandTotal - Number(selectedSale.returnAmount || 0)),
                  )
                }}</span>
              </div>
              <div class="flex justify-between text-[11px] font-medium text-slate-500">
                <span>صافي التحصيل</span>
                <span class="font-mono font-bold text-emerald-600">{{
                  formatPrice(getSalePaid(selectedSale))
                }}</span>
              </div>
              <div
                v-if="Number(selectedSale?.returnAmount || 0) > 0"
                class="flex justify-between text-[11px] font-medium text-slate-500"
              >
                <span>قيمة المرتجعات</span>
                <span class="font-mono font-bold text-amber-500">{{
                  formatPrice(selectedSale.returnAmount)
                }}</span>
              </div>
              <div
                v-if="getSaleRemaining(selectedSale) > 0"
                class="flex justify-between text-[11px] font-bold pt-1 border-t border-slate-200"
              >
                <span class="text-slate-500">المتبقي</span>
                <span class="font-mono text-rose-600">{{
                  formatPrice(getSaleRemaining(selectedSale))
                }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <template #footer>
        <div class="mr-auto flex flex-row flex-wrap items-center gap-3">
          <button
            v-if="canEditSelectedSale && !isEditingSale"
            @click="openSaleEdit"
            class="inline-flex h-10 shrink-0 items-center justify-center whitespace-nowrap rounded-md border border-blue-200 px-4 text-xs font-bold text-blue-700 hover:bg-blue-50"
          >
            <i class="fas fa-edit ml-1.5"></i>تعديل الفاتورة
          </button>

          <button
            v-if="isEditingSale"
            @click="cancelSaleEdit"
            :disabled="isUpdatingSale"
            class="inline-flex h-10 shrink-0 items-center justify-center whitespace-nowrap px-4 text-xs font-bold text-slate-500"
          >
            إلغاء التعديل
          </button>
          <LoadingButton
            v-if="isEditingSale"
            type="button"
            text="حفظ التعديلات"
            loadingText="جارٍ الحفظ..."
            :isLoading="isUpdatingSale"
            @click="submitSaleEdit"
            class="h-10 shrink-0 rounded-md px-5 text-xs"
          />

          <!-- 1. تحصيل دفعة — الأولوية الأولى -->
          <button
            v-if="canCollectPayment && !isEditingSale"
            @click="openCollectModal"
            class="inline-flex h-10 shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-md bg-emerald-600 px-4 text-xs font-bold text-white shadow-sm shadow-emerald-900/20 transition-all hover:bg-emerald-700"
          >
            <i class="fas fa-hand-holding-usd text-[10px]"></i> تحصيل دفعة
          </button>

          <button
            v-if="canVoidSelectedSale && !isEditingSale"
            @click="voidSelectedSale"
            :disabled="isVoidingSale"
            class="inline-flex h-10 shrink-0 items-center justify-center whitespace-nowrap rounded-md border border-rose-200 px-4 text-xs font-bold text-rose-700 hover:bg-rose-50 disabled:opacity-50"
          >
            <i class="fas fa-ban ml-1.5"></i
            >{{ isVoidingSale ? 'جارٍ الإلغاء...' : 'إلغاء الفاتورة' }}
          </button>

          <button
            v-if="!isEditingSale"
            @click="printSaleDetails"
            class="inline-flex h-10 shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-md border border-indigo-200 px-4 text-xs font-bold text-indigo-700 hover:bg-indigo-50"
          >
            <i class="fas fa-print"></i> طباعة الفاتورة
          </button>

          <button
            @click="closeSaleDetails"
            :disabled="isUpdatingSale"
            class="inline-flex h-10 shrink-0 items-center justify-center whitespace-nowrap px-4 text-xs font-bold text-slate-500 disabled:opacity-50"
          >
            إغلاق
          </button>
        </div>
      </template>
    </HistoryDetailsModal>

    <Teleport to="body">
      <Transition name="fade">
        <div
          v-if="showCollectModal"
          class="fixed inset-0 z-[300] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-md"
          @click.self="showCollectModal = false"
          @keydown.esc="showCollectModal = false"
        >
          <div
            class="bg-white w-full max-w-md rounded-xl shadow-2xl overflow-hidden border border-slate-200 animate-modalIn"
            dir="rtl"
          >
            <div
              class="px-8 py-5 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between"
            >
              <div>
                <h3 class="text-sm font-bold text-slate-900">تحصيل دفعة</h3>
                <p class="text-[10px] text-slate-400 mt-0.5 font-medium font-mono">
                  فاتورة {{ selectedSale?.invoiceNumber || '#' + selectedSale?.id }}
                  <span v-if="collectOutstanding > 0" class="text-rose-500 mr-2">
                    · متبقي {{ formatPrice(collectOutstanding) }}
                  </span>
                </p>
              </div>
              <button
                type="button"
                @click="showCollectModal = false"
                class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-900 hover:bg-slate-100 transition-all flex items-center justify-center"
              >
                <i class="fas fa-times text-xs"></i>
              </button>
            </div>

            <form @submit.prevent="submitCollectPayment" class="px-8 py-6 space-y-4">
              <p
                v-if="pendingCollectPayment"
                class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-[10px] font-semibold text-amber-800"
              >
                توجد عملية تحصيل لم تُحسم نتيجتها. أعد المحاولة بالبيانات نفسها حتى لا تُسجل الدفعة
                مرتين.
              </p>

              <div class="space-y-1.5">
                <label
                  class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest px-1"
                >
                  المبلغ <span class="text-rose-500">*</span>
                </label>
                <input
                  v-model.number="collectForm.amount"
                  type="number"
                  step="0.01"
                  min="0.01"
                  :disabled="!!pendingCollectPayment"
                  class="h-9 w-full bg-white border border-slate-200 rounded-md px-3 text-[11px] font-bold text-slate-700 focus:ring-2 focus:ring-blue-500/10 focus:border-blue-500 outline-none transition-all font-mono"
                  placeholder="0.00"
                  required
                />
                <button
                  v-if="collectOutstanding > 0"
                  type="button"
                  @click="collectForm.amount = collectOutstanding"
                  :disabled="!!pendingCollectPayment"
                  class="text-[9px] font-bold text-blue-600 hover:underline px-1"
                >
                  تحصيل المتبقي كاملاً ({{ formatPrice(collectOutstanding) }})
                </button>
              </div>

              <div class="space-y-1.5">
                <label
                  class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest px-1"
                >
                  تاريخ الدفع <span class="text-rose-500">*</span>
                </label>
                <input
                  v-model="collectForm.paymentDate"
                  type="date"
                  :disabled="!!pendingCollectPayment"
                  class="h-9 w-full bg-white border border-slate-200 rounded-md px-3 text-[11px] font-bold text-slate-700 focus:ring-2 focus:ring-blue-500/10 focus:border-blue-500 outline-none transition-all font-mono"
                  required
                />
              </div>

              <div class="space-y-1.5">
                <label
                  class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest px-1"
                >
                  طريقة الدفع <span class="text-rose-500">*</span>
                </label>
                <select
                  v-model="collectForm.paymentMethodId"
                  :disabled="!!pendingCollectPayment"
                  class="h-9 w-full bg-white border border-slate-200 rounded-md px-3 text-[11px] font-bold text-slate-700 focus:ring-2 focus:ring-blue-500/10 focus:border-blue-500 outline-none transition-all appearance-none"
                  required
                >
                  <option value="">اختر طريقة الدفع</option>
                  <option v-for="m in collectiblePaymentMethods" :key="m.id" :value="m.id">
                    {{ m.name }}
                  </option>
                </select>
              </div>

              <div class="space-y-1.5">
                <label
                  class="block text-[10px] font-bold text-slate-400 uppercase tracking-widest px-1"
                  >ملاحظات</label
                >
                <textarea
                  v-model="collectForm.notes"
                  :disabled="!!pendingCollectPayment"
                  rows="2"
                  class="w-full bg-white border border-slate-200 rounded-md px-3 py-2 text-[11px] font-bold text-slate-700 focus:ring-2 focus:ring-blue-500/10 focus:border-blue-500 outline-none transition-all italic resize-none"
                  placeholder="مرجع التحويل، رقم الشيك..."
                ></textarea>
              </div>

              <div class="pt-4 border-t border-slate-100 flex gap-3">
                <button
                  type="button"
                  @click="showCollectModal = false"
                  class="flex-1 h-10 text-xs font-bold text-slate-500 hover:text-slate-900 transition-colors rounded-md hover:bg-slate-50"
                >
                  إلغاء
                </button>
                <LoadingButton
                  type="submit"
                  text="تأكيد التحصيل"
                  loadingText="جاري التحصيل..."
                  variant="success"
                  :isLoading="isCollecting"
                  class="flex-[2] h-10 rounded-md text-xs shadow-lg shadow-emerald-900/20"
                />
              </div>
            </form>
          </div>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<script setup>
import { getSaleStatusClass, getSaleStatusLabel } from '@/utils/salesStatus'
import logger from '@/utils/services/logger'
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import HistoryDetailsModal from '@/components/HistoryDetailsModal.vue'
import StatCardB from '@/components/ui/StatCardB.vue'
import { useRoute, useRouter } from 'vue-router'
import { useHistoryFilters } from '@/composables/useHistoryFilters'
import { useSessionExemption } from '@/composables/useCashierSessionGuard'
import { useBranchIsolation } from '@/composables/useBranchIsolation'
import { useBreadcrumb } from '@/composables/useBreadcrumb'
import { useAuthStore } from '@/stores/auth/authStore'
import { useBranchStore } from '@/stores/branch/branchStore'
import { useSalesStore } from '@/stores/sales/salesStore'
import { useSettingsStore } from '@/stores/settings/settingsStore'
import { useCustomerStore } from '@/stores/customer/customerStore'
import { usePaymentStore } from '@/stores/payment/paymentStore'
import { useBootstrapStore } from '@/stores/bootstrap/bootstrapStore'
import { useCostCenterStore } from '@/stores/costCenter/costCenterStore'
import { useProductStore } from '@/stores/product/productStore'
import AlertService from '@/services/AlertService'
import salesService from '@/services/sales'
import { useToast } from '@/composables/useToast'
import { useCompanyCurrency } from '@/composables/useCompanyCurrency'
import { getLocalDateISO, isSettingEnabled, printDocument } from '@/utils'
import { formatDateTimeUsingNativeLocale } from '@/utils/formatters/date'
import { getBuilderByTemplate } from '@/utils/printTemplates'
import { resolvePrintOptions } from '@/utils/printTemplates/branchPrintSettings'
import PageHeader from '@/components/PageHeader.vue'
import PaginationControls from '@/components/ui/PaginationControls.vue'
import LoadingButton from '@/components/ui/LoadingButton.vue'

const { showToast } = useToast()
const authStore = useAuthStore()
const branchStore = useBranchStore()
const branchIsolation = useBranchIsolation()
const salesStore = useSalesStore()
const settingsStore = useSettingsStore()
const customerStore = useCustomerStore()
const paymentStore = usePaymentStore()
const bootstrapStore = useBootstrapStore()
const costCenterStore = useCostCenterStore()
const productStore = useProductStore()
const route = useRoute()
const router = useRouter()
const { ensureLoaded: ensureExemptionLoaded } = useSessionExemption()
const { formatCurrencyLocale, fetchSettings } = useCompanyCurrency()
const { breadcrumb } = useBreadcrumb()
const formatPrice = formatCurrencyLocale

const taxRate = ref(0)
const detailTaxRate = computed(() => Number(selectedSale.value?.taxRate ?? taxRate.value) || 0)
const detailTaxRateDisplay = computed(() => detailTaxRate.value.toFixed(2).replace(/\.?0+$/, ''))
const detailTaxInclusive = computed(() => isSettingEnabled(selectedSale.value?.taxInclusive))
const detailTaxAmount = computed(() => {
  const storedTax = selectedSale.value?.taxAmount
  if (storedTax !== undefined && storedTax !== null) return Number(storedTax) || 0
  return (
    Math.round(((finalNetTotal.value * detailTaxRate.value) / 100 + Number.EPSILON) * 100) / 100
  )
})

const sales = ref([])
const paymentMethods = computed(() => paymentStore.paymentMethods)
const collectiblePaymentMethods = computed(() =>
  paymentMethods.value.filter((method) => String(method.kind || '').toLowerCase() !== 'credit'),
)
const customers = computed(() => customerStore.customers)
const branches = computed(() => branchStore.branches)
const costCenters = computed(() => costCenterStore.costCenters)

const selectedBranch = computed(() => branchStore.selectedBranchId)
const canSelectBranch = computed(() => branchIsolation.isExempt.value)

// ✅ يتتبع الاختيار اليدوي للفرع — لا يعتمد على localStorage مباشرة
// لأن fetchBranches() يكتب default branch في localStorage تلقائياً عند أول دخول
const userChoseBranch = ref(localStorage.getItem('selectedBranchId') !== null)
const hasExplicitBranchSelection = computed(() => userChoseBranch.value)

const onBranchChange = (newBranchId) => {
  if (!canSelectBranch.value) return
  branchStore.setSelectedBranch(newBranchId)
  userChoseBranch.value = true
  resetSalesCursor()
  filters.page.value = 1
  fetchSalesHistory(true) // ✅ force=true لإعادة جلب البيانات عند تغيير الفرع
}

const cashMethodId = computed(() => {
  const m = (paymentMethods.value || []).find(
    (pm) => String(pm.kind || '').toLowerCase() === 'cash',
  )
  return m?.id || null
})

const statusOptions = [
  { value: '', label: 'كل الحالات' },
  { value: 'paid', label: 'مدفوعة' },
  { value: 'partial', label: 'جزئي' },
  { value: 'unpaid', label: 'مستحقة' },
  { value: 'canceled', label: 'ملغاة' },
]

const filters = useHistoryFilters('sales_hist_filters')
filters.loadFromLocalStorage()

const cursorPagination = ref({
  hasNext: false,
  hasPrevious: false,
  nextCursor: null,
  previousCursor: null,
})
const isCursorPagination = computed(() => ['created_at', 'id'].includes(filters.sortKey.value))
let activeSalesCursor = null
let pendingSalesCursor = null

const resetSalesCursor = () => {
  activeSalesCursor = null
  pendingSalesCursor = null
  cursorPagination.value = {
    hasNext: false,
    hasPrevious: false,
    nextCursor: null,
    previousCursor: null,
  }
}

const goToNextSalesPage = () => {
  if (!isCursorPagination.value) {
    filters.nextPage(totalPages.value)
    return
  }
  if (!cursorPagination.value.hasNext || !cursorPagination.value.nextCursor) return
  pendingSalesCursor = { ...cursorPagination.value.nextCursor, direction: 'next' }
  filters.page.value += 1
}

const goToPreviousSalesPage = () => {
  if (!isCursorPagination.value) {
    filters.previousPage()
    return
  }
  if (!cursorPagination.value.hasPrevious || !cursorPagination.value.previousCursor) return
  pendingSalesCursor = { ...cursorPagination.value.previousCursor, direction: 'previous' }
  filters.page.value = Math.max(1, filters.page.value - 1)
}

const filteredCustomers = computed(() => {
  const q = (filters.customerSearch.value || '').toLowerCase()
  const list = customers.value || []
  if (!q) return list.slice(0, 50)
  return list
    .filter((c) =>
      String(c.name || c.customerName || '')
        .toLowerCase()
        .includes(q),
    )
    .slice(0, 50)
})

const totalPages = computed(() =>
  Math.max(1, Math.ceil(filters.total.value / filters.perPage.value)),
)

const isLoadingList = ref(false)
const isLoadingDetails = ref(false)
const isMarkingPaid = ref(false)
const isVoidingSale = ref(false)
const isUpdatingSale = ref(false)
const isEditingSale = ref(false)
const saleEditForm = ref({
  saleDate: '',
  notes: '',
  paymentMethodId: '',
  costCenterId: '',
  branchId: '',
  belowCostReason: '',
  items: [],
})
const saleEditProductQuery = ref('')
const saleEditProductResults = ref([])
const saleEditProductError = ref('')
const isSearchingSaleEditProducts = ref(false)
const saleEditSubtotal = computed(() =>
  saleEditForm.value.items.reduce(
    (sum, item) => sum + (Number(item.quantity) || 0) * (Number(item.salePrice) || 0),
    0,
  ),
)
const isDataStale = ref(false)
const lastSuccessfulUpdate = ref(null)
let listAbortCtrl = null
let detailsAbortCtrl = null
let searchTimer = null

const dateFromRefLocal = ref(null)
const dateToRefLocal = ref(null)

const allSelected = computed(
  () => sales.value.length > 0 && filters.selectedIds.value.length === sales.value.length,
)
const toggleSelectAll = (e) => {
  filters.toggleSelectAll(e?.target?.checked ? sales.value : [])
}

const subTotalNet = computed(() => {
  if (!selectedSale.value?.items) return 0
  return selectedSale.value.items.reduce((sum, item) => sum + (parseFloat(item.total) || 0), 0)
})

const totalDiscount = computed(() => {
  if (!selectedSale.value?.items) return 0
  return selectedSale.value.items.reduce(
    (sum, item) => sum + (parseFloat(item.discountValue) || 0),
    0,
  )
})

const finalNetTotal = computed(() => {
  if (selectedSale.value?.netTotalAmount !== undefined)
    return parseFloat(selectedSale.value.netTotalAmount) || 0
  if (selectedSale.value?.sale?.netTotalAmount !== undefined)
    return parseFloat(selectedSale.value.sale.netTotalAmount) || 0
  if (selectedSale.value?.items)
    return selectedSale.value.items.reduce((sum, item) => sum + (parseFloat(item.netTotal) || 0), 0)
  return 0
})
const getSaleItemTax = (item) => {
  if (
    item.taxAmount !== undefined &&
    item.taxAmount !== null &&
    (Number(item.taxAmount) !== 0 || Number(selectedSale.value?.taxAmount) === 0)
  ) {
    return Number(item.taxAmount) || 0
  }
  const amount = Number(item.netTotal) || 0
  const rate = detailTaxRate.value
  if (detailTaxInclusive.value && rate > 0) {
    return Math.round((amount - amount / (1 + rate / 100) + Number.EPSILON) * 100) / 100
  }
  return Math.round(((amount * rate) / 100 + Number.EPSILON) * 100) / 100
}
const getSaleItemNet = (item) => {
  const amount = Number(item.netTotal) || 0
  return detailTaxInclusive.value ? amount - getSaleItemTax(item) : amount
}
const getSaleItemGross = (item) => {
  const net = getSaleItemNet(item)
  return detailTaxInclusive.value ? Number(item.netTotal) || 0 : net + getSaleItemTax(item)
}
const selectedSaleGrandTotal = computed(() => getSaleGross(selectedSale.value))

const selectedSalePaymentMethodId = computed(() => {
  const s = selectedSale.value || {}
  return s.paymentMethodId || (s.payments && s.payments[0]?.paymentMethodId) || null
})

const showDetailsModal = ref(false)
const selectedSale = ref(null)
const etaDetails = ref(null)
const etaBusy = ref(false)
const etaStatus = computed(() =>
  String(etaDetails.value?.eta_status || 'not_submitted').toLowerCase(),
)
const etaStatusLabel = computed(
  () =>
    ({
      not_submitted: 'غير مرسلة',
      submitting: 'قيد الإرسال',
      submitted: 'مرسلة - قيد التحقق',
      submission_incomplete: 'استجابة غير مكتملة - يلزم التحقق',
      submission_unknown: 'نتيجة غير محسومة - يلزم التحقق اليدوي',
      valid: 'مقبولة',
      invalid: 'مرفوضة/غير صالحة',
      rejected: 'مرفوضة',
      cancelled: 'ملغاة',
      submission_failed: 'فشل الإرسال',
      validation_failed: 'فشل التحقق',
      signature_failed: 'فشل التوقيع',
      duplicate_submission: 'إرسال مكرر',
    })[etaStatus.value] || etaStatus.value,
)
const canSubmitEta = computed(() => {
  const permissions = authStore.user?.permissions || []
  return (
    !!selectedSale.value &&
    (authStore.isSuperAdmin || permissions.includes('sale.create')) &&
    ['paid', 'pending_payment', 'partial'].includes(
      String(selectedSale.value.status || '').toLowerCase(),
    )
  )
})
const canPollEta = computed(() => {
  const permissions = authStore.user?.permissions || []
  return authStore.isSuperAdmin || permissions.includes('sale.view')
})

const etaResponsePayload = (response) => response?.data?.data ?? response?.data ?? {}
const loadEtaStatus = async (saleId) => {
  if (!saleId) return
  etaBusy.value = true
  try {
    etaDetails.value = etaResponsePayload(await salesService.etaStatus(saleId))
  } catch (error) {
    showToast(error?.response?.data?.message || 'تعذر تحميل حالة ETA.', 'error')
  } finally {
    etaBusy.value = false
  }
}
const submitEtaInvoice = async () => {
  if (!selectedSale.value || etaBusy.value) return
  etaBusy.value = true
  try {
    etaDetails.value = etaResponsePayload(await salesService.etaSubmit(selectedSale.value.id))
    showToast('تم إرسال الطلب؛ حالة المستند تُحدّث بعد تحقق ETA.', 'success')
  } catch (error) {
    showToast(error?.response?.data?.message || 'تعذر إرسال الفاتورة إلى ETA.', 'error')
    await loadEtaStatus(selectedSale.value.id)
  } finally {
    etaBusy.value = false
  }
}
const pollEtaInvoice = async () => {
  if (!selectedSale.value || etaBusy.value) return
  etaBusy.value = true
  try {
    etaDetails.value = etaResponsePayload(await salesService.etaPoll(selectedSale.value.id))
  } catch (error) {
    showToast(error?.response?.data?.message || 'تعذر تحديث حالة ETA.', 'error')
  } finally {
    etaBusy.value = false
  }
}
const canEditSelectedSale = computed(() => {
  const sale = selectedSale.value
  if (!sale) return false
  const hasPermission =
    authStore.isSuperAdmin || authStore.user?.permissions?.includes('sale.edit') === true
  return (
    hasPermission &&
    ['draft', 'pending_approval', 'rejected'].includes(String(sale.status || '').toLowerCase()) &&
    !Number(sale.journalEntryId || 0)
  )
})
const saleEditCostCenters = computed(() => {
  const branchId = Number(saleEditForm.value.branchId)
  return costCenters.value.filter(
    (center) => !center.branchId || Number(center.branchId) === branchId,
  )
})
const hasSalePayment = computed(
  () =>
    selectedSale.value?.hasPaymentRecords === true ||
    Number(selectedSale.value?.actualPaidAmount ?? selectedSale.value?.paidAmount ?? 0) > 0.009,
)
const canVoidSelectedSale = computed(() => {
  const sale = selectedSale.value
  if (!sale) return false
  const hasPermission =
    authStore.isSuperAdmin || authStore.user?.permissions?.includes('sale.void') === true
  const status = String(sale.status || '').toLowerCase()
  return (
    hasPermission &&
    !['paid', 'canceled', 'cancelled'].includes(status) &&
    Number(sale.actualPaidAmount ?? sale.paidAmount ?? 0) <= 0.009 &&
    Number(sale.returnAmount ?? 0) <= 0.009 &&
    Number(sale.returnCreditAmount ?? 0) <= 0.009
  )
})

// Collect Payment Modal
const showCollectModal = ref(false)
const isCollecting = ref(false)
const collectForm = ref({ amount: null, paymentDate: null, paymentMethodId: null, notes: '' })
const pendingCollectPayment = ref(null)

const collectPaymentStorageKey = (saleId) =>
  `pending_sale_payment:${authStore.user?.tenantId || 'platform'}:${authStore.user?.id || 'current'}:${saleId}`

const createIdempotencyKey = () => {
  if (globalThis.crypto?.randomUUID) return globalThis.crypto.randomUUID()
  const bytes = new Uint8Array(16)
  globalThis.crypto.getRandomValues(bytes)
  return Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('')
}

const loadPendingCollectPayment = (saleId) => {
  try {
    const storageKey = collectPaymentStorageKey(saleId)
    const storedValue = sessionStorage.getItem(storageKey)
    if (!storedValue) return null
    return JSON.parse(storedValue)
  } catch (error) {
    console.error('Unable to restore pending sale payment:', error)
    showToast('تعذر استعادة عملية التحصيل السابقة؛ ابدأ عملية جديدة.', 'error')
    return null
  }
}

// Keep payment actions aligned with the statuses accepted by the API.
const canCollectPayment = computed(() => {
  const sale = selectedSale.value
  if (!sale) return false
  if (!isSalePaymentEligible(sale)) return false
  if (getSaleRemaining(sale) <= 0.009) return false
  return (
    authStore.isSuperAdmin || authStore.user?.permissions?.includes('sale.payment.create') === true
  )
})

const isSalePaymentEligible = (sale) =>
  ['pending_payment', 'partial', 'due'].includes(
    String(sale?.dynamicStatus || sale?.status || '').toLowerCase(),
  )

// المبلغ المتبقي على الفاتورة — يستخدم total_amount (شامل الضريبة) ليطابق paid_amount
const collectOutstanding = computed(() => {
  const sale = selectedSale.value
  return getSaleRemaining(sale)
})

const openCollectModal = () => {
  const sale = selectedSale.value
  if (!sale) return

  const pending = loadPendingCollectPayment(sale.id)
  pendingCollectPayment.value = pending
  showCollectModal.value = true
  collectForm.value = pending
    ? { ...pending.payload }
    : {
        amount: collectOutstanding.value > 0 ? collectOutstanding.value : null,
        paymentDate: getLocalDateISO(new Date()),
        paymentMethodId: cashMethodId.value || (collectiblePaymentMethods.value[0]?.id ?? null),
        notes: '',
      }
}

const submitCollectPayment = async () => {
  const sale = selectedSale.value
  if (!sale) return

  if (!collectForm.value.amount || collectForm.value.amount <= 0) {
    showToast('ادخل مبلغ صحيح', 'error')
    return
  }
  if (!collectForm.value.paymentMethodId) {
    showToast('اختر طريقة الدفع', 'error')
    return
  }
  if (!collectForm.value.paymentDate) {
    showToast('الرجاء تحديد تاريخ الدفع', 'error')
    return
  }

  isCollecting.value = true
  try {
    const formPayload = {
      saleId: Number(sale.id),
      customerId: sale.customerId ? Number(sale.customerId) : undefined,
      amount: Number(collectForm.value.amount),
      paymentDate: collectForm.value.paymentDate,
      paymentMethodId: Number(collectForm.value.paymentMethodId),
      notes: collectForm.value.notes || undefined,
    }
    let pending = pendingCollectPayment.value

    if (pending && pending.fingerprint !== JSON.stringify(formPayload)) {
      showToast(
        'توجد دفعة غير مؤكدة لهذه الفاتورة. أعد المحاولة بنفس البيانات قبل تغييرها.',
        'error',
      )
      return
    }

    const payload = pending?.payload || formPayload
    const payloadFingerprint = JSON.stringify(payload)
    if (!pending) {
      pending = {
        key: createIdempotencyKey(),
        payload,
        fingerprint: payloadFingerprint,
      }
      sessionStorage.setItem(collectPaymentStorageKey(sale.id), JSON.stringify(pending))
      pendingCollectPayment.value = pending
    }

    const res = await salesStore.addSalePayment(payload, pending.key)

    if (res?.status === 'success') {
      sessionStorage.removeItem(collectPaymentStorageKey(sale.id))
      pendingCollectPayment.value = null
      showToast('تم التحصيل بنجاح', 'success')
      showCollectModal.value = false
      // أعد تحميل تفاصيل الفاتورة لتحديث الحالة والمبلغ المدفوع في الـ modal
      await viewSaleDetails(sale.id)
      // وأعد تحميل القائمة في الخلفية
      fetchSalesHistory()
    } else {
      const isOutcomeUnknown = !res?.httpStatus || res.httpStatus >= 500
      if (isOutcomeUnknown) {
        pendingCollectPayment.value = pending
        showToast(
          'تعذر تأكيد نتيجة التحصيل. أعد المحاولة بنفس البيانات لإتمام التحقق بأمان.',
          'error',
        )
      } else {
        sessionStorage.removeItem(collectPaymentStorageKey(sale.id))
        pendingCollectPayment.value = null
        showToast(res?.message || 'فشل التحصيل', 'error')
      }
    }
  } catch (e) {
    showToast(e?.response?.data?.message || e?.message || 'فشل التحصيل', 'error')
  } finally {
    isCollecting.value = false
  }
}

watch(showDetailsModal, (val) => {
  if (typeof window !== 'undefined') {
    document.body.style.overflow = val ? 'hidden' : ''
  }
})

const formatDateTime = (dateTimeString) => {
  if (!dateTimeString) return ''
  return formatDateTimeUsingNativeLocale(dateTimeString, 'en-US', {
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    hour12: true,
  })
}

const getStatusLabel = getSaleStatusLabel

const getStatusMessage = (status) => {
  const messages = {
    settledByReturn: 'مسددة بإشعار دائن ناتج عن مرتجع.',
    settledByCredit: 'مسددة بمرتجع.',
    settledMixed: 'مسددة جزئياً نقدي وجزئياً بإشعار دائن.',
  }
  return messages[status] || null
}

const getDynamicStatusClass = getSaleStatusClass

const getSaleGross = (s) => {
  if (!s) return 0
  const net = parseFloat(s.netTotalAmount ?? s.totalAmount ?? 0) || 0
  if (s.grandTotal !== undefined && s.grandTotal !== null) return parseFloat(s.grandTotal) || net
  const rate = Number(s.taxRate ?? taxRate.value) || 0
  const tax =
    s.taxAmount !== undefined && s.taxAmount !== null
      ? parseFloat(s.taxAmount) || 0
      : net * (rate / 100)
  return net + tax
}
const getSalePaid = (s) => Math.max(0, parseFloat(s?.actualPaidAmount ?? s?.paidAmount ?? 0) || 0)
const getSaleRemaining = (s) => {
  if (!s || !isSalePaymentEligible(s)) return 0
  if (
    s.remainingBalance !== null &&
    s.remainingBalance !== undefined &&
    s.remainingBalance !== ''
  ) {
    return Math.max(0, parseFloat(s.remainingBalance) || 0)
  }
  return Math.max(
    0,
    getSaleGross(s) -
      getSalePaid(s) -
      (parseFloat(s?.returnCreditAmount ?? s?.returnCredits ?? 0) || 0),
  )
}

const getPaymentMethodName = (id) => {
  if (!id) return 'غير محددة'
  const m = paymentMethods.value.find((p) => Number(p.id) === Number(id))
  return m?.name || 'غير محددة'
}

const getAgeBadge = (sale) => {
  if (!sale || !isSalePaymentEligible(sale)) return null
  const base = sale.dueDate || sale.createdAt
  if (!base) return null
  const days = Math.max(
    0,
    Math.floor((Date.now() - new Date(base).getTime()) / (1000 * 60 * 60 * 24)),
  )
  if (days <= 7)
    return { cls: 'bg-emerald-50 text-emerald-600 border-emerald-100', label: `${days} يوم` }
  if (days <= 30)
    return { cls: 'bg-amber-50 text-amber-600 border-amber-100', label: `${days} يوم` }
  return { cls: 'bg-rose-50 text-rose-600 border-rose-100', label: `${days} يوم` }
}

const fetchSalesHistory = async (forceRefresh = false) => {
  if (listAbortCtrl) listAbortCtrl.abort()
  listAbortCtrl = new AbortController()
  isLoadingList.value = true
  try {
    const cursorMode = isCursorPagination.value
    const cursorRequest = pendingSalesCursor || activeSalesCursor
    pendingSalesCursor = null
    if (cursorMode) activeSalesCursor = cursorRequest
    else resetSalesCursor()
    const params = filters.getApiParams({ includeTotals: !cursorMode, force: forceRefresh })
    if (cursorMode) {
      params.cursorMode = true
      params.cursorDirection = cursorRequest?.direction || 'next'
      if (cursorRequest) {
        params.cursorAt = cursorRequest.at
        params.cursorId = cursorRequest.id
      }
    }
    if (!canSelectBranch.value) {
      try {
        const wid = branchIsolation.getRequiredBranchId()
        params.branchId = String(wid)
      } catch (e) {
        sales.value = []
        filters.total.value = 0
        filters.kpiSum.value = 0
        filters.kpiTax.value = null
        filters.kpiDiscount.value = null
        isDataStale.value = false
        showToast(e.message || 'لم يتم تعيين مخزن لحسابك.', 'error')
        return
      }
    } else if (branchStore.selectedBranchId) {
      params.branchId = String(branchStore.selectedBranchId)
    }

    logger.debug('[fetchSalesHistory] API Call params:', {
      branchId: params.branchId,
      selectedBranchId: branchStore.selectedBranchId,
      canSelectBranch: canSelectBranch.value,
      paramsPayload: params,
    })

    const response = await salesStore.fetchSalesList(params)
    if (response?.status === 'error') {
      throw new Error(response.message || 'تعذر تحديث سجل المبيعات')
    }
    const resData = response?.data || response
    if (resData) {
      sales.value = resData.items || []
      filters.total.value = resData.total ?? 0
      filters.kpiSum.value = resData.kpiSum || 0
      filters.kpiTax.value = resData.kpiTax ?? null
      filters.kpiDiscount.value = resData.kpiDiscount ?? null
      if (cursorMode) {
        const pagination = resData.pagination || {}
        cursorPagination.value = {
          hasNext: Boolean(pagination.hasNext),
          hasPrevious: Boolean(pagination.hasPrevious),
          nextCursor: pagination.nextCursor || null,
          previousCursor: pagination.previousCursor || null,
        }
      }
      isDataStale.value = false
      lastSuccessfulUpdate.value = new Date()
    } else {
      sales.value = []
      filters.total.value = 0
      filters.kpiSum.value = 0
      filters.kpiTax.value = null
      filters.kpiDiscount.value = null
      isDataStale.value = false
    }
  } catch (e) {
    const isAborted =
      e?.name === 'CanceledError' || e?.name === 'AbortError' || e?.message === 'canceled'
    if (!isAborted) {
      // احتفظ بالبيانات القديمة مع تنبيه واضح
      isDataStale.value = true
      showToast('⚠️ فشل تحديث البيانات. البيانات المعروضة قد تكون قديمة. حاول مرة أخرى.', 'warning')
    }
  } finally {
    isLoadingList.value = false
  }
}

const viewSaleDetails = async (saleId) => {
  if (detailsAbortCtrl) detailsAbortCtrl.abort()
  detailsAbortCtrl = new AbortController()
  isLoadingDetails.value = true
  try {
    const payload = await salesStore.fetchSaleDetails(saleId)
    const saleData = payload?.data || payload
    selectedSale.value = saleData && saleData.sale ? saleData.sale : saleData
    isEditingSale.value = false
    etaDetails.value = null
    showDetailsModal.value = true
    await loadEtaStatus(selectedSale.value?.id)
  } catch (e) {
    const isAborted =
      e?.name === 'CanceledError' || e?.name === 'AbortError' || e?.message === 'canceled'
    if (!isAborted) showToast('فشل في تحميل تفاصيل الفاتورة', 'error')
  } finally {
    isLoadingDetails.value = false
  }
}

const openSaleDetails = async (saleId) => {
  if (Number(route.query.id) === Number(saleId)) {
    await viewSaleDetails(saleId)
    return
  }

  await router.push({
    name: 'SalesHistory',
    query: { ...route.query, id: String(saleId) },
  })
}

const closeSaleDetails = async () => {
  if (isUpdatingSale.value) return
  showDetailsModal.value = false
  if (!route.query.id) return

  const query = { ...route.query }
  delete query.id
  await router.replace({ name: 'SalesHistory', query })
}

const openSaleEdit = async () => {
  if (!selectedSale.value || !canEditSelectedSale.value) return
  if (!costCenters.value.length) {
    await costCenterStore.fetchCostCenters()
  }
  const sale = selectedSale.value
  saleEditForm.value = {
    saleDate: String(sale.saleDate || sale.createdAt || '').slice(0, 10),
    notes: sale.notes || '',
    paymentMethodId: sale.paymentMethodId ? String(sale.paymentMethodId) : '',
    costCenterId: sale.costCenterId ? String(sale.costCenterId) : '',
    branchId: sale.branchId ? String(sale.branchId) : '',
    belowCostReason: '',
    items: (sale.items || []).map((item) => {
      const quantity = Number(item.quantity) || 0
      const savedPrice = Number(item.salePrice) || 0
      const savedDiscount = Number(item.discountValue) || 0
      return {
        productId: Number(item.productId),
        productName: item.productName || '',
        unitId: Number(item.unitId),
        unitName: item.unitName || '',
        quantity,
        salePrice: quantity > 0 ? Math.max(0, savedPrice - savedDiscount / quantity) : savedPrice,
        purchasePrice: Number(item.purchasePrice) || 0,
        conversionFactor: Number(item.conversionFactor) || 1,
        minSalePrice: Number(item.minSalePrice) || 0,
        hasBatchNumber: Number(item.hasBatchNumber) === 1,
        hasSerialNumber: Number(item.hasSerialNumber) === 1,
        batchNumber: item.batchNumber || '',
        expiryDate: item.expiryDate || '',
        serial: item.serial || '',
        priceOverrideConfirmed: false,
      }
    }),
  }
  saleEditProductQuery.value = ''
  saleEditProductResults.value = []
  saleEditProductError.value = ''
  isEditingSale.value = true
}

const searchSaleEditProducts = async () => {
  const query = saleEditProductQuery.value.trim()
  if (query.length < 2) {
    saleEditProductResults.value = []
    return
  }
  const branchId = saleEditForm.value.branchId || selectedSale.value?.branchId
  if (!branchId) {
    saleEditProductError.value = 'حدد الفرع قبل البحث عن المنتجات.'
    return
  }
  isSearchingSaleEditProducts.value = true
  saleEditProductError.value = ''
  try {
    const result = await productStore.searchProducts({
      query,
      branchId,
      limit: 50,
      force: true,
    })
    if (result.status !== 'success') {
      throw new Error(result.message || 'تعذر البحث عن المنتجات.')
    }
    saleEditProductResults.value = Array.isArray(result.data) ? result.data : []
  } catch (error) {
    saleEditProductError.value = error.message || 'تعذر البحث عن المنتجات.'
  } finally {
    isSearchingSaleEditProducts.value = false
  }
}

const addSaleEditProduct = (product) => {
  if (!product?.unitId) {
    saleEditProductError.value = 'لا توجد وحدة بيع أساسية مرتبطة بهذا المنتج.'
    return
  }
  const existing = saleEditForm.value.items.find(
    (item) =>
      Number(item.productId) === Number(product.id) &&
      Number(item.unitId) === Number(product.unitId),
  )
  if (existing) {
    existing.quantity = (Number(existing.quantity) || 0) + 1
  } else {
    saleEditForm.value.items.push({
      productId: Number(product.id),
      productName: product.name || '',
      unitId: Number(product.unitId),
      unitName: product.unitName || '',
      quantity: 1,
      salePrice: Number(product.campaignPrice ?? product.salePrice) || 0,
      purchasePrice: Number(product.purchasePrice) || 0,
      conversionFactor: Number(product.conversionFactor) || 1,
      minSalePrice: Number(product.minSalePrice) || 0,
      hasBatchNumber: Number(product.hasBatchNumber) === 1,
      hasSerialNumber: Number(product.hasSerialNumber) === 1,
      batchNumber: '',
      expiryDate: '',
      serial: '',
      priceOverrideConfirmed: false,
    })
  }
  saleEditProductQuery.value = ''
  saleEditProductResults.value = []
  saleEditProductError.value = ''
}

const removeSaleEditItem = (index) => {
  saleEditForm.value.items.splice(index, 1)
}

const onSaleEditBranchChange = () => {
  const selectedCostCenter = saleEditCostCenters.value.some(
    (center) => String(center.id) === String(saleEditForm.value.costCenterId),
  )
  if (!selectedCostCenter) {
    saleEditForm.value.costCenterId = ''
  }
}

const cancelSaleEdit = () => {
  isEditingSale.value = false
}

const submitSaleEdit = async () => {
  const sale = selectedSale.value
  if (!sale || !canEditSelectedSale.value || isUpdatingSale.value) return
  if (!saleEditForm.value.saleDate) {
    showToast('حدد تاريخ الفاتورة', 'error')
    return
  }
  if (!saleEditForm.value.items.length) {
    showToast('يجب أن تحتوي الفاتورة على صنف واحد على الأقل.', 'error')
    return
  }
  if (
    saleEditForm.value.items.some(
      (item) =>
        !Number.isFinite(Number(item.quantity)) ||
        Number(item.quantity) <= 0 ||
        !Number.isFinite(Number(item.salePrice)) ||
        Number(item.salePrice) < 0,
    )
  ) {
    showToast('راجع كميات وأسعار الأصناف قبل الحفظ.', 'error')
    return
  }

  isUpdatingSale.value = true
  try {
    const payload = {
      saleDate: saleEditForm.value.saleDate,
      notes: saleEditForm.value.notes,
      costCenterId: saleEditForm.value.costCenterId || null,
      items: saleEditForm.value.items.map((item) => ({
        productId: Number(item.productId),
        unitId: Number(item.unitId),
        quantity: Number(item.quantity),
        salePrice: Number(item.salePrice),
        belowCostConfirmed: Boolean(item.priceOverrideConfirmed),
        belowMinimumPriceConfirmed: Boolean(item.priceOverrideConfirmed),
        batchNumber: item.batchNumber || null,
        expiryDate: item.expiryDate || null,
        serial: item.serial || null,
      })),
      belowCostReason: saleEditForm.value.belowCostReason,
    }
    if (
      canSelectBranch.value &&
      String(saleEditForm.value.branchId) !== String(sale.branchId || '')
    ) {
      payload.branchId = Number(saleEditForm.value.branchId)
    }
    if (!hasSalePayment.value) {
      payload.paymentMethodId = saleEditForm.value.paymentMethodId || null
    }
    const result = await salesStore.updateSale(sale.id, payload)
    if (result?.status !== 'success') {
      showToast(result?.message || 'تعذر تعديل فاتورة البيع', 'error')
      return
    }
    isEditingSale.value = false
    showToast('تم تحديث الفاتورة بنجاح', 'success')
    await viewSaleDetails(sale.id)
    await fetchSalesHistory(true)
  } finally {
    isUpdatingSale.value = false
  }
}

const voidSelectedSale = async () => {
  const sale = selectedSale.value
  if (!sale || !canVoidSelectedSale.value || isVoidingSale.value) return
  const confirmed = await AlertService.confirm(
    'سيتم إلغاء الفاتورة وعكس قيدها وحركة مخزونها إن وُجدت. لا يمكن إلغاء فاتورة عليها تحصيل أو مرتجع. هل تريد المتابعة؟',
    'تأكيد إلغاء البيع',
  )
  if (!confirmed) return

  isVoidingSale.value = true
  try {
    const result = await salesStore.voidSale(sale.id, 'إلغاء من سجل المبيعات')
    if (result?.status !== 'success') {
      showToast(result?.message || 'تعذر إلغاء فاتورة البيع', 'error')
      return
    }
    showDetailsModal.value = false
    selectedSale.value = null
    filters.clearSelection()
    showToast('تم إلغاء فاتورة البيع بنجاح', 'success')
    await fetchSalesHistory(true)
  } finally {
    isVoidingSale.value = false
  }
}

const toggleSort = (key) => {
  if (filters.sortKey.value === key) filters.sortAsc.value = !filters.sortAsc.value
  else {
    filters.sortKey.value = key
    filters.sortAsc.value = true
  }
  try {
    localStorage.setItem('sales_hist_sortKey', filters.sortKey.value)
    localStorage.setItem('sales_hist_sortAsc', filters.sortAsc.value ? '1' : '0')
  } catch {}
  resetSalesCursor()
  filters.page.value = 1
  fetchSalesHistory()
}

const markSelectedAsPaid = async () => {
  if (!filters.selectedIds.value.length || isMarkingPaid.value) return
  const rows = (sales.value || []).filter((s) => new Set(filters.selectedIds.value).has(s.id))
  const payable = rows.filter((s) => isSalePaymentEligible(s) && getSaleRemaining(s) > 0.0001)
  if (!payable.length) {
    showToast('لا توجد فواتير قابلة للتحصيل ضمن المحدد', 'info')
    return
  }
  const batchPaymentMethodId = cashMethodId.value ?? collectiblePaymentMethods.value[0]?.id
  if (!batchPaymentMethodId) {
    showToast('لا توجد طريقة دفع متاحة لتحصيل الفواتير المحددة', 'error')
    return
  }
  const confirmed = await AlertService.confirm(
    `سيتم تعليم ${payable.length} فاتورة كمسددة. هل تريد المتابعة؟`,
    'تسديد الفواتير',
  )
  if (!confirmed) return
  isMarkingPaid.value = true
  let ok = 0,
    fail = 0
  for (const s of payable) {
    try {
      const remaining = getSaleRemaining(s)
      if (remaining <= 0) {
        ok++
        continue
      }
      const paymentMethodId = Number(batchPaymentMethodId)
      const storageKey = collectPaymentStorageKey(s.id)
      const intendedPayload = {
        saleId: Number(s.id),
        customerId: s.customerId ? Number(s.customerId) : undefined,
        amount: Number(remaining),
        paymentDate: getLocalDateISO(new Date()),
        paymentMethodId: paymentMethodId,
      }
      let pending = loadPendingCollectPayment(s.id)
      if (
        pending &&
        (Number(pending.payload.saleId) !== intendedPayload.saleId ||
          Number(pending.payload.amount) !== intendedPayload.amount ||
          Number(pending.payload.paymentMethodId) !== intendedPayload.paymentMethodId ||
          Number(pending.payload.customerId || 0) !== Number(intendedPayload.customerId || 0))
      ) {
        fail++
        continue
      }
      if (!pending) {
        pending = {
          key: createIdempotencyKey(),
          payload: intendedPayload,
          fingerprint: JSON.stringify(intendedPayload),
        }
        sessionStorage.setItem(storageKey, JSON.stringify(pending))
      }

      const res = await salesStore.addSalePayment(pending.payload, pending.key)
      if (res?.status === 'success') {
        sessionStorage.removeItem(storageKey)
        ok++
      } else if (!res?.httpStatus || res.httpStatus >= 500) {
        fail++
      } else {
        sessionStorage.removeItem(storageKey)
        fail++
      }
    } catch (error) {
      console.error(`Bulk sale payment failed for sale ${s.id}:`, error)
      fail++
    }
  }
  isMarkingPaid.value = false
  showToast(
    `تمت معالجة ${ok} بنجاح، وفشل ${fail}${fail ? '؛ ستبقى الفواتير الفاشلة محددة لإعادة المحاولة' : ''}`,
    fail ? 'warning' : 'success',
  )
  if (!fail) filters.clearSelection()
  fetchSalesHistory()
}

const exportSelectedCsv = () => {
  const rows = (sales.value || []).filter((s) => new Set(filters.selectedIds.value).has(s.id))
  if (!rows.length) {
    showToast('لا توجد فواتير محددة للتصدير', 'info')
    return
  }

  const headers = [
    'رقم الفاتورة',
    'التاريخ',
    'العميل',
    'عدد الأصناف',
    'الإجمالي',
    'الحالة',
    'طريقة الدفع',
  ]
  const data = rows.map((s) => [
    s.invoiceNumber || `#${s.id}`,
    formatDateTime(s.createdAt),
    s.customerName || 'عميل نقدي',
    s.totalItems,
    formatPrice(getSaleGross(s)),
    getStatusLabel(s.status === 'canceled' ? 'canceled' : s.dynamicStatus),
    getPaymentMethodName(s.paymentMethodId),
  ])

  const csvContent = [
    headers.join(','),
    ...data.map((row) => row.map((cell) => `"${String(cell).replace(/"/g, '""')}"`).join(',')),
  ].join('\n')

  const blob = new Blob(['\uFEFF' + csvContent], { type: 'text/csv;charset=utf-8;' })
  const link = document.createElement('a')
  const url = URL.createObjectURL(blob)
  link.setAttribute('href', url)
  link.setAttribute('download', `sales-export-${new Date().getTime()}.csv`)
  link.style.visibility = 'hidden'
  document.body.appendChild(link)
  link.click()
  document.body.removeChild(link)
  showToast(`تم تصدير ${rows.length} فاتورة بنجاح`, 'success')
}

const printSelected = () => {
  const rows = (sales.value || []).filter((s) => new Set(filters.selectedIds.value).has(s.id))
  if (!rows.length) return
  const win = window.open('', '_blank')
  const totalSelected = rows.reduce((sum, s) => sum + parseFloat(getSaleGross(s) || 0), 0)
  const html = `<!DOCTYPE html><html lang="ar"><head><meta charset="utf-8"/><title>طباعة فواتير</title><style>body{font-family:Tahoma,Arial,sans-serif;direction:rtl}table{width:100%;border-collapse:collapse}th,td{border:1px solid #ddd;padding:8px;text-align:center}th{background:#f5f5f5}</style></head><body><h3>فواتير مختارة</h3><table><thead><tr><th>#</th><th>الوقت والتاريخ</th><th>العميل</th><th>الأصناف</th><th>الإجمالي</th><th>الحالة</th></tr></thead><tbody>${rows.map((s) => `<tr><td>${s.id}</td><td>${formatDateTime(s.createdAt)}</td><td>${s.customerName || 'عميل نقدي'}</td><td>${s.totalItems}</td><td>${formatPrice(getSaleGross(s))}</td><td>${getStatusLabel(s.dynamicStatus)}</td></tr>`).join('')}</tbody><tfoot><tr><th colspan="3">الملخص</th><th>${rows.length} فاتورة</th><th>${formatPrice(totalSelected)}</th><th></th></tr></tfoot></table></body></html>`
  win.document.open()
  win.document.write(html)
  win.document.close()
  win.onload = () => {
    win.print()
    setTimeout(() => {
      try {
        win.close()
      } catch {}
    }, 300)
  }
}

const printSaleDetails = async () => {
  if (!selectedSale.value) return
  try {
    const printOptions = await resolvePrintOptions(selectedSale.value, branchStore.selectedBranchId)
    const html = getBuilderByTemplate(printOptions.template)(selectedSale.value, printOptions)
    await printDocument(html)
  } catch (error) {
    showToast(
      error?.response?.data?.message || error.message || 'تعذر تحميل إعدادات الطباعة لهذا الفرع.',
      'error',
    )
  }
}

// isMounting flag: يمنع الـ watches من إطلاق fetchSalesHistory() أثناء onMounted
let isMounting = true

watch(
  [
    () => filters.dateFrom.value,
    () => filters.dateTo.value,
    () => filters.statusFilter.value,
    () => filters.customerFilter.value,
    () => filters.perPage.value,
  ],
  () => {
    if (isMounting) return
    resetSalesCursor()
    try {
      localStorage.setItem('sales_hist_dateFrom', filters.dateFrom.value || '')
      localStorage.setItem('sales_hist_dateTo', filters.dateTo.value || '')
      localStorage.setItem('sales_hist_status', filters.statusFilter.value || '')
      localStorage.setItem('sales_hist_customer', filters.customerFilter.value || '')
      localStorage.setItem('sales_hist_perPage', filters.perPage.value.toString())
    } catch {}
    resetSalesCursor()
    filters.page.value = 1
    fetchSalesHistory()
  },
)

watch(
  () => filters.page.value,
  () => {
    if (isMounting) return
    try {
      localStorage.setItem('sales_hist_page', filters.page.value.toString())
    } catch {}
    fetchSalesHistory()
  },
)

// selectedBranch مُزال من watch — تغيير الفرع يُعالج عبر onBranchChange() مباشرة
// إبقاؤه يُسبب race condition: fetchBranches() تُغيّر selectedBranchId أثناء onMounted فيُطلق watch مبكراً

watch(
  () => filters.searchQuery.value,
  () => {
    if (isMounting) return
    resetSalesCursor()
    if (searchTimer) clearTimeout(searchTimer)
    filters.page.value = 1
    searchTimer = setTimeout(() => fetchSalesHistory(), 400)
  },
)

watch(
  () => filters.customerFilter.value,
  (nv) => {
    const selected = (customers.value || []).find((c) => String(c.id) === String(nv))
    filters.customerSearch.value = selected ? selected.name || selected.customerName || '' : ''
  },
)

watch(
  () => route.query.id,
  async (nv) => {
    if (Number(nv || 0) > 0) {
      try {
        await viewSaleDetails(Number(nv))
      } catch {}
      return
    }
    showDetailsModal.value = false
    selectedSale.value = null
  },
)

onMounted(async () => {
  try {
    const data = await bootstrapStore.fetchPaymentsData()
    if (data.customers) customerStore.customers = data.customers
    if (data.paymentMethods) paymentStore.paymentMethods = data.paymentMethods
    await Promise.all([
      fetchSettings(),
      settingsStore.fetchTaxSettings().catch(() => {}),
      ensureExemptionLoaded().catch(() => {}),
    ])
  } catch (bootstrapError) {
    await Promise.all([
      fetchSettings(),
      settingsStore.fetchTaxSettings().catch(() => {}),
      ensureExemptionLoaded().catch(() => {}),
      customerStore.fetchCustomers().catch(() => {}),
      paymentStore.fetchPaymentMethods().catch(() => {}),
    ])
  }
  try {
    taxRate.value = settingsStore.isTaxEnabled.value ? settingsStore.getTaxRate.value : 0
  } catch {}

  const hadPriorBranchChoice = localStorage.getItem('selectedBranchId') !== null
  try {
    branchStore.loadFromStorage()
    if (!branchStore.branches || branchStore.branches.length === 0) {
      await branchStore.fetchBranches()
    }
  } catch (err) {
    console.error('[SalesHistory] Failed to initialize branches:', err)
    showToast('فشل في تحميل قائمة الفروع', 'error')
    return
  }

  userChoseBranch.value = hadPriorBranchChoice

  let resolvedBranchId = branchStore.selectedBranchId
  if (!canSelectBranch.value) {
    try {
      resolvedBranchId = branchIsolation.getRequiredBranchId()
    } catch (err) {
      console.error('[SalesHistory] Failed to resolve branch ID:', err)
      showToast(err.message || 'لم يتم تعيين الفرع', 'error')
      return
    }
  }

  logger.debug('[SalesHistory] Before first API call:', {
    selectedBranchId: branchStore.selectedBranchId,
    selectedBranch: branchStore.selectedBranch?.name || null,
    canSelectBranch: canSelectBranch.value,
    resolvedBranchId,
    branchesCount: branchStore.branches.length,
  })

  const selected = customers.value.find(
    (c) => String(c.id) === String(filters.customerFilter.value),
  )
  filters.customerSearch.value = selected ? selected.name || selected.customerName || '' : ''
  resetSalesCursor()
  filters.page.value = 1
  isMounting = false
  fetchSalesHistory()
  if (Number(route.query.id || 0) > 0) {
    try {
      await viewSaleDetails(Number(route.query.id))
    } catch {}
  }
})

onUnmounted(() => {
  if (listAbortCtrl) listAbortCtrl.abort()
  if (detailsAbortCtrl) detailsAbortCtrl.abort()
  if (searchTimer) clearTimeout(searchTimer)
  if (typeof window !== 'undefined') document.body.style.overflow = ''
})
</script>

<style scoped>
/* Form Inputs */
.filter-input {
  @apply h-9 w-full bg-white border border-slate-200 rounded-md px-3 text-[11px] font-bold text-slate-700 focus:ring-2 focus:ring-blue-500/10 focus:border-blue-500 outline-none transition-all;
}

/* Status Badges */
.status-paid-v2 {
  @apply bg-emerald-50 text-emerald-600 border-emerald-100;
}

.status-unpaid-v2 {
  @apply bg-rose-50 text-rose-600 border-rose-100;
}

.status-partial-v2 {
  @apply bg-amber-50 text-amber-600 border-amber-100;
}

/* Pagination */
/* Scrollbar */

/* Transition Classes */
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.2s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}

.slide-down-enter-active,
.slide-down-leave-active {
  transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
}

.slide-down-enter-from,
.slide-down-leave-to {
  opacity: 0;
  transform: translateY(-10px);
}

.slide-up-enter-active,
.slide-up-leave-active {
  transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
}

.slide-up-enter-from,
.slide-up-leave-to {
  opacity: 0;
  transform: translate(-50%, 20px);
}

.animate-modalIn {
  animation: modalIn 0.2s cubic-bezier(0.16, 1, 0.3, 1);
}
</style>
