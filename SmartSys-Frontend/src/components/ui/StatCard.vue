<script setup>
// Shared KPI/stat card. Reproduces the existing in-view markup exactly so
// views can be migrated without visual change. Props cover the per-view
// variations found across the app (icon format, icon shadow, value color/size).
defineProps({
  label: { type: String, required: true },
  value: { type: [String, Number], default: '' },
  // Icon class. If `iconIsFullClass` is false (default), `fas` is prefixed,
  // so pass only the glyph class e.g. "fa-box". If true, pass the full class
  // e.g. "fas fa-users" (used by Customers/Suppliers via a computed).
  icon: { type: String, required: true },
  iconIsFullClass: { type: Boolean, default: false },
  // Icon box colors.
  color: { type: String, default: 'text-red-500' },
  bg: { type: String, default: 'bg-gray-50' },
  // Icon box shadow: 'inner' | 'sm' | 'none'.
  iconShadow: { type: String, default: 'inner' },
  // Value text size.
  valueSize: { type: String, default: '2xl' },
  // Value color class (gray-900 default; some views use slate-900).
  valueColor: { type: String, default: 'text-gray-900' },
  // Whether the value uses the monospace font.
  mono: { type: Boolean, default: true },
  // Whether the card itself has a shadow.
  shadow: { type: Boolean, default: false }
})

const iconClass = (props) => (props.iconIsFullClass ? props.icon : `fas ${props.icon}`)
const shadowClass = (s) => (s === 'inner' ? 'shadow-inner' : s === 'sm' ? 'shadow-sm' : '')
// Literal class strings so Tailwind's scanner detects them (not purged).
const valueSizeClass = (s) => (s === 'xl' ? 'text-xl' : 'text-2xl')
</script>

<template>
  <div
    class="bg-white rounded-2xl p-6 border border-gray-100"
    :class="shadow ? 'shadow-sm' : ''"
  >
    <div class="flex justify-between items-start">
      <div class="flex-1">
        <p class="text-sm font-bold text-gray-500">{{ label }}</p>
        <p
          class="mt-2 font-black truncate"
          :class="[valueSizeClass(valueSize), valueColor, mono ? 'font-mono' : '']"
        >
          {{ value }}
        </p>
      </div>
      <div
        class="w-14 h-14 rounded-2xl flex items-center justify-center shrink-0"
        :class="[bg, color, shadowClass(iconShadow)]"
      >
        <i :class="iconClass({ icon, iconIsFullClass })" class="text-2xl"></i>
      </div>
    </div>
  </div>
</template>
