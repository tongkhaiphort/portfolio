<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { useDashboardState, WORKSPACE_TODAY_ISO } from '@/composables/useDashboardState'
import {
  computePointerVelocity,
  createInterruptibleSpring,
  prefersReducedMotion,
  projectMomentum,
  rubberband,
  type VelocitySample,
} from '@/composables/useAppleMotion'
import type { Subtask, TaskAttachment, TaskPriority, TaskStatus } from '@/types/dashboard'
import { triggerPoEvent } from '@/composables/usePoPet'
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
  deleteTask,
  toggleSubtask,
  addSubtask,
  deleteSubtask,
  uploadTaskAttachments,
  downloadTaskAttachment,
  deleteTaskAttachment,
} = useDashboardState()

const draftTitle = ref('')
const draftStatus = ref<TaskStatus>('todo')
const draftPriority = ref<TaskPriority>('high')
const draftCategory = ref('')
const draftStartDate = ref('')
const draftDueDate = ref('')
const draftDescription = ref('')
const draftAssigneeInitials = ref('AR')
const draftAssigneeName = ref('Alex Rivera')
const titleError = ref('')

const addingSubtask = ref(false)
const newSubtaskTitle = ref('')
const attachFileInput = ref<HTMLInputElement | null>(null)
const uploadingAttachment = ref(false)

// Interruptible Apple springs for symmetric right-side entry/exit & 1:1 horizontal swipe dismiss
const offsetX = ref(0)
const panelOpacity = ref(1)
const isDraggingHeader = ref(false)
const isClosing = ref(false)

const slideSpring = createInterruptibleSpring(0)
const opacitySpring = createInterruptibleSpring(1)

let dragPointerId: number | null = null
let grabStartX = 0
let grabStartOffset = 0
let dragStartTime = 0
let velocitySamples: VelocitySample[] = []

function playEnterSpring(): void {
  isClosing.value = false
  if (prefersReducedMotion()) {
    offsetX.value = 0
    panelOpacity.value = 1
    slideSpring.setImmediate(0)
    opacitySpring.setImmediate(1)
    return
  }

  offsetX.value = 24
  panelOpacity.value = 0.01
  slideSpring.setImmediate(24)
  opacitySpring.setImmediate(0.01)
  requestAnimationFrame(() => {
    slideSpring.animateTo(0, {
      dampingRatio: 1.0,
      response: 0.32,
      onUpdate: (v) => {
        offsetX.value = v
      },
    })
    opacitySpring.animateTo(1, {
      dampingRatio: 1.0,
      response: 0.24,
      precision: 0.01,
      onUpdate: (v) => {
        panelOpacity.value = v
      },
    })
  })
}

function closeWithSpring(releaseVx = 0): void {
  if (isClosing.value) return
  isClosing.value = true

  if (prefersReducedMotion()) {
    slideSpring.stop()
    opacitySpring.stop()
    emit('close')
    return
  }

  const targetX = releaseVx > 160 ? 140 : 28
  slideSpring.animateTo(targetX, {
    dampingRatio: releaseVx > 160 ? 0.86 : 1.0,
    response: 0.24,
    velocity: releaseVx,
    onUpdate: (v) => {
      offsetX.value = v
    },
  })
  opacitySpring.animateTo(0, {
    dampingRatio: 1.0,
    response: 0.2,
    precision: 0.01,
    onUpdate: (v) => {
      panelOpacity.value = v
    },
    onComplete: () => {
      emit('close')
    },
  })
}

function onHeaderPointerDown(e: PointerEvent): void {
  if (isDraggingHeader.value) return
  const target = e.target as HTMLElement | null
  if (target?.closest('button')) return

  const headerEl = e.currentTarget as HTMLElement
  headerEl.setPointerCapture(e.pointerId)
  dragPointerId = e.pointerId
  isDraggingHeader.value = true
  isClosing.value = false

  grabStartX = e.clientX
  grabStartOffset = slideSpring.getValue()
  dragStartTime = performance.now()
  velocitySamples = [{ value: e.clientX, time: dragStartTime }]
  slideSpring.stop()
}

function onHeaderPointerMove(e: PointerEvent): void {
  if (!isDraggingHeader.value || dragPointerId !== e.pointerId) return
  const rawDx = grabStartOffset + (e.clientX - grabStartX)
  const nextX = rawDx < 0 ? rubberband(rawDx, 140, 0.45) : rawDx

  slideSpring.setImmediate(nextX)
  offsetX.value = nextX

  const fade = Math.max(0.28, 1 - Math.max(0, nextX) / 280)
  opacitySpring.setImmediate(fade)
  panelOpacity.value = fade

  velocitySamples.push({ value: e.clientX, time: performance.now() })
  if (velocitySamples.length > 8) velocitySamples.shift()
}

function onHeaderPointerUp(e: PointerEvent): void {
  if (!isDraggingHeader.value || dragPointerId !== e.pointerId) return
  const headerEl = e.currentTarget as HTMLElement
  if (headerEl.hasPointerCapture(e.pointerId)) {
    headerEl.releasePointerCapture(e.pointerId)
  }

  isDraggingHeader.value = false
  dragPointerId = null

  const vx = computePointerVelocity(velocitySamples)
  const projectedX = offsetX.value + projectMomentum(vx, 0.992)
  const elapsedMs = Math.max(1, performance.now() - dragStartTime)
  const quickFlickVelocity = (e.clientX - grabStartX) / elapsedMs

  if (projectedX > 125 || (offsetX.value > 20 && quickFlickVelocity > 0.35)) {
    closeWithSpring(Math.max(vx, 220))
    return
  }

  slideSpring.animateTo(0, {
    dampingRatio: Math.abs(vx) > 250 ? 0.85 : 1.0,
    response: 0.32,
    velocity: vx,
    onUpdate: (v) => {
      offsetX.value = v
    },
  })
  opacitySpring.animateTo(1, {
    dampingRatio: 1.0,
    response: 0.24,
    precision: 0.01,
    onUpdate: (v) => {
      panelOpacity.value = v
    },
  })
}

const drawerStyle = computed(() => ({
  transform: `translate3d(${offsetX.value}px, 0, 0)`,
  opacity: panelOpacity.value,
}))

onMounted(() => {
  playEnterSpring()
})

onUnmounted(() => {
  slideSpring.stop()
  opacitySpring.stop()
})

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
  draftCategory.value = t.category_tag ?? ''
  draftStartDate.value = t.start_date ?? ''
  draftDueDate.value = t.due_date ?? ''
  draftDescription.value = t.description ?? ''
  draftAssigneeInitials.value = t.assignee_initials
  draftAssigneeName.value = t.assignee_name
  titleError.value = ''
  addingSubtask.value = false
  newSubtaskTitle.value = ''
}

function clearCategoryTag(): void {
  draftCategory.value = ''
  const t = selectedTask.value
  if (t && (t.category_tag || t.category_id !== null)) {
    updateTask(t.id, { category_tag: '', category_id: null })
  }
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
  if (!t) return
  if (!draftTitle.value.trim()) {
    titleError.value = 'Task title cannot be empty.'
    triggerPoEvent('error')
    return
  }

  updateTask(t.id, {
    title: draftTitle.value.trim(),
    status: draftStatus.value,
    priority: draftPriority.value,
    category_tag: draftCategory.value.trim(),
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

function setQuickDueDate(offsetDays: number | null): void {
  if (offsetDays === null) {
    draftDueDate.value = ''
    return
  }
  const base = new Date(`${WORKSPACE_TODAY_ISO}T00:00:00`)
  base.setDate(base.getDate() + offsetDays)
  const y = base.getFullYear()
  const m = String(base.getMonth() + 1).padStart(2, '0')
  const d = String(base.getDate()).padStart(2, '0')
  draftDueDate.value = `${y}-${m}-${d}`
}

function handleClearCurrentTask(): void {
  const t = selectedTask.value
  if (!t) return
  deleteTask(t.id)
}

async function handleInspectorFilesSelected(event: Event): Promise<void> {
  const input = event.target as HTMLInputElement | null
  const t = selectedTask.value
  if (!t || !input?.files?.length) return
  const files = Array.from(input.files)
  input.value = ''
  uploadingAttachment.value = true
  try {
    await uploadTaskAttachments(t.id, files)
  } finally {
    uploadingAttachment.value = false
  }
}

function formatBytes(bytes: number | null): string {
  if (!bytes || bytes <= 0) return ''
  if (bytes < 1024) return `${bytes} B`
  if (bytes < 1024 * 1024) return `${Math.max(1, Math.round(bytes / 1024))} KB`
  return `${(bytes / (1024 * 1024)).toFixed(1)} MB`
}

function handleDownloadAttachment(att: TaskAttachment): void {
  void downloadTaskAttachment(att)
}

function handleDeleteAttachment(attId: number): void {
  const t = selectedTask.value
  if (!t) return
  deleteTaskAttachment(t.id, attId)
}
</script>

<template>
  <aside
    v-if="selectedTask"
    class="card inspector-panel"
    :class="{ expanded, dragging: isDraggingHeader }"
    :style="drawerStyle"
  >
    <div
      class="inspector-header"
      title="Drag right to close"
      @pointerdown="onHeaderPointerDown"
      @pointermove="onHeaderPointerMove"
      @pointerup="onHeaderPointerUp"
      @pointercancel="onHeaderPointerUp"
    >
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
          @click="closeWithSpring()"
        >
          <AppIcon name="close" :size="14" />
        </button>
      </div>
    </div>

    <div class="inspector-body">
      <label class="field">
        <span class="field-label">TASK TITLE</span>
        <input
          v-model="draftTitle"
          type="text"
          class="field-input title-input"
          :class="{ invalid: Boolean(titleError) }"
          @input="titleError = ''"
        />
        <span v-if="titleError" class="inline-error">{{ titleError }}</span>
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

      <div class="quick-date-row">
        <span class="quick-date-lbl">Quick pick:</span>
        <button type="button" class="qdate-pill" @click="setQuickDueDate(0)">Today</button>
        <button type="button" class="qdate-pill" @click="setQuickDueDate(1)">Tomorrow</button>
        <button type="button" class="qdate-pill" @click="setQuickDueDate(7)">+1 Week</button>
        <button type="button" class="qdate-pill clear" @click="setQuickDueDate(null)">Clear</button>
      </div>

      <div class="field">
        <span class="field-label">CATEGORY (OPTIONAL)</span>
        <div class="category-input-row">
          <input
            v-model="draftCategory"
            type="text"
            list="task-details-category-list"
            class="field-input"
            placeholder="None (e.g. #Coding, #Body)"
          />
          <button
            v-if="draftCategory.trim() || selectedTask.category_tag"
            type="button"
            class="qdate-pill clear cat-clear-btn"
            @click="clearCategoryTag"
          >
            Clear
          </button>
        </div>
        <datalist id="task-details-category-list">
          <option value="#Body" />
          <option value="#Mindset" />
          <option value="#DailyLife" />
          <option value="#Coding" />
          <option value="#API" />
          <option value="#Study" />
          <option value="#Health" />
        </datalist>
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

      <div class="subtasks-section">
        <div class="subtasks-head">
          <span class="field-label">DOCUMENTS ({{ selectedTask.attachments?.length ?? 0 }})</span>
          <input
            ref="attachFileInput"
            type="file"
            multiple
            accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.md,.csv,.json,.rtf,.odt,.ods,.zip,.rar,.7z,.png,.jpg,.jpeg,.webp,.gif"
            class="hidden-attach-input"
            @change="handleInspectorFilesSelected"
          />
          <button
            type="button"
            class="add-sub-btn"
            :disabled="uploadingAttachment"
            @click="attachFileInput?.click()"
          >
            {{ uploadingAttachment ? 'Uploading...' : '+ Attach File' }}
          </button>
        </div>

        <div class="subtasks-list">
          <div
            v-for="att in selectedTask.attachments ?? []"
            :key="att.id"
            class="subtask-row"
          >
            <AppIcon name="file-text" :size="13" class="muted-icon" />
            <button
              type="button"
              class="attachment-link"
              :title="`Download ${att.original_name}`"
              @click="handleDownloadAttachment(att)"
            >
              {{ att.original_name }}
            </button>
            <span v-if="att.size_bytes" class="attachment-size">{{ formatBytes(att.size_bytes) }}</span>
            <button
              type="button"
              class="sub-del"
              title="Remove attachment"
              @click="handleDeleteAttachment(att.id)"
            >
              <AppIcon name="trash" :size="12" />
            </button>
          </div>
          <div v-if="(selectedTask.attachments?.length ?? 0) === 0" class="empty-subs">
            No documents attached.
          </div>
        </div>
      </div>
    </div>

    <div class="inspector-footer">
      <div class="footer-left-actions">
        <button
          type="button"
          class="clear-task-btn"
          title="Clear only this task"
          @click="handleClearCurrentTask"
        >
          <AppIcon name="trash" :size="13" />
          <span>Clear</span>
        </button>
        <button type="button" class="discard-btn" @click="syncDraftFromTask">Discard</button>
      </div>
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
  background: var(--surface-glass-popover);
  backdrop-filter: blur(16px) saturate(180%);
  -webkit-backdrop-filter: blur(16px) saturate(180%);
  border-top: 1px solid var(--glass-edge);
  transform-origin: right center;
  will-change: transform;
  transition: width 220ms cubic-bezier(0.22, 1, 0.36, 1), min-width 220ms cubic-bezier(0.22, 1, 0.36, 1);
}

.inspector-panel.dragging {
  user-select: none;
}

.inspector-panel.expanded {
  width: 400px;
  min-width: 400px;
}

.inspector-header {
  padding: 13px 16px;
  background: var(--surface-glass);
  backdrop-filter: blur(14px);
  -webkit-backdrop-filter: blur(14px);
  box-shadow: 0 6px 14px -8px rgba(14, 74, 128, 0.14);
  cursor: grab;
  touch-action: none;
  display: flex;
  align-items: center;
  justify-content: space-between;
  position: relative;
  z-index: 2;
}

.inspector-header:active {
  cursor: grabbing;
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
  font-size: 13.5px;
  font-weight: 700;
  letter-spacing: -0.015em;
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 4px;
}

.icon-action {
  width: 26px;
  height: 26px;
  border-radius: 7px;
  border: none;
  background: transparent;
  color: var(--text-muted);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  transition: transform 85ms ease-out, background-color 140ms ease, color 140ms ease;
}

.icon-action:hover {
  background: var(--bg-surface-subtle);
  color: var(--text-primary);
}

.icon-action:active {
  transform: scale(0.9);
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
  border-color: var(--accent-primary);
  box-shadow: 0 0 0 3px var(--accent-primary-glow);
}

.field-input.invalid {
  border-color: var(--danger-text);
  box-shadow: 0 0 0 3px var(--danger-bg);
}

.inline-error {
  font-size: 11px;
  font-weight: 500;
  color: var(--danger-text);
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
  border-radius: 7px;
  background: linear-gradient(180deg, var(--accent-primary-top) 0%, var(--accent-primary) 100%);
  border: 1px solid var(--accent-primary-lip);
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.25),
    0 1.5px 0 var(--accent-primary-lip);
  color: #ffffff;
  font-size: 10px;
  font-weight: 700;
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
  background: linear-gradient(180deg, var(--accent-primary-top) 0%, var(--accent-primary) 100%);
  border-color: var(--accent-primary-lip);
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.25),
    0 1.5px 0 var(--accent-primary-lip);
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

.hidden-attach-input {
  display: none;
}

.attachment-link {
  flex: 1;
  min-width: 0;
  border: none;
  background: transparent;
  padding: 0;
  text-align: left;
  font-size: 12px;
  font-weight: 500;
  color: var(--accent-primary);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  cursor: pointer;
}

.attachment-link:hover {
  text-decoration: underline;
}

.attachment-size {
  font-size: 10.5px;
  color: var(--text-subtle);
  flex-shrink: 0;
}

.inspector-footer {
  padding: 12px 16px;
  background: var(--surface-glass);
  backdrop-filter: blur(14px);
  -webkit-backdrop-filter: blur(14px);
  box-shadow: 0 -6px 14px -8px rgba(14, 74, 128, 0.12);
  display: flex;
  align-items: center;
  justify-content: space-between;
  position: relative;
  z-index: 2;
}

.discard-btn {
  border: 1px solid var(--border-color);
  background: linear-gradient(180deg, var(--btn-bg-top) 0%, var(--btn-bg-bottom) 100%);
  border-radius: 8px;
  padding: 6px 12px;
  font-size: 12px;
  font-weight: 600;
  color: var(--text-secondary);
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.65),
    0 2px 0 var(--btn-lip);
  transition: transform 0.12s ease, box-shadow 0.12s ease, color 0.15s ease;
}

.discard-btn:hover {
  color: var(--text-primary);
}

.save-btn {
  height: 32px;
  padding: 0 14px;
}

.footer-left-actions {
  display: inline-flex;
  align-items: center;
  gap: 10px;
}

.clear-task-btn {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  border: 1px solid var(--danger-border);
  background: linear-gradient(180deg, rgba(254, 242, 242, 0.85) 0%, var(--danger-bg) 100%);
  color: var(--danger-text);
  border-radius: 8px;
  padding: 5px 10px;
  font-size: 11.5px;
  font-weight: 600;
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.7),
    0 2px 0 var(--danger-lip);
  transition: transform 85ms ease-out, box-shadow 85ms ease-out;
}

:root[data-theme='dark'] .clear-task-btn {
  background: var(--danger-bg);
}

.clear-task-btn:hover {
  opacity: 0.92;
}

.clear-task-btn:active,
.discard-btn:active,
.qdate-pill:active {
  transform: translateY(1.5px) scale(0.96);
}

.quick-date-row {
  display: flex;
  align-items: center;
  gap: 5px;
  flex-wrap: wrap;
  margin-top: -4px;
}

.quick-date-lbl {
  font-size: 10.5px;
  color: var(--text-subtle);
}

.qdate-pill {
  border: 1px solid var(--border-color);
  background: linear-gradient(180deg, var(--btn-bg-top) 0%, var(--btn-bg-bottom) 100%);
  color: var(--text-secondary);
  border-radius: 6px;
  padding: 2px 8px;
  font-size: 10.5px;
  font-weight: 600;
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.65),
    0 1.5px 0 var(--btn-lip);
  transition: transform 0.1s ease, box-shadow 0.1s ease, color 0.15s ease;
}

.qdate-pill:hover {
  color: var(--text-primary);
  border-color: var(--text-muted);
}

.qdate-pill.clear:hover {
  color: var(--danger-text);
  border-color: var(--danger-border);
}

.category-input-row {
  display: flex;
  align-items: center;
  gap: 6px;
}

.cat-clear-btn {
  height: 32px;
  padding: 0 10px;
  flex-shrink: 0;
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
