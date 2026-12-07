<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import AppIcon from '@/components/icons/AppIcon.vue'
import { WORKSPACE_TODAY_ISO } from '@/composables/useDashboardState'

export type DateFilterPreset = 'all' | 'overdue' | 'today' | 'upcoming' | 'exact'

const TODAY_ISO = WORKSPACE_TODAY_ISO

const props = defineProps<{
  preset: DateFilterPreset
  selectedDate: string | null
  taskDates: string[]
}>()

const emit = defineEmits<{
  'update:preset': [value: DateFilterPreset]
  'update:selectedDate': [value: string | null]
}>()

const isOpen = ref(false)
const rootRef = ref<HTMLElement | null>(null)
const viewYear = ref(2024)
const viewMonth = ref(9) // October 2024

watch(
  () => props.selectedDate,
  (val) => {
    if (!val) return
    const parsed = new Date(`${val}T00:00:00`)
    if (!Number.isNaN(parsed.getTime())) {
      viewYear.value = parsed.getFullYear()
      viewMonth.value = parsed.getMonth()
    }
  },
  { immediate: true },
)

const taskDateSet = computed(() => new Set(props.taskDates))

const triggerLabel = computed(() => {
  if (props.preset === 'overdue') return 'Overdue'
  if (props.preset === 'today') return 'Today · Oct 21'
  if (props.preset === 'upcoming') return 'Upcoming'
  if (props.preset === 'exact' && props.selectedDate) {
    const parsed = new Date(`${props.selectedDate}T00:00:00`)
    if (!Number.isNaN(parsed.getTime())) {
      return parsed.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
    }
    return props.selectedDate
  }
  return 'Due Date'
})

const monthTitle = computed(() =>
  new Date(viewYear.value, viewMonth.value, 1).toLocaleDateString('en-US', {
    month: 'long',
    year: 'numeric',
  }),
)

function formatIso(year: number, monthIndex: number, day: number): string {
  return `${year}-${String(monthIndex + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`
}

const calendarCells = computed(() => {
  const firstDay = new Date(viewYear.value, viewMonth.value, 1)
  const startWeekday = firstDay.getDay()
  const daysInMonth = new Date(viewYear.value, viewMonth.value + 1, 0).getDate()
  const daysInPrev = new Date(viewYear.value, viewMonth.value, 0).getDate()

  const cells: Array<{ iso: string; day: number; inMonth: boolean }> = []

  for (let i = startWeekday - 1; i >= 0; i--) {
    const day = daysInPrev - i
    const prev = new Date(viewYear.value, viewMonth.value - 1, day)
    cells.push({
      iso: formatIso(prev.getFullYear(), prev.getMonth(), prev.getDate()),
      day,
      inMonth: false,
    })
  }

  for (let d = 1; d <= daysInMonth; d++) {
    cells.push({
      iso: formatIso(viewYear.value, viewMonth.value, d),
      day: d,
      inMonth: true,
    })
  }

  const total = cells.length <= 35 ? 35 : 42
  let nextDay = 1
  while (cells.length < total) {
    const next = new Date(viewYear.value, viewMonth.value + 1, nextDay)
    cells.push({
      iso: formatIso(next.getFullYear(), next.getMonth(), next.getDate()),
      day: nextDay,
      inMonth: false,
    })
    nextDay++
  }

  return cells
})

function stepMonth(delta: number): void {
  const next = new Date(viewYear.value, viewMonth.value + delta, 1)
  viewYear.value = next.getFullYear()
  viewMonth.value = next.getMonth()
}

function choosePreset(preset: DateFilterPreset): void {
  emit('update:preset', preset)
  if (preset === 'today') {
    emit('update:selectedDate', TODAY_ISO)
  } else if (preset !== 'exact') {
    emit('update:selectedDate', null)
  }
  isOpen.value = false
}

function chooseExactDate(iso: string): void {
  if (!iso) {
    clearDateFilter()
    return
  }
  emit('update:selectedDate', iso)
  emit('update:preset', 'exact')
  isOpen.value = false
}

function handleNativeDateInput(event: Event): void {
  const value = (event.target as HTMLInputElement).value
  chooseExactDate(value)
}

function clearDateFilter(): void {
  emit('update:preset', 'all')
  emit('update:selectedDate', null)
  isOpen.value = false
}

function onOutsideClick(event: MouseEvent): void {
  if (rootRef.value && !rootRef.value.contains(event.target as Node)) {
    isOpen.value = false
  }
}

onMounted(() => {
  document.addEventListener('click', onOutsideClick)
})

onUnmounted(() => {
  document.removeEventListener('click', onOutsideClick)
})
</script>

<template>
  <div ref="rootRef" class="date-picker-wrap">
    <button
      type="button"
      class="date-trigger"
      :class="{ active: preset !== 'all' }"
      @click="isOpen = !isOpen"
    >
      <AppIcon name="calendar" :size="12" />
      <span>{{ triggerLabel }}</span>
      <span
        v-if="preset !== 'all'"
        class="clear-x"
        title="Clear date filter"
        @click.stop="clearDateFilter"
      >
        <AppIcon name="close" :size="11" />
      </span>
      <AppIcon v-else name="chevron-down" :size="12" class="caret" />
    </button>

    <Transition name="material-pop">
      <div v-if="isOpen" class="card date-popover">
        <div class="preset-grid">
          <button
            type="button"
            class="preset-chip"
            :class="{ active: preset === 'all' }"
            @click="choosePreset('all')"
          >
            All Dates
          </button>
          <button
            type="button"
            class="preset-chip"
            :class="{ active: preset === 'today' }"
            @click="choosePreset('today')"
          >
            Today
          </button>
          <button
            type="button"
            class="preset-chip"
            :class="{ active: preset === 'overdue' }"
            @click="choosePreset('overdue')"
          >
            Overdue
          </button>
          <button
            type="button"
            class="preset-chip"
            :class="{ active: preset === 'upcoming' }"
            @click="choosePreset('upcoming')"
          >
            Upcoming
          </button>
        </div>

        <div class="mini-cal-head">
          <span class="mini-cal-title">{{ monthTitle }}</span>
          <div class="mini-nav">
            <button type="button" class="mini-arrow" @click="stepMonth(-1)">
              <AppIcon name="chevron-left" :size="13" />
            </button>
            <button type="button" class="mini-arrow" @click="stepMonth(1)">
              <AppIcon name="chevron-right" :size="13" />
            </button>
          </div>
        </div>

        <div class="mini-weekdays">
          <span v-for="(d, idx) in ['S', 'M', 'T', 'W', 'T', 'F', 'S']" :key="idx">{{ d }}</span>
        </div>

        <div class="mini-days">
          <button
            v-for="cell in calendarCells"
            :key="cell.iso"
            type="button"
            class="mini-day"
            :class="{
              muted: !cell.inMonth,
              today: cell.iso === TODAY_ISO,
              selected: preset === 'exact' && selectedDate === cell.iso,
              hasTasks: taskDateSet.has(cell.iso),
            }"
            @click="chooseExactDate(cell.iso)"
          >
            {{ cell.day }}
          </button>
        </div>

        <div class="popover-foot">
          <input
            type="date"
            class="native-date"
            :value="selectedDate || ''"
            aria-label="Pick exact date"
            @change="handleNativeDateInput"
          />
          <button type="button" class="clear-btn" @click="clearDateFilter">Clear</button>
        </div>
      </div>
    </Transition>
  </div>
</template>

<style scoped>
.date-picker-wrap {
  position: relative;
}

.date-trigger {
  height: 30px;
  padding: 0 10px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: linear-gradient(180deg, var(--btn-bg-top) 0%, var(--btn-bg-bottom) 100%);
  color: var(--text-secondary);
  font-size: 12px;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  white-space: nowrap;
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.7),
    0 2px 0 var(--btn-lip),
    0 3px 6px rgba(15, 23, 42, 0.05);
  transition: transform 130ms var(--ease-out), box-shadow 130ms var(--ease-out), color 140ms ease;
}

@media (hover: hover) and (pointer: fine) {
  .date-trigger:hover {
    transform: translateY(-1px);
    color: var(--text-primary);
    box-shadow:
      inset 0 1px 0 rgba(255, 255, 255, 0.8),
      0 3px 0 var(--btn-lip),
      0 5px 10px rgba(15, 23, 42, 0.07);
  }
}

.date-trigger:active {
  transform: translateY(1.5px) scale(0.97);
  box-shadow:
    inset 0 1px 2px rgba(15, 23, 42, 0.1),
    0 0.5px 0 var(--btn-lip);
}

.date-trigger.active {
  background: linear-gradient(180deg, var(--accent-primary-top) 0%, var(--accent-primary) 100%);
  border-color: var(--accent-primary-lip);
  color: var(--accent-primary-text);
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.25),
    0 2px 0 var(--accent-primary-lip),
    0 4px 10px var(--accent-primary-glow);
}

.caret {
  opacity: 0.65;
}

.clear-x {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 1px;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.2);
}

.date-popover {
  position: absolute;
  right: 0;
  top: calc(100% + 6px);
  width: 266px;
  padding: 12px;
  background: var(--surface-glass-popover);
  backdrop-filter: blur(16px) saturate(180%);
  -webkit-backdrop-filter: blur(16px) saturate(180%);
  border-top: 1px solid var(--glass-edge);
  box-shadow: var(--shadow-popover);
  transform-origin: top right;
  display: flex;
  flex-direction: column;
  gap: 10px;
  z-index: 60;
}

.preset-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 5px;
}

.preset-chip {
  padding: 5px 8px;
  border-radius: 7px;
  border: 1px solid var(--border-color);
  background: linear-gradient(180deg, var(--btn-bg-top) 0%, var(--btn-bg-bottom) 100%);
  color: var(--text-secondary);
  font-size: 11px;
  font-weight: 600;
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.65),
    0 1.5px 0 var(--btn-lip);
  transition: transform 120ms var(--ease-out), box-shadow 120ms var(--ease-out), color 140ms ease;
}

@media (hover: hover) and (pointer: fine) {
  .preset-chip:hover {
    transform: translateY(-1px);
    color: var(--text-primary);
  }
}

.preset-chip:active {
  transform: translateY(1px) scale(0.96);
  box-shadow: 0 0.5px 0 var(--btn-lip);
}

.preset-chip.active {
  background: linear-gradient(180deg, var(--accent-primary-top) 0%, var(--accent-primary) 100%);
  border-color: var(--accent-primary-lip);
  color: var(--accent-primary-text);
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.25),
    0 1.5px 0 var(--accent-primary-lip),
    0 3px 8px var(--accent-primary-glow);
}

.mini-cal-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.mini-cal-title {
  font-size: 12px;
  font-weight: 600;
}

.mini-nav {
  display: flex;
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
.mini-days {
  display: grid;
  grid-template-columns: repeat(7, 1fr);
  text-align: center;
  gap: 2px;
}

.mini-weekdays span {
  font-size: 10px;
  font-weight: 600;
  color: var(--text-subtle);
}

.mini-day {
  height: 27px;
  border-radius: 999px;
  border: 1px solid transparent;
  background: transparent;
  font-size: 11px;
  font-weight: 500;
  color: var(--text-primary);
  position: relative;
}

.mini-day:hover {
  background: var(--bg-surface-subtle);
}

.mini-day:active {
  transform: scale(0.92);
  transition: transform 80ms ease-out;
}

.mini-day.muted {
  color: var(--text-subtle);
}

.mini-day.today {
  border-color: var(--text-muted);
  font-weight: 700;
}

.mini-day.selected {
  background: var(--accent-primary);
  border-color: var(--accent-primary);
  color: var(--accent-primary-text);
  font-weight: 700;
}

.mini-day.hasTasks::after {
  content: '';
  position: absolute;
  bottom: 2px;
  left: 50%;
  transform: translateX(-50%);
  width: 3px;
  height: 3px;
  border-radius: 999px;
  background: #d97706;
}

.mini-day.selected.hasTasks::after {
  background: #ffffff;
}

.popover-foot {
  display: flex;
  align-items: center;
  gap: 6px;
  padding-top: 8px;
  border-top: 1px solid var(--border-subtle);
}

.native-date {
  flex: 1;
  min-width: 0;
  height: 28px;
  padding: 0 7px;
  border-radius: 6px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
  font-size: 11px;
}

.clear-btn {
  height: 28px;
  padding: 0 9px;
  border-radius: 6px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface);
  font-size: 11px;
  font-weight: 500;
  color: var(--text-secondary);
}

.clear-btn:hover {
  color: var(--danger-text);
  border-color: var(--danger-border);
}

.clear-btn:active {
  transform: scale(0.95);
  transition: transform 80ms ease-out;
}
</style>
