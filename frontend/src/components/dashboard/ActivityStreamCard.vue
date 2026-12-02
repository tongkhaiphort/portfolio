<script setup lang="ts">
import { ref } from 'vue'
import { useDashboardState } from '@/composables/useDashboardState'
import AppIcon, { type IconName } from '@/components/icons/AppIcon.vue'

const { activityLogs } = useDashboardState()
const showAll = ref(false)

function iconForAction(action: string): IconName {
  if (action === 'commit') return 'git-commit'
  if (action === 'view') return 'eye'
  if (action === 'completed') return 'check-circle'
  return 'sparkles'
}
</script>

<template>
  <div class="stream-stack">
    <section class="card stream-card">
      <div class="stream-header">
        <div class="header-left">
          <AppIcon name="history" :size="15" class="header-icon" />
          <h2 class="card-title">Activity Stream</h2>
        </div>

        <button type="button" class="view-all-btn" @click="showAll = !showAll">
          {{ showAll ? 'Show less' : 'View all' }}
        </button>
      </div>

      <div class="stream-list">
        <div
          v-for="item in showAll ? activityLogs : activityLogs.slice(0, 3)"
          :key="item.id"
          class="stream-item"
        >
          <span class="stream-node" :class="`action-${item.action}`">
            <AppIcon :name="iconForAction(item.action)" :size="12" />
          </span>

          <div class="stream-content">
            <div class="stream-title">
              {{ item.title }}
              <code v-if="item.highlight_code" class="commit-chip mono">{{ item.highlight_code }}</code>
              <span v-if="item.highlight_code"> {{ item.subtitle }}</span>
            </div>
            <div class="stream-sub">
              {{ item.highlight_code ? item.created_label : item.subtitle }}
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="card system-bar">
      <div class="sys-item">
        <span class="sys-dot green" />
        <span class="sys-label">Laravel REST API</span>
        <span class="sys-meta mono">(24ms)</span>
      </div>
      <div class="sys-item">
        <span class="sys-dot green" />
        <span class="sys-label">DB Synced</span>
      </div>
      <div class="sys-item">
        <span class="sys-dot muted" />
        <span class="sys-label">Storage 42%</span>
      </div>
    </section>
  </div>
</template>

<style scoped>
.stream-stack {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.stream-card {
  padding: 16px 18px;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.stream-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 8px;
}

.header-icon {
  color: var(--text-muted);
}

.card-title {
  font-size: 14px;
  font-weight: 600;
}

.view-all-btn {
  border: none;
  background: transparent;
  font-size: 11.5px;
  font-weight: 500;
  color: var(--text-muted);
}

.view-all-btn:hover {
  color: var(--text-primary);
}

.stream-list {
  display: flex;
  flex-direction: column;
  gap: 14px;
  position: relative;
}

.stream-item {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  position: relative;
}

.stream-item:not(:last-child)::before {
  content: '';
  position: absolute;
  left: 11px;
  top: 24px;
  bottom: -14px;
  width: 1px;
  background: var(--border-color);
}

.stream-node {
  width: 23px;
  height: 23px;
  border-radius: 999px;
  background: var(--bg-surface-subtle);
  border: 1px solid var(--border-color);
  color: var(--text-secondary);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  z-index: 1;
}

.stream-node.action-commit {
  background: linear-gradient(135deg, var(--accent-primary-top) 0%, var(--accent-primary-hover) 100%);
  color: #ffffff;
  border-color: var(--accent-primary);
  box-shadow: 0 2px 6px var(--accent-primary-glow);
}

.stream-content {
  min-width: 0;
  flex: 1;
}

.stream-title {
  font-size: 12px;
  font-weight: 500;
  line-height: 1.35;
  color: var(--text-primary);
}

.commit-chip {
  font-size: 11px;
  padding: 0 5px;
  border-radius: 4px;
  background: var(--bg-surface-subtle);
  border: 1px solid var(--border-color);
  color: var(--text-primary);
}

.stream-sub {
  margin-top: 2px;
  font-size: 11px;
  color: var(--text-muted);
}

.system-bar {
  padding: 10px 14px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  flex-wrap: wrap;
}

.sys-item {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 11px;
  color: var(--text-secondary);
}

.sys-dot {
  width: 6px;
  height: 6px;
  border-radius: 999px;
  flex-shrink: 0;
}

.sys-dot.green {
  background: var(--success-dot);
}

.sys-dot.muted {
  background: var(--text-subtle);
}

.sys-label {
  font-weight: 500;
}

.sys-meta {
  font-size: 10.5px;
  color: var(--text-muted);
}
</style>
