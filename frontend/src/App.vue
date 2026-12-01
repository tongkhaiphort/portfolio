<script setup lang="ts">
import { useDashboardState } from '@/composables/useDashboardState'
import AppIcon from '@/components/icons/AppIcon.vue'
import AppSidebar from '@/components/layout/AppSidebar.vue'
import AppTopbar from '@/components/layout/AppTopbar.vue'
import KpiRow from '@/components/dashboard/KpiRow.vue'
import WorkActivityCard from '@/components/dashboard/WorkActivityCard.vue'
import PriorityQueueCard from '@/components/dashboard/PriorityQueueCard.vue'
import PortfolioReachCard from '@/components/dashboard/PortfolioReachCard.vue'
import FeaturedShowcaseCard from '@/components/dashboard/FeaturedShowcaseCard.vue'
import ActivityStreamCard from '@/components/dashboard/ActivityStreamCard.vue'
import QuickCreateModal from '@/components/modals/QuickCreateModal.vue'
import TodoView from '@/components/views/TodoView.vue'
import WorkspaceViews from '@/components/views/WorkspaceViews.vue'
import PublicPortfolioView from '@/components/views/PublicPortfolioView.vue'

const { activeNav, profile, createModalMode, toastMessage, setNav, notify } = useDashboardState()

function shareSnapshot(): void {
  notify('Copied dashboard snapshot link')
}
</script>

<template>
  <div class="app-shell">
    <AppSidebar />

    <div class="app-main">
      <AppTopbar />

      <main class="page-content">
        <template v-if="activeNav === 'dashboard'">
          <div class="greeting-bar">
            <h1 class="greeting-title">
              Welcome back, {{ profile.full_name.split(' ')[0] }} <span aria-hidden="true">👋</span>
            </h1>

            <div class="quick-actions">
              <button
                type="button"
                class="btn btn-primary"
                @click="createModalMode = 'task'"
              >
                <AppIcon name="plus" :size="14" />
                <span>New Task</span>
              </button>

              <button
                type="button"
                class="btn"
                @click="createModalMode = 'project'"
              >
                <AppIcon name="plus" :size="14" />
                <span>Add Project</span>
              </button>

              <button
                type="button"
                class="btn"
                @click="setNav('public-portfolio')"
              >
                <AppIcon name="external-link" :size="13" />
                <span>View Live Site</span>
              </button>

              <button
                type="button"
                class="btn btn-icon"
                title="Share workspace snapshot"
                @click="shareSnapshot"
              >
                <AppIcon name="upload" :size="14" />
              </button>
            </div>
          </div>

          <KpiRow />

          <div class="dashboard-split">
            <div class="left-column">
              <WorkActivityCard />
              <PriorityQueueCard />
            </div>

            <div class="right-column">
              <PortfolioReachCard />
              <FeaturedShowcaseCard />
              <ActivityStreamCard />
            </div>
          </div>
        </template>

        <TodoView v-else-if="activeNav === 'todos'" />
        <PublicPortfolioView v-else-if="activeNav === 'public-portfolio'" />
        <WorkspaceViews v-else />
      </main>
    </div>

    <QuickCreateModal />

    <Transition name="toast-fade">
      <div v-if="toastMessage" class="toast-banner" role="status">
        <span class="toast-dot" />
        <span>{{ toastMessage }}</span>
      </div>
    </Transition>
  </div>
</template>

<style scoped>
.app-shell {
  display: flex;
  min-height: 100vh;
  background: var(--bg-canvas);
}

.app-main {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
}

.page-content {
  flex: 1;
  padding: 20px 24px 28px;
  max-width: 1440px;
  width: 100%;
  margin: 0 auto;
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.greeting-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  flex-wrap: wrap;
}

.greeting-title {
  font-size: 21px;
  font-weight: 700;
  letter-spacing: -0.025em;
  color: var(--text-primary);
}

.quick-actions {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.dashboard-split {
  display: grid;
  grid-template-columns: minmax(0, 1.92fr) minmax(300px, 1fr);
  gap: 16px;
  align-items: start;
}

.left-column,
.right-column {
  display: flex;
  flex-direction: column;
  gap: 16px;
  min-width: 0;
}

.toast-banner {
  position: fixed;
  right: 22px;
  bottom: 22px;
  padding: 10px 14px;
  border-radius: 10px;
  background: #0f172a;
  color: #ffffff;
  font-size: 12.5px;
  font-weight: 500;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  box-shadow: var(--shadow-popover);
  z-index: 80;
}

.toast-dot {
  width: 7px;
  height: 7px;
  border-radius: 999px;
  background: #10b981;
}

.toast-fade-enter-active,
.toast-fade-leave-active {
  transition: opacity 0.2s ease, transform 0.2s ease;
}

.toast-fade-enter-from,
.toast-fade-leave-to {
  opacity: 0;
  transform: translateY(8px);
}

@media (max-width: 1120px) {
  .dashboard-split {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 640px) {
  .page-content {
    padding: 16px 14px 24px;
  }
}
</style>
