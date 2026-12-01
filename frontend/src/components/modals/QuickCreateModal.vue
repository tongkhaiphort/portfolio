<script setup lang="ts">
import { ref, watch } from 'vue'
import { useDashboardState } from '@/composables/useDashboardState'
import type { TaskPriority } from '@/types/dashboard'
import AppIcon from '@/components/icons/AppIcon.vue'

const { createModalMode, addTask, addProject } = useDashboardState()

const taskTitle = ref('')
const taskCode = ref('')
const taskPriority = ref<TaskPriority>('high')
const taskDue = ref('Today 18:00')

const projectTitle = ref('')
const projectSummary = ref('')
const projectStack = ref('Vue 3, Laravel, TypeScript')
const projectUrl = ref('https://novaportfolio.dev')
const projectFeatured = ref(true)

watch(createModalMode, (mode) => {
  if (mode === 'task') {
    taskTitle.value = ''
    taskCode.value = ''
    taskPriority.value = 'high'
    taskDue.value = 'Today 18:00'
  } else if (mode === 'project') {
    projectTitle.value = ''
    projectSummary.value = ''
    projectStack.value = 'Vue 3, Laravel, TypeScript'
    projectUrl.value = 'https://novaportfolio.dev'
    projectFeatured.value = true
  }
})

function handleSubmit(): void {
  if (createModalMode.value === 'task') {
    if (!taskTitle.value.trim()) return
    addTask({
      title: taskTitle.value,
      code: taskCode.value,
      priority: taskPriority.value,
      due_label: taskDue.value,
      is_today: true,
    })
  } else if (createModalMode.value === 'project') {
    if (!projectTitle.value.trim()) return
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
  createModalMode.value = null
}
</script>

<template>
  <Teleport to="body">
    <div v-if="createModalMode" class="modal-backdrop" @click.self="createModalMode = null">
      <div class="modal-card card" role="dialog" aria-modal="true">
        <div class="modal-header">
          <h3 class="modal-title">
            {{ createModalMode === 'task' ? 'Create New Task' : 'Add Portfolio Project' }}
          </h3>
          <button type="button" class="close-btn" @click="createModalMode = null">
            <AppIcon name="close" :size="16" />
          </button>
        </div>

        <form class="modal-form" @submit.prevent="handleSubmit">
          <template v-if="createModalMode === 'task'">
            <label class="field">
              <span class="field-label">Task Title</span>
              <input
                v-model="taskTitle"
                type="text"
                class="field-input"
                placeholder="e.g. Implement WebGL instanced shader"
                required
                autofocus
              />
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

            <label class="field">
              <span class="field-label">Due Window</span>
              <input v-model="taskDue" type="text" class="field-input" placeholder="Today 18:00" />
            </label>
          </template>

          <template v-else>
            <label class="field">
              <span class="field-label">Project Title</span>
              <input
                v-model="projectTitle"
                type="text"
                class="field-input"
                placeholder="e.g. Distributed Query Profiler"
                required
                autofocus
              />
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
            <button type="button" class="btn" @click="createModalMode = null">Cancel</button>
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
  background: rgba(15, 23, 42, 0.52);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 16px;
  z-index: 60;
}

.modal-card {
  width: 100%;
  max-width: 460px;
  padding: 20px;
  box-shadow: var(--shadow-popover);
}

.modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 16px;
}

.modal-title {
  font-size: 15px;
  font-weight: 600;
}

.close-btn {
  width: 28px;
  height: 28px;
  border-radius: 7px;
  border: none;
  background: transparent;
  color: var(--text-muted);
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.close-btn:hover {
  background: var(--bg-surface-subtle);
  color: var(--text-primary);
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
  font-size: 11.5px;
  font-weight: 600;
  color: var(--text-secondary);
}

.field-input {
  width: 100%;
  padding: 8px 10px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface);
  font-size: 13px;
  outline: none;
}

.field-input:focus {
  border-color: var(--text-muted);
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
</style>
