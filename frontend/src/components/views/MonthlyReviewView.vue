<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useDashboardState, WORKSPACE_TODAY_ISO } from '@/composables/useDashboardState'
import type { LifePillar, PillarRatings, TaskPriority } from '@/types/dashboard'
import AppIcon from '@/components/icons/AppIcon.vue'
import MagicBentoStage from '@/components/effects/MagicBentoStage.vue'
import MagicBentoCard from '@/components/effects/MagicBentoCard.vue'
import {
  buildMonthlyRecordedSummary,
  collectTasksForMonth,
  evaluateMonth,
  formatMonthLabel,
  getMonthIso,
  LIFE_PILLARS,
  PILLAR_ORDER,
  shiftMonthIso,
} from '@/utils/lifeBalance'

const {
  isDark,
  tasks,
  monthlyReviews,
  addTask,
  toggleTaskDone,
  saveMonthlyReview,
  deleteMonthlyReview,
  setNav,
  selectTask,
} = useDashboardState()

const currentMonthIso = getMonthIso()
const selectedMonth = ref<string>(currentMonthIso)
const selectedDayFilter = ref<string | null>(null)
const logPillarFilter = ref<'all' | LifePillar>('all')
const logStatusFilter = ref<'all' | 'done' | 'open'>('all')

const overallRating = ref<number | null>(null)
const pillarRatings = ref<PillarRatings>({})
const reflectionDraft = ref('')
const quickCardInputs = ref<Record<LifePillar, string>>({
  body: '',
  mindset: '',
  daily_life: '',
  programming: '',
})
const hasUnsavedDraftChanges = ref(false)

const savedReviewForMonth = computed(
  () => monthlyReviews.value.find((r) => r.month === selectedMonth.value) ?? null,
)

const monthEntries = computed(() =>
  collectTasksForMonth(tasks.value, savedReviewForMonth.value, selectedMonth.value),
)

const evaluation = computed(() => evaluateMonth(monthEntries.value, selectedMonth.value))

watch(
  [selectedMonth, savedReviewForMonth],
  ([, saved]) => {
    overallRating.value = saved?.overall_rating ?? null
    pillarRatings.value = { ...(saved?.pillar_ratings ?? {}) }
    reflectionDraft.value = saved?.reflection ?? ''
    selectedDayFilter.value = null
    hasUnsavedDraftChanges.value = false
  },
  { immediate: true },
)

const maxDayTotal = computed(() =>
  Math.max(1, ...evaluation.value.dailyBuckets.map((b) => b.total)),
)

const filteredLogEntries = computed(() =>
  monthEntries.value.filter((entry) => {
    if (selectedDayFilter.value && entry.date !== selectedDayFilter.value) return false
    if (logPillarFilter.value !== 'all' && entry.pillar !== logPillarFilter.value) return false
    if (logStatusFilter.value === 'done' && entry.status !== 'done') return false
    if (logStatusFilter.value === 'open' && entry.status === 'done') return false
    return true
  }),
)

// Flatten to top actionable recommendations (one clean line per suggested habit)
const compactRecommendations = computed(() => {
  const rows: Array<{
    id: string
    pillar: LifePillar
    title: string
    reason: string
    category_tag: string
    priority: TaskPriority
  }> = []
  for (const rec of evaluation.value.recommendations) {
    const firstHabit = rec.habits[0]
    if (!firstHabit) continue
    rows.push({
      id: rec.id,
      pillar: rec.pillar,
      title: firstHabit.title,
      reason: rec.headline,
      category_tag: firstHabit.category_tag,
      priority: firstHabit.priority,
    })
  }
  return rows.slice(0, 4)
})

const formattedMonthTitle = computed(() => formatMonthLabel(selectedMonth.value))

function stepMonth(delta: number): void {
  selectedMonth.value = shiftMonthIso(selectedMonth.value, delta)
}

function defaultDateForSelectedMonth(): string {
  return selectedMonth.value === currentMonthIso
    ? WORKSPACE_TODAY_ISO
    : `${selectedMonth.value}-01`
}

function defaultLabelForSelectedMonth(dateIso: string): string {
  if (dateIso === WORKSPACE_TODAY_ISO) return 'Due Today'
  const parsed = new Date(`${dateIso}T00:00:00`)
  return Number.isNaN(parsed.getTime())
    ? dateIso
    : parsed.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })
}

function addPillarTodo(pillar: LifePillar): void {
  const title = quickCardInputs.value[pillar].trim()
  if (!title) return
  const meta = LIFE_PILLARS[pillar]
  const dateIso = selectedDayFilter.value ?? defaultDateForSelectedMonth()
  addTask({
    title,
    category_tag: meta.tag,
    priority: pillar === 'body' ? 'high' : 'normal',
    start_date: dateIso,
    due_date: dateIso,
    due_label: defaultLabelForSelectedMonth(dateIso),
    is_today: dateIso === WORKSPACE_TODAY_ISO,
  })
  quickCardInputs.value[pillar] = ''
}

function addRecommendedHabit(habit: {
  title: string
  category_tag: string
  priority: TaskPriority
}): void {
  const dateIso = selectedDayFilter.value ?? defaultDateForSelectedMonth()
  addTask({
    title: habit.title,
    category_tag: habit.category_tag,
    priority: habit.priority,
    start_date: dateIso,
    due_date: dateIso,
    due_label: defaultLabelForSelectedMonth(dateIso),
    is_today: dateIso === WORKSPACE_TODAY_ISO,
  })
}

function persistReviewState(): void {
  const summary = buildMonthlyRecordedSummary(evaluation.value, monthEntries.value)
  saveMonthlyReview({
    month: selectedMonth.value,
    overall_rating: overallRating.value ?? (evaluation.value.suggestedStars || null),
    pillar_ratings: pillarRatings.value,
    reflection: reflectionDraft.value,
    recorded_summary: summary,
  })
  hasUnsavedDraftChanges.value = false
}

function setOverallStars(star: number): void {
  overallRating.value = overallRating.value === star ? null : star
  hasUnsavedDraftChanges.value = true
}

function setPillarStars(pillar: LifePillar, star: number): void {
  const current = pillarRatings.value[pillar]
  pillarRatings.value = {
    ...pillarRatings.value,
    [pillar]: current === star ? undefined : star,
  }
  hasUnsavedDraftChanges.value = true
}

function applyAutoRating(): void {
  overallRating.value = evaluation.value.suggestedStars || 3
  const nextPillars: PillarRatings = {}
  for (const p of PILLAR_ORDER) {
    nextPillars[p] = evaluation.value.pillars[p].autoStars
  }
  pillarRatings.value = nextPillars
  hasUnsavedDraftChanges.value = true
}

function toggleDayFilter(iso: string): void {
  selectedDayFilter.value = selectedDayFilter.value === iso ? null : iso
}

function toggleCardFilter(pillar: LifePillar): void {
  logPillarFilter.value = logPillarFilter.value === pillar ? 'all' : pillar
}

function openLiveTaskInBoard(taskId: number): void {
  selectTask(taskId)
  setNav('todos')
}

function formatShortDate(iso: string | null): string {
  if (!iso) return 'No date'
  const parsed = new Date(`${iso}T00:00:00`)
  if (Number.isNaN(parsed.getTime())) return iso
  return parsed.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })
}

function formatRecordedStamp(stamp: string | null): string {
  if (!stamp) return 'Unsaved'
  const parsed = new Date(stamp)
  if (Number.isNaN(parsed.getTime())) return stamp
  return parsed.toLocaleDateString('en-US', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' })
}
</script>

<template>
  <MagicBentoStage
    :theme="isDark ? 'dark' : 'light'"
    :glow-color="isDark ? '#3b82f6' : '#1d4ed8'"
    :enable-scroll-light="true"
    :enable-border-glow="true"
    :enable-spotlight="true"
    :click-effect="true"
    :spotlight-radius="320"
    :scroll-light-radius="460"
    class="monthly-page"
  >
    <!-- Minimal 3D Header -->
    <header class="review-header">
      <div class="header-left">
        <h1 class="page-title">{{ formattedMonthTitle }}</h1>
        <div class="month-nav">
          <button type="button" class="btn btn-compact" aria-label="Previous month" @click="stepMonth(-1)">
            <AppIcon name="chevron-left" :size="14" />
          </button>
          <input
            v-model="selectedMonth"
            type="month"
            class="month-input mono"
            aria-label="Choose month"
          />
          <button type="button" class="btn btn-compact" aria-label="Next month" @click="stepMonth(1)">
            <AppIcon name="chevron-right" :size="14" />
          </button>
          <button
            v-if="selectedMonth !== currentMonthIso"
            type="button"
            class="btn btn-compact"
            @click="selectedMonth = currentMonthIso"
          >
            Today
          </button>
        </div>
      </div>

      <div class="header-right">
        <span class="save-state">
          <template v-if="hasUnsavedDraftChanges">Unsaved changes</template>
          <template v-else-if="savedReviewForMonth?.recorded_at">
            Saved {{ formatRecordedStamp(savedReviewForMonth.recorded_at) }}
          </template>
          <template v-else>Live view</template>
        </span>

        <button type="button" class="btn btn-primary" @click="persistReviewState">
          <AppIcon name="check" :size="14" />
          <span>{{ hasUnsavedDraftChanges ? 'Save Review' : 'Record Month' }}</span>
        </button>
      </div>
    </header>

    <!-- 3D Summary & Rating Bento Card -->
    <MagicBentoCard :radius="18" :enable-stars="isDark" glow-color="#3b82f6" class="bento-shell">
      <section class="card tactile-card summary-card">
        <div class="summary-left">
          <div class="score-pill-3d">
            <span class="score-grade">{{ evaluation.grade }}</span>
            <span class="score-num mono">{{ evaluation.overallScore }}<small>/100</small></span>
          </div>

          <div class="summary-copy">
            <p class="summary-headline">{{ evaluation.balanceHeadline }}</p>
            <div class="summary-meta mono">
              <span>{{ evaluation.completedCount }}/{{ evaluation.totalCount }} done ({{ evaluation.completionRate }}%)</span>
              <span>·</span>
              <span>{{ evaluation.activeDaysCount }}/{{ evaluation.daysInMonth }} days</span>
              <span>·</span>
              <span>{{ evaluation.balanceScore }}% balance</span>
            </div>
          </div>
        </div>

        <div class="summary-right">
          <div class="rating-bar">
            <div class="rating-bar-left">
              <span class="rating-lbl">Month Rating</span>
              <button type="button" class="auto-link" @click="applyAutoRating">Auto</button>
            </div>
            <div class="stars-group" role="group" aria-label="Rate this month out of 5 stars">
              <button
                v-for="star in 5"
                :key="star"
                type="button"
                class="star-btn"
                :class="{ filled: star <= (overallRating ?? 0) }"
                :aria-label="`Rate ${star} out of 5 stars`"
                @click="setOverallStars(star)"
              >
                <AppIcon name="star" :size="15" />
              </button>
              <span class="rating-val mono">{{ overallRating ?? (evaluation.suggestedStars || 0) }}/5</span>
            </div>
          </div>

          <input
            v-model="reflectionDraft"
            type="text"
            class="reflection-line"
            placeholder="Add a short monthly note (what went well, what to focus on next)..."
            @input="hasUnsavedDraftChanges = true"
          />
        </div>
      </section>
    </MagicBentoCard>

    <!-- Clean 3D 4 Life Cards: Body, Mindset, Daily Life, Programming -->
    <section class="pillars-grid">
      <MagicBentoCard
        v-for="pillarKey in PILLAR_ORDER"
        :key="pillarKey"
        tag="article"
        :radius="18"
        :enable-stars="isDark"
        :glow-color="evaluation.pillars[pillarKey].meta.accent"
        class="bento-shell pillar-bento"
      >
        <div
          class="card tactile-card pillar-card"
          :class="{ active: logPillarFilter === pillarKey }"
          :style="{ '--pillar-accent': evaluation.pillars[pillarKey].meta.accent }"
        >
          <div class="pillar-head" @click="toggleCardFilter(pillarKey)">
            <div class="pillar-name-wrap">
              <span class="pillar-icon-3d">
                <AppIcon :name="evaluation.pillars[pillarKey].meta.icon" :size="13" />
              </span>
              <h2 class="pillar-name">{{ evaluation.pillars[pillarKey].meta.shortLabel }}</h2>
            </div>
            <span class="pillar-count mono">
              {{ evaluation.pillars[pillarKey].completed }}/{{ evaluation.pillars[pillarKey].total }}
            </span>
          </div>

          <div class="pillar-track">
            <div
              class="pillar-fill"
              :style="{ width: `${evaluation.pillars[pillarKey].completionRate}%` }"
            />
          </div>

          <div class="pillar-foot">
            <span class="pillar-sub">
              {{ evaluation.pillars[pillarKey].sharePercent }}% · {{ evaluation.pillars[pillarKey].statusLabel }}
            </span>
            <div class="stars-group">
              <button
                v-for="star in 5"
                :key="star"
                type="button"
                class="star-btn sm"
                :class="{
                  filled: star <= (pillarRatings[pillarKey] ?? evaluation.pillars[pillarKey].autoStars),
                }"
                :aria-label="`Rate ${evaluation.pillars[pillarKey].meta.shortLabel} ${star} stars`"
                @click="setPillarStars(pillarKey, star)"
              >
                <AppIcon name="star" :size="12" />
              </button>
            </div>
          </div>

          <form class="quick-input-wrap" @submit.prevent="addPillarTodo(pillarKey)">
            <input
              v-model="quickCardInputs[pillarKey]"
              type="text"
              class="quick-input"
              :placeholder="`+ Add ${evaluation.pillars[pillarKey].meta.shortLabel.toLowerCase()} todo...`"
            />
            <button
              v-if="quickCardInputs[pillarKey].trim()"
              type="submit"
              class="quick-submit"
              aria-label="Add todo"
            >
              <AppIcon name="plus" :size="12" />
            </button>
          </form>
        </div>
      </MagicBentoCard>
    </section>

    <!-- 3D Split Row: Recommendations + 1-Month Record -->
    <div class="bottom-grid">
      <!-- Recommendations -->
      <MagicBentoCard :radius="18" :enable-stars="isDark" glow-color="#f59e0b" class="bento-shell">
        <section class="card tactile-card rec-card">
          <div class="card-head">
            <h2 class="card-title">Should Do More</h2>
            <span class="card-sub">Life balance suggestions</span>
          </div>

          <div class="rec-list">
            <div
              v-for="rec in compactRecommendations"
              :key="rec.id"
              class="rec-row"
              :style="{ '--rec-accent': LIFE_PILLARS[rec.pillar].accent }"
            >
              <span class="rec-dot" />
              <div class="rec-copy">
                <div class="rec-title">{{ rec.title }}</div>
                <div class="rec-reason">
                  <span class="rec-tag">{{ LIFE_PILLARS[rec.pillar].shortLabel }}</span>
                  · {{ rec.reason }}
                </div>
              </div>
              <button
                type="button"
                class="btn btn-compact"
                @click="addRecommendedHabit(rec)"
              >
                <AppIcon name="plus" :size="12" />
                <span>Add</span>
              </button>
            </div>
          </div>
        </section>
      </MagicBentoCard>

      <!-- 1-Month Activity & Recorded Todos -->
      <MagicBentoCard :radius="18" :enable-stars="isDark" glow-color="#10b981" class="bento-shell">
        <section class="card tactile-card log-card">
          <div class="card-head">
            <div>
              <h2 class="card-title">Recorded Todos</h2>
              <span class="card-sub">
                <template v-if="selectedDayFilter">
                  {{ formatShortDate(selectedDayFilter) }} ·
                  <button type="button" class="auto-link" @click="selectedDayFilter = null">All days</button>
                </template>
                <template v-else>{{ evaluation.totalCount }} recorded in {{ formattedMonthTitle }}</template>
              </span>
            </div>

            <div class="log-controls">
              <select v-model="logPillarFilter" class="mini-select" aria-label="Filter by pillar">
                <option value="all">All Areas</option>
                <option v-for="pKey in PILLAR_ORDER" :key="pKey" :value="pKey">
                  {{ LIFE_PILLARS[pKey].shortLabel }}
                </option>
              </select>
              <select v-model="logStatusFilter" class="mini-select" aria-label="Filter by status">
                <option value="all">All</option>
                <option value="done">Done</option>
                <option value="open">Open</option>
              </select>
            </div>
          </div>

          <!-- 3D Daily Activity Bars -->
          <div class="daily-strip-wrap">
            <div class="daily-strip">
              <button
                v-for="bucket in evaluation.dailyBuckets"
                :key="bucket.iso"
                type="button"
                class="day-col"
                :class="{ selected: selectedDayFilter === bucket.iso }"
                :title="`${formatShortDate(bucket.iso)}: ${bucket.completed}/${bucket.total}`"
                @click="toggleDayFilter(bucket.iso)"
              >
                <div class="bar-track">
                  <div
                    v-if="bucket.total > 0"
                    class="bar-total"
                    :style="{ height: `${Math.max(22, Math.round((bucket.total / maxDayTotal) * 100))}%` }"
                  >
                    <div
                      class="bar-done"
                      :style="{ height: `${Math.round((bucket.completed / bucket.total) * 100)}%` }"
                    />
                  </div>
                </div>
                <span class="day-num mono">{{ bucket.day }}</span>
              </button>
            </div>
          </div>

          <div v-if="filteredLogEntries.length === 0" class="empty-log">
            No todos match this filter yet.
          </div>

          <div v-else class="log-list">
            <div
              v-for="entry in filteredLogEntries"
              :key="`${entry.id}-${entry.isArchivedSnapshotOnly ? 'snap' : 'live'}`"
              class="log-row"
              :class="{ done: entry.status === 'done' }"
            >
              <button
                type="button"
                class="log-check"
                :class="{ checked: entry.status === 'done', readonly: entry.isArchivedSnapshotOnly }"
                :disabled="entry.isArchivedSnapshotOnly"
                :aria-label="`Toggle ${entry.title}`"
                @click="entry.taskRef && toggleTaskDone(entry.taskRef.id)"
              >
                <AppIcon v-if="entry.status === 'done'" name="check" :size="10" :stroke-width="2.6" />
              </button>

              <span class="log-title">{{ entry.title }}</span>
              <span class="log-date mono">{{ formatShortDate(entry.date) }}</span>
              <span class="log-pillar" :style="{ color: LIFE_PILLARS[entry.pillar].accent }">
                {{ LIFE_PILLARS[entry.pillar].shortLabel }}
              </span>

              <button
                v-if="entry.taskRef"
                type="button"
                class="row-link-btn"
                title="Open in Todo List"
                @click="openLiveTaskInBoard(entry.taskRef.id)"
              >
                <AppIcon name="arrow-up-right" :size="12" />
              </button>
            </div>
          </div>
        </section>
      </MagicBentoCard>
    </div>

    <!-- Compact 3D Saved Archive Pills -->
    <section v-if="monthlyReviews.length > 0" class="archive-strip">
      <span class="archive-lbl">Saved Months</span>
      <div class="archive-pills">
        <div
          v-for="item in monthlyReviews"
          :key="item.month"
          class="archive-pill"
          :class="{ active: item.month === selectedMonth }"
          @click="selectedMonth = item.month"
        >
          <span>{{ formatMonthLabel(item.month) }}</span>
          <span class="mono">{{ item.overall_rating ?? '-' }}★ · {{ item.recorded_summary?.score ?? 0 }}</span>
          <button
            type="button"
            class="archive-del"
            aria-label="Delete saved month"
            @click.stop="deleteMonthlyReview(item.month)"
          >
            <AppIcon name="close" :size="11" />
          </button>
        </div>
      </div>
    </section>
  </MagicBentoStage>
</template>

<style scoped>
.monthly-page {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

/* Header */
.review-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}

.header-left,
.header-right,
.month-nav {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.page-title {
  font-size: 20px;
  font-weight: 700;
  letter-spacing: -0.02em;
  margin-right: 6px;
}

.bento-shell {
  min-width: 0;
}

.bento-shell :deep(.mb-stage-card__body) {
  border-radius: inherit;
  height: 100%;
}

/* 3D Tactile Card Surfaces */
.tactile-card {
  position: relative;
  border-radius: 18px;
  background: linear-gradient(180deg, var(--bg-surface) 0%, var(--bg-surface-subtle) 100%);
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.72),
    0 5px 0 rgba(15, 23, 42, 0.08),
    0 14px 28px -10px rgba(15, 23, 42, 0.14);
  transition: transform 200ms var(--ease-out, ease), box-shadow 200ms var(--ease-out, ease);
}

:root[data-theme='dark'] .tactile-card {
  background: linear-gradient(180deg, rgba(28, 28, 34, 0.96) 0%, rgba(19, 19, 24, 0.98) 100%);
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.1),
    0 5px 0 #09090b,
    0 16px 32px -12px rgba(0, 0, 0, 0.65);
}

.btn-compact {
  height: 30px;
  padding: 0 10px;
  font-size: 12px;
  border-radius: 8px;
}

.month-input {
  height: 30px;
  padding: 0 9px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: linear-gradient(180deg, var(--bg-surface) 0%, var(--bg-surface-subtle) 100%);
  color: var(--text-primary);
  font-size: 12px;
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.08),
    0 2px 0 rgba(0, 0, 0, 0.25);
}

.save-state {
  font-size: 12px;
  color: var(--text-muted);
}

/* Summary Card */
.summary-card {
  padding: 18px 20px;
  display: grid;
  grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr);
  gap: 20px;
  align-items: center;
}

.summary-left {
  display: flex;
  align-items: center;
  gap: 16px;
}

.score-pill-3d {
  width: 68px;
  height: 68px;
  border-radius: 16px;
  background: linear-gradient(160deg, rgba(59, 130, 246, 0.22) 0%, rgba(29, 78, 216, 0.08) 100%);
  border: 1px solid rgba(59, 130, 246, 0.36);
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.22),
    0 4px 0 rgba(15, 23, 42, 0.35),
    0 8px 18px -4px rgba(37, 99, 235, 0.28);
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.score-grade {
  font-size: 22px;
  font-weight: 800;
  line-height: 1;
}

.score-num {
  font-size: 11px;
  color: var(--text-secondary);
  margin-top: 3px;
}

.score-num small {
  font-size: 9.5px;
  opacity: 0.7;
}

.summary-copy {
  display: flex;
  flex-direction: column;
  gap: 6px;
  min-width: 0;
}

.summary-headline {
  font-size: 14px;
  font-weight: 600;
  color: var(--text-primary);
  line-height: 1.4;
}

.summary-meta {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
  font-size: 12px;
  color: var(--text-muted);
}

.summary-right {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.rating-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
}

.rating-bar-left {
  display: flex;
  align-items: center;
  gap: 8px;
}

.rating-lbl {
  font-size: 12.5px;
  font-weight: 600;
  color: var(--text-secondary);
}

.auto-link {
  border: none;
  background: transparent;
  padding: 0;
  font-size: 11.5px;
  font-weight: 600;
  color: var(--accent-primary-text, #60a5fa);
  cursor: pointer;
}

.auto-link:hover {
  text-decoration: underline;
}

.stars-group {
  display: inline-flex;
  align-items: center;
  gap: 3px;
}

.star-btn {
  padding: 2px;
  border: none;
  background: transparent;
  color: var(--text-muted);
  opacity: 0.35;
  cursor: pointer;
  display: inline-flex;
  transition: opacity 0.12s ease, transform 0.12s ease;
}

.star-btn:hover {
  opacity: 0.85;
  transform: scale(1.08);
}

.star-btn.filled {
  color: #f59e0b;
  opacity: 1;
}

.star-btn.filled :deep(svg) {
  fill: #f59e0b;
  filter: drop-shadow(0 2px 4px rgba(245, 158, 11, 0.35));
}

.rating-val {
  font-size: 12px;
  color: var(--text-muted);
  margin-left: 5px;
}

.reflection-line {
  width: 100%;
  height: 36px;
  padding: 0 12px;
  border-radius: 9px;
  border: 1px solid var(--border-color);
  background: var(--bg-canvas);
  color: var(--text-primary);
  font-size: 12.5px;
  box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.22);
  outline: none;
}

.reflection-line:focus {
  border-color: var(--accent-primary, #3b82f6);
}

/* 3D 4 Life Cards */
.pillars-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 12px;
}

.pillar-bento {
  height: 100%;
}

.pillar-card {
  height: 100%;
  padding: 15px 16px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

@media (hover: hover) and (pointer: fine) {
  .pillar-bento:hover .pillar-card {
    transform: perspective(900px) translateY(-3px) rotateX(1.5deg);
  }
}

.pillar-card.active {
  border-color: var(--pillar-accent);
}

.pillar-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  cursor: pointer;
}

.pillar-name-wrap {
  display: flex;
  align-items: center;
  gap: 8px;
}

.pillar-icon-3d {
  width: 26px;
  height: 26px;
  border-radius: 8px;
  background: linear-gradient(
    180deg,
    color-mix(in srgb, var(--pillar-accent) 26%, transparent) 0%,
    color-mix(in srgb, var(--pillar-accent) 12%, transparent) 100%
  );
  border: 1px solid color-mix(in srgb, var(--pillar-accent) 38%, transparent);
  color: var(--pillar-accent);
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.25),
    0 2px 0 rgba(0, 0, 0, 0.28);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.pillar-name {
  font-size: 13.5px;
  font-weight: 700;
}

.pillar-count {
  font-size: 13px;
  font-weight: 700;
  color: var(--text-primary);
}

.pillar-track {
  height: 6px;
  border-radius: 999px;
  background: var(--bg-canvas);
  box-shadow: inset 0 1px 3px rgba(0, 0, 0, 0.45);
  overflow: hidden;
}

.pillar-fill {
  height: 100%;
  border-radius: 999px;
  background: linear-gradient(
    90deg,
    color-mix(in srgb, var(--pillar-accent) 75%, #000) 0%,
    var(--pillar-accent) 100%
  );
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.35);
  transition: width 0.25s ease;
}

.pillar-foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 6px;
}

.pillar-sub {
  font-size: 11.5px;
  color: var(--text-muted);
}

.quick-input-wrap {
  position: relative;
  display: flex;
  align-items: center;
  margin-top: auto;
}

.quick-input {
  width: 100%;
  height: 31px;
  padding: 0 30px 0 9px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: var(--bg-canvas);
  color: var(--text-primary);
  font-size: 12px;
  box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.24);
  outline: none;
}

.quick-input:focus {
  border-color: var(--pillar-accent);
}

.quick-submit {
  position: absolute;
  right: 4px;
  width: 22px;
  height: 22px;
  border-radius: 6px;
  border: none;
  background: var(--pillar-accent);
  color: #ffffff;
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.3), 0 2px 0 rgba(0, 0, 0, 0.35);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}

/* Bottom Split: Recommendations + Recorded Todos */
.bottom-grid {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1.35fr);
  gap: 14px;
  align-items: start;
}

.rec-card,
.log-card {
  padding: 16px 18px;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.card-head {
  display: flex;
  align-items: baseline;
  justify-content: space-between;
  gap: 10px;
  flex-wrap: wrap;
}

.card-title {
  font-size: 14px;
  font-weight: 700;
}

.card-sub {
  font-size: 12px;
  color: var(--text-muted);
}

.rec-list {
  display: flex;
  flex-direction: column;
}

.rec-row {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 0;
  border-top: 1px solid var(--border-color);
}

.rec-row:first-child {
  border-top: none;
  padding-top: 2px;
}

.rec-dot {
  width: 8px;
  height: 8px;
  border-radius: 999px;
  background: var(--rec-accent);
  box-shadow: 0 0 8px color-mix(in srgb, var(--rec-accent) 55%, transparent);
  flex-shrink: 0;
}

.rec-copy {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.rec-title {
  font-size: 13px;
  font-weight: 600;
  color: var(--text-primary);
}

.rec-reason {
  font-size: 11.5px;
  color: var(--text-muted);
}

.rec-tag {
  font-weight: 600;
  color: var(--rec-accent);
}

/* Recorded Todo Log */
.log-controls {
  display: flex;
  align-items: center;
  gap: 6px;
}

.mini-select {
  height: 29px;
  padding: 0 9px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: linear-gradient(180deg, var(--bg-surface) 0%, var(--bg-surface-subtle) 100%);
  color: var(--text-primary);
  font-size: 11.5px;
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.08), 0 2px 0 rgba(0, 0, 0, 0.25);
}

.daily-strip-wrap {
  overflow-x: auto;
}

.daily-strip {
  display: grid;
  grid-template-columns: repeat(31, minmax(12px, 1fr));
  gap: 3px;
  min-width: 440px;
}

.day-col {
  padding: 2px 1px;
  border-radius: 5px;
  border: 1px solid transparent;
  background: transparent;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 3px;
  cursor: pointer;
}

.day-col:hover,
.day-col.selected {
  background: var(--bg-surface-subtle);
  border-color: var(--accent-primary, #3b82f6);
}

.bar-track {
  width: 100%;
  height: 32px;
  border-radius: 4px;
  background: var(--bg-canvas);
  box-shadow: inset 0 1px 3px rgba(0, 0, 0, 0.45);
  display: flex;
  align-items: flex-end;
  overflow: hidden;
}

.bar-total {
  width: 100%;
  background: linear-gradient(180deg, rgba(148, 163, 184, 0.5) 0%, rgba(148, 163, 184, 0.28) 100%);
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.25);
  display: flex;
  align-items: flex-end;
}

.bar-done {
  width: 100%;
  background: linear-gradient(180deg, #34d399 0%, #059669 100%);
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.35);
}

.day-num {
  font-size: 9.5px;
  color: var(--text-muted);
}

.empty-log {
  padding: 18px;
  text-align: center;
  font-size: 12.5px;
  color: var(--text-muted);
}

.log-list {
  display: flex;
  flex-direction: column;
  max-height: 290px;
  overflow-y: auto;
}

.log-row {
  display: flex;
  align-items: center;
  gap: 9px;
  padding: 8px 2px;
  border-top: 1px solid var(--border-color);
}

.log-row:first-child {
  border-top: none;
}

.log-row.done .log-title {
  text-decoration: line-through;
  color: var(--text-muted);
}

.log-check {
  width: 17px;
  height: 17px;
  border-radius: 5px;
  border: 1.5px solid var(--border-color);
  background: var(--bg-canvas);
  color: #ffffff;
  box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.35);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  cursor: pointer;
}

.log-check.checked {
  background: linear-gradient(180deg, #34d399 0%, #059669 100%);
  border-color: #10b981;
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.3), 0 2px 0 rgba(0, 0, 0, 0.25);
}

.log-check.readonly {
  opacity: 0.55;
  cursor: default;
}

.log-title {
  flex: 1;
  min-width: 0;
  font-size: 12.5px;
  font-weight: 500;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.log-date {
  font-size: 11px;
  color: var(--text-muted);
  white-space: nowrap;
}

.log-pillar {
  font-size: 11px;
  font-weight: 600;
  white-space: nowrap;
}

.row-link-btn {
  width: 22px;
  height: 22px;
  border-radius: 6px;
  border: none;
  background: transparent;
  color: var(--text-muted);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
}

.row-link-btn:hover {
  color: var(--text-primary);
  background: var(--bg-surface-subtle);
}

/* Saved Archive 3D Pills */
.archive-strip {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}

.archive-lbl {
  font-size: 12px;
  font-weight: 600;
  color: var(--text-muted);
}

.archive-pills {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.archive-pill {
  height: 30px;
  padding: 0 11px;
  border-radius: 999px;
  border: 1px solid var(--border-color);
  background: linear-gradient(180deg, var(--bg-surface) 0%, var(--bg-surface-subtle) 100%);
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.08), 0 2px 0 rgba(0, 0, 0, 0.28);
  font-size: 12px;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
}

.archive-pill.active {
  border-color: var(--accent-primary, #3b82f6);
}

.archive-del {
  border: none;
  background: transparent;
  color: var(--text-muted);
  display: inline-flex;
  padding: 2px;
  cursor: pointer;
}

.archive-del:hover {
  color: #f87171;
}

@media (max-width: 1120px) {
  .pillars-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .summary-card,
  .bottom-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 640px) {
  .pillars-grid {
    grid-template-columns: 1fr;
  }
}
</style>
