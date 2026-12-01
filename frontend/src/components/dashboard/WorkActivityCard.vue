<script setup lang="ts">
import { computed, ref } from 'vue'
import { activityDays, activityHours } from '@/data/mockDashboard'
import { useDashboardState } from '@/composables/useDashboardState'
import type { ActivityRange, HeatmapSlot } from '@/types/dashboard'
import AppIcon from '@/components/icons/AppIcon.vue'

const { activityRange, heatmapSlots, scheduleEvent, notify } = useDashboardState()
const hoveredSlot = ref<HeatmapSlot | null>(null)

function getSlot(hourIndex: number, dayIndex: number): HeatmapSlot {
  return (
    heatmapSlots.value.find((s) => s.hourIndex === hourIndex && s.dayIndex === dayIndex) ?? {
      dayIndex,
      hourIndex,
      level: 'empty',
      hoursLogged: 0,
      summary: 'No focus block logged',
    }
  )
}

function cycleSlotLevel(hourIndex: number, dayIndex: number): void {
  const slot = heatmapSlots.value.find((s) => s.hourIndex === hourIndex && s.dayIndex === dayIndex)
  if (!slot) return
  const order: HeatmapSlot['level'][] = ['empty', 'mid', 'high', 'blush']
  const nextLevel = order[(order.indexOf(slot.level) + 1) % order.length] ?? 'empty'
  slot.level = nextLevel
  slot.hoursLogged = nextLevel === 'high' ? 1 : nextLevel === 'mid' ? 0.7 : nextLevel === 'blush' ? 0.4 : 0
  slot.summary =
    nextLevel === 'high'
      ? 'Deep engineering focus block'
      : nextLevel === 'mid'
        ? 'Code review & architecture sync'
        : nextLevel === 'blush'
          ? 'Urgent bug triage / hotfix'
          : 'No focus block logged'
  const dayName = activityDays[dayIndex]?.label ?? 'Day'
  const hourName = activityHours[hourIndex] ?? ''
  notify(`Updated ${dayName} ${hourName} activity`)
}

const rangeLabel = computed(() => {
  const map: Record<ActivityRange, string> = {
    weekly: 'Weekly Log',
    monthly: '30D Log',
    sprint: 'Sprint #14',
  }
  return map[activityRange.value]
})
</script>

<template>
  <section class="card activity-card">
    <div class="card-header">
      <div class="header-left">
        <AppIcon name="clock" :size="15" class="header-icon" />
        <h2 class="card-title">Work Activity</h2>
        <span class="pill-badge">{{ rangeLabel }}</span>
      </div>

      <div class="header-right">
        <div v-if="hoveredSlot" class="hover-readout">
          <strong>{{ activityDays[hoveredSlot.dayIndex]?.label }} · {{ activityHours[hoveredSlot.hourIndex] }}</strong>
          <span>{{ hoveredSlot.hoursLogged }}h — {{ hoveredSlot.summary }}</span>
        </div>
        <select v-model="activityRange" class="range-select" aria-label="Activity range">
          <option value="weekly">Weekly</option>
          <option value="monthly">Monthly</option>
          <option value="sprint">Sprint</option>
        </select>
      </div>
    </div>

    <div class="heatmap-wrap">
      <div class="heatmap-grid">
        <template v-for="(hour, hourIndex) in activityHours" :key="hour">
          <div class="hour-label">{{ hour }}</div>
          <button
            v-for="(day, dayIndex) in activityDays"
            :key="`${hourIndex}-${dayIndex}`"
            type="button"
            class="heat-cell"
            :class="`level-${getSlot(hourIndex, dayIndex).level}`"
            :title="`${day.label} ${hour}: ${getSlot(hourIndex, dayIndex).summary}`"
            @mouseenter="hoveredSlot = getSlot(hourIndex, dayIndex)"
            @mouseleave="hoveredSlot = null"
            @click="cycleSlotLevel(hourIndex, dayIndex)"
          />
        </template>

        <div class="hour-spacer" />
        <div
          v-for="day in activityDays"
          :key="day.label"
          class="day-label"
          :class="{ today: day.isToday }"
        >
          <span>{{ day.label }}</span>
          <span v-if="day.isToday" class="today-tag">(Today)</span>
        </div>
      </div>
    </div>

    <div class="timeline-strip">
      <div class="timeline-row muted-row">
        <span class="time-col mono">10:00</span>
        <span class="track-line faint" />
      </div>

      <div class="timeline-row active-row">
        <span class="time-col mono active-time">{{ scheduleEvent.time }}</span>
        <div class="track-wrap">
          <span class="track-line" />
          <span class="track-dot" />
          <div class="event-pill">
            <span class="event-dot" />
            <span class="event-title">{{ scheduleEvent.title }}</span>
            <span class="event-avatars">
              <span class="ev-avatar">{{ scheduleEvent.attendees[0] }}</span>
              <span class="ev-extra">+{{ scheduleEvent.extraCount }}</span>
            </span>
          </div>
        </div>
      </div>

      <div class="timeline-row muted-row">
        <span class="time-col mono">08:30</span>
        <span class="track-line faint" />
      </div>
    </div>
  </section>
</template>

<style scoped>
.activity-card {
  padding: 18px 20px 16px;
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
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
  gap: 10px;
}

.hover-readout {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 11px;
  color: var(--text-muted);
  background: var(--bg-surface-subtle);
  padding: 3px 8px;
  border-radius: 6px;
}

.hover-readout strong {
  color: var(--text-primary);
  font-weight: 600;
}

.range-select {
  height: 28px;
  padding: 0 10px;
  border-radius: 7px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface);
  font-size: 12px;
  font-weight: 500;
  color: var(--text-secondary);
}

.heatmap-wrap {
  overflow-x: auto;
  padding-bottom: 2px;
}

.heatmap-grid {
  display: grid;
  grid-template-columns: 44px repeat(9, minmax(32px, 1fr));
  gap: 6px;
  align-items: center;
  min-width: 440px;
}

.hour-label {
  font-size: 11px;
  color: var(--text-subtle);
  text-align: right;
  padding-right: 6px;
}

.heat-cell {
  height: 26px;
  border-radius: 5px;
  border: 1px solid transparent;
  transition: transform 0.12s ease, border-color 0.12s ease;
}

.heat-cell:hover {
  transform: scale(1.04);
  border-color: var(--text-muted);
}

.level-empty {
  background: var(--heat-empty);
}

.level-blush {
  background: var(--heat-blush);
}

.level-mid {
  background: var(--heat-mid);
}

.level-high {
  background: var(--heat-high);
}

.day-label {
  padding-top: 4px;
  text-align: center;
  font-size: 10.5px;
  color: var(--text-subtle);
  display: flex;
  flex-direction: column;
  line-height: 1.15;
}

.day-label.today {
  color: var(--text-primary);
  font-weight: 700;
  position: relative;
}

.day-label.today::after {
  content: '';
  display: block;
  width: 28px;
  height: 2px;
  border-radius: 999px;
  background: var(--text-primary);
  margin: 3px auto 0;
}

.today-tag {
  font-size: 9.5px;
  font-weight: 600;
}

.timeline-strip {
  border-top: 1px solid var(--border-subtle);
  padding-top: 12px;
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.timeline-row {
  display: flex;
  align-items: center;
  gap: 12px;
  min-height: 18px;
}

.time-col {
  width: 40px;
  font-size: 10.5px;
  color: var(--text-subtle);
  flex-shrink: 0;
}

.active-time {
  color: var(--text-primary);
  font-weight: 600;
}

.track-wrap {
  position: relative;
  flex: 1;
  display: flex;
  align-items: center;
  min-height: 36px;
}

.track-line {
  width: 100%;
  height: 1px;
  background: var(--border-color);
}

.track-wrap .track-line {
  position: absolute;
  left: 0;
  right: 0;
  top: 50%;
}

.track-line.faint {
  opacity: 0.5;
}

.track-dot {
  position: absolute;
  left: 11%;
  top: 50%;
  transform: translateY(-50%);
  width: 7px;
  height: 7px;
  border-radius: 999px;
  background: var(--text-primary);
  z-index: 1;
}

.event-pill {
  position: relative;
  z-index: 1;
  margin-left: auto;
  margin-right: 4%;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 6px 12px;
  border-radius: 9px;
  background: #0f172a;
  color: #ffffff;
  font-size: 11.5px;
  font-weight: 500;
  box-shadow: 0 6px 16px rgba(15, 23, 42, 0.18);
}

.event-dot {
  width: 6px;
  height: 6px;
  border-radius: 999px;
  background: #34d399;
  flex-shrink: 0;
}

.event-title {
  white-space: nowrap;
}

.event-avatars {
  display: inline-flex;
  align-items: center;
  margin-left: 4px;
}

.ev-avatar,
.ev-extra {
  width: 20px;
  height: 20px;
  border-radius: 999px;
  font-size: 9.5px;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border: 1.5px solid #0f172a;
}

.ev-avatar {
  background: #334155;
  color: #f8fafc;
}

.ev-extra {
  margin-left: -6px;
  background: #475569;
  color: #e2e8f0;
}

@media (max-width: 640px) {
  .event-title {
    white-space: normal;
  }
}
</style>
