<script setup lang="ts">
import { computed, watch } from 'vue'
import { useDashboardState } from '@/composables/useDashboardState'
import { usePoPet } from '@/composables/usePoPet'
import AppIcon from '@/components/icons/AppIcon.vue'
import PoPetCompanion from '@/components/pet/PoPetCompanion.vue'
import AppSidebar from '@/components/layout/AppSidebar.vue'
import AppTopbar from '@/components/layout/AppTopbar.vue'
import KpiRow from '@/components/dashboard/KpiRow.vue'
import WorkActivityCard from '@/components/dashboard/WorkActivityCard.vue'
import PriorityQueueCard from '@/components/dashboard/PriorityQueueCard.vue'
import ActivityStreamCard from '@/components/dashboard/ActivityStreamCard.vue'
import QuickCreateModal from '@/components/modals/QuickCreateModal.vue'
import TodoView from '@/components/views/TodoView.vue'
import CalendarView from '@/components/views/CalendarView.vue'
import ScheduleView from '@/components/views/ScheduleView.vue'
import MonthlyReviewView from '@/components/views/MonthlyReviewView.vue'
import WorkspaceViews from '@/components/views/WorkspaceViews.vue'
import PublicPortfolioView from '@/components/views/PublicPortfolioView.vue'
import LoginView from '@/components/views/LoginView.vue'
import MagicBentoStage from '@/components/effects/MagicBentoStage.vue'
import MagicBentoCard from '@/components/effects/MagicBentoCard.vue'

const {
  isAuthenticated,
  activeNav,
  isDark,
  profile,
  createModalMode,
  toastMessage,
  setNav,
  notify,
  pauseToast,
  resumeToast,
  dismissToast,
} = useDashboardState()

function shareSnapshot(): void {
  notify('Copied dashboard snapshot link')
}

const { currentPose, triggerPoGreetingIfNeeded } = usePoPet()

const isWorkspaceVisible = computed(
  () => isAuthenticated.value && activeNav.value !== 'public-portfolio' && activeNav.value !== 'login',
)

const showPoCompanion = computed(
  () => isWorkspaceVisible.value || (activeNav.value !== 'public-portfolio' && currentPose.value === 'session_end'),
)

watch(
  isWorkspaceVisible,
  (visible) => {
    if (!visible) return
    setTimeout(() => {
      if (isWorkspaceVisible.value) {
        triggerPoGreetingIfNeeded()
      }
    }, 350)
  },
  { immediate: true },
)
</script>

<template>
  <PublicPortfolioView v-if="activeNav === 'public-portfolio'" />

  <LoginView v-else-if="activeNav === 'login' || !isAuthenticated" />

  <div v-else class="app-shell">
    <AppSidebar />

    <div class="app-main">
      <AppTopbar />

      <main class="page-content">
        <MagicBentoStage
          v-if="activeNav === 'dashboard'"
          :theme="isDark ? 'dark' : 'light'"
          :glow-color="isDark ? '#2563eb' : '#1d4ed8'"
          :enable-scroll-light="true"
          :enable-border-glow="true"
          :enable-spotlight="true"
          :click-effect="true"
          :spotlight-radius="340"
          :scroll-light-radius="480"
        >
          <MagicBentoCard :radius="18" :enable-stars="isDark" glow-color="#3b82f6" class="hero-bento-card">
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
                  @click="setNav('monthly-review')"
                >
                  <AppIcon name="bar-chart" :size="13" />
                  <span>1-Month Review</span>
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
          </MagicBentoCard>

          <KpiRow />

          <div class="bento-grid">
            <MagicBentoCard :radius="18" :enable-stars="isDark" class="bento-work">
              <WorkActivityCard />
            </MagicBentoCard>

            <MagicBentoCard :radius="18" :enable-stars="isDark" class="bento-priority">
              <PriorityQueueCard />
            </MagicBentoCard>

            <div class="bento-stream">
              <ActivityStreamCard />
            </div>
          </div>
        </MagicBentoStage>

        <TodoView v-else-if="activeNav === 'todos'" />
        <CalendarView v-else-if="activeNav === 'calendar'" />
        <ScheduleView v-else-if="activeNav === 'schedule'" />
        <MonthlyReviewView v-else-if="activeNav === 'monthly-review'" />
        <WorkspaceViews v-else />
      </main>
    </div>

    <QuickCreateModal />
  </div>

  <PoPetCompanion v-if="showPoCompanion" :can-speak="isWorkspaceVisible" />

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
  background: radial-gradient(circle at 88% 18%, rgba(37, 99, 235, 0.28) 0%, transparent 52%),
    linear-gradient(125deg, #1a1a1f 0%, #242429 60%, #1c1c21 100%);
  border-radius: inherit;
  padding: 18px 22px;
  color: #ffffff;
}

:root[data-theme='dark'] .sky-hero {
  background: radial-gradient(circle at 88% 18%, rgba(29, 78, 216, 0.22) 0%, transparent 52%),
    linear-gradient(125deg, #18181c 0%, #141417 60%, #121215 100%);
}

.hero-bento-card :deep(.mb-stage-card__body) {
  border-radius: inherit;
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
  color: #60a5fa;
}

.greeting-title {
  font-size: clamp(1.25rem, 1.9vw, 1.5rem);
  font-weight: 700;
  line-height: 1.15;
  letter-spacing: -0.028em;
  font-optical-sizing: auto;
  color: #ffffff;
  text-shadow: 0 1px 2px rgba(0, 0, 0, 0.45);
}

.sky-hero .btn {
  border-color: rgba(255, 255, 255, 0.7);
  background: linear-gradient(180deg, #ffffff 0%, #eff6ff 100%);
  color: #18181b;
  box-shadow:
    inset 0 1px 0 #ffffff,
    0 3px 0 rgba(9, 9, 11, 0.45),
    0 6px 14px -3px rgba(0, 0, 0, 0.35);
}

.sky-hero .btn:hover {
  border-color: #ffffff;
  box-shadow:
    inset 0 1px 0 #ffffff,
    0 4px 0 rgba(9, 9, 11, 0.5),
    0 8px 18px -3px rgba(0, 0, 0, 0.42);
}

.sky-hero .btn:active {
  box-shadow: 0 1px 0 rgba(9, 9, 11, 0.45);
}

:root[data-theme='dark'] .sky-hero .btn {
  border-color: rgba(255, 255, 255, 0.14);
  background: linear-gradient(180deg, #27272d 0%, #1e1e23 100%);
  color: #f4f4f6;
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.12),
    0 3px 0 #09090b,
    0 6px 14px -3px rgba(0, 0, 0, 0.48);
}

:root[data-theme='dark'] .sky-hero .btn:hover {
  border-color: rgba(59, 130, 246, 0.45);
  background: linear-gradient(180deg, #2e2e35 0%, #232329 100%);
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.16),
    0 4px 0 #09090b,
    0 8px 18px -3px rgba(29, 78, 216, 0.25);
}

:root[data-theme='dark'] .sky-hero .btn:active {
  box-shadow: 0 1px 0 #09090b;
}

.sky-hero .btn-primary,
:root[data-theme='dark'] .sky-hero .btn-primary {
  background: linear-gradient(180deg, #2563eb 0%, #1d4ed8 100%);
  border-color: #1e40af;
  color: #ffffff;
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.35),
    0 3px 0 #172554,
    0 7px 16px -3px rgba(29, 78, 216, 0.45);
}

.sky-hero .btn-primary:hover,
:root[data-theme='dark'] .sky-hero .btn-primary:hover {
  background: linear-gradient(180deg, #3b82f6 0%, #2563eb 100%);
  border-color: #1d4ed8;
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.45),
    0 4px 0 #172554,
    0 10px 20px -3px rgba(37, 99, 235, 0.52);
}

.sky-hero .btn-primary:active,
:root[data-theme='dark'] .sky-hero .btn-primary:active {
  box-shadow: 0 1px 0 #172554;
}

.quick-actions {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.bento-grid {
  display: grid;
  grid-template-columns: repeat(12, minmax(0, 1fr));
  gap: 14px;
  align-items: stretch;
}

.bento-work {
  grid-column: 1 / span 8;
  grid-row: 1;
}

.bento-priority {
  grid-column: 1 / span 8;
  grid-row: 2;
}

.bento-stream {
  grid-column: 9 / span 4;
  grid-row: 1 / span 2;
  min-width: 0;
}

.toast-banner {
  position: fixed;
  right: 22px;
  bottom: 22px;
  padding: 10px 15px;
  border-radius: 12px;
  background: linear-gradient(135deg, rgba(24, 24, 28, 0.96) 0%, rgba(16, 16, 19, 0.98) 100%);
  backdrop-filter: blur(14px) saturate(180%);
  -webkit-backdrop-filter: blur(14px) saturate(180%);
  border: 1px solid rgba(59, 130, 246, 0.38);
  border-top-color: rgba(255, 255, 255, 0.16);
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
  .bento-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .bento-work,
  .bento-priority,
  .bento-stream {
    grid-column: span 2;
    grid-row: auto;
  }
}

@media (max-width: 640px) {
  .page-content {
    padding: 16px 14px 24px;
  }
}
</style>
