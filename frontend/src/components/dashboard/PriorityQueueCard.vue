<script setup lang="ts">
import { ref } from 'vue'
import { useDashboardState } from '@/composables/useDashboardState'
import type { QueueFilter } from '@/types/dashboard'
import AppIcon from '@/components/icons/AppIcon.vue'

const {
  queueFilter,
  todayQueueTasks,
  todayPendingCount,
  toggleTaskDone,
  toggleSubtask,
  addTask,
} = useDashboardState()

const quickTaskTitle = ref('')
const expandedTaskIds = ref<number[]>([])

const filterTabs: Array<{ id: QueueFilter; label: string }> = [
  { id: 'all', label: 'All' },
  { id: 'assigned', label: 'Assigned' },
  { id: 'urgent', label: 'Urgent' },
]

function submitQuickTask(): void {
  if (!quickTaskTitle.value.trim()) return
  addTask({
    title: quickTaskTitle.value,
    priority: queueFilter.value === 'urgent' ? 'urgent' : 'high',
    is_today: true,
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
        <h2 class="card-title">Today's Priority Queue</h2>
        <span class="pill-badge">{{ todayPendingCount }} pending</span>
      </div>

      <div class="segmented-tabs" role="tablist">
        <button
          v-for="tab in filterTabs"
          :key="tab.id"
          type="button"
          class="seg-tab"
          :class="{ active: queueFilter === tab.id }"
          @click="queueFilter = tab.id"
        >
          {{ tab.label }}
        </button>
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

.segmented-tabs {
  display: inline-flex;
  padding: 3px;
  border-radius: 8px;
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
}

.seg-tab.active {
  background: var(--accent-primary);
  color: var(--accent-primary-text);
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
  background: var(--bg-surface-subtle);
  color: var(--text-muted);
  border-radius: 5px;
  padding: 2px 7px;
  font-size: 10.5px;
}

.enter-badge:hover {
  color: var(--text-primary);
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
  background: #64748b;
  border-color: #64748b;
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

.prio-high .prio-dot {
  background: #334155;
}

.done-pill {
  background: var(--bg-surface-subtle);
  color: var(--text-muted);
}

.assignee-circle {
  width: 22px;
  height: 22px;
  border-radius: 999px;
  background: #0f172a;
  color: #ffffff;
  font-size: 9.5px;
  font-weight: 600;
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
