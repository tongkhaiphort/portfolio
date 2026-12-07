<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { useDashboardState } from '@/composables/useDashboardState'
import type { ScheduleColor, ScheduleEntry, ScheduleGroup } from '@/types/dashboard'
import AppIcon from '@/components/icons/AppIcon.vue'
import { triggerPoEvent } from '@/composables/usePoPet'

export interface SchedulePrefill {
  day_of_week?: number | null
  start_time?: string
  end_time?: string
  schedule_group?: ScheduleGroup
  spans_all_days?: boolean
  category?: string
}


const props = defineProps<{
  open: boolean
  entry: ScheduleEntry | null
  prefill?: SchedulePrefill | null
}>()

const emit = defineEmits<{
  close: []
}>()

const { scheduleTerms, addScheduleEntry, updateScheduleEntry, deleteScheduleEntry } = useDashboardState()

const termPresetChips = computed(() => {
  const names = scheduleTerms.value.map((t) => t.name)
  return names.length > 0 ? names : ['Y1', 'Y1 M1', 'Y1 M2', 'Y2']
})

const weekdayOptions = [
  { id: 1, short: 'Mon', label: 'Monday' },
  { id: 2, short: 'Tue', label: 'Tuesday' },
  { id: 3, short: 'Wed', label: 'Wednesday' },
  { id: 4, short: 'Thu', label: 'Thursday' },
  { id: 5, short: 'Fri', label: 'Friday' },
  { id: 6, short: 'Sat', label: 'Saturday' },
  { id: 7, short: 'Sun', label: 'Sunday' },
]

const groupOptions: Array<{ id: ScheduleGroup; label: string }> = [
  { id: 'school', label: 'School' },
  { id: 'daily', label: 'Daily' },
  { id: 'work', label: 'Work' },
  { id: 'personal', label: 'Personal' },
]

const colorOptions: Array<{ id: ScheduleColor; label: string; swatch: string }> = [
  { id: 'emerald', label: 'Emerald', swatch: '#34d399' },
  { id: 'blue', label: 'Blue', swatch: '#3b82f6' },
  { id: 'amber', label: 'Amber', swatch: '#fbbf24' },
  { id: 'violet', label: 'Violet', swatch: '#a78bfa' },
  { id: 'rose', label: 'Rose', swatch: '#fb7185' },
  { id: 'cyan', label: 'Cyan', swatch: '#22d3ee' },
  { id: 'slate', label: 'Slate', swatch: '#94a3b8' },
]

const isEditing = computed(() => props.entry !== null)

const form = ref({
  title: '',
  subtitle: '',
  schedule_group: 'school' as ScheduleGroup,
  day_of_week: 1,
  days_of_week: [1] as number[],
  start_time: '08:00',
  end_time: '09:00',
  location: '',
  instructor: '',
  category: 'Core Class',
  color: 'blue' as ScheduleColor,
  spans_all_days: false,
  specific_date: '',
  notes: '',
  is_active: true,
})

const formError = ref('')
const confirmDelete = ref(false)

watch(
  () => [props.open, props.entry, props.prefill] as const,
  ([isOpen]) => {
    if (!isOpen) return
    formError.value = ''
    confirmDelete.value = false

    if (props.entry) {
      form.value = {
        title: props.entry.title,
        subtitle: props.entry.subtitle ?? '',
        schedule_group: props.entry.schedule_group,
        day_of_week: props.entry.day_of_week ?? 1,
        days_of_week: [props.entry.day_of_week ?? 1],
        start_time: props.entry.start_time.slice(0, 5),
        end_time: props.entry.end_time.slice(0, 5),
        location: props.entry.location ?? '',
        instructor: props.entry.instructor ?? '',
        category: props.entry.category ?? '',
        color: props.entry.color,
        spans_all_days: props.entry.spans_all_days,
        specific_date: props.entry.specific_date ?? '',
        notes: props.entry.notes ?? '',
        is_active: props.entry.is_active,
      }
    } else {
      const preDay = props.prefill?.day_of_week ?? 1
      form.value = {
        title: '',
        subtitle: '',
        schedule_group: props.prefill?.schedule_group ?? 'school',
        day_of_week: preDay,
        days_of_week: [preDay],
        start_time: props.prefill?.start_time ?? '08:00',
        end_time: props.prefill?.end_time ?? '09:00',
        location: '',
        instructor: '',
        category: props.prefill?.category ?? (props.prefill?.schedule_group === 'daily' ? 'Routine' : 'Y2 M1'),
        color: 'blue',
        spans_all_days: Boolean(props.prefill?.spans_all_days),
        specific_date: '',
        notes: '',
        is_active: true,
      }
    }
  },
  { immediate: true },
)

function toggleCreateDay(dayId: number): void {
  if (form.value.days_of_week.includes(dayId)) {
    if (form.value.days_of_week.length > 1) {
      form.value.days_of_week = form.value.days_of_week.filter((d) => d !== dayId)
    }
  } else {
    form.value.days_of_week = [...form.value.days_of_week, dayId].sort((a, b) => a - b)
  }
}

function applyDuration(minutes: number): void {
  const parts = form.value.start_time.split(':').map(Number)
  const h = parts[0] ?? 8
  const m = parts[1] ?? 0
  const total = Math.min(23 * 60 + 55, h * 60 + m + minutes)
  const nh = String(Math.floor(total / 60)).padStart(2, '0')
  const nm = String(total % 60).padStart(2, '0')
  form.value.end_time = `${nh}:${nm}`
}

function handleSubmit(): void {
  formError.value = ''
  const title = form.value.title.trim()
  if (!title) {
    formError.value = 'Please enter a subject or activity title.'
    triggerPoEvent('error')
    return
  }
  if (!form.value.start_time || !form.value.end_time || form.value.end_time <= form.value.start_time) {
    formError.value = 'End time must be after start time.'
    triggerPoEvent('error')
    return
  }

  const roomOrSub = form.value.subtitle.trim() || form.value.location.trim() || null
  const location = form.value.location.trim() || form.value.subtitle.trim() || null

  if (props.entry) {
    updateScheduleEntry(props.entry.id, {
      title,
      subtitle: roomOrSub,
      schedule_group: form.value.schedule_group,
      day_of_week: form.value.spans_all_days ? null : form.value.day_of_week,
      start_time: form.value.start_time,
      end_time: form.value.end_time,
      location,
      instructor: form.value.instructor.trim() || null,
      category: form.value.category.trim() || null,
      color: form.value.color,
      spans_all_days: form.value.spans_all_days,
      specific_date: form.value.specific_date || null,
      notes: form.value.notes.trim() || null,
      is_active: form.value.is_active,
    })
  } else {
    addScheduleEntry({
      title,
      subtitle: roomOrSub,
      schedule_group: form.value.schedule_group,
      day_of_week: form.value.spans_all_days ? null : form.value.days_of_week[0],
      days_of_week: form.value.spans_all_days ? undefined : form.value.days_of_week,
      start_time: form.value.start_time,
      end_time: form.value.end_time,
      location,
      instructor: form.value.instructor.trim() || null,
      category: form.value.category.trim() || null,
      color: form.value.color,
      spans_all_days: form.value.spans_all_days,
      specific_date: form.value.specific_date || null,
      notes: form.value.notes.trim() || null,
      is_active: form.value.is_active,
    })
  }

  emit('close')
}

function handleDelete(): void {
  if (!props.entry) return
  if (!confirmDelete.value) {
    confirmDelete.value = true
    return
  }
  deleteScheduleEntry(props.entry.id)
  emit('close')
}

function onKeydown(event: KeyboardEvent): void {
  if (props.open && event.key === 'Escape') {
    emit('close')
  }
}

onMounted(() => window.addEventListener('keydown', onKeydown))
onUnmounted(() => window.removeEventListener('keydown', onKeydown))
</script>

<template>
  <Teleport to="body">
    <Transition name="material-pop">
      <div v-if="open" class="sched-modal-backdrop" @click.self="emit('close')">
        <div class="sched-modal-sheet" role="dialog" aria-modal="true" :aria-label="isEditing ? 'Edit schedule block' : 'Create schedule block'">
          <header class="sched-modal-head">
            <div class="head-title-wrap">
              <span class="head-icon-pill">
                <AppIcon :name="isEditing ? 'edit' : 'calendar'" :size="15" />
              </span>
              <div>
                <h2 class="head-title">{{ isEditing ? 'Update Schedule Block' : 'Add Weekly / Daily Schedule' }}</h2>
                <p class="head-sub">Configure school classes, recurring breaks, or daily routine items.</p>
              </div>
            </div>
            <button type="button" class="close-btn" aria-label="Close modal" @click="emit('close')">
              <AppIcon name="close" :size="15" />
            </button>
          </header>

          <form class="sched-modal-form" @submit.prevent="handleSubmit">
            <div v-if="formError" class="form-error">{{ formError }}</div>

            <div class="field-row two-col">
              <label class="field-group">
                <span class="field-label">Subject / Activity *</span>
                <input
                  v-model="form.title"
                  type="text"
                  class="field-input"
                  placeholder="e.g. Mathematics, Computer Lab, Lunch Break"
                  autofocus
                />
              </label>

              <label class="field-group">
                <span class="field-label">Room / Location</span>
                <input
                  v-model="form.subtitle"
                  type="text"
                  class="field-input"
                  placeholder="e.g. Room 101, Lab 1, Home Studio"
                />
              </label>
            </div>

            <div class="field-group">
              <span class="field-label">Schedule Type</span>
              <div class="chip-row">
                <button
                  v-for="grp in groupOptions"
                  :key="grp.id"
                  type="button"
                  class="choice-chip"
                  :class="{ active: form.schedule_group === grp.id }"
                  @click="form.schedule_group = grp.id"
                >
                  {{ grp.label }}
                </button>
              </div>
            </div>

            <div class="field-group">
              <div class="label-between">
                <span class="field-label">Day(s) of Week</span>
                <label class="span-toggle">
                  <input v-model="form.spans_all_days" type="checkbox" />
                  <span>Span full week row (e.g. Lunch Break)</span>
                </label>
              </div>

              <div v-if="!form.spans_all_days" class="day-pills-row">
                <template v-if="isEditing">
                  <button
                    v-for="day in weekdayOptions"
                    :key="day.id"
                    type="button"
                    class="day-pill"
                    :class="{ active: form.day_of_week === day.id }"
                    @click="form.day_of_week = day.id"
                  >
                    {{ day.short }}
                  </button>
                </template>
                <template v-else>
                  <button
                    v-for="day in weekdayOptions"
                    :key="day.id"
                    type="button"
                    class="day-pill"
                    :class="{ active: form.days_of_week.includes(day.id) }"
                    @click="toggleCreateDay(day.id)"
                  >
                    {{ day.short }}
                  </button>
                </template>
              </div>
              <p v-else class="helper-hint">
                This item appears across all weekday columns at the selected time slot.
              </p>
            </div>

            <div class="field-row two-col">
              <label class="field-group">
                <span class="field-label">Start Time *</span>
                <input v-model="form.start_time" type="time" class="field-input mono" />
              </label>

              <label class="field-group">
                <span class="field-label">End Time *</span>
                <input v-model="form.end_time" type="time" class="field-input mono" />
              </label>
            </div>

            <div class="duration-bar">
              <span class="field-label">Quick Duration:</span>
              <button type="button" class="dur-chip mono" @click="applyDuration(45)">45m</button>
              <button type="button" class="dur-chip mono" @click="applyDuration(60)">1h</button>
              <button type="button" class="dur-chip mono" @click="applyDuration(90)">1.5h</button>
              <button type="button" class="dur-chip mono" @click="applyDuration(120)">2h</button>
            </div>

            <div class="field-group">
              <span class="field-label">Card Color Theme</span>
              <div class="swatch-row">
                <button
                  v-for="col in colorOptions"
                  :key="col.id"
                  type="button"
                  class="swatch-btn"
                  :class="{ active: form.color === col.id }"
                  :title="col.label"
                  @click="form.color = col.id"
                >
                  <span class="swatch-dot" :style="{ backgroundColor: col.swatch }" />
                  <span>{{ col.label }}</span>
                </button>
              </div>
            </div>

            <div class="field-row three-col">
              <div class="field-group">
                <span class="field-label">Term / Category</span>
                <input v-model="form.category" type="text" class="field-input" placeholder="Y1 M1, Y1 M2, Y2 M1..." />
                <div class="term-chip-row">
                  <button
                    v-for="term in termPresetChips"
                    :key="term"
                    type="button"
                    class="dur-chip mono"
                    :class="{ active: form.category === term }"
                    @click="form.category = term"
                  >
                    {{ term }}
                  </button>
                </div>
              </div>

              <label class="field-group">
                <span class="field-label">Instructor / Lead</span>
                <input v-model="form.instructor" type="text" class="field-input" placeholder="Optional name" />
              </label>

              <label class="field-group">
                <span class="field-label">Specific Date (Optional)</span>
                <input v-model="form.specific_date" type="date" class="field-input mono" />
              </label>
            </div>

            <label class="field-group">
              <span class="field-label">Notes</span>
              <textarea
                v-model="form.notes"
                rows="2"
                class="field-input field-textarea"
                placeholder="Homework reminders, materials to bring, or session notes..."
              />
            </label>

            <footer class="sched-modal-foot">
              <div class="foot-left">
                <button
                  v-if="isEditing"
                  type="button"
                  class="btn btn-danger"
                  @click="handleDelete"
                >
                  <AppIcon name="trash" :size="13" />
                  <span>{{ confirmDelete ? 'Confirm Delete' : 'Delete' }}</span>
                </button>
                <label class="active-switch">
                  <input v-model="form.is_active" type="checkbox" />
                  <span>Active</span>
                </label>
              </div>

              <div class="foot-right">
                <button type="button" class="btn" @click="emit('close')">Cancel</button>
                <button type="submit" class="btn btn-primary">
                  <AppIcon name="check" :size="14" />
                  <span>{{ isEditing ? 'Save Changes' : 'Save Schedule' }}</span>
                </button>
              </div>
            </footer>
          </form>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<style scoped>
.sched-modal-backdrop {
  position: fixed;
  inset: 0;
  z-index: 95;
  background: rgba(9, 12, 20, 0.62);
  backdrop-filter: blur(8px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 18px;
}

.sched-modal-sheet {
  width: min(640px, 100%);
  max-height: calc(100vh - 36px);
  overflow-y: auto;
  background: var(--bg-surface);
  border: 1px solid var(--border-color);
  border-radius: 18px;
  box-shadow: var(--shadow-popover);
  display: flex;
  flex-direction: column;
}

.sched-modal-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
  padding: 16px 20px;
  border-bottom: 1px solid var(--border-subtle);
}

.head-title-wrap {
  display: flex;
  align-items: center;
  gap: 12px;
}

.head-icon-pill {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  background: var(--accent-soft);
  border: 1px solid var(--accent-soft-border);
  color: var(--accent-text);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.head-title {
  font-size: 16px;
  font-weight: 700;
  letter-spacing: -0.02em;
}

.head-sub {
  font-size: 12px;
  color: var(--text-muted);
}

.close-btn {
  width: 30px;
  height: 30px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
  color: var(--text-secondary);
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.close-btn:hover {
  color: var(--text-primary);
  border-color: var(--accent-soft-border);
}

.sched-modal-form {
  padding: 18px 20px;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.form-error {
  padding: 9px 12px;
  border-radius: 9px;
  background: var(--danger-bg);
  border: 1px solid var(--danger-border);
  color: var(--danger-text);
  font-size: 12.5px;
  font-weight: 600;
}

.field-row {
  display: grid;
  gap: 12px;
}

.two-col {
  grid-template-columns: repeat(2, minmax(0, 1fr));
}

.three-col {
  grid-template-columns: repeat(3, minmax(0, 1fr));
}

.field-group {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.label-between {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  flex-wrap: wrap;
}

.field-label {
  font-size: 11.5px;
  font-weight: 600;
  color: var(--text-secondary);
}

.field-input {
  width: 100%;
  height: 36px;
  padding: 0 11px;
  border-radius: 9px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
  font-size: 13px;
  color: var(--text-primary);
  outline: none;
  transition: border-color 140ms ease;
}

.field-input:focus {
  border-color: var(--accent-primary-top);
}

.field-textarea {
  height: auto;
  padding: 8px 11px;
  resize: vertical;
}

.chip-row,
.day-pills-row,
.swatch-row,
.duration-bar {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
}

.choice-chip,
.day-pill,
.dur-chip,
.swatch-btn {
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
  color: var(--text-secondary);
  border-radius: 8px;
  font-size: 12px;
  font-weight: 600;
  padding: 6px 11px;
  display: inline-flex;
  align-items: center;
  gap: 6px;
  transition: border-color 130ms ease, background-color 130ms ease, color 130ms ease;
}

.day-pill {
  flex: 1;
  min-width: 48px;
  justify-content: center;
}

.choice-chip.active,
.day-pill.active,
.swatch-btn.active {
  background: var(--accent-soft);
  border-color: var(--accent-primary-top);
  color: var(--accent-text);
}

.dur-chip {
  padding: 3px 9px;
  font-size: 11px;
}

.dur-chip.active,
.dur-chip:hover {
  border-color: var(--accent-soft-border);
  color: var(--text-primary);
  background: var(--accent-soft);
}

.term-chip-row {
  display: flex;
  flex-wrap: wrap;
  gap: 5px;
  margin-top: 4px;
}

.swatch-dot {
  width: 10px;
  height: 10px;
  border-radius: 999px;
}

.span-toggle,
.active-switch {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 12px;
  color: var(--text-secondary);
  cursor: pointer;
}

.helper-hint {
  font-size: 11.5px;
  color: var(--text-muted);
  padding: 6px 10px;
  border-radius: 8px;
  background: var(--bg-surface-subtle);
  border: 1px dashed var(--border-color);
}

.sched-modal-foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding-top: 10px;
  border-top: 1px solid var(--border-subtle);
  flex-wrap: wrap;
}

.foot-left,
.foot-right {
  display: flex;
  align-items: center;
  gap: 10px;
}

.btn-danger {
  background: var(--danger-bg);
  border-color: var(--danger-border);
  color: var(--danger-text);
  box-shadow: none;
}

.btn-danger:hover {
  border-color: var(--danger-text);
}

@media (max-width: 600px) {
  .two-col,
  .three-col {
    grid-template-columns: 1fr;
  }
}
</style>
