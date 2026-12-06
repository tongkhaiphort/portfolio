<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { useDashboardState } from '@/composables/useDashboardState'
import type { Task, TaskPriority } from '@/types/dashboard'
import AppIcon from '@/components/icons/AppIcon.vue'
import TaskDetailsPanel from '@/components/todo/TaskDetailsPanel.vue'
import DateFilterPicker, { type DateFilterPreset } from '@/components/todo/DateFilterPicker.vue'

type CalendarScale = 'month' | 'week' | 'day'

const TODAY_ISO = '2024-10-21'

const {
  tasks,
  totalTasksCount,
  todoViewMode,
  todoGroupBy,
  selectedTaskId,
  createModalMode,
  scheduleEvent,
  canUndoTaskClear,
  activeCalendarDate,
  setNav,
  selectTask,
  setActiveCalendarDate,
  rescheduleTask,
  addTask,
  deleteTask,
  clearAllTasks,
  restoreTasks,
} = useDashboardState()

const filterInputRef = ref<HTMLInputElement | null>(null)
const textFilter = ref('')
const quickPersonFilter = ref('')
const priorityFilter = ref<TaskPriority | 'all'>('all')
const categoryFilter = ref<string>('all')
const duePreset = ref<DateFilterPreset>('all')
const selectedDateFilter = ref<string | null>(null)
const confirmClearAll = ref(false)
const showFilterBar = ref(true)
const inspectorOpen = ref(true)
const inspectorExpanded = ref(false)
const streamsExpanded = ref(true)

const calendarScale = ref<CalendarScale>('month')

const scaleOptions: Array<{ id: CalendarScale; label: string }> = [
  { id: 'month', label: 'Month' },
  { id: 'week', label: 'Week' },
  { id: 'day', label: 'Day' },
]

const scaleClipStyle = computed(() => {
  const idx = Math.max(0, scaleOptions.findIndex((s) => s.id === calendarScale.value))
  const rightInset = ((scaleOptions.length - 1 - idx) / scaleOptions.length) * 100
  const leftInset = (idx / scaleOptions.length) * 100
  return {
    clipPath: `inset(0 ${rightInset.toFixed(4)}% 0 ${leftInset.toFixed(4)}% round 6px)`,
  }
})
const currentYear = ref(2024)
const currentMonth = ref(9) // 0-indexed: 9 = October
const selectedDateIso = computed({
  get: () => activeCalendarDate.value,
  set: (val: string) => setActiveCalendarDate(val),
})

watch(
  activeCalendarDate,
  (iso) => {
    const parsed = new Date(`${iso}T00:00:00`)
    if (!Number.isNaN(parsed.getTime())) {
      currentYear.value = parsed.getFullYear()
      currentMonth.value = parsed.getMonth()
    }
  },
  { immediate: true },
)
const draggingTaskId = ref<number | null>(null)
const dragOverIso = ref<string | null>(null)
const dayQuickTitle = ref('')

const taskStreams = ref([
  { id: 'sprint', label: 'Sprint Backlog', tag: '#DesignOps', color: '#1e40af', checked: true },
  { id: 'api', label: 'API & Backend', tag: '#API', color: '#d97706', checked: true },
  { id: 'security', label: 'Security & Auth', tag: '#Security', color: '#ef4444', checked: true },
  { id: 'frontend', label: 'Frontend UI/UX', tag: '#Frontend', color: '#1d4ed8', checked: true },
  { id: 'assets', label: 'Deployments', tag: '#Assets', color: '#3b82f6', checked: true },
])

const enabledStreamTags = computed(
  () => new Set(taskStreams.value.filter((s) => s.checked).map((s) => s.tag)),
)

const categoryOptions = computed(() => {
  const set = new Set<string>()
  tasks.value.forEach((t) => {
    if (t.category_tag) set.add(t.category_tag)
  })
  return Array.from(set)
})

const openTasksCount = computed(
  () => tasks.value.filter((t) => t.status !== 'done' && t.status !== 'cancelled').length,
)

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
    quickPersonFilter.value.trim() !== '' ||
    priorityFilter.value !== 'all' ||
    categoryFilter.value !== 'all' ||
    duePreset.value !== 'all' ||
    taskStreams.value.some((s) => !s.checked),
)

const filteredTasks = computed(() => {
  const q = textFilter.value.trim().toLowerCase()
  const pq = quickPersonFilter.value.trim().toLowerCase()

  return tasks.value.filter((task) => {
    if (!enabledStreamTags.value.has(task.category_tag)) {
      return false
    }
    if (q) {
      const hit =
        task.title.toLowerCase().includes(q) ||
        task.code.toLowerCase().includes(q) ||
        task.category_tag.toLowerCase().includes(q)
      if (!hit) return false
    }
    if (pq) {
      const personHit =
        task.assignee_name.toLowerCase().includes(pq) ||
        task.assignee_initials.toLowerCase().includes(pq) ||
        task.title.toLowerCase().includes(pq) ||
        task.code.toLowerCase().includes(pq)
      if (!personHit) return false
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
    if (duePreset.value === 'today' && task.due_date !== TODAY_ISO && task.start_date !== TODAY_ISO) {
      return false
    }
    if (duePreset.value === 'upcoming' && (task.status === 'done' || task.is_overdue)) {
      return false
    }
    if (duePreset.value === 'exact' && selectedDateFilter.value) {
      if (task.due_date !== selectedDateFilter.value && task.start_date !== selectedDateFilter.value) {
        return false
      }
    }
    return true
  })
})

watch(selectedDateFilter, (iso) => {
  if (!iso) return
  selectedDateIso.value = iso
  const parsed = new Date(`${iso}T00:00:00`)
  if (!Number.isNaN(parsed.getTime())) {
    currentYear.value = parsed.getFullYear()
    currentMonth.value = parsed.getMonth()
  }
})

function formatIso(year: number, monthIndex: number, day: number): string {
  const m = String(monthIndex + 1).padStart(2, '0')
  const d = String(day).padStart(2, '0')
  return `${year}-${m}-${d}`
}

interface CalendarCell {
  iso: string
  day: number
  inCurrentMonth: boolean
  isToday: boolean
}

function buildMonthGrid(year: number, monthIndex: number): CalendarCell[] {
  const firstDay = new Date(year, monthIndex, 1)
  const startWeekday = firstDay.getDay() // 0 = Sun
  const daysInMonth = new Date(year, monthIndex + 1, 0).getDate()
  const daysInPrevMonth = new Date(year, monthIndex, 0).getDate()

  const cells: CalendarCell[] = []

  for (let i = startWeekday - 1; i >= 0; i--) {
    const day = daysInPrevMonth - i
    const prevDate = new Date(year, monthIndex - 1, day)
    const iso = formatIso(prevDate.getFullYear(), prevDate.getMonth(), prevDate.getDate())
    cells.push({ iso, day, inCurrentMonth: false, isToday: iso === TODAY_ISO })
  }

  for (let d = 1; d <= daysInMonth; d++) {
    const iso = formatIso(year, monthIndex, d)
    cells.push({ iso, day: d, inCurrentMonth: true, isToday: iso === TODAY_ISO })
  }

  const totalCells = cells.length <= 35 ? 35 : 42
  let nextDay = 1
  while (cells.length < totalCells) {
    const nextDate = new Date(year, monthIndex + 1, nextDay)
    const iso = formatIso(nextDate.getFullYear(), nextDate.getMonth(), nextDate.getDate())
    cells.push({ iso, day: nextDay, inCurrentMonth: false, isToday: iso === TODAY_ISO })
    nextDay++
  }

  return cells
}

const monthCells = computed(() => buildMonthGrid(currentYear.value, currentMonth.value))

const weekCells = computed<CalendarCell[]>(() => {
  const selected = new Date(`${selectedDateIso.value}T00:00:00`)
  const start = new Date(selected)
  start.setDate(selected.getDate() - selected.getDay())
  const result: CalendarCell[] = []
  for (let i = 0; i < 7; i++) {
    const cur = new Date(start)
    cur.setDate(start.getDate() + i)
    const iso = formatIso(cur.getFullYear(), cur.getMonth(), cur.getDate())
    result.push({
      iso,
      day: cur.getDate(),
      inCurrentMonth: cur.getMonth() === currentMonth.value,
      isToday: iso === TODAY_ISO,
    })
  }
  return result
})

const monthTitle = computed(() =>
  new Date(currentYear.value, currentMonth.value, 1).toLocaleDateString('en-US', {
    month: 'long',
    year: 'numeric',
  }),
)

const selectedDayHeading = computed(() =>
  new Date(`${selectedDateIso.value}T00:00:00`).toLocaleDateString('en-US', {
    weekday: 'long',
    month: 'long',
    day: 'numeric',
    year: 'numeric',
  }),
)

const tasksByDateMap = computed(() => {
  const map = new Map<string, Task[]>()
  const push = (iso: string, task: Task) => {
    const list = map.get(iso)
    if (list) list.push(task)
    else map.set(iso, [task])
  }

  for (const task of filteredTasks.value) {
    if (task.due_date) {
      push(task.due_date, task)
    }
    if (task.code === 'DEV-108' && task.start_date && task.start_date !== task.due_date) {
      push(task.start_date, task)
    }
  }

  for (const [, list] of map) {
    list.sort((a, b) => Number(b.id === selectedTaskId.value) - Number(a.id === selectedTaskId.value))
  }
  return map
})

function tasksForDate(iso: string): Task[] {
  return tasksByDateMap.value.get(iso) ?? []
}

function stepPeriod(delta: number): void {
  if (calendarScale.value === 'day') {
    const cur = new Date(`${selectedDateIso.value}T00:00:00`)
    cur.setDate(cur.getDate() + delta)
    selectedDateIso.value = formatIso(cur.getFullYear(), cur.getMonth(), cur.getDate())
    currentYear.value = cur.getFullYear()
    currentMonth.value = cur.getMonth()
    return
  }
  if (calendarScale.value === 'week') {
    const cur = new Date(`${selectedDateIso.value}T00:00:00`)
    cur.setDate(cur.getDate() + delta * 7)
    selectedDateIso.value = formatIso(cur.getFullYear(), cur.getMonth(), cur.getDate())
    currentYear.value = cur.getFullYear()
    currentMonth.value = cur.getMonth()
    return
  }

  const next = new Date(currentYear.value, currentMonth.value + delta, 1)
  currentYear.value = next.getFullYear()
  currentMonth.value = next.getMonth()
}

function goToToday(): void {
  currentYear.value = 2024
  currentMonth.value = 9
  selectedDateIso.value = TODAY_ISO
}

function selectDay(iso: string): void {
  selectedDateIso.value = iso
  const parsed = new Date(`${iso}T00:00:00`)
  currentYear.value = parsed.getFullYear()
  currentMonth.value = parsed.getMonth()
  if (duePreset.value === 'exact') {
    selectedDateFilter.value = iso
  }
  const dayTasks = tasksForDate(iso)
  if (dayTasks[0]) {
    selectTask(dayTasks[0].id)
    inspectorOpen.value = true
  }
}

function toggleFilterToSelectedDay(): void {
  if (duePreset.value === 'exact' && selectedDateFilter.value === selectedDateIso.value) {
    duePreset.value = 'all'
    selectedDateFilter.value = null
  } else {
    selectedDateFilter.value = selectedDateIso.value
    duePreset.value = 'exact'
  }
}

function quickScheduleOnDate(iso: string): void {
  selectedDateIso.value = iso
  calendarScale.value = 'day'
}

const selectedDayShortLabel = computed(() =>
  new Date(`${selectedDateIso.value}T00:00:00`).toLocaleDateString('en-US', {
    month: 'short',
    day: 'numeric',
  }),
)

function handleClearAllClick(): void {
  if (!confirmClearAll.value) {
    confirmClearAll.value = true
    return
  }
  clearAllTasks()
  confirmClearAll.value = false
}

function openTaskFromCalendar(task: Task): void {
  selectTask(task.id)
  inspectorOpen.value = true
}

function switchToTodoView(mode: 'list' | 'kanban'): void {
  todoViewMode.value = mode
  setNav('todos')
}

function togglePriorityFilter(prio: TaskPriority): void {
  priorityFilter.value = priorityFilter.value === prio ? 'all' : prio
}

function resetFilters(): void {
  textFilter.value = ''
  quickPersonFilter.value = ''
  priorityFilter.value = 'all'
  categoryFilter.value = 'all'
  duePreset.value = 'all'
  selectedDateFilter.value = null
  taskStreams.value.forEach((s) => {
    s.checked = true
  })
}

function onDragStartTask(taskId: number): void {
  draggingTaskId.value = taskId
}

function onDropOnDay(iso: string): void {
  dragOverIso.value = null
  if (draggingTaskId.value === null) return
  rescheduleTask(draggingTaskId.value, iso)
  draggingTaskId.value = null
}

function submitDayQuickTask(): void {
  if (!dayQuickTitle.value.trim()) return
  addTask({
    title: dayQuickTitle.value,
    start_date: selectedDateIso.value,
    due_date: selectedDateIso.value,
    due_label: new Date(`${selectedDateIso.value}T00:00:00`).toLocaleDateString('en-US', {
      month: 'short',
      day: 'numeric',
    }),
    priority: 'high',
    is_today: selectedDateIso.value === TODAY_ISO,
  })
  dayQuickTitle.value = ''
  inspectorOpen.value = true
}

function pillClassForTask(task: Task): string {
  if (selectedTaskId.value === task.id && inspectorOpen.value) return 'pill-selected'
  if (task.priority === 'urgent') return 'pill-urgent'
  if (task.priority === 'high') return 'pill-high'
  return 'pill-neutral'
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
  <div class="calendar-page">
    <!-- Top Page Header -->
    <div class="cal-top-header">
      <div class="title-cluster">
        <h1 class="page-title">Tasks &amp; Calendar Schedule</h1>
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
            <button type="button" class="btn" @click="confirmClearAll = false">Cancel</button>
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
            <option value="category">Group by Category</option>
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
        <button type="button" class="view-tab" @click="switchToTodoView('list')">
          <AppIcon name="list" :size="13" />
          <span>List View</span>
          <span class="tab-count">{{ openTasksCount }}</span>
        </button>

        <button type="button" class="view-tab" @click="switchToTodoView('kanban')">
          <AppIcon name="kanban" :size="13" />
          <span>Kanban</span>
        </button>

        <button type="button" class="view-tab active">
          <AppIcon name="calendar" :size="13" />
          <span>Task Calendar</span>
          <span class="active-chip">Active</span>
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
        <select v-model="categoryFilter" class="mini-select" aria-label="Filter by category">
          <option value="all"># Categories</option>
          <option v-for="cat in categoryOptions" :key="cat" :value="cat">{{ cat }}</option>
        </select>

        <DateFilterPicker
          v-model:preset="duePreset"
          v-model:selected-date="selectedDateFilter"
          :task-dates="allTaskDates"
        />
      </div>
    </div>

    <!-- 3-Column Calendar Workspace -->
    <div class="calendar-workspace">
      <!-- LEFT UTILITY RAIL -->
      <aside class="left-rail">
        <button
          type="button"
          class="btn btn-primary create-event-btn"
          @click="createModalMode = 'task'"
        >
          <AppIcon name="plus" :size="14" />
          <span>Create Task Event</span>
        </button>

        <!-- Mini Month Calendar -->
        <div class="card mini-cal-card">
          <div class="mini-cal-head">
            <span class="mini-cal-title">{{ monthTitle }}</span>
            <div class="mini-nav">
              <button type="button" class="mini-arrow" aria-label="Previous month" @click="stepPeriod(-1)">
                <AppIcon name="chevron-left" :size="13" />
              </button>
              <button type="button" class="mini-arrow" aria-label="Next month" @click="stepPeriod(1)">
                <AppIcon name="chevron-right" :size="13" />
              </button>
            </div>
          </div>

          <div class="mini-weekdays">
            <span v-for="(d, idx) in ['S', 'M', 'T', 'W', 'T', 'F', 'S']" :key="idx">{{ d }}</span>
          </div>

          <div class="mini-days-grid">
            <button
              v-for="cell in monthCells"
              :key="cell.iso"
              type="button"
              class="mini-day"
              :class="{
                muted: !cell.inCurrentMonth,
                active: cell.iso === selectedDateIso,
                hasDot: tasksForDate(cell.iso).length > 0 && cell.iso !== selectedDateIso,
              }"
              @click="selectDay(cell.iso)"
            >
              {{ cell.day }}
            </button>
          </div>
        </div>

        <!-- Quick Person Filter -->
        <div class="card quick-person-box">
          <AppIcon name="search" :size="13" class="muted-icon" />
          <input
            v-model="quickPersonFilter"
            type="text"
            class="quick-person-input"
            placeholder="Quick filter or person..."
          />
        </div>

        <!-- Task Streams -->
        <div class="card streams-card">
          <button type="button" class="streams-head" @click="streamsExpanded = !streamsExpanded">
            <span>TASK STREAMS</span>
            <AppIcon
              :name="streamsExpanded ? 'chevron-down' : 'chevron-right'"
              :size="13"
            />
          </button>

          <div v-if="streamsExpanded" class="streams-list">
            <label
              v-for="stream in taskStreams"
              :key="stream.id"
              class="stream-row"
            >
              <input v-model="stream.checked" type="checkbox" class="stream-checkbox" />
              <span class="stream-label">{{ stream.label }}</span>
              <span class="stream-dot" :style="{ backgroundColor: stream.color }" />
            </label>
          </div>
        </div>
      </aside>

      <!-- CENTER CALENDAR GRID -->
      <section class="card main-calendar-card">
        <div class="cal-toolbar">
          <div class="cal-nav-group">
            <div class="nav-arrows">
              <button type="button" class="nav-arrow-btn" aria-label="Previous" @click="stepPeriod(-1)">
                <AppIcon name="chevron-left" :size="14" />
              </button>
              <button type="button" class="nav-arrow-btn" aria-label="Next" @click="stepPeriod(1)">
                <AppIcon name="chevron-right" :size="14" />
              </button>
            </div>
            <h2 class="cal-month-heading">{{ monthTitle }}</h2>
            <button type="button" class="today-btn" @click="goToToday">Today</button>
            <button
              type="button"
              class="day-filter-btn"
              :class="{ active: duePreset === 'exact' && selectedDateFilter === selectedDateIso }"
              @click="toggleFilterToSelectedDay"
            >
              <AppIcon name="filter" :size="11" />
              <span>
                {{
                  duePreset === 'exact' && selectedDateFilter === selectedDateIso
                    ? `Only ${selectedDayShortLabel} ×`
                    : `Filter ${selectedDayShortLabel}`
                }}
              </span>
            </button>
          </div>

          <div class="cal-scale-group">
            <div class="scale-tabs" role="tablist">
              <button
                v-for="opt in scaleOptions"
                :key="opt.id"
                type="button"
                class="scale-tab"
                role="tab"
                :aria-selected="calendarScale === opt.id"
                @click="calendarScale = opt.id"
              >
                {{ opt.label }}
              </button>

              <div class="scale-tabs-overlay" aria-hidden="true" :style="scaleClipStyle">
                <span v-for="opt in scaleOptions" :key="opt.id" class="scale-tab-active-pill">
                  {{ opt.label }}
                </span>
              </div>
            </div>

            <button
              type="button"
              class="sliders-btn"
              title="Toggle filter bar"
              @click="showFilterBar = !showFilterBar"
            >
              <AppIcon name="sliders" :size="14" />
            </button>
          </div>
        </div>

        <!-- MONTH VIEW -->
        <template v-if="calendarScale === 'month'">
          <div class="month-weekdays">
            <span class="weekday-col">Sun</span>
            <span class="weekday-col">Mon</span>
            <span class="weekday-col">Tue</span>
            <span class="weekday-col">Wed</span>
            <span class="weekday-col">Thu</span>
            <span class="weekday-col">Fri</span>
            <span class="weekday-col">Sat</span>
          </div>

          <div class="month-grid">
            <div
              v-for="cell in monthCells"
              :key="cell.iso"
              class="day-cell"
              :class="{
                'out-month': !cell.inCurrentMonth,
                'is-today': cell.isToday,
                'is-selected': cell.iso === selectedDateIso && !cell.isToday,
                'drag-target': dragOverIso === cell.iso,
              }"
              @click="selectDay(cell.iso)"
              @dragover.prevent="dragOverIso = cell.iso"
              @dragleave="dragOverIso = null"
              @drop="onDropOnDay(cell.iso)"
            >
              <div class="day-cell-top">
                <span class="day-num" :class="{ 'today-badge': cell.isToday }">
                  {{ cell.day }}
                </span>
                <span v-if="cell.isToday" class="today-tag">TODAY</span>
                <button
                  type="button"
                  class="cell-add-btn"
                  title="Schedule task on this date"
                  @click.stop="quickScheduleOnDate(cell.iso)"
                >
                  <AppIcon name="plus" :size="11" />
                </button>
              </div>

              <div class="cell-events">
                <button
                  v-for="task in tasksForDate(cell.iso).slice(0, 3)"
                  :key="`${cell.iso}-${task.id}`"
                  type="button"
                  class="cal-event-pill"
                  :class="pillClassForTask(task)"
                  :title="`${task.code}: ${task.title}`"
                  draggable="true"
                  @dragstart="onDragStartTask(task.id)"
                  @click.stop="openTaskFromCalendar(task)"
                >
                  <span class="ev-dot" />
                  <span class="ev-text">{{ task.code }} · {{ task.title }}</span>
                </button>

                <span v-if="tasksForDate(cell.iso).length > 3" class="more-ev">
                  +{{ tasksForDate(cell.iso).length - 3 }} more
                </span>
              </div>
            </div>
          </div>
        </template>

        <!-- WEEK VIEW -->
        <div v-else-if="calendarScale === 'week'" class="week-grid">
          <div
            v-for="cell in weekCells"
            :key="cell.iso"
            class="week-col"
            :class="{ 'is-today': cell.isToday }"
            @click="selectDay(cell.iso)"
          >
            <div class="week-col-head">
              <span>
                {{
                  new Date(`${cell.iso}T00:00:00`).toLocaleDateString('en-US', {
                    weekday: 'short',
                    day: 'numeric',
                  })
                }}
              </span>
              <span v-if="cell.isToday" class="today-tag">TODAY</span>
            </div>

            <div class="week-col-body">
              <button
                v-for="task in tasksForDate(cell.iso)"
                :key="task.id"
                type="button"
                class="week-task-card"
                :class="pillClassForTask(task)"
                @click.stop="openTaskFromCalendar(task)"
              >
                <span class="mono week-code">{{ task.code }}</span>
                <span class="week-title">{{ task.title }}</span>
              </button>
              <span v-if="tasksForDate(cell.iso).length === 0" class="empty-day">
                No tasks scheduled
              </span>
            </div>
          </div>
        </div>

        <!-- DAY VIEW -->
        <div v-else class="day-agenda">
          <div class="day-agenda-head">
            <h3>{{ selectedDayHeading }}</h3>
            <span v-if="selectedDateIso === TODAY_ISO" class="pill-badge">Sprint Day 8 · Today</span>
          </div>

          <div v-if="selectedDateIso === TODAY_ISO" class="agenda-meeting">
            <span class="mono">{{ scheduleEvent.time }}</span>
            <strong>{{ scheduleEvent.title }}</strong>
            <span class="pill-badge">AR +{{ scheduleEvent.extraCount }}</span>
          </div>

          <form class="day-quick-form" @submit.prevent="submitDayQuickTask">
            <input
              v-model="dayQuickTitle"
              type="text"
              class="filter-input"
              placeholder="Schedule a task on this day and press Enter..."
            />
            <button type="submit" class="btn btn-primary day-add-btn">Add to Day</button>
          </form>

          <div class="day-task-list">
            <div
              v-for="task in tasksForDate(selectedDateIso)"
              :key="task.id"
              class="day-task-row"
              :class="{ selected: selectedTaskId === task.id && inspectorOpen }"
              @click="openTaskFromCalendar(task)"
            >
              <span class="ticket-code">{{ task.code }}</span>
              <span class="day-task-title">{{ task.title }}</span>
              <span class="pill-badge">{{ task.category_tag }}</span>
              <span class="pill-badge">{{ task.priority }}</span>
              <button
                type="button"
                class="day-clear-btn"
                title="Clear only this task"
                @click.stop="deleteTask(task.id)"
              >
                <AppIcon name="trash" :size="12" />
              </button>
            </div>
            <div v-if="tasksForDate(selectedDateIso).length === 0" class="empty-day">
              No tasks scheduled for this date yet.
            </div>
          </div>
        </div>
      </section>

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
.calendar-page {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.cal-top-header {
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

.p-dot {
  width: 5px;
  height: 5px;
  border-radius: 999px;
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

/* 3-Column Calendar Workspace */
.calendar-workspace {
  display: flex;
  align-items: flex-start;
  gap: 14px;
}

.left-rail {
  width: 226px;
  min-width: 226px;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.create-event-btn {
  width: 100%;
  height: 36px;
  font-weight: 600;
}

.mini-cal-card {
  padding: 12px 13px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.mini-cal-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.mini-cal-title {
  font-size: 12.5px;
  font-weight: 600;
}

.mini-nav {
  display: flex;
  align-items: center;
  gap: 2px;
}

.mini-arrow {
  width: 22px;
  height: 22px;
  border-radius: 6px;
  border: none;
  background: transparent;
  color: var(--text-muted);
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.mini-arrow:hover {
  background: var(--bg-surface-subtle);
  color: var(--text-primary);
}

.mini-weekdays,
.mini-days-grid {
  display: grid;
  grid-template-columns: repeat(7, minmax(0, 1fr));
  text-align: center;
  gap: 2px;
}

.mini-weekdays span {
  font-size: 10px;
  font-weight: 600;
  color: var(--text-subtle);
  padding-bottom: 4px;
}

.mini-day {
  height: 26px;
  border-radius: 999px;
  border: none;
  background: transparent;
  font-size: 11px;
  font-weight: 500;
  color: var(--text-primary);
  position: relative;
}

.mini-day:hover {
  background: var(--bg-surface-subtle);
}

.mini-day.muted {
  color: var(--text-subtle);
}

.mini-day.active {
  background: linear-gradient(180deg, var(--accent-primary-top) 0%, var(--accent-primary) 100%);
  color: var(--accent-primary-text);
  font-weight: 700;
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.28),
    0 2px 0 var(--accent-primary-lip),
    0 3px 8px var(--accent-primary-glow);
}

.mini-day.hasDot::after {
  content: '';
  position: absolute;
  bottom: 2px;
  left: 50%;
  transform: translateX(-50%);
  width: 3px;
  height: 3px;
  border-radius: 999px;
  background: var(--text-muted);
}

.quick-person-box {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 10px;
}

.quick-person-input {
  flex: 1;
  min-width: 0;
  border: none;
  outline: none;
  background: transparent;
  font-size: 12px;
}

.streams-card {
  padding: 12px 13px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.streams-head {
  width: 100%;
  border: none;
  background: transparent;
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 10px;
  font-weight: 600;
  letter-spacing: 0.06em;
  color: var(--text-muted);
}

.streams-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.stream-row {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 12px;
  color: var(--text-secondary);
  cursor: pointer;
}

.stream-checkbox {
  accent-color: var(--accent-primary);
  width: 14px;
  height: 14px;
  cursor: pointer;
}

.stream-label {
  flex: 1;
}

.stream-dot {
  width: 7px;
  height: 7px;
  border-radius: 999px;
  flex-shrink: 0;
}

/* Main Calendar */
.main-calendar-card {
  flex: 1;
  min-width: 0;
  overflow: hidden;
  display: flex;
  flex-direction: column;
}

.cal-toolbar {
  padding: 12px 16px;
  border-bottom: 1px solid var(--border-subtle);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}

.cal-nav-group {
  display: flex;
  align-items: center;
  gap: 10px;
}

.nav-arrows {
  display: inline-flex;
  align-items: center;
  gap: 2px;
}

.nav-arrow-btn {
  width: 28px;
  height: 28px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: linear-gradient(180deg, var(--btn-bg-top) 0%, var(--btn-bg-bottom) 100%);
  color: var(--text-secondary);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.7),
    0 2px 0 var(--btn-lip);
  transition: transform 130ms var(--ease-out), box-shadow 130ms var(--ease-out), color 140ms ease;
}

@media (hover: hover) and (pointer: fine) {
  .nav-arrow-btn:hover {
    transform: translateY(-1px);
    color: var(--text-primary);
  }
}

.nav-arrow-btn:active {
  transform: translateY(1.5px) scale(0.95);
  box-shadow: 0 0.5px 0 var(--btn-lip);
}

.cal-month-heading {
  font-size: 16px;
  font-weight: 700;
  letter-spacing: -0.02em;
}

.today-btn {
  height: 28px;
  padding: 0 11px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: linear-gradient(180deg, var(--btn-bg-top) 0%, var(--btn-bg-bottom) 100%);
  font-size: 11.5px;
  font-weight: 600;
  color: var(--text-primary);
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.7),
    0 2px 0 var(--btn-lip);
  transition: transform 130ms var(--ease-out), box-shadow 130ms var(--ease-out);
}

@media (hover: hover) and (pointer: fine) {
  .today-btn:hover {
    transform: translateY(-1px);
    border-color: var(--accent-soft-border);
    color: var(--accent-text);
  }
}

.today-btn:active {
  transform: translateY(1.5px) scale(0.97);
  box-shadow: 0 0.5px 0 var(--btn-lip);
}

.cal-scale-group {
  display: flex;
  align-items: center;
  gap: 8px;
}

.scale-tabs {
  position: relative;
  display: grid;
  grid-template-columns: repeat(3, minmax(54px, 1fr));
  padding: 3px;
  border-radius: 9px;
  background: var(--bg-surface-subtle);
  border: 1px solid var(--border-color);
  box-shadow: inset 0 1px 2px rgba(15, 23, 42, 0.05);
}

.scale-tab {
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

.scale-tab:active {
  transform: scale(0.96);
}

.scale-tabs-overlay {
  position: absolute;
  inset: 3px;
  display: grid;
  grid-template-columns: repeat(3, minmax(54px, 1fr));
  pointer-events: none;
  transition: clip-path 220ms var(--ease-out);
  will-change: clip-path;
}

.scale-tab-active-pill {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 4px 10px;
  border-radius: 6px;
  font-size: 11.5px;
  font-weight: 600;
  background: linear-gradient(180deg, var(--accent-primary-top) 0%, var(--accent-primary) 100%);
  color: var(--accent-primary-text);
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.25),
    0 1.5px 0 var(--accent-primary-lip),
    0 2px 6px var(--accent-primary-glow);
}

@media (prefers-reduced-motion: reduce) {
  .scale-tabs-overlay {
    transition-duration: 0ms;
  }
}

.sliders-btn {
  width: 30px;
  height: 30px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: linear-gradient(180deg, var(--btn-bg-top) 0%, var(--btn-bg-bottom) 100%);
  color: var(--text-secondary);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.7),
    0 2px 0 var(--btn-lip);
  transition: transform 130ms var(--ease-out), box-shadow 130ms var(--ease-out), color 140ms ease;
}

@media (hover: hover) and (pointer: fine) {
  .sliders-btn:hover {
    transform: translateY(-1px);
    color: var(--text-primary);
  }
}

.sliders-btn:active {
  transform: translateY(1.5px) scale(0.95);
  box-shadow: 0 0.5px 0 var(--btn-lip);
}

.month-weekdays {
  display: grid;
  grid-template-columns: repeat(7, minmax(0, 1fr));
  border-bottom: 1px solid var(--border-color);
  background: var(--bg-surface);
}

.weekday-col {
  padding: 8px 6px;
  text-align: center;
  font-size: 11px;
  font-weight: 600;
  color: var(--text-muted);
}

.month-grid {
  display: grid;
  grid-template-columns: repeat(7, minmax(0, 1fr));
}

.day-cell {
  min-height: 94px;
  padding: 6px;
  border-right: 1px solid var(--border-subtle);
  border-bottom: 1px solid var(--border-subtle);
  display: flex;
  flex-direction: column;
  gap: 5px;
  min-width: 0;
  cursor: pointer;
  transition: background-color 0.12s ease;
}

.day-cell:nth-child(7n) {
  border-right: none;
}

.day-cell:hover {
  background: var(--bg-surface-hover);
}

.day-cell.out-month {
  opacity: 0.45;
}

.day-cell.is-today {
  background: var(--accent-soft);
  box-shadow: inset 0 0 0 1.5px var(--accent-soft-border);
}

.day-cell.is-selected {
  box-shadow: inset 0 0 0 1.5px var(--accent-primary);
}

.day-cell.drag-target {
  background: var(--accent-soft);
  box-shadow: inset 0 0 0 2px var(--accent-primary);
}

.day-cell-top {
  display: flex;
  align-items: center;
  gap: 5px;
}

.day-num {
  font-size: 11.5px;
  font-weight: 600;
  color: var(--text-secondary);
  line-height: 1;
}

.day-num.today-badge {
  width: 21px;
  height: 21px;
  border-radius: 999px;
  background: linear-gradient(180deg, var(--accent-primary-top) 0%, var(--accent-primary) 100%);
  color: var(--accent-primary-text);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 11px;
  box-shadow: 0 1.5px 0 var(--accent-primary-lip);
}

.today-tag {
  font-size: 9px;
  font-weight: 700;
  letter-spacing: 0.04em;
  color: var(--accent-text);
}

.cell-events {
  display: flex;
  flex-direction: column;
  gap: 3px;
  min-width: 0;
}

.cal-event-pill {
  width: 100%;
  display: flex;
  align-items: center;
  gap: 5px;
  padding: 3px 6px;
  border-radius: 5px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
  color: var(--text-primary);
  font-size: 10.5px;
  font-weight: 500;
  text-align: left;
  min-width: 0;
}

.ev-dot {
  width: 5px;
  height: 5px;
  border-radius: 999px;
  background: #64748b;
  flex-shrink: 0;
}

.ev-text {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.cal-event-pill.pill-urgent {
  background: var(--danger-bg);
  border-color: var(--danger-border);
  color: var(--danger-text);
}

.cal-event-pill.pill-urgent .ev-dot {
  background: var(--danger-dot);
}

.cal-event-pill.pill-high {
  background: var(--warning-bg);
  border-color: rgba(217, 119, 6, 0.25);
  color: var(--warning-text);
}

.cal-event-pill.pill-high .ev-dot {
  background: #d97706;
}

.cal-event-pill.pill-selected {
  background: linear-gradient(180deg, var(--accent-primary-top) 0%, var(--accent-primary) 100%);
  border-color: var(--accent-primary-lip);
  color: #ffffff;
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.25),
    0 1.5px 0 var(--accent-primary-lip);
}

.cal-event-pill.pill-selected .ev-dot {
  background: #ffffff;
}

.more-ev {
  font-size: 10px;
  color: var(--text-muted);
  padding-left: 4px;
}

/* Week View */
.week-grid {
  display: grid;
  grid-template-columns: repeat(7, minmax(0, 1fr));
  min-height: 440px;
}

.week-col {
  border-right: 1px solid var(--border-subtle);
  padding: 10px 8px;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.week-col:last-child {
  border-right: none;
}

.week-col-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 11.5px;
  font-weight: 600;
  padding-bottom: 6px;
  border-bottom: 1px solid var(--border-subtle);
}

.week-col-body {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.week-task-card {
  padding: 7px 8px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: linear-gradient(180deg, var(--btn-bg-top) 0%, var(--btn-bg-bottom) 100%);
  display: flex;
  flex-direction: column;
  gap: 3px;
  text-align: left;
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.65),
    0 2px 0 var(--btn-lip);
  transition: transform 130ms var(--ease-out), box-shadow 130ms var(--ease-out);
}

@media (hover: hover) and (pointer: fine) {
  .week-task-card:hover {
    transform: translateY(-1px);
  }
}

.week-task-card:active {
  transform: scale(0.97);
}

.week-task-card.pill-selected {
  background: linear-gradient(180deg, var(--accent-primary-top) 0%, var(--accent-primary) 100%);
  border-color: var(--accent-primary-lip);
  color: var(--accent-primary-text);
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.25),
    0 2px 0 var(--accent-primary-lip),
    0 4px 10px var(--accent-primary-glow);
}

.week-code {
  font-size: 10px;
  opacity: 0.75;
}

.week-title {
  font-size: 11.5px;
  font-weight: 500;
  line-height: 1.3;
}

/* Day View */
.day-agenda {
  padding: 18px;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.day-agenda-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}

.day-agenda-head h3 {
  font-size: 15px;
  font-weight: 600;
}

.agenda-meeting {
  padding: 10px 12px;
  border-radius: 10px;
  background: linear-gradient(180deg, var(--accent-primary-top) 0%, var(--accent-primary) 100%);
  border: 1px solid var(--accent-primary-lip);
  color: #ffffff;
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 12.5px;
  font-weight: 600;
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.25),
    0 2.5px 0 var(--accent-primary-lip),
    0 4px 12px var(--accent-primary-glow);
}

.day-quick-form {
  display: flex;
  gap: 8px;
  padding: 6px 8px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
}

.day-add-btn {
  height: 30px;
  padding: 0 10px;
}

.day-task-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.day-task-row {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 12px;
  border-radius: 9px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface);
  text-align: left;
}

.day-task-row.selected {
  border-color: var(--accent-primary);
  box-shadow: 0 2px 0 var(--accent-soft-border);
}

.day-task-title {
  flex: 1;
  font-size: 13px;
  font-weight: 500;
}

.empty-day {
  font-size: 11.5px;
  color: var(--text-subtle);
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

.day-filter-btn {
  height: 28px;
  padding: 0 10px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: linear-gradient(180deg, var(--btn-bg-top) 0%, var(--btn-bg-bottom) 100%);
  color: var(--text-secondary);
  font-size: 11.5px;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  gap: 5px;
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.7),
    0 2px 0 var(--btn-lip);
  transition: transform 130ms var(--ease-out), box-shadow 130ms var(--ease-out), color 140ms ease;
}

@media (hover: hover) and (pointer: fine) {
  .day-filter-btn:hover {
    transform: translateY(-1px);
    color: var(--text-primary);
  }
}

.day-filter-btn:active {
  transform: translateY(1.5px) scale(0.97);
  box-shadow: 0 0.5px 0 var(--btn-lip);
}

.day-filter-btn.active {
  background: linear-gradient(180deg, var(--accent-primary-top) 0%, var(--accent-primary) 100%);
  border-color: var(--accent-primary-lip);
  color: var(--accent-primary-text);
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.25),
    0 2px 0 var(--accent-primary-lip),
    0 4px 10px var(--accent-primary-glow);
}

.cell-add-btn {
  margin-left: auto;
  width: 18px;
  height: 18px;
  border-radius: 5px;
  border: none;
  background: var(--bg-surface-subtle);
  color: var(--text-muted);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  opacity: 0;
  transition: opacity 0.12s ease;
}

.day-cell:hover .cell-add-btn,
.cell-add-btn:focus-visible {
  opacity: 1;
}

.cell-add-btn:hover {
  background: var(--accent-primary);
  color: var(--accent-primary-text);
}

.day-task-row {
  cursor: pointer;
}

.day-clear-btn {
  width: 24px;
  height: 24px;
  border-radius: 6px;
  border: none;
  background: transparent;
  color: var(--text-subtle);
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.day-clear-btn:hover {
  background: var(--danger-bg);
  color: var(--danger-text);
}

@media (max-width: 1220px) {
  .calendar-workspace {
    flex-direction: column;
  }

  .left-rail {
    width: 100%;
    min-width: 0;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    align-items: start;
  }

  .create-event-btn {
    grid-column: 1 / -1;
  }
}

@media (max-width: 760px) {
  .week-grid {
    grid-template-columns: 1fr;
  }

  .day-cell {
    min-height: 70px;
  }
}
</style>
