<template>
  <main
    class="relative flex min-h-screen items-center justify-center bg-slate-50 px-4 py-6 text-slate-900 antialiased sm:px-6 sm:py-10 lg:px-8"
    dir="rtl"
    :aria-busy="loading"
  >
    <div
      class="pointer-events-none absolute inset-x-0 top-0 h-72 bg-gradient-to-b from-blue-50/80 to-transparent"
      aria-hidden="true"
    ></div>
    <PageLoadingBar :active="loading" />

    <section
      class="relative w-full max-w-5xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl shadow-slate-900/5 lg:flex lg:min-h-[min(42rem,calc(100vh-5rem))]"
    >
      <div
        class="flex w-full flex-col bg-white p-6 sm:p-9"
        :class="wide ? 'lg:w-1/2 lg:flex-none lg:p-10' : 'lg:w-1/2 lg:flex-none lg:p-12'"
      >
        <header class="mb-7">
          <router-link
            v-if="!hideHeaderLogo"
            to="/"
            class="inline-flex rounded-lg focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-blue-500/15"
            aria-label="SmartSys - الصفحة الرئيسية"
          >
            <img
              src="/favicons/banner-smartsys.png"
              alt="SmartSys"
              class="h-10 w-auto object-contain"
            />
          </router-link>

          <div :class="hideHeaderLogo ? 'mt-0' : 'mt-8'" class="text-right">
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">{{ title }}</h1>
            <p v-if="description" class="mt-2 text-sm font-medium leading-7 text-slate-500">
              {{ description }}
            </p>
          </div>
        </header>

        <slot></slot>

        <footer v-if="$slots.footer" class="mt-7 border-t border-slate-100 pt-5">
          <slot name="footer"></slot>
        </footer>
      </div>

      <aside
        class="relative hidden w-1/2 flex-col justify-center overflow-hidden border-l border-slate-200 bg-slate-50/80 p-8 sm:p-10 lg:flex"
        aria-label="مزايا SmartSys المحاسبية والتشغيلية"
      >
        <div
          class="pointer-events-none absolute -left-24 -top-20 h-72 w-72 rounded-full bg-blue-100/70"
          aria-hidden="true"
        ></div>
        <div
          class="pointer-events-none absolute -bottom-28 -right-20 h-80 w-80 rounded-full bg-indigo-50"
          aria-hidden="true"
        ></div>

        <div class="relative mx-auto w-full max-w-md">
          <img
            src="/favicons/banner-smartsys.png"
            alt="SmartSys"
            class="mb-8 h-auto w-[15.5rem] max-w-full object-contain"
          />

          <p class="mb-3 text-xs font-bold tracking-wide text-blue-700">SmartSys</p>
          <h2 class="text-2xl font-bold leading-snug tracking-tight text-slate-900">
            إدارة متكاملة. رقابة محاسبية.
            <span class="block text-blue-700">رؤية أوضح لأعمالك.</span>
          </h2>
          <p class="mt-3 max-w-sm text-sm font-medium leading-7 text-slate-600">
            نظام ERP متكامل يربط المبيعات والمشتريات والمخزون والحسابات في منظومة واحدة، مع تتبع
            دقيق للعمليات وتأثيرها المالي وفق طبيعتها.
          </p>

          <ul
            class="mt-6 space-y-3 border-t border-slate-200 pt-5 text-sm font-semibold text-slate-700"
          >
            <li class="flex items-center gap-3">
              <span
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white text-blue-700"
              >
                <i class="fas fa-book-open text-sm" aria-hidden="true"></i>
              </span>
              <span
                ><strong class="block text-slate-900">المحاسبة المالية</strong>قيود يومية، دفتر
                الأستاذ والأرصدة</span
              >
            </li>
            <li class="flex items-center gap-3">
              <span
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white text-blue-700"
              >
                <i class="fas fa-code-branch text-sm" aria-hidden="true"></i>
              </span>
              <span
                ><strong class="block text-slate-900">مراكز التكلفة والفروع</strong>تحليل الإيرادات
                والتكاليف حسب النطاق</span
              >
            </li>
            <li class="flex items-center gap-3">
              <span
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white text-blue-700"
              >
                <i class="fas fa-boxes-stacked text-sm" aria-hidden="true"></i>
              </span>
              <span
                ><strong class="block text-slate-900">المخزون ومتوسط التكلفة</strong>تتبع حركة
                الأصناف وتكلفة المخزون</span
              >
            </li>
            <li class="flex items-center gap-3">
              <span
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white text-blue-700"
              >
                <i class="fas fa-chart-line text-sm" aria-hidden="true"></i>
              </span>
              <span
                ><strong class="block text-slate-900">الربط المحاسبي للعمليات</strong>من تسجيل
                العملية إلى الحسابات والتقارير وفق طبيعتها</span
              >
            </li>
          </ul>
        </div>
      </aside>
    </section>
  </main>
</template>

<script setup>
import PageLoadingBar from '@/components/ui/PageLoadingBar.vue'

defineProps({
  title: { type: String, required: true },
  description: { type: String, default: '' },
  wide: { type: Boolean, default: false },
  loading: { type: Boolean, default: false },
  hideHeaderLogo: { type: Boolean, default: false },
})
</script>
