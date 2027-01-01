<template>
  <form @submit.prevent="handleSubmit" class="space-y-10 text-right" dir="rtl">
    <!-- ⚠️ تنبيه: لا يوجد فرع محدد -->
    <div
      v-if="!branchId"
      class="p-4 bg-blue-50 border border-blue-200 rounded-lg flex items-start gap-3"
    >
      <i class="fas fa-info-circle text-blue-600 mt-0.5 text-sm flex-shrink-0"></i>
      <p class="text-sm text-blue-700 font-medium">اختر فرعًا أولاً لعرض التصنيفات وإدارتها</p>
    </div>

    <section class="space-y-6">
      <header class="flex items-center gap-3 px-1">
        <span class="w-1 h-4 bg-blue-600 rounded-full"></span>
        <h4 class="text-[10px] font-bold text-slate-400 uppercase tracking-[0.2em]">
          1. البيانات الأساسية
        </h4>
      </header>

      <div
        class="grid grid-cols-1 md:grid-cols-2 gap-6 p-6 bg-slate-50/50 rounded-xl border border-slate-200"
      >
        <div class="space-y-1.5 group">
          <label class="metadata-label">اسم المنتج<span class="text-rose-500">*</span></label>
          <input
            type="text"
            v-model="form.name"
            class="form-input-v3 font-bold"
            :class="{ 'border-rose-400': errors.name }"
            placeholder="ادخل اسم المنتج..."
          />
          <p v-if="errors.name" class="text-[10px] text-rose-500 font-bold px-1">
            {{ errors.name }}
          </p>
        </div>

        <div v-if="isEditMode" class="space-y-1.5 group">
          <label class="metadata-label">كود التتبع الداخلي (SKU)</label>
          <div class="relative">
            <input
              type="text"
              v-model="form.productCode"
              class="form-input-v3 font-mono text-indigo-600"
              style="padding-right: 2rem"
              placeholder="PRD-000"
            />
            <i
              class="fas fa-hashtag absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-300 text-[10px] pointer-events-none"
            ></i>
          </div>
        </div>

        <div class="space-y-1.5 group">
          <label class="metadata-label">الباركود (Barcode)</label>
          <div class="relative">
            <input
              type="text"
              v-model="form.barcode"
              class="form-input-v3 font-mono"
              style="padding-right: 2rem"
              placeholder="0000000000"
            />
            <i
              class="fas fa-barcode absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-300 text-[10px] pointer-events-none"
            ></i>
          </div>
        </div>

        <div class="space-y-1.5">
          <label class="metadata-label">الوحدة الأساسية <span class="text-rose-500">*</span></label>
          <select
            v-model="form.unitId"
            class="form-input-v3 font-bold appearance-none"
            :class="{ 'border-rose-400': errors.unitId }"
          >
            <option :value="null">-- اختر الوحدة --</option>
            <option v-for="unit in units" :key="unit.id" :value="unit.id">{{ unit.name }}</option>
          </select>
        </div>
      </div>

      <div class="p-6 bg-white border border-slate-200 rounded-xl space-y-4 shadow-sm">
        <label class="metadata-label">تصنيف الصنف</label>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <select
            v-model="form.categoryId"
            class="form-input-v3 font-bold appearance-none bg-slate-50 border-transparent"
            :disabled="!branchId"
          >
            <option :value="null">بدون تصنيف (عام)</option>
            <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
          </select>
          <div class="flex gap-2">
            <input
              type="text"
              v-model="newCategoryName"
              placeholder="إضافة تصنيف جديد..."
              class="form-input-v3 flex-grow text-[11px]"
              :disabled="!branchId"
            />
            <LoadingButton
              text="إضافة"
              :isLoading="isAddingCategory"
              loadingText="إضافة..."
              :disabled="!branchId"
              variant="primary"
              @click="addNewCategory"
              class="h-9 px-4"
            />
          </div>
        </div>
      </div>
    </section>

    <section class="space-y-6">
      <header class="flex items-center gap-3 px-1">
        <span class="w-1 h-4 bg-emerald-500 rounded-full"></span>
        <h4 class="text-[10px] font-bold text-slate-400 uppercase tracking-[0.2em]">
          2. التسعير والضرائب ({{ currencySymbol }})
        </h4>
      </header>

      <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-4">
        <div v-for="field in pricingFields" :key="field.id" class="space-y-1.5">
          <label class="metadata-label"
            >{{ field.label }}
            <span v-if="['purchase_price', 'sale_price'].includes(field.id)" class="text-rose-500"
              >*</span
            ></label
          >
          <div class="relative">
            <input
              type="number"
              :min="0"
              :max="field.id === 'fixed_discount_percentage' ? 100 : undefined"
              :step="field.step"
              v-model.number="form[field.model]"
              class="h-10 w-full bg-white border border-slate-200 rounded-md px-3 font-mono font-bold text-sm focus:ring-4 focus:ring-blue-500/5 focus:border-blue-500"
              :class="field.color"
            />
            <span
              class="absolute left-3 top-1/2 -translate-y-1/2 text-[9px] font-black text-slate-300 uppercase"
              >{{ field.suffix }}</span
            >
          </div>
          <p v-if="errors[field.err]" class="text-[9px] text-rose-500 font-bold px-1">
            {{ errors[field.err] }}
          </p>
        </div>
      </div>
    </section>

    <section class="space-y-6">
      <header class="flex items-center gap-3 px-1">
        <span class="w-1 h-4 bg-indigo-500 rounded-full"></span>
        <h4 class="text-[10px] font-bold text-slate-400 uppercase tracking-[0.2em]">
          3. إدارة المخزون والتتبع
        </h4>
      </header>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div v-if="isEditMode" class="space-y-2">
          <label class="metadata-label">الكمية الإجمالية الحالية</label>
          <div class="relative group">
            <input
              type="number"
              :value="form.quantity || 0"
              readonly
              class="h-10 w-full bg-slate-100 border border-slate-200 rounded-md px-4 font-mono font-bold text-slate-500 cursor-not-allowed"
            />
            <i
              class="fas fa-lock absolute left-3 top-1/2 -translate-y-1/2 text-slate-300 text-[10px]"
            ></i>
          </div>
          <p class="text-[10px] text-slate-400 italic px-1">
            كمية المخزون تُحدَّث عبر فواتير الشراء والتسويات.
          </p>
        </div>

        <div class="space-y-1.5 group">
          <label class="metadata-label">حد إعادة الطلب (Min Stock)</label>
          <div class="relative">
            <input
              type="number"
              v-model="form.minQuantity"
              class="form-input-v3 font-bold"
              style="padding-right: 2rem"
              placeholder="مثال: 5"
            />
            <i
              class="fas fa-bell absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-indigo-500 transition-colors text-[10px] pointer-events-none"
            ></i>
          </div>
        </div>
      </div>

      <div class="space-y-4">
        <h5 class="text-[9px] font-bold text-slate-400 uppercase tracking-widest px-1">
          استراتيجية التتبع
        </h5>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <label
            v-for="type in [
              {
                id: 'stock',
                name: 'منتج مخزني',
                sub: 'يتطلب جرد ومراقبة كميات',
                icon: 'fa-boxes-stacked',
                color: 'text-emerald-500',
              },
              {
                id: 'service',
                name: 'خدمة / منتج غير مخزني',
                sub: 'بدون مخزون فيزيائي',
                icon: 'fa-concierge-bell',
                color: 'text-blue-500',
              },
            ]"
            :key="type.id"
            class="cursor-pointer group"
          >
            <input type="radio" v-model="form.productType" :value="type.id" class="hidden" />
            <div
              class="p-4 rounded-xl border border-slate-200 bg-white transition-all group-hover:border-blue-300"
              :class="{
                'border-blue-600 ring-4 ring-blue-500/5 bg-blue-50/30':
                  form.productType === type.id,
              }"
            >
              <div class="flex items-center gap-4">
                <div
                  :class="[type.color]"
                  class="w-10 h-10 rounded-lg bg-white flex items-center justify-center shadow-sm border border-slate-100"
                >
                  <i :class="['fas', type.icon]"></i>
                </div>
                <div>
                  <p class="text-xs font-bold text-slate-900 leading-none">{{ type.name }}</p>
                  <p class="text-[10px] text-slate-400 mt-1 font-medium">{{ type.sub }}</p>
                </div>
              </div>
            </div>
          </label>
        </div>
      </div>

      <div v-if="form.productType === 'stock'" class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <label
          v-for="opt in [
            { model: 'hasExpiryDate', label: 'تتبع تاريخ الصلاحية', icon: 'fa-calendar-alt' },
            {
              model: 'hasBatchNumber',
              label: 'التتبع برقم الدفعة (Batch)',
              icon: 'fa-layer-group',
            },
            {
              model: 'hasSerialNumber',
              label: 'التتبع بالرقم التسلسلي (Serial / IMEI)',
              icon: 'fa-barcode',
            },
          ]"
          :key="opt.model"
          class="cursor-pointer group"
        >
          <input type="checkbox" v-model="form[opt.model]" class="sr-only peer" />
          <div
            class="px-4 py-3 rounded-lg border border-slate-200 bg-slate-50/50 flex items-center gap-3 transition-all peer-checked:bg-blue-600 peer-checked:text-white peer-checked:border-blue-600 peer-checked:shadow-lg peer-checked:shadow-blue-900/10 group-hover:bg-white"
          >
            <i :class="['fas', opt.icon, 'text-xs opacity-50 peer-checked:opacity-100']"></i>
            <span class="text-[10px] font-bold uppercase tracking-tight">{{ opt.label }}</span>
          </div>
        </label>
      </div>

      <transition name="slide-down">
        <div
          v-if="form.hasExpiryDate || form.hasBatchNumber || form.hasSerialNumber"
          class="grid grid-cols-1 md:grid-cols-3 gap-4 p-5 bg-slate-50 border border-slate-100 rounded-xl"
        >
          <div v-if="form.hasExpiryDate" class="space-y-1.5 animate-fadeIn group">
            <label class="text-[10px] font-bold text-blue-600 uppercase">صلاحية افتراضية</label>
            <div class="relative">
              <input
                ref="expiryDateRef"
                type="date"
                v-model="form.expiryDate"
                class="form-input-v3 h-9 font-mono w-full"
                style="padding-left: 2rem"
              />
              <i
                @click="expiryDateRef?.showPicker?.()"
                class="fas fa-calendar absolute left-3 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-blue-500 cursor-pointer hover:text-blue-500 transition-colors text-[10px]"
              ></i>
            </div>
          </div>
          <div v-if="form.hasBatchNumber" class="space-y-1.5 animate-fadeIn">
            <label class="text-[10px] font-bold text-blue-600 uppercase">الدفعة (Batch)</label>
            <input
              type="text"
              v-model="form.batchNumber"
              class="form-input-v3 h-9 font-mono"
              placeholder="B-000"
            />
          </div>
          <div v-if="form.hasSerialNumber" class="space-y-1.5 animate-fadeIn">
            <label class="text-[10px] font-bold text-blue-600 uppercase">{{
              enableOpeningBalance && !isEditMode
                ? 'أرقام IMEI / Serial (رقم لكل وحدة)'
                : 'رقم IMEI / Serial'
            }}</label>
            <textarea
              v-if="enableOpeningBalance && !isEditMode"
              v-model="form.serialNumber"
              rows="3"
              class="form-input-v3 min-h-20 font-mono resize-y"
              placeholder="اكتب سيريالًا لكل وحدة ثم اضغط Enter لإضافة السطر التالي"
            ></textarea>
            <input
              v-else
              type="text"
              v-model="form.serialNumber"
              class="form-input-v3 h-9 font-mono"
              placeholder="SN-000"
            />
          </div>
        </div>
      </transition>
    </section>

    <section
      v-if="!isEditMode && branches.length > 0 && form.productType === 'stock'"
      class="space-y-6"
    >
      <header class="flex items-center gap-3 px-1">
        <span class="w-1 h-4 bg-amber-500 rounded-full"></span>
        <h4 class="text-[10px] font-bold text-slate-400 uppercase tracking-[0.2em]">
          4. الفروع والرصيد الافتتاحي
        </h4>
      </header>

      <p
        class="rounded-lg border border-blue-100 bg-blue-50 px-4 py-3 text-[11px] leading-relaxed text-blue-800"
      >
        سيربط النظام حسابات المنتج بالفروع المختارة تلقائيًا إذا كانت حسابات المخزون والمشتريات
        وتكلفة البضاعة مهيأة. إذا تعذر الربط، سيظهر تنبيه باسم الفرع ويظل تسجيل حركاته متوقفًا حتى
        استكمال الإعداد المحاسبي.
      </p>

      <div class="grid grid-cols-1 gap-3">
        <label
          v-for="assign in [
            {
              v: 'current',
              l: 'هذا الفرع فقط',
              i: 'fa-store',
              c: 'text-blue-500',
              show: props.branchId,
            },
            {
              v: 'all',
              l: 'تعميم على كافة الفروع',
              i: 'fa-globe',
              c: 'text-emerald-500',
              show: true,
            },
            {
              v: 'selected',
              l: 'اختيار فروع محددة',
              i: 'fa-check-double',
              c: 'text-amber-500',
              show: true,
            },
          ]"
          v-show="assign.show"
          :key="assign.v"
          class="cursor-pointer group"
        >
          <input type="radio" v-model="branchAssignmentType" :value="assign.v" class="hidden" />
          <div
            class="px-5 py-3 rounded-xl border border-slate-200 bg-white transition-all group-hover:border-blue-200"
            :class="{ 'border-blue-600 bg-blue-50 shadow-sm': branchAssignmentType === assign.v }"
          >
            <div class="flex items-center justify-between">
              <div class="flex items-center gap-4">
                <i :class="['fas', assign.i, assign.c, 'text-xs']"></i>
                <span class="text-xs font-bold text-slate-800">{{ assign.l }}</span>
              </div>
              <div
                v-if="branchAssignmentType === assign.v"
                class="w-4 h-4 rounded-full bg-blue-600 flex items-center justify-center text-white text-[8px]"
              >
                <i class="fas fa-check"></i>
              </div>
            </div>
          </div>
        </label>
      </div>

      <transition name="slide-down">
        <div
          v-if="branchAssignmentType === 'selected'"
          class="p-6 bg-slate-50 border border-slate-200 rounded-xl space-y-4 animate-fadeIn"
        >
          <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest px-1">
            القائمة المستهدفة:
          </p>
          <div class="grid grid-cols-2 md:grid-cols-3 gap-3 max-h-48 overflow-y-auto custom-scroll">
            <label
              v-for="b in branches"
              :key="b.id"
              class="flex items-center gap-3 p-2 hover:bg-white rounded-lg transition-colors cursor-pointer border border-transparent hover:border-slate-100"
            >
              <input
                type="checkbox"
                v-model="selectedBranches"
                :value="b.id"
                class="w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-0"
              />
              <span class="text-[11px] font-bold text-slate-700">{{ b.name }}</span>
            </label>
          </div>
        </div>
      </transition>

      <!-- Initial Balance: Strategic Action Card -->
      <div v-if="form.productType === 'stock'" class="pt-4">
        <div
          class="p-6 rounded-xl border-2 border-dashed border-slate-200 hover:border-amber-400 transition-all bg-white group/ob"
        >
          <label class="flex items-start gap-4 cursor-pointer">
            <input
              type="checkbox"
              v-model="enableOpeningBalance"
              class="w-5 h-5 mt-1 rounded border-slate-300 text-amber-500 focus:ring-0"
            />
            <div class="flex-grow">
              <span class="text-sm font-bold text-slate-900 block"
                >إدخال الرصيد الافتتاحي الآن</span
              >
              <p class="text-[10px] text-slate-500 mt-1 leading-relaxed">
                فعّل هذا الخيار إذا كنت ترغب في إدخال الكمية الافتتاحية وتكلفة الوحدة. سيُنشئ النظام
                قيدًا محاسبيًا تلقائيًا.
              </p>
            </div>
          </label>

          <transition name="slide-down">
            <div
              v-if="enableOpeningBalance"
              class="mt-6 pt-6 border-t border-slate-100 animate-fadeIn space-y-6"
            >
              <div class="grid grid-cols-2 gap-6">
                <div class="space-y-1.5">
                  <label class="metadata-label text-amber-600">الكمية الافتتاحية</label
                  ><input
                    type="number"
                    v-model.number="initialQuantity"
                    class="form-input-v3 h-10 font-mono font-bold"
                    placeholder="0"
                  />
                </div>
                <div class="space-y-1.5">
                  <label class="metadata-label text-amber-600">تكلفة الوحدة</label
                  ><input
                    type="number"
                    v-model.number="initialUnitCost"
                    class="form-input-v3 h-10 font-mono font-bold"
                    placeholder="0.00"
                  />
                </div>
              </div>
              <div
                v-if="initialQuantity > 0 && initialUnitCost > 0"
                class="p-4 bg-slate-900 rounded-xl text-white flex justify-between items-center shadow-lg"
              >
                <span class="text-[10px] font-bold text-blue-400 uppercase tracking-widest"
                  >إجمالي قيمة الرصيد الافتتاحي</span
                >
                <span class="text-xl font-bold font-mono tracking-tighter"
                  >{{ formatPriceEn(initialQuantity * initialUnitCost) }} {{ currencySymbol }}</span
                >
              </div>
            </div>
          </transition>
        </div>
      </div>
    </section>

    <section class="space-y-2">
      <header class="flex items-center gap-3 px-1">
        <span class="w-1 h-4 rounded-full bg-cyan-500"></span>
        <h4 class="text-[10px] font-bold uppercase tracking-[0.2em] text-slate-400">
          بيانات الصنف لمنظومة ETA (اختياري)
        </h4>
      </header>
      <div
        class="grid grid-cols-1 gap-4 rounded-xl border border-cyan-100 bg-cyan-50/40 p-5 md:grid-cols-2"
      >
        <div class="space-y-1.5">
          <label class="metadata-label">نوع كود الصنف</label>
          <select v-model="form.etaItemType" class="form-input-v3">
            <option value="">غير مهيأ</option>
            <option value="EGS">EGS</option>
            <option value="GS1">GS1</option>
          </select>
        </div>
        <div class="space-y-1.5">
          <label class="metadata-label">كود الصنف لدى ETA</label>
          <input v-model.trim="form.etaItemCode" type="text" class="form-input-v3 font-mono" />
        </div>
        <div class="space-y-1.5">
          <label class="metadata-label">كود وحدة القياس لدى ETA</label>
          <input
            v-model.trim="form.etaUnitType"
            type="text"
            class="form-input-v3 font-mono"
            placeholder="الكود الرسمي لوحدة القياس"
          />
        </div>
        <div class="space-y-1.5">
          <label class="metadata-label">نوع الضريبة ETA</label>
          <input
            v-model.trim="form.etaTaxType"
            type="text"
            class="form-input-v3 font-mono"
            placeholder="مثل T1"
          />
        </div>
        <div class="space-y-1.5">
          <label class="metadata-label">النوع الفرعي للضريبة</label>
          <input
            v-model.trim="form.etaTaxSubtype"
            type="text"
            class="form-input-v3 font-mono"
            placeholder="الكود الفرعي الرسمي"
          />
        </div>
        <div class="space-y-1.5">
          <label class="metadata-label">نسبة ضريبة الصنف (اختياري)</label>
          <input
            v-model.number="form.etaTaxRate"
            type="number"
            min="0"
            max="100"
            step="0.0001"
            class="form-input-v3 font-mono"
          />
        </div>
        <p class="text-[10px] leading-relaxed text-cyan-900 md:col-span-2">
          أدخل الأكواد المعتمدة للممول من ETA. الحقول لا تعني أن المنتج أو الضريبة أصبحا مسجلين لدى
          المصلحة؛ تحقق من قائمة الأكواد الرسمية قبل الإرسال.
        </p>
      </div>
    </section>

    <section class="space-y-2">
      <label class="metadata-label uppercase tracking-widest">ملاحظات إضافية (اختياري)</label>
      <textarea
        v-model="form.description"
        class="w-full rounded-xl border border-slate-200 p-4 text-xs font-medium bg-slate-50 focus:bg-white transition-all outline-none focus:border-blue-500"
        rows="3"
        placeholder="تفاصيل إضافية للمرجعية..."
      ></textarea>
    </section>
  </form>
</template>

<script setup>
import { ref, watch, computed, onMounted } from 'vue'
import { useAuthStore } from '@/stores/auth/authStore'
import productsService from '@/services/products'
import catalogService from '@/services/catalog'
import { useToast } from '@/composables/useToast'
import { useCompanyCurrency } from '@/composables/useCompanyCurrency'
import logger from '@/utils/services/logger'
import LoadingButton from '@/components/ui/LoadingButton.vue'

const props = defineProps({
  productData: { type: Object, default: null },
  categories: { type: Array, required: true },
  branchId: { type: Number, default: null },
  branches: { type: Array, default: () => [] },
})

const emit = defineEmits(['close', 'success', 'category-added'])
const { showToast } = useToast()
const { currencySymbol, fetchSettings } = useCompanyCurrency()
const authStore = useAuthStore()
const canViewPurchasePrice = computed(
  () =>
    authStore.isSuperAdmin ||
    authStore.user?.permissions?.includes('product.purchase_price.view') === true,
)
const pricingFields = computed(() =>
  [
    {
      id: 'purchase_price',
      label: 'سعر الشراء',
      model: 'purchasePrice',
      color: 'text-slate-700',
      err: 'purchasePrice',
      step: '0.01',
      suffix: currencySymbol.value,
    },
    {
      id: 'sale_price',
      label: 'سعر البيع الافتراضي',
      model: 'salePrice',
      color: 'text-blue-600',
      err: 'salePrice',
      step: '0.01',
      suffix: currencySymbol.value,
    },
    {
      id: 'min_sale_price',
      label: 'أقل سعر مسموح',
      model: 'minSalePrice',
      color: 'text-amber-600',
      err: 'minSalePrice',
      step: '0.01',
      suffix: currencySymbol.value,
    },
    {
      id: 'fixed_discount_percentage',
      label: 'أقصى خصم مسموح (%)',
      model: 'fixedDiscountPercentage',
      color: 'text-rose-600',
      err: 'fixedDiscountPercentage',
      step: '0.01',
      suffix: '%',
    },
  ].filter((field) => field.id !== 'purchase_price' || canViewPurchasePrice.value),
)

const form = ref({})
const isSaving = ref(false)
const expiryDateRef = ref(null)
const errors = ref({})
const units = ref([])
const newCategoryName = ref('')
const isAddingCategory = ref(false)
const enableOpeningBalance = ref(false)
const branchAssignmentType = ref(props.branchId ? 'current' : 'selected')
const selectedBranches = ref([])
const initialQuantity = ref(0)
const initialUnitCost = ref(0)

const formatPriceEn = (v) => new Intl.NumberFormat('en-US', { minimumFractionDigits: 2 }).format(v)

watch(
  () => props.productData,
  (newData) => {
    form.value = newData
      ? {
          id: newData.id || null,
          name: newData.name || '',
          productCode: newData.productCode || '',
          barcode: newData.barcode || '',
          description: newData.description || '',
          categoryId: newData.categoryId || null,
          categoryName: newData.categoryName || '',
          purchasePrice: newData.purchasePrice || 0,
          salePrice: newData.salePrice || 0,
          minSalePrice: newData.minSalePrice || 0,
          fixedDiscountPercentage: newData.fixedDiscountPercentage || 0,
          quantity: newData.currentQuantity || newData.quantity || 0,
          currentQuantity: newData.currentQuantity || 0,
          unitId: newData.unitId || null,
          unitName: newData.unitName || '',
          minQuantity: newData.minQuantity || 0,
          maxQuantity: newData.maxQuantity || 0,
          productType: newData.productType || 'stock',
          active: newData.active ?? 1,
          hasExpiryDate: !!(newData.hasExpiryDate ?? newData.configuration?.hasExpiryDate),
          hasBatchNumber: !!(newData.hasBatchNumber ?? newData.configuration?.hasBatchNumber),
          hasSerialNumber: !!(newData.hasSerialNumber ?? newData.configuration?.hasSerialNumber),
          expiryDate: newData.expiryDate || '',
          batchNumber: newData.batchNumber || '',
          serialNumber: newData.serialNumber || '',
          etaItemType: newData.eta?.item_type || newData.eta_item_type || '',
          etaItemCode: newData.eta?.item_code || newData.eta_item_code || '',
          etaUnitType: newData.eta?.unit_type || newData.eta_unit_type || '',
          etaTaxType: newData.eta?.tax_type || newData.eta_tax_type || '',
          etaTaxSubtype: newData.eta?.tax_subtype || newData.eta_tax_subtype || '',
          etaTaxRate: newData.eta?.tax_rate ?? newData.eta_tax_rate ?? '',
        }
      : {
          id: null,
          name: '',
          productCode: '',
          barcode: '',
          description: '',
          categoryId: null,
          categoryName: '',
          quantity: '',
          currentQuantity: 0,
          purchasePrice: '',
          salePrice: '',
          minSalePrice: '',
          minQuantity: '',
          hasExpiryDate: false,
          expiryDate: '',
          hasBatchNumber: false,
          batchNumber: '',
          hasSerialNumber: false,
          serialNumber: '',
          unitId: null,
          unitName: '',
          productType: 'stock',
          active: 1,
          fixedDiscountPercentage: 0,
          maxQuantity: 0,
          etaItemType: '',
          etaItemCode: '',
          etaUnitType: '',
          etaTaxType: '',
          etaTaxSubtype: '',
          etaTaxRate: '',
        }
    errors.value = {}
  },
  { immediate: true },
)

const isEditMode = computed(() => !!props.productData)

const fetchUnits = async () => {
  try {
    const response = await catalogService.getUnits()
    units.value = response.data.data
  } catch (error) {
    showToast('فشل في جلب الوحدات', 'error')
  }
}

onMounted(() => {
  fetchUnits()
  fetchSettings()
})

const addNewCategory = async () => {
  if (!newCategoryName.value.trim()) {
    showToast('يرجى إدخال اسم التصنيف.', 'error')
    return
  }
  const targetBranchId = props.branchId ?? props.branches?.[0]?.id ?? null
  if (!targetBranchId) {
    showToast('الرجاء اختيار فرع أولاً قبل إضافة تصنيف.', 'warning')
    return
  }
  isAddingCategory.value = true
  try {
    await catalogService.createCategory({ name: newCategoryName.value, branchId: targetBranchId })
    showToast(`تم إضافة التصنيف بنجاح!`, 'success')
    newCategoryName.value = ''
    emit('category-added')
  } catch (error) {
    const errMsg = error.response?.data?.message || 'فشل في إضافة التصنيف'
    showToast(errMsg, 'error')
  } finally {
    isAddingCategory.value = false
  }
}

const validateForm = () => {
  errors.value = {}
  if (!form.value.name) errors.value.name = 'اسم المنتج مطلوب.'
  if (!form.value.salePrice || isNaN(form.value.salePrice))
    errors.value.salePrice = 'سعر البيع مطلوب.'
  if (canViewPurchasePrice.value && (!form.value.purchasePrice || isNaN(form.value.purchasePrice)))
    errors.value.purchasePrice = 'سعر الشراء مطلوب.'
  if (!form.value.unitId) errors.value.unitId = 'الوحدة مطلوبة.'
  return Object.keys(errors.value).length === 0
}

const handleSubmit = async () => {
  if (!validateForm()) return
  const isStockProduct = form.value.productType === 'stock'
  if (
    !isEditMode.value &&
    branchAssignmentType.value === 'selected' &&
    selectedBranches.value.length === 0
  ) {
    showToast('يرجى اختيار فرع واحد على الأقل', 'error')
    return
  }
  if (!isEditMode.value && isStockProduct && enableOpeningBalance.value) {
    if (!initialQuantity.value || initialQuantity.value <= 0) {
      showToast('يرجى إدخال الكمية الافتتاحية', 'error')
      return
    }
    if (!initialUnitCost.value || initialUnitCost.value <= 0) {
      showToast('يرجى إدخال سعر التكلفة', 'error')
      return
    }
  }
  isSaving.value = true
  try {
    const payload = { ...form.value }
    if (!canViewPurchasePrice.value) delete payload.purchasePrice
    if (payload.expiryDate) {
      payload.defaultExpiryDate = payload.expiryDate
      delete payload.expiryDate
    }
    if (payload.batchNumber) {
      payload.defaultBatchNumber = payload.batchNumber
      delete payload.batchNumber
    }
    const initialSerials =
      form.value.hasSerialNumber && !isEditMode.value && enableOpeningBalance.value
        ? form.value.serialNumber
            .split(/\r?\n/)
            .map((value) => value.trim())
            .filter(Boolean)
        : []
    if (payload.serialNumber) {
      payload.defaultSerialNumber = initialSerials[0] || payload.serialNumber.trim()
      delete payload.serialNumber
    }

    if (!isEditMode.value) {
      let targetBranchIds = []
      if (isStockProduct) {
        if (enableOpeningBalance.value) {
          if (branchAssignmentType.value === 'current')
            targetBranchIds = props.branchId ? [props.branchId] : props.branches.map((b) => b.id)
          else if (branchAssignmentType.value === 'all')
            targetBranchIds = props.branches.map((b) => b.id)
          else if (branchAssignmentType.value === 'selected')
            targetBranchIds = selectedBranches.value
        } else {
          if (branchAssignmentType.value === 'all' || !props.branchId)
            targetBranchIds = props.branches.map((b) => b.id)
          else if (branchAssignmentType.value === 'selected')
            targetBranchIds =
              selectedBranches.value.length > 0 ? selectedBranches.value : [props.branchId]
          else targetBranchIds = props.branchId ? [props.branchId] : props.branches.map((b) => b.id)
        }
      }

      if (
        enableOpeningBalance.value &&
        form.value.hasBatchNumber &&
        !form.value.batchNumber?.trim()
      ) {
        showToast('أدخل رقم الدفعة للرصيد الافتتاحي.', 'error')
        return
      }
      if (enableOpeningBalance.value && form.value.hasExpiryDate && !form.value.expiryDate) {
        showToast('أدخل تاريخ الصلاحية للرصيد الافتتاحي.', 'error')
        return
      }
      if (enableOpeningBalance.value && form.value.hasSerialNumber) {
        if (
          !Number.isInteger(Number(initialQuantity.value)) ||
          initialSerials.length !== Number(initialQuantity.value)
        ) {
          showToast('يجب إدخال رقم تسلسلي مستقل لكل وحدة في الكمية الافتتاحية.', 'error')
          return
        }
        if (new Set(initialSerials).size !== initialSerials.length) {
          showToast('توجد أرقام تسلسلية مكررة؛ أدخل رقمًا فريدًا لكل وحدة.', 'error')
          return
        }
        if (targetBranchIds.length !== 1) {
          showToast('يجب تحديد فرع واحد فقط عند إدخال أرقام تسلسلية للرصيد الافتتاحي.', 'error')
          return
        }
      }

      payload.branchAssignments = {
        branchIds: targetBranchIds,
        initialQuantity: isStockProduct && enableOpeningBalance.value ? initialQuantity.value : 0,
        initialUnitCost: isStockProduct && enableOpeningBalance.value ? initialUnitCost.value : 0,
        serialNumbers: initialSerials,
      }
    }

    if (isEditMode.value) {
      await productsService.update(props.productData.id, payload)
      showToast('تم التحديث بنجاح!', 'success')
    } else {
      const response = await productsService.create(payload)
      const activation = response.data?.data?.branchActivation || []
      const setupRequired = activation.filter((branch) => branch.status === 'setup_required')
      if (setupRequired.length) {
        const branchNames = setupRequired.map((branch) => branch.branchName).join('، ')
        showToast(
          `تم إنشاء المنتج، لكن تعذر ربط حساباته في: ${branchNames}. أكمل التفعيل المحاسبي قبل تسجيل الحركات.`,
          'warning',
        )
      } else if (activation.some((branch) => branch.status === 'active')) {
        showToast('تمت إضافة المنتج وربط حساباته بالفروع المختارة بنجاح.', 'success')
      } else {
        showToast('تمت إضافة المنتج بنجاح.', 'success')
      }
    }
    emit('success')
  } catch (error) {
    logger.error('[ProductForm] Error saving product', {
      message: error?.message,
      status: error?.response?.status,
    })
    if (error.response?.status === 409) {
      errors.value.productCode = 'كود SKU مكرر.'
      showToast('كود مكرر', 'error')
    } else {
      const errorMsg = error.response?.data?.message || 'فشل في الحفظ'
      showToast(errorMsg, 'error')
    }
  } finally {
    isSaving.value = false
  }
}

defineExpose({ handleSubmit, isSaving })
</script>

<style scoped>
.metadata-label {
  @apply block text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1.5 px-1;
}
.form-input-v3 {
  @apply h-10 w-full bg-white border border-slate-200 rounded-md px-3 text-xs font-medium focus:ring-4 focus:ring-blue-500/5 focus:border-blue-500 outline-none transition-all;
}
.custom-scroll::-webkit-scrollbar {
  width: 5px;
}
.animate-modalIn {
  animation: modalIn 0.2s cubic-bezier(0.16, 1, 0.3, 1);
}
.slide-down-enter-active {
  transition: all 0.2s ease-out;
}
.slide-down-enter-from {
  opacity: 0;
  transform: translateY(-10px);
}
</style>
