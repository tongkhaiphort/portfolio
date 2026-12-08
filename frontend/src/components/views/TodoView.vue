<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { useDashboardState, WORKSPACE_TODAY_ISO } from '@/composables/useDashboardState'
import type { Task, TaskPriority, TaskStatus } from '@/types/dashboard'
import AppIcon from '@/components/icons/AppIcon.vue'
import TaskDetailsPanel from '@/components/todo/TaskDetailsPanel.vue'
import DateFilterPicker, { type DateFilterPreset } from '@/components/todo/DateFilterPicker.vue'

const {
  tasks,
  totalTasksCount,
  clearedTasksCount,
  todoViewMode,
  todoGroupBy,
  selectedTaskId,
  createModalMode,
  canUndoTaskClear,
  setNav,
  selectTask,
  setActiveCalendarDate,
  moveTaskStatus,
  addTask,
  toggleTaskDone,
  deleteTask,
  clearTasksByStatus,
  clearAllTasks,
  clearAllTaskCategories,
  restoreTasks,
} = useDashboardState()

const filterInputRef = ref<HTMLInputElement | null>(null)
const textFilter = ref('')
const priorityFilter = ref<TaskPriority | 'all'>('all')
const categoryFilter = ref<string>('all')
const duePreset = ref<DateFilterPreset>('all')
const selectedDateFilter = ref<string | null>(null)

watch([duePreset, selectedDateFilter], ([preset, dateIso]) => {
  if (preset === 'exact' && dateIso) {
    setActiveCalendarDate(dateIso)
  } else if (preset === 'today') {
    setActiveCalendarDate(WORKSPACE_TODAY_ISO)
  }
})
const confirmClearAll = ref(false)
const showFilterBar = ref(true)
const inspectorOpen = ref(false)
const inspectorExpanded = ref(false)

const expandedColumns = ref<Record<string, boolean>>({})
const inlineAddingCol = ref<string | null>(null)
const inlineTaskTitle = ref('')
const draggingTaskId = ref<number | null>(null)
const dragOverColumn = ref<string | null>(null)

const categoryOptions = computed(() => {
  const set = new Set<string>()
  tasks.value.forEach((t) => {
    if (t.category_tag) set.add(t.category_tag)
  })
  return Array.from(set)
})

watch(categoryOptions, (options) => {
  if (categoryFilter.value !== 'all' && !options.includes(categoryFilter.value)) {
    categoryFilter.value = 'all'
  }
  if (todoGroupBy.value === 'category' && options.length === 0) {
    todoGroupBy.value = 'status'
  }
})

const allTaskDates = computed(() => {
  const dates: string[] = []
  tasks.value.forEach((t) => {
    if (t.due_date) dates.push(t.due_date)
    if (t.start_date) dates.push(t.start_date)
  })
  return dates
})

const hasActiveFilters = computed(
  () =>
    textFilter.value.trim() !== '' ||
    priorityFilter.value !== 'all' ||
    categoryFilter.value !== 'all' ||
    duePreset.value !== 'all',
)

const filteredTasks = computed(() => {
  const q = textFilter.value.trim().toLowerCase()
  return tasks.value
    .filter((task) => {
      if (q) {
        const hit =
          task.title.toLowerCase().includes(q) ||
          task.code.toLowerCase().includes(q) ||
          task.category_tag.toLowerCase().includes(q)
        if (!hit) return false
      }
      if (priorityFilter.value !== 'all') {
        if (priorityFilter.value === 'medium') {
          if (task.priority !== 'medium' && task.priority !== 'normal') return false
        } else if (task.priority !== priorityFilter.value) {
          return false
        }
      }
      if (categoryFilter.value !== 'all' && task.category_tag !== categoryFilter.value) {
        return false
      }
      if (duePreset.value === 'overdue' && !(task.is_overdue && task.status !== 'done')) {
        return false
      }
      if (duePreset.value === 'today') {
        const matchesToday =
          task.is_today || task.due_date === WORKSPACE_TODAY_ISO || task.start_date === WORKSPACE_TODAY_ISO
        if (!matchesToday) return false
      }
      if (duePreset.value === 'upcoming' && (task.status === 'done' || task.is_overdue)) {
        return false
      }
      if (duePreset.value === 'exact' && selectedDateFilter.value) {
        const matchesExact =
          task.due_date === selectedDateFilter.value || task.start_date === selectedDateFilter.value
        if (!matchesExact) return false
      }
      return true
    })
    .sort((a, b) => (a.kanban_order ?? 99) - (b.kanban_order ?? 99))
})

interface KanbanColumn {
  key: string
  label: string
  statusValue: TaskStatus
  dotClass: string
  defaultVisible: number
  isCompletedCol?: boolean
  tasks: Task[]
}

const columns = computed<KanbanColumn[]>(() => {
  if (todoGroupBy.value === 'priority') {
    const groups: Array<{ key: string; label: string; prio: TaskPriority[]; dotClass: string }> = [
      { key: 'urgent', label: 'Urgent', prio: ['urgent'], dotClass: 'dot-rose' },
      { key: 'high', label: 'High Priority', prio: ['high'], dotClass: 'dot-amber' },
      { key: 'normal', label: 'Med & Low', prio: ['medium', 'normal', 'low'], dotClass: 'dot-slate' },
    ]
    return groups.map((g) => ({
      key: g.key,
      label: g.label,
      statusValue: 'todo',
      dotClass: g.dotClass,
      defaultVisible: 4,
      tasks: filteredTasks.value.filter((t) => g.prio.includes(t.priority)),
    }))
  }

  if (todoGroupBy.value === 'category') {
    return categoryOptions.value.slice(0, 3).map((tag) => ({
      key: tag,
      label: tag,
      statusValue: 'todo',
      dotClass: 'dot-slate',
      defaultVisible: 4,
      tasks: filteredTasks.value.filter((t) => t.category_tag === tag),
    }))
  }

  return [
    {
      key: 'todo',
      label: 'To Do',
      statusValue: 'todo',
      dotClass: 'dot-slate',
      defaultVisible: 2,
      tasks: filteredTasks.value.filter((t) => t.status === 'todo'),
    },
    {
      key: 'in_progress',
      label: 'In Progress',
      statusValue: 'in_progress',
      dotClass: 'dot-blue',
      defaultVisible: 3,
      tasks: filteredTasks.value.filter((t) => t.status === 'in_progress'),
    },
    {
      key: 'done',
      label: 'Completed',
      statusValue: 'done',
      dotClass: 'dot-green',
      defaultVisible: 2,
      isCompletedCol: true,
      tasks: filteredTasks.value.filter((t) => t.status === 'done'),
    },
  ]
})

const openTasksCount = computed(
  () => tasks.value.filter((t) => t.status !== 'done' && t.status !== 'cancelled').length,
)

function visibleTasksForColumn(col: KanbanColumn): Task[] {
  if (hasActiveFilters.value || expandedColumns.value[col.key]) {
    return col.tasks
  }
  return col.tasks.slice(0, col.defaultVisible)
}

function openTaskDetails(task: Task): void {
  selectTask(task.id)
  inspectorOpen.value = true
}

function togglePriorityFilter(prio: TaskPriority): void {
  priorityFilter.value = priorityFilter.value === prio ? 'all' : prio
}

function resetFilters(): void {
  textFilter.value = ''
  priorityFilter.value = 'all'
  categoryFilter.value = 'all'
  duePreset.value = 'all'
  selectedDateFilter.value = null
  setActiveCalendarDate(WORKSPACE_TODAY_ISO)
}

function handleClearAllClick(): void {
  if (!confirmClearAll.value) {
    confirmClearAll.value = true
    return
  }
  clearAllTasks()
  confirmClearAll.value = false
}

function startInlineAdd(colKey: string): void {
  inlineAddingCol.value = colKey
  inlineTaskTitle.value = ''
}

function submitInlineTask(col: KanbanColumn): void {
  if (!inlineTaskTitle.value.trim()) {
    inlineAddingCol.value = null
    return
  }
  const targetDate =
    duePreset.value === 'exact' && selectedDateFilter.value ? selectedDateFilter.value : undefined
  addTask({
    title: inlineTaskTitle.value,
    status: todoGroupBy.value === 'status' ? col.statusValue : 'todo',
    category_tag: todoGroupBy.value === 'category' ? col.key : '',
    priority: col.key === 'urgent' ? 'urgent' : 'high',
    start_date: targetDate,
    due_date: targetDate,
    is_today: false,
  })
  inlineTaskTitle.value = ''
  inlineAddingCol.value = null
}

function onDragStart(taskId: number): void {
  draggingTaskId.value = taskId
}

function onDropColumn(col: KanbanColumn): void {
  dragOverColumn.value = null
  if (draggingTaskId.value === null) return
  if (todoGroupBy.value === 'status') {
    moveTaskStatus(draggingTaskId.value, col.statusValue)
  }
  draggingTaskId.value = null
}

function completedSubtasksCount(task: Task): number {
  return task.subtasks.filter((s) => s.is_completed).length
}

function subtaskPercent(task: Task): number {
  if (task.subtasks.length === 0) return 0
  return Math.round((completedSubtasksCount(task) / task.subtasks.length) * 100)
}

function priorityLabel(priority: TaskPriority): string {
  if (priority === 'urgent') return 'Urgent'
  if (priority === 'high') return 'High'
  if (priority === 'medium' || priority === 'normal') return 'Med'
  return 'Low'
}

function handleKeyboardShortcuts(event: KeyboardEvent): void {
  const target = event.target as HTMLElement | null
  const isTyping =
    target?.tagName === 'INPUT' ||
    target?.tagName === 'TEXTAREA' ||
    target?.tagName === 'SELECT'
  if (isTyping) return

  if (event.key === '/') {
    event.preventDefault()
    showFilterBar.value = true
    filterInputRef.value?.focus()
  } else if (event.key.toLowerCase() === 'c' && !event.metaKey && !event.ctrlKey) {
    event.preventDefault()
    createModalMode.value = 'task'
  }
}

onMounted(() => {
  window.addEventListener('keydown', handleKeyboardShortcuts)
})

onUnmounted(() => {
  window.removeEventListener('keydown', handleKeyboardShortcuts)
})
</script>

<template>
  <div class="todo-page">
    <!-- Top Page Header -->
    <div class="todo-header">
      <div class="title-cluster">
        <h1 class="page-title">Tasks &amp; Sprint Backlog</h1>
        <span class="total-pill">{{ totalTasksCount }} Total Tasks</span>
      </div>

      <div class="header-controls">
        <button
          v-if="canUndoTaskClear || tasks.length === 0"
          type="button"
          class="btn"
          @click="restoreTasks"
        >
          <AppIcon name="refresh" :size="13" />
          <span>{{ tasks.length === 0 ? 'Restore Tasks' : 'Undo Clear' }}</span>
        </button>

        <template v-if="tasks.length > 0">
          <button
            v-if="!confirmClearAll"
            type="button"
            class="btn danger-outline"
            @click="handleClearAllClick"
          >
            <AppIcon name="trash" :size="13" />
            <span>Clear All</span>
          </button>
          <div v-else class="confirm-clear-group">
            <button type="button" class="btn danger-solid" @click="handleClearAllClick">
              Confirm Clear ({{ tasks.length }})
            </button>
            <button type="button" class="btn" @click="confirmClearAll = false">
              Cancel
            </button>
          </div>
        </template>

        <button
          type="button"
          class="btn"
          @click="hasActiveFilters ? resetFilters() : (showFilterBar = !showFilterBar)"
        >
          <AppIcon name="sliders" :size="13" />
          <span>{{ hasActiveFilters ? 'Reset Filters' : 'Filter Settings' }}</span>
        </button>

        <div class="select-chip">
          <AppIcon name="kanban" :size="13" class="muted-icon" />
          <select v-model="todoGroupBy" class="ghost-select" aria-label="Group tasks by">
            <option value="status">Group by Status</option>
            <option value="priority">Group by Priority</option>
            <option v-if="categoryOptions.length > 0" value="category">Group by Category</option>
          </select>
        </div>

        <button
          type="button"
          class="btn btn-primary new-task-btn"
          @click="createModalMode = 'task'"
        >
          <AppIcon name="plus" :size="14" />
          <span>New Task</span>
          <kbd class="btn-kbd mono">C</kbd>
        </button>
      </div>
    </div>

    <!-- Filter & View Switcher Toolbar -->
    <div v-if="showFilterBar" class="card toolbar-bar">
      <div class="view-switcher">
        <button
          type="button"
          class="view-tab"
          :class="{ active: todoViewMode === 'list' }"
          @click="todoViewMode = 'list'"
        >
          <AppIcon name="list" :size="13" />
          <span>List View</span>
          <span class="tab-count">{{ openTasksCount }}</span>
        </button>

        <button
          type="button"
          class="view-tab"
          :class="{ active: todoViewMode === 'kanban' }"
          @click="todoViewMode = 'kanban'"
        >
          <AppIcon name="kanban" :size="13" />
          <span>Kanban</span>
          <span v-if="todoViewMode === 'kanban'" class="active-chip">Active</span>
        </button>

        <button
          type="button"
          class="view-tab"
          @click="setNav('calendar')"
        >
          <AppIcon name="calendar" :size="13" />
          <span>Calendar</span>
        </button>
      </div>

      <div class="toolbar-divider" />

      <div class="filter-input-wrap">
        <AppIcon name="filter" :size="13" class="muted-icon" />
        <input
          ref="filterInputRef"
          v-model="textFilter"
          type="text"
          class="filter-input"
          placeholder="Filter tasks..."
        />
        <kbd class="slash-kbd mono">/</kbd>
      </div>

      <div class="priority-filters">
        <span class="prio-heading">PRIORITY:</span>
        <button
          type="button"
          class="prio-filter-btn urgent"
          :class="{ selected: priorityFilter === 'urgent' }"
          @click="togglePriorityFilter('urgent')"
        >
          <span class="p-dot" /> Urgent
        </button>
        <button
          type="button"
          class="prio-filter-btn high"
          :class="{ selected: priorityFilter === 'high' }"
          @click="togglePriorityFilter('high')"
        >
          <span class="p-dot" /> High
        </button>
        <button
          type="button"
          class="prio-filter-btn med"
          :class="{ selected: priorityFilter === 'medium' }"
          @click="togglePriorityFilter('medium')"
        >
          <span class="p-dot" /> Med
        </button>
        <button
          type="button"
          class="prio-filter-btn low"
          :class="{ selected: priorityFilter === 'low' }"
          @click="togglePriorityFilter('low')"
        >
          <span class="p-dot" /> Low
        </button>
      </div>

      <div class="toolbar-dropdowns">
        <select v-if="categoryOptions.length > 0" v-model="categoryFilter" class="mini-select" aria-label="Filter by category">
          <option value="all"># Categories</option>
          <option v-for="cat in categoryOptions" :key="cat" :value="cat">{{ cat }}</option>
        </select>

        <button
          v-if="categoryOptions.length > 0"
          type="button"
          class="mini-clear-cat-btn"
          title="Clear category tags from all tasks"
          @click="clearAllTaskCategories"
        >
          Clear category
        </button>

        <DateFilterPicker
          v-model:preset="duePreset"
          v-model:selected-date="selectedDateFilter"
          :task-dates="allTaskDates"
        />
      </div>
    </div>

    <!-- Main Split: Kanban/List + Task Details Inspector -->
    <div class="workspace-split">
      <!-- KANBAN BOARD -->
      <div v-if="todoViewMode === 'kanban'" class="kanban-board">
        <section
          v-for="col in columns"
          :key="col.key"
          class="kanban-col"
          :class="{ 'drag-over': dragOverColumn === col.key }"
          @dragover.prevent="dragOverColumn = col.key"
          @dragleave="dragOverColumn = null"
          @drop="onDropColumn(col)"
        >
          <header class="col-header">
            <div class="col-title-row">
              <span v-if="!col.isCompletedCol" class="col-dot" :class="col.dotClass" />
              <AppIcon v-else name="check-circle" :size="14" class="done-col-icon" />
              <h2 class="col-title">{{ col.label }}</h2>
              <span class="col-count">{{ col.tasks.length }}</span>
            </div>

            <div class="col-actions">
              <button
                v-if="todoGroupBy === 'status' && col.tasks.length > 0"
                type="button"
                class="col-clear-btn"
                :title="`Clear ${col.label}`"
                @click="clearTasksByStatus(col.statusValue)"
              >
                Clear
              </button>
              <button
                v-if="!col.isCompletedCol"
                type="button"
                class="col-icon-btn"
                title="Add task to column"
                @click="startInlineAdd(col.key)"
              >
                <AppIcon name="plus" :size="14" />
              </button>
              <button
                type="button"
                class="col-icon-btn"
                title="Toggle show all"
                @click="expandedColumns[col.key] = !expandedColumns[col.key]"
              >
                <AppIcon name="more-horizontal" :size="14" />
              </button>
            </div>
          </header>

          <div class="col-cards">
            <article
              v-for="task in visibleTasksForColumn(col)"
              :key="task.id"
              class="card task-card"
              :class="{
                selected: selectedTaskId === task.id && inspectorOpen,
                'completed-card': task.status === 'done',
              }"
              draggable="true"
              @dragstart="onDragStart(task.id)"
              @click="openTaskDetails(task)"
            >
              <!-- Card Top Meta -->
              <div class="card-top">
                <div class="card-tags">
                  <span v-if="task.category_tag" class="cat-pill">{{ task.category_tag }}</span>
                  <span class="code-text mono">{{ task.code }}</span>
                </div>

                <div class="card-top-right">
                  <span
                    v-if="task.status === 'done'"
                    class="done-badge"
                    :class="{ verified: task.completion_badge === 'Verified' }"
                  >
                    <AppIcon v-if="task.completion_badge !== 'Verified'" name="check" :size="10" />
                    {{ task.completion_badge || 'Finished' }}
                  </span>
                  <span
                    v-else
                    class="prio-badge"
                    :class="`prio-${task.priority}`"
                  >
                    <span class="p-dot" />
                    {{ priorityLabel(task.priority) }}
                  </span>

                  <button
                    type="button"
                    class="task-clear-btn"
                    :title="`Clear ${task.code}`"
                    aria-label="Clear task"
                    @click.stop="deleteTask(task.id)"
                  >
                    <AppIcon name="trash" :size="12" />
                  </button>
                </div>
              </div>

              <!-- Card Title -->
              <h3 class="card-title" :class="{ strike: task.status === 'done' }">
                {{ task.title }}
              </h3>

              <!-- Card Description Snippet -->
              <p
                v-if="task.description && (col.key === 'todo' || task.code === 'DEV-74') && !task.visual_widget"
                class="card-desc"
              >
                {{ task.description }}
              </p>

              <!-- OAuth2 Diagram Preview (DEV-114) -->
              <div v-if="task.visual_widget === 'oauth-diagram'" class="oauth-diagram">
                <div class="oauth-node">
                  <AppIcon name="key" :size="13" />
                  <span>GitHub</span>
                </div>
                <AppIcon name="exchange" :size="13" class="oauth-arrow" />
                <div class="oauth-node">
                  <AppIcon name="shield" :size="13" />
                  <span>JWT PKCE</span>
                </div>
              </div>

              <!-- Progress Bar (In Progress cards with subtasks) -->
              <div
                v-if="task.status === 'in_progress' && task.subtasks.length > 0"
                class="card-progress"
              >
                <div class="progress-meta">
                  <span>{{ task.code === 'DEV-102' ? 'Progress' : 'Subtasks completed' }}</span>
                  <strong>{{ completedSubtasksCount(task) }} / {{ task.subtasks.length }} ({{ subtaskPercent(task) }}%)</strong>
                </div>
                <div class="progress-track">
                  <div class="progress-bar" :style="{ width: subtaskPercent(task) + '%' }" />
                </div>
              </div>

              <!-- WebP Preview Banner (DEV-119) -->
              <div v-if="task.visual_widget === 'webp-preview'" class="webp-preview">
                <div class="desk-scene">
                  <div class="monitor-stand" />
                  <div class="monitor-frame">
                    <div class="monitor-ui-left" />
                    <div class="monitor-ui-right">
                      <span class="ui-line wide" />
                      <span class="ui-line" />
                      <span class="ui-chart" />
                    </div>
                  </div>
                  <div class="laptop-frame" />
                </div>
                <span class="size-badge mono">-42% file size</span>
              </div>

              <!-- Card Footer -->
              <div class="card-footer">
                <div class="foot-left">
                  <span
                    class="due-pill"
                    :class="{
                      overdue: task.is_overdue && task.status !== 'done',
                      tomorrow: task.due_label.includes('Tomorrow'),
                      done: task.status === 'done',
                    }"
                  >
                    <AppIcon
                      v-if="task.status === 'done' && task.due_label.includes('Completed')"
                      name="check"
                      :size="11"
                    />
                    <AppIcon
                      v-else-if="task.is_overdue || task.due_label.includes('Tomorrow')"
                      name="clock"
                      :size="11"
                    />
                    <AppIcon v-else name="calendar" :size="11" />
                    <span>{{ task.due_label }}</span>
                  </span>

                  <span
                    v-if="task.status === 'todo' && task.subtasks.length > 0"
                    class="subtask-count"
                  >
                    <AppIcon name="subtask" :size="11" />
                    {{ completedSubtasksCount(task) }}/{{ task.subtasks.length }} subtasks
                  </span>

                  <span
                    v-if="(task.attachments?.length ?? 0) > 0"
                    class="subtask-count"
                    :title="`${task.attachments?.length} attached file(s)`"
                  >
                    <AppIcon name="paperclip" :size="11" />
                    {{ task.attachments?.length }}
                  </span>
                </div>

                <div class="avatar-stack">
                  <span
                    v-for="ini in task.extra_assignees ?? [task.assignee_initials]"
                    :key="ini"
                    class="card-avatar"
                    :class="{
                      muted: task.status === 'done' && ini === 'AR',
                      outlined: ini === 'SL',
                    }"
                  >
                    {{ ini }}
                  </span>
                </div>
              </div>
            </article>

            <!-- Show More Toggle if column has additional tasks -->
            <button
              v-if="!hasActiveFilters && col.tasks.length > col.defaultVisible"
              type="button"
              class="show-more-btn"
              @click="expandedColumns[col.key] = !expandedColumns[col.key]"
            >
              {{
                expandedColumns[col.key]
                  ? 'Show fewer'
                  : `Show ${col.tasks.length - col.defaultVisible} more tasks`
              }}
            </button>

            <!-- Inline Quick Add inside To Do / In Progress -->
            <form
              v-if="inlineAddingCol === col.key"
              class="inline-add-form card"
              @submit.prevent="submitInlineTask(col)"
            >
              <input
                v-model="inlineTaskTitle"
                type="text"
                class="inline-input"
                placeholder="Task title..."
                autofocus
              />
              <div class="inline-actions">
                <button type="button" class="inline-cancel" @click="inlineAddingCol = null">Cancel</button>
                <button type="submit" class="btn btn-primary inline-submit">Add</button>
              </div>
            </form>

            <button
              v-else-if="!col.isCompletedCol"
              type="button"
              class="col-add-btn"
              @click="startInlineAdd(col.key)"
            >
              <AppIcon name="plus" :size="13" />
              <span>Add task</span>
            </button>

            <!-- Sprint Velocity Chart inside Completed Column -->
            <div v-if="col.isCompletedCol" class="card velocity-card">
              <div class="vel-head">
                <span class="vel-label">SPRINT VELOCITY</span>
                <span class="vel-trend">↗ +18.4% vs last week</span>
              </div>
              <svg viewBox="0 0 220 46" class="vel-svg" preserveAspectRatio="none">
                <defs>
                  <linearGradient id="velGrad" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="currentColor" stop-opacity="0.16" />
                    <stop offset="100%" stop-color="currentColor" stop-opacity="0.01" />
                  </linearGradient>
                </defs>
                <path
                  d="M 4 38 C 36 32, 62 22, 92 20 C 122 18, 152 15, 216 6 L 216 44 L 4 44 Z"
                  fill="url(#velGrad)"
                />
                <path
                  d="M 4 38 C 36 32, 62 22, 92 20 C 122 18, 152 15, 216 6"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="2"
                  stroke-linecap="round"
                />
              </svg>
              <div class="vel-foot">
                <span>Day 1 (Oct 14)</span>
                <strong>{{ clearedTasksCount }} Closed Tasks</strong>
              </div>
            </div>
          </div>
        </section>
      </div>

      <!-- LIST VIEW -->
      <div v-else class="card list-board">
        <div v-if="filteredTasks.length === 0" class="empty-list">
          No tasks match the active filters.
        </div>
        <div
          v-for="task in filteredTasks"
          :key="task.id"
          class="list-row"
          :class="{ selected: selectedTaskId === task.id && inspectorOpen }"
          @click="openTaskDetails(task)"
        >
          <button
            type="button"
            class="list-check"
            :class="{ checked: task.status === 'done' }"
            @click.stop="toggleTaskDone(task.id)"
          >
            <AppIcon v-if="task.status === 'done'" name="check" :size="10" :stroke-width="2.6" />
          </button>

          <span class="ticket-code">{{ task.code }}</span>
          <span v-if="task.category_tag" class="cat-pill">{{ task.category_tag }}</span>
          <span class="list-title" :class="{ strike: task.status === 'done' }">
            {{ task.title }}
          </span>
          <span
            v-if="(task.attachments?.length ?? 0) > 0"
            class="subtask-count"
            :title="`${task.attachments?.length} attached file(s)`"
          >
            <AppIcon name="paperclip" :size="11" />
            {{ task.attachments?.length }}
          </span>

          <span class="prio-badge" :class="`prio-${task.priority}`">
            <span class="p-dot" />
            {{ priorityLabel(task.priority) }}
          </span>
          <span class="pill-badge">{{ task.due_label }}</span>
          <span class="card-avatar">{{ task.assignee_initials }}</span>
          <button
            type="button"
            class="task-clear-btn list-clear-btn"
            :title="`Clear ${task.code}`"
            aria-label="Clear task"
            @click.stop="deleteTask(task.id)"
          >
            <AppIcon name="trash" :size="13" />
          </button>
        </div>
      </div>

      <!-- RIGHT INSPECTOR PANEL -->
      <TaskDetailsPanel
        v-if="inspectorOpen"
        :expanded="inspectorExpanded"
        @close="inspectorOpen = false"
        @toggle-expand="inspectorExpanded = !inspectorExpanded"
      />
    </div>
  </div>
</template>

<style scoped>
.todo-page {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.todo-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}

.title-cluster {
  display: flex;
  align-items: center;
  gap: 10px;
}

.page-title {
  font-size: 21px;
  font-weight: 700;
  letter-spacing: -0.025em;
}

.total-pill {
  padding: 3px 9px;
  border-radius: 999px;
  font-size: 11px;
  font-weight: 600;
  background: var(--bg-surface-subtle);
  border: 1px solid var(--border-color);
  color: var(--text-secondary);
}

.header-controls {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.select-chip {
  height: 34px;
  padding: 0 11px;
  border-radius: 9px;
  border: 1px solid var(--border-color);
  background: linear-gradient(180deg, var(--btn-bg-top) 0%, var(--btn-bg-bottom) 100%);
  display: inline-flex;
  align-items: center;
  gap: 6px;
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.7),
    0 2px 0 var(--btn-lip),
    0 3px 6px rgba(15, 23, 42, 0.05);
}

.ghost-select {
  border: none;
  background: transparent;
  font-size: 12.5px;
  font-weight: 500;
  color: var(--text-primary);
  outline: none;
  cursor: pointer;
}

.new-task-btn {
  padding-right: 8px;
}

.btn-kbd {
  margin-left: 2px;
  padding: 1px 5px;
  border-radius: 4px;
  font-size: 10px;
  background: rgba(255, 255, 255, 0.16);
  color: inherit;
}

.toolbar-bar {
  padding: 8px 12px;
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}

.view-switcher {
  display: inline-flex;
  align-items: center;
  gap: 4px;
}

.view-tab {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  height: 30px;
  padding: 0 10px;
  border-radius: 8px;
  border: 1px solid transparent;
  background: transparent;
  font-size: 12px;
  font-weight: 500;
  color: var(--text-muted);
  transition: transform 0.12s ease, box-shadow 0.12s ease, background-color 0.15s ease;
}

.view-tab:hover {
  background: var(--bg-surface-subtle);
  color: var(--text-primary);
}

.view-tab.active {
  background: linear-gradient(180deg, var(--btn-bg-top) 0%, var(--btn-bg-bottom) 100%);
  border-color: var(--border-color);
  color: var(--text-primary);
  font-weight: 600;
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.7),
    0 2px 0 var(--btn-lip),
    0 3px 6px rgba(15, 23, 42, 0.05);
}

.tab-count {
  padding: 0 5px;
  border-radius: 4px;
  background: var(--bg-surface);
  border: 1px solid var(--border-color);
  font-size: 10.5px;
}

.active-chip {
  padding: 1px 6px;
  border-radius: 5px;
  background: linear-gradient(180deg, var(--accent-primary-top) 0%, var(--accent-primary) 100%);
  color: var(--accent-primary-text);
  font-size: 10px;
  font-weight: 700;
  box-shadow: 0 1px 0 var(--accent-primary-lip);
}

.toolbar-divider {
  width: 1px;
  height: 20px;
  background: var(--border-color);
}

.filter-input-wrap {
  display: flex;
  align-items: center;
  gap: 7px;
  flex: 1;
  min-width: 150px;
  height: 30px;
  padding: 0 9px;
  border-radius: 7px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
}

.filter-input {
  flex: 1;
  min-width: 0;
  border: none;
  outline: none;
  background: transparent;
  font-size: 12px;
}

.slash-kbd {
  padding: 0 5px;
  border-radius: 4px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface);
  color: var(--text-subtle);
  font-size: 10px;
}

.priority-filters {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
}

.prio-heading {
  font-size: 10px;
  font-weight: 600;
  letter-spacing: 0.06em;
  color: var(--text-subtle);
}

.prio-filter-btn {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 4px 9px;
  border-radius: 7px;
  border: 1px solid transparent;
  background: transparent;
  font-size: 11.5px;
  font-weight: 500;
  color: var(--text-secondary);
  transition: transform 0.1s ease, box-shadow 0.1s ease, background-color 0.14s ease;
}

.prio-filter-btn:hover {
  background: var(--bg-surface-subtle);
  border-color: var(--border-color);
}

.prio-filter-btn.selected {
  background: linear-gradient(180deg, var(--btn-bg-top) 0%, var(--btn-bg-bottom) 100%);
  border-color: var(--border-color);
  color: var(--text-primary);
  font-weight: 600;
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.7),
    0 1.5px 0 var(--btn-lip);
}

.prio-filter-btn:active {
  transform: translateY(1px);
}

.prio-filter-btn.urgent .p-dot {
  background: #ef4444;
}

.prio-filter-btn.high .p-dot {
  background: #d97706;
}

.prio-filter-btn.med .p-dot {
  background: var(--accent-primary);
}

.prio-filter-btn.low .p-dot {
  background: #94a3b8;
}

.toolbar-dropdowns {
  display: flex;
  align-items: center;
  gap: 6px;
}

.mini-select {
  height: 30px;
  padding: 0 9px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: linear-gradient(180deg, var(--btn-bg-top) 0%, var(--btn-bg-bottom) 100%);
  font-size: 12px;
  font-weight: 500;
  color: var(--text-secondary);
  cursor: pointer;
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.65),
    0 2px 0 var(--btn-lip);
}

.mini-clear-cat-btn {
  height: 30px;
  padding: 0 10px;
  border-radius: 8px;
  border: 1px solid var(--danger-border);
  background: var(--bg-surface);
  font-size: 11.5px;
  font-weight: 600;
  color: var(--danger-text);
  cursor: pointer;
  transition: background 0.14s ease, border-color 0.14s ease;
}

.mini-clear-cat-btn:hover {
  background: var(--danger-bg);
}

.workspace-split {
  display: flex;
  align-items: flex-start;
  gap: 14px;
}

.kanban-board {
  flex: 1;
  min-width: 0;
  display: grid;
  grid-template-columns: repeat(3, minmax(230px, 1fr));
  gap: 14px;
  align-items: start;
}

.kanban-col {
  background: var(--bg-surface-subtle);
  border: 1px solid var(--border-color);
  border-radius: 12px;
  padding: 12px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  transition: border-color 0.15s ease;
}

.kanban-col.drag-over {
  border-color: var(--accent-primary);
  box-shadow: 0 0 0 2px var(--accent-primary-glow);
}

.col-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 2px 4px;
}

.col-title-row {
  display: flex;
  align-items: center;
  gap: 7px;
}

.col-dot {
  width: 7px;
  height: 7px;
  border-radius: 999px;
}

.dot-slate {
  background: #64748b;
}

.dot-blue {
  background: var(--accent-primary);
}

.dot-rose {
  background: #ef4444;
}

.dot-amber {
  background: #d97706;
}

.done-col-icon {
  color: var(--success-text);
}

.col-title {
  font-size: 13px;
  font-weight: 600;
}

.col-count {
  min-width: 20px;
  height: 18px;
  padding: 0 6px;
  border-radius: 999px;
  background: var(--bg-surface);
  border: 1px solid var(--border-color);
  font-size: 11px;
  font-weight: 600;
  color: var(--text-secondary);
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.col-actions {
  display: flex;
  align-items: center;
  gap: 2px;
}

.col-icon-btn {
  width: 24px;
  height: 24px;
  border-radius: 6px;
  border: none;
  background: transparent;
  color: var(--text-muted);
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.col-icon-btn:hover {
  background: var(--bg-surface);
  color: var(--text-primary);
}

.col-cards {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.task-card {
  padding: 12px 13px;
  display: flex;
  flex-direction: column;
  gap: 8px;
  cursor: pointer;
  transition: border-color 140ms ease, box-shadow 140ms var(--ease-out), transform 140ms var(--ease-out);
}

@media (hover: hover) and (pointer: fine) {
  .task-card:hover {
    transform: translateY(-1px);
    border-color: var(--accent-soft-border);
    box-shadow:
      0 4px 0 var(--btn-lip),
      0 8px 16px rgba(15, 23, 42, 0.06);
  }
}

.task-card.selected {
  border: 1.5px solid var(--accent-primary);
  box-shadow:
    0 3px 0 var(--accent-soft-border),
    0 8px 18px var(--accent-primary-glow);
}

.task-card.completed-card {
  opacity: 0.92;
}

.card-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 6px;
}

.card-tags {
  display: flex;
  align-items: center;
  gap: 6px;
}

.cat-pill {
  padding: 2px 6px;
  border-radius: 5px;
  background: var(--bg-surface-subtle);
  border: 1px solid var(--border-color);
  color: var(--text-secondary);
  font-size: 10.5px;
  font-weight: 500;
}

.code-text {
  font-size: 10.5px;
  color: var(--text-subtle);
}

.prio-badge {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 2px 7px;
  border-radius: 999px;
  font-size: 10.5px;
  font-weight: 600;
  background: var(--bg-surface-subtle);
  color: var(--text-secondary);
}

.p-dot {
  width: 5px;
  height: 5px;
  border-radius: 999px;
  background: currentColor;
}

.prio-badge.prio-urgent {
  background: var(--danger-bg);
  color: var(--danger-text);
}

.prio-badge.prio-high {
  background: var(--warning-bg);
  color: var(--warning-text);
}

.prio-badge.prio-medium,
.prio-badge.prio-normal {
  background: var(--bg-surface-subtle);
  color: var(--text-secondary);
}

.done-badge {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 2px 7px;
  border-radius: 999px;
  font-size: 10.5px;
  font-weight: 500;
  background: var(--bg-surface-subtle);
  color: var(--text-muted);
}

.done-badge.verified {
  background: var(--success-bg);
  color: var(--success-text);
}

.card-title {
  font-size: 13px;
  font-weight: 600;
  line-height: 1.35;
  color: var(--text-primary);
}

.card-title.strike,
.list-title.strike {
  text-decoration: line-through;
  color: var(--text-subtle);
}

.card-desc {
  font-size: 11.5px;
  line-height: 1.45;
  color: var(--text-muted);
}

.oauth-diagram {
  padding: 10px 8px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
  display: flex;
  align-items: center;
  justify-content: space-around;
  gap: 8px;
}

.oauth-node {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 4px;
  font-size: 10.5px;
  font-weight: 500;
  color: var(--text-secondary);
}

.oauth-arrow {
  color: var(--text-subtle);
}

.card-progress {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.progress-meta {
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 11px;
  color: var(--text-muted);
}

.progress-meta strong {
  color: var(--text-primary);
}

.progress-track {
  width: 100%;
  height: 4px;
  border-radius: 999px;
  background: var(--bg-surface-subtle);
  overflow: hidden;
}

.progress-bar {
  height: 100%;
  border-radius: 999px;
  background: linear-gradient(90deg, var(--accent-primary), var(--info-text));
}

.webp-preview {
  position: relative;
  height: 82px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: linear-gradient(135deg, #1b4b88 0%, #3b96e8 100%);
  overflow: hidden;
  padding: 10px;
}

.desk-scene {
  position: relative;
  height: 100%;
  display: flex;
  align-items: flex-end;
  gap: 8px;
}

.monitor-frame {
  flex: 1;
  height: 54px;
  border-radius: 5px;
  background: #1e293b;
  border: 2px solid #475569;
  padding: 5px;
  display: flex;
  gap: 5px;
}

.monitor-ui-left {
  width: 16px;
  border-radius: 2px;
  background: rgba(148, 163, 184, 0.25);
}

.monitor-ui-right {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.ui-line {
  height: 5px;
  width: 60%;
  border-radius: 2px;
  background: rgba(248, 250, 252, 0.3);
}

.ui-line.wide {
  width: 90%;
  background: #1d4ed8;
}

.ui-chart {
  flex: 1;
  border-radius: 3px;
  background: linear-gradient(90deg, rgba(37, 99, 235, 0.4), rgba(29, 78, 216, 0.6));
}

.laptop-frame {
  width: 44px;
  height: 30px;
  border-radius: 4px;
  background: #e2e8f0;
  border: 2px solid #94a3b8;
}

.size-badge {
  position: absolute;
  right: 7px;
  bottom: 7px;
  padding: 2px 6px;
  border-radius: 5px;
  background: rgba(15, 23, 42, 0.9);
  color: #ffffff;
  font-size: 10px;
}

.card-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  padding-top: 2px;
}

.foot-left {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.due-pill,
.subtask-count {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-size: 11px;
  color: var(--text-muted);
}

.due-pill.overdue {
  color: var(--danger-text);
  font-weight: 600;
}

.due-pill.tomorrow {
  color: var(--warning-text);
  font-weight: 500;
}

.due-pill.done {
  color: var(--text-subtle);
}

.avatar-stack {
  display: inline-flex;
  align-items: center;
}

.card-avatar {
  width: 22px;
  height: 22px;
  border-radius: 7px;
  background: linear-gradient(180deg, var(--accent-primary-top) 0%, var(--accent-primary) 100%);
  color: #ffffff;
  font-size: 9.5px;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border: 1.5px solid var(--bg-surface);
  box-shadow: 0 1.5px 0 var(--accent-primary-lip);
}

.card-avatar + .card-avatar {
  margin-left: -4px;
}

.card-avatar.muted {
  background: var(--bg-surface-subtle);
  color: var(--text-muted);
  border-color: var(--border-color);
}

.card-avatar.outlined {
  background: var(--bg-surface);
  color: var(--text-primary);
  border: 1px solid var(--border-color);
}

.show-more-btn {
  border: none;
  background: transparent;
  font-size: 11.5px;
  font-weight: 500;
  color: var(--text-muted);
  padding: 4px;
  text-align: center;
}

.show-more-btn:hover {
  color: var(--text-primary);
}

.col-add-btn {
  width: 100%;
  height: 34px;
  border-radius: 9px;
  border: 1px dashed var(--border-color);
  background: transparent;
  color: var(--text-muted);
  font-size: 12px;
  font-weight: 500;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
}

.col-add-btn:hover {
  background: var(--bg-surface);
  color: var(--text-primary);
}

.inline-add-form {
  padding: 10px;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.inline-input {
  width: 100%;
  border: 1px solid var(--border-color);
  border-radius: 7px;
  padding: 7px 9px;
  font-size: 12.5px;
  background: var(--bg-surface);
  outline: none;
}

.inline-actions {
  display: flex;
  justify-content: flex-end;
  gap: 6px;
}

.inline-cancel {
  border: none;
  background: transparent;
  font-size: 11.5px;
  color: var(--text-muted);
}

.inline-submit {
  height: 28px;
  padding: 0 10px;
  font-size: 11.5px;
}

.velocity-card {
  padding: 12px 13px;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.vel-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 6px;
  font-size: 10px;
}

.vel-label {
  font-weight: 600;
  letter-spacing: 0.05em;
  color: var(--text-muted);
}

.vel-trend {
  color: var(--success-text);
  font-weight: 600;
}

.vel-svg {
  width: 100%;
  height: 46px;
  color: var(--success-text);
}

.vel-foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 11px;
  color: var(--text-muted);
}

.vel-foot strong {
  color: var(--text-primary);
}

.list-board {
  flex: 1;
  min-width: 0;
  padding: 8px 14px;
  display: flex;
  flex-direction: column;
}

.empty-list {
  padding: 28px;
  text-align: center;
  color: var(--text-muted);
}

.list-row {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 6px;
  border-bottom: 1px solid var(--border-subtle);
  cursor: pointer;
}

.list-row:last-child {
  border-bottom: none;
}

.list-row:hover,
.list-row.selected {
  background: var(--bg-surface-subtle);
  border-radius: 8px;
}

.list-check {
  width: 16px;
  height: 16px;
  border-radius: 4px;
  border: 1.5px solid #cbd5e1;
  background: var(--bg-surface);
  color: #ffffff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.list-check.checked {
  background: linear-gradient(180deg, var(--accent-primary-top) 0%, var(--accent-primary) 100%);
  border-color: var(--accent-primary-lip);
  box-shadow: 0 1.5px 0 var(--accent-primary-lip);
}

.list-title {
  flex: 1;
  min-width: 0;
  font-size: 13px;
  font-weight: 500;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.muted-icon {
  color: var(--text-muted);
}

.confirm-clear-group {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

.danger-outline {
  color: var(--danger-text);
  border-color: var(--danger-border);
}

.danger-outline:hover {
  background: var(--danger-bg);
}

.danger-solid {
  background: linear-gradient(180deg, #ef4444 0%, var(--danger-text) 100%);
  border-color: var(--danger-lip);
  color: #ffffff;
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.25),
    0 2.5px 0 var(--danger-lip),
    0 4px 10px rgba(220, 38, 38, 0.2);
}

@media (hover: hover) and (pointer: fine) {
  .danger-solid:hover {
    transform: translateY(-1px);
    box-shadow:
      inset 0 1px 0 rgba(255, 255, 255, 0.3),
      0 3.5px 0 var(--danger-lip),
      0 6px 14px rgba(220, 38, 38, 0.28);
  }
}

.danger-solid:active {
  transform: translateY(1.5px) scale(0.97);
  box-shadow: 0 1px 0 var(--danger-lip);
}

.col-clear-btn {
  border: none;
  background: transparent;
  padding: 2px 6px;
  border-radius: 5px;
  font-size: 11px;
  font-weight: 500;
  color: var(--text-muted);
}

.col-clear-btn:hover {
  background: var(--danger-bg);
  color: var(--danger-text);
}

.card-top-right {
  display: inline-flex;
  align-items: center;
  gap: 4px;
}

.task-clear-btn {
  width: 22px;
  height: 22px;
  border-radius: 5px;
  border: none;
  background: transparent;
  color: var(--text-subtle);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  opacity: 0;
  transition: opacity 0.12s ease, background-color 0.12s ease, color 0.12s ease;
}

.task-card:hover .task-clear-btn,
.task-card.selected .task-clear-btn,
.list-row:hover .task-clear-btn,
.list-row.selected .task-clear-btn,
.task-clear-btn:focus-visible {
  opacity: 1;
}

.task-clear-btn:hover {
  background: var(--danger-bg);
  color: var(--danger-text);
}

@media (max-width: 1320px) {
  .kanban-board {
    grid-template-columns: repeat(3, minmax(210px, 1fr));
  }
}

@media (max-width: 1180px) {
  .workspace-split {
    flex-direction: column;
  }

  .kanban-board {
    width: 100%;
    grid-template-columns: 1fr;
  }
}
</style>
