<template>
  <Layout v-if="showLayout">
    <router-view v-slot="{ Component }">
      <transition name="fade" mode="out-in">
        <div>
          <component
            :is="Component"
            :key="
              route.meta.workspaceTab && ['branch', 'contact'].includes(route.meta.workspaceTab)
                ? route.fullPath
                : undefined
            "
          />
        </div>
      </transition>
    </router-view>
  </Layout>

  <router-view v-else v-slot="{ Component }">
    <transition name="fade" mode="out-in">
      <div>
        <component
          :is="Component"
          :key="
            route.meta.workspaceTab && ['branch', 'contact'].includes(route.meta.workspaceTab)
              ? route.fullPath
              : undefined
          "
        />
      </div>
    </transition>
  </router-view>

  <GlobalLoader />
  <GlobalToasts />
  <AlertComponent
    :isVisible="alertState.isVisible"
    :type="alertState.type"
    :title="alertState.title"
    :message="alertState.message"
    :confirmText="alertState.confirmText"
    :cancelText="alertState.cancelText"
    :closeOnBackdrop="alertState.closeOnBackdrop"
    :persistent="alertState.persistent"
    @confirm="AlertService.handleConfirm"
    @cancel="AlertService.handleCancel"
    @close="AlertService.hide"
  />
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import Layout from './components/layout/Layout.vue'
import GlobalLoader from './components/ui/GlobalLoader.vue'
import GlobalToasts from './components/ui/GlobalToasts.vue'
import AlertService from './services/AlertService'
import { alertState } from './services/AlertService'
import AlertComponent from './components/common/AlertComponent.vue'
import { useUiStore } from './stores/ui/uiStore'

const route = useRoute()
const uiStore = useUiStore()

onMounted(() => {
  window.showToast = (message, type = 'success', duration = 2000) => {
    uiStore.addToast(message, type, duration)
  }
})

onBeforeUnmount(() => {
  if (typeof window !== 'undefined') {
    delete window.showToast
  }
})

const showLayout = computed(() => {
  const publicRoutes = [
    '/',
    '/login',
    '/register',
    '/forgot-password',
    '/verify-email',
    '/reset-password',
  ]
  return !publicRoutes.includes(route.path)
})
</script>

<style>
/* Transitions */
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.15s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
