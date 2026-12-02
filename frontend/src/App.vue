<script setup lang="ts">
import { useDashboardState } from '@/composables/useDashboardState'
import AppIcon from '@/components/icons/AppIcon.vue'
import AppSidebar from '@/components/layout/AppSidebar.vue'
import AppTopbar from '@/components/layout/AppTopbar.vue'
import KpiRow from '@/components/dashboard/KpiRow.vue'
import WorkActivityCard from '@/components/dashboard/WorkActivityCard.vue'
import PriorityQueueCard from '@/components/dashboard/PriorityQueueCard.vue'
import ActivityStreamCard from '@/components/dashboard/ActivityStreamCard.vue'
import QuickCreateModal from '@/components/modals/QuickCreateModal.vue'
import TodoView from '@/components/views/TodoView.vue'
import CalendarView from '@/components/views/CalendarView.vue'
import WorkspaceViews from '@/components/views/WorkspaceViews.vue'
import PublicPortfolioView from '@/components/views/PublicPortfolioView.vue'

const { activeNav, profile, createModalMode, toastMessage, setNav, notify, pauseToast, resumeToast, dismissToast } =
  useDashboardState()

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
          <div class="greeting-bar sky-hero">
            <div class="greeting-copy">
              <span class="greeting-eyebrow">WORKSPACE OVERVIEW · LIVE SYNC</span>
              <h1 class="greeting-title">
                Welcome back, {{ profile.full_name.split(' ')[0] }} <span aria-hidden="true">👋</span>
              </h1>
            </div>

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
              <ActivityStreamCard />
            </div>
          </div>
        </template>

        <TodoView v-else-if="activeNav === 'todos'" />
        <CalendarView v-else-if="activeNav === 'calendar'" />
        <PublicPortfolioView v-else-if="activeNav === 'public-portfolio'" />
        <WorkspaceViews v-else />
      </main>
    </div>

    <QuickCreateModal />

    <Transition name="toast-fade">
      <div
        v-if="toastMessage"
        class="toast-banner"
        role="status"
        title="Click to dismiss"
        @mouseenter="pauseToast"
        @mouseleave="resumeToast"
        @click="dismissToast"
      >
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
  background: var(--bg-sky-atmosphere, var(--bg-canvas));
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
  max-width: 1600px;
  width: 100%;
  min-width: 0;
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

.sky-hero {
  background: linear-gradient(125deg, #214e8a 0%, #2d74c8 48%, #5ab8f5 100%);
  border: 1px solid rgba(186, 230, 253, 0.45);
  border-radius: 16px;
  padding: 18px 22px;
  color: #ffffff;
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.34),
    0 12px 28px -10px rgba(21, 58, 108, 0.38);
}

:root[data-theme='dark'] .sky-hero {
  background: linear-gradient(125deg, #0d2749 0%, #154078 52%, #1d5aa3 100%);
  border-color: rgba(56, 189, 248, 0.32);
}

.greeting-copy {
  display: flex;
  flex-direction: column;
  gap: 3px;
}

.greeting-eyebrow {
  font-size: 10.5px;
  font-weight: 600;
  letter-spacing: 0.08em;
  color: rgba(224, 242, 254, 0.88);
}

.greeting-title {
  font-size: clamp(1.25rem, 1.9vw, 1.5rem);
  font-weight: 700;
  line-height: 1.15;
  letter-spacing: -0.028em;
  font-optical-sizing: auto;
  color: #ffffff;
  text-shadow: 0 1px 2px rgba(12, 35, 68, 0.25);
}

.sky-hero .btn {
  border-color: rgba(255, 255, 255, 0.65);
  background: linear-gradient(180deg, #ffffff 0%, #eaf6ff 100%);
  color: #0c2340;
  box-shadow:
    inset 0 1px 0 #ffffff,
    0 3px 0 rgba(12, 58, 112, 0.28),
    0 6px 14px -3px rgba(12, 35, 68, 0.22);
}

.sky-hero .btn:hover {
  border-color: #ffffff;
  box-shadow:
    inset 0 1px 0 #ffffff,
    0 4px 0 rgba(12, 58, 112, 0.32),
    0 8px 18px -3px rgba(12, 35, 68, 0.28);
}

.sky-hero .btn:active {
  box-shadow: 0 1px 0 rgba(12, 58, 112, 0.28);
}

.sky-hero .btn-primary {
  background: linear-gradient(180deg, #132c4e 0%, #071629 100%);
  border-color: #0f2942;
  color: #ffffff;
  box-shadow:
    inset 0 1px 0 rgba(186, 230, 253, 0.22),
    0 3px 0 #030b16,
    0 7px 16px -3px rgba(7, 22, 41, 0.42);
}

.sky-hero .btn-primary:hover {
  background: linear-gradient(180deg, #18365e 0%, #0b1f38 100%);
  box-shadow:
    inset 0 1px 0 rgba(186, 230, 253, 0.28),
    0 4px 0 #030b16,
    0 10px 20px -3px rgba(7, 22, 41, 0.48);
}

.sky-hero .btn-primary:active {
  box-shadow: 0 1px 0 #030b16;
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
  padding: 10px 15px;
  border-radius: 12px;
  background: linear-gradient(135deg, rgba(30, 75, 133, 0.92) 0%, rgba(16, 42, 80, 0.96) 100%);
  backdrop-filter: blur(14px) saturate(180%);
  -webkit-backdrop-filter: blur(14px) saturate(180%);
  border: 1px solid rgba(186, 230, 253, 0.38);
  border-top-color: rgba(255, 255, 255, 0.45);
  color: #ffffff;
  font-size: 12.5px;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  box-shadow: var(--shadow-popover);
  cursor: pointer;
  z-index: 80;
}

.toast-dot {
  width: 7px;
  height: 7px;
  border-radius: 999px;
  background: #10b981;
}

/* Sonner-cohesive toast transition: percentage slide + subtle 400ms ease */
.toast-fade-enter-active {
  transition: opacity 400ms ease, transform 400ms ease;
}

.toast-fade-leave-active {
  transition: opacity 220ms var(--ease-out), transform 220ms var(--ease-out);
}

.toast-fade-enter-from,
.toast-fade-leave-to {
  opacity: 0;
  transform: translateY(100%);
}

@media (prefers-reduced-motion: reduce) {
  .toast-fade-enter-active,
  .toast-fade-leave-active {
    transition: opacity 180ms ease;
  }

  .toast-fade-enter-from,
  .toast-fade-leave-to {
    transform: none;
  }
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
