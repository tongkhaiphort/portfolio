<script setup lang="ts">
import { computed, ref } from 'vue'
import { useDashboardState, WORKSPACE_TODAY_ISO } from '@/composables/useDashboardState'
import type { QueueFilter } from '@/types/dashboard'
import AppIcon from '@/components/icons/AppIcon.vue'

const {
  queueFilter,
  todayQueueTasks,
  todayPendingCount,
  activeCalendarDate,
  setActiveCalendarDate,
  toggleTaskDone,
  moveTaskStatus,
  toggleSubtask,
  addTask,
} = useDashboardState()

const queueHeading = computed(() => {
  if (activeCalendarDate.value === WORKSPACE_TODAY_ISO) {
    return "Today's Priority Queue"
  }
  const parsed = new Date(`${activeCalendarDate.value}T00:00:00`)
  const label = Number.isNaN(parsed.getTime())
    ? activeCalendarDate.value
    : parsed.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })
  return `Priority Queue · ${label}`
})

const quickTaskTitle = ref('')
const expandedTaskIds = ref<number[]>([])

const filterTabs: Array<{ id: QueueFilter; label: string }> = [
  { id: 'all', label: 'All' },
  { id: 'assigned', label: 'Assigned' },
  { id: 'urgent', label: 'Urgent' },
]

const activeTabIndex = computed(() =>
  Math.max(0, filterTabs.findIndex((t) => t.id === queueFilter.value)),
)

const activeTabClipStyle = computed(() => {
  const rightInset = ((filterTabs.length - 1 - activeTabIndex.value) / filterTabs.length) * 100
  const leftInset = (activeTabIndex.value / filterTabs.length) * 100
  return {
    clipPath: `inset(0 ${rightInset.toFixed(4)}% 0 ${leftInset.toFixed(4)}% round 6px)`,
  }
})

function submitQuickTask(): void {
  if (!quickTaskTitle.value.trim()) return
  addTask({
    title: quickTaskTitle.value,
    priority: queueFilter.value === 'urgent' ? 'urgent' : 'high',
    due_date: activeCalendarDate.value,
    start_date: activeCalendarDate.value,
    is_today: activeCalendarDate.value === WORKSPACE_TODAY_ISO,
  })
  quickTaskTitle.value = ''
}

function toggleExpand(taskId: number): void {
  if (expandedTaskIds.value.includes(taskId)) {
    expandedTaskIds.value = expandedTaskIds.value.filter((id) => id !== taskId)
  } else {
    expandedTaskIds.value.push(taskId)
  }
}

function completedSubtasksCount(subtasks: Array<{ is_completed: boolean }>): number {
  return subtasks.filter((s) => s.is_completed).length
}

function priorityLabel(priority: string): string {
  if (priority === 'urgent') return 'Urgent'
  if (priority === 'high') return 'High'
  return 'Normal'
}
</script>

<template>
  <section class="card queue-card">
    <div class="queue-header">
      <div class="header-left">
        <AppIcon name="check-square" :size="15" class="header-icon" />
        <h2 class="card-title">{{ queueHeading }}</h2>
        <span class="pill-badge">{{ todayPendingCount }} pending</span>
        <button
          v-if="activeCalendarDate !== WORKSPACE_TODAY_ISO"
          type="button"
          class="pill-badge reset-day-btn"
          @click="setActiveCalendarDate(WORKSPACE_TODAY_ISO)"
        >
          Back to Today ×
        </button>
      </div>

      <div class="segmented-tabs" role="tablist">
        <button
          v-for="tab in filterTabs"
          :key="tab.id"
          type="button"
          class="seg-tab"
          role="tab"
          :aria-selected="queueFilter === tab.id"
          @click="queueFilter = tab.id"
        >
          {{ tab.label }}
        </button>

        <!-- Seamless clip-path active layer for crisp text + surface transition -->
        <div
          class="segmented-tabs-overlay"
          aria-hidden="true"
          :style="activeTabClipStyle"
        >
          <span
            v-for="tab in filterTabs"
            :key="tab.id"
            class="seg-tab-active-pill"
          >
            {{ tab.label }}
          </span>
        </div>
      </div>
    </div>

    <form class="quick-add-bar" @submit.prevent="submitQuickTask">
      <span class="quick-plus">
        <AppIcon name="plus" :size="13" />
      </span>
      <input
        v-model="quickTaskTitle"
        type="text"
        class="quick-input"
        placeholder="Type a new task title and hit Enter (e.g. Implement WebGL shader)..."
      />
      <button type="submit" class="enter-badge mono">Enter ↵</button>
    </form>

    <div class="task-list">
      <div v-if="todayQueueTasks.length === 0" class="empty-queue">
        No matching tasks in this filter.
      </div>

      <div
        v-for="task in todayQueueTasks"
        :key="task.id"
        class="task-row"
        :class="{ done: task.status === 'done' }"
      >
        <div class="task-main">
          <button
            type="button"
            class="task-checkbox"
            :class="{ checked: task.status === 'done' }"
            :aria-label="`Toggle ${task.title}`"
            @click="toggleTaskDone(task.id)"
          >
            <AppIcon v-if="task.status === 'done'" name="check" :size="11" :stroke-width="2.6" />
          </button>

          <div class="task-body">
            <div class="task-title-line">
              <span class="task-title">{{ task.title }}</span>
              <span class="ticket-code">{{ task.code }}</span>
            </div>

            <div class="task-meta-line">
              <button
                v-if="task.subtasks.length > 0"
                type="button"
                class="subtask-trigger"
                @click="toggleExpand(task.id)"
              >
                <AppIcon name="subtask" :size="12" />
                <span>
                  {{ completedSubtasksCount(task.subtasks) }}/{{ task.subtasks.length }} subtasks
                </span>
              </button>
              <span v-if="task.subtasks.length > 0" class="meta-dot">·</span>
              <span class="due-text" :class="{ overdue: task.is_overdue && task.status !== 'done' }">
                <AppIcon
                  v-if="task.is_overdue && task.status !== 'done'"
                  name="clock"
                  :size="11"
                  class="inline-icon"
                />
                {{ task.due_label }}
              </span>
            </div>

            <div
              v-if="expandedTaskIds.includes(task.id) && task.subtasks.length > 0"
              class="subtask-drawer"
            >
              <label
                v-for="sub in task.subtasks"
                :key="sub.id"
                class="subtask-item"
              >
                <input
                  type="checkbox"
                  :checked="sub.is_completed"
                  @change="toggleSubtask(task.id, sub.id)"
                />
                <span :class="{ 'sub-done': sub.is_completed }">{{ sub.title }}</span>
              </label>
            </div>
          </div>
        </div>

        <div class="task-right">
          <button
            v-if="task.status === 'todo'"
            type="button"
            class="start-task-btn"
            title="Start working on this task"
            @click="moveTaskStatus(task.id, 'in_progress')"
          >
            Start
          </button>
          <span
            v-else-if="task.status === 'in_progress'"
            class="working-pill"
          >
            Working
          </span>
          <span
            v-if="task.status === 'done'"
            class="priority-pill done-pill"
          >
            Done
          </span>
          <span
            v-else
            class="priority-pill"
            :class="`prio-${task.priority}`"
          >
            <span class="prio-dot" />
            {{ priorityLabel(task.priority) }}
          </span>

          <span
            v-if="task.status !== 'done'"
            class="assignee-circle"
          >
            {{ task.assignee_initials }}
          </span>
        </div>
      </div>
    </div>
  </section>
</template>

<style scoped>
.queue-card {
  padding: 18px 20px;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.queue-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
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
  font-size: 14.5px;
  font-weight: 600;
  letter-spacing: -0.01em;
}

.reset-day-btn {
  border: 1px solid var(--border-color);
  background: var(--bg-surface);
  color: var(--text-primary);
}

.reset-day-btn:hover {
  background: var(--bg-surface-subtle);
}

.segmented-tabs {
  position: relative;
  display: grid;
  grid-template-columns: repeat(3, minmax(64px, 1fr));
  padding: 3px;
  border-radius: 9px;
  background: var(--bg-surface-subtle);
  border: 1px solid var(--border-color);
  gap: 2px;
}

.seg-tab {
  border: none;
  background: transparent;
  padding: 4px 10px;
  border-radius: 6px;
  font-size: 11.5px;
  font-weight: 500;
  color: var(--text-muted);
  text-align: center;
  transition: color 140ms ease, transform 110ms var(--ease-out);
}

.seg-tab:active {
  transform: scale(0.96);
}

.segmented-tabs-overlay {
  position: absolute;
  inset: 3px;
  display: grid;
  grid-template-columns: repeat(3, minmax(64px, 1fr));
  gap: 2px;
  pointer-events: none;
  transition: clip-path 220ms var(--ease-out);
  will-change: clip-path;
}

.seg-tab-active-pill {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 4px 10px;
  border-radius: 6px;
  font-size: 11.5px;
  font-weight: 600;
  background: linear-gradient(180deg, var(--accent-primary-top) 0%, var(--accent-primary) 100%);
  color: var(--accent-primary-text);
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.3), 0 2px 0 var(--accent-primary-lip);
}

@media (prefers-reduced-motion: reduce) {
  .segmented-tabs-overlay {
    transition-duration: 0ms;
  }
}

.quick-add-bar {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 6px 8px 6px 10px;
  border-radius: 9px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface);
}

.quick-add-bar:focus-within {
  border-color: var(--text-muted);
}

.quick-plus {
  width: 20px;
  height: 20px;
  border-radius: 999px;
  border: 1px solid var(--border-color);
  color: var(--text-muted);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.quick-input {
  flex: 1;
  border: none;
  outline: none;
  background: transparent;
  font-size: 12.5px;
  color: var(--text-primary);
}

.quick-input::placeholder {
  color: var(--text-subtle);
}

.enter-badge {
  border: 1px solid var(--border-color);
  background: linear-gradient(180deg, var(--btn-bg-top) 0%, var(--btn-bg-bottom) 100%);
  color: var(--text-secondary);
  border-radius: 6px;
  padding: 3px 8px;
  font-size: 10.5px;
  font-weight: 600;
  box-shadow: 0 2px 0 var(--btn-lip);
  transition: transform 110ms var(--ease-out), color 140ms ease, border-color 140ms ease;
}

@media (hover: hover) and (pointer: fine) {
  .enter-badge:hover {
    color: var(--accent-text);
    border-color: var(--accent-soft-border);
  }
}

.enter-badge:active {
  transform: translateY(1px) scale(0.96);
  box-shadow: 0 1px 0 var(--btn-lip);
}

.task-list {
  display: flex;
  flex-direction: column;
}

.empty-queue {
  padding: 20px;
  text-align: center;
  font-size: 12.5px;
  color: var(--text-muted);
}

.task-row {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
  padding: 12px 6px;
  border-bottom: 1px solid var(--border-subtle);
  transition: background-color 0.12s ease;
}

.task-row:last-child {
  border-bottom: none;
  padding-bottom: 4px;
}

.task-row:hover {
  background: var(--bg-surface-hover);
  border-radius: 8px;
}

.task-main {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  min-width: 0;
  flex: 1;
}

.task-checkbox {
  margin-top: 2px;
  width: 17px;
  height: 17px;
  border-radius: 5px;
  border: 1.5px solid #cbd5e1;
  background: var(--bg-surface);
  color: #ffffff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.task-checkbox.checked {
  background: var(--accent-primary);
  border-color: var(--accent-primary-lip);
}

.task-body {
  min-width: 0;
  flex: 1;
}

.task-title-line {
  display: flex;
  align-items: center;
  flex-wrap: wrap;
  gap: 8px;
}

.task-title {
  font-size: 13px;
  font-weight: 500;
  color: var(--text-primary);
}

.task-row.done .task-title {
  text-decoration: line-through;
  color: var(--text-subtle);
}

.task-meta-line {
  margin-top: 4px;
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 11px;
  color: var(--text-muted);
}

.subtask-trigger {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  border: none;
  background: transparent;
  padding: 0;
  font-size: 11px;
  color: var(--text-muted);
}

.subtask-trigger:hover {
  color: var(--text-primary);
}

.due-text {
  display: inline-flex;
  align-items: center;
  gap: 4px;
}

.due-text.overdue {
  color: var(--danger-text);
  font-weight: 600;
}

.inline-icon {
  flex-shrink: 0;
}

.subtask-drawer {
  margin-top: 8px;
  padding: 8px 10px;
  border-radius: 8px;
  background: var(--bg-surface-subtle);
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.subtask-item {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 12px;
  color: var(--text-secondary);
  cursor: pointer;
}

.sub-done {
  text-decoration: line-through;
  color: var(--text-subtle);
}

.task-right {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-shrink: 0;
}

.priority-pill {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 3px 8px;
  border-radius: 999px;
  font-size: 11px;
  font-weight: 500;
  border: 1px solid var(--border-color);
  background: var(--bg-surface);
  color: var(--text-secondary);
}

.prio-dot {
  width: 5px;
  height: 5px;
  border-radius: 999px;
  background: #64748b;
}

.prio-urgent {
  background: var(--danger-bg);
  border-color: var(--danger-border);
  color: var(--danger-text);
}

.prio-urgent .prio-dot {
  background: var(--danger-dot);
}

.prio-high {
  background: var(--warning-bg);
  border-color: var(--warning-border);
  color: var(--warning-text);
}

.prio-high .prio-dot {
  background: var(--warning-text);
}

.done-pill {
  background: var(--success-bg);
  border-color: var(--success-border);
  color: var(--success-text);
}

.start-task-btn {
  padding: 2px 8px;
  border-radius: 999px;
  border: 1px solid rgba(59, 130, 246, 0.35);
  background: rgba(59, 130, 246, 0.1);
  color: var(--accent-primary-text, #60a5fa);
  font-size: 11px;
  font-weight: 600;
  cursor: pointer;
  transition: background-color 0.15s ease, transform 0.15s ease;
}

.start-task-btn:hover {
  background: rgba(59, 130, 246, 0.22);
}

.working-pill {
  padding: 2px 8px;
  border-radius: 999px;
  background: rgba(59, 130, 246, 0.14);
  color: var(--accent-primary-text, #60a5fa);
  font-size: 11px;
  font-weight: 600;
}

.assignee-circle {
  width: 22px;
  height: 22px;
  border-radius: 999px;
  background: linear-gradient(135deg, var(--accent-primary-top) 0%, var(--accent-primary-hover) 100%);
  color: #ffffff;
  font-size: 9.5px;
  font-weight: 600;
  box-shadow: 0 1px 4px var(--accent-primary-glow);
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

@media (max-width: 640px) {
  .task-row {
    flex-direction: column;
  }

  .task-right {
    padding-left: 27px;
  }
}
</style>
