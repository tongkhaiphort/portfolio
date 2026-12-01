<script setup lang="ts">
import { ref, watch } from 'vue'
import { useDashboardState } from '@/composables/useDashboardState'
import type { Subtask, TaskPriority, TaskStatus } from '@/types/dashboard'
import AppIcon from '@/components/icons/AppIcon.vue'

const emit = defineEmits<{
  close: []
  toggleExpand: []
}>()

defineProps<{
  expanded?: boolean
}>()

const {
  selectedTask,
  updateTask,
  toggleSubtask,
  addSubtask,
  deleteSubtask,
} = useDashboardState()

const draftTitle = ref('')
const draftStatus = ref<TaskStatus>('todo')
const draftPriority = ref<TaskPriority>('high')
const draftStartDate = ref('')
const draftDueDate = ref('')
const draftDescription = ref('')
const draftAssigneeInitials = ref('AR')
const draftAssigneeName = ref('Alex Rivera')

const addingSubtask = ref(false)
const newSubtaskTitle = ref('')

const assignees = [
  { initials: 'AR', name: 'Alex Rivera' },
  { initials: 'MK', name: 'Marcus Kim' },
  { initials: 'SL', name: 'Sofia Lindqvist' },
]

function syncDraftFromTask(): void {
  const t = selectedTask.value
  if (!t) return
  draftTitle.value = t.title
  draftStatus.value = t.status
  draftPriority.value = t.priority
  draftStartDate.value = t.start_date ?? ''
  draftDueDate.value = t.due_date ?? ''
  draftDescription.value = t.description ?? ''
  draftAssigneeInitials.value = t.assignee_initials
  draftAssigneeName.value = t.assignee_name
  addingSubtask.value = false
  newSubtaskTitle.value = ''
}

watch(selectedTask, syncDraftFromTask, { immediate: true })

function cycleAssignee(): void {
  const idx = assignees.findIndex((a) => a.initials === draftAssigneeInitials.value)
  const next = assignees[(idx + 1) % assignees.length] ?? assignees[0]!
  draftAssigneeInitials.value = next.initials
  draftAssigneeName.value = next.name
}

function formatDueLabel(dateStr: string): string {
  if (!dateStr) return 'No due date'
  const parsed = new Date(`${dateStr}T00:00:00`)
  if (Number.isNaN(parsed.getTime())) return dateStr
  return parsed.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })
}

function handleSave(): void {
  const t = selectedTask.value
  if (!t || !draftTitle.value.trim()) return

  updateTask(t.id, {
    title: draftTitle.value.trim(),
    status: draftStatus.value,
    priority: draftPriority.value,
    start_date: draftStartDate.value || null,
    due_date: draftDueDate.value || null,
    due_label: draftStatus.value === 'done' ? 'Completed today' : formatDueLabel(draftDueDate.value),
    description: draftDescription.value.trim() || null,
    assignee_initials: draftAssigneeInitials.value,
    assignee_name: draftAssigneeName.value,
  })
}

function handleAddSubtask(): void {
  const t = selectedTask.value
  if (!t || !newSubtaskTitle.value.trim()) return
  addSubtask(t.id, newSubtaskTitle.value)
  newSubtaskTitle.value = ''
  addingSubtask.value = false
}

function handleToggleSubtask(sub: Subtask): void {
  const t = selectedTask.value
  if (!t) return
  toggleSubtask(t.id, sub.id)
}

function handleDeleteSubtask(subId: number): void {
  const t = selectedTask.value
  if (!t) return
  deleteSubtask(t.id, subId)
}
</script>

<template>
  <aside v-if="selectedTask" class="card inspector-panel" :class="{ expanded }">
    <div class="inspector-header">
      <div class="header-left">
        <AppIcon name="panel-left" :size="15" class="muted-icon" />
        <h3 class="panel-title">Task Details</h3>
      </div>

      <div class="header-actions">
        <button
          type="button"
          class="icon-action"
          title="Toggle panel width"
          @click="emit('toggleExpand')"
        >
          <AppIcon name="maximize" :size="13" />
        </button>
        <button
          type="button"
          class="icon-action"
          title="Close details"
          @click="emit('close')"
        >
          <AppIcon name="close" :size="14" />
        </button>
      </div>
    </div>

    <div class="inspector-body">
      <label class="field">
        <span class="field-label">TASK TITLE</span>
        <input v-model="draftTitle" type="text" class="field-input title-input" />
      </label>

      <div class="two-col">
        <label class="field">
          <span class="field-label">STATUS</span>
          <select v-model="draftStatus" class="field-input">
            <option value="todo">To Do</option>
            <option value="in_progress">In Progress</option>
            <option value="done">Completed</option>
          </select>
        </label>

        <label class="field">
          <span class="field-label">PRIORITY</span>
          <select v-model="draftPriority" class="field-input">
            <option value="urgent">Urgent</option>
            <option value="high">High</option>
            <option value="medium">Med</option>
            <option value="normal">Normal</option>
            <option value="low">Low</option>
          </select>
        </label>
      </div>

      <div class="two-col">
        <label class="field">
          <span class="field-label">START DATE</span>
          <input v-model="draftStartDate" type="date" class="field-input mono-date" />
        </label>

        <label class="field">
          <span class="field-label">DUE DATE</span>
          <input v-model="draftDueDate" type="date" class="field-input mono-date" />
        </label>
      </div>

      <div class="assignee-bar">
        <div class="assignee-info">
          <span class="assignee-avatar">{{ draftAssigneeInitials }}</span>
          <span class="assignee-name">{{ draftAssigneeName }}</span>
        </div>
        <button type="button" class="change-link" @click="cycleAssignee">Change</button>
      </div>

      <label class="field">
        <span class="field-label">DESCRIPTION</span>
        <textarea
          v-model="draftDescription"
          rows="3"
          class="field-input desc-area"
          placeholder="Add a detailed description..."
        />
      </label>

      <div class="subtasks-section">
        <div class="subtasks-head">
          <span class="field-label">SUBTASKS ({{ selectedTask.subtasks.length }})</span>
          <button type="button" class="add-sub-btn" @click="addingSubtask = !addingSubtask">
            + Add Subtask
          </button>
        </div>

        <form v-if="addingSubtask" class="new-sub-form" @submit.prevent="handleAddSubtask">
          <input
            v-model="newSubtaskTitle"
            type="text"
            class="field-input"
            placeholder="Subtask title..."
            autofocus
          />
          <button type="submit" class="btn btn-primary sub-save">Add</button>
        </form>

        <div class="subtasks-list">
          <div
            v-for="sub in selectedTask.subtasks"
            :key="sub.id"
            class="subtask-row"
          >
            <button
              type="button"
              class="sub-check"
              :class="{ checked: sub.is_completed }"
              @click="handleToggleSubtask(sub)"
            >
              <AppIcon v-if="sub.is_completed" name="check" :size="10" :stroke-width="2.6" />
            </button>
            <span class="sub-text" :class="{ done: sub.is_completed }">{{ sub.title }}</span>
            <button
              type="button"
              class="sub-del"
              title="Remove subtask"
              @click="handleDeleteSubtask(sub.id)"
            >
              <AppIcon name="trash" :size="12" />
            </button>
          </div>
          <div v-if="selectedTask.subtasks.length === 0 && !addingSubtask" class="empty-subs">
            No subtasks yet.
          </div>
        </div>
      </div>
    </div>

    <div class="inspector-footer">
      <button type="button" class="discard-btn" @click="syncDraftFromTask">Discard</button>
      <button type="button" class="btn btn-primary save-btn" @click="handleSave">
        <AppIcon name="check" :size="13" />
        <span>Save Task</span>
      </button>
    </div>
  </aside>
</template>

<style scoped>
.inspector-panel {
  width: 318px;
  min-width: 318px;
  display: flex;
  flex-direction: column;
  position: sticky;
  top: 74px;
  max-height: calc(100vh - 96px);
  overflow: hidden;
  transition: width 0.18s ease, min-width 0.18s ease;
}

.inspector-panel.expanded {
  width: 400px;
  min-width: 400px;
}

.inspector-header {
  padding: 13px 16px;
  border-bottom: 1px solid var(--border-subtle);
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 8px;
}

.muted-icon {
  color: var(--text-muted);
}

.panel-title {
  font-size: 13px;
  font-weight: 600;
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 4px;
}

.icon-action {
  width: 26px;
  height: 26px;
  border-radius: 6px;
  border: none;
  background: transparent;
  color: var(--text-muted);
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.icon-action:hover {
  background: var(--bg-surface-subtle);
  color: var(--text-primary);
}

.inspector-body {
  padding: 14px 16px;
  overflow-y: auto;
  display: flex;
  flex-direction: column;
  gap: 12px;
  flex: 1;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.field-label {
  font-size: 10px;
  font-weight: 600;
  letter-spacing: 0.06em;
  color: var(--text-muted);
}

.field-input {
  width: 100%;
  padding: 7px 10px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface);
  font-size: 12.5px;
  color: var(--text-primary);
  outline: none;
}

.field-input:focus {
  border-color: var(--text-muted);
}

.title-input {
  font-weight: 600;
  font-size: 13px;
}

.two-col {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 8px;
}

.mono-date {
  font-size: 12px;
}

.desc-area {
  resize: vertical;
  min-height: 70px;
}

.assignee-bar {
  padding: 8px 10px;
  border-radius: 9px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.assignee-info {
  display: flex;
  align-items: center;
  gap: 8px;
}

.assignee-avatar {
  width: 24px;
  height: 24px;
  border-radius: 6px;
  background: #0f172a;
  color: #ffffff;
  font-size: 10px;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.assignee-name {
  font-size: 12.5px;
  font-weight: 500;
}

.change-link {
  border: none;
  background: transparent;
  font-size: 11.5px;
  font-weight: 500;
  color: var(--text-muted);
}

.change-link:hover {
  color: var(--text-primary);
}

.subtasks-section {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.subtasks-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.add-sub-btn {
  border: none;
  background: transparent;
  font-size: 11.5px;
  font-weight: 600;
  color: var(--text-primary);
}

.new-sub-form {
  display: flex;
  gap: 6px;
}

.sub-save {
  height: 32px;
  padding: 0 10px;
}

.subtasks-list {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.subtask-row {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 7px 9px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface);
}

.sub-check {
  width: 15px;
  height: 15px;
  border-radius: 4px;
  border: 1.5px solid #cbd5e1;
  background: var(--bg-surface);
  color: #ffffff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.sub-check.checked {
  background: #0f172a;
  border-color: #0f172a;
}

.sub-text {
  flex: 1;
  font-size: 12px;
  color: var(--text-primary);
  line-height: 1.3;
}

.sub-text.done {
  text-decoration: line-through;
  color: var(--text-subtle);
}

.sub-del {
  border: none;
  background: transparent;
  color: var(--text-subtle);
  display: inline-flex;
  padding: 2px;
}

.sub-del:hover {
  color: var(--danger-text);
}

.empty-subs {
  font-size: 12px;
  color: var(--text-subtle);
  padding: 6px 0;
}

.inspector-footer {
  padding: 12px 16px;
  border-top: 1px solid var(--border-subtle);
  display: flex;
  align-items: center;
  justify-content: space-between;
  background: var(--bg-surface);
}

.discard-btn {
  border: none;
  background: transparent;
  font-size: 12.5px;
  font-weight: 500;
  color: var(--text-muted);
}

.discard-btn:hover {
  color: var(--text-primary);
}

.save-btn {
  height: 32px;
  padding: 0 14px;
}

@media (max-width: 1180px) {
  .inspector-panel,
  .inspector-panel.expanded {
    width: 100%;
    min-width: 0;
    position: static;
    max-height: none;
  }
}
</style>
