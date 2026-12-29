<script setup>
// Shared KPI card — EXACT replica of the dominant "Design B" markup used
// across ~24 views (p-5 rounded-xl, w-10 h-10 rounded-lg icon, text-xl value).
// Rendering is byte-identical to the inline markup it replaces, so migrating
// a view to this component produces NO visual change. Props cover the per-view
// variations (card shadow, mono value, icon shadow).
defineProps({
  label: { type: String, default: '' },
  value: { type: [String, Number], default: '' },
  // Icon glyph only (e.g. "fa-users"); "fas" is prefixed here.
  icon: { type: String, default: '' },
  bg: { type: String, default: 'bg-slate-50' },
  color: { type: String, default: 'text-slate-500' },
  // Card-level shadow-sm (most views have it).
  cardShadow: { type: Boolean, default: true },
  // Value uses font-mono.
  mono: { type: Boolean, default: false },
  // When mono, also apply tracking-tighter (some views use font-mono only).
  tracking: { type: Boolean, default: true },
  // Icon box uses shadow-inner.
  iconShadow: { type: Boolean, default: false }
})
</script>

<template>
  <div
    class="bg-white border border-slate-200 p-5 rounded-xl flex items-center justify-between group hover:border-slate-300 transition-all"
    :class="cardShadow ? 'shadow-sm' : ''"
  >
    <div>
      <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">{{ label }}</p>
      <p
        class="text-xl font-bold text-slate-900"
        :class="mono ? (tracking ? 'font-mono tracking-tighter' : 'font-mono') : ''"
      >
        {{ value }}
      </p>
    </div>
    <div
      class="w-10 h-10 rounded-lg flex items-center justify-center text-sm opacity-80 group-hover:opacity-100 transition-opacity"
      :class="[bg, color, iconShadow ? 'shadow-inner' : '']"
    >
      <i class="fas" :class="icon"></i>
    </div>
  </div>
</template>
