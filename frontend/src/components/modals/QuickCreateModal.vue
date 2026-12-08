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
import type { TaskPriority } from '@/types/dashboard'
import { triggerPoEvent } from '@/composables/usePoPet'
import AppIcon from '@/components/icons/AppIcon.vue'

const { createModalMode, activeCalendarDate, addTask, addProject } = useDashboardState()

const taskTitle = ref('')
const taskCode = ref('')
const taskPriority = ref<TaskPriority>('high')
const taskCategory = ref('')
const taskDate = ref(activeCalendarDate.value)
const taskFiles = ref<File[]>([])
const taskFileInput = ref<HTMLInputElement | null>(null)

const projectTitle = ref('')
const projectSummary = ref('')
const projectStack = ref('Vue 3, Laravel, TypeScript')
const projectUrl = ref('https://novaportfolio.dev')
const projectFeatured = ref(true)
const titleError = ref('')

// Interruptible Apple springs for material presentation and 1:1 vertical drag gesture
const presence = ref(0)
const dragY = ref(0)
const isDragging = ref(false)
const isDismissing = ref(false)

const presenceSpring = createInterruptibleSpring(0)
const dragSpring = createInterruptibleSpring(0)

let activePointerId: number | null = null
let grabStartY = 0
let grabStartOffset = 0
let grabStartTime = 0
let velocitySamples: VelocitySample[] = []

function openSheet(): void {
  isDismissing.value = false
  dragY.value = 0
  dragSpring.setImmediate(0)

  if (prefersReducedMotion()) {
    presence.value = 1
    presenceSpring.setImmediate(1)
    return
  }

  presence.value = 0.01
  presenceSpring.setImmediate(0.01)
  requestAnimationFrame(() => {
    presenceSpring.animateTo(1, {
      dampingRatio: 1.0,
      response: 0.34,
      precision: 0.005,
      onUpdate: (v) => {
        presence.value = v
      },
    })
  })
}

function closeSheet(releaseVelocityY = 0): void {
  if (!createModalMode.value || isDismissing.value) return
  isDismissing.value = true

  if (prefersReducedMotion()) {
    presenceSpring.setImmediate(0)
    dragSpring.setImmediate(0)
    createModalMode.value = null
    isDismissing.value = false
    return
  }

  const targetOffset = releaseVelocityY > 120 ? 180 : 22
  dragSpring.animateTo(targetOffset, {
    dampingRatio: releaseVelocityY > 120 ? 0.85 : 1.0,
    response: 0.26,
    velocity: releaseVelocityY,
    onUpdate: (v) => {
      dragY.value = v
    },
  })

  presenceSpring.animateTo(0, {
    dampingRatio: 1.0,
    response: 0.22,
    precision: 0.01,
    onUpdate: (v) => {
      presence.value = v
    },
    onComplete: () => {
      createModalMode.value = null
      isDismissing.value = false
    },
  })
}

watch(createModalMode, (mode) => {
  titleError.value = ''
  if (mode === 'task') {
    taskTitle.value = ''
    taskCode.value = ''
    taskPriority.value = 'high'
    taskCategory.value = ''
    taskDate.value = activeCalendarDate.value
    taskFiles.value = []
    if (taskFileInput.value) taskFileInput.value.value = ''
    openSheet()
  } else if (mode === 'project') {
    projectTitle.value = ''
    projectSummary.value = ''
    projectStack.value = 'Vue 3, Laravel, TypeScript'
    projectUrl.value = 'https://novaportfolio.dev'
    projectFeatured.value = true
    openSheet()
  }
})

function onHeaderPointerDown(e: PointerEvent): void {
  if (isDragging.value) return
  const target = e.target as HTMLElement | null
  if (target?.closest('button, input, select, textarea')) return

  const headerEl = e.currentTarget as HTMLElement
  headerEl.setPointerCapture(e.pointerId)
  activePointerId = e.pointerId
  isDragging.value = true
  isDismissing.value = false

  // Grab directly from current live transform (interruptible mid-flight)
  grabStartY = e.clientY
  grabStartOffset = dragSpring.getValue()
  grabStartTime = performance.now()
  velocitySamples = [{ value: e.clientY, time: grabStartTime }]
  dragSpring.stop()
}

function onHeaderPointerMove(e: PointerEvent): void {
  if (!isDragging.value || activePointerId !== e.pointerId) return
  const rawDelta = grabStartOffset + (e.clientY - grabStartY)
  const nextY = rawDelta < 0 ? rubberband(rawDelta, 150, 0.55) : rawDelta

  dragSpring.setImmediate(nextY)
  dragY.value = nextY

  // Gently lift dimming scrim proportional to downward dismiss travel
  const scrimFactor = Math.max(0.25, 1 - Math.max(0, nextY) / 420)
  presenceSpring.setImmediate(scrimFactor)
  presence.value = scrimFactor

  velocitySamples.push({ value: e.clientY, time: performance.now() })
  if (velocitySamples.length > 8) velocitySamples.shift()
}

function onHeaderPointerUp(e: PointerEvent): void {
  if (!isDragging.value || activePointerId !== e.pointerId) return
  const headerEl = e.currentTarget as HTMLElement
  if (headerEl.hasPointerCapture(e.pointerId)) {
    headerEl.releasePointerCapture(e.pointerId)
  }

  isDragging.value = false
  activePointerId = null

  const releaseVelocity = computePointerVelocity(velocitySamples)
  const projectedEnd = dragY.value + projectMomentum(releaseVelocity, 0.992)
  const elapsedMs = Math.max(1, performance.now() - grabStartTime)
  const quickFlickVelocity = (e.clientY - grabStartY) / elapsedMs

  if (projectedEnd > 110 || (dragY.value > 18 && quickFlickVelocity > 0.35)) {
    closeSheet(Math.max(releaseVelocity, 220))
    return
  }

  // Interrupt and spring smoothly back from release velocity without brick-walling
  dragSpring.animateTo(0, {
    dampingRatio: Math.abs(releaseVelocity) > 280 ? 0.84 : 1.0,
    response: 0.34,
    velocity: releaseVelocity,
    onUpdate: (v) => {
      dragY.value = v
    },
  })
  presenceSpring.animateTo(1, {
    dampingRatio: 1.0,
    response: 0.28,
    precision: 0.005,
    onUpdate: (v) => {
      presence.value = v
    },
  })
}

const backdropStyle = computed(() => ({
  opacity: presence.value,
}))

const sheetStyle = computed(() => {
  const scale = 0.94 + 0.06 * presence.value
  const enterLift = (1 - presence.value) * 18
  return {
    transform: `translate3d(0, ${dragY.value + enterLift}px, 0) scale(${scale})`,
    opacity: presence.value,
  }
})

function onWindowKeydown(event: KeyboardEvent): void {
  if (event.key === 'Escape' && createModalMode.value) {
    closeSheet()
  }
}

onMounted(() => {
  window.addEventListener('keydown', onWindowKeydown)
})

onUnmounted(() => {
  window.removeEventListener('keydown', onWindowKeydown)
  presenceSpring.stop()
  dragSpring.stop()
})

function formatDateLabel(iso: string): string {
  if (!iso) return 'Due Today'
  if (iso === WORKSPACE_TODAY_ISO) return 'Due Today'
  const parsed = new Date(`${iso}T00:00:00`)
  if (Number.isNaN(parsed.getTime())) return iso
  return parsed.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })
}

function onTaskFilesSelected(event: Event): void {
  const input = event.target as HTMLInputElement | null
  if (!input?.files?.length) return
  const existingNames = new Set(taskFiles.value.map((f) => `${f.name}:${f.size}`))
  const next = [...taskFiles.value]
  Array.from(input.files).forEach((file) => {
    const sig = `${file.name}:${file.size}`
    if (!existingNames.has(sig) && next.length < 10) {
      next.push(file)
      existingNames.add(sig)
    }
  })
  taskFiles.value = next
  input.value = ''
}

function removeTaskFile(idx: number): void {
  taskFiles.value = taskFiles.value.filter((_, i) => i !== idx)
}

function formatFileSize(bytes: number): string {
  if (bytes < 1024) return `${bytes} B`
  if (bytes < 1024 * 1024) return `${Math.max(1, Math.round(bytes / 1024))} KB`
  return `${(bytes / (1024 * 1024)).toFixed(1)} MB`
}

function handleSubmit(): void {
  if (createModalMode.value === 'task') {
    if (!taskTitle.value.trim()) {
      titleError.value = 'Please enter a task title.'
      triggerPoEvent('error')
      return
    }
    addTask({
      title: taskTitle.value,
      code: taskCode.value,
      priority: taskPriority.value,
      category_tag: taskCategory.value.trim(),
      start_date: taskDate.value || WORKSPACE_TODAY_ISO,
      due_date: taskDate.value || WORKSPACE_TODAY_ISO,
      due_label: formatDateLabel(taskDate.value),
      is_today: true,
      files: taskFiles.value,
    })
  } else if (createModalMode.value === 'project') {
    if (!projectTitle.value.trim()) {
      titleError.value = 'Please enter a project title.'
      triggerPoEvent('error')
      return
    }
    addProject({
      title: projectTitle.value,
      summary: projectSummary.value,
      tech_stack: projectStack.value
        .split(',')
        .map((s) => s.trim())
        .filter(Boolean),
      live_url: projectUrl.value,
      is_featured: projectFeatured.value,
    })
  }
  closeSheet()
}
</script>

<template>
  <Teleport to="body">
    <div
      v-if="createModalMode"
      class="modal-backdrop"
      :style="backdropStyle"
      @click.self="closeSheet()"
    >
      <div
        class="modal-card card"
        :class="{ dragging: isDragging }"
        :style="sheetStyle"
        role="dialog"
        aria-modal="true"
      >
        <div
          class="sheet-drag-zone"
          @pointerdown="onHeaderPointerDown"
          @pointermove="onHeaderPointerMove"
          @pointerup="onHeaderPointerUp"
          @pointercancel="onHeaderPointerUp"
        >
          <div class="sheet-grabber" aria-hidden="true" />
          <div class="modal-header">
            <h3 class="modal-title">
              {{ createModalMode === 'task' ? 'Create New Task' : 'Add Portfolio Project' }}
            </h3>
            <button type="button" class="close-btn" @click="closeSheet()">
              <AppIcon name="close" :size="16" />
            </button>
          </div>
        </div>

        <form class="modal-form" novalidate @submit.prevent="handleSubmit">
          <template v-if="createModalMode === 'task'">
            <label class="field">
              <span class="field-label">Task Title</span>
              <input
                v-model="taskTitle"
                type="text"
                class="field-input"
                :class="{ invalid: Boolean(titleError) }"
                placeholder="e.g. Implement WebGL instanced shader"
                autofocus
                @input="titleError = ''"
              />
              <span v-if="titleError" class="inline-error">{{ titleError }}</span>
            </label>

            <div class="field-row">
              <label class="field">
                <span class="field-label">Ticket Code</span>
                <input
                  v-model="taskCode"
                  type="text"
                  class="field-input mono"
                  placeholder="FE-412"
                />
              </label>

              <label class="field">
                <span class="field-label">Priority</span>
                <select v-model="taskPriority" class="field-input">
                  <option value="urgent">Urgent</option>
                  <option value="high">High</option>
                  <option value="normal">Normal</option>
                  <option value="low">Low</option>
                </select>
              </label>
            </div>

            <div class="field-row">
              <label class="field">
                <span class="field-label">Category</span>
                <input
                  v-model="taskCategory"
                  type="text"
                  list="task-category-suggestions"
                  class="field-input"
                  placeholder="Optional (e.g. #Body, #Mindset, #DailyLife)"
                />
                <datalist id="task-category-suggestions">
                  <option value="#Body" />
                  <option value="#Health" />
                  <option value="#Mindset" />
                  <option value="#Study" />
                  <option value="#DailyLife" />
                  <option value="#Social" />
                  <option value="#Home" />
                  <option value="#Finance" />
                  <option value="#Coding" />
                  <option value="#Frontend" />
                  <option value="#API" />
                  <option value="#Security" />
                  <option value="#DesignOps" />
                  <option value="#Assets" />
                </datalist>
                <div class="cat-chip-row">
                  <button
                    v-for="tag in ['#Body', '#Mindset', '#DailyLife', '#Social', '#Health', '#Study', '#Coding']"
                    :key="tag"
                    type="button"
                    class="cat-chip"
                    :class="{ active: taskCategory.trim().toLowerCase() === tag.toLowerCase() }"
                    @click="taskCategory = taskCategory.trim().toLowerCase() === tag.toLowerCase() ? '' : tag"
                  >
                    {{ tag }}
                  </button>
                </div>
              </label>

              <label class="field">
                <span class="field-label">Due Date</span>
                <input v-model="taskDate" type="date" class="field-input" />
              </label>
            </div>

            <div class="field">
              <span class="field-label">Documents / Files (optional)</span>
              <input
                ref="taskFileInput"
                type="file"
                multiple
                accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.md,.csv,.json,.rtf,.odt,.ods,.zip,.rar,.7z,.png,.jpg,.jpeg,.webp,.gif"
                class="hidden-file-input"
                @change="onTaskFilesSelected"
              />
              <button
                type="button"
                class="attach-picker-btn"
                @click="taskFileInput?.click()"
              >
                <AppIcon name="paperclip" :size="14" />
                <span>Attach PDF, document, or image</span>
              </button>
              <div v-if="taskFiles.length > 0" class="selected-files-list">
                <div v-for="(file, idx) in taskFiles" :key="`${file.name}-${idx}`" class="selected-file-chip">
                  <AppIcon name="file-text" :size="12" />
                  <span class="selected-file-name">{{ file.name }}</span>
                  <span class="selected-file-size">{{ formatFileSize(file.size) }}</span>
                  <button
                    type="button"
                    class="selected-file-remove"
                    title="Remove file"
                    @click="removeTaskFile(idx)"
                  >
                    <AppIcon name="close" :size="11" />
                  </button>
                </div>
              </div>
            </div>
          </template>

          <template v-else>
            <label class="field">
              <span class="field-label">Project Title</span>
              <input
                v-model="projectTitle"
                type="text"
                class="field-input"
                :class="{ invalid: Boolean(titleError) }"
                placeholder="e.g. Distributed Query Profiler"
                autofocus
                @input="titleError = ''"
              />
              <span v-if="titleError" class="inline-error">{{ titleError }}</span>
            </label>

            <label class="field">
              <span class="field-label">Summary</span>
              <textarea
                v-model="projectSummary"
                rows="3"
                class="field-input"
                placeholder="Short architectural summary for the showcase card..."
              />
            </label>

            <label class="field">
              <span class="field-label">Tech Stack (comma separated)</span>
              <input v-model="projectStack" type="text" class="field-input" />
            </label>

            <label class="field">
              <span class="field-label">Live URL</span>
              <input v-model="projectUrl" type="url" class="field-input" />
            </label>

            <label class="checkbox-field">
              <input v-model="projectFeatured" type="checkbox" />
              <span>Set as Featured Showcase on Dashboard</span>
            </label>
          </template>

          <div class="modal-actions">
            <button type="button" class="btn" @click="closeSheet()">Cancel</button>
            <button type="submit" class="btn btn-primary">
              {{ createModalMode === 'task' ? 'Create Task' : 'Publish Project' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </Teleport>
</template>

<style scoped>
.modal-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(10, 26, 48, 0.44);
  backdrop-filter: blur(8px);
  -webkit-backdrop-filter: blur(8px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 16px;
  z-index: 60;
}

.modal-card {
  width: 100%;
  max-width: 460px;
  padding: 10px 20px 20px;
  background: var(--surface-glass-popover);
  backdrop-filter: blur(16px) saturate(180%);
  -webkit-backdrop-filter: blur(16px) saturate(180%);
  border-top: 1px solid var(--glass-edge);
  box-shadow: var(--shadow-popover);
  transform-origin: center center;
  will-change: transform;
}

.modal-card.dragging {
  user-select: none;
}

.sheet-drag-zone {
  cursor: grab;
  touch-action: none;
  padding-top: 4px;
}

.sheet-drag-zone:active {
  cursor: grabbing;
}

.sheet-grabber {
  width: 36px;
  height: 4px;
  border-radius: 999px;
  background: var(--border-color);
  margin: 0 auto 10px;
}

.modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 14px;
}

.modal-title {
  font-size: 15.5px;
  font-weight: 700;
  letter-spacing: -0.02em;
  line-height: 1.25;
}

.close-btn {
  width: 28px;
  height: 28px;
  border-radius: 8px;
  border: 1px solid transparent;
  background: transparent;
  color: var(--text-muted);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  transition: transform 85ms ease-out, background-color 140ms ease, color 140ms ease;
}

.close-btn:hover {
  background: var(--bg-surface-subtle);
  color: var(--text-primary);
}

.close-btn:active {
  transform: scale(0.92);
}

.modal-form {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.field-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.field-label {
  font-size: 11px;
  font-weight: 600;
  letter-spacing: 0.03em;
  color: var(--text-secondary);
}

.field-input {
  width: 100%;
  padding: 8px 10px;
  border-radius: 9px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface);
  font-size: 13px;
  outline: none;
  transition: border-color 140ms ease, box-shadow 140ms ease;
}

.field-input:focus {
  border-color: var(--accent-primary);
  box-shadow: 0 0 0 3px var(--accent-primary-glow);
}

.cat-chip-row {
  display: flex;
  flex-wrap: wrap;
  gap: 5px;
  margin-top: 4px;
}

.cat-chip {
  padding: 2px 7px;
  border-radius: 999px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
  color: var(--text-secondary);
  font-size: 11px;
  font-weight: 600;
  cursor: pointer;
}

.cat-chip.active,
.cat-chip:hover {
  border-color: var(--accent-primary);
  color: var(--text-primary);
  background: rgba(59, 130, 246, 0.14);
}

.field-input.invalid {
  border-color: var(--danger-text);
  box-shadow: 0 0 0 3px var(--danger-bg);
}

.inline-error {
  font-size: 11.5px;
  font-weight: 500;
  color: var(--danger-text);
}

.checkbox-field {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 12.5px;
  color: var(--text-secondary);
  cursor: pointer;
}

.modal-actions {
  margin-top: 6px;
  display: flex;
  justify-content: flex-end;
  gap: 8px;
}

.hidden-file-input {
  display: none;
}

.attach-picker-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  width: 100%;
  padding: 9px 12px;
  border-radius: 9px;
  border: 1px dashed var(--border-color);
  background: var(--bg-surface-subtle);
  color: var(--text-secondary);
  font-size: 12.5px;
  font-weight: 500;
  cursor: pointer;
  transition: border-color 140ms ease, color 140ms ease, background 140ms ease;
}

.attach-picker-btn:hover {
  border-color: var(--accent-primary);
  color: var(--text-primary);
  background: var(--bg-surface);
}

.selected-files-list {
  display: flex;
  flex-direction: column;
  gap: 5px;
  margin-top: 4px;
}

.selected-file-chip {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 5px 8px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface);
  font-size: 12px;
}

.selected-file-name {
  flex: 1;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  color: var(--text-primary);
}

.selected-file-size {
  font-size: 11px;
  color: var(--text-muted);
}

.selected-file-remove {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border: none;
  background: transparent;
  color: var(--text-muted);
  cursor: pointer;
  padding: 2px;
}

.selected-file-remove:hover {
  color: var(--danger-text);
}
</style>
