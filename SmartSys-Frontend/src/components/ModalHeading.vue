<template>
  <div class="flex min-w-0 items-center gap-3">
    <span
      class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-sm text-white shadow-sm"
    >
      <i :class="icon" aria-hidden="true"></i>
    </span>
    <div class="min-w-0">
      <h3 class="text-sm font-bold leading-5 text-slate-900">{{ title }}</h3>
      <p v-if="description" class="mt-1 text-[11px] leading-5 text-slate-500">{{ description }}</p>
      <p v-if="metadata" class="mt-1 text-[10px] font-mono text-slate-400">{{ metadata }}</p>
    </div>
  </div>
</template>

<script setup>
defineProps({
  title: { type: String, required: true },
  description: { type: String, default: '' },
  metadata: { type: String, default: '' },
  icon: { type: String, default: 'fas fa-file-lines' },
})
</script>
