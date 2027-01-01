<template>
  <div
    class="fixed inset-0 z-[120] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
    @click.self="closeModal"
  >
    <div
      class="bg-white rounded-[2.5rem] shadow-2xl w-full max-w-lg overflow-hidden animate-modalIn border border-white flex flex-col text-right"
      dir="rtl"
      @click.stop
    >
      <div
        class="px-8 py-6 border-b border-slate-50 bg-slate-50/50 flex items-center justify-between shrink-0"
      >
        <ModalHeading
          title="نقل مخزون بين الفروع"
          description="حدد الفرع المستلم والكمية المراد تحويلها."
          icon="fas fa-exchange-alt"
        />
        <button
          @click="closeModal"
          class="w-10 h-10 rounded-xl flex items-center justify-center text-slate-400 hover:bg-rose-50 hover:text-rose-500 transition-all"
        >
          <i class="fas fa-times text-xl"></i>
        </button>
      </div>

      <form @submit.prevent="handleSubmit" class="p-8 space-y-6">
        <div
          class="bg-slate-900 p-6 rounded-[2rem] text-white shadow-xl relative overflow-hidden group border border-slate-800"
        >
          <div
            class="absolute top-0 right-0 w-24 h-24 bg-white/5 rounded-full translate-x-8 -translate-y-8 group-hover:scale-110 transition-transform"
          ></div>
          <div class="relative z-10 flex items-center gap-4">
            <div
              class="w-10 h-10 bg-white/10 rounded-xl flex items-center justify-center text-blue-400 shadow-inner"
            >
              <i class="fas fa-box"></i>
            </div>
            <div>
              <p class="text-[9px] font-black text-blue-400 uppercase tracking-widest mb-1">
                الصنف المراد نقله
              </p>
              <h4 class="text-base font-black leading-tight">
                {{ product.productName || product.name }}
              </h4>
            </div>
          </div>
          <div class="mt-6 pt-4 border-t border-white/5 flex justify-between items-center">
            <span class="text-[10px] font-black text-white/30 uppercase tracking-widest"
              >الرصيد المتاح حالياً</span
            >
            <span
              class="px-3 py-1 bg-white/10 rounded-lg text-xs font-black text-blue-400 font-mono"
              >{{ product.quantity }} قطعة</span
            >
          </div>
        </div>

        <div class="space-y-2 group">
          <label for="destination-branch" class="modal-label"
            >الفرع الهدف (الوجهة) <span class="text-rose-500">*</span></label
          >
          <div class="relative">
            <select
              id="destination-branch"
              v-model="destinationbranchId"
              class="form-select-modern font-bold"
              style="padding-right: 2rem"
              required
            >
              <option :value="null" disabled>-- اختر مستودع الوجهة --</option>
              <option v-for="wh in destinationbranchs" :key="wh.id" :value="wh.id">
                {{ wh.name }}
              </option>
            </select>
            <i
              class="fas fa-map-location-dot absolute right-4 top-1/2 -translate-y-1/2 text-slate-300 group-focus-within:text-blue-500 transition-colors"
            ></i>
          </div>
          <p
            v-if="serverErrors.destinationBranchId"
            class="text-[10px] text-rose-500 font-bold px-1"
          >
            {{ serverErrors.destinationBranchId[0] }}
          </p>
        </div>

        <div class="space-y-2 group">
          <label for="quantity" class="modal-label"
            >الكمية المراد نقلها <span class="text-rose-500">*</span></label
          >
          <div class="relative">
            <input
              v-if="!product.hasSerialNumber"
              type="number"
              id="quantity"
              v-model.number="quantity"
              class="w-full h-14 rounded-2xl border-slate-100 bg-slate-50 text-3xl font-black text-center text-slate-800 focus:bg-white focus:ring-4 focus:ring-blue-50 transition-all outline-none border"
              min="1"
              :max="product.quantity"
              required
            />
            <div
              v-else
              class="w-full min-h-14 rounded-2xl border border-slate-100 bg-slate-50 px-4 py-4 text-center text-lg font-black text-slate-800"
            >
              {{ selectedSerials.length }} وحدة محددة
            </div>
            <i
              class="fas fa-truck-moving absolute right-5 top-1/2 -translate-y-1/2 text-slate-200 group-focus-within:text-blue-500 text-lg transition-all"
            ></i>
            <span
              class="absolute left-5 top-1/2 -translate-y-1/2 text-[10px] font-black text-slate-300 uppercase tracking-widest"
              >قطعة</span
            >
          </div>
          <p v-if="serverErrors.quantity" class="text-[10px] text-rose-500 font-bold px-1">
            {{ serverErrors.quantity[0] }}
          </p>
        </div>

        <div v-if="product.hasSerialNumber" class="space-y-2">
          <label for="transfer-serials" class="modal-label"
            >السيريالات المراد نقلها <span class="text-rose-500">*</span></label
          >
          <select
            id="transfer-serials"
            v-model="selectedSerials"
            multiple
            :size="Math.min(Math.max(availableSerials.length, 3), 6)"
            class="form-select-modern h-auto min-h-24 py-3 font-mono text-xs"
            required
          >
            <option
              v-for="serial in availableSerials"
              :key="serialValue(serial)"
              :value="serialValue(serial)"
            >
              {{ serialValue(serial) }}
            </option>
          </select>
          <p class="text-[10px] text-slate-500">استخدم Ctrl أو Cmd لتحديد أكثر من سيريال.</p>
        </div>

        <div v-else-if="product.hasBatchNumber || product.hasExpiryDate" class="space-y-2">
          <label for="transfer-lot" class="modal-label"
            >الدفعة / الصلاحية <span class="text-rose-500">*</span></label
          >
          <select
            id="transfer-lot"
            v-model="selectedBatchKey"
            class="form-select-modern font-bold"
            required
            @change="onBatchChange"
          >
            <option value="" disabled>-- اختر الدفعة المتاحة --</option>
            <option
              v-for="batch in availableBatches"
              :key="batchKey(batch)"
              :value="batchKey(batch)"
            >
              {{ batch.batchNumber || batch.batch_number || 'بدون رقم دفعة' }}
              {{
                batch.expiryDate || batch.expiry_date
                  ? ` - ${batch.expiryDate || batch.expiry_date}`
                  : ''
              }}
              ({{ batch.quantity }})
            </option>
          </select>
        </div>

        <div class="p-4 bg-blue-50 rounded-2xl border border-blue-100 flex items-start gap-3">
          <i class="fas fa-info-circle text-blue-500 mt-0.5"></i>
          <p class="text-[11px] text-blue-700 font-bold leading-relaxed">
            عند تأكيد النقل، سيتم خصم الكمية من الفرع الحالي وإضافتها إلى المستودع المحدد، مع تسجيل
            حركة النقل في النظام.
          </p>
        </div>
      </form>

      <div class="px-8 py-6 bg-slate-50 border-t border-slate-100 flex justify-end gap-3 shrink-0">
        <button
          type="button"
          @click="closeModal"
          class="px-6 py-3 rounded-xl border-2 border-slate-100 font-black text-slate-400 hover:bg-white transition-all text-xs uppercase tracking-widest"
        >
          إلغاء
        </button>
        <LoadingButton
          text="تأكيد عملية النقل"
          :isLoading="isLoading"
          loadingText="جاري التأكيد..."
          variant="primary"
          @click="handleSubmit"
          class="px-10 py-3"
        />
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import inventoryService from '@/services/inventory'
import { useToast } from '@/composables/useToast'
import LoadingButton from '@/components/ui/LoadingButton.vue'
import { useBranchStore } from '@/stores/branch/branchStore'
import ModalHeading from '@/components/ModalHeading.vue'

const props = defineProps({
  product: { type: Object, required: true },
  sourcebranchId: { type: [String, Number], required: true },
})

const emit = defineEmits(['close', 'success'])
const { showToast } = useToast()
const branchStore = useBranchStore()

const allbranchs = computed(() => branchStore.branches)
const destinationbranchId = ref(null)
const quantity = ref(1)
const selectedSerials = ref([])
const availableSerials = ref([])
const availableBatches = ref([])
const selectedBatchKey = ref('')
const isLoading = ref(false)
const serverErrors = ref({})

const destinationbranchs = computed(() => {
  // Filter out the source branch from the list of possible destinations
  return allbranchs.value.filter((w) => w.id != props.sourcebranchId)
})

const serialValue = (serial) =>
  typeof serial === 'string' ? serial : serial.serialNumber || serial.serial_number || ''

const batchKey = (batch) =>
  `${batch.batchNumber || batch.batch_number || ''}|${batch.expiryDate || batch.expiry_date || ''}`

const selectedBatch = computed(
  () => availableBatches.value.find((batch) => batchKey(batch) === selectedBatchKey.value) || null,
)

const loadTrackingOptions = async () => {
  if (
    !props.product.hasBatchNumber &&
    !props.product.hasExpiryDate &&
    !props.product.hasSerialNumber
  )
    return
  try {
    const response = await inventoryService.getProductBatches(
      props.product.id,
      props.sourcebranchId,
    )
    const data = response?.data?.data || {}
    availableBatches.value = data.batches || []
    availableSerials.value = data.serials || []
  } catch (error) {
    showToast('فشل في تحميل الدفعات والسيريالات المتاحة للنقل.', 'error')
  }
}

const onBatchChange = () => {
  const maxQuantity = Number(selectedBatch.value?.quantity || 0)
  if (maxQuantity && quantity.value > maxQuantity) quantity.value = maxQuantity
}

const fetchbranchs = async () => {
  try {
    await branchStore.fetchBranches()
  } catch (error) {
    showToast('فشل في تحميل قائمة الفروع.', 'error')
  }
}

const handleSubmit = async () => {
  const transferQuantity = props.product.hasSerialNumber
    ? selectedSerials.value.length
    : Number(quantity.value)
  if (!destinationbranchId.value) {
    showToast('يرجى اختيار الفرع الهدف.', 'warning')
    return
  }
  if (transferQuantity <= 0) {
    showToast('يجب أن تكون الكمية أكبر من صفر.', 'warning')
    return
  }
  if (transferQuantity > props.product.quantity) {
    showToast('الكمية المطلوبة أكبر من الكمية المتاحة في المخزون.', 'warning')
    return
  }
  if (props.product.hasSerialNumber && selectedSerials.value.length !== transferQuantity) {
    showToast('حدد سيريالًا مستقلًا لكل وحدة تريد نقلها.', 'warning')
    return
  }
  if (
    !props.product.hasSerialNumber &&
    (props.product.hasBatchNumber || props.product.hasExpiryDate)
  ) {
    if (!selectedBatch.value) {
      showToast('اختر الدفعة أو الصلاحية المراد نقلها.', 'warning')
      return
    }
    if (transferQuantity > Number(selectedBatch.value.quantity || 0)) {
      showToast('الكمية المطلوبة أكبر من المتاح في الدفعة المحددة.', 'warning')
      return
    }
  }

  isLoading.value = true
  serverErrors.value = {}

  const payload = {
    product_id: props.product.id,
    from_branch: props.sourcebranchId,
    to_branch: destinationbranchId.value,
    quantity: transferQuantity,
    serials: props.product.hasSerialNumber ? selectedSerials.value : undefined,
    batchNumber: selectedBatch.value?.batchNumber || selectedBatch.value?.batch_number || null,
    expiryDate: selectedBatch.value?.expiryDate || selectedBatch.value?.expiry_date || null,
    notes: '',
  }

  try {
    const response = await inventoryService.transferStock(props.sourcebranchId, payload)

    if (response.data.status === 'success') {
      showToast('تم إنشاء طلب النقل بنجاح!', 'success')
      emit('success')
    } else {
      throw new Error(response.data.message || 'An unknown error occurred.')
    }
  } catch (error) {
    const errorMessage = error.response?.data?.message || 'فشل في عملية النقل.'
    showToast(errorMessage, 'error')
    if (error.response?.data?.errors) {
      serverErrors.value = error.response.data.errors
    }
  } finally {
    isLoading.value = false
  }
}

const closeModal = () => {
  emit('close')
}

// Lifecycle
onMounted(() => {
  fetchbranchs()
  loadTrackingOptions()
})
</script>

<style scoped>
/* Modern UI Components */
.modal-label {
  @apply block text-[11px] font-black text-slate-400 uppercase tracking-widest mb-1.5 px-1;
}
.form-input-modern,
.form-select-modern {
  @apply w-full h-12 bg-white border border-slate-200 rounded-2xl px-4 outline-none transition-all duration-300 focus:border-blue-500 focus:ring-4 focus:ring-blue-50 shadow-sm appearance-none;
}

/* Modal & Transitions */
.modal-overlay {
  @apply fixed inset-0 z-[100] bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4;
}
.animate-modalIn {
  animation: modalIn 0.3s cubic-bezier(0.16, 1, 0.3, 1);
}
@keyframes modalIn {
  from {
    opacity: 0;
    transform: scale(0.95) translateY(20px);
  }
  to {
    opacity: 1;
    transform: scale(1) translateY(0);
  }
}

/* Scrollbar */

.animate-fadeIn {
  animation: fadeInRise 0.4s ease-out;
}
</style>
