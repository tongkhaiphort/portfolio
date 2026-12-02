<script setup lang="ts">
import { computed, ref } from 'vue'
import { useDashboardState, WORKSPACE_TODAY_ISO } from '@/composables/useDashboardState'
import type { Task } from '@/types/dashboard'
import AppIcon from '@/components/icons/AppIcon.vue'

type TrackerMode = '6months' | 'year' | '12weeks'

interface ContributionCell {
  iso: string
  dayLabel: string
  weekIndex: number
  weekdayIndex: number
  count: number
  level: 0 | 1 | 2 | 3 | 4
  tasks: Task[]
  isToday: boolean
  isSelected: boolean
}

const {
  tasks,
  activeCalendarDate,
  workActivityOverrides,
  setActiveCalendarDate,
  selectTask,
  notify,
} = useDashboardState()

const trackerMode = ref<TrackerMode>('6months')
const hoveredCell = ref<ContributionCell | null>(null)
const manualBoosts = ref<Record<string, number>>({})

function formatIso(date: Date): string {
  const y = date.getFullYear()
  const m = String(date.getMonth() + 1).padStart(2, '0')
  const d = String(date.getDate()).padStart(2, '0')
  return `${y}-${m}-${d}`
}

const tasksByDateMap = computed(() => {
  const map = new Map<string, Task[]>()
  for (const task of tasks.value) {
    if (task.due_date) {
      const list = map.get(task.due_date)
      if (list) list.push(task)
      else map.set(task.due_date, [task])
    }
    if (task.start_date && task.start_date !== task.due_date) {
      const list = map.get(task.start_date)
      if (list) list.push(task)
      else map.set(task.start_date, [task])
    }
  }
  return map
})

function tasksOnDate(iso: string): Task[] {
  return tasksByDateMap.value.get(iso) ?? []
}

function cellScoreForDate(iso: string): { count: number; level: 0 | 1 | 2 | 3 | 4; dayTasks: Task[] } {
  const dayTasks = tasksOnDate(iso)
  let score = manualBoosts.value[iso] ?? 0
  const override = workActivityOverrides.value[`${iso}-3`]
  if (override === 'high') score += 3
  else if (override === 'mid') score += 2
  else if (override === 'blush') score += 1

  for (const task of dayTasks) {
    score += task.status === 'done' ? 2 : 1
    score += task.subtasks.filter((s) => s.is_completed).length
  }

  let level: 0 | 1 | 2 | 3 | 4 = 0
  if (score >= 6) level = 4
  else if (score >= 4) level = 3
  else if (score >= 2) level = 2
  else if (score >= 1) level = 1

  return { count: score, level, dayTasks }
}

const windowEndSaturday = computed(() => {
  const active = new Date(`${activeCalendarDate.value}T00:00:00`)
  const valid = Number.isNaN(active.getTime())
    ? new Date(`${WORKSPACE_TODAY_ISO}T00:00:00`)
    : active

  const novEnd = new Date(valid.getFullYear(), 10, 30)
  const target = valid > novEnd ? valid : novEnd
  const end = new Date(target)
  const daysToSat = 6 - end.getDay()
  end.setDate(end.getDate() + daysToSat)
  return end
})

const contributionWeeks = computed<ContributionCell[][]>(() => {
  const weeksCount = 53
  const end = windowEndSaturday.value
  const start = new Date(end)
  start.setDate(end.getDate() - (weeksCount * 7 - 1))

  const weeks: ContributionCell[][] = []
  for (let w = 0; w < weeksCount; w++) {
    const col: ContributionCell[] = []
    for (let d = 0; d < 7; d++) {
      const cur = new Date(start)
      cur.setDate(start.getDate() + w * 7 + d)
      const iso = formatIso(cur)
      const { count, level, dayTasks } = cellScoreForDate(iso)
      const dayLabel = cur.toLocaleDateString('en-US', {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
        year: 'numeric',
      })
      col.push({
        iso,
        dayLabel,
        weekIndex: w,
        weekdayIndex: d,
        count,
        level,
        tasks: dayTasks,
        isToday: iso === WORKSPACE_TODAY_ISO,
        isSelected: iso === activeCalendarDate.value,
      })
    }
    weeks.push(col)
  }
  return weeks
})

const displayedWeeks = computed(() => {
  if (trackerMode.value === 'year') {
    return contributionWeeks.value
  }
  const count = trackerMode.value === '12weeks' ? 14 : 26
  const activeIdx = contributionWeeks.value.findIndex((week) =>
    week.some((cell) => cell.iso === activeCalendarDate.value),
  )
  const endIdx =
    activeIdx >= 0
      ? Math.min(contributionWeeks.value.length, Math.max(count, activeIdx + 3))
      : contributionWeeks.value.length
  const startIdx = Math.max(0, endIdx - count)
  return contributionWeeks.value.slice(startIdx, endIdx)
})

const monthMarkers = computed(() => {
  const labels: Array<{ weekIndex: number; text: string }> = []
  let lastMonth = -1

  displayedWeeks.value.forEach((week, weekIndex) => {
    const firstOfMonth = week.find((c) => new Date(`${c.iso}T00:00:00`).getDate() === 1)
    const refCell = firstOfMonth ?? week[0]
    if (!refCell) return
    const dt = new Date(`${refCell.iso}T00:00:00`)
    const month = dt.getMonth()

    if (month !== lastMonth) {
      if (weekIndex === 0 && !firstOfMonth && dt.getDate() > 20) {
        lastMonth = month
        return
      }
      labels.push({
        weekIndex,
        text: dt.toLocaleDateString('en-US', { month: 'short' }),
      })
      lastMonth = month
    }
  })

  return labels
})

const totalDisplayedContributions = computed(() =>
  displayedWeeks.value.reduce(
    (sum, week) => sum + week.reduce((wSum, cell) => wSum + cell.count, 0),
    0,
  ),
)

const activeDayTasks = computed(() => tasksOnDate(activeCalendarDate.value))

function selectContributionDay(cell: ContributionCell): void {
  setActiveCalendarDate(cell.iso)
  if (cell.tasks[0]) {
    selectTask(cell.tasks[0].id)
  }
  notify(`${cell.dayLabel}: ${cell.count} contribution${cell.count === 1 ? '' : 's'}`)
}

function logFocusOnSelectedDay(): void {
  const iso = activeCalendarDate.value
  manualBoosts.value[iso] = ((manualBoosts.value[iso] ?? 0) + 1) % 6
  const count = cellScoreForDate(iso).count
  notify(`Logged activity on ${iso} (${count} total)`)
}

function shiftActiveDate(deltaDays: number): void {
  const cur = new Date(`${activeCalendarDate.value}T00:00:00`)
  cur.setDate(cur.getDate() + deltaDays)
  setActiveCalendarDate(formatIso(cur))
}

function onNativeDateChange(event: Event): void {
  const value = (event.target as HTMLInputElement).value
  if (value) {
    setActiveCalendarDate(value)
  }
}
</script>

<template>
  <section class="card activity-card">
    <div class="card-header">
      <div class="header-left">
        <AppIcon name="clock" :size="15" class="header-icon" />
        <h2 class="card-title">Work Activity</h2>
        <span class="pill-badge">{{ totalDisplayedContributions }} contributions</span>
      </div>

      <div class="header-right">
        <div class="date-sync-group">
          <button type="button" class="mini-nav-btn" title="Previous day" @click="shiftActiveDate(-1)">
            <AppIcon name="chevron-left" :size="12" />
          </button>
          <input
            type="date"
            class="header-date-input"
            :value="activeCalendarDate"
            aria-label="Active calendar date"
            @change="onNativeDateChange"
          />
          <button type="button" class="mini-nav-btn" title="Next day" @click="shiftActiveDate(1)">
            <AppIcon name="chevron-right" :size="12" />
          </button>
          <button
            v-if="activeCalendarDate !== WORKSPACE_TODAY_ISO"
            type="button"
            class="today-reset-btn"
            @click="setActiveCalendarDate(WORKSPACE_TODAY_ISO)"
          >
            Today
          </button>
        </div>

        <button
          type="button"
          class="log-btn"
          title="Log +1 focus activity on selected date"
          @click="logFocusOnSelectedDay"
        >
          <AppIcon name="plus" :size="12" />
          <span>Log</span>
        </button>

        <select v-model="trackerMode" class="range-select" aria-label="Tracker range">
          <option value="6months">6 Months</option>
          <option value="year">Full Year</option>
          <option value="12weeks">14 Weeks</option>
        </select>
      </div>
    </div>

    <!-- GitHub Contribution Matrix -->
    <div class="gh-scroll-wrap">
      <div class="gh-graph" :class="`mode-${trackerMode}`">
        <!-- Month Headers -->
        <div class="gh-month-row">
          <span class="gh-day-spacer" />
          <div
            class="gh-months-track"
            :style="{ gridTemplateColumns: `repeat(${displayedWeeks.length}, minmax(0, 1fr))` }"
          >
            <span
              v-for="marker in monthMarkers"
              :key="`${marker.weekIndex}-${marker.text}`"
              class="gh-month-lbl"
              :style="{ gridColumnStart: marker.weekIndex + 1 }"
            >
              {{ marker.text }}
            </span>
          </div>
        </div>

        <!-- 7 Rows x Week Columns -->
        <div class="gh-body-row">
          <div class="gh-weekdays-col">
            <span />
            <span>Mon</span>
            <span />
            <span>Wed</span>
            <span />
            <span>Fri</span>
            <span />
          </div>

          <div
            class="gh-weeks-grid"
            :style="{ gridTemplateColumns: `repeat(${displayedWeeks.length}, minmax(0, 1fr))` }"
          >
            <div
              v-for="(week, wIdx) in displayedWeeks"
              :key="wIdx"
              class="gh-week-col"
            >
              <button
                v-for="cell in week"
                :key="cell.iso"
                type="button"
                class="gh-cell"
                :class="[
                  `gh-level-${cell.level}`,
                  {
                    'is-selected': cell.isSelected,
                    'is-today': cell.isToday && !cell.isSelected,
                  },
                ]"
                :title="`${cell.count} contribution${cell.count === 1 ? '' : 's'} on ${cell.dayLabel}`"
                @mouseenter="hoveredCell = cell"
                @mouseleave="hoveredCell = null"
                @click="selectContributionDay(cell)"
              />
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- GitHub Legend & Hover Status -->
    <div class="gh-footer">
      <div class="gh-status-left">
        <template v-if="hoveredCell">
          <strong>{{ hoveredCell.count }} contribution{{ hoveredCell.count === 1 ? '' : 's' }}</strong>
          <span>on {{ hoveredCell.dayLabel }}</span>
          <span v-if="hoveredCell.tasks.length > 0" class="task-codes">
            · {{ hoveredCell.tasks.slice(0, 3).map((t) => t.code).join(', ') }}
          </span>
        </template>
        <template v-else>
          <span class="learn-muted">Synced with Calendar &amp; Todo tasks</span>
          <span class="sep-dot">·</span>
          <span>{{ activeDayTasks.length }} on {{ activeCalendarDate }}</span>
        </template>
      </div>

      <div class="gh-legend">
        <span>Less</span>
        <span class="gh-swatch gh-level-0" />
        <span class="gh-swatch gh-level-1" />
        <span class="gh-swatch gh-level-2" />
        <span class="gh-swatch gh-level-3" />
        <span class="gh-swatch gh-level-4" />
        <span>More</span>
      </div>
    </div>
  </section>
</template>

<style scoped>
.activity-card {
  padding: 18px 20px 18px;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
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

.header-right {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
}

.date-sync-group {
  display: inline-flex;
  align-items: center;
  gap: 2px;
  height: 28px;
  padding: 0 4px;
  border-radius: 7px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface);
}

.mini-nav-btn {
  width: 20px;
  height: 20px;
  border: none;
  background: transparent;
  color: var(--text-muted);
  border-radius: 5px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.mini-nav-btn:hover {
  background: var(--bg-surface-subtle);
  color: var(--text-primary);
}

.header-date-input {
  border: none;
  background: transparent;
  font-size: 11.5px;
  font-weight: 500;
  color: var(--text-primary);
  outline: none;
  width: 110px;
}

.today-reset-btn {
  border: 1px solid var(--accent-primary);
  background: linear-gradient(180deg, var(--accent-primary-top) 0%, var(--accent-primary) 100%);
  color: var(--accent-primary-text);
  border-radius: 6px;
  padding: 2px 7px;
  font-size: 10.5px;
  font-weight: 600;
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.3), 0 2px 0 var(--accent-primary-lip);
}

.today-reset-btn:active {
  transform: translateY(1px);
  box-shadow: 0 1px 0 var(--accent-primary-lip);
}

.log-btn {
  height: 28px;
  padding: 0 10px;
  border-radius: 7px;
  border: 1px solid var(--border-color);
  background: linear-gradient(180deg, var(--btn-bg-top) 0%, var(--btn-bg-bottom) 100%);
  color: var(--text-primary);
  font-size: 11.5px;
  font-weight: 600;
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.7), 0 2px 0 var(--btn-lip);
  display: inline-flex;
  align-items: center;
  gap: 4px;
  transition: transform 130ms var(--ease-out), box-shadow 130ms var(--ease-out), color 140ms ease;
}

@media (hover: hover) and (pointer: fine) {
  .log-btn:hover {
    transform: translateY(-1px);
    border-color: var(--accent-soft-border);
    color: var(--accent-text);
  }
}

.log-btn:active {
  transform: translateY(1.5px) scale(0.97);
  box-shadow: 0 1px 0 var(--btn-lip);
}

.range-select {
  height: 28px;
  padding: 0 8px;
  border-radius: 7px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface);
  font-size: 11.5px;
  font-weight: 500;
  color: var(--text-secondary);
}

/* GitHub Contribution Graph (Larger Points) */
.gh-scroll-wrap {
  overflow-x: auto;
  padding: 4px 2px 4px;
}

.gh-graph {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.gh-graph.mode-6months {
  min-width: 560px;
}

.gh-graph.mode-year {
  min-width: 840px;
}

.gh-graph.mode-12weeks {
  min-width: 360px;
}

.gh-month-row {
  display: flex;
  align-items: center;
  gap: 8px;
}

.gh-day-spacer {
  width: 28px;
  flex-shrink: 0;
}

.gh-months-track {
  flex: 1;
  display: grid;
  gap: 4px;
  align-items: end;
  height: 16px;
}

.gh-month-lbl {
  font-size: 11.5px;
  font-weight: 500;
  color: var(--text-muted);
  white-space: nowrap;
  overflow: visible;
  line-height: 1;
}

.gh-body-row {
  display: flex;
  align-items: stretch;
  gap: 8px;
}

.gh-weekdays-col {
  width: 28px;
  flex-shrink: 0;
  display: grid;
  grid-template-rows: repeat(7, 1fr);
  gap: 4px;
  align-items: center;
}

.gh-weekdays-col span {
  font-size: 11px;
  color: var(--text-muted);
  line-height: 1;
}

.gh-weeks-grid {
  flex: 1;
  display: grid;
  gap: 4px;
}

.gh-week-col {
  display: grid;
  grid-template-rows: repeat(7, 1fr);
  gap: 4px;
}

.gh-cell {
  width: 100%;
  aspect-ratio: 1 / 1;
  max-height: 28px;
  border-radius: 5px;
  border: 1px solid var(--gh-0-border);
  padding: 0;
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.25), 0 2px 0 rgba(15, 23, 42, 0.14);
  transition: transform 110ms var(--ease-out), box-shadow 110ms var(--ease-out);
}

@media (hover: hover) and (pointer: fine) {
  .gh-cell:hover {
    transform: translateY(-1px) scale(1.1);
    z-index: 2;
    outline: 1.5px solid var(--accent-primary);
  }
}

.gh-cell:active {
  transform: translateY(1px) scale(0.95);
  box-shadow: 0 1px 0 rgba(15, 23, 42, 0.14);
}

.gh-cell.is-selected {
  outline: 2px solid var(--accent-primary);
  outline-offset: 1px;
  z-index: 2;
}

.gh-cell.is-today {
  outline: 1.5px solid var(--text-muted);
}

.gh-level-0 {
  background: var(--gh-0);
}

.gh-level-1 {
  background: var(--gh-1);
}

.gh-level-2 {
  background: var(--gh-2);
}

.gh-level-3 {
  background: var(--gh-3);
}

.gh-level-4 {
  background: var(--gh-4);
}

.gh-footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  min-height: 22px;
  padding-top: 2px;
  font-size: 11.5px;
  color: var(--text-muted);
  flex-wrap: wrap;
}

.gh-status-left {
  display: flex;
  align-items: center;
  gap: 5px;
  min-width: 0;
}

.gh-status-left strong {
  color: var(--text-primary);
  font-weight: 600;
}

.task-codes {
  color: var(--text-secondary);
  font-family: var(--font-mono);
  font-size: 10.5px;
}

.learn-muted {
  color: var(--text-muted);
}

.sep-dot {
  opacity: 0.6;
}

.gh-legend {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-size: 11px;
  color: var(--text-muted);
}

.gh-swatch {
  width: 13px;
  height: 13px;
  border-radius: 3px;
  border: 1px solid var(--gh-0-border);
  display: inline-block;
}
</style>
