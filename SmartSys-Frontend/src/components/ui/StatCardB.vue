<script setup>
// Shared KPI card — EXACT replica of the dominant "Design B" markup used
// across ~24 views (p-5 rounded-xl, w-10 h-10 rounded-lg icon, text-xl value).
// Rendering is byte-identical to the inline markup it replaces, so migrating
// a view to this component produces NO visual change. Props cover the per-view
// variations (card shadow, mono value, icon shadow, and a few extended ones:
// value color/size, icon size, card padding, leading-none).
//
// Backwards compatible: every extended prop defaults to the value the original
// Design B markup used, so existing usages render exactly as before.
defineProps({
  label: { type: String, default: '' },
  value: { type: [String, Number], default: '' },
  // Icon glyph only (e.g. "fa-users"); "fas" is prefixed here.
  icon: { type: String, default: '' },
  bg: { type: String, default: 'bg-slate-50' },
  color: { type: String, default: 'text-slate-500' },
  // Value color (defaults to the original slate-900).
  valueColor: { type: String, default: 'text-slate-900' },
  // Optional extra value-color class (e.g. a conditional emerald/rose).
  valueColorClass: { type: String, default: '' },
  // Value font size: 'xl' (default) | '2xl'.
  valueSize: { type: String, default: 'xl' },
  // Card padding: 'p-5' (default) | 'p-6'.
  cardPadding: { type: String, default: 'p-5' },
  // Icon box size: 'w-10 h-10' (default) | 'w-12 h-12'.
  iconSize: { type: String, default: 'w-10 h-10' },
  // Icon glyph font size: 'text-sm' (default) | 'text-lg'.
  iconFontSize: { type: String, default: 'text-sm' },
  // Card-level shadow-sm (most views have it).
  cardShadow: { type: Boolean, default: true },
  // Value uses font-mono.
  mono: { type: Boolean, default: false },
  // When mono, also apply tracking-tighter (some views use font-mono only).
  tracking: { type: Boolean, default: true },
  // Value uses leading-none (some views do).
  leadingNone: { type: Boolean, default: false },
  // Icon box uses shadow-inner.
  iconShadow: { type: Boolean, default: false },
})
</script>

<template>
  <div
    class="bg-white border border-slate-200 rounded-xl flex items-center justify-between group hover:border-slate-300 transition-all"
    :class="[cardPadding, cardShadow ? 'shadow-sm' : '']"
  >
    <div>
      <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">{{ label }}</p>
      <p
        class="font-bold"
        :class="[
          valueSize === '2xl' ? 'text-2xl' : 'text-xl',
          valueColorClass || valueColor,
          mono ? (tracking ? 'font-mono tracking-tighter' : 'font-mono') : '',
          leadingNone ? 'leading-none' : '',
        ]"
      >
        {{ value }}
      </p>
    </div>
    <div
      class="rounded-lg flex items-center justify-center opacity-80 group-hover:opacity-100 transition-opacity"
      :class="[iconSize, iconFontSize, bg, color, iconShadow ? 'shadow-inner' : '']"
    >
      <i class="fas" :class="icon"></i>
    </div>
  </div>
</template>
