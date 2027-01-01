<template>
  <div
    class="min-h-screen bg-[#fafafa] text-slate-900 font-sans antialiased selection:bg-blue-100"
    dir="rtl"
  >
    <div class="max-w-[1800px] mx-auto p-4 lg:p-8 space-y-8">
      <PageHeader
        :breadcrumb="breadcrumb"
        title="إدارة المخزون"
        description="تابع الكميات المتاحة والتوفر وحركة الأصناف بين الفروع."
        :branches="branches"
        :selectedBranch="selectedBranch"
        branch-selection-mode="required"
        @branch-changed="handleBranchChange"
      >
        <template #controls>
          <div class="relative">
            <button
              v-if="canAdjustInventory"
              @click="showPickerPanel = !showPickerPanel"
              class="h-9 px-4 rounded-md bg-blue-600 text-white text-xs font-bold shadow-sm hover:bg-blue-700 transition-all active:scale-95 flex items-center gap-2"
            >
              <i class="fas fa-sliders text-[10px]"></i>
              تسوية سريعة
            </button>

            <transition name="dropdown">
              <div
                v-if="showPickerPanel"
                class="absolute left-0 top-full mt-2 w-80 bg-white rounded-lg shadow-2xl border border-slate-200 z-50 overflow-hidden animate-fadeIn"
                @click.stop
              >
                <div class="p-3 bg-slate-50 border-b border-slate-100">
                  <input
                    ref="pickerSearchInputRef"
                    v-model="pickerSearch"
                    placeholder="بحث سريع عن صنف..."
                    class="w-full h-8 rounded-md border border-slate-200 bg-white px-3 text-[11px] font-bold outline-none focus:border-blue-500"
                  />
                </div>
                <div class="max-h-64 overflow-y-auto custom-scroll">
                  <div
                    v-for="item in pickerItems"
                    :key="item.productId ?? item.id"
                    @click="openAdjustFromPicker(item)"
                    class="flex items-center justify-between px-4 py-3 hover:bg-blue-50 cursor-pointer border-b border-slate-50 last:border-0 group transition-colors"
                  >
                    <div class="min-w-0">
                      <p class="text-xs font-bold text-slate-800 truncate">{{ item.name }}</p>
                      <p class="text-[9px] text-slate-400 font-mono mt-0.5">
                        {{ item.barcode || item.productCode || '—' }}
                      </p>
                    </div>
                    <span
                      :class="[
                        item.quantity <= 0
                          ? 'bg-rose-50 text-rose-600 border-rose-100'
                          : 'bg-emerald-50 text-emerald-600 border-emerald-100',
                      ]"
                      class="text-[10px] font-bold px-2 py-0.5 rounded border"
                    >
                      {{ item.quantity ?? 0 }}
                    </span>
                  </div>
                </div>
              </div>
            </transition>
          </div>
        </template>
      </PageHeader>

      <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <StatCardB
          v-for="kpi in [
            {
              label: 'إجمالي الأصناف',
              val: stats.totalProducts,
              icon: 'fa-boxes',
              color: 'text-blue-600',
              bg: 'bg-blue-50',
            },
            {
              label: 'قيمة المخزون',
              val:
                canViewPurchaseCosts && stats.totalValue !== null
                  ? formatCurrency(stats.totalValue)
                  : '—',
              icon: 'fa-coins',
              color: 'text-emerald-600',
              bg: 'bg-emerald-50',
            },
            {
              label: 'أوشكت على النفاذ',
              val: stats.aboutToFinish,
              icon: 'fa-exclamation-triangle',
              color: 'text-amber-600',
              bg: 'bg-amber-50',
            },
            {
              label: 'قريبة الانتهاء',
              val: stats.expiringSoon,
              icon: 'fa-hourglass-end',
              color: 'text-rose-600',
              bg: 'bg-rose-50',
            },
          ]"
          :key="kpi.label"
          :label="kpi.label"
          :value="kpi.val"
          :icon="kpi.icon"
          :bg="kpi.bg"
          :color="kpi.color"
          mono
          icon-shadow
        />
      </section>

      <div class="space-y-6">
        <div
          class="bg-white border border-slate-200 rounded-xl p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-6 shadow-sm"
        >
          <div class="flex-grow grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="space-y-1.5 group">
              <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest px-1"
                >بحث سريع</label
              >
              <div class="relative">
                <input
                  v-model="search"
                  type="text"
                  class="filter-input-v2 pr-9"
                  placeholder="الاسم أو الباركود..."
                />
                <i
                  class="fas fa-search absolute right-3 top-1/2 -translate-y-1/2 text-slate-300 text-[10px]"
                ></i>
              </div>
            </div>

            <div class="space-y-1.5">
              <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest px-1"
                >تصفية التوفر</label
              >
              <select v-model="filter" class="filter-input-v2 appearance-none">
                <option value="all">كل المنتجات</option>
                <option value="low">منخفضة المخزون</option>
                <option value="about-to-finish">على وشك الانتهاء</option>
                <option value="out">المنتهية (نافذة)</option>
              </select>
            </div>

            <div class="space-y-1.5">
              <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest px-1"
                >الترتيب</label
              >
              <select v-model="sort" class="filter-input-v2 appearance-none">
                <option value="name">الاسم أبجدياً</option>
                <option value="quantity">الكمية (الأكثر)</option>
                <option v-if="canViewPurchaseCosts" value="value">القيمة المالية</option>
              </select>
            </div>
          </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden shadow-sm relative">
          <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
              <thead>
                <tr class="bg-slate-50/50 border-b border-slate-200">
                  <th
                    class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest"
                  >
                    الصنف والباركود
                  </th>
                  <th
                    class="px-4 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest"
                  >
                    التصنيف
                  </th>
                  <th
                    class="px-4 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-center"
                  >
                    الكمية
                  </th>
                  <template v-if="canViewPurchaseCosts">
                    <th
                      class="px-4 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-center"
                    >
                      التكلفة
                    </th>
                    <th
                      class="px-4 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-center"
                    >
                      الإجمالي
                    </th>
                  </template>
                  <th
                    class="px-4 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-center"
                  >
                    التوفر
                  </th>
                  <th
                    v-if="canViewPurchaseCosts"
                    class="px-4 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-center"
                  >
                    الربح
                  </th>
                  <template v-if="selectedBranch">
                    <th
                      class="px-4 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-center"
                    >
                      حالة GL
                    </th>
                    <th
                      class="px-4 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-center"
                    >
                      التفعيل
                    </th>
                  </template>
                  <th
                    class="px-6 py-4 text-[10px] font-bold text-slate-400 uppercase tracking-widest text-center"
                  >
                    إجراءات
                  </th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 font-medium">
                <tr v-if="!paginatedInventory.length" class="text-center">
                  <td
                    :colspan="5 + (canViewPurchaseCosts ? 3 : 0) + (selectedBranch ? 2 : 0)"
                    class="py-24 text-slate-300"
                  >
                    <i class="fas fa-box-open text-3xl mb-4 opacity-20"></i>
                    <p class="text-xs font-bold uppercase tracking-widest">
                      لا توجد أصناف في المخزون
                    </p>
                  </td>
                </tr>
                <tr
                  v-for="item in paginatedInventory"
                  :key="item.id"
                  class="hover:bg-blue-50/10 transition-all group"
                >
                  <td class="px-6 py-4">
                    <div class="flex items-center gap-3">
                      <div
                        class="w-9 h-9 rounded-lg bg-slate-50 flex items-center justify-center text-slate-400 border border-slate-100 group-hover:text-blue-600 transition-colors"
                      >
                        <i class="fas fa-box text-xs"></i>
                      </div>
                      <div class="flex flex-col">
                        <span class="text-xs font-bold text-slate-900 truncate max-w-[180px]">{{
                          item.name
                        }}</span>
                        <span
                          class="text-[9px] font-bold text-slate-400 font-mono mt-1 uppercase tracking-widest"
                          >{{ item.barcode || '--' }}</span
                        >
                      </div>
                    </div>
                  </td>

                  <td class="px-4 py-4">
                    <span
                      class="text-[10px] font-bold text-slate-500 bg-slate-100 px-2 py-0.5 rounded"
                      >{{ item.categoryName || 'عام' }}</span
                    >
                  </td>

                  <td class="px-4 py-4 text-center">
                    <span
                      :class="[getQuantityClass(item)]"
                      class="px-2 py-0.5 rounded text-[10px] font-bold border font-mono"
                    >
                      {{ item.quantity }}
                    </span>
                  </td>

                  <template v-if="canViewPurchaseCosts">
                    <td
                      class="px-4 py-4 text-center text-xs font-bold text-slate-700 font-mono tracking-tighter"
                    >
                      {{ formatCurrency(getPrice(item)) }}
                    </td>
                    <td
                      class="px-4 py-4 text-center text-xs font-bold text-blue-600 font-mono tracking-tighter"
                    >
                      {{ formatCurrency(getPrice(item) * (item.quantity || 0)) }}
                    </td>
                  </template>

                  <td class="px-4 py-4 text-center">
                    <span
                      :class="[
                        'px-2 py-0.5 rounded text-[9px] font-bold border whitespace-nowrap',
                        getStatusClass(item),
                      ]"
                    >
                      {{ getStatusText(item) }}
                    </span>
                  </td>

                  <td v-if="canViewPurchaseCosts" class="px-4 py-4 text-center">
                    <template v-if="item.profitMarginPercent !== undefined && item.salePrice > 0">
                      <span
                        :class="
                          item.profitMarginPercent >= 0 ? 'text-emerald-600' : 'text-rose-600'
                        "
                        class="text-[10px] font-bold font-mono"
                      >
                        {{ item.profitMarginPercent }}%
                      </span>
                    </template>
                    <span v-else class="text-slate-300">—</span>
                  </td>

                  <template v-if="selectedBranch">
                    <td class="px-4 py-4 text-center">
                      <span
                        v-if="item.glStatus === 'draft'"
                        class="text-[9px] font-bold text-amber-600 bg-amber-50 border border-amber-100 px-1.5 py-0.5 rounded"
                        >غير مُفعَّل</span
                      >
                      <span
                        v-else-if="item.glStatus === 'active'"
                        class="text-[9px] font-bold text-blue-600 bg-blue-50 border border-blue-100 px-1.5 py-0.5 rounded"
                        >مفعَّل</span
                      >
                      <span
                        v-else-if="item.glStatus === 'posted'"
                        class="text-[9px] font-bold text-emerald-600 bg-emerald-50 border border-emerald-100 px-1.5 py-0.5 rounded"
                        >✓ مُرصّد</span
                      >
                    </td>

                    <td class="px-4 py-4 text-center">
                      <button
                        v-if="item.glStatus === 'draft' && canActivateProductInBranch"
                        @click="openActivateModal(item)"
                        class="h-7 px-3 text-[10px] font-bold bg-blue-600 text-white rounded hover:bg-blue-700 transition-all"
                      >
                        تفعيل
                      </button>
                      <button
                        v-else-if="item.glStatus === 'active' && canCommitOpeningBalance"
                        @click="openOpeningBalanceModal(item)"
                        class="h-7 px-3 text-[10px] font-bold bg-amber-500 text-white rounded hover:bg-amber-600 transition-all whitespace-nowrap"
                      >
                        ترحيل الرصيد الافتتاحي
                      </button>
                      <i
                        v-else-if="item.glStatus === 'posted'"
                        class="fas fa-check-double text-emerald-500 text-xs"
                      ></i>
                    </td>
                  </template>

                  <td class="px-6 py-4 text-center">
                    <div class="flex items-center justify-center gap-1.5">
                      <template v-if="selectedBranch">
                        <button
                          v-if="canAdjustInventory"
                          @click="adjustStock(item)"
                          class="w-8 h-8 rounded-lg border border-slate-200 text-slate-400 hover:text-amber-600 hover:border-amber-200 transition-all flex items-center justify-center shadow-sm"
                        >
                          <i class="fas fa-sliders text-[10px]"></i>
                        </button>
                        <button
                          v-if="
                            canReverseOpeningBalance &&
                            item.openingBalanceId &&
                            item.openingBalanceHasTransaction
                          "
                          @click="reverseOpeningBalance(item)"
                          :disabled="reversingOpeningBalanceId === item.id"
                          title="عكس الرصيد الافتتاحي"
                          class="w-8 h-8 rounded-lg border border-rose-200 text-rose-500 hover:bg-rose-50 disabled:opacity-50 transition-all flex items-center justify-center shadow-sm"
                        >
                          <i
                            :class="
                              reversingOpeningBalanceId === item.id
                                ? 'fas fa-spinner fa-spin'
                                : 'fas fa-rotate-left'
                            "
                            class="text-[10px]"
                          ></i>
                        </button>
                        <button
                          v-if="canTransferInventory"
                          @click="openTransferModal(item)"
                          class="w-8 h-8 rounded-lg border border-slate-200 text-slate-400 hover:text-emerald-600 hover:border-emerald-200 transition-all flex items-center justify-center shadow-sm"
                        >
                          <i class="fas fa-exchange-alt text-[10px]"></i>
                        </button>
                      </template>
                      <button
                        @click="viewDetails(item)"
                        class="w-8 h-8 rounded-lg border border-slate-200 text-slate-400 hover:text-blue-600 hover:border-blue-200 transition-all flex items-center justify-center shadow-sm"
                      >
                        <i class="fas fa-eye text-[10px]"></i>
                      </button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <div
          class="px-6 py-4 bg-slate-50/50 border-t border-slate-200 flex items-center justify-between"
        >
          <div class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">
            صفحة <span class="text-slate-900">{{ filters.page.value }}</span> من
            <span class="text-slate-900">{{ filters.totalPages.value }}</span>
            <span class="mx-2 text-slate-200">|</span>
            إجمالي <span class="text-slate-900">{{ filteredInventory.length }}</span> منتج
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
      :show="showTransferModal"
      @close="showTransferModal = false"
      maxWidth="md"
      align="center"
    >
      <template #header>
        <ModalHeading
          title="نقل مخزون داخلي"
          description="اختر الفرع المستلم وحدد الكمية المراد نقلها."
          icon="fas fa-exchange-alt"
        />
      </template>

      <form @submit.prevent="submitTransfer" class="space-y-6">
        <div
          class="p-4 bg-slate-50 border border-slate-200 rounded-xl text-slate-900 flex justify-between items-center gap-4"
        >
          <div>
            <p class="text-[9px] font-bold text-slate-500 uppercase mb-1 whitespace-nowrap">
              المتوفر حالياً
            </p>
            <p class="text-xl font-bold font-mono">{{ transferItem?.quantity || 0 }}</p>
          </div>
          <div class="text-left min-w-0">
            <p class="text-[9px] font-bold text-slate-500 uppercase mb-1 whitespace-nowrap">
              من مستودع
            </p>
            <p class="text-xs font-bold text-blue-600 truncate">{{ currentBranchName }}</p>
          </div>
        </div>
        <div class="space-y-1.5">
          <label class="metadata-label">الفرع المستلم</label
          ><select v-model="transferData.toBranchId" class="filter-input-v2 h-10" required>
            <option value="">اختر الفرع...</option>
            <option v-for="b in transferableBranches" :key="b.id" :value="b.id">
              {{ b.name }}
            </option>
          </select>
        </div>
        <div
          v-if="transferDestinationStatus === 'inactive' && canActivateProductInBranch"
          class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-[11px] font-bold text-amber-700 space-y-3"
        >
          <p>
            المنتج غير مفعّل في الفرع المستلم أو حساباته غير مرتبطة. لا يمكن إتمام النقل حتى اكتمال
            إعداد الفرع.
          </p>
          <LoadingButton
            text="تفعيل المنتج وربط الحسابات"
            :isLoading="isActivatingTransferDestination"
            loadingText="جاري التفعيل..."
            variant="warning"
            type="button"
            @click="activateTransferDestination"
            class="h-9 px-4"
          />
        </div>
        <div v-if="transferItem?.hasSerialNumber" class="space-y-1.5">
          <label class="metadata-label">السيريالات المراد نقلها</label>
          <select
            v-model="transferSelectedSerials"
            multiple
            size="5"
            class="filter-input-v2 h-auto min-h-28 py-2 font-mono text-xs"
            required
          >
            <option
              v-for="serial in transferAvailableSerials"
              :key="serial.serialNumber || serial.serial_number || serial"
              :value="serial.serialNumber || serial.serial_number || serial"
            >
              {{ serial.serialNumber || serial.serial_number || serial }}
            </option>
          </select>
          <p class="text-[10px] text-slate-500">استخدم Ctrl أو Cmd لتحديد سيريال لكل وحدة.</p>
        </div>
        <div
          v-else-if="transferItem?.hasBatchNumber || transferItem?.hasExpiryDate"
          class="space-y-1.5"
        >
          <label class="metadata-label">الدفعة / الصلاحية</label>
          <select v-model="transferSelectedLotKey" class="filter-input-v2 h-10" required>
            <option value="">اختر الدفعة المتاحة...</option>
            <option
              v-for="lot in transferAvailableBatches"
              :key="lot.batchNumber || lot.batch_number || lot.expiryDate || lot.expiry_date"
              :value="`${lot.batchNumber || lot.batch_number || ''}|${lot.expiryDate || lot.expiry_date || ''}`"
            >
              {{ lot.batchNumber || lot.batch_number || 'بدون رقم دفعة'
              }}{{
                lot.expiryDate || lot.expiry_date ? ` - ${lot.expiryDate || lot.expiry_date}` : ''
              }}
              ({{ lot.quantity || 0 }})
            </option>
          </select>
        </div>
        <div v-if="!transferItem?.hasSerialNumber" class="space-y-1.5">
          <label class="metadata-label">الكمية المنقولة</label>
          <input
            type="number"
            min="1"
            :max="transferItem?.quantity || 0"
            v-model.number="transferData.quantity"
            :class="[
              'h-14 w-full bg-white border-2 rounded-xl px-4 text-2xl font-bold text-center outline-none transition-all',
              transferQuantityExceedsAvailable
                ? 'border-rose-400 text-rose-600'
                : 'border-slate-100 text-emerald-600 focus:border-emerald-500',
            ]"
            placeholder="0"
            required
          />
          <p v-if="transferQuantityExceedsAvailable" class="text-[10px] font-bold text-rose-600">
            الكمية المطلوبة تتجاوز الكمية المتاحة: {{ transferItem?.quantity || 0 }}.
          </p>
        </div>
        <div class="space-y-1.5">
          <label class="metadata-label">ملاحظات</label
          ><textarea
            rows="2"
            v-model="transferData.notes"
            class="filter-input-v2 h-auto py-2 italic"
            placeholder="سبب النقل..."
          ></textarea>
        </div>

        <div class="flex gap-3 pt-2">
          <button
            type="button"
            @click="showTransferModal = false"
            class="flex-1 h-10 text-xs font-bold text-slate-500"
          >
            إلغاء
          </button>
          <LoadingButton
            text="تأكيد النقل"
            :isLoading="isTransferring"
            loadingText="جاري..."
            variant="primary"
            type="submit"
            :disabled="
              transferDestinationStatus === 'inactive' ||
              transferDestinationStatus === 'unknown' ||
              transferQuantityExceedsAvailable
            "
            class="flex-2 h-10 px-8"
          />
        </div>
      </form>
    </BaseModal>

    <HistoryDetailsModal
      :show="showDetailsModal"
      @close="closeDetailsModal"
      :title="productDetails?.name ? `تفاصيل الصنف: ${productDetails.name}` : 'تفاصيل الصنف'"
      :subtitle="productDetails?.productCode || productDetails?.barcode || ''"
      icon="fas fa-box-open"
      maxWidth="4xl"
    >
      <!-- مؤشر التحميل أثناء جلب التفاصيل الكاملة من API -->
      <div
        v-if="isLoadingDetails"
        class="py-12 flex flex-col items-center justify-center gap-4 text-slate-400"
      >
        <BaseSpinner size="32" color="#3b82f6" />
        <p class="text-xs font-bold uppercase tracking-widest">جاري تحميل التفاصيل...</p>
      </div>

      <div v-else-if="productDetails" class="grid grid-cols-1 md:grid-cols-2 gap-8">
        <div
          class="bg-white p-8 rounded-2xl border border-slate-200 text-slate-900 shadow-sm relative overflow-hidden"
        >
          <p class="text-[9px] font-bold text-blue-600 uppercase tracking-widest mb-3">
            البيانات الأساسية
          </p>
          <h4 class="text-2xl font-bold mb-1">{{ productDetails.name }}</h4>
          <p class="text-xs font-bold text-slate-500 font-mono mb-6">
            {{ productDetails.barcode || '—' }}
          </p>
          <div class="grid grid-cols-2 gap-4 border-t border-slate-100 pt-6">
            <div>
              <p class="text-[9px] font-bold text-slate-500 uppercase">الرصيد الحالي</p>
              <p class="text-lg font-bold font-mono">
                {{ productDetails.quantity }} {{ productDetails.unitName }}
              </p>
            </div>
            <div v-if="canViewPurchaseCosts">
              <p class="text-[9px] font-bold text-slate-500 uppercase">القيمة التقديرية</p>
              <p class="text-lg font-bold font-mono text-emerald-600">
                {{ formatCurrency(getPrice(productDetails) * (productDetails.quantity || 0)) }}
              </p>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-2 gap-4 font-bold text-xs">
          <div
            v-for="info in [
              { l: 'الفئة', v: productDetails.categoryName || 'بدون تصنيف', c: 'text-slate-700' },
              {
                l: 'سعر البيع',
                v: formatCurrency(productDetails.salePrice || 0),
                c: 'text-blue-600',
              },
              { l: 'حد التنبيه', v: productDetails.minQuantity, c: 'text-slate-700' },
              {
                l: 'SKU الكود',
                v: productDetails.productCode || '--',
                c: 'text-indigo-600 font-mono',
              },
            ]"
            :key="info.l"
            class="p-4 rounded-xl bg-slate-50 border border-slate-100 flex flex-col justify-center"
          >
            <p class="text-[9px] font-bold text-slate-400 uppercase mb-1">{{ info.l }}</p>
            <p :class="info.c">{{ info.v }}</p>
          </div>
        </div>
      </div>

      <div v-if="!isLoadingDetails" class="space-y-4 mt-8">
        <h4 class="text-[10px] font-bold text-slate-400 uppercase tracking-[0.2em] px-1">
          سجل الحركات الأخيرة
        </h4>
        <div class="border border-slate-100 rounded-xl overflow-hidden shadow-sm">
          <table class="w-full text-right text-xs">
            <thead>
              <tr class="bg-slate-50 border-b border-slate-100 text-slate-400 font-bold uppercase">
                <th class="px-4 py-3">التاريخ</th>
                <th class="px-4 py-3">النوع</th>
                <th class="px-4 py-3 text-center">الكمية</th>
                <th class="px-4 py-3">البيان</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
              <tr
                v-for="h in productDetails?.recentHistory"
                :key="h.id"
                class="hover:bg-slate-50 transition-colors font-medium"
              >
                <td class="px-4 py-3 text-slate-400 font-mono">
                  {{ formatDate(h.movementDate || h.createdAt) }}
                </td>
                <td class="px-4 py-3">
                  <span
                    class="px-2 py-0.5 rounded bg-slate-100 text-[10px] font-bold text-slate-600"
                    >{{ getMovementTypeText(h.movementType || h.type) }}</span
                  >
                </td>
                <td class="px-4 py-3 text-center font-bold text-slate-900">{{ h.quantity }}</td>
                <td class="px-4 py-3 text-slate-400 italic">
                  {{ translateMovementNote(h.notes, h.movementType || h.type) }}
                </td>
              </tr>
              <tr v-if="!productDetails?.recentHistory?.length">
                <td
                  colspan="4"
                  class="py-12 text-center text-slate-300 uppercase font-bold text-[10px]"
                >
                  لا توجد حركات مسجلة
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <template #footer>
        <button @click="closeDetailsModal" class="px-6 h-10 text-xs font-bold text-slate-500">
          إغلاق
        </button>
        <button
          v-if="
            canReverseOpeningBalance &&
            productDetails?.openingBalanceId &&
            productDetails?.openingBalanceHasTransaction
          "
          @click="reverseOpeningBalance(productDetails)"
          :disabled="reversingOpeningBalanceId === productDetails.id"
          class="px-6 h-10 bg-rose-600 text-white rounded-md text-xs font-bold disabled:opacity-50"
        >
          {{
            reversingOpeningBalanceId === productDetails.id
              ? 'جارٍ العكس...'
              : 'عكس الرصيد الافتتاحي'
          }}
        </button>
        <button
          v-if="canAdjustInventory"
          @click="adjustStock(productDetails)"
          class="px-10 h-10 bg-blue-600 text-white rounded-md text-xs font-bold shadow-lg shadow-blue-900/20 active:scale-95 transition-all"
        >
          تعديل المخزون
        </button>
      </template>
    </HistoryDetailsModal>

    <BaseModal
      :show="showActivateModal"
      @close="showActivateModal = false"
      maxWidth="md"
      align="center"
    >
      <template #header>
        <div class="flex items-center gap-3">
          <div class="w-9 h-9 bg-blue-600 rounded-lg flex items-center justify-center text-white">
            <i class="fas fa-check-circle text-xs"></i>
          </div>
          <h3 class="text-sm font-bold text-slate-900 uppercase">تفعيل المنتج</h3>
        </div>
      </template>

      <div class="space-y-4">
        <div class="p-4 bg-blue-50 rounded-xl border border-blue-100 text-blue-700">
          <p class="text-xs font-bold flex items-start gap-2">
            <i class="fas fa-info-circle mt-0.5 shrink-0"></i>
            <span
              >سيتم إنشاء حساب محاسبي للمنتج
              <strong>{{ selectedProductForActivation?.name }}</strong> في الفرع
              <strong>{{ currentBranchName }}</strong></span
            >
          </p>
        </div>
        <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 space-y-2">
          <div class="flex justify-between items-center">
            <span class="text-[9px] font-bold text-slate-400 uppercase">المنتج</span
            ><span class="text-sm font-bold text-slate-800">{{
              selectedProductForActivation?.name
            }}</span>
          </div>
          <div class="border-t border-slate-100 pt-2 flex justify-between items-center">
            <span class="text-[9px] font-bold text-slate-400 uppercase">الفرع</span
            ><span class="text-sm font-bold text-slate-800">{{ currentBranchName }}</span>
          </div>
          <div class="border-t border-slate-100 pt-2 flex justify-between items-center">
            <span class="text-[9px] font-bold text-slate-400 uppercase">الحالة الحالية</span
            ><span class="px-2 py-0.5 rounded bg-orange-100 text-orange-700 text-[9px] font-bold"
              >غير مُفعَّل</span
            >
          </div>
        </div>
      </div>

      <template #footer>
        <button
          @click="showActivateModal = false"
          class="flex-1 h-10 text-xs font-bold text-slate-500"
        >
          إلغاء
        </button>
        <button
          @click="activateProduct(selectedProductForActivation.id)"
          class="flex-2 h-10 bg-blue-600 text-white rounded-lg text-xs font-bold shadow-lg shadow-blue-900/20 active:scale-95 flex items-center justify-center gap-2 px-8"
        >
          <i class="fas fa-check text-xs"></i> تفعيل الآن
        </button>
      </template>
    </BaseModal>

    <!-- Opening Balance Modal -->
    <BaseModal
      :show="showOpeningBalanceModal"
      @close="showOpeningBalanceModal = false"
      maxWidth="md"
      align="center"
    >
      <template #header>
        <ModalHeading
          title="الرصيد الافتتاحي"
          description="سجّل كمية البداية وتكلفة الوحدة لإثبات الرصيد الافتتاحي."
          icon="fas fa-balance-scale"
        />
      </template>

      <form @submit.prevent="handleOpeningBalanceSubmit" class="space-y-6">
        <div
          class="p-4 bg-slate-900 rounded-xl text-white flex justify-between items-center shadow-inner"
        >
          <div>
            <p class="text-[9px] font-bold text-slate-400 uppercase mb-1">الصنف</p>
            <p class="text-sm font-bold">{{ selectedProductForActivation?.name }}</p>
          </div>
          <div class="text-left">
            <p class="text-[9px] font-bold text-slate-400 uppercase mb-1">الفرع</p>
            <p class="text-xs font-bold text-emerald-400">{{ currentBranchName }}</p>
          </div>
        </div>
        <div class="space-y-1.5">
          <label class="metadata-label">الكمية الافتتاحية</label>
          <input
            type="number"
            min="0"
            step="1"
            v-model.number="obQuantity"
            class="h-14 w-full bg-white border-2 border-slate-100 rounded-xl px-4 text-2xl font-bold text-center text-emerald-600 outline-none focus:border-emerald-500 transition-all"
            placeholder="0"
            required
          />
        </div>
        <div class="space-y-1.5">
          <label class="metadata-label">سعر التكلفة (الوحدة)</label>
          <input
            type="number"
            min="0"
            step="0.01"
            v-model.number="obUnitCost"
            class="h-14 w-full bg-white border-2 border-slate-100 rounded-xl px-4 text-2xl font-bold text-center text-emerald-600 outline-none focus:border-emerald-500 transition-all"
            placeholder="0.00"
            required
          />
        </div>
        <div v-if="selectedProductForActivation?.hasBatchNumber" class="space-y-1.5">
          <label class="metadata-label">رقم الدفعة</label>
          <input
            v-model.trim="obBatchNumber"
            type="text"
            maxlength="50"
            class="form-input-v3"
            required
          />
        </div>
        <div v-if="selectedProductForActivation?.hasExpiryDate" class="space-y-1.5">
          <label class="metadata-label">تاريخ الصلاحية</label>
          <input v-model="obExpiryDate" type="date" class="form-input-v3" required />
        </div>
        <div v-if="selectedProductForActivation?.hasSerialNumber" class="space-y-1.5">
          <label class="metadata-label">الأرقام التسلسلية (رقم لكل وحدة)</label>
          <textarea
            v-model="obSerialNumbersText"
            rows="3"
            class="form-input-v3 h-auto min-h-20 resize-y font-mono"
            placeholder="سيريال لكل وحدة؛ اضغط Enter للسطر التالي"
          ></textarea>
        </div>
        <div
          class="p-4 bg-emerald-50 rounded-xl border border-emerald-100 flex justify-between items-center"
        >
          <span class="text-[9px] font-bold text-emerald-600 uppercase">الإجمالي:</span>
          <span class="text-xl font-bold text-emerald-700 font-mono">{{
            formatCurrency((obQuantity || 0) * (obUnitCost || 0))
          }}</span>
        </div>
        <div class="p-4 bg-blue-50 rounded-xl border border-blue-100 text-blue-700">
          <p class="text-xs font-bold flex items-start gap-2">
            <i class="fas fa-info-circle mt-0.5 shrink-0"></i
            ><span
              >سيتم إنشاء قيد محاسبي لإثبات الرصيد الافتتاحي للمخزون من حيث الكمية والقيمة
              المالية.</span
            >
          </p>
        </div>

        <div class="flex gap-3 pt-2">
          <button
            type="button"
            @click="showOpeningBalanceModal = false"
            class="flex-1 h-10 text-xs font-bold text-slate-500"
          >
            إلغاء
          </button>
          <LoadingButton
            type="submit"
            text="ترحيل الرصيد الافتتاحي"
            loadingText="جارٍ الترحيل..."
            variant="success"
            icon="fas fa-check"
            :isLoading="isPostingOpeningBalance"
            class="flex-2 h-10 rounded-lg px-8 text-xs shadow-lg shadow-emerald-900/20"
          />
        </div>
      </form>
    </BaseModal>

    <StockAdjustmentModal
      v-if="showStockModal && selectedItem"
      v-model="showStockModal"
      :branch-id="selectedBranch"
      :product="selectedItem"
      @adjusted="handleStockAdjusted"
      @close="closeStockModal"
    />
  </div>
</template>

<script setup>
import logger from '@/utils/services/logger'
import { ref, computed, nextTick, onMounted, onUnmounted, watch } from 'vue'
import BaseModal from '@/components/BaseModal.vue'
import StatCardB from '@/components/ui/StatCardB.vue'
import HistoryDetailsModal from '@/components/HistoryDetailsModal.vue'
import ModalHeading from '@/components/ModalHeading.vue'
import { useRoute } from 'vue-router'
import { useCompanyCurrency } from '@/composables/useCompanyCurrency'
import { useToast } from '@/composables/useToast'
import { useTableFilters } from '@/composables/useTableFilters'
import PaginationControls from '@/components/ui/PaginationControls.vue'
import { getLocalDateISO } from '@/utils'

import BaseSpinner from '@/components/ui/BaseSpinner.vue'
import LoadingButton from '@/components/ui/LoadingButton.vue'
import AlertService from '@/services/AlertService'
import { useBranchIsolation } from '@/composables/useBranchIsolation'
import { useRequiredBranch } from '@/composables/useRequiredBranch'
import { useBreadcrumb } from '@/composables/useBreadcrumb'
import { useAuthStore } from '@/stores/auth/authStore'
import { useBranchStore } from '@/stores/branch/branchStore'
import { useProductStore } from '@/stores/product/productStore'
import { useInventoryStore } from '@/stores/inventory/inventoryStore'
import PageHeader from '@/components/PageHeader.vue'
import StockAdjustmentModal from '@/components/branch/StockAdjustmentModal.vue'

const branchStore = useBranchStore()
const branchIsolation = useBranchIsolation()
const productStore = useProductStore()
const inventoryStore = useInventoryStore()

const route = useRoute()
const { formatCurrencyLocale, fetchCurrencySettings } = useCompanyCurrency()
const { showToast } = useToast()
const { ensureBranchSelected, setRequiredBranch } = useRequiredBranch()
const { breadcrumb } = useBreadcrumb()
const authStore = useAuthStore()
const hasPermission = (permission) =>
  authStore.isSuperAdmin || authStore.user?.permissions?.includes(permission) === true
const canViewPurchaseCosts = computed(() => hasPermission('product.purchase_price.view'))
const canAdjustInventory = computed(() => hasPermission('inventory.adjust'))
const canTransferInventory = computed(
  () => hasPermission('inventory.transfer') && branchIsolation.isExempt.value,
)
const canActivateProductInBranch = computed(() => hasPermission('product.edit'))
const canCommitOpeningBalance = computed(
  () =>
    authStore.isSuperAdmin ||
    authStore.user?.permissions?.includes('accounting.opening_balance.commit') === true,
)
const canReverseOpeningBalance = computed(() => {
  const permissions = authStore.user?.permissions || []
  return (
    authStore.isSuperAdmin ||
    (permissions.includes('inventory.adjust') && permissions.includes('accounting.je.reverse'))
  )
})

// ✅ Use branchStore directly - single source of truth
const branches = computed(() => branchStore.branches)
const selectedBranch = computed(() =>
  branchIsolation.isExempt.value
    ? branchStore.selectedBranchId
    : (authStore.user?.branchId ?? null),
)

const currentBranchName = computed(() => {
  const branch = branches.value.find((b) => String(b.id) === String(selectedBranch.value))
  return branch?.name || (selectedBranch.value ? 'الفرع المعيّن' : 'غير محدد')
})

const inventory = ref([])
const stats = ref({
  totalProducts: 0,
  totalValue: null,
  lowStock: 0,
  aboutToFinish: 0,
  expiringSoon: 0,
})
const products = ref([])

const search = ref('')
const filter = ref('all')
const sort = ref('name')

// Stock Adjustment State
const showStockModal = ref(false)
const showDetailsModal = ref(false)
const selectedItem = ref(null)
const productDetails = ref(null)
const isLoadingDetails = ref(false)
const showPickerPanel = ref(false)
const pickerSearch = ref('')
const pickerSearchInputRef = ref(null)

watch(showPickerPanel, (isOpen) => {
  if (isOpen) {
    nextTick(() => pickerSearchInputRef.value?.focus({ preventScroll: true }))
  }
})

const showActivateModal = ref(false)
const showOpeningBalanceModal = ref(false)
const isPostingOpeningBalance = ref(false)
const selectedProductForActivation = ref(null)
const obQuantity = ref(0)
const obUnitCost = ref(0)
const obBatchNumber = ref('')
const obExpiryDate = ref('')
const obSerialNumbersText = ref('')
const reversingOpeningBalanceId = ref(null)

// Transfer State (moved from BranchInventory)
const showTransferModal = ref(false)
const transferItem = ref(null)
const isTransferring = ref(false)
const transferData = ref({ toBranchId: '', quantity: 0, notes: '' })
const transferAvailableSerials = ref([])
const transferAvailableBatches = ref([])
const transferSelectedSerials = ref([])
const transferSelectedLotKey = ref('')
const transferDestinationStatus = ref('unknown')
const isActivatingTransferDestination = ref(false)
let transferDestinationStatusRequestId = 0
const transferQuantityExceedsAvailable = computed(
  () => Number(transferData.value.quantity || 0) > Number(transferItem.value?.quantity || 0),
)

const transferableBranches = computed(() =>
  (branches.value || []).filter((b) => String(b.id) !== String(selectedBranch.value)),
)

watch(
  () => [transferData.value.toBranchId, transferItem.value?.productId || transferItem.value?.id],
  async ([toBranchId, productId]) => {
    const requestId = ++transferDestinationStatusRequestId
    transferDestinationStatus.value = 'unknown'
    if (!toBranchId || !productId) return
    try {
      const rows = await productStore.fetchGLStatus({
        branchId: Number(toBranchId),
        force: true,
      })
      if (
        requestId !== transferDestinationStatusRequestId ||
        String(transferData.value.toBranchId) !== String(toBranchId) ||
        String(transferItem.value?.productId || transferItem.value?.id) !== String(productId)
      )
        return
      const mapping = (rows || []).find((row) => String(row.productId) === String(productId))
      const status = String(
        mapping?.activationStatus || mapping?.activation_status || '',
      ).toUpperCase()
      transferDestinationStatus.value = ['ACTIVE_IN_BRANCH', 'GL_POSTED', 'RECONCILED'].includes(
        status,
      )
        ? 'active'
        : 'inactive'
    } catch (_) {
      if (
        requestId === transferDestinationStatusRequestId &&
        String(transferData.value.toBranchId) === String(toBranchId) &&
        String(transferItem.value?.productId || transferItem.value?.id) === String(productId)
      ) {
        transferDestinationStatus.value = 'unknown'
      }
    }
  },
)

const activateTransferDestination = async () => {
  if (!canActivateProductInBranch.value) {
    showToast('ليست لديك صلاحية تفعيل المنتج في الفرع المستلم.', 'error')
    return
  }
  if (!transferItem.value || !transferData.value.toBranchId) return
  const destinationBranchId = String(transferData.value.toBranchId)
  const productId = transferItem.value.productId || transferItem.value.id
  isActivatingTransferDestination.value = true
  try {
    const result = await productStore.activateProductInBranch(
      productId,
      Number(destinationBranchId),
    )
    if (result.status !== 'success') {
      throw new Error(result.message || 'تعذر تفعيل المنتج في الفرع المستلم.')
    }
    if (
      String(transferData.value.toBranchId) === destinationBranchId &&
      String(transferItem.value?.productId || transferItem.value?.id) === String(productId)
    ) {
      transferDestinationStatusRequestId += 1
      transferDestinationStatus.value = 'active'
      showToast('تم تفعيل المنتج وربط حساباته في الفرع المستلم.', 'success')
    }
  } catch (error) {
    showToast(error?.message || 'تعذر تفعيل المنتج في الفرع المستلم.', 'error')
  } finally {
    isActivatingTransferDestination.value = false
  }
}

// Picker Computed
const pickerItems = computed(() => {
  const q = pickerSearch.value.trim().toLowerCase()
  const src = inventory.value.length ? inventory.value : []
  if (!q) return src.slice(0, 50)
  return src
    .filter(
      (i) =>
        i.name?.toLowerCase().includes(q) ||
        i.barcode?.toLowerCase().includes(q) ||
        i.productCode?.toLowerCase().includes(q),
    )
    .slice(0, 50)
})

const openAdjustFromPicker = (item) => {
  showPickerPanel.value = false
  pickerSearch.value = ''
  adjustStock(item)
}

// Pagination (using useTableFilters composable)
const filters = useTableFilters('inventory_filters')

const filteredInventory = computed(() => {
  let filtered = inventory.value
  if (search.value) {
    const term = search.value.toLowerCase()
    filtered = filtered.filter(
      (item) =>
        item.name.toLowerCase().includes(term) ||
        (item.barcode && item.barcode.toLowerCase().includes(term)),
    )
  }
  if (filter.value === 'low') {
    // Only include items where min_quantity is defined and quantity <= min_quantity
    filtered = filtered.filter((item) => item.minQuantity > 0 && item.quantity <= item.minQuantity)
  } else if (filter.value === 'about-to-finish') {
    // Only include items where min_quantity is defined
    filtered = filtered.filter(
      (item) =>
        item.minQuantity > 0 && item.quantity > 0 && item.quantity <= item.minQuantity * 1.5,
    )
  } else if (filter.value === 'out') {
    filtered = filtered.filter((item) => item.quantity === 0)
  }
  filtered = filtered.slice().sort((a, b) => {
    if (sort.value === 'name') return a.name.localeCompare(b.name)
    if (sort.value === 'quantity') return b.quantity - a.quantity
    if (sort.value === 'value') return getPrice(b) * b.quantity - getPrice(a) * a.quantity
    return 0
  })
  return filtered
})

// Keep pagination total in sync without a side effect inside a computed.
watch(
  filteredInventory,
  (list) => {
    filters.totalCount.value = list.length
  },
  { immediate: true },
)

const paginatedInventory = computed(() => {
  const start = (filters.page.value - 1) * filters.perPage.value
  const end = start + filters.perPage.value
  return filteredInventory.value.slice(start, end)
})

// Summary Loader
const loadSummary = async (force = false) => {
  if (!selectedBranch.value) {
    stats.value = {
      totalProducts: 0,
      totalValue: 0,
      lowStock: 0,
      aboutToFinish: 0,
      expiringSoon: 0,
    }
    return
  }
  const res = await inventoryStore.fetchInventorySummary({
    branchId: selectedBranch.value || null,
    force,
  })
  if (res.status === 'success' && res.data) {
    stats.value = {
      totalProducts: res.data.totalProducts ?? 0,
      totalValue: res.data.totalValue,
      lowStock: res.data.lowStock ?? 0,
      aboutToFinish: res.data.aboutToFinish ?? 0,
      expiringSoon: res.data.expiringSoon ?? 0,
    }
  }
}

// Branch Change Handler
const handleBranchChange = (newBranchId) => {
  if (!setRequiredBranch(newBranchId)) return
  // Reload data with new branch
  Promise.all([loadInventory(true), loadSummary(true)])
}

// Data Loading
const loadInventory = async (force = false) => {
  try {
    const params = { force }
    if (!branchIsolation.isExempt.value) {
      try {
        const wid = branchIsolation.getRequiredBranchId()
        params.branchId = String(wid)
      } catch (e) {
        inventory.value = []
        products.value = []
        showToast(e.message || 'لم يتم تعيين مخزن', 'warning')
        return
      }
    } else {
      if (!selectedBranch.value) {
        inventory.value = []
        products.value = []
        return
      }
      params.branchId = String(selectedBranch.value)
    }

    const response = await productStore.fetchProducts(params)
    if (response.status === 'success') {
      const data = response.data?.data?.items || response.data || []
      const openingBalancesResponse = await productStore.fetchActiveOpeningBalances(
        selectedBranch.value,
      )
      if (openingBalancesResponse.status !== 'success') {
        showToast(
          openingBalancesResponse.message || 'تعذر تحميل حالة الأرصدة الافتتاحية.',
          'warning',
        )
      }
      const openingBalancesByProduct = new Map(
        (openingBalancesResponse.data || []).map((opening) => [String(opening.productId), opening]),
      )

      // Map new API response fields to component properties
      // New API returns: current_quantity, inventory_status, gl_status, profit_margin_percent, profit_markup_percent
      products.value = data.map((p) => ({
        ...p,
        ...(openingBalancesByProduct.has(String(p.id))
          ? {
              openingBalanceId: openingBalancesByProduct.get(String(p.id)).openingBalanceId,
              openingQuantity: openingBalancesByProduct.get(String(p.id)).openingQuantity,
              openingUnitCost: openingBalancesByProduct.get(String(p.id)).openingUnitCost,
              openingBalanceHasTransaction: Boolean(
                Number(openingBalancesByProduct.get(String(p.id)).hasInventoryTransaction),
              ),
              openingBalanceHasJournal: Boolean(
                Number(openingBalancesByProduct.get(String(p.id)).hasJournalEntry),
              ),
            }
          : { openingBalanceId: null }),
        id: p.id,
        name: p.name,
        barcode: p.barcode,
        categoryName: p.categoryName,
        categoryId: p.categoryId,
        purchasePrice:
          p.purchasePrice === null || p.purchasePrice === undefined
            ? null
            : parseFloat(p.purchasePrice),
        salePrice: parseFloat(p.salePrice) || 0,
        quantity: parseInt(p.currentQuantity) || 0,
        minQuantity: parseFloat(p.minQuantity) || 0, // ← قيمة محددة: null → 0
        unitName: p.unitName || 'قطعة',
        unitId: p.unitId,
        inventoryStatus: p.inventoryStatus, // from API: in_stock, low_stock, out_of_stock, N/A
        glStatus: p.glStatus, // from API: posted, draft
        active: p.active, // ← توحيد: is_active → active
        profitMarginPercent:
          p.profitMarginPercent === null || p.profitMarginPercent === undefined
            ? null
            : parseFloat(p.profitMarginPercent),
        profitMarkupPercent: parseFloat(p.profitMarkupPercent) || 0,
        totalInventoryValue: parseFloat(p.totalInventoryValue) || 0,
        productType: p.productType || p.configuration?.productType || 'stock',
        hasSerialNumber: Boolean(p.hasSerialNumber ?? p.configuration?.hasSerialNumber),
        hasBatchNumber: Boolean(p.hasBatchNumber ?? p.configuration?.hasBatchNumber),
        hasExpiryDate: Boolean(p.hasExpiryDate ?? p.configuration?.hasExpiryDate),
      }))

      inventory.value = [...products.value]
    }
  } catch (error) {
    console.error('Error loading inventory:', error)
    await AlertService.error(
      'حدث خطأ أثناء تحميل بيانات المخزون: ' + (error.response?.data?.message || error.message),
      'خطأ في التحميل',
    )
  }
}

// Price Logic (UPDATED to use API purchase_price)
const getPrice = (item) => {
  return Number(item?.purchasePrice) || 0
}

// Stock Adjustment Handlers
const adjustStock = (item) => {
  if (!selectedBranch.value) {
    showToast('يرجى اختيار فرع قبل تسوية المخزون', 'warning')
    return
  }
  selectedItem.value = item
  showStockModal.value = true
}

const closeStockModal = () => {
  showStockModal.value = false
  selectedItem.value = null
}

const handleStockAdjusted = async () => {
  await loadInventory(true) // ← force refresh to show updated quantities
  updateStats()
  // ✅ تحديث cache المنتجات في POS
  productStore.invalidateCache()
}

const reverseOpeningBalance = async (item) => {
  if (!canReverseOpeningBalance.value || !selectedBranch.value || !item?.id) return

  const confirmed = await AlertService.confirm(
    `${item.openingBalanceHasJournal ? 'سيتم عكس القيد المحاسبي وحركة المخزون' : 'سيتم عكس حركة المخزون فقط لعدم وجود قيد محاسبي مرحّل'} للرصيد الافتتاحي الخاص بـ "${item.name}" في فرع "${currentBranchName.value}". لا يُسمح بالعكس عند وجود أي حركة مخزون لاحقة أو رصيد محاسبي غير مطابق، وسيبقى سجل المنتج محفوظًا. هل تريد المتابعة؟`,
  )
  if (!confirmed) return

  reversingOpeningBalanceId.value = item.id
  try {
    const result = await productStore.reverseOpeningBalance({
      productId: item.id,
      branchId: selectedBranch.value,
    })
    if (result.status !== 'success') {
      throw new Error(result.message || 'تعذر عكس الرصيد الافتتاحي.')
    }

    showToast(result.message || 'تم عكس الرصيد الافتتاحي مع الاحتفاظ بسجل المنتج.', 'success')
    productStore.invalidateCacheForBranch(selectedBranch.value)
    await Promise.all([loadInventory(true), loadSummary(true)])
  } catch (error) {
    showToast(error?.message || 'تعذر عكس الرصيد الافتتاحي.', 'error')
  } finally {
    reversingOpeningBalanceId.value = null
  }
}

// Transfer Handlers (moved from BranchInventory)
const openTransferModal = async (item) => {
  if (!selectedBranch.value) {
    showToast('يرجى اختيار فرع مصدر قبل نقل المخزون', 'warning')
    return
  }
  transferItem.value = item
  transferData.value = { toBranchId: '', quantity: 0, notes: '' }
  transferSelectedSerials.value = []
  transferSelectedLotKey.value = ''
  transferAvailableSerials.value = []
  transferAvailableBatches.value = []
  transferDestinationStatus.value = 'unknown'
  if (item.hasSerialNumber || item.hasBatchNumber || item.hasExpiryDate) {
    const result = await inventoryStore.fetchBatches({
      productId: item.productId || item.id,
      branchId: selectedBranch.value,
      force: true,
    })
    if (result.status === 'success') {
      transferAvailableSerials.value = result.data?.serials || []
      transferAvailableBatches.value = result.data?.batches || []
    }
  }
  showTransferModal.value = true
}

const submitTransfer = async () => {
  if (!selectedBranch.value) {
    showToast('يرجى اختيار فرع المصدر أولاً', 'warning')
    return
  }
  if (!transferData.value.toBranchId) {
    showToast('يرجى اختيار الفرع المستلم', 'warning')
    return
  }
  if (!transferItem.value?.hasSerialNumber && !transferData.value.quantity) {
    showToast('يرجى إدخال الكمية', 'warning')
    return
  }
  if (transferItem.value?.hasSerialNumber && transferSelectedSerials.value.length === 0) {
    showToast('يرجى تحديد سيريال واحد على الأقل.', 'warning')
    return
  }
  if (transferData.value.quantity > (transferItem.value?.quantity || 0)) {
    showToast('الكمية المطلوبة تتجاوز الكمية المتاحة في المخزون.', 'warning')
    return
  }
  if (transferDestinationStatus.value === 'inactive') {
    showToast('المنتج غير مفعّل في الفرع المستلم. فعّله واربط حساباته قبل نقل المخزون.', 'error')
    return
  }
  if (
    !transferItem.value?.hasSerialNumber &&
    (transferItem.value?.hasBatchNumber || transferItem.value?.hasExpiryDate)
  ) {
    if (!transferSelectedLotKey.value) {
      showToast('اختر الدفعة أو تاريخ الصلاحية المراد نقله.', 'warning')
      return
    }
    const selectedLot = transferAvailableBatches.value.find(
      (lot) =>
        `${lot.batchNumber || lot.batch_number || ''}|${lot.expiryDate || lot.expiry_date || ''}` ===
        transferSelectedLotKey.value,
    )
    if (
      !selectedLot ||
      Number(transferData.value.quantity || 0) > Number(selectedLot.quantity || 0)
    ) {
      showToast('الكمية المطلوبة أكبر من المتاح في الدفعة المحددة.', 'warning')
      return
    }
  }
  isTransferring.value = true
  try {
    const selectedLot = transferAvailableBatches.value.find(
      (lot) =>
        `${lot.batchNumber || lot.batch_number || ''}|${lot.expiryDate || lot.expiry_date || ''}` ===
        transferSelectedLotKey.value,
    )
    const transferQuantity = transferItem.value?.hasSerialNumber
      ? transferSelectedSerials.value.length
      : Number(transferData.value.quantity)
    const result = await inventoryStore.transferStock({
      productId: transferItem.value.productId || transferItem.value.id,
      fromBranchId: selectedBranch.value,
      toBranchId: transferData.value.toBranchId,
      quantity: transferQuantity,
      serials: transferItem.value?.hasSerialNumber ? transferSelectedSerials.value : undefined,
      batchNumber: selectedLot?.batchNumber || selectedLot?.batch_number || null,
      expiryDate: selectedLot?.expiryDate || selectedLot?.expiry_date || null,
      notes: transferData.value.notes,
    })
    if (result.status !== 'success') throw new Error(result.message || 'فشل نقل المخزون')
    showToast('تم نقل المخزون بنجاح', 'success')
    showTransferModal.value = false
    transferItem.value = null
    transferData.value = { toBranchId: '', quantity: 0, notes: '' }
    await loadInventory(true) // ← force refresh to show updated quantities
    updateStats()
    // ✅ تحديث cache المنتجات في POS
    productStore.invalidateCache()
  } catch (error) {
    showToast(error?.message || error?.response?.data?.message || 'فشل نقل المخزون', 'error')
  } finally {
    isTransferring.value = false
  }
}

const openActivateModal = (item) => {
  // Ensure a branch is selected
  if (!selectedBranch.value) {
    showToast('يرجى اختيار فرع أولاً', 'warning')
    return
  }
  selectedProductForActivation.value = item
  showActivateModal.value = true
}

const openOpeningBalanceModal = (item) => {
  if (!canCommitOpeningBalance.value) {
    showToast('ليست لديك صلاحية ترحيل الرصيد الافتتاحي', 'error')
    return
  }

  // Ensure a branch is selected
  if (!selectedBranch.value) {
    showToast('يرجى اختيار فرع أولاً', 'warning')
    return
  }
  selectedProductForActivation.value = item
  obQuantity.value = 0
  obUnitCost.value = 0
  obBatchNumber.value = ''
  obExpiryDate.value = ''
  obSerialNumbersText.value = ''
  showOpeningBalanceModal.value = true
}

const activateProduct = async (productId) => {
  try {
    if (!canActivateProductInBranch.value) {
      showToast('ليست لديك صلاحية تفعيل المنتج في الفرع.', 'error')
      return
    }
    // Ensure a branch is selected
    if (!selectedBranch.value) {
      showToast('يرجى اختيار فرع أولاً', 'warning')
      return
    }

    const response = await productStore.activateProductInBranch(
      productId,
      Number(selectedBranch.value),
    )
    if (response.status === 'success') {
      showToast('تم تفعيل المنتج في الفرع بنجاح', 'success')
      showActivateModal.value = false
      // Reload inventory to get updated gl_status from API
      await loadInventory(true)
      updateStats()
      // ✅ تحديث cache المنتجات في POS
      productStore.invalidateCache()
    } else {
      showToast(response.message || 'فشل التفعيل', 'error')
    }
  } catch (e) {
    showToast(e.response?.data?.message || e.message || 'فشل التفعيل', 'error')
  }
}

const handleOpeningBalanceSubmit = async () => {
  if (!canCommitOpeningBalance.value) {
    showToast('ليست لديك صلاحية ترحيل الرصيد الافتتاحي', 'error')
    return
  }

  if (isPostingOpeningBalance.value) return
  if (!obQuantity.value || !obUnitCost.value) {
    showToast('يرجى إدخال الكمية والسعر', 'warning')
    return
  }
  if (!selectedBranch.value) {
    showToast('يرجى اختيار فرع أولاً', 'warning')
    return
  }
  const serials = obSerialNumbersText.value
    .split(/\r?\n/)
    .map((value) => value.trim())
    .filter(Boolean)
  if (selectedProductForActivation.value?.hasBatchNumber && !obBatchNumber.value.trim()) {
    showToast('يرجى إدخال رقم الدفعة', 'warning')
    return
  }
  if (selectedProductForActivation.value?.hasExpiryDate && !obExpiryDate.value) {
    showToast('يرجى إدخال تاريخ الصلاحية', 'warning')
    return
  }
  if (
    selectedProductForActivation.value?.hasSerialNumber &&
    (!Number.isInteger(Number(obQuantity.value)) ||
      serials.length !== Number(obQuantity.value) ||
      new Set(serials).size !== serials.length)
  ) {
    showToast('أدخل رقمًا تسلسليًا فريدًا لكل وحدة في الرصيد الافتتاحي', 'warning')
    return
  }

  isPostingOpeningBalance.value = true
  try {
    // ✅ مباشرة: أرسل product_id + branch_id، الـ backend سيبحث عن mapping
    const response = await productStore.postOpeningBalance({
      productId: selectedProductForActivation.value.id,
      branchId: selectedBranch.value,
      quantity: obQuantity.value,
      unitCost: obUnitCost.value,
      entryDate: getLocalDateISO(),
      batchNumber: obBatchNumber.value || null,
      expiryDate: obExpiryDate.value || null,
      serialNumbers: serials,
    })

    if (response.status === 'success') {
      showToast('تم ترحيل الرصيد الافتتاحي وإنشاء القيود المحاسبية بنجاح', 'success')
      showOpeningBalanceModal.value = false
      obQuantity.value = 0
      obUnitCost.value = 0
      obBatchNumber.value = ''
      obExpiryDate.value = ''
      obSerialNumbersText.value = ''
      await loadInventory(true)
      updateStats()
      // ✅ تحديث cache المنتجات في POS
      productStore.invalidateCache()
    } else {
      showToast(response.message || 'فشل ترحيل الرصيد الافتتاحي', 'error')
    }
  } catch (e) {
    console.error('Opening balance error:', e)
    showToast(e.response?.data?.message || e.message || 'فشل ترحيل الرصيد الافتتاحي', 'error')
  } finally {
    isPostingOpeningBalance.value = false
  }
}

const viewDetails = async (item) => {
  try {
    isLoadingDetails.value = true
    showDetailsModal.value = true
    productDetails.value = { ...item }
    const detailResponse = await productStore.getProductDetail(
      item.id,
      selectedBranch.value || null,
    )
    const data = detailResponse?.status === 'success' ? detailResponse.data : null
    if (data) {
      // Map nested response structure to flat template properties
      productDetails.value = {
        ...productDetails.value,
        ...data,
        // Flatten nested objects for template compatibility
        salePrice: data.pricing?.salePrice ?? data.salePrice,
        purchasePrice: data.pricing?.purchasePrice ?? data.purchasePrice,
        minSalePrice: data.pricing?.minSalePrice ?? data.minSalePrice,
        quantity: data.inventory?.currentQuantity ?? data.quantity,
        unitName: data.inventory?.unitName ?? data.unitName,
        unitId: data.inventory?.unitId ?? data.unitId,
        minQuantity: data.inventory?.minQuantity ?? data.minQuantity,
        maxQuantity: data.inventory?.maxQuantity ?? data.maxQuantity,
        inventoryStatus: data.inventory?.inventoryStatus ?? data.inventoryStatus,
        categoryName: data.category?.name ?? data.categoryName,
        categoryId: data.category?.id ?? data.categoryId,
      }
    }
    const historyRes = await inventoryStore.getProductHistory(item.id, 5, {
      branchId: selectedBranch.value || null,
      force: true,
    })
    productDetails.value.recentHistory = historyRes.data || []
  } catch (error) {
    console.error('Error loading product details:', error)
    await AlertService.error('حدث خطأ أثناء تحميل تفاصيل المنتج', 'خطأ')
  } finally {
    isLoadingDetails.value = false
  }
}

const closeDetailsModal = () => {
  showDetailsModal.value = false
  productDetails.value = null
}

const updateStats = () => {
  loadSummary(true)
}

// UI Helpers (UPDATED for new API status)
// Map inventory_status from API to UI classes
const getInventoryStatus = (item) => {
  const status = item.inventoryStatus || 'outOfStock'
  return (
    {
      in_stock: 'inStock',
      low_stock: 'lowStock',
      out_of_stock: 'outOfStock',
    }[status] || status
  )
}

const getStatusClass = (item) => {
  const status = getInventoryStatus(item)
  return (
    {
      inStock: 'bg-emerald-100 text-emerald-700 border-emerald-200', // 🟢 Green
      lowStock: 'bg-amber-100 text-amber-700 border-amber-200', // 🟠 Orange
      outOfStock: 'bg-rose-100 text-rose-700 border-rose-200', // 🔴 Red
      'N/A': 'bg-slate-100 text-slate-700 border-slate-200', // ⚪ Gray (service)
    }[status] || 'bg-slate-100 text-slate-700 border-slate-200'
  )
}

const getStatusText = (item) => {
  const status = getInventoryStatus(item)
  return (
    {
      inStock: 'متوفر بالمخزن',
      lowStock: 'مخزون منخفض',
      outOfStock: 'نافذ من المخزن',
      'N/A': 'خدمة (بدون مخزون)',
    }[status] || 'غير معروف'
  )
}

const getQuantityClass = (item) => {
  const status = getInventoryStatus(item)
  return (
    {
      inStock: 'bg-blue-50 text-blue-600', // 🟢 Green
      lowStock: 'bg-amber-50 text-amber-600', // 🟠 Orange
      outOfStock: 'bg-rose-50 text-rose-600', // 🔴 Red
      'N/A': 'bg-slate-50 text-slate-600', // ⚪ Gray
    }[status] || 'bg-slate-50 text-slate-600'
  )
}

const getMovementTypeText = (type) => {
  const normalizedType =
    typeof type === 'string'
      ? type.replace(/_([a-z0-9])/g, (_, character) => character.toUpperCase())
      : type

  return (
    {
      out: 'بيع',
      in: 'وارد',
      initialStock: 'إدخال مخزون أولي',
      sale: 'بيع',
      sales: 'بيع',
      purchase: 'مشتريات',
      openingBalance: 'رصيد افتتاحي',
      openingBalanceManual: 'رصيد افتتاحي يدوي',
      openingBalanceBulk: 'رصيد افتتاحي دفعي',
      adjustment: 'تسوية مخزون',
      adjustmentIn: 'تسوية وارد',
      adjustmentOut: 'تسوية صادر',
      add: 'إضافة وارد',
      subtract: 'خصم / سحب',
      set: 'تعيين يدوي',
      transferIn: 'تحويل وارد',
      transferOut: 'تحويل صادر',
      transfer: 'تحويل بين فروع',
      return: 'مرتجع',
      returnIn: 'مرتجع وارد',
      returnOut: 'مرتجع صادر',
      writeOff: 'إتلاف / شطب',
      correction: 'تصحيح',
    }[normalizedType] ||
    type ||
    '—'
  )
}

const NOTES_AR = {
  'Initial stock on product creation': 'رصيد افتتاحي عند إنشاء المنتج',
  'Initial stock': 'رصيد افتتاحي',
  'Opening balance': 'رصيد افتتاحي',
  'Stock adjustment': 'تسوية مخزون',
  'Transfer in': 'تحويل وارد',
  'Transfer out': 'تحويل صادر',
  Sale: 'بيع',
  Purchase: 'مشتريات',
  Return: 'مرتجع',
}
const NOTES_PREFIX_AR = [
  { prefix: 'Opening balance commit @', ar: 'رصيد افتتاحي' },
  { prefix: 'Opening balance bulk', ar: 'رصيد افتتاحي دفعي' },
  { prefix: 'Opening balance manual', ar: 'رصيد افتتاحي يدوي' },
  { prefix: 'Opening balance', ar: 'رصيد افتتاحي' },
  { prefix: 'Initial stock', ar: 'رصيد افتتاحي عند إنشاء المنتج' },
  { prefix: 'Stock adjustment', ar: 'تسوية مخزون' },
  { prefix: 'Transfer in', ar: 'تحويل وارد' },
  { prefix: 'Transfer out', ar: 'تحويل صادر' },
]
const translateMovementNote = (note, movementType = '') => {
  const typeTranslation = {
    initialStock: 'رصيد افتتاحي عند إنشاء المنتج',
    openingBalanceManual: 'رصيد افتتاحي يدوي',
    openingBalanceBulk: 'رصيد افتتاحي دفعي',
  }[movementType]

  if (typeTranslation && (!note || note.startsWith('رصيد افتتاحي:'))) {
    const productName = note?.split(':').slice(1).join(':').trim()
    return productName ? `${typeTranslation}: ${productName}` : typeTranslation
  }

  if (!note) return '—'
  const t = note.trim()
  if (NOTES_AR[t]) return NOTES_AR[t]
  const prefix = NOTES_PREFIX_AR.find((p) => t.startsWith(p.prefix))
  return prefix ? prefix.ar : note
}

const formatCurrency = formatCurrencyLocale

const formatDate = (date) => {
  if (!date) return '—'
  return new Intl.DateTimeFormat('ar-EG', {
    calendar: 'gregory',
    numberingSystem: 'arab',
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
  }).format(new Date(date))
}

// Lifecycle
const handleOpeningBalancePosted = async (event) => {
  logger.debug('📡 Received openingBalancePosted event:', event.detail)
  try {
    showToast('🔄 جاري تحديث بيانات المخزون...', 'info')

    // Add a small delay to ensure backend has processed the data
    await new Promise((resolve) => setTimeout(resolve, 300))

    await loadInventory(true)
    await loadSummary(true)

    showToast(
      `✅ ${event.detail?.message || 'تم تحديث بيانات المخزون بنجاح'} (${event.detail?.itemCount || ''} منتج)`,
      'success',
    )

    logger.debug('✅ Inventory refreshed successfully')
  } catch (error) {
    console.error('❌ Error refreshing inventory:', error)
    showToast('خطأ في تحديث البيانات: ' + error.message, 'error')
  }
}

// Check if there's a pending update from sessionStorage (for fallback)
const checkPendingOpeningBalance = async () => {
  try {
    const pending = sessionStorage.getItem('lastOpeningBalancePosted')
    if (pending) {
      const data = JSON.parse(pending)
      const timeDiff = Date.now() - new Date(data.timestamp).getTime()

      // If the update was recent (last 10 seconds), refresh the data
      if (timeDiff < 10000) {
        logger.debug('📡 Found pending opening balance update from sessionStorage')
        await handleOpeningBalancePosted({
          detail: {
            ...data,
            message: 'تم ترحيل الرصيد الافتتاحي (تحديثًا من الجلسة السابقة)',
          },
        })
        sessionStorage.removeItem('lastOpeningBalancePosted')
      }
    }
  } catch (error) {
    console.error('Error checking pending update:', error)
  }
}

onMounted(async () => {
  await fetchCurrencySettings()
  if (branchIsolation.isExempt.value) {
    const availableBranches = await branchStore.fetchBranches()
    if (!availableBranches.length) {
      showToast(branchStore.error || 'تعذر تحميل الفروع المتاحة.', 'error')
    } else {
      await ensureBranchSelected()
    }
  }
  await Promise.all([loadInventory(), loadSummary()])

  // Check for pending opening balance updates from previous session
  await checkPendingOpeningBalance()

  // Listen for opening balance posted events from OpeningBalance.vue
  window.addEventListener('openingBalancePosted', handleOpeningBalancePosted)
  logger.debug('✅ Listener registered for openingBalancePosted events')

  // Auto-open modal from query params (من BranchInventory router-links)
  const action = route.query.action
  const productId = route.query.productId ? Number(route.query.productId) : null
  const branchId = route.query.branchId
  if (action && productId) {
    if (
      branchId &&
      branchIsolation.isExempt.value &&
      String(branchId) !== String(selectedBranch.value)
    ) {
      if (!setRequiredBranch(branchId)) {
        showToast('الفرع المطلوب غير متاح لحسابك.', 'error')
        return
      }
      await loadInventory()
    }
    const item = inventory.value.find((i) => Number(i.productId ?? i.id) === productId)
    if (item) {
      if (action === 'adjust') adjustStock(item)
      else if (action === 'transfer') openTransferModal(item)
    }
  }
})

onUnmounted(() => {
  // Clean up the event listener
  window.removeEventListener('openingBalancePosted', handleOpeningBalancePosted)
})
</script>

<style scoped>
/* Form Inputs */
/* Status Badges */
.status-badge {
  @apply px-2 py-0.5 rounded text-[9px] font-bold border flex items-center justify-center gap-1.5 w-fit mx-auto;
}

/* Pagination */
/* Scrollbar */
.custom-scroll::-webkit-scrollbar {
  width: 5px;
}

.animate-fadeIn {
  animation: fadeInRise 0.4s ease-out;
}

.animate-modalIn {
  animation: modalIn 0.2s cubic-bezier(0.16, 1, 0.3, 1);
}

.dropdown-enter-active {
  animation: dropdownIn 0.2s ease-out;
}
</style>
