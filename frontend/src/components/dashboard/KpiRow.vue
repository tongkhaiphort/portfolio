<script setup lang="ts">
import { useDashboardState } from '@/composables/useDashboardState'
import AppIcon from '@/components/icons/AppIcon.vue'
import MagicBentoCard from '@/components/effects/MagicBentoCard.vue'

const {
  isDark,
  totalTasksCount,
  clearedTasksCount,
  inProgressCount,
  inProgressUrgentCount,
  inProgressHighCount,
  inProgressNormalCount,
  completionRate,
  sprintGoalPercent,
  sprintAllocatedPercent,
  overdueCount,
  primaryBlockerCode,
  focusUrgentBlockers,
  setNav,
} = useDashboardState()
</script>

<template>
  <section class="kpi-grid" aria-label="Workspace key performance indicators">
    <!-- Card 1: TOTAL TASKS -->
    <MagicBentoCard tag="article" :radius="18" :enable-stars="isDark" class="kpi-shell kpi-sky-shell">
      <div class="card kpi-card kpi-sky">
        <div class="kpi-top">
          <span class="kpi-label">TOTAL TASKS</span>
          <button type="button" class="kpi-icon-box sky-icon" title="Open Todo List" @click="setNav('todos')">
            <AppIcon name="sliders" :size="13" />
          </button>
        </div>
        <div class="kpi-metric-row">
          <span class="kpi-value">{{ totalTasksCount }}</span>
          <span class="kpi-delta">+4 this week</span>
        </div>
        <div class="kpi-progress-wrap">
          <div class="progress-track">
            <div class="progress-fill" :style="{ width: sprintAllocatedPercent + '%' }" />
          </div>
          <div class="kpi-foot-row">
            <span>Sprint Capacity</span>
            <strong class="foot-strong">{{ sprintAllocatedPercent }}% allocated</strong>
          </div>
        </div>
      </div>
    </MagicBentoCard>

    <!-- Card 2: IN-PROGRESS FLOW -->
    <MagicBentoCard tag="article" :radius="18" :enable-stars="isDark" class="kpi-shell kpi-blue-shell">
      <div class="card kpi-card kpi-blue">
        <div class="kpi-top">
          <span class="kpi-label">IN-PROGRESS FLOW</span>
          <span class="kpi-icon-box blue-icon">
            <AppIcon name="refresh" :size="13" />
          </span>
        </div>
        <div class="kpi-metric-row">
          <span class="kpi-value">{{ inProgressCount }}</span>
          <span class="kpi-delta">active tracks</span>
        </div>
        <div class="flow-chips">
          <span class="flow-chip urgent">
            <strong>{{ inProgressUrgentCount }}</strong> Urgent
          </span>
          <span class="flow-chip high">
            <strong>{{ inProgressHighCount }}</strong> High
          </span>
          <span class="flow-chip normal">
            <strong>{{ inProgressNormalCount }}</strong> Normal
          </span>
        </div>
      </div>
    </MagicBentoCard>

    <!-- Card 3: COMPLETION RATE -->
    <MagicBentoCard
      tag="article"
      :radius="18"
      :enable-stars="isDark"
      :glow-color="isDark ? '#34d399' : '#0d9488'"
      class="kpi-shell kpi-emerald-shell"
    >
      <div class="card kpi-card kpi-emerald">
        <div class="kpi-top">
          <span class="kpi-label">COMPLETION RATE</span>
          <span class="kpi-icon-box emerald-icon">
            <AppIcon name="check-circle" :size="13" />
          </span>
        </div>
        <div class="kpi-metric-row">
          <span class="kpi-value">{{ completionRate }}%</span>
          <span class="kpi-delta">({{ clearedTasksCount }} cleared)</span>
        </div>
        <div class="kpi-foot-row">
          <span class="trend-good">↗ On Sprint Track</span>
          <span class="goal-muted">Goal: {{ sprintGoalPercent }}%</span>
        </div>
      </div>
    </MagicBentoCard>

    <!-- Card 4: CRITICAL ATTENTION -->
    <MagicBentoCard
      tag="article"
      :radius="18"
      :enable-stars="isDark"
      :glow-color="isDark ? '#fb7185' : '#dc2626'"
      class="kpi-shell kpi-critical-shell"
    >
      <div class="card kpi-card critical-card">
        <div class="kpi-top">
          <span class="kpi-label critical-label">CRITICAL ATTENTION</span>
          <span class="kpi-icon-box critical-icon">
            <AppIcon name="alert-triangle" :size="13" />
          </span>
        </div>
        <div class="kpi-metric-row">
          <span class="kpi-value critical-value">{{ overdueCount }}</span>
          <span class="kpi-delta critical-sub">{{ overdueCount === 1 ? 'Overdue' : 'Overdue' }}</span>
        </div>
        <div class="kpi-foot-row">
          <button type="button" class="resolve-link" @click="focusUrgentBlockers">
            Resolve blockers →
          </button>
          <span class="ticket-code">{{ primaryBlockerCode }}</span>
        </div>
      </div>
    </MagicBentoCard>
  </section>
</template>

<style scoped>
.kpi-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 14px;
}

.kpi-card {
  padding: 16px;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  gap: 10px;
  position: relative;
  overflow: hidden;
  border-top: 2px solid transparent;
}

.kpi-sky {
  border-top-color: var(--accent-primary);
}

.kpi-blue {
  border-top-color: var(--info-text);
}

.kpi-emerald {
  border-top-color: var(--success-dot);
}

.critical-card {
  border-top-color: var(--danger-dot);
  background: linear-gradient(180deg, transparent 0%, var(--danger-bg) 170%) !important;
}

.kpi-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.kpi-label {
  font-size: 10.5px;
  font-weight: 600;
  letter-spacing: 0.065em;
  color: var(--text-muted);
}

.critical-label {
  color: var(--danger-text);
}

.kpi-icon-box {
  width: 26px;
  height: 26px;
  border-radius: 7px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
  color: var(--text-muted);
  box-shadow: 0 2px 0 rgba(15, 23, 42, 0.06);
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.sky-icon {
  border-color: var(--accent-soft-border);
  background: var(--accent-soft);
  color: var(--accent-text);
}

.blue-icon {
  border-color: var(--info-border);
  background: var(--info-bg);
  color: var(--info-text);
}

.emerald-icon {
  border-color: var(--success-border);
  background: var(--success-bg);
  color: var(--success-text);
}

.critical-icon {
  border-color: var(--danger-border);
  background: var(--danger-bg);
  color: var(--danger-text);
}

.kpi-metric-row {
  display: flex;
  align-items: baseline;
  gap: 6px;
}

.kpi-value {
  font-size: 26px;
  font-weight: 700;
  line-height: 1.05;
  letter-spacing: -0.03em;
  font-optical-sizing: auto;
  font-variant-numeric: tabular-nums;
  color: var(--text-primary);
}

.critical-value {
  color: var(--danger-text);
}

.kpi-delta {
  font-size: 11.5px;
  color: var(--text-muted);
  font-weight: 500;
}

.critical-sub {
  color: var(--danger-text);
  font-weight: 600;
}

.kpi-progress-wrap {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.progress-track {
  width: 100%;
  height: 4px;
  border-radius: 999px;
  background: var(--bg-surface-subtle);
  overflow: hidden;
}

.progress-fill {
  height: 100%;
  border-radius: 999px;
  background: linear-gradient(90deg, var(--accent-primary-hover) 0%, var(--accent-primary-top) 100%);
  transition: width 240ms var(--ease-out);
}

.kpi-foot-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 11px;
  color: var(--text-muted);
}

.foot-strong {
  color: var(--text-primary);
  font-weight: 600;
}

.flow-chips {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 6px;
}

.flow-chip {
  display: flex;
  flex-direction: column;
  padding: 5px 7px;
  border-radius: 8px;
  font-size: 10.5px;
  line-height: 1.25;
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
  color: var(--text-secondary);
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.55), 0 2px 0 rgba(15, 23, 42, 0.06);
}

.flow-chip strong {
  font-size: 12px;
  font-weight: 700;
  color: var(--text-primary);
}

.flow-chip.urgent {
  background: var(--danger-bg);
  border-color: var(--danger-border);
  color: var(--danger-text);
}

.flow-chip.urgent strong {
  color: var(--danger-text);
}

.flow-chip.high {
  background: var(--warning-bg);
  border-color: var(--warning-border);
  color: var(--warning-text);
}

.flow-chip.high strong {
  color: var(--warning-text);
}

.flow-chip.normal {
  background: var(--accent-soft);
  border-color: var(--accent-soft-border);
  color: var(--accent-text);
}

.flow-chip.normal strong {
  color: var(--accent-text);
}

.trend-good {
  color: var(--success-text);
  font-weight: 600;
}

.goal-muted {
  color: var(--text-muted);
}

.resolve-link {
  border: none;
  background: transparent;
  padding: 0;
  font-size: 11.5px;
  font-weight: 600;
  color: var(--danger-text);
}

.resolve-link:hover {
  text-decoration: underline;
}

@media (max-width: 1180px) {
  .kpi-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 560px) {
  .kpi-grid {
    grid-template-columns: 1fr;
  }
}
</style>
