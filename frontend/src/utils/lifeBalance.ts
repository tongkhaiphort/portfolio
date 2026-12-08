import type { IconName } from '@/components/icons/AppIcon.vue'
import type {
  LifePillar,
  MonthlyRecordedSummary,
  MonthlyReviewRecord,
  MonthlyTodoSnapshotItem,
  Task,
  TaskPriority,
} from '@/types/dashboard'

export interface PillarMeta {
  id: LifePillar
  label: string
  shortLabel: string
  tag: string
  icon: IconName
  accent: string
  description: string
  placeholder: string
}

export interface SuggestedHabit {
  id: string
  pillar: LifePillar
  title: string
  category_tag: string
  priority: TaskPriority
  reason: string
}

export interface PillarStats {
  pillar: LifePillar
  meta: PillarMeta
  total: number
  completed: number
  pending: number
  sharePercent: number
  completionRate: number
  autoStars: number
  statusLabel: 'Missing' | 'Low' | 'Balanced' | 'Strong' | 'Too Heavy'
}

export interface DayBucket {
  day: number
  iso: string
  total: number
  completed: number
}

export interface RecommendationItem {
  id: string
  pillar: LifePillar
  urgency: 'high' | 'medium' | 'maintain'
  headline: string
  explanation: string
  habits: SuggestedHabit[]
}

export interface MonthEvaluation {
  month: string
  daysInMonth: number
  totalCount: number
  completedCount: number
  pendingCount: number
  completionRate: number
  activeDaysCount: number
  balanceScore: number
  overallScore: number
  grade: 'S' | 'A' | 'B' | 'C' | 'D'
  suggestedStars: number
  balanceHeadline: string
  pillars: Record<LifePillar, PillarStats>
  dailyBuckets: DayBucket[]
  recommendations: RecommendationItem[]
}

export const LIFE_PILLARS: Record<LifePillar, PillarMeta> = {
  body: {
    id: 'body',
    label: 'Body & Health',
    shortLabel: 'Body',
    tag: '#Body',
    icon: 'heart',
    accent: '#10b981',
    description: 'Movement, sleep, hydration, stretching, and physical recovery.',
    placeholder: 'e.g. 25-min walk or gym workout...',
  },
  mindset: {
    id: 'mindset',
    label: 'Mindset & Calm',
    shortLabel: 'Mindset',
    tag: '#Mindset',
    icon: 'sparkles',
    accent: '#a855f7',
    description: 'Reading, journaling, quiet reset, gratitude, and mental clarity.',
    placeholder: 'e.g. Read 15 pages or 10-min journal...',
  },
  daily_life: {
    id: 'daily_life',
    label: 'Daily Life',
    shortLabel: 'Daily Life',
    tag: '#DailyLife',
    icon: 'sun',
    accent: '#f59e0b',
    description: 'Room reset, meals, errands, bills, and time with people you care about.',
    placeholder: 'e.g. Tidy desk, groceries, call family...',
  },
  programming: {
    id: 'programming',
    label: 'Programming',
    shortLabel: 'Programming',
    tag: '#Coding',
    icon: 'code',
    accent: '#3b82f6',
    description: 'Coding, system architecture, debugging, deployments, and study.',
    placeholder: 'e.g. Ship feature or practice algorithms...',
  },
}

export const PILLAR_ORDER: LifePillar[] = ['body', 'mindset', 'daily_life', 'programming']

const SUGGESTED_HABITS: Record<LifePillar, Omit<SuggestedHabit, 'id'>[]> = {
  body: [
    {
      pillar: 'body',
      title: '25-min outdoor walk or light workout',
      category_tag: '#Body',
      priority: 'high',
      reason: 'Gets you moving away from the keyboard.',
    },
    {
      pillar: 'body',
      title: 'Drink 2L water & neck/back stretch',
      category_tag: '#Body',
      priority: 'normal',
      reason: 'Prevents desk fatigue and dehydration.',
    },
    {
      pillar: 'body',
      title: 'Lights out before 11:00 PM for recovery',
      category_tag: '#Body',
      priority: 'high',
      reason: 'Good sleep beats extra late-night hours.',
    },
  ],
  mindset: [
    {
      pillar: 'mindset',
      title: '10-min journal or quiet reflection',
      category_tag: '#Mindset',
      priority: 'normal',
      reason: 'Clears mental clutter and builds perspective.',
    },
    {
      pillar: 'mindset',
      title: 'Read 15 pages (non-technical book)',
      category_tag: '#Mindset',
      priority: 'normal',
      reason: 'Feeds creativity outside pure code.',
    },
    {
      pillar: 'mindset',
      title: '30-min phone-free recharge break',
      category_tag: '#Mindset',
      priority: 'high',
      reason: 'Gives your attention system real rest.',
    },
  ],
  daily_life: [
    {
      pillar: 'daily_life',
      title: '15-min room & desk reset',
      category_tag: '#DailyLife',
      priority: 'normal',
      reason: 'A clean space lowers daily friction.',
    },
    {
      pillar: 'daily_life',
      title: 'Cook a proper meal or prep groceries',
      category_tag: '#DailyLife',
      priority: 'normal',
      reason: 'Real food beats skipping meals during sprints.',
    },
    {
      pillar: 'daily_life',
      title: 'Call or catch up with family / friend',
      category_tag: '#DailyLife',
      priority: 'normal',
      reason: 'Stay connected beyond work and screens.',
    },
  ],
  programming: [
    {
      pillar: 'programming',
      title: 'Ship 1 focused coding or portfolio improvement',
      category_tag: '#Coding',
      priority: 'high',
      reason: 'Keep technical craft sharp with steady progress.',
    },
    {
      pillar: 'programming',
      title: 'Review & clean up 1 open bug or backlog ticket',
      category_tag: '#API',
      priority: 'normal',
      reason: 'Small consistent wins keep momentum steady.',
    },
  ],
}

const BODY_KEYWORDS = [
  '#body',
  '#health',
  '#fitness',
  '#workout',
  '#sport',
  '#sleep',
  '#gym',
  'workout',
  'exercise',
  'gym',
  'cardio',
  'run',
  'running',
  'jog',
  'walk',
  'swim',
  'bike',
  'cycling',
  'football',
  'badminton',
  'sport',
  'stretch',
  'yoga',
  'sleep',
  'nap',
  'water',
  'hydrat',
  'pushup',
  'squat',
  'plank',
  'vitamin',
  'doctor',
  'dentist',
  'diet',
  'protein',
  'health',
  'steps',
]

const MINDSET_KEYWORDS = [
  '#mindset',
  '#mental',
  '#journal',
  '#meditat',
  '#read',
  '#study',
  '#calm',
  'mindset',
  'mental',
  'journal',
  'diary',
  'meditat',
  'breath',
  'gratitude',
  'read ',
  'reading',
  'book',
  'study',
  'learn',
  'course',
  'reflect',
  'mindful',
  'therapy',
  'detox',
  'unplug',
  'recharge',
  'calm',
  'relax',
]

const DAILY_LIFE_KEYWORDS = [
  '#dailylife',
  '#daily',
  '#life',
  '#home',
  '#social',
  '#friends',
  '#chore',
  '#errand',
  '#errands',
  '#family',
  '#finance',
  'clean',
  'tidy',
  'wash',
  'laundry',
  'cook',
  'meal',
  'food',
  'grocer',
  'errand',
  'shop',
  'shopping',
  'buy',
  'market',
  'mall',
  'dish',
  'trash',
  'family',
  'mom',
  'dad',
  'parents',
  'friend',
  'friends',
  'hangout',
  'hang out',
  'go out',
  'outing',
  'party',
  'coffee',
  'movie',
  'cinema',
  'date',
  'visit',
  'call ',
  'dinner',
  'lunch',
  'breakfast',
  'bill',
  'budget',
  'bank',
  'pay ',
  'rent',
  'room',
  'house',
  'haircut',
  'trip',
  'travel',
  'chore',
  'organize',
]

const PROGRAMMING_KEYWORDS = [
  'code',
  'coding',
  'program',
  'api',
  'backend',
  'frontend',
  'laravel',
  'vue',
  'react',
  'typescript',
  'javascript',
  'php',
  'python',
  'java',
  'sql',
  'postgres',
  'mysql',
  'docker',
  'deploy',
  'render',
  'vercel',
  'git',
  'bug',
  'debug',
  'endpoint',
  'database',
  'migration',
  'schema',
  'phpunit',
  'vite',
  'shader',
  'webhook',
  'server',
]

const PROGRAMMING_TAGS = [
  '#frontend',
  '#backend',
  '#api',
  '#security',
  '#designops',
  '#assets',
  '#coding',
  '#code',
  '#dev',
  '#tech',
  '#programming',
  '#workspace',
]

export function getMonthIso(date: Date = new Date()): string {
  const y = date.getFullYear()
  const m = String(date.getMonth() + 1).padStart(2, '0')
  return `${y}-${m}`
}

export function shiftMonthIso(monthIso: string, delta: number): string {
  const [yRaw, mRaw] = monthIso.split('-').map(Number)
  const date = new Date(yRaw || new Date().getFullYear(), (mRaw || 1) - 1 + delta, 1)
  return getMonthIso(date)
}

export function formatMonthLabel(monthIso: string): string {
  const [y, m] = monthIso.split('-').map(Number)
  if (!y || !m) return monthIso
  return new Date(y, m - 1, 1).toLocaleDateString('en-US', {
    month: 'long',
    year: 'numeric',
  })
}

export function classifyTaskPillar(task: Pick<Task, 'category_tag' | 'tags' | 'title' | 'description'>): LifePillar {
  const rawTag = (task.category_tag || '').trim().toLowerCase()
  const normalizedTags = [rawTag, ...(task.tags ?? []).map((t) => t.trim().toLowerCase())]

  // 1. Explicit hashtag overrides come first
  if (normalizedTags.some((t) => ['#body', '#health', '#fitness', '#workout', '#sport', '#sleep'].includes(t))) {
    return 'body'
  }
  if (normalizedTags.some((t) => ['#mindset', '#mental', '#meditation', '#journal', '#reading', '#study'].includes(t))) {
    return 'mindset'
  }
  if (normalizedTags.some((t) => ['#dailylife', '#daily', '#life', '#home', '#social', '#friends', '#family', '#errands', '#finance'].includes(t))) {
    return 'daily_life'
  }
  if (normalizedTags.some((t) => ['#coding', '#programming', '#dev', '#api', '#backend', '#security', '#designops', '#assets'].includes(t))) {
    return 'programming'
  }

  // 2. Natural-language detection on title / tags for life activities added with default tag
  const haystack = `${rawTag} ${normalizedTags.join(' ')} ${task.title ?? ''} ${task.description ?? ''}`.toLowerCase()
  if (BODY_KEYWORDS.some((kw) => haystack.includes(kw))) return 'body'
  if (MINDSET_KEYWORDS.some((kw) => haystack.includes(kw))) return 'mindset'
  if (DAILY_LIFE_KEYWORDS.some((kw) => haystack.includes(kw))) return 'daily_life'
  if (PROGRAMMING_KEYWORDS.some((kw) => haystack.includes(kw))) return 'programming'

  if (PROGRAMMING_TAGS.includes(rawTag)) return 'programming'
  return 'daily_life'
}

export interface MonthlyTodoEntry {
  id: number
  code: string
  title: string
  status: Task['status']
  priority: Task['priority']
  category_tag: string
  pillar: LifePillar
  date: string | null
  completed_at: string | null
  isArchivedSnapshotOnly: boolean
  taskRef: Task | null
}

export function resolveTaskMonthDate(task: Task): string | null {
  if (task.completed_at) return task.completed_at.slice(0, 10)
  if (task.due_date) return task.due_date.slice(0, 10)
  if (task.start_date) return task.start_date.slice(0, 10)
  return null
}

export function collectTasksForMonth(
  liveTasks: Task[],
  savedReview: MonthlyReviewRecord | null | undefined,
  monthIso: string,
): MonthlyTodoEntry[] {
  const byId = new Map<number, MonthlyTodoEntry>()

  // Include archived snapshot items first so live tasks override them when still present
  const snapshotItems: MonthlyTodoSnapshotItem[] = savedReview?.recorded_summary?.items ?? []
  for (const snap of snapshotItems) {
    if (snap.date && !snap.date.startsWith(monthIso)) continue
    byId.set(snap.id, {
      id: snap.id,
      code: snap.code,
      title: snap.title,
      status: snap.status,
      priority: snap.priority,
      category_tag: snap.category_tag,
      pillar: snap.pillar ?? classifyTaskPillar({ category_tag: snap.category_tag, tags: [], title: snap.title, description: null }),
      date: snap.date,
      completed_at: snap.completed_at,
      isArchivedSnapshotOnly: true,
      taskRef: null,
    })
  }

  for (const task of liveTasks) {
    const due = task.due_date?.slice(0, 10) ?? null
    const start = task.start_date?.slice(0, 10) ?? null
    const completed = task.completed_at?.slice(0, 10) ?? null

    const inMonth =
      (due?.startsWith(monthIso) ?? false) ||
      (start?.startsWith(monthIso) ?? false) ||
      (completed?.startsWith(monthIso) ?? false)

    if (!inMonth) continue

    const entryDate =
      (completed?.startsWith(monthIso) ? completed : null) ??
      (due?.startsWith(monthIso) ? due : null) ??
      (start?.startsWith(monthIso) ? start : null) ??
      resolveTaskMonthDate(task)

    byId.set(task.id, {
      id: task.id,
      code: task.code,
      title: task.title,
      status: task.status,
      priority: task.priority,
      category_tag: task.category_tag || '#Workspace',
      pillar: classifyTaskPillar(task),
      date: entryDate,
      completed_at: task.completed_at,
      isArchivedSnapshotOnly: false,
      taskRef: task,
    })
  }

  return Array.from(byId.values()).sort((a, b) => {
    const da = a.date ?? ''
    const db = b.date ?? ''
    if (da !== db) return db.localeCompare(da)
    return b.id - a.id
  })
}

export function evaluateMonth(entries: MonthlyTodoEntry[], monthIso: string): MonthEvaluation {
  const [yNum, mNum] = monthIso.split('-').map(Number)
  const year = yNum || new Date().getFullYear()
  const monthIdx = (mNum || 1) - 1
  const daysInMonth = new Date(year, monthIdx + 1, 0).getDate()

  const dayMap = new Map<string, { total: number; completed: number }>()
  for (const item of entries) {
    if (!item.date || !item.date.startsWith(monthIso)) continue
    const bucket = dayMap.get(item.date) ?? { total: 0, completed: 0 }
    bucket.total += 1
    if (item.status === 'done') bucket.completed += 1
    dayMap.set(item.date, bucket)
  }

  const dailyBuckets: DayBucket[] = Array.from({ length: daysInMonth }, (_, i) => {
    const day = i + 1
    const iso = `${monthIso}-${String(day).padStart(2, '0')}`
    const bucket = dayMap.get(iso) ?? { total: 0, completed: 0 }
    return { day, iso, total: bucket.total, completed: bucket.completed }
  })

  const totalCount = entries.length
  const completedCount = entries.filter((e) => e.status === 'done').length
  const pendingCount = totalCount - completedCount
  const completionRate = totalCount > 0 ? Math.round((completedCount / totalCount) * 100) : 0
  const activeDaysCount = dailyBuckets.filter((b) => b.total > 0).length

  const pillars = {} as Record<LifePillar, PillarStats>
  for (const pillar of PILLAR_ORDER) {
    const matching = entries.filter((e) => e.pillar === pillar)
    const pTotal = matching.length
    const pCompleted = matching.filter((e) => e.status === 'done').length
    const pPending = pTotal - pCompleted
    const sharePercent = totalCount > 0 ? Math.round((pTotal / totalCount) * 100) : 0
    const pRate = pTotal > 0 ? Math.round((pCompleted / pTotal) * 100) : 0

    let statusLabel: PillarStats['statusLabel'] = 'Balanced'
    if (pTotal === 0) {
      statusLabel = 'Missing'
    } else if (pillar === 'programming' && sharePercent >= 65 && totalCount >= 4) {
      statusLabel = 'Too Heavy'
    } else if (sharePercent < 15 || pCompleted === 0) {
      statusLabel = 'Low'
    } else if (pRate >= 70 && pCompleted >= 2) {
      statusLabel = 'Strong'
    }

    const autoStars =
      pTotal === 0
        ? 1
        : Math.max(1, Math.min(5, Math.round(1.5 + (pRate / 100) * 2.5 + (pCompleted >= 2 ? 1 : 0))))

    pillars[pillar] = {
      pillar,
      meta: LIFE_PILLARS[pillar],
      total: pTotal,
      completed: pCompleted,
      pending: pPending,
      sharePercent,
      completionRate: pRate,
      autoStars,
      statusLabel,
    }
  }

  // Balance score rewards active engagement across Body, Mindset, Daily Life, and Programming
  let balanceScore = 0
  if (totalCount > 0) {
    const activePillars = PILLAR_ORDER.filter((p) => pillars[p].total > 0).length
    const completedLifePillars = (['body', 'mindset', 'daily_life'] as LifePillar[]).filter(
      (p) => pillars[p].completed > 0,
    ).length
    const programmingShare = pillars.programming.sharePercent
    const dominancePenalty = programmingShare > 55 ? Math.round((programmingShare - 55) * 0.7) : 0
    balanceScore = Math.max(
      10,
      Math.min(100, activePillars * 16 + completedLifePillars * 12 - dominancePenalty),
    )
  }

  const consistencyPct = Math.min(100, Math.round((activeDaysCount / Math.min(daysInMonth, 20)) * 100))
  const overallScore =
    totalCount === 0
      ? 0
      : Math.round(completionRate * 0.5 + consistencyPct * 0.25 + balanceScore * 0.25)

  const grade: MonthEvaluation['grade'] =
    overallScore >= 90
      ? 'S'
      : overallScore >= 78
        ? 'A'
        : overallScore >= 64
          ? 'B'
          : overallScore >= 48
            ? 'C'
            : 'D'

  const suggestedStars =
    totalCount === 0
      ? 0
      : Math.max(1, Math.min(5, Math.round((overallScore / 100) * 4 + 1)))

  const missingLife = (['body', 'mindset', 'daily_life'] as LifePillar[]).filter(
    (p) => pillars[p].total === 0,
  )

  let balanceHeadline = 'Start recording todos across Code, Body, Mindset, and Daily Life.'
  if (totalCount > 0) {
    if (pillars.programming.sharePercent >= 60 && missingLife.length > 0) {
      const missingNames = missingLife.map((p) => LIFE_PILLARS[p].shortLabel).join(' & ')
      balanceHeadline = `Heavy programming focus (${pillars.programming.sharePercent}%) — add ${missingNames} habits so life stays balanced.`
    } else if (missingLife.length === 0 && balanceScore >= 72) {
      balanceHeadline = 'Well-balanced month across Programming, Body, Mindset, and Daily Life!'
    } else if (missingLife.length > 0) {
      balanceHeadline = `Missing ${missingLife.map((p) => LIFE_PILLARS[p].shortLabel).join(', ')} tasks this month.`
    } else {
      balanceHeadline = 'Decent mix — finish open life-balance habits to raise your monthly score.'
    }
  }

  const recommendations = buildRecommendations(pillars, entries)

  return {
    month: monthIso,
    daysInMonth,
    totalCount,
    completedCount,
    pendingCount,
    completionRate,
    activeDaysCount,
    balanceScore,
    overallScore,
    grade,
    suggestedStars,
    balanceHeadline,
    pillars,
    dailyBuckets,
    recommendations,
  }
}

function buildRecommendations(
  pillars: Record<LifePillar, PillarStats>,
  entries: MonthlyTodoEntry[],
): RecommendationItem[] {
  const openTitles = new Set(
    entries.filter((e) => e.status !== 'done').map((e) => e.title.trim().toLowerCase()),
  )
  const makeHabits = (pillar: LifePillar): SuggestedHabit[] =>
    SUGGESTED_HABITS[pillar]
      .filter((h) => !openTitles.has(h.title.toLowerCase()))
      .slice(0, 2)
      .map((h, idx) => ({ ...h, id: `${pillar}-${idx}-${h.title.slice(0, 10)}` }))

  const items: RecommendationItem[] = []
  const lifePillars: LifePillar[] = ['body', 'mindset', 'daily_life']

  // Prioritize Body, Mindset, and Daily Life when Programming dominates or they are empty/low
  const sortedLife = [...lifePillars].sort((a, b) => {
    const scoreA = pillars[a].completed * 2 + pillars[a].total
    const scoreB = pillars[b].completed * 2 + pillars[b].total
    return scoreA - scoreB
  })

  for (const pillar of sortedLife) {
    const stat = pillars[pillar]
    const label = stat.meta.label
    if (stat.total === 0) {
      items.push({
        id: `rec-${pillar}`,
        pillar,
        urgency: 'high',
        headline: `Should do more ${stat.meta.shortLabel} (0 tasks recorded)`,
        explanation:
          pillars.programming.total > 0
            ? `You logged ${pillars.programming.total} Programming task(s) this month, but nothing yet for ${label}. Add at least 1 small habit today.`
            : `No ${label} tasks recorded this month yet. Start with a quick daily win.`,
        habits: makeHabits(pillar),
      })
    } else if (stat.completed === 0 || stat.sharePercent < 15) {
      items.push({
        id: `rec-${pillar}`,
        pillar,
        urgency: 'medium',
        headline: `Boost your ${stat.meta.shortLabel} follow-through`,
        explanation: `Only ${stat.completed} completed out of ${stat.total} in ${label} (${stat.sharePercent}% of month). Give yourself an easy win.`,
        habits: makeHabits(pillar),
      })
    }
  }

  // If all 3 life pillars are strong, give a positive maintain or programming nudge
  if (items.length === 0) {
    if (pillars.programming.total === 0) {
      items.push({
        id: 'rec-programming',
        pillar: 'programming',
        urgency: 'medium',
        headline: 'Log a focused Programming goal too',
        explanation: 'Your daily life habits look great — add a clear coding milestone to round out the month.',
        habits: makeHabits('programming'),
      })
    } else {
      items.push({
        id: 'rec-maintain',
        pillar: 'body',
        urgency: 'maintain',
        headline: 'Great balance! Keep your streak going',
        explanation: 'All 4 areas (Body, Mindset, Daily Life, Programming) are active this month. Pick one bonus habit below to stay consistent.',
        habits: [
          ...makeHabits('body').slice(0, 1),
          ...makeHabits('mindset').slice(0, 1),
        ],
      })
    }
  }

  return items
}

export function buildMonthlyRecordedSummary(
  evaluation: MonthEvaluation,
  entries: MonthlyTodoEntry[],
): MonthlyRecordedSummary {
  const pillarCounts = {} as MonthlyRecordedSummary['pillar_counts']
  for (const p of PILLAR_ORDER) {
    const stat = evaluation.pillars[p]
    pillarCounts[p] = {
      total: stat.total,
      completed: stat.completed,
      share: stat.sharePercent,
    }
  }

  return {
    total_tasks: evaluation.totalCount,
    completed_tasks: evaluation.completedCount,
    pending_tasks: evaluation.pendingCount,
    completion_rate: evaluation.completionRate,
    active_days: evaluation.activeDaysCount,
    balance_score: evaluation.balanceScore,
    score: evaluation.overallScore,
    grade: evaluation.grade,
    pillar_counts: pillarCounts,
    items: entries.slice(0, 150).map((e) => ({
      id: e.id,
      code: e.code,
      title: e.title,
      status: e.status,
      priority: e.priority,
      category_tag: e.category_tag,
      pillar: e.pillar,
      date: e.date,
      completed_at: e.completed_at,
    })),
  }
}
