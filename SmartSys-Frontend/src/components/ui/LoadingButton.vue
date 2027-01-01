<template>
  <button
    :type="type"
    :disabled="disabled || isLoading"
    :aria-busy="isLoading || undefined"
    class="loading-button inline-flex items-center justify-center gap-2 border-none cursor-pointer transition-all whitespace-nowrap font-bold uppercase"
    :class="[`loading-button--${variant}`, { 'loading-button--loading': isLoading }]"
    v-bind="$attrs"
  >
    <span v-if="isLoading" class="loading-button__spinner" aria-hidden="true"></span>

    <span v-if="!isLoading || showTextDuringLoad" class="loading-button__text">
      <i v-if="icon && !isLoading" :class="icon" class="loading-button__icon text-[10px]"></i>
      {{ isLoading ? loadingText : text }}
    </span>
  </button>
</template>

<script setup>
defineOptions({ inheritAttrs: false })

defineProps({
  type: {
    type: String,
    default: 'button',
    validator: (value) => ['button', 'submit', 'reset'].includes(value),
  },
  text: {
    type: String,
    required: true,
  },
  disabled: {
    type: Boolean,
    default: false,
  },
  isLoading: {
    type: Boolean,
    default: false,
  },
  loadingText: {
    type: String,
    default: 'جاري...',
  },
  icon: {
    type: String,
    default: null, // e.g., 'fas fa-save'
  },
  variant: {
    type: String,
    default: 'primary', // primary, secondary, success, indigo, warning, danger
    validator: (v) =>
      ['primary', 'secondary', 'success', 'indigo', 'warning', 'danger'].includes(v),
  },
  showTextDuringLoad: {
    type: Boolean,
    default: true,
  },
})
</script>

<style scoped>
.loading-button {
  position: relative;
  border-radius: 0.75rem;
  font-size: 0.875rem;
  letter-spacing: 0;
  text-transform: none;
}

/* ═══════════════════════════════════════════════════════════ */
/* VARIANTS */
/* ═══════════════════════════════════════════════════════════ */

.loading-button--primary {
  background-color: var(--app-brand, #2563eb);
  color: #fff;
  box-shadow: 0 1px 2px rgba(37, 99, 235, 0.12);
}

.loading-button--primary:hover:not(:disabled) {
  background-color: var(--app-brand-hover, #1d4ed8);
  box-shadow: 0 4px 10px rgba(37, 99, 235, 0.18);
}

.loading-button:active:not(:disabled) {
  transform: translateY(1px);
}

.loading-button--secondary {
  background-color: #f3f4f6;
  color: #374151;
  border: 1px solid #d1d5db;
}

.loading-button--secondary:hover:not(:disabled) {
  background-color: #e5e7eb;
  border-color: #9ca3af;
}

.loading-button--success {
  background-color: #059669;
  color: #fff;
  box-shadow: 0 4px 6px -1px rgba(5, 150, 105, 0.2);
}

.loading-button--success:hover:not(:disabled) {
  background-color: #047857;
}

.loading-button--indigo {
  background-color: #4f46e5;
  color: #fff;
  box-shadow: 0 4px 6px -1px rgba(79, 70, 229, 0.2);
}

.loading-button--indigo:hover:not(:disabled) {
  background-color: #4338ca;
}

.loading-button--warning {
  background-color: #d97706;
  color: #fff;
  box-shadow: 0 4px 6px -1px rgba(217, 119, 6, 0.2);
}

.loading-button--warning:hover:not(:disabled) {
  background-color: #b45309;
}

.loading-button--danger {
  background-color: #ef4444;
  color: #fff;
}

.loading-button--danger:hover:not(:disabled) {
  background-color: #dc2626;
}

/* ═══════════════════════════════════════════════════════════ */
/* DISABLED STATE */
/* ═══════════════════════════════════════════════════════════ */

.loading-button:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.loading-button:focus-visible {
  outline: 2px solid #3b82f6;
  outline-offset: 2px;
}

/* ═══════════════════════════════════════════════════════════ */
/* LOADING STATE */
/* ═══════════════════════════════════════════════════════════ */

.loading-button--loading {
  pointer-events: none;
}

.loading-button__spinner {
  width: 0.875rem;
  height: 0.875rem;
  flex: 0 0 auto;
  border: 2px solid currentColor;
  border-inline-start-color: transparent;
  border-radius: 50%;
  animation: loading-button-spin 0.75s linear infinite;
}

.loading-button__text {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  font-size: inherit;
}

.loading-button__icon {
  font-size: 0.625rem;
}

@keyframes loading-button-spin {
  to {
    transform: rotate(360deg);
  }
}

@media (prefers-reduced-motion: reduce) {
  .loading-button__spinner {
    animation: none;
  }
}
</style>
