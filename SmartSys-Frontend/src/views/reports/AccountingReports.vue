<template>
  <div
    class="min-h-screen bg-[#fafafa] text-slate-900 font-sans antialiased selection:bg-blue-100"
    dir="rtl"
  >
    <PageLoadingBar :active="loadingAll" />

    <div class="max-w-[1800px] mx-auto p-4 lg:p-8 space-y-8">
      <PageHeader
        :breadcrumb="{
          parent: { label: 'التقارير', path: '/reports/sales-analytics' },
          current: 'التقارير المالية والمحاسبية',
        }"
        title="التقارير المالية والمحاسبية"
        description="ميزان المراجعة والقوائم المالية والتدفقات النقدية وتحليلات الذمم والمخزون."
        :branches="branches"
        :selectedBranch="selectedBranch === 'all' ? null : selectedBranch"
        :hasExplicitSelection="true"
        @branch-changed="selectedBranch = $event === null ? 'all' : $event"
      >
        <template #controls>
          <LoadingButton
            text="تحديث التقارير"
            loadingText="جارٍ تحديث التقارير..."
            icon="fas fa-sync-alt"
            :isLoading="loadingAll"
            variant="secondary"
            class="h-9 px-4 rounded-md border border-slate-200 bg-white text-slate-600 text-xs shadow-sm hover:bg-slate-50"
            @click="loadAll"
          />
        </template>
      </PageHeader>

      <main class="space-y-8">
        <section class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-visible">
          <div class="p-6 space-y-6">
            <div class="flex items-center justify-between px-1">
              <h3
                class="text-[10px] font-bold text-slate-400 uppercase tracking-widest flex items-center gap-2"
              >
                <i class="fas fa-filter text-blue-500"></i> معايير التقرير المحاسبي
              </h3>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-12 gap-4 items-end">
              <div class="lg:col-span-2 space-y-1.5 group">
                <label class="metadata-label">من تاريخ</label>
                <div class="relative">
                  <input
                    ref="startRef"
                    type="date"
                    v-model="filters.start"
                    class="filter-input-v2 font-mono"
                    style="padding-left: 2rem"
                  />
                  <i
                    @click="startRef?.showPicker?.()"
                    class="fas fa-calendar absolute left-3 top-1/2 -translate-y-1/2 text-slate-300 text-[10px] cursor-pointer hover:text-slate-500 transition-colors"
                  ></i>
                </div>
              </div>

              <div class="lg:col-span-2 space-y-1.5 group">
                <label class="metadata-label">إلى تاريخ</label>
                <div class="relative">
                  <input
                    ref="endRef"
                    type="date"
                    v-model="filters.end"
                    class="filter-input-v2 font-mono"
                    style="padding-left: 2rem"
                  />
                  <i
                    @click="endRef?.showPicker?.()"
                    class="fas fa-calendar-check absolute left-3 top-1/2 -translate-y-1/2 text-slate-300 text-[10px] cursor-pointer hover:text-slate-500 transition-colors"
                  ></i>
                </div>
              </div>

              <div class="lg:col-span-2 space-y-1.5 group">
                <label class="metadata-label">الميزانية كما في</label>
                <div class="relative">
                  <input
                    ref="asOfRef"
                    type="date"
                    v-model="filters.asOf"
                    class="filter-input-v2 font-mono"
                    style="padding-left: 2rem"
                  />
                  <i
                    @click="asOfRef?.showPicker?.()"
                    class="fas fa-history absolute left-3 top-1/2 -translate-y-1/2 text-slate-300 text-[10px] cursor-pointer hover:text-slate-500 transition-colors"
                  ></i>
                </div>
              </div>

              <div class="lg:col-span-4 space-y-1.5">
                <label class="metadata-label">حساب الأستاذ المساعد</label>
                <select
                  v-model.number="filters.ledgerAccountId"
                  class="filter-input-v2 appearance-none font-bold"
                >
                  <option value="">-- عرض كافة الحسابات --</option>
                  <optgroup label="حسابات المنشأة" v-if="tenantAccounts.length">
                    <option
                      v-for="acc in tenantAccounts"
                      :key="'lg-tenant-' + acc.id"
                      :value="acc.id"
                    >
                      {{ accOptionLabel(acc) }}
                    </option>
                  </optgroup>
                  <optgroup label="الحسابات الافتراضية" v-if="globalAccounts.length">
                    <option
                      v-for="acc in globalAccounts"
                      :key="'lg-global-' + acc.id"
                      :value="acc.id"
                    >
                      {{ accOptionLabel(acc) }}
                    </option>
                  </optgroup>
                </select>
              </div>

              <div class="lg:col-span-2">
                <LoadingButton
                  text="تطبيق الفلاتر"
                  loadingText="جاري التحديث..."
                  :isLoading="loadingAll"
                  variant="primary"
                  icon="fas fa-search"
                  class="h-9 w-full rounded-md text-xs shadow-sm"
                  @click="loadAll"
                />
              </div>
            </div>
          </div>
        </section>

        <section
          class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6"
          aria-label="ملخص التقارير المحاسبية"
        >
          <StatCardB
            label="إجمالي الإيرادات"
            :value="loadingAll ? '...' : fmt(incomeStatement.revenues)"
            icon="fa-arrow-trend-up"
            bg="bg-emerald-50"
            color="text-emerald-600"
            mono
            icon-shadow
          />
          <StatCardB
            label="إجمالي المصروفات"
            :value="loadingAll ? '...' : fmt(incomeStatement.expenses)"
            icon="fa-arrow-trend-down"
            bg="bg-rose-50"
            color="text-rose-600"
            mono
            icon-shadow
          />
          <StatCardB
            label="صافي الأرباح"
            :value="loadingAll ? '...' : fmt(incomeStatement.netIncome)"
            :value-color-class="
              Number(incomeStatement.netIncome) >= 0 ? 'text-emerald-600' : 'text-rose-600'
            "
            icon="fa-scale-balanced"
            bg="bg-blue-50"
            color="text-blue-600"
            mono
            icon-shadow
          />
          <StatCardB
            label="حسابات ميزان المراجعة"
            :value="loadingAll ? '...' : trialBalance.length.toLocaleString('en-US')"
            icon="fa-list-ol"
            bg="bg-indigo-50"
            color="text-indigo-600"
            mono
            icon-shadow
          />
        </section>

        <div class="space-y-8">
          <section class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-sm">
            <div
              class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3 bg-slate-50/50"
            >
              <h2
                class="text-xs font-bold text-slate-900 uppercase tracking-widest flex items-center gap-2"
              >
                <i class="fas fa-list-check text-blue-500"></i>
                ميزان المراجعة بالمجاميع
              </h2>
              <span class="text-[10px] font-bold text-slate-400"
                >{{ trialBalance.length.toLocaleString('en-US') }} حساب</span
              >
            </div>
            <div class="overflow-x-auto">
              <table class="w-full min-w-[760px] text-right border-collapse">
                <thead>
                  <tr class="bg-slate-50/50 border-b border-slate-200">
                    <th
                      class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest"
                    >
                      كود الحساب
                    </th>
                    <th
                      class="px-4 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest"
                    >
                      اسم الحساب
                    </th>
                    <th
                      class="px-4 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest"
                    >
                      النوع
                    </th>
                    <th
                      class="px-4 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-center"
                    >
                      مدين (+)
                    </th>
                    <th
                      class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-center"
                    >
                      دائن (-)
                    </th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-medium text-xs">
                  <tr
                    v-for="row in trialBalance"
                    :key="row.accountId"
                    class="hover:bg-blue-50/10 transition-all group"
                  >
                    <td class="px-6 py-4 font-mono font-bold text-blue-600">{{ row.code }}</td>
                    <td class="px-4 py-4 text-slate-700 font-bold">{{ row.name }}</td>
                    <td class="px-4 py-4 text-slate-400 text-[10px]">{{ row.type || '—' }}</td>
                    <td class="px-4 py-4 text-center font-mono font-bold text-rose-600">
                      {{ fmt(row.totalDebit) }}
                    </td>
                    <td class="px-6 py-4 text-center font-mono font-bold text-emerald-600">
                      {{ fmt(row.totalCredit) }}
                    </td>
                  </tr>
                  <tr v-if="!trialBalance.length">
                    <td colspan="5" class="py-24 text-center text-slate-300">
                      <i class="fas fa-list-check text-3xl mb-4 opacity-20"></i>
                      <p class="text-xs font-bold uppercase tracking-widest">
                        لا توجد بيانات لميزان المراجعة
                      </p>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </section>

          <aside class="grid grid-cols-1 xl:grid-cols-2 gap-6">
            <div class="bg-white border border-slate-200 rounded-xl p-6 shadow-sm">
              <h2
                class="text-xs font-bold text-slate-900 uppercase tracking-widest flex items-center gap-2 mb-6"
              >
                <i class="fas fa-chart-line text-blue-500"></i> ملخص قائمة الدخل
              </h2>
              <div class="space-y-4">
                <div class="flex justify-between items-center">
                  <span class="text-xs font-medium text-slate-500">إجمالي الإيرادات</span>
                  <span class="text-sm font-bold font-mono text-emerald-600"
                    >+{{ fmt(incomeStatement.revenues) }}</span
                  >
                </div>
                <div class="flex justify-between items-center">
                  <span class="text-xs font-medium text-slate-500">إجمالي التكاليف</span>
                  <span class="text-sm font-bold font-mono text-rose-600"
                    >-{{ fmt(incomeStatement.expenses) }}</span
                  >
                </div>
                <div class="pt-5 border-t border-slate-100 flex justify-between items-center">
                  <div class="flex flex-col">
                    <span class="text-sm font-bold text-slate-800">صافي الأرباح</span>
                  </div>
                  <span
                    class="text-xl font-bold font-mono tracking-tighter"
                    :class="incomeStatement.netIncome >= 0 ? 'text-emerald-600' : 'text-rose-600'"
                    >{{ fmt(incomeStatement.netIncome) }}</span
                  >
                </div>
              </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-xl p-5 sm:p-6 shadow-sm">
              <div class="flex items-center justify-between mb-5 px-1">
                <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">
                  سلامة ربط الفروع
                </h3>
                <LoadingButton
                  text=""
                  loadingText=""
                  :showTextDuringLoad="false"
                  icon="fas fa-rotate"
                  :isLoading="loadingCoverage"
                  variant="secondary"
                  class="w-8 h-8 rounded-lg bg-slate-50 p-0 text-slate-400 shadow-inner hover:text-blue-600"
                  aria-label="تحديث سلامة ربط الفروع"
                  @click="loadCoverage"
                />
              </div>

              <div v-if="coverage" class="space-y-4">
                <div class="grid grid-cols-3 gap-3">
                  <div class="p-3 bg-slate-50 border border-slate-100 rounded-lg text-center">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">
                      نشطة
                    </p>
                    <p class="text-lg font-bold text-slate-900">
                      {{ coverage.activeCount ?? coverage.totalBranches }}
                    </p>
                  </div>
                  <div class="p-3 bg-slate-50 border border-slate-100 rounded-lg text-center">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">
                      معطلة
                    </p>
                    <p class="text-lg font-bold text-slate-500">
                      {{ coverage.inactiveCount ?? 0 }}
                    </p>
                  </div>
                  <div
                    :class="[
                      coverage.missingCount > 0
                        ? 'bg-rose-50 border-rose-100 text-rose-600'
                        : 'bg-emerald-50 border-emerald-100 text-emerald-600',
                    ]"
                    class="p-3 border rounded-lg text-center"
                  >
                    <p class="text-[10px] font-bold uppercase tracking-widest mb-1">غير مرتبطة</p>
                    <p class="text-lg font-bold font-mono">{{ coverage.missingCount }}</p>
                  </div>
                </div>

                <div
                  v-if="(coverage.missingBranches || []).length"
                  class="border border-slate-100 rounded-lg overflow-hidden"
                >
                  <table class="w-full text-right text-xs">
                    <tbody class="divide-y divide-slate-50">
                      <tr
                        v-for="w in coverage.missingBranches"
                        :key="w.id"
                        class="hover:bg-rose-50 transition-colors"
                      >
                        <td class="px-4 py-2.5 font-bold text-slate-700">{{ w.name }}</td>
                        <td class="px-4 py-2.5 text-left">
                          <span class="text-rose-500 font-bold">غير مرتبط</span>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
                <div
                  v-else
                  class="p-4 rounded-lg bg-emerald-50 border border-emerald-100 flex items-center gap-3"
                >
                  <i class="fas fa-check-double text-emerald-500 text-xs"></i>
                  <p class="text-xs font-bold text-emerald-800">
                    كافة الفروع مرتبطة ومؤمنة محاسبياً.
                  </p>
                </div>
              </div>
            </div>
          </aside>
        </div>

        <section class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-sm">
          <div class="px-6 py-4 border-b border-slate-100 bg-slate-50/50 flex items-center gap-2">
            <i class="fas fa-scale-balanced text-indigo-500"></i>
            <h2 class="text-xs font-bold text-slate-900 uppercase tracking-widest">
              الميزانية العمومية
            </h2>
          </div>

          <div class="p-5 sm:p-6 grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-6">
            <div
              v-for="category in [
                {
                  id: 'asset',
                  label: 'الأصول',
                  icon: 'fa-vault',
                  color: 'text-blue-600',
                  border: 'border-blue-100',
                },
                {
                  id: 'liability',
                  label: 'الخصوم',
                  icon: 'fa-hand-holding-dollar',
                  color: 'text-rose-600',
                  border: 'border-rose-100',
                },
                {
                  id: 'equity',
                  label: 'حقوق الملكية',
                  icon: 'fa-scale-balanced',
                  color: 'text-emerald-600',
                  border: 'border-emerald-100',
                },
              ]"
              :key="category.id"
              class="rounded-xl border border-slate-100 bg-slate-50/50 p-4 space-y-4"
            >
              <h3
                :class="[category.color, category.border]"
                class="text-xs font-bold tracking-wider border-b pb-2"
              >
                <i :class="['fas', category.icon, 'ml-2']"></i> {{ category.label }}
              </h3>
              <ul class="space-y-3">
                <li
                  v-for="item in balanceSheet[category.id]"
                  :key="item.id"
                  class="flex justify-between items-baseline gap-3 border-b border-slate-100 pb-3 last:border-0 last:pb-0 group"
                >
                  <span
                    class="text-xs font-medium text-slate-600 group-hover:text-slate-900 transition-colors"
                    >{{ item.code }} — {{ item.name }}</span
                  >
                  <span
                    class="font-bold font-mono text-xs tracking-tighter text-slate-900 whitespace-nowrap"
                    >{{ fmt(item.balance) }}</span
                  >
                </li>
                <li v-if="!balanceSheet[category.id].length" class="text-xs text-slate-400">
                  لا توجد بيانات مسجلة
                </li>
              </ul>
            </div>
          </div>
        </section>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
          <section class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-sm">
            <div
              class="px-6 py-4 bg-slate-50/50 border-b border-slate-100 flex items-center justify-between gap-3"
            >
              <div class="flex items-center gap-3">
                <i class="fas fa-triangle-exclamation text-amber-500 text-sm"></i>
                <h2 class="text-xs font-bold text-slate-900 uppercase tracking-widest">
                  تحليل صافي القيمة البيعية
                </h2>
              </div>
              <div class="flex items-center gap-2">
                <LoadingButton
                  text=""
                  loadingText=""
                  :showTextDuringLoad="false"
                  icon="fas fa-rotate"
                  :isLoading="loadingNrv"
                  variant="secondary"
                  class="w-8 h-8 rounded-md border border-slate-200 bg-white p-0 text-slate-400 shadow-sm hover:text-blue-600"
                  aria-label="تحديث تحليل صافي القيمة البيعية"
                  @click="loadNrv"
                />
                <button
                  v-if="nrvData?.count > 0"
                  @click="postWriteDown"
                  class="h-8 px-3 bg-blue-600 text-white text-[10px] font-bold rounded-md shadow-sm hover:bg-blue-700"
                >
                  تسجيل قيد تخفيض
                </button>
              </div>
            </div>
            <div class="p-6">
              <div v-if="!nrvData" class="py-12 text-center text-xs text-slate-400">
                بانتظار تحديث التقرير
              </div>
              <div
                v-else-if="nrvData.count === 0"
                class="py-12 text-center text-emerald-600 flex flex-col items-center gap-2"
              >
                <i class="fas fa-check-circle text-2xl"></i>
                <p class="text-xs font-bold">كافة المخزون مطابق لمعايير IAS 2</p>
              </div>
              <div v-else class="space-y-4">
                <div
                  class="flex justify-between items-center p-3 bg-amber-50 border border-amber-100 rounded-lg"
                >
                  <span class="text-[10px] font-bold text-amber-800 uppercase"
                    >إجمالي مخصص التخفيض المطلوب:</span
                  >
                  <span class="text-sm font-bold font-mono text-rose-600">{{
                    fmt(nrvData.totalImpairment)
                  }}</span>
                </div>
                <div
                  v-if="writeDownResult"
                  :class="
                    writeDownResult.status === 'success'
                      ? 'bg-emerald-50 border-emerald-200 text-emerald-700'
                      : 'bg-rose-50 border-rose-200 text-rose-700'
                  "
                  class="p-3 rounded-lg border text-[10px] font-bold flex items-center justify-between"
                >
                  <span
                    ><i
                      :class="
                        writeDownResult.status === 'success'
                          ? 'fas fa-check-circle'
                          : 'fas fa-times-circle'
                      "
                      class="ml-2"
                    ></i
                    >{{
                      writeDownResult.status === 'success'
                        ? 'تم تسجيل قيد التخفيض بنجاح'
                        : writeDownResult.message || 'فشل تسجيل القيد'
                    }}</span
                  >
                  <span
                    v-if="writeDownResult.status === 'success' && writeDownResult.data?.totalAmount"
                    class="font-mono"
                    >{{ fmt(writeDownResult.data.totalAmount) }}</span
                  >
                </div>
                <div class="overflow-x-auto max-h-48 custom-scroll">
                  <table
                    class="w-full min-w-[760px] text-right text-[11px] font-medium border-collapse"
                  >
                    <thead class="bg-slate-50 sticky top-0">
                      <tr class="text-slate-400 font-bold uppercase border-b border-slate-100">
                        <th class="px-4 py-3 text-[10px]">المنتج</th>
                        <th class="px-4 py-3 text-[10px]">الفرع</th>
                        <th class="px-4 py-3 text-[10px] text-center">الكمية</th>
                        <th class="px-4 py-3 text-[10px] text-center">متوسط التكلفة</th>
                        <th class="px-4 py-3 text-[10px] text-center">سعر البيع</th>
                        <th class="px-4 py-3 text-[10px] text-center">فرق الوحدة</th>
                        <th class="px-4 py-3 text-[10px] text-left">إجمالي الفرق</th>
                      </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                      <tr
                        v-for="item in nrvData.items"
                        :key="`${item.productId}-${item.branchId}`"
                        class="hover:bg-slate-50"
                      >
                        <td class="py-2 px-3 font-bold text-slate-700">{{ item.productName }}</td>
                        <td class="py-2 px-3 text-slate-500">{{ item.branchName || '—' }}</td>
                        <td class="py-2 px-3 text-center font-mono">{{ item.qtyOnHand }}</td>
                        <td class="py-2 px-3 text-center font-mono text-slate-600">
                          {{ fmt(item.avgCost ?? item.unitCost) }}
                        </td>
                        <td class="py-2 px-3 text-center font-mono text-slate-600">
                          {{ fmt(item.nrv ?? item.salePrice) }}
                        </td>
                        <td
                          class="py-2 px-3 text-center font-mono"
                          :class="
                            (item.unitDiff ??
                              item.marginPerUnit ??
                              (item.nrv ?? item.salePrice) - (item.avgCost ?? item.unitCost)) < 0
                              ? 'text-rose-600'
                              : 'text-emerald-600'
                          "
                        >
                          {{
                            fmt(
                              item.unitDiff ??
                                item.marginPerUnit ??
                                (item.nrv ?? item.salePrice) - (item.avgCost ?? item.unitCost),
                            )
                          }}
                        </td>
                        <td class="py-2 px-3 text-left font-bold font-mono text-rose-600">
                          {{ fmt(item.impairmentAmount) }}
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </section>

          <section class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-sm">
            <div
              class="px-6 py-4 bg-slate-50/50 border-b border-slate-100 flex items-center justify-between gap-3"
            >
              <div class="flex items-center gap-3">
                <i class="fas fa-hourglass-half text-rose-500 text-sm"></i>
                <h2 class="text-xs font-bold text-slate-900 uppercase tracking-widest">
                  تحليل أعمار الذمم
                </h2>
              </div>
              <div class="flex items-center gap-2">
                <input
                  type="date"
                  v-model="arAgingAsOf"
                  class="filter-input-v2 h-9 w-[132px] px-2 text-[10px] font-mono"
                  aria-label="تاريخ حساب أعمار الذمم"
                />
                <LoadingButton
                  text=""
                  loadingText=""
                  :showTextDuringLoad="false"
                  icon="fas fa-rotate"
                  :isLoading="loadingArAging"
                  variant="secondary"
                  class="w-8 h-8 rounded-md border border-slate-200 bg-white p-0 text-slate-400 shadow-sm hover:text-blue-600"
                  aria-label="تحديث تحليل أعمار الديون"
                  @click="loadArAging"
                />
              </div>
            </div>
            <div class="p-6 space-y-6">
              <div v-if="!arAgingData" class="py-12 text-center text-xs text-slate-400">
                حدّث البيانات لعرض التقرير
              </div>
              <template v-else>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div class="p-4 bg-white border border-slate-200 rounded-xl">
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">
                      إجمالي الذمم
                    </p>
                    <p class="text-lg font-bold font-mono tracking-tighter text-slate-900">
                      {{ fmt(arAgingData.totalOutstanding) }}
                    </p>
                  </div>
                  <div class="p-4 bg-rose-50 border border-rose-100 rounded-lg">
                    <p class="text-[10px] font-bold text-rose-500 uppercase tracking-widest mb-1">
                      مخصص الديون المشكوك فيها
                    </p>
                    <p class="text-lg font-bold font-mono tracking-tighter text-rose-600">
                      {{ fmt(arAgingData.totalProvision) }}
                    </p>
                  </div>
                </div>

                <div class="space-y-6">
                  <div v-for="(bucket, k) in arAgingData.buckets" :key="k" class="space-y-2">
                    <div class="flex justify-between items-end">
                      <span class="text-[10px] font-bold text-slate-500">{{ bucket.label }}</span>
                      <div class="flex items-center gap-3">
                        <span
                          v-if="bucket.rate != null"
                          class="text-[10px] font-bold text-slate-400"
                          >معدل المخصص: {{ (bucket.rate * 100).toFixed(0) }}%</span
                        >
                        <span class="text-xs font-bold font-mono text-slate-900">{{
                          fmt(bucket.totalOutstanding)
                        }}</span>
                      </div>
                    </div>
                    <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                      <div
                        class="h-full bg-rose-500 transition-all duration-1000"
                        :style="{
                          width:
                            Math.min(
                              100,
                              (bucket.totalOutstanding / arAgingData.totalOutstanding) * 100,
                            ) + '%',
                        }"
                      ></div>
                    </div>
                    <div
                      v-if="bucket.invoices && bucket.invoices.length > 0"
                      class="overflow-x-auto mt-2"
                    >
                      <table
                        class="w-full min-w-[880px] text-right text-[10px] font-medium border-collapse"
                      >
                        <thead>
                          <tr
                            class="text-slate-400 font-bold uppercase border-b border-slate-100 bg-slate-50"
                          >
                            <th class="px-4 py-3">رقم الفاتورة</th>
                            <th class="px-4 py-3">العميل</th>
                            <th class="px-4 py-3">التاريخ</th>
                            <th class="px-4 py-3 text-center">أيام التقادم</th>
                            <th class="px-4 py-3 text-center">الإجمالي</th>
                            <th class="px-4 py-3 text-center">المدفوع</th>
                            <th class="px-4 py-3 text-center">المتبقي</th>
                            <th class="px-4 py-3 text-center">المخصص</th>
                          </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                          <tr
                            v-for="inv in bucket.invoices"
                            :key="inv.id ?? inv.saleId"
                            class="hover:bg-rose-50/30"
                          >
                            <td class="px-4 py-2 font-mono font-bold text-blue-600">
                              #{{ inv.id ?? inv.saleId }}
                            </td>
                            <td class="px-4 py-2 text-slate-700">{{ inv.customerName }}</td>
                            <td class="px-4 py-2 font-mono text-slate-400">
                              {{ inv.invoiceDate ?? inv.saleDate }}
                            </td>
                            <td class="px-4 py-2 text-center font-mono font-bold text-rose-600">
                              {{ inv.daysOverdue ?? inv.daysOutstanding }}
                            </td>
                            <td class="px-4 py-2 text-center font-mono">
                              {{ fmt(inv.total ?? inv.netTotal) }}
                            </td>
                            <td class="px-4 py-2 text-center font-mono text-emerald-600">
                              {{ fmt(inv.paid) }}
                            </td>
                            <td class="px-4 py-2 text-center font-mono font-bold">
                              {{ fmt(inv.outstanding) }}
                            </td>
                            <td class="px-4 py-2 text-center font-mono text-rose-600">
                              {{ fmt(inv.provision ?? inv.eclProvision) }}
                            </td>
                          </tr>
                        </tbody>
                      </table>
                    </div>
                  </div>
                </div>

                <!-- postProvision button + result -->
                <div class="pt-4 border-t border-slate-100 space-y-3">
                  <button
                    v-if="arAgingData.totalProvision > 0"
                    @click="postProvision"
                    :disabled="postingProvision"
                    class="h-9 px-4 bg-blue-600 text-white text-xs font-bold rounded-md shadow-sm hover:bg-blue-700 disabled:opacity-50 flex items-center gap-2"
                  >
                    <i class="fas fa-book text-[10px]"></i>
                    {{ postingProvision ? 'جارٍ التسجيل...' : 'تسجيل قيد المخصص' }}
                  </button>
                  <div
                    v-if="provisionResult"
                    :class="
                      provisionResult.status === 'success'
                        ? 'bg-emerald-50 border-emerald-200 text-emerald-700'
                        : 'bg-rose-50 border-rose-200 text-rose-700'
                    "
                    class="p-3 rounded-lg border text-[10px] font-bold flex items-center justify-between"
                  >
                    <span
                      ><i
                        :class="
                          provisionResult.status === 'success'
                            ? 'fas fa-check-circle'
                            : 'fas fa-times-circle'
                        "
                        class="ml-2"
                      ></i
                      >{{
                        provisionResult.status === 'success'
                          ? 'تم تسجيل قيد المخصص بنجاح'
                          : provisionResult.message || 'فشل تسجيل القيد'
                      }}</span
                    >
                    <span
                      v-if="provisionResult.status === 'success' && provisionResult.data?.entryId"
                      class="font-mono text-[9px]"
                      >قيد #{{ provisionResult.data.entryId }}</span
                    >
                  </div>
                </div>
              </template>
            </div>
          </section>
        </div>

        <section class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-sm">
          <div
            class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/50"
          >
            <h2
              class="text-xs font-bold text-slate-900 uppercase tracking-widest flex items-center gap-2"
            >
              <i class="fas fa-water text-blue-500"></i>
              قائمة التدفقات النقدية (IAS 7)
            </h2>
            <div class="flex items-center gap-2">
              <LoadingButton
                text=""
                loadingText=""
                :showTextDuringLoad="false"
                icon="fas fa-rotate"
                :isLoading="loadingCashFlow"
                variant="secondary"
                class="w-8 h-8 rounded-lg bg-slate-50 p-0 text-slate-400 hover:text-blue-600"
                aria-label="تحديث قائمة التدفقات النقدية"
                @click="loadCashFlow"
              />
            </div>
          </div>
          <div class="p-6">
            <div v-if="loadingCashFlow" class="py-12 text-center">
              <div class="flex items-center justify-center gap-1">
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
            <div v-else-if="!cashFlowData" class="py-12 text-center text-xs text-slate-400">
              بانتظار تحديث التقرير
            </div>
            <div v-else class="space-y-6">
              <div v-for="(section, type) in cashFlowData.sections" :key="type" class="space-y-3">
                <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                  <h3 class="text-xs font-bold text-slate-700">{{ section.label }}</h3>
                  <span
                    class="text-sm font-bold font-mono"
                    :class="section.total >= 0 ? 'text-emerald-600' : 'text-rose-600'"
                    >{{ fmt(section.total) }}</span
                  >
                </div>
                <div class="overflow-x-auto">
                  <table
                    class="w-full min-w-[420px] text-right text-[10px] font-medium border-collapse"
                  >
                    <tbody class="divide-y divide-slate-50">
                      <tr
                        v-for="line in section.items || section.lines || []"
                        :key="`${line.referenceType}-${line.accountId || line.accountCode}-${line.label}`"
                        class="hover:bg-slate-50"
                      >
                        <td class="py-1.5 px-3 text-slate-600">
                          <button
                            v-if="line.referenceType && line.accountCode"
                            type="button"
                            class="text-right underline decoration-dotted underline-offset-2 hover:text-blue-700"
                            @click="openCashFlowDetails(line)"
                          >
                            {{ line.label }}
                          </button>
                          <span v-else>{{ line.label }}</span>
                        </td>
                        <td
                          class="py-1.5 px-3 text-left font-mono font-bold"
                          :class="
                            (line.net ?? line.amount) >= 0 ? 'text-emerald-600' : 'text-rose-600'
                          "
                        >
                          {{ fmt(line.net ?? line.amount) }}
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>
              <div
                class="flex justify-between items-center p-4 bg-slate-50 border border-slate-200 rounded-xl"
              >
                <span class="text-xs font-bold text-slate-600">صافي التغير في النقدية</span>
                <span
                  class="text-lg font-bold font-mono tracking-tighter"
                  :class="cashFlowData.netChange >= 0 ? 'text-emerald-600' : 'text-rose-600'"
                  >{{ fmt(cashFlowData.netChange) }}</span
                >
              </div>
            </div>
          </div>
        </section>

        <section
          v-if="filters.ledgerAccountId"
          class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-sm animate-fadeIn"
        >
          <div
            class="px-6 py-4 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between gap-3"
          >
            <h2
              class="text-xs font-bold text-slate-900 uppercase tracking-widest flex items-center gap-2"
            >
              <i class="fas fa-file-invoice text-indigo-500"></i> تفاصيل دفتر الأستاذ للحساب
            </h2>
            <div
              class="bg-white border border-slate-200 px-3 py-1.5 rounded-md flex items-center gap-3"
            >
              <span class="text-[10px] font-bold text-slate-400">الرصيد الافتتاحي</span>
              <span class="text-sm font-bold font-mono tracking-tighter text-slate-800">{{
                fmt(ledger.openingBalance)
              }}</span>
            </div>
          </div>
          <div class="overflow-x-auto max-h-[500px] custom-scroll">
            <table class="w-full min-w-[680px] text-right border-collapse text-[11px] font-medium">
              <thead class="sticky top-0 z-10 bg-slate-50 border-b border-slate-200">
                <tr class="text-slate-400 font-bold uppercase tracking-widest text-[10px]">
                  <th class="px-6 py-4">تاريخ القيد</th>
                  <th class="px-4 py-4">البيان المحاسبي</th>
                  <th class="px-4 py-4 text-center">مدين (+)</th>
                  <th class="px-6 py-4 text-center">دائن (-)</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-50">
                <tr
                  v-for="(line, idx) in ledger.lines"
                  :key="idx"
                  class="hover:bg-blue-50/10 transition-colors"
                >
                  <td class="px-8 py-3 text-slate-400 font-mono">{{ line.entryDate }}</td>
                  <td class="px-4 py-3 font-bold text-slate-800">
                    <button
                      v-if="line.journalEntryId"
                      type="button"
                      class="text-right underline decoration-dotted underline-offset-2 hover:text-blue-700"
                      @click="openJournalEntry(line.journalEntryId)"
                    >
                      {{ line.description }}
                    </button>
                    <span v-else>{{ line.description }}</span>
                  </td>
                  <td class="px-4 py-3 text-center font-mono font-bold text-rose-600">
                    {{ line.debitAmount > 0 ? fmt(line.debitAmount) : '—' }}
                  </td>
                  <td class="px-8 py-3 text-center font-mono font-bold text-emerald-600">
                    {{ line.creditAmount > 0 ? fmt(line.creditAmount) : '—' }}
                  </td>
                </tr>
                <tr v-if="!ledger.lines.length">
                  <td colspan="4" class="py-20 text-center text-slate-300">
                    <i class="fas fa-file-invoice text-3xl mb-4 opacity-20"></i>
                    <p class="text-xs font-bold uppercase tracking-widest">
                      لا توجد حركات مسجلة للفترة
                    </p>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>
      </main>
    </div>
    <FinancialDrilldownModal
      :show="showDrilldown"
      :cash-flow-line="selectedCashFlowLine"
      :initial-journal-entry-id="selectedJournalEntryId"
      :start-date="filters.start"
      :end-date="filters.end"
      :branch-id="selectedBranch === 'all' ? null : selectedBranch"
      @close="closeDrilldown"
    />
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useReportsStore } from '@/stores/reports/reportsStore'
import { useAccountStore } from '@/stores/account/accountStore'
import { useBranchStore } from '@/stores/branch/branchStore'

import PageLoadingBar from '@/components/ui/PageLoadingBar.vue'
import PageHeader from '@/components/PageHeader.vue'
import LoadingButton from '@/components/ui/LoadingButton.vue'
import FinancialDrilldownModal from '@/components/reports/FinancialDrilldownModal.vue'
import StatCardB from '@/components/ui/StatCardB.vue'
import AlertService from '@/services/AlertService'

const branchStore = useBranchStore()
const branches = computed(() => branchStore.branches)
const selectedBranch = computed({
  get: () => branchStore.selectedBranchId || 'all',
  set: (val) => branchStore.setSelectedBranch(val === 'all' ? null : val),
})
onMounted(() => {
  branchStore.fetchBranches().catch(() => {})
})
const reportsStore = useReportsStore()
const accountStore = useAccountStore()

const filters = ref({ start: '', end: '', asOf: '', ledgerAccountId: '' })
const startRef = ref(null)
const endRef = ref(null)
const asOfRef = ref(null)
const trialBalance = ref([])
const ledger = ref({ openingBalance: 0, lines: [] })
const incomeStatement = ref({ revenues: 0, expenses: 0, netIncome: 0 })
const balanceSheet = ref({ asset: [], liability: [], equity: [] })
const coverage = ref(null)
const loadingCoverage = ref(false)
const loadingAll = ref(false)
const nrvData = ref(null)
const loadingNrv = ref(false)
const postingWriteDown = ref(false)
const writeDownResult = ref(null)
const cashFlowData = ref(null)
const loadingCashFlow = ref(false)
const arAgingData = ref(null)
const loadingArAging = ref(false)
const arAgingAsOf = ref(new Date().toISOString().split('T')[0])
const provisionResult = ref(null)
const postingProvision = ref(false)
const tenantAccounts = ref([])
const globalAccounts = ref([])
const showDrilldown = ref(false)
const selectedCashFlowLine = ref(null)
const selectedJournalEntryId = ref(null)

const accOptionLabel = (acc) => (acc?.code ? `${acc.code} — ${acc.name}` : acc?.name || '')

function openCashFlowDetails(line) {
  selectedCashFlowLine.value = line
  selectedJournalEntryId.value = null
  showDrilldown.value = true
}

function openJournalEntry(entryId) {
  selectedCashFlowLine.value = null
  selectedJournalEntryId.value = entryId
  showDrilldown.value = true
}

function closeDrilldown() {
  showDrilldown.value = false
  selectedCashFlowLine.value = null
  selectedJournalEntryId.value = null
}

function fmt(n) {
  if (n === undefined || n === null) return '—'
  const num = Number(n)
  return isNaN(num)
    ? '—'
    : num.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

async function loadAll() {
  loadingAll.value = true
  const branchId = selectedBranch.value === 'all' ? null : selectedBranch.value
  try {
    const [tb, is, bs] = await Promise.allSettled([
      reportsStore.fetchTrialBalance(filters.value.start, filters.value.end, branchId),
      reportsStore.fetchIncomeStatement(filters.value.start, filters.value.end, branchId),
      reportsStore.fetchBalanceSheet(filters.value.asOf, branchId),
      loadCashFlow(),
    ])

    trialBalance.value =
      tb.status === 'fulfilled' && tb.value.status === 'success' ? tb.value.data?.items || [] : []

    incomeStatement.value =
      is.status === 'fulfilled' && is.value.status === 'success'
        ? is.value.data || { revenues: 0, expenses: 0, netIncome: 0 }
        : { revenues: 0, expenses: 0, netIncome: 0 }

    balanceSheet.value =
      bs.status === 'fulfilled' && bs.value.status === 'success'
        ? bs.value.data || { asset: [], liability: [], equity: [] }
        : { asset: [], liability: [], equity: [] }

    if (filters.value.ledgerAccountId) {
      const lgResult = await reportsStore.fetchLedger(
        filters.value.ledgerAccountId,
        filters.value.start,
        filters.value.end,
        branchId,
      )
      ledger.value =
        lgResult.status === 'success'
          ? lgResult.data || { openingBalance: 0, lines: [] }
          : { openingBalance: 0, lines: [] }
    } else {
      ledger.value = { openingBalance: 0, lines: [] }
    }
  } catch (e) {
    console.error('Error loading accounting reports:', e)
  } finally {
    loadingAll.value = false
  }
}

async function loadAccounts() {
  try {
    const result = await accountStore.fetchAccounts()
    const payload = result.status === 'success' ? result.data : {}
    tenantAccounts.value = Array.isArray(payload) ? payload : payload.tenantAccounts || []
    globalAccounts.value = Array.isArray(payload) ? [] : payload.globalAccounts || []
  } catch (_) {
    tenantAccounts.value = []
    globalAccounts.value = []
  }
}

async function loadCoverage() {
  loadingCoverage.value = true
  try {
    const result = await reportsStore.fetchBranchAccountCoverage(
      selectedBranch.value === 'all' ? null : selectedBranch.value,
    )
    coverage.value = result.status === 'success' ? result.data : null
  } catch (e) {
    coverage.value = null
    console.error(e)
  } finally {
    loadingCoverage.value = false
  }
}

async function loadArAging() {
  loadingArAging.value = true
  provisionResult.value = null
  try {
    const result = await reportsStore.fetchArAging(
      arAgingAsOf.value || null,
      selectedBranch.value === 'all' ? null : selectedBranch.value,
    )
    arAgingData.value = result.status === 'success' ? result.data : null
  } catch (e) {
    arAgingData.value = null
    console.error(e)
  } finally {
    loadingArAging.value = false
  }
}

async function postProvision() {
  if (!arAgingData.value?.totalProvision) return
  const confirmed = await AlertService.confirm(
    `سيتم تسجيل قيد مخصص الديون المشكوك فيها بمبلغ ${fmt(arAgingData.value.totalProvision)} وفق IFRS 9. هل أنت متأكد؟`,
    'تأكيد قيد المخصص',
    { confirmText: 'تسجيل القيد', cancelText: 'إلغاء' },
  )
  if (!confirmed) return
  postingProvision.value = true
  provisionResult.value = null
  try {
    provisionResult.value = await reportsStore.postBadDebtProvision(
      arAgingData.value.totalProvision,
      arAgingAsOf.value || null,
    )
  } catch (e) {
    console.error(e)
  } finally {
    postingProvision.value = false
  }
}

async function loadCashFlow() {
  loadingCashFlow.value = true
  try {
    const result = await reportsStore.fetchCashFlow(
      filters.value.start,
      filters.value.end,
      selectedBranch.value === 'all' ? null : selectedBranch.value,
    )
    cashFlowData.value = result.status === 'success' ? result.data : null
  } catch (e) {
    cashFlowData.value = null
    console.error(e)
  } finally {
    loadingCashFlow.value = false
  }
}

async function loadNrv() {
  loadingNrv.value = true
  try {
    const result = await reportsStore.fetchNrvReport(
      selectedBranch.value === 'all' ? null : selectedBranch.value,
    )
    nrvData.value = result.status === 'success' ? result.data : null
  } catch (e) {
    nrvData.value = null
    console.error(e)
  } finally {
    loadingNrv.value = false
  }
}

async function postWriteDown() {
  const confirmed = await AlertService.confirm(
    'سيتم تسجيل قيود تخفيض قيمة المخزون وفق IAS 2. هل أنت متأكد؟',
    'تأكيد قيود تخفيض المخزون',
    { confirmText: 'تسجيل القيود', cancelText: 'إلغاء' },
  )
  if (!confirmed) return
  postingWriteDown.value = true
  writeDownResult.value = null
  try {
    const result = await reportsStore.postNrvWriteDown(
      selectedBranch.value === 'all' ? null : selectedBranch.value,
    )
    writeDownResult.value = result
    if (result.status === 'success') {
      await loadNrv()
    }
  } catch (e) {
    console.error(e)
  } finally {
    postingWriteDown.value = false
  }
}

onMounted(async () => {
  await Promise.all([loadAccounts(), loadAll(), loadCoverage(), loadNrv(), loadArAging()])
})

watch(selectedBranch, () => {
  loadAll()
  loadCoverage()
  loadNrv()
  loadArAging()
})
</script>

<style scoped>
.filter-input-v2 {
  @apply focus:ring-4 focus:ring-blue-500/5;
}

.metadata-label {
  @apply mb-1;
}

.custom-scroll::-webkit-scrollbar {
  width: 5px;
  height: 5px;
}

.animate-fadeIn {
  animation: fadeInRise 0.4s ease-out;
}
</style>
