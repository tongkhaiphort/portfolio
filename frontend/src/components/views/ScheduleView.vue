<script setup lang="ts">
import { computed, ref } from 'vue'
import { useDashboardState } from '@/composables/useDashboardState'
import type { ScheduleColor, ScheduleEntry, ScheduleGroup } from '@/types/dashboard'
import AppIcon from '@/components/icons/AppIcon.vue'
import ScheduleModal, { type SchedulePrefill } from '@/components/modals/ScheduleModal.vue'

type ScheduleViewMode = 'weekly' | 'daily'

const {
  scheduleEntries,
  scheduleTerms,
  addScheduleEntry,
  updateScheduleEntry,
  deleteScheduleEntry,
  createScheduleTerm,
  deleteScheduleTerm,
  copyScheduleFromTerm,
  clearSchedulesByTerm,
  notify,
} = useDashboardState()

const viewMode = ref<ScheduleViewMode>('weekly')
const groupFilter = ref<'all' | ScheduleGroup>('all')
const termFilter = ref<string>('all')
const creatingTerm = ref(false)
const copyingOpen = ref(false)
const copySourceTerm = ref('')
const confirmClearSubjects = ref(false)
const confirmDeleteTerm = ref(false)
const termForm = ref({
  name: 'Y1',
  date_from: '',
  date_end: '',
  time_from: '08:00',
  time_end: '10:00',
})
const showWeekend = ref(false)
const searchQuery = ref('')

const availableTerms = computed(() => {
  const map = new Map<string, { name: string; date_from: string; date_end: string; time_from: string; time_end: string }>()
  for (const t of scheduleTerms.value) {
    map.set(t.name.toUpperCase(), t)
  }
  for (const entry of scheduleEntries.value) {
    const cat = entry.category?.trim().toUpperCase()
    if (cat && !map.has(cat)) {
      map.set(cat, { name: cat, date_from: '', date_end: '', time_from: '08:00', time_end: '10:00' })
    }
  }
  return Array.from(map.values())
})

const activeTermMeta = computed(() => {
  if (termFilter.value === 'all') return null
  return availableTerms.value.find((t) => t.name === termFilter.value.toUpperCase()) ?? null
})

const copyableSourceTerms = computed(() =>
  availableTerms.value.filter(
    (t) => t.name !== termFilter.value.toUpperCase() && termCount(t.name) > 0,
  ),
)

// Selected weekday (1 = Mon .. 7 = Sun); defaults to current real weekday or Monday
const jsDay = new Date().getDay()
const todayIsoWeekday = jsDay === 0 ? 7 : jsDay
const selectedDay = ref<number>(todayIsoWeekday)

// Modal state
const modalOpen = ref(false)
const editingEntry = ref<ScheduleEntry | null>(null)
const modalPrefill = ref<SchedulePrefill | null>(null)

// Inline quick add in Daily Schedule view
const quickDayForm = ref({
  title: '',
  subtitle: '',
  start_time: '09:00',
  end_time: '10:00',
  color: 'blue' as ScheduleColor,
  schedule_group: 'daily' as ScheduleGroup,
})

const allWeekdays = [
  { id: 1, label: 'Monday', short: 'Mon' },
  { id: 2, label: 'Tuesday', short: 'Tue' },
  { id: 3, label: 'Wednesday', short: 'Wed' },
  { id: 4, label: 'Thursday', short: 'Thu' },
  { id: 5, label: 'Friday', short: 'Fri' },
  { id: 6, label: 'Saturday', short: 'Sat' },
  { id: 7, label: 'Sunday', short: 'Sun' },
]

const visibleWeekdays = computed(() =>
  showWeekend.value ? allWeekdays : allWeekdays.slice(0, 5),
)

const groupTabs: Array<{ id: 'all' | ScheduleGroup; label: string }> = [
  { id: 'all', label: 'All Schedules' },
  { id: 'school', label: 'School Timetable' },
  { id: 'daily', label: 'Daily Routine' },
  { id: 'work', label: 'Work' },
  { id: 'personal', label: 'Personal' },
]

const filteredEntries = computed(() => {
  const q = searchQuery.value.trim().toLowerCase()
  return scheduleEntries.value.filter((entry) => {
    if (groupFilter.value !== 'all' && entry.schedule_group !== groupFilter.value) {
      return false
    }
    if (termFilter.value !== 'all' && (entry.category ?? '').toUpperCase() !== termFilter.value.toUpperCase()) {
      return false
    }
    if (q) {
      const hit =
        entry.title.toLowerCase().includes(q) ||
        (entry.subtitle ?? '').toLowerCase().includes(q) ||
        (entry.location ?? '').toLowerCase().includes(q) ||
        (entry.instructor ?? '').toLowerCase().includes(q) ||
        (entry.category ?? '').toLowerCase().includes(q)
      if (!hit) return false
    }
    return true
  })
})

function termCount(term: string): number {
  if (term === 'all') return scheduleEntries.value.length
  return scheduleEntries.value.filter((e) => (e.category ?? '').toUpperCase() === term.toUpperCase()).length
}

function submitNewTerm(): void {
  const created = createScheduleTerm(termForm.value)
  if (!created) return
  termFilter.value = created.name
  creatingTerm.value = false
  termForm.value = {
    name: '',
    date_from: '',
    date_end: '',
    time_from: '08:00',
    time_end: '10:00',
  }
}

function submitCopyOldSchedule(): void {
  if (termFilter.value === 'all' || !copySourceTerm.value) return
  copyScheduleFromTerm(copySourceTerm.value, termFilter.value)
  copyingOpen.value = false
  copySourceTerm.value = ''
}

function selectTermFilter(name: string): void {
  termFilter.value = name
  confirmDeleteTerm.value = false
  confirmClearSubjects.value = false
}

function handleDeleteTermClick(): void {
  if (termFilter.value === 'all') return
  if (!confirmDeleteTerm.value) {
    confirmDeleteTerm.value = true
    return
  }
  const targetName = termFilter.value
  if (termCount(targetName) > 0) {
    clearSchedulesByTerm(targetName)
  }
  const match = scheduleTerms.value.find(
    (t) => t.name.trim().toUpperCase() === targetName.trim().toUpperCase(),
  )
  if (match) {
    deleteScheduleTerm(match.id)
  }
  termFilter.value = 'all'
  confirmDeleteTerm.value = false
  notify(`Deleted term "${targetName}"`)
}

function handleClearSubjects(): void {
  if (!confirmClearSubjects.value) {
    confirmClearSubjects.value = true
    setTimeout(() => {
      confirmClearSubjects.value = false
    }, 3000)
    return
  }
  clearSchedulesByTerm(termFilter.value)
  confirmClearSubjects.value = false
}

function groupCount(groupId: 'all' | ScheduleGroup): number {
  if (groupId === 'all') return scheduleEntries.value.length
  return scheduleEntries.value.filter((e) => e.schedule_group === groupId).length
}

const standardSchoolTimes = [
  '07:00',
  '08:00',
  '09:00',
  '10:00',
  '11:00',
  '12:00',
  '13:00',
  '14:00',
  '15:00',
  '16:00',
]

const timeRows = computed(() => {
  const slots = new Set<string>(groupFilter.value === 'daily' ? [] : standardSchoolTimes)
  if (activeTermMeta.value?.time_from) {
    slots.add(activeTermMeta.value.time_from.slice(0, 5))
  }
  filteredEntries.value.forEach((entry) => {
    if (entry.start_time) {
      slots.add(entry.start_time.slice(0, 5))
    }
  })
  return Array.from(slots).sort((a, b) => a.localeCompare(b))
})

function formatTime12h(hhmm: string): string {
  const parts = hhmm.split(':').map(Number)
  const h = parts[0] ?? 0
  const m = parts[1] ?? 0
  const suffix = h >= 12 ? 'PM' : 'AM'
  const hour12 = h % 12 === 0 ? 12 : h % 12
  return `${hour12}:${String(m).padStart(2, '0')} ${suffix}`
}

function durationMinutes(start: string, end: string): number {
  const [sh, sm] = start.split(':').map(Number)
  const [eh, em] = end.split(':').map(Number)
  return Math.max(0, (eh ?? 0) * 60 + (em ?? 0) - ((sh ?? 0) * 60 + (sm ?? 0)))
}

function spanEntriesForTime(time: string): ScheduleEntry[] {
  return filteredEntries.value
    .filter((e) => e.spans_all_days && e.start_time.slice(0, 5) === time)
    .sort((a, b) => a.sort_order - b.sort_order)
}

function cellEntries(dayId: number, time: string): ScheduleEntry[] {
  return filteredEntries.value
    .filter(
      (e) =>
        !e.spans_all_days &&
        e.day_of_week === dayId &&
        e.start_time.slice(0, 5) === time,
    )
    .sort((a, b) => a.sort_order - b.sort_order)
}

const dailyTimelineEntries = computed(() => {
  return filteredEntries.value
    .filter((e) => e.spans_all_days || e.day_of_week === selectedDay.value)
    .slice()
    .sort((a, b) => {
      const timeCmp = a.start_time.localeCompare(b.start_time)
      if (timeCmp !== 0) return timeCmp
      return a.sort_order - b.sort_order
    })
})

const selectedDayMeta = computed(
  () => allWeekdays.find((d) => d.id === selectedDay.value) ?? allWeekdays[0]!,
)

const dailyTotalMinutes = computed(() =>
  dailyTimelineEntries.value
    .filter((e) => e.is_active)
    .reduce((acc, item) => acc + durationMinutes(item.start_time, item.end_time), 0),
)

const dailyHoursLabel = computed(() => {
  const hrs = (dailyTotalMinutes.value / 60).toFixed(1)
  return hrs.endsWith('.0') ? `${hrs.slice(0, -2)}h` : `${hrs}h`
})

function addOneHour(hhmm: string): string {
  const [h, m] = hhmm.split(':').map(Number)
  const nextH = Math.min(23, (h ?? 8) + 1)
  return `${String(nextH).padStart(2, '0')}:${String(m ?? 0).padStart(2, '0')}`
}

function openCreateModal(prefill?: SchedulePrefill): void {
  editingEntry.value = null
  const termMeta = activeTermMeta.value
  modalPrefill.value = {
    day_of_week: viewMode.value === 'daily' ? selectedDay.value : 1,
    schedule_group: groupFilter.value === 'all' ? 'school' : groupFilter.value,
    category: termMeta?.name,
    start_time: termMeta?.time_from || undefined,
    end_time: termMeta?.time_end || undefined,
    ...prefill,
  }
  modalOpen.value = true
}

function openEditModal(entry: ScheduleEntry): void {
  editingEntry.value = entry
  modalPrefill.value = null
  modalOpen.value = true
}

function jumpToDay(dayId: number): void {
  selectedDay.value = dayId
  viewMode.value = 'daily'
}

function submitQuickDayBlock(): void {
  const title = quickDayForm.value.title.trim()
  if (!title) return
  if (quickDayForm.value.end_time <= quickDayForm.value.start_time) {
    notify('End time must be after start time')
    return
  }

  addScheduleEntry({
    title,
    subtitle: quickDayForm.value.subtitle.trim() || null,
    location: quickDayForm.value.subtitle.trim() || null,
    schedule_group: groupFilter.value === 'all' ? quickDayForm.value.schedule_group : groupFilter.value,
    day_of_week: selectedDay.value,
    start_time: quickDayForm.value.start_time,
    end_time: quickDayForm.value.end_time,
    color: quickDayForm.value.color,
    category: groupFilter.value === 'school' ? 'Class' : 'Daily',
  })

  quickDayForm.value.title = ''
  quickDayForm.value.subtitle = ''
}

function toggleEntryActive(entry: ScheduleEntry): void {
  updateScheduleEntry(
    entry.id,
    { is_active: !entry.is_active },
    entry.is_active ? `Paused "${entry.title}"` : `Activated "${entry.title}"`,
  )
}
</script>

<template>
  <div class="schedule-page">
    <!-- Top Header -->
    <div class="sched-header">
      <div class="title-cluster">
        <span class="sched-logo-badge">
          <AppIcon name="calendar" :size="18" />
        </span>
        <div>
          <h1 class="page-title">Weekly Timetable &amp; Daily Schedule</h1>
          <p class="page-sub">
            Organize weekly school classes, shared breaks, and personal day routines with instant create, edit, and delete.
          </p>
        </div>
      </div>

      <div class="header-actions">
        <div class="mode-tabs" role="tablist">
          <button
            type="button"
            class="mode-tab"
            :class="{ active: viewMode === 'weekly' }"
            @click="viewMode = 'weekly'"
          >
            <AppIcon name="kanban" :size="13" />
            <span>Weekly Timetable</span>
          </button>
          <button
            type="button"
            class="mode-tab"
            :class="{ active: viewMode === 'daily' }"
            @click="viewMode = 'daily'"
          >
            <AppIcon name="clock" :size="13" />
            <span>Daily Schedule</span>
          </button>
        </div>

        <button type="button" class="btn" @click="handleClearSubjects">
          <AppIcon name="trash" :size="13" />
          <span>
            {{
              confirmClearSubjects
                ? 'Click Again to Clear'
                : termFilter === 'all'
                  ? 'Clear All Subjects'
                  : `Clear ${termFilter}`
            }}
          </span>
        </button>

        <button type="button" class="btn btn-primary" @click="openCreateModal()">
          <AppIcon name="plus" :size="14" />
          <span>Add Subject</span>
        </button>
      </div>
    </div>

    <!-- Toolbar: Group Filters + Search + Week Days Toggle -->
    <div class="card sched-toolbar">
      <div class="group-pills">
        <button
          v-for="tab in groupTabs"
          :key="tab.id"
          type="button"
          class="group-pill"
          :class="{ active: groupFilter === tab.id }"
          @click="groupFilter = tab.id"
        >
          <span>{{ tab.label }}</span>
          <span class="group-count mono">{{ groupCount(tab.id) }}</span>
        </button>
      </div>

      <div class="toolbar-right">
        <label class="search-box">
          <AppIcon name="search" :size="13" class="muted-icon" />
          <input
            v-model="searchQuery"
            type="text"
            class="search-input"
            placeholder="Search subject, room, teacher..."
          />
        </label>

        <button
          v-if="viewMode === 'weekly'"
          type="button"
          class="weekend-toggle"
          :class="{ active: showWeekend }"
          @click="showWeekend = !showWeekend"
        >
          {{ showWeekend ? 'Mon – Sun (7d)' : 'Mon – Fri (5d)' }}
        </button>
      </div>
    </div>

    <!-- Academic Year / Term Strip & Creator -->
    <div v-if="groupFilter === 'all' || groupFilter === 'school'" class="card term-toolbar">
      <div class="term-toolbar-top">
        <div class="group-pills">
          <span class="term-strip-label mono">TERM</span>
          <button
            type="button"
            class="group-pill"
            :class="{ active: termFilter === 'all' }"
            @click="selectTermFilter('all')"
          >
            <span>All Terms</span>
            <span class="group-count mono">{{ termCount('all') }}</span>
          </button>
          <button
            v-for="term in availableTerms"
            :key="term.name"
            type="button"
            class="group-pill mono"
            :class="{ active: termFilter === term.name }"
            @click="selectTermFilter(term.name)"
          >
            <span>{{ term.name }}</span>
            <span class="group-count">{{ termCount(term.name) }}</span>
          </button>

          <button
            type="button"
            class="group-pill term-new-btn"
            @click="creatingTerm = !creatingTerm"
          >
            <AppIcon name="plus" :size="11" />
            <span>{{ creatingTerm ? 'Close' : 'Create Term (Y1, Y2...)' }}</span>
          </button>
        </div>

        <div v-if="termFilter !== 'all'" class="term-actions-right">
          <div v-if="activeTermMeta && (activeTermMeta.date_from || activeTermMeta.time_from)" class="term-meta-badge mono">
            <span v-if="activeTermMeta.date_from || activeTermMeta.date_end">
              {{ activeTermMeta.date_from || '...' }} → {{ activeTermMeta.date_end || '...' }}
            </span>
            <span v-if="activeTermMeta.time_from || activeTermMeta.time_end">
              · {{ activeTermMeta.time_from || '08:00' }}–{{ activeTermMeta.time_end || '10:00' }}
            </span>
          </div>

          <div v-if="copyableSourceTerms.length > 0" class="copy-term-wrap">
            <button
              v-if="!copyingOpen"
              type="button"
              class="group-pill"
              @click="copySourceTerm = copyableSourceTerms[0]?.name ?? ''; copyingOpen = true"
            >
              <AppIcon name="refresh" :size="11" />
              <span>Copy Old Schedule</span>
            </button>
            <form v-else class="term-add-form" @submit.prevent="submitCopyOldSchedule">
              <select v-model="copySourceTerm" class="term-select mono">
                <option v-for="src in copyableSourceTerms" :key="src.name" :value="src.name">
                  Copy from {{ src.name }} ({{ termCount(src.name) }})
                </option>
              </select>
              <button type="submit" class="group-pill active">Copy</button>
              <button type="button" class="group-pill" @click="copyingOpen = false">Cancel</button>
            </form>
          </div>

          <button
            type="button"
            class="group-pill term-delete-btn"
            :class="{ confirming: confirmDeleteTerm }"
            @click="handleDeleteTermClick"
            @mouseleave="confirmDeleteTerm = false"
          >
            <AppIcon name="trash" :size="11" />
            <span>{{ confirmDeleteTerm ? `Confirm Delete ${termFilter}` : 'Delete Term' }}</span>
          </button>
        </div>
      </div>

      <form v-if="creatingTerm" class="term-creator-form" @submit.prevent="submitNewTerm">
        <label class="term-field">
          <span class="mono">Term Name *</span>
          <input v-model="termForm.name" type="text" class="term-field-input mono" placeholder="e.g. Y1, Y1 M1, Y2" required />
        </label>
        <label class="term-field">
          <span class="mono">Date From</span>
          <input v-model="termForm.date_from" type="date" class="term-field-input mono" />
        </label>
        <label class="term-field">
          <span class="mono">Date End</span>
          <input v-model="termForm.date_end" type="date" class="term-field-input mono" />
        </label>
        <label class="term-field">
          <span class="mono">Time From</span>
          <input v-model="termForm.time_from" type="time" class="term-field-input mono" />
        </label>
        <label class="term-field">
          <span class="mono">Time End</span>
          <input v-model="termForm.time_end" type="time" class="term-field-input mono" />
        </label>
        <div class="term-creator-btns">
          <button type="submit" class="btn btn-primary">Save Term</button>
        </div>
      </form>
    </div>

    <!-- WEEKLY TIMETABLE VIEW -->
    <section v-if="viewMode === 'weekly'" class="card timetable-card">
      <div class="timetable-scroll">
        <div
          class="timetable-grid"
          :style="{
            '--day-cols': visibleWeekdays.length,
          }"
        >
          <!-- Column Headers -->
          <div class="tt-head tt-time-head">Time</div>
          <button
            v-for="day in visibleWeekdays"
            :key="day.id"
            type="button"
            class="tt-head tt-day-head"
            :class="{ 'is-today': day.id === todayIsoWeekday }"
            :title="`Open ${day.label} daily schedule`"
            @click="jumpToDay(day.id)"
          >
            <span>{{ day.label }}</span>
            <span v-if="day.id === todayIsoWeekday" class="today-dot" />
          </button>

          <!-- Time Rows -->
          <template v-for="time in timeRows" :key="time">
            <div class="tt-time-cell mono">
              {{ formatTime12h(time) }}
            </div>

            <!-- Full-Width Spanning Row (e.g. Lunch Break / Daily Routine) -->
            <template v-if="spanEntriesForTime(time).length > 0 && visibleWeekdays.every(d => cellEntries(d.id, time).length === 0)">
              <div
                class="tt-span-row"
                :style="{ gridColumn: `2 / span ${visibleWeekdays.length}` }"
              >
                <div
                  v-for="spanItem in spanEntriesForTime(time)"
                  :key="spanItem.id"
                  class="tt-span-pill"
                  :class="[`tone-${spanItem.color}`, { inactive: !spanItem.is_active }]"
                  @click="openEditModal(spanItem)"
                >
                  <div class="span-pill-content">
                    <AppIcon name="clock" :size="14" />
                    <strong>{{ spanItem.title }}</strong>
                    <span v-if="spanItem.subtitle" class="span-sub">· {{ spanItem.subtitle }}</span>
                    <span class="span-time mono">
                      {{ formatTime12h(spanItem.start_time) }} – {{ formatTime12h(spanItem.end_time) }}
                    </span>
                  </div>
                  <div class="card-hover-actions" @click.stop>
                    <button type="button" class="mini-action" title="Edit" @click="openEditModal(spanItem)">
                      <AppIcon name="edit" :size="12" />
                    </button>
                    <button type="button" class="mini-action danger" title="Delete" @click="deleteScheduleEntry(spanItem.id)">
                      <AppIcon name="trash" :size="12" />
                    </button>
                  </div>
                </div>
              </div>
            </template>

            <!-- Normal Per-Day Grid Cells -->
            <template v-else>
              <div
                v-for="day in visibleWeekdays"
                :key="`${time}-${day.id}`"
                class="tt-cell"
                :class="{ 'is-today-col': day.id === todayIsoWeekday }"
              >
                <!-- Show any spanning items cleanly at top if mixed with day blocks -->
                <div
                  v-for="spanItem in spanEntriesForTime(time)"
                  :key="`sp-${day.id}-${spanItem.id}`"
                  class="tt-block"
                  :class="[`tone-${spanItem.color}`, { inactive: !spanItem.is_active }]"
                  @click="openEditModal(spanItem)"
                >
                  <div class="block-top">
                    <span class="block-title">{{ spanItem.title }}</span>
                    <div class="card-hover-actions" @click.stop>
                      <button type="button" class="mini-action danger" title="Delete" @click="deleteScheduleEntry(spanItem.id)">
                        <AppIcon name="trash" :size="11" />
                      </button>
                    </div>
                  </div>
                  <span v-if="spanItem.subtitle" class="block-sub">{{ spanItem.subtitle }}</span>
                </div>

                <!-- Day-Specific Blocks -->
                <div
                  v-for="item in cellEntries(day.id, time)"
                  :key="item.id"
                  class="tt-block"
                  :class="[`tone-${item.color}`, { inactive: !item.is_active }]"
                  @click="openEditModal(item)"
                >
                  <div class="block-top">
                    <span class="block-title">{{ item.title }}</span>
                    <div class="card-hover-actions" @click.stop>
                      <button type="button" class="mini-action" title="Edit" @click="openEditModal(item)">
                        <AppIcon name="edit" :size="11" />
                      </button>
                      <button type="button" class="mini-action danger" title="Delete" @click="deleteScheduleEntry(item.id)">
                        <AppIcon name="trash" :size="11" />
                      </button>
                    </div>
                  </div>
                  <div class="block-meta">
                    <span v-if="item.subtitle || item.location" class="block-sub">
                      {{ item.subtitle || item.location }}
                    </span>
                    <span v-if="groupFilter === 'all' && item.schedule_group !== 'school'" class="block-group-tag">
                      {{ item.schedule_group }}
                    </span>
                  </div>
                </div>

                <button
                  type="button"
                  class="cell-add-slot"
                  :title="`Add block on ${day.label} at ${formatTime12h(time)}`"
                  @click="openCreateModal({
                    day_of_week: day.id,
                    start_time: time,
                    end_time: addOneHour(time),
                    schedule_group: groupFilter === 'all' ? 'school' : groupFilter,
                  })"
                >
                  <AppIcon name="plus" :size="12" />
                </button>
              </div>
            </template>
          </template>
        </div>
      </div>
    </section>

    <!-- DAILY SCHEDULE VIEW -->
    <section v-else class="card daily-card">
      <!-- Day Selector Pills -->
      <div class="daily-header">
        <div class="day-tabs">
          <button
            v-for="day in allWeekdays"
            :key="day.id"
            type="button"
            class="day-tab"
            :class="{
              active: selectedDay === day.id,
              'is-today': day.id === todayIsoWeekday,
            }"
            @click="selectedDay = day.id"
          >
            <span>{{ day.short }}</span>
            <span v-if="day.id === todayIsoWeekday" class="today-chip">Today</span>
          </button>
        </div>

        <div class="daily-stats">
          <span class="pill-badge">{{ selectedDayMeta.label }}</span>
          <span class="pill-badge mono">{{ dailyTimelineEntries.length }} blocks · {{ dailyHoursLabel }}</span>
        </div>
      </div>

      <!-- Quick Add Daily Block Bar -->
      <form class="daily-quick-add" @submit.prevent="submitQuickDayBlock">
        <input
          v-model="quickDayForm.title"
          type="text"
          class="quick-field quick-title"
          :placeholder="`Add activity to ${selectedDayMeta.label} (e.g. Evening Coding, Math Study)...`"
        />
        <input
          v-model="quickDayForm.subtitle"
          type="text"
          class="quick-field quick-room"
          placeholder="Room / Place"
        />
        <input v-model="quickDayForm.start_time" type="time" class="quick-field quick-time mono" />
        <span class="time-sep">–</span>
        <input v-model="quickDayForm.end_time" type="time" class="quick-field quick-time mono" />
        <select v-model="quickDayForm.color" class="quick-field quick-color" aria-label="Block color">
          <option value="blue">Blue</option>
          <option value="emerald">Emerald</option>
          <option value="amber">Amber</option>
          <option value="violet">Violet</option>
          <option value="rose">Rose</option>
          <option value="cyan">Cyan</option>
          <option value="slate">Slate</option>
        </select>
        <button type="submit" class="btn btn-primary">
          <AppIcon name="plus" :size="13" />
          <span>Add to {{ selectedDayMeta.short }}</span>
        </button>
      </form>

      <!-- Timeline List -->
      <div class="daily-timeline">
        <div v-if="dailyTimelineEntries.length === 0" class="daily-empty">
          <AppIcon name="calendar" :size="22" />
          <p>No schedule blocks on {{ selectedDayMeta.label }} for this filter yet.</p>
          <button type="button" class="btn btn-primary" @click="openCreateModal({ day_of_week: selectedDay })">
            Create {{ selectedDayMeta.label }} Block
          </button>
        </div>

        <div
          v-for="item in dailyTimelineEntries"
          :key="item.id"
          class="timeline-row"
          :class="[`tone-${item.color}`, { inactive: !item.is_active }]"
        >
          <div class="timeline-time-col mono">
            <strong>{{ formatTime12h(item.start_time) }}</strong>
            <span>{{ formatTime12h(item.end_time) }}</span>
            <span class="dur-tag">{{ durationMinutes(item.start_time, item.end_time) }}m</span>
          </div>

          <div class="timeline-body" @click="openEditModal(item)">
            <div class="timeline-main">
              <div class="timeline-title-row">
                <h3 class="timeline-title">{{ item.title }}</h3>
                <span class="pill-badge">{{ item.schedule_group }}</span>
                <span v-if="item.spans_all_days" class="pill-badge">Every Day</span>
                <span v-if="!item.is_active" class="pill-badge">Paused</span>
              </div>

              <div class="timeline-meta">
                <span v-if="item.subtitle || item.location" class="meta-chip">
                  <AppIcon name="map-pin" :size="12" />
                  {{ item.subtitle || item.location }}
                </span>
                <span v-if="item.instructor" class="meta-chip">
                  <AppIcon name="user" :size="12" />
                  {{ item.instructor }}
                </span>
                <span v-if="item.category" class="meta-chip">
                  <AppIcon name="layers" :size="12" />
                  {{ item.category }}
                </span>
              </div>

              <p v-if="item.notes" class="timeline-notes">{{ item.notes }}</p>
            </div>

            <div class="timeline-actions" @click.stop>
              <button
                type="button"
                class="tl-btn"
                :title="item.is_active ? 'Pause block' : 'Activate block'"
                @click="toggleEntryActive(item)"
              >
                <AppIcon :name="item.is_active ? 'check-circle' : 'clock'" :size="14" />
              </button>
              <button type="button" class="tl-btn" title="Edit block" @click="openEditModal(item)">
                <AppIcon name="edit" :size="14" />
              </button>
              <button type="button" class="tl-btn danger" title="Delete block" @click="deleteScheduleEntry(item.id)">
                <AppIcon name="trash" :size="14" />
              </button>
            </div>
          </div>
        </div>
      </div>
    </section>

    <ScheduleModal
      :open="modalOpen"
      :entry="editingEntry"
      :prefill="modalPrefill"
      @close="modalOpen = false"
    />
  </div>
</template>

<style scoped>
.schedule-page {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.sched-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  flex-wrap: wrap;
}

.title-cluster {
  display: flex;
  align-items: center;
  gap: 12px;
}

.sched-logo-badge {
  width: 38px;
  height: 38px;
  border-radius: 11px;
  background: var(--accent-soft);
  border: 1px solid var(--accent-soft-border);
  color: var(--accent-text);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.page-title {
  font-size: 20px;
  font-weight: 700;
  letter-spacing: -0.025em;
}

.page-sub {
  font-size: 12.5px;
  color: var(--text-muted);
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.mode-tabs {
  display: inline-flex;
  padding: 3px;
  border-radius: 10px;
  background: var(--bg-surface-subtle);
  border: 1px solid var(--border-color);
  gap: 3px;
}

.mode-tab {
  border: none;
  background: transparent;
  color: var(--text-secondary);
  border-radius: 7px;
  padding: 6px 11px;
  font-size: 12px;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

.mode-tab.active {
  background: var(--bg-surface);
  color: var(--text-primary);
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.16);
}

.sched-toolbar {
  padding: 10px 14px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}

.group-pills {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
}

.group-pill {
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
  color: var(--text-secondary);
  border-radius: 999px;
  padding: 5px 11px;
  font-size: 12px;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

.group-pill.active {
  background: var(--accent-soft);
  border-color: var(--accent-primary-top);
  color: var(--accent-text);
}

.group-count {
  font-size: 10.5px;
  opacity: 0.85;
}

.toolbar-right {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.term-toolbar {
  padding: 12px 14px;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.term-toolbar-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}

.term-actions-right {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}

.term-meta-badge {
  font-size: 11px;
  color: var(--text-secondary);
  padding: 4px 10px;
  border-radius: 999px;
  background: var(--bg-surface-subtle);
  border: 1px solid var(--border-color);
}

.term-creator-form {
  display: grid;
  grid-template-columns: repeat(6, minmax(0, 1fr));
  gap: 10px;
  align-items: end;
  padding-top: 10px;
  border-top: 1px solid var(--border-color);
}

.term-field {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.term-field span {
  font-size: 10.5px;
  font-weight: 700;
  color: var(--text-muted);
}

.term-field-input,
.term-select {
  height: 32px;
  padding: 0 9px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
  color: var(--text-primary);
  font-size: 12px;
  outline: none;
}

.term-creator-btns {
  display: flex;
  justify-content: flex-end;
}

@media (max-width: 900px) {
  .term-creator-form {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

.term-strip-label {
  font-size: 10.5px;
  font-weight: 700;
  letter-spacing: 0.08em;
  color: var(--text-muted);
  margin-right: 4px;
}

.term-new-btn {
  border-style: dashed;
}

.term-delete-btn {
  color: #f87171;
  border-color: rgba(239, 68, 68, 0.28);
}

.term-delete-btn:hover,
.term-delete-btn.confirming {
  background: rgba(239, 68, 68, 0.14);
  border-color: rgba(239, 68, 68, 0.55);
  color: #fecaca;
}

.term-add-form {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

.term-add-input {
  width: 96px;
  height: 28px;
  padding: 0 8px;
  border-radius: 999px;
  border: 1px solid var(--accent-primary-top);
  background: var(--bg-surface-subtle);
  color: var(--text-primary);
  font-size: 11.5px;
  outline: none;
}

.search-box {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  height: 32px;
  padding: 0 10px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
}

.search-input {
  border: none;
  background: transparent;
  outline: none;
  font-size: 12.5px;
  width: 200px;
  color: var(--text-primary);
}

.muted-icon {
  color: var(--text-muted);
}

.weekend-toggle {
  height: 32px;
  padding: 0 10px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
  color: var(--text-secondary);
  font-size: 12px;
  font-weight: 600;
}

.weekend-toggle.active {
  background: var(--accent-soft);
  border-color: var(--accent-soft-border);
  color: var(--accent-text);
}

/* WEEKLY TIMETABLE GRID */
.timetable-card {
  overflow: hidden;
  padding: 0;
}

.timetable-scroll {
  overflow-x: auto;
}

.timetable-grid {
  display: grid;
  grid-template-columns: 92px repeat(var(--day-cols, 5), minmax(148px, 1fr));
  min-width: 780px;
}

.tt-head {
  padding: 12px 10px;
  font-size: 12.5px;
  font-weight: 700;
  color: var(--text-primary);
  background: var(--bg-surface-subtle);
  border-bottom: 1px solid var(--border-color);
  border-right: 1px solid var(--border-subtle);
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
}

.tt-day-head {
  border-top: none;
  border-left: none;
  transition: background-color 140ms ease, color 140ms ease;
}

.tt-day-head:hover {
  background: var(--bg-surface-hover);
  color: var(--accent-text);
}

.tt-day-head.is-today {
  color: var(--accent-text);
  background: var(--accent-soft);
}

.today-dot {
  width: 6px;
  height: 6px;
  border-radius: 999px;
  background: var(--accent-primary-top);
}

.tt-time-cell {
  padding: 12px 10px;
  font-size: 11.5px;
  font-weight: 600;
  color: var(--text-secondary);
  border-right: 1px solid var(--border-color);
  border-bottom: 1px solid var(--border-subtle);
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--bg-surface);
}

.tt-span-row {
  padding: 6px;
  border-bottom: 1px solid var(--border-subtle);
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.tt-span-pill {
  border-radius: 10px;
  padding: 9px 14px;
  border: 1px solid transparent;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  cursor: pointer;
  transition: transform 130ms var(--ease-out), border-color 130ms ease;
}

.tt-span-pill:hover {
  transform: translateY(-1px);
}

.span-pill-content {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  font-size: 13px;
  flex-wrap: wrap;
}

.span-sub,
.span-time {
  font-size: 11.5px;
  opacity: 0.85;
}

.tt-cell {
  min-height: 68px;
  padding: 6px;
  border-right: 1px solid var(--border-subtle);
  border-bottom: 1px solid var(--border-subtle);
  display: flex;
  flex-direction: column;
  gap: 5px;
  position: relative;
}

.tt-cell.is-today-col {
  background: rgba(37, 99, 235, 0.03);
}

.tt-block {
  border-radius: 9px;
  padding: 7px 9px;
  border: 1px solid transparent;
  cursor: pointer;
  display: flex;
  flex-direction: column;
  gap: 2px;
  transition: transform 130ms var(--ease-out), box-shadow 130ms ease;
}

.tt-block:hover {
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.14);
}

.tt-block.inactive,
.tt-span-pill.inactive,
.timeline-row.inactive {
  opacity: 0.48;
}

.block-top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 4px;
}

.block-title {
  font-size: 12.5px;
  font-weight: 700;
  line-height: 1.25;
}

.block-meta {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 4px;
  flex-wrap: wrap;
}

.block-sub {
  font-size: 11px;
  opacity: 0.85;
}

.block-group-tag {
  font-size: 9.5px;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  font-weight: 700;
  padding: 1px 5px;
  border-radius: 4px;
  background: rgba(0, 0, 0, 0.14);
}

.card-hover-actions {
  display: inline-flex;
  align-items: center;
  gap: 2px;
  opacity: 0;
  transition: opacity 120ms ease;
}

.tt-block:hover .card-hover-actions,
.tt-span-pill:hover .card-hover-actions {
  opacity: 1;
}

.mini-action {
  width: 20px;
  height: 20px;
  border-radius: 5px;
  border: none;
  background: rgba(0, 0, 0, 0.12);
  color: inherit;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.mini-action:hover {
  background: rgba(0, 0, 0, 0.22);
}

.mini-action.danger:hover {
  background: rgba(239, 68, 68, 0.85);
  color: #ffffff;
}

.cell-add-slot {
  margin-top: auto;
  height: 22px;
  width: 100%;
  border-radius: 6px;
  border: 1px dashed transparent;
  background: transparent;
  color: var(--text-muted);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  opacity: 0;
  transition: opacity 120ms ease, border-color 120ms ease, background-color 120ms ease;
}

.tt-cell:hover .cell-add-slot {
  opacity: 1;
  border-color: var(--border-color);
  background: var(--bg-surface-subtle);
}

.cell-add-slot:hover {
  color: var(--accent-text);
  border-color: var(--accent-soft-border);
}

/* Semantic Color Tones (Light & Obsidian Dark adaptive) */
.tone-emerald {
  background: #d1fae5;
  border-color: #6ee7b7;
  color: #064e3b;
}

.tone-blue {
  background: #dbeafe;
  border-color: #93c5fd;
  color: #1e3a8a;
}

.tone-amber {
  background: #fef3c7;
  border-color: #fcd34d;
  color: #78350f;
}

.tone-violet {
  background: #ede9fe;
  border-color: #c4b5fd;
  color: #4c1d95;
}

.tone-rose {
  background: #ffe4e6;
  border-color: #fda4af;
  color: #881337;
}

.tone-cyan {
  background: #cffafe;
  border-color: #67e8f9;
  color: #164e63;
}

.tone-slate {
  background: #e2e8f0;
  border-color: #cbd5e1;
  color: #1e293b;
}

:root[data-theme='dark'] .tone-emerald {
  background: rgba(16, 185, 129, 0.16);
  border-color: rgba(52, 211, 153, 0.34);
  color: #a7f3d0;
}

:root[data-theme='dark'] .tone-blue {
  background: rgba(29, 78, 216, 0.24);
  border-color: rgba(59, 130, 246, 0.42);
  color: #bfdbfe;
}

:root[data-theme='dark'] .tone-amber {
  background: rgba(245, 158, 11, 0.16);
  border-color: rgba(251, 191, 36, 0.34);
  color: #fde68a;
}

:root[data-theme='dark'] .tone-violet {
  background: rgba(139, 92, 246, 0.18);
  border-color: rgba(167, 139, 250, 0.36);
  color: #ddd6fe;
}

:root[data-theme='dark'] .tone-rose {
  background: rgba(244, 63, 94, 0.18);
  border-color: rgba(251, 113, 133, 0.35);
  color: #fecdd3;
}

:root[data-theme='dark'] .tone-cyan {
  background: rgba(6, 182, 212, 0.16);
  border-color: rgba(34, 211, 238, 0.34);
  color: #a5f3fc;
}

:root[data-theme='dark'] .tone-slate {
  background: rgba(148, 163, 184, 0.14);
  border-color: rgba(148, 163, 184, 0.28);
  color: #e2e8f0;
}

/* DAILY SCHEDULE TIMELINE */
.daily-card {
  padding: 16px 18px;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.daily-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  flex-wrap: wrap;
}

.day-tabs {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
}

.day-tab {
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
  color: var(--text-secondary);
  border-radius: 9px;
  padding: 6px 12px;
  font-size: 12.5px;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

.day-tab.active {
  background: var(--accent-soft);
  border-color: var(--accent-primary-top);
  color: var(--accent-text);
}

.today-chip {
  font-size: 9.5px;
  padding: 1px 5px;
  border-radius: 999px;
  background: var(--accent-primary);
  color: #ffffff;
}

.daily-stats {
  display: flex;
  align-items: center;
  gap: 6px;
}

.daily-quick-add {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px;
  border-radius: 12px;
  background: var(--bg-surface-subtle);
  border: 1px solid var(--border-color);
  flex-wrap: wrap;
}

.quick-field {
  height: 34px;
  padding: 0 10px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface);
  color: var(--text-primary);
  font-size: 12.5px;
  outline: none;
}

.quick-title {
  flex: 2;
  min-width: 190px;
}

.quick-room {
  flex: 1;
  min-width: 110px;
}

.quick-time {
  width: 106px;
}

.quick-color {
  width: 96px;
}

.time-sep {
  color: var(--text-muted);
}

.daily-timeline {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.daily-empty {
  padding: 36px 18px;
  text-align: center;
  color: var(--text-muted);
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
}

.timeline-row {
  display: grid;
  grid-template-columns: 112px 1fr;
  gap: 12px;
  padding: 11px 14px;
  border-radius: 12px;
  border: 1px solid transparent;
}

.timeline-time-col {
  display: flex;
  flex-direction: column;
  gap: 2px;
  font-size: 11.5px;
  border-right: 1px solid rgba(128, 128, 128, 0.22);
  padding-right: 10px;
}

.dur-tag {
  font-size: 10.5px;
  opacity: 0.78;
}

.timeline-body {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 10px;
  cursor: pointer;
}

.timeline-main {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.timeline-title-row {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.timeline-title {
  font-size: 14px;
  font-weight: 700;
}

.timeline-meta {
  display: flex;
  align-items: center;
  gap: 12px;
  font-size: 12px;
  opacity: 0.88;
  flex-wrap: wrap;
}

.meta-chip {
  display: inline-flex;
  align-items: center;
  gap: 4px;
}

.timeline-notes {
  font-size: 12px;
  opacity: 0.85;
  margin-top: 2px;
}

.timeline-actions {
  display: flex;
  align-items: center;
  gap: 4px;
}

.tl-btn {
  width: 28px;
  height: 28px;
  border-radius: 7px;
  border: 1px solid rgba(128, 128, 128, 0.25);
  background: rgba(255, 255, 255, 0.14);
  color: inherit;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.tl-btn.danger:hover {
  background: rgba(239, 68, 68, 0.85);
  color: #ffffff;
}

@media (max-width: 720px) {
  .timeline-row {
    grid-template-columns: 1fr;
  }

  .timeline-time-col {
    flex-direction: row;
    align-items: center;
    gap: 8px;
    border-right: none;
    border-bottom: 1px solid rgba(128, 128, 128, 0.22);
    padding-right: 0;
    padding-bottom: 6px;
  }
}
</style>
