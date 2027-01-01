<template>
  <BaseModal :show="show" @close="$emit('close')" :maxWidth="maxWidth" variant="standard">
    <template #header>
      <ModalHeading :title="title" :description="subtitle" :icon="icon" />
    </template>

    <slot />

    <template v-if="$slots.footer" #footer>
      <slot name="footer" />
    </template>
  </BaseModal>
</template>

<script setup>
import BaseModal from '@/components/BaseModal.vue'
import ModalHeading from '@/components/ModalHeading.vue'

defineProps({
  show: { type: Boolean, default: false },
  title: { type: String, required: true },
  subtitle: { type: String, default: '' },
  icon: { type: String, default: 'fas fa-file-invoice' },
  maxWidth: { type: String, default: '6xl' },
})

defineEmits(['close'])
</script>
