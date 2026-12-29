<template>
  <div :class="['bg-white border border-slate-200 p-5 rounded-xl flex items-center justify-between group hover:border-slate-300 transition-all', shadow ? 'shadow-sm' : '']">
    <div class="min-w-0">
      <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1 truncate">{{ label }}</p>
      <p :class="['font-bold text-slate-900 tracking-tighter', mono ? 'font-mono' : '', valueSizeClass]">{{ value }}</p>
    </div>
    <div
      :class="[bg, color, 'w-10 h-10 rounded-lg flex items-center justify-center text-sm opacity-80 group-hover:opacity-100 transition-opacity shrink-0']"
    >
      <i :class="['fas', icon]" aria-hidden="true"></i>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  label: { type: String, required: true },
  value: { type: [String, Number], default: '' },
  icon: { type: String, default: 'fa-circle' },
  /** Text color class for the icon badge (e.g. 'text-blue-600'). */
  color: { type: String, default: 'text-blue-600' },
  /** Background color class for the icon badge (e.g. 'bg-blue-50'). */
  bg: { type: String, default: 'bg-blue-50' },
  /** Value font size: '2xl' (default) or 'xl' for denser layouts. */
  valueSize: { type: String, default: '2xl' },
  /** Use a monospace font for the value (matches most existing cards). */
  mono: { type: Boolean, default: true },
  /** Add the subtle shadow-sm used by some pages. */
  shadow: { type: Boolean, default: false }
})

const valueSizeClass = computed(() => (props.valueSize === 'xl' ? 'text-xl' : 'text-2xl'))
</script>
