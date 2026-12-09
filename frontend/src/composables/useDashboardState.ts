import { computed, ref, type Ref } from 'vue'
import axios from 'axios'
import { apiClient, fetchCsrfCookie, setAuthToken, setUnauthorizedHandler } from '@/services/api'
import { resetPoSessionGreeting, triggerPoEvent } from '@/composables/usePoPet'
import {
  buildMonthlyRecordedSummary,
  classifyTaskPillar,
  collectTasksForMonth,
  evaluateMonth,
  getMonthIso,
} from '@/utils/lifeBalance'
import {
  initialActivityLogs,
  initialCategories,
  initialCertificates,
  initialContacts,
  initialEducation,
  initialExperiences,
  initialGoals,
  initialHeatmapSlots,
  initialProfile,
  initialProjects,
  initialScheduleEntries,
  initialScheduleEvent,
  initialSettings,
  initialSkills,
  initialTasks,
} from '@/data/mockDashboard'
import type {
  ActivityRange,
  Category,
  Certificate,
  ContactMessage,
  Education,
  Experience,
  Goal,
  HeatmapSlot,
  MonthlyRecordedSummary,
  MonthlyReviewRecord,
  NavSectionId,
  NoteItem,
  PillarRatings,
  Profile,
  Project,
  QueueFilter,
  ScheduleColor,
  ScheduleEntry,
  ScheduleGroup,
  ScheduleTerm,
  Skill,
  SkillExperienceNote,
  Subtask,
  Task,
  TaskAttachment,
  TaskPriority,
  TaskStatus,
  TelegramBotStatus,
  TodoGroupBy,
  TodoViewMode,
} from '@/types/dashboard'

export function getLocalTodayIso(date: Date = new Date()): string {
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

export const WORKSPACE_TODAY_ISO = getLocalTodayIso()
export const COMPLETED_AUTO_DELETE_MS = 5 * 60 * 1000

const completedCleanupTimers = new Map<number, ReturnType<typeof setTimeout>>()
let completedCleanupIntervalId: ReturnType<typeof setInterval> | null = null

const AUTH_STORAGE_KEY = 'novaportfolio.auth.v1'

function loadInitialAuth(): { authenticated: boolean; email: string; token: string | null } {
  if (typeof window === 'undefined') {
    return { authenticated: false, email: initialProfile.email, token: null }
  }
  try {
    const raw =
      window.localStorage.getItem(AUTH_STORAGE_KEY) ||
      window.sessionStorage.getItem(AUTH_STORAGE_KEY)
    if (!raw) return { authenticated: false, email: initialProfile.email, token: null }
    const parsed = JSON.parse(raw) as { token?: unknown; email?: unknown }
    if (typeof parsed.token === 'string' && parsed.token.length > 0) {
      setAuthToken(parsed.token)
      return {
        authenticated: true,
        email: typeof parsed.email === 'string' && parsed.email ? parsed.email : initialProfile.email,
        token: parsed.token,
      }
    }
  } catch {
    // Ignore storage access errors
  }
  return { authenticated: false, email: initialProfile.email, token: null }
}

function resolveInitialNav(authenticated: boolean): NavSectionId {
  if (typeof window !== 'undefined') {
    const path = window.location.pathname.toLowerCase().replace(/\/+$/, '') || '/'
    const hash = window.location.hash.toLowerCase()
    if (path === '/login' || hash === '#login') {
      return authenticated ? 'dashboard' : 'login'
    }
    if (path === '/admin' || path === '/dashboard' || hash === '#admin' || hash === '#dashboard') {
      return authenticated ? 'dashboard' : 'login'
    }
    if (path === '/portfolio' || hash === '#portfolio') {
      return 'public-portfolio'
    }
  }
  return 'public-portfolio'
}

function syncBrowserUrl(section: NavSectionId): void {
  if (typeof window === 'undefined' || !window.history?.replaceState) return
  const targetPath =
    section === 'public-portfolio'
      ? '/'
      : section === 'login'
        ? '/login'
        : '/admin'
  const currentPath = window.location.pathname.toLowerCase().replace(/\/+$/, '') || '/'
  if (currentPath !== targetPath || window.location.hash) {
    window.history.replaceState(null, '', targetPath)
  }
}

const initialAuth = loadInitialAuth()
const isAuthenticated = ref<boolean>(initialAuth.authenticated)
const authEmail = ref<string>(initialAuth.email)
const pendingRedirectNav = ref<NavSectionId | null>(null)
const backendConnected = ref<boolean>(false)
const backendLatencyMs = ref<number | null>(null)
const authMode = ref<'checking' | 'sanctum' | 'offline'>(
  initialAuth.token?.startsWith('nvp_local_') ? 'offline' : 'checking',
)
let sessionVerificationStarted = false

const activeNav = ref<NavSectionId>(resolveInitialNav(initialAuth.authenticated))
syncBrowserUrl(activeNav.value)
const isDark = ref(true)
const sidebarCollapsed = ref(false)
const mobileMenuOpen = ref(false)
const searchQuery = ref('')
const queueFilter = ref<QueueFilter>('all')
const activityRange = ref<ActivityRange>('weekly')
const todoViewMode = ref<TodoViewMode>('kanban')
const todoGroupBy = ref<TodoGroupBy>('status')
const selectedTaskId = ref<number | null>(301)
const selectedSkillId = ref<number | null>(null)
const activeCalendarDate = ref<string>(WORKSPACE_TODAY_ISO)
const workActivityOverrides = ref<Record<string, HeatmapSlot['level']>>({})

const STORAGE_KEYS = {
  profile: 'novaportfolio.profile.v1',
  projects: 'novaportfolio.projects.v1',
  skills: 'novaportfolio.skills.v1',
  experiences: 'novaportfolio.experiences.v1',
  education: 'novaportfolio.education.v1',
  certificates: 'novaportfolio.certificates.v1',
  contacts: 'novaportfolio.contacts.v1',
  schedules: 'novaportfolio.schedules.v1',
  monthlyReviews: 'novaportfolio.monthly_reviews.v1',
} as const

function loadPersistedData<T>(key: string, fallback: T): T {
  const base = structuredClone(fallback)
  if (typeof window === 'undefined' || !window.localStorage) return base
  try {
    const raw = window.localStorage.getItem(key)
    if (!raw) return base
    const parsed = JSON.parse(raw)
    if (Array.isArray(base)) {
      return Array.isArray(parsed) ? (parsed as T) : base
    }
    if (typeof base === 'object' && base !== null && typeof parsed === 'object' && parsed !== null) {
      return { ...base, ...parsed }
    }
    return base
  } catch {
    return base
  }
}

function persistData(key: string, data: unknown): void {
  if (typeof window === 'undefined' || !window.localStorage) return
  try {
    window.localStorage.setItem(key, JSON.stringify(data))
  } catch {
    // Ignore storage quota errors cleanly in memory-only mode
  }
}

function deriveInitials(fullName: string): string {
  const parts = fullName.trim().split(/\s+/).filter(Boolean)
  if (parts.length === 0) return 'AR'
  if (parts.length === 1) return parts[0]!.slice(0, 2).toUpperCase()
  return `${parts[0]!.charAt(0)}${parts[parts.length - 1]!.charAt(0)}`.toUpperCase()
}

async function encodeImageFile(
  file: File,
  options: { cropSquare?: boolean; maxSize?: number } = {},
): Promise<string> {
  const { cropSquare = true, maxSize = 640 } = options

  if (file.type === 'image/svg+xml' || (file.type === 'image/gif' && file.size <= 350_000)) {
    return await new Promise<string>((resolve, reject) => {
      const reader = new FileReader()
      reader.onload = () => resolve(typeof reader.result === 'string' ? reader.result : '')
      reader.onerror = () => reject(new Error('Failed to read image file'))
      reader.readAsDataURL(file)
    })
  }

  const objectUrl = URL.createObjectURL(file)
  try {
    const img = await new Promise<HTMLImageElement>((resolve, reject) => {
      const el = new Image()
      el.onload = () => resolve(el)
      el.onerror = () => reject(new Error('Invalid image file'))
      el.src = objectUrl
    })

    const naturalW = img.naturalWidth || img.width || maxSize
    const naturalH = img.naturalHeight || img.height || maxSize
    const canvas = document.createElement('canvas')
    const ctx = canvas.getContext('2d')
    if (!ctx) throw new Error('Canvas unavailable')

    if (cropSquare) {
      canvas.width = maxSize
      canvas.height = maxSize
      const minSide = Math.min(naturalW, naturalH)
      const sx = (naturalW - minSide) / 2
      const sy = (naturalH - minSide) / 2
      ctx.drawImage(img, sx, sy, minSide, minSide, 0, 0, maxSize, maxSize)
    } else {
      const scale = Math.min(1, maxSize / Math.max(naturalW, naturalH))
      canvas.width = Math.max(1, Math.round(naturalW * scale))
      canvas.height = Math.max(1, Math.round(naturalH * scale))
      ctx.drawImage(img, 0, 0, canvas.width, canvas.height)
    }

    const mime = file.type === 'image/png' || file.type === 'image/webp' ? 'image/png' : 'image/jpeg'
    return canvas.toDataURL(mime, 0.9)
  } finally {
    URL.revokeObjectURL(objectUrl)
  }
}

function loadInitialProfile(): Profile {
  let loaded = loadPersistedData(STORAGE_KEYS.profile, initialProfile)
  if (typeof window !== 'undefined' && window.localStorage) {
    try {
      let mutated = false
      const seededAvatarKey = 'novaportfolio.avatar_seeded.v1'
      if (!loaded.avatar_url && !window.localStorage.getItem(seededAvatarKey)) {
        window.localStorage.setItem(seededAvatarKey, '1')
        loaded = { ...loaded, avatar_url: initialProfile.avatar_url }
        mutated = true
      }

      const identityKey = 'novaportfolio.identity_phort.v1'
      if (!window.localStorage.getItem(identityKey)) {
        window.localStorage.setItem(identityKey, '1')
        if (
          loaded.full_name === 'Alex Rivera' ||
          loaded.role_title === 'Lead Engineer' ||
          loaded.headline === 'Lead Full-Stack & AI Systems Engineer'
        ) {
          loaded = {
            ...loaded,
            full_name: initialProfile.full_name,
            initials: initialProfile.initials,
            role_title: initialProfile.role_title,
            headline: initialProfile.headline,
            tagline: initialProfile.tagline,
            bio: initialProfile.bio,
            email: initialProfile.email,
            github_url: initialProfile.github_url,
            linkedin_url: initialProfile.linkedin_url,
            twitter_url: initialProfile.twitter_url,
          }
          mutated = true
        }
      }

      const githubKey = 'novaportfolio.github_tongkhaiphort.v1'
      if (!window.localStorage.getItem(githubKey)) {
        window.localStorage.setItem(githubKey, '1')
        if (
          !loaded.github_url ||
          loaded.github_url === 'https://github.com/alexrivera' ||
          loaded.github_url === 'https://github.com/phorttongkhai'
        ) {
          loaded = {
            ...loaded,
            github_url: initialProfile.github_url,
          }
          mutated = true
        }
      }

      const copyV2Key = 'novaportfolio.portfolio_copy_v2'
      if (!window.localStorage.getItem(copyV2Key)) {
        window.localStorage.setItem(copyV2Key, '1')
        if (
          loaded.role_title === 'Full-Stack Developer' ||
          loaded.bio.includes('7+ years of experience') ||
          loaded.full_name === 'Phort Tongkhai'
        ) {
          loaded = {
            ...loaded,
            full_name: initialProfile.full_name,
            initials: initialProfile.initials,
            role_title: initialProfile.role_title,
            headline: initialProfile.headline,
            tagline: initialProfile.tagline,
            bio: initialProfile.bio,
            email: initialProfile.email,
            location: initialProfile.location,
            years_of_experience: initialProfile.years_of_experience,
          }
          mutated = true
        }
        window.localStorage.setItem(STORAGE_KEYS.projects, JSON.stringify(initialProjects))
        window.localStorage.setItem(STORAGE_KEYS.skills, JSON.stringify(initialSkills))
        window.localStorage.setItem(STORAGE_KEYS.experiences, JSON.stringify(initialExperiences))
        window.localStorage.setItem(STORAGE_KEYS.education, JSON.stringify(initialEducation))
        window.localStorage.setItem(STORAGE_KEYS.certificates, JSON.stringify(initialCertificates))
      }

      const copyV3Key = 'novaportfolio.portfolio_copy_v3'
      if (!window.localStorage.getItem(copyV3Key)) {
        window.localStorage.setItem(copyV3Key, '1')
        const rawProjects = window.localStorage.getItem(STORAGE_KEYS.projects)
        if (rawProjects) {
          try {
            const existing = JSON.parse(rawProjects) as Project[]
            if (Array.isArray(existing)) {
              const cleaned = existing.map((p) =>
                p.slug === 'personal-portfolio-task-dashboard' && p.live_url === 'https://novaportfolio.dev'
                  ? { ...p, live_url: null }
                  : p,
              )
              const existingMovie = cleaned.find(
                (p) =>
                  p.live_url === 'https://vue-movie-app-roan.vercel.app/' ||
                  p.slug === 'vue-movie-app',
              )
              const defaultMovie = initialProjects.find((p) => p.slug === 'vue-movie-app')
              const others = cleaned.filter(
                (p) =>
                  p.live_url !== 'https://vue-movie-app-roan.vercel.app/' &&
                  p.slug !== 'vue-movie-app',
              )
              const movieItem = existingMovie ? { ...defaultMovie, ...existingMovie } : defaultMovie
              if (movieItem) {
                window.localStorage.setItem(STORAGE_KEYS.projects, JSON.stringify([movieItem, ...others]))
              }
            }
          } catch {
            // Keep existing local projects on parse failure
          }
        }
      }

      const copyV4Key = 'novaportfolio.portfolio_copy_v4'
      if (!window.localStorage.getItem(copyV4Key)) {
        window.localStorage.setItem(copyV4Key, '1')
        const rawProjects = window.localStorage.getItem(STORAGE_KEYS.projects)
        if (rawProjects) {
          try {
            const existing = JSON.parse(rawProjects) as Project[]
            if (Array.isArray(existing)) {
              const updated = existing.map((p) =>
                p.slug === 'vue-movie-app' && p.title === 'Vue Movie App'
                  ? { ...p, title: 'CinemaGo — Vue Movie App' }
                  : p,
              )
              window.localStorage.setItem(STORAGE_KEYS.projects, JSON.stringify(updated))
            }
          } catch {
            // Keep existing local projects on parse failure
          }
        }
      }

      const copyV5Key = 'novaportfolio.portfolio_copy_v5'
      if (!window.localStorage.getItem(copyV5Key)) {
        window.localStorage.setItem(copyV5Key, '1')
        if (
          loaded.bio.includes('I started with frontend development') ||
          loaded.role_title === 'Web Development Student · Backend Intern at ETEC Center'
        ) {
          loaded = {
            ...loaded,
            role_title: initialProfile.role_title,
            headline: initialProfile.headline,
            tagline: initialProfile.tagline,
            bio: initialProfile.bio,
          }
          mutated = true
        }
      }

      const copyV6Key = 'novaportfolio.portfolio_copy_v6'
      if (!window.localStorage.getItem(copyV6Key)) {
        window.localStorage.setItem(copyV6Key, '1')
        loaded = {
          ...loaded,
          linkedin_url: initialProfile.linkedin_url,
          facebook_url: initialProfile.facebook_url,
          telegram_url: initialProfile.telegram_url,
          twitter_url: null,
        }
        mutated = true
      }

      const copyV7Key = 'novaportfolio.portfolio_copy_v7'
      if (!window.localStorage.getItem(copyV7Key)) {
        window.localStorage.setItem(copyV7Key, '1')
        loaded = {
          ...loaded,
          role_title: initialProfile.role_title,
          headline: initialProfile.headline,
          tagline: initialProfile.tagline,
          bio: initialProfile.bio,
        }
        mutated = true
        window.localStorage.setItem(STORAGE_KEYS.education, JSON.stringify(initialEducation))
      }

      if (mutated) persistData(STORAGE_KEYS.profile, loaded)
    } catch {
      // Ignore storage access errors cleanly
    }
  }
  return loaded
}

if (typeof window !== 'undefined') {
  try {
    const cleanKey = 'novaportfolio.real_api_clean.v1'
    if (!window.localStorage.getItem(cleanKey)) {
      window.localStorage.setItem(cleanKey, '1')
      window.localStorage.removeItem('novaportfolio.contacts.v1')
      window.localStorage.removeItem('novaportfolio.schedules.v1')
    }
  } catch {
    // Ignore storage access errors
  }
}

const profile = ref(loadInitialProfile())
const categories = ref<Category[]>([])
const goals = ref<Goal[]>([])
const tasks = ref<Task[]>([])
const notes = ref<NoteItem[]>([])
const projects = ref(loadPersistedData(STORAGE_KEYS.projects, initialProjects))
const skills = ref<Skill[]>(
  loadPersistedData(STORAGE_KEYS.skills, initialSkills).map((s, idx) => ({
    ...s,
    image_url: s.image_url ?? null,
    experience_notes: Array.isArray(s.experience_notes)
      ? s.experience_notes
      : initialSkills[idx]?.experience_notes ?? [],
    certificate_ids: Array.isArray(s.certificate_ids)
      ? s.certificate_ids
      : initialSkills[idx]?.certificate_ids ?? [],
    experience_ids: Array.isArray(s.experience_ids) ? s.experience_ids : [],
  })),
)
const experiences = ref(loadPersistedData(STORAGE_KEYS.experiences, initialExperiences))
const educationList = ref(loadPersistedData(STORAGE_KEYS.education, initialEducation))
const certificates = ref(loadPersistedData(STORAGE_KEYS.certificates, initialCertificates))
const contacts = ref(loadPersistedData(STORAGE_KEYS.contacts, initialContacts))
const activityLogs = ref(structuredClone(initialActivityLogs))
const settings = ref(structuredClone(initialSettings))
const heatmapSlots = ref(structuredClone(initialHeatmapSlots))
const scheduleEvent = ref(structuredClone(initialScheduleEvent))
const scheduleEntries = ref<ScheduleEntry[]>(
  loadPersistedData(STORAGE_KEYS.schedules, initialScheduleEntries),
)
const scheduleTerms = ref<ScheduleTerm[]>(
  loadPersistedData<ScheduleTerm[]>('novaportfolio.schedule_terms.v1', []),
)
const monthlyReviews = ref<MonthlyReviewRecord[]>(
  loadPersistedData<MonthlyReviewRecord[]>(STORAGE_KEYS.monthlyReviews, []),
)

const createModalMode = ref<'task' | 'project' | null>(null)
const previousTasksSnapshot = ref<Task[]>([])
const toastMessage = ref<string | null>(null)
let toastTimer: ReturnType<typeof setTimeout> | null = null
let toastRemainingMs = 3000
let toastStartedAt = 0
let toastPaused = false
let visibilityListenerAttached = false

function cloneTaskList(list: Task[]): Task[] {
  return JSON.parse(JSON.stringify(list)) as Task[]
}

function scheduleToastClear(delayMs: number): void {
  if (toastTimer) {
    clearTimeout(toastTimer)
    toastTimer = null
  }
  toastStartedAt = Date.now()
  toastRemainingMs = delayMs
  toastTimer = setTimeout(() => {
    toastMessage.value = null
    toastTimer = null
  }, delayMs)
}

function pauseToast(): void {
  if (!toastMessage.value || toastPaused) return
  toastPaused = true
  if (toastTimer) {
    clearTimeout(toastTimer)
    toastTimer = null
    toastRemainingMs = Math.max(400, toastRemainingMs - (Date.now() - toastStartedAt))
  }
}

function resumeToast(): void {
  if (!toastMessage.value || !toastPaused) return
  if (typeof document !== 'undefined' && document.hidden) return
  toastPaused = false
  scheduleToastClear(toastRemainingMs)
}

function dismissToast(): void {
  if (toastTimer) {
    clearTimeout(toastTimer)
    toastTimer = null
  }
  toastPaused = false
  toastMessage.value = null
}

function ensureToastVisibilitySync(): void {
  if (visibilityListenerAttached || typeof document === 'undefined') return
  visibilityListenerAttached = true
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
      pauseToast()
    } else {
      resumeToast()
    }
  })
}

function notify(message: string): void {
  ensureToastVisibilitySync()
  toastMessage.value = message
  toastPaused = false
  if (typeof document !== 'undefined' && document.hidden) {
    toastRemainingMs = 3000
    toastPaused = true
    return
  }
  scheduleToastClear(3000)
}

export function useDashboardState() {
  const sprintGoalPercent = computed(() => {
    const goalSetting = settings.value.find((item) => item.key === 'sprint_goal_percent')
    const parsed = Number(goalSetting?.value ?? 80)
    return Number.isFinite(parsed) && parsed > 0 ? parsed : 80
  })

  const totalTasksCount = computed(() => tasks.value.length)

  const clearedTasksCount = computed(
    () => tasks.value.filter((task) => task.status === 'done').length,
  )

  const pendingTodosCount = computed(
    () => tasks.value.filter((task) => task.status === 'todo').length,
  )

  const inProgressTasks = computed(() =>
    tasks.value.filter((task) => task.status === 'in_progress'),
  )

  const inProgressCount = computed(() => inProgressTasks.value.length)

  const inProgressUrgentCount = computed(
    () => inProgressTasks.value.filter((task) => task.priority === 'urgent').length,
  )

  const inProgressHighCount = computed(
    () => inProgressTasks.value.filter((task) => task.priority === 'high').length,
  )

  const inProgressNormalCount = computed(
    () =>
      inProgressTasks.value.filter(
        (task) => task.priority === 'normal' || task.priority === 'medium' || task.priority === 'low',
      ).length,
  )

  const completionRate = computed(() => {
    if (totalTasksCount.value === 0) return 0
    return Math.round((clearedTasksCount.value / totalTasksCount.value) * 100)
  })

  const sprintAllocatedPercent = computed(() =>
    Math.min(100, Math.max(20, Math.round((totalTasksCount.value / 39) * 100))),
  )

  const overdueTasks = computed(() =>
    tasks.value.filter((task) => task.is_overdue && task.status !== 'done' && task.status !== 'cancelled'),
  )

  const overdueCount = computed(() => overdueTasks.value.length)

  const primaryBlockerCode = computed(() => overdueTasks.value[0]?.code ?? 'ALL-OK')

  const todayQueueTasks = computed(() => {
    const isDefaultToday = activeCalendarDate.value === WORKSPACE_TODAY_ISO
    const base = tasks.value
      .filter((task) =>
        isDefaultToday
          ? task.is_today
          : task.due_date === activeCalendarDate.value || task.start_date === activeCalendarDate.value,
      )
      .sort((a, b) => Number(a.status === 'done') - Number(b.status === 'done'))
    if (queueFilter.value === 'assigned') {
      return base.filter((task) => task.assigned_to_me)
    }
    if (queueFilter.value === 'urgent') {
      return base.filter((task) => task.priority === 'urgent' || task.is_overdue)
    }
    return base
  })

  const todayPendingCount = computed(() => {
    const isDefaultToday = activeCalendarDate.value === WORKSPACE_TODAY_ISO
    return tasks.value.filter((task) => {
      const inDate = isDefaultToday
        ? task.is_today
        : task.due_date === activeCalendarDate.value || task.start_date === activeCalendarDate.value
      return inDate && task.status !== 'done'
    }).length
  })

  const unreadMessagesCount = computed(
    () => contacts.value.filter((contact) => contact.status === 'unread').length,
  )

  const featuredProject = computed(
    () => projects.value.find((project) => project.is_featured) ?? projects.value[0] ?? null,
  )

  function setNav(section: NavSectionId): void {
    if (!isAuthenticated.value && section !== 'public-portfolio' && section !== 'login') {
      pendingRedirectNav.value = section
      activeNav.value = 'login'
      mobileMenuOpen.value = false
      syncBrowserUrl('login')
      return
    }
    activeNav.value = section
    mobileMenuOpen.value = false
    selectedSkillId.value = null
    syncBrowserUrl(section)
  }

  async function checkBackendHealth(): Promise<boolean> {
    const t0 = typeof performance !== 'undefined' ? performance.now() : Date.now()
    try {
      const response = await apiClient.get<{ ok?: boolean }>('/test', { timeout: 25000 })
      const elapsed = Math.max(
        1,
        Math.round((typeof performance !== 'undefined' ? performance.now() : Date.now()) - t0),
      )
      const isHealthy = Boolean(
        response.data && typeof response.data === 'object' && response.data.ok === true,
      )
      backendConnected.value = isHealthy
      backendLatencyMs.value = isHealthy ? elapsed : null
      if (!isAuthenticated.value || authMode.value === 'checking') {
        authMode.value = isHealthy ? 'sanctum' : 'offline'
      }
      return isHealthy
    } catch {
      backendConnected.value = false
      backendLatencyMs.value = null
      if (!isAuthenticated.value) {
        authMode.value = 'offline'
      }
      return false
    }
  }

  function isLiveSanctum(): boolean {
    return isAuthenticated.value && authMode.value === 'sanctum'
  }

  function normalizeApiTask(raw: Omit<Partial<Task>, 'status'> & {
    id: number
    title: string
    status?: string
    category?: { id?: number; name?: string } | null
    subtasks?: Subtask[]
  }): Task {
    const rawStatus = raw.status ?? 'todo'
    const normalizedStatus: TaskStatus =
      rawStatus === 'completed'
        ? 'done'
        : rawStatus === 'pending'
          ? 'todo'
          : (['todo', 'in_progress', 'review', 'done', 'cancelled'].includes(rawStatus)
              ? (rawStatus as TaskStatus)
              : 'todo')

    const dueIso = raw.due_date ? String(raw.due_date).slice(0, 10) : null
    const todayIso = getLocalTodayIso()
    const isToday = dueIso === todayIso
    const isOverdue = Boolean(dueIso && dueIso < todayIso && normalizedStatus !== 'done' && normalizedStatus !== 'cancelled')

    let dueLabel = raw.due_label
    if (!dueLabel) {
      if (normalizedStatus === 'done') {
        dueLabel = 'Completed'
      } else if (dueIso) {
        const parsed = new Date(`${dueIso}T00:00:00`)
        dueLabel = Number.isNaN(parsed.getTime())
          ? dueIso
          : parsed.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })
      } else {
        dueLabel = 'No due date'
      }
    }

    const hashTagFromTags = Array.isArray(raw.tags)
      ? raw.tags.find((tag): tag is string => typeof tag === 'string' && tag.startsWith('#'))
      : undefined

    return {
      id: raw.id,
      code: raw.code ?? `TSK-${raw.id}`,
      category_id: raw.category_id ?? raw.category?.id ?? null,
      category_tag: raw.category_tag ?? hashTagFromTags ?? (raw.category?.name ? `#${raw.category.name}` : ''),
      goal_id: raw.goal_id ?? null,
      project_id: raw.project_id ?? null,
      title: raw.title,
      description: raw.description ?? null,
      status: normalizedStatus,
      priority: raw.priority ?? 'normal',
      start_date: raw.start_date ?? dueIso,
      due_label: dueLabel,
      due_date: dueIso,
      is_overdue: raw.is_overdue ?? isOverdue,
      is_today: raw.is_today ?? isToday,
      assigned_to_me: raw.assigned_to_me ?? true,
      assignee_initials: raw.assignee_initials ?? profile.value.initials,
      assignee_name: raw.assignee_name ?? profile.value.full_name,
      extra_assignees: raw.extra_assignees,
      estimated_minutes: raw.estimated_minutes ?? null,
      tags: Array.isArray(raw.tags) ? raw.tags : [],
      completed_at: raw.completed_at ?? null,
      completion_badge: raw.completion_badge ?? (normalizedStatus === 'done' ? 'Finished' : undefined),
      kanban_order: raw.kanban_order ?? 0,
      subtasks: Array.isArray(raw.subtasks) ? raw.subtasks : [],
      attachments: Array.isArray(raw.attachments) ? raw.attachments : [],
    }
  }

  async function fetchCategoriesFromApi(): Promise<void> {
    if (!isLiveSanctum()) return
    try {
      const res = await apiClient.get<Category[]>('/categories', { timeout: 5000 })
      if (Array.isArray(res.data)) {
        categories.value = res.data
      }
    } catch {
      // Keep current categories when API is unreachable
    }
  }

  async function fetchGoalsFromApi(): Promise<void> {
    if (!isLiveSanctum()) return
    try {
      const res = await apiClient.get<Goal[]>('/goals', { timeout: 5000 })
      if (Array.isArray(res.data)) {
        goals.value = res.data
      }
    } catch {
      // Keep current goals when API is unreachable
    }
  }

  async function fetchTasksFromApi(): Promise<void> {
    if (!isLiveSanctum()) return
    try {
      const res = await apiClient.get<Array<Omit<Partial<Task>, 'status'> & { id: number; title: string; status?: string }>>('/tasks', { timeout: 5000 })
      if (Array.isArray(res.data)) {
        tasks.value = res.data.map(normalizeApiTask)
        if (!tasks.value.some((t) => t.id === selectedTaskId.value)) {
          selectedTaskId.value = tasks.value[0]?.id ?? null
        }
      }
    } catch {
      // Keep current tasks when API is unreachable
    }
  }

  async function fetchNotesFromApi(): Promise<void> {
    if (!isLiveSanctum()) return
    try {
      const res = await apiClient.get<NoteItem[]>('/notes', { timeout: 5000 })
      if (Array.isArray(res.data)) {
        notes.value = res.data
      }
    } catch {
      // Keep local notes when API is unreachable
    }
  }

  async function syncWorkspaceSummary(): Promise<void> {
    if (!isAuthenticated.value || authMode.value === 'offline') return
    try {
      const response = await apiClient.get<{
        ok?: boolean
        user?: { email?: string; name?: string }
        recent_contacts?: ContactMessage[]
      }>('/workspace/summary', { timeout: 5000 })

      if (response.data?.user?.email) {
        authEmail.value = response.data.user.email
      }
      if (Array.isArray(response.data?.recent_contacts)) {
        contacts.value = response.data.recent_contacts
        persistData(STORAGE_KEYS.contacts, contacts.value)
      }
      await Promise.allSettled([
        fetchSchedulesFromApi(),
        fetchCategoriesFromApi(),
        fetchGoalsFromApi(),
        fetchTasksFromApi(),
        fetchNotesFromApi(),
        fetchMonthlyReviewsFromApi(),
      ])
      syncAllCompletedCleanupTimers()
    } catch {
      // Keep local workspace state if summary sync fails
    }
  }

  async function fetchSchedulesFromApi(): Promise<void> {
    if (!isAuthenticated.value || authMode.value === 'offline') return
    try {
      const res = await apiClient.get<ScheduleEntry[]>('/schedules', { timeout: 5000 })
      if (Array.isArray(res.data)) {
        scheduleEntries.value = res.data
        persistData(STORAGE_KEYS.schedules, scheduleEntries.value)
      }
    } catch {
      // Keep current schedule entries if API is unreachable
    }
  }

  async function fetchMonthlyReviewsFromApi(): Promise<void> {
    if (!isAuthenticated.value || authMode.value === 'offline') return
    try {
      const res = await apiClient.get<MonthlyReviewRecord[]>('/monthly-reviews', { timeout: 5000 })
      if (Array.isArray(res.data)) {
        monthlyReviews.value = res.data
        persistData(STORAGE_KEYS.monthlyReviews, monthlyReviews.value)
      }
    } catch {
      // Keep local monthly reviews when API is unavailable
    }
  }

  function saveMonthlyReview(payload: {
    month: string
    overall_rating: number | null
    pillar_ratings: PillarRatings | null
    reflection: string | null
    recorded_summary: MonthlyRecordedSummary | null
  }): void {
    const cleanMonth = payload.month.trim()
    if (!/^\d{4}-(0[1-9]|1[0-2])$/.test(cleanMonth)) return

    const nowIso = new Date().toISOString()
    const nextRecord: MonthlyReviewRecord = {
      month: cleanMonth,
      overall_rating: payload.overall_rating,
      pillar_ratings: payload.pillar_ratings,
      reflection: payload.reflection?.trim() || null,
      recorded_summary: payload.recorded_summary,
      recorded_at: nowIso,
    }

    const idx = monthlyReviews.value.findIndex((r) => r.month === cleanMonth)
    if (idx !== -1) {
      monthlyReviews.value[idx] = { ...monthlyReviews.value[idx], ...nextRecord }
    } else {
      monthlyReviews.value.unshift(nextRecord)
      monthlyReviews.value.sort((a, b) => b.month.localeCompare(a.month))
    }
    persistData(STORAGE_KEYS.monthlyReviews, monthlyReviews.value)
    notify(`Recorded ${cleanMonth} review`)

    if (isLiveSanctum()) {
      void apiClient
        .put<{ data?: MonthlyReviewRecord }>(`/monthly-reviews/${cleanMonth}`, {
          overall_rating: nextRecord.overall_rating,
          pillar_ratings: nextRecord.pillar_ratings,
          reflection: nextRecord.reflection,
          recorded_summary: nextRecord.recorded_summary,
        })
        .then((res) => {
          if (res.data?.data) {
            const targetIdx = monthlyReviews.value.findIndex((r) => r.month === cleanMonth)
            if (targetIdx !== -1) {
              monthlyReviews.value[targetIdx] = res.data.data
              persistData(STORAGE_KEYS.monthlyReviews, monthlyReviews.value)
            }
          }
        })
        .catch(() => {
          triggerPoEvent('error')
        })
    }
  }

  function deleteMonthlyReview(month: string): void {
    monthlyReviews.value = monthlyReviews.value.filter((r) => r.month !== month)
    persistData(STORAGE_KEYS.monthlyReviews, monthlyReviews.value)
    notify(`Removed saved record for ${month}`)
    if (isLiveSanctum()) {
      void apiClient.delete(`/monthly-reviews/${month}`).catch(() => {})
    }
  }

  async function fetchTelegramStatus(): Promise<{ ok: boolean; status?: TelegramBotStatus; error?: string }> {
    if (!isLiveSanctum()) {
      return { ok: false, error: 'Connect to the Laravel API to manage Telegram Bot.' }
    }
    try {
      const res = await apiClient.get<TelegramBotStatus & { ok?: boolean }>('/telegram/status', { timeout: 6000 })
      return { ok: true, status: res.data }
    } catch (error) {
      return { ok: false, error: extractApiError(error, 'Could not fetch Telegram Bot status.') }
    }
  }

  async function generateTelegramLinkToken(): Promise<{
    ok: boolean
    link_token?: string
    link_command?: string
    deep_link?: string | null
    error?: string
  }> {
    if (!isLiveSanctum()) {
      return { ok: false, error: 'Laravel API must be connected to generate a link code.' }
    }
    try {
      const res = await apiClient.post<{
        ok?: boolean
        link_token?: string
        link_command?: string
        deep_link?: string | null
      }>('/telegram/link-token')
      notify('Generated Telegram link code')
      return {
        ok: true,
        link_token: res.data.link_token,
        link_command: res.data.link_command,
        deep_link: res.data.deep_link ?? null,
      }
    } catch (error) {
      triggerPoEvent('error')
      return { ok: false, error: extractApiError(error, 'Failed to generate Telegram link code.') }
    }
  }

  async function updateTelegramPreferences(patch: {
    chat_id?: string | null
    is_active?: boolean
    notify_new_contact?: boolean
    notify_deadlines?: boolean
    notify_daily_summary?: boolean
  }): Promise<{ ok: boolean; error?: string }> {
    if (!isLiveSanctum()) {
      return { ok: false, error: 'Laravel API must be connected.' }
    }
    try {
      await apiClient.put('/telegram/preferences', patch)
      notify('Telegram settings saved')
      return { ok: true }
    } catch (error) {
      triggerPoEvent('error')
      return { ok: false, error: extractApiError(error, 'Failed to save Telegram preferences.') }
    }
  }

  async function sendTelegramTest(): Promise<{ ok: boolean; message?: string; error?: string }> {
    if (!isLiveSanctum()) {
      return { ok: false, error: 'Laravel API must be connected.' }
    }
    try {
      const res = await apiClient.post<{ ok?: boolean; message?: string }>('/telegram/test')
      notify(res.data.message || 'Test ping sent to Telegram')
      return { ok: true, message: res.data.message }
    } catch (error) {
      triggerPoEvent('error')
      return { ok: false, error: extractApiError(error, 'Could not send test message to Telegram.') }
    }
  }

  async function sendTelegramDigest(): Promise<{ ok: boolean; message?: string; error?: string }> {
    if (!isLiveSanctum()) {
      return { ok: false, error: 'Laravel API must be connected.' }
    }
    try {
      const res = await apiClient.post<{ ok?: boolean; message?: string }>('/telegram/digest')
      notify(res.data.message || 'Daily brief sent to Telegram')
      return { ok: true, message: res.data.message }
    } catch (error) {
      triggerPoEvent('error')
      return { ok: false, error: extractApiError(error, 'Could not send digest to Telegram.') }
    }
  }

  async function registerTelegramWebhook(url?: string): Promise<{
    ok: boolean
    webhook_url?: string
    error?: string
  }> {
    if (!isLiveSanctum()) {
      return { ok: false, error: 'Laravel API must be connected.' }
    }
    try {
      const res = await apiClient.post<{ ok?: boolean; webhook_url?: string }>(
        '/telegram/webhook/register',
        url ? { url } : {},
      )
      notify('Registered Telegram webhook')
      return { ok: true, webhook_url: res.data.webhook_url }
    } catch (error) {
      triggerPoEvent('error')
      return { ok: false, error: extractApiError(error, 'Could not register Telegram webhook.') }
    }
  }

  async function disconnectTelegram(): Promise<{ ok: boolean; error?: string }> {
    if (!isLiveSanctum()) {
      return { ok: false, error: 'Laravel API must be connected.' }
    }
    try {
      await apiClient.delete('/telegram/connection')
      notify('Telegram chat disconnected')
      return { ok: true }
    } catch (error) {
      triggerPoEvent('error')
      return { ok: false, error: extractApiError(error, 'Could not disconnect Telegram chat.') }
    }
  }

  function clearCompletedCleanupTimer(taskId: number): void {
    const existing = completedCleanupTimers.get(taskId)
    if (existing !== undefined) {
      clearTimeout(existing)
      completedCleanupTimers.delete(taskId)
    }
  }

  function clearAllCompletedCleanupTimers(): void {
    completedCleanupTimers.forEach((timerId) => clearTimeout(timerId))
    completedCleanupTimers.clear()
  }

  function archiveCompletedTasksToMonthlyRecords(expiredTasks: Task[]): void {
    if (expiredTasks.length === 0) return

    const byMonth = new Map<string, Task[]>()
    for (const task of expiredTasks) {
      const rawDate = task.completed_at ?? task.due_date ?? task.start_date ?? WORKSPACE_TODAY_ISO
      const candidateMonth = rawDate.slice(0, 7)
      const monthIso = /^\d{4}-(0[1-9]|1[0-2])$/.test(candidateMonth) ? candidateMonth : getMonthIso()
      const bucket = byMonth.get(monthIso)
      if (bucket) bucket.push(task)
      else byMonth.set(monthIso, [task])
    }

    const nowIso = new Date().toISOString()
    for (const [monthIso, completedBatch] of byMonth.entries()) {
      const existing = monthlyReviews.value.find((r) => r.month === monthIso) ?? null
      const baseEntries = collectTasksForMonth(tasks.value, existing, monthIso)

      // Force archived items' status to 'done' and ensure every expired task is included in the snapshot
      const byId = new Map(baseEntries.map((entry) => [entry.id, entry]))
      for (const task of completedBatch) {
        const entryDate = (task.completed_at ?? task.due_date ?? task.start_date ?? WORKSPACE_TODAY_ISO).slice(0, 10)
        byId.set(task.id, {
          id: task.id,
          code: task.code,
          title: task.title,
          status: 'done',
          priority: task.priority,
          category_tag: task.category_tag || '#Workspace',
          pillar: classifyTaskPillar(task),
          date: entryDate,
          completed_at: task.completed_at ?? nowIso,
          isArchivedSnapshotOnly: true,
          taskRef: null,
        })
      }

      const mergedEntries = Array.from(byId.values()).sort((a, b) => {
        const da = a.date ?? ''
        const db = b.date ?? ''
        if (da !== db) return db.localeCompare(da)
        return b.id - a.id
      })
      const evaluation = evaluateMonth(mergedEntries, monthIso)
      const summary = buildMonthlyRecordedSummary(evaluation, mergedEntries)

      const updatedRecord: MonthlyReviewRecord = {
        month: monthIso,
        overall_rating: existing?.overall_rating ?? (evaluation.suggestedStars || null),
        pillar_ratings: existing?.pillar_ratings ?? null,
        reflection: existing?.reflection ?? null,
        recorded_summary: summary,
        recorded_at: existing?.recorded_at ?? nowIso,
      }

      const idx = monthlyReviews.value.findIndex((r) => r.month === monthIso)
      if (idx !== -1) {
        monthlyReviews.value[idx] = { ...monthlyReviews.value[idx], ...updatedRecord }
      } else {
        monthlyReviews.value.unshift(updatedRecord)
        monthlyReviews.value.sort((a, b) => b.month.localeCompare(a.month))
      }

      if (isLiveSanctum()) {
        void apiClient
          .put<{ data?: MonthlyReviewRecord }>(`/monthly-reviews/${monthIso}`, {
            overall_rating: updatedRecord.overall_rating,
            pillar_ratings: updatedRecord.pillar_ratings,
            reflection: updatedRecord.reflection,
            recorded_summary: updatedRecord.recorded_summary,
          })
          .catch(() => {})
      }
    }

    persistData(STORAGE_KEYS.monthlyReviews, monthlyReviews.value)
  }

  function pruneExpiredCompletedTasks(nowMs = Date.now()): number {
    const expired = tasks.value.filter((task) => {
      if (task.status !== 'done' || !task.completed_at) return false
      const completedAtMs = Date.parse(task.completed_at)
      return Number.isFinite(completedAtMs) && nowMs - completedAtMs >= COMPLETED_AUTO_DELETE_MS
    })

    if (expired.length === 0) return 0

    // Save completed tasks to 1-Month Review snapshot before deleting them from active lists
    archiveCompletedTasksToMonthlyRecords(expired)

    const expiredIds = new Set(expired.map((t) => t.id))
    tasks.value = tasks.value.filter((t) => !expiredIds.has(t.id))
    expiredIds.forEach((id) => clearCompletedCleanupTimer(id))

    if (selectedTaskId.value !== null && expiredIds.has(selectedTaskId.value)) {
      selectedTaskId.value = tasks.value[0]?.id ?? null
    }

    notify(
      expired.length === 1
        ? `Cleared ${expired[0]!.code} after 5m (recorded in Monthly Review)`
        : `Cleared ${expired.length} completed tasks after 5m (recorded in Monthly Review)`,
    )

    if (isLiveSanctum()) {
      for (const task of expired) {
        void apiClient.delete(`/tasks/${task.id}`).catch(() => {
          // Ignore local-only task IDs
        })
      }
    }

    return expired.length
  }

  function syncCompletedCleanupTimerForTask(task: Task): void {
    clearCompletedCleanupTimer(task.id)
    if (task.status !== 'done' || !task.completed_at) return

    const completedAtMs = Date.parse(task.completed_at)
    if (!Number.isFinite(completedAtMs)) return

    const remainingMs = COMPLETED_AUTO_DELETE_MS - (Date.now() - completedAtMs)
    if (remainingMs <= 0) {
      pruneExpiredCompletedTasks()
      return
    }

    const timerId = setTimeout(() => {
      completedCleanupTimers.delete(task.id)
      pruneExpiredCompletedTasks()
    }, remainingMs + 50)
    completedCleanupTimers.set(task.id, timerId)
  }

  function syncAllCompletedCleanupTimers(): void {
    clearAllCompletedCleanupTimers()
    if (pruneExpiredCompletedTasks() > 0 && tasks.value.length === 0) {
      return
    }
    for (const task of tasks.value) {
      syncCompletedCleanupTimerForTask(task)
    }
  }

  async function verifySanctumSession(): Promise<void> {
    if (!isAuthenticated.value) {
      await checkBackendHealth()
      return
    }
    if (initialAuth.token?.startsWith('nvp_local_')) {
      authMode.value = 'offline'
      await checkBackendHealth()
      return
    }
    const t0 = typeof performance !== 'undefined' ? performance.now() : Date.now()
    try {
      const response = await apiClient.get<{ ok?: boolean; user?: { email?: string } }>(
        '/sanctum-test',
        { timeout: 4500 },
      )
      backendConnected.value = true
      backendLatencyMs.value = Math.max(
        1,
        Math.round((typeof performance !== 'undefined' ? performance.now() : Date.now()) - t0),
      )
      authMode.value = 'sanctum'
      if (response.data?.user?.email) {
        authEmail.value = response.data.user.email
      }
      await syncWorkspaceSummary()
    } catch (error) {
      if (axios.isAxiosError(error) && error.response?.status === 401) {
        logout('Session expired. Please sign in again.')
        return
      }
      backendConnected.value = false
      backendLatencyMs.value = null
      authMode.value = 'offline'
    }
  }

  if (!sessionVerificationStarted && typeof window !== 'undefined') {
    sessionVerificationStarted = true
    setUnauthorizedHandler(() => {
      if (isAuthenticated.value && authMode.value === 'sanctum') {
        logout('Sanctum session expired. Please sign in again.')
      }
    })
    window.addEventListener('popstate', () => {
      activeNav.value = resolveInitialNav(isAuthenticated.value)
    })
    window.addEventListener('hashchange', () => {
      activeNav.value = resolveInitialNav(isAuthenticated.value)
    })
    if (!completedCleanupIntervalId) {
      completedCleanupIntervalId = setInterval(() => {
        if (isAuthenticated.value) {
          pruneExpiredCompletedTasks()
        }
      }, 15_000)
    }
    void verifySanctumSession()
  }

  async function login(payload: {
    email: string
    password: string
    remember?: boolean
  }): Promise<{ ok: boolean; error?: string }> {
    const email = payload.email.trim().toLowerCase()
    const password = payload.password

    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      return { ok: false, error: 'Please enter a valid email address.' }
    }
    if (!password || password.length < 6) {
      return { ok: false, error: 'Password must be at least 6 characters.' }
    }

    let sessionToken = ''
    let resolvedEmail = email
    let authSource = 'Laravel Sanctum'
    const t0 = typeof performance !== 'undefined' ? performance.now() : Date.now()

    try {
      await fetchCsrfCookie().catch(() => {
        // Bearer token login proceeds even if CSRF preflight is skipped
      })

      const response = await apiClient.post<{
        token?: string
        user?: { email?: string }
      }>('/login', {
        email,
        password,
        remember: payload.remember !== false,
        device_name: 'novaportfolio-web',
      })

      if (!response.data?.token && !response.data?.user) {
        return { ok: false, error: 'Authentication response was incomplete.' }
      }

      sessionToken = response.data.token || `cookie_${Date.now().toString(36)}`
      resolvedEmail = response.data.user?.email || email
      backendConnected.value = true
      backendLatencyMs.value = Math.max(
        1,
        Math.round((typeof performance !== 'undefined' ? performance.now() : Date.now()) - t0),
      )
      authMode.value = 'sanctum'
    } catch (error) {
      if (axios.isAxiosError(error) && error.response) {
        const status = error.response.status
        const rawData = error.response.data
        const data =
          rawData && typeof rawData === 'object'
            ? (rawData as {
                message?: string
                errors?: { email?: string[]; password?: string[] }
              })
            : undefined

        if (status < 500) {
          backendConnected.value = true
          const msg =
            data?.errors?.email?.[0] ||
            data?.errors?.password?.[0] ||
            data?.message ||
            'Invalid workspace email or passphrase.'
          return { ok: false, error: msg }
        }

        // Vite dev proxy returns HTTP 500/502 with non-JSON body when Laravel :8000 is down
        if (data?.message) {
          backendConnected.value = false
          backendLatencyMs.value = null
          return { ok: false, error: data.message }
        }
      }

      // Network / proxy unreachable when Laravel API server is not running
      backendConnected.value = false
      backendLatencyMs.value = null
      authMode.value = 'offline'

      const allowedOfflineEmails = new Set([
        'admin@example.com',
        initialProfile.email.toLowerCase(),
        profile.value.email.toLowerCase(),
      ])
      if (!allowedOfflineEmails.has(email) || password !== 'admin@123') {
        const targetBase = String(apiClient.defaults.baseURL || '')
        const isLocalTarget =
          targetBase.startsWith('/api') ||
          targetBase.includes('127.0.0.1') ||
          targetBase.includes('localhost')
        return {
          ok: false,
          error: isLocalTarget
            ? 'Laravel API server is offline (port 8000). Run php artisan serve in backend.'
            : 'Unable to reach the backend API (Render Free server may be waking up — wait ~30s and retry).',
        }
      }
      sessionToken = `nvp_local_${Date.now().toString(36)}`
      authSource = 'Offline fallback'
    }

    const sessionRecord = JSON.stringify({ token: sessionToken, email: resolvedEmail })
    setAuthToken(sessionToken.startsWith('cookie_') || sessionToken.startsWith('nvp_local_') ? null : sessionToken)

    if (typeof window !== 'undefined') {
      try {
        window.localStorage.removeItem(AUTH_STORAGE_KEY)
        window.sessionStorage.removeItem(AUTH_STORAGE_KEY)
        const targetStorage = payload.remember !== false ? window.localStorage : window.sessionStorage
        targetStorage.setItem(AUTH_STORAGE_KEY, sessionRecord)
      } catch {
        // Ignore storage quota errors
      }
    }

    authEmail.value = resolvedEmail
    isAuthenticated.value = true
    const nextSection = pendingRedirectNav.value ?? 'dashboard'
    pendingRedirectNav.value = null
    activeNav.value = nextSection
    syncBrowserUrl(nextSection)

    activityLogs.value.unshift({
      id: Date.now(),
      log_name: 'auth',
      action: 'created',
      title: `Authenticated (${authSource})`,
      subtitle: resolvedEmail,
      created_label: 'Just now',
    })

    if (authMode.value === 'sanctum') {
      void syncWorkspaceSummary()
    }

    const firstName = profile.value.full_name.split(' ')[0] || 'Admin'
    notify(`Welcome back, ${firstName}`)
    return { ok: true }
  }

  function extractApiError(error: unknown, fallback: string): string {
    if (axios.isAxiosError(error) && error.response) {
      const data = error.response.data as {
        message?: string
        errors?: Record<string, string[]>
      } | undefined
      const firstFieldErrors = data?.errors ? Object.values(data.errors)[0] : undefined
      return firstFieldErrors?.[0] || data?.message || fallback
    }
    return fallback
  }

  async function updateAccountCredentials(payload: {
    name?: string
    email: string
    current_password: string
    new_password?: string
    new_password_confirmation?: string
  }): Promise<{ ok: boolean; message?: string; error?: string }> {
    const email = payload.email.trim().toLowerCase()
    if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      return { ok: false, error: 'Enter a valid email address.' }
    }
    if (!payload.current_password) {
      return { ok: false, error: 'Current passphrase is required.' }
    }
    if (payload.new_password && payload.new_password.length < 6) {
      return { ok: false, error: 'New passphrase must be at least 6 characters.' }
    }
    if (payload.new_password && payload.new_password !== payload.new_password_confirmation) {
      return { ok: false, error: 'New passphrase confirmation does not match.' }
    }

    try {
      const response = await apiClient.put<{
        ok?: boolean
        message?: string
        user?: { name?: string; email?: string }
      }>('/account/credentials', {
        name: payload.name?.trim() || undefined,
        email,
        current_password: payload.current_password,
        new_password: payload.new_password || null,
        new_password_confirmation: payload.new_password_confirmation || null,
      })

      const nextEmail = response.data?.user?.email || email
      authEmail.value = nextEmail

      if (typeof window !== 'undefined') {
        try {
          for (const store of [window.localStorage, window.sessionStorage]) {
            const existingRaw = store.getItem(AUTH_STORAGE_KEY)
            if (existingRaw) {
              const existing = JSON.parse(existingRaw) as { token?: string }
              store.setItem(
                AUTH_STORAGE_KEY,
                JSON.stringify({ token: existing.token ?? '', email: nextEmail }),
              )
            }
          }
        } catch {
          // Ignore storage update errors
        }
      }

      notify('Account credentials updated')
      return {
        ok: true,
        message: response.data?.message || 'Account credentials updated successfully.',
      }
    } catch (error) {
      if (axios.isAxiosError(error) && error.response) {
        triggerPoEvent('error')
        return {
          ok: false,
          error: extractApiError(error, 'Failed to update account credentials.'),
        }
      }
      triggerPoEvent('error')
      return {
        ok: false,
        error: 'Laravel API server is offline. Start php artisan serve to update credentials.',
      }
    }
  }

  function logout(toastText = 'Signed out of workspace'): void {
    const wasAuthenticated = isAuthenticated.value
    const authHeader = apiClient.defaults.headers.common.Authorization
    if (typeof authHeader === 'string' && authHeader && authMode.value === 'sanctum') {
      void apiClient
        .post('/logout', undefined, {
          headers: { Authorization: authHeader },
        })
        .catch(() => {
          // Ignore network/token errors when revoking on backend
        })
    }
    setAuthToken(null)
    if (typeof window !== 'undefined') {
      try {
        window.localStorage.removeItem(AUTH_STORAGE_KEY)
        window.sessionStorage.removeItem(AUTH_STORAGE_KEY)
        window.localStorage.removeItem(STORAGE_KEYS.contacts)
        window.localStorage.removeItem(STORAGE_KEYS.schedules)
        window.localStorage.removeItem(STORAGE_KEYS.monthlyReviews)
      } catch {
        // Ignore storage access errors
      }
    }
    categories.value = []
    goals.value = []
    clearAllCompletedCleanupTimers()
    tasks.value = []
    notes.value = []
    contacts.value = []
    scheduleEntries.value = []
    monthlyReviews.value = []
    activityLogs.value = []
    isAuthenticated.value = false
    pendingRedirectNav.value = null
    activeNav.value = 'login'
    mobileMenuOpen.value = false
    syncBrowserUrl('login')
    notify(toastText)
    if (wasAuthenticated) {
      resetPoSessionGreeting()
      triggerPoEvent('session_end')
    }
  }

  function toggleTheme(): void {
    isDark.value = !isDark.value
    document.documentElement.setAttribute('data-theme', isDark.value ? 'dark' : 'light')
  }

  function toggleTaskDone(taskId: number): void {
    const task = tasks.value.find((item) => item.id === taskId)
    if (!task) return

    const wasDone = task.status === 'done'
    task.status = wasDone ? 'in_progress' : 'done'
    task.completed_at = wasDone ? null : new Date().toISOString()

    if (!wasDone) {
      task.due_label = 'Completed just now'
      activityLogs.value.unshift({
        id: Date.now(),
        log_name: 'tasks',
        action: 'completed',
        title: `Task marked completed: ${task.title}`,
        subtitle: 'Just now',
        created_label: 'Just now',
      })
      notify(`Completed ${task.code}`)
      triggerPoEvent('task_completed')
    } else {
      task.due_label = task.is_overdue ? 'Due 2h ago' : 'Due Today'
      triggerPoEvent('task_started')
    }
    syncCompletedCleanupTimerForTask(task)

    if (isLiveSanctum()) {
      void apiClient.patch(`/tasks/${taskId}/toggle`).catch(() => {
        // Ignore when toggling local-only task ID
      })
    }
  }

  function toggleSubtask(taskId: number, subtaskId: number): void {
    const task = tasks.value.find((item) => item.id === taskId)
    const subtask = task?.subtasks.find((item) => item.id === subtaskId)
    if (!subtask) return
    subtask.is_completed = !subtask.is_completed
    subtask.completed_at = subtask.is_completed ? new Date().toISOString() : null

    if (isLiveSanctum()) {
      void apiClient.patch(`/subtasks/${subtaskId}/toggle`).catch(() => {
        // Ignore when toggling local-only subtask ID
      })
    }
  }

  const selectedTask = computed(
    () => tasks.value.find((task) => task.id === selectedTaskId.value) ?? null,
  )

  function selectTask(taskId: number | null): void {
    selectedTaskId.value = taskId
  }

  function setActiveCalendarDate(iso: string | null): void {
    activeCalendarDate.value = iso || WORKSPACE_TODAY_ISO
  }

  function toggleWorkActivitySlot(
    iso: string,
    hourIndex: number,
    currentLevel: HeatmapSlot['level'],
  ): void {
    const order: HeatmapSlot['level'][] = ['empty', 'mid', 'high', 'blush']
    const nextLevel = order[(order.indexOf(currentLevel) + 1) % order.length] ?? 'empty'
    workActivityOverrides.value[`${iso}-${hourIndex}`] = nextLevel
  }

  function normalizeCategoryTagInput(raw: string): string {
    const trimmed = raw.trim()
    if (!trimmed) return ''
    return trimmed.startsWith('#') ? trimmed : `#${trimmed}`
  }

  function buildTagsWithCategory(existingTags: string[] | undefined, nextCategory: string): string[] {
    const preserved = (existingTags ?? []).filter((tag) => !tag.trim().startsWith('#'))
    return nextCategory ? [nextCategory, ...preserved] : preserved
  }

  function updateTask(taskId: number, patch: Partial<Task>): void {
    const task = tasks.value.find((item) => item.id === taskId)
    if (!task) return

    const previousStatus = task.status
    const hasCategoryPatch = patch.category_tag !== undefined
    const nextCategoryTag = hasCategoryPatch
      ? normalizeCategoryTagInput(patch.category_tag ?? '')
      : task.category_tag
    const nextTags = hasCategoryPatch
      ? buildTagsWithCategory(patch.tags ?? task.tags, nextCategoryTag)
      : patch.tags
    const nextCategoryId =
      patch.category_id !== undefined
        ? patch.category_id
        : hasCategoryPatch && !nextCategoryTag
          ? null
          : undefined

    Object.assign(task, patch)
    if (hasCategoryPatch) {
      task.category_tag = nextCategoryTag
      task.tags = nextTags ?? []
      if (nextCategoryId === null) {
        task.category_id = null
      }
    }
    if (patch.status === 'done' && !task.completed_at) {
      task.completed_at = new Date().toISOString()
      task.due_label = 'Completed today'
      task.completion_badge = task.completion_badge ?? 'Finished'
    } else if (patch.status && patch.status !== 'done') {
      task.completed_at = null
    }
    if (patch.due_date) {
      activeCalendarDate.value = patch.due_date
    } else if (patch.start_date) {
      activeCalendarDate.value = patch.start_date
    }
    notify(`Saved ${task.code}`)

    if (patch.status && patch.status !== previousStatus) {
      if (patch.status === 'done') {
        triggerPoEvent('task_completed')
      } else if (patch.status === 'in_progress') {
        triggerPoEvent('task_started')
      }
    }
    syncCompletedCleanupTimerForTask(task)

    if (isLiveSanctum()) {
      void apiClient
        .patch(`/tasks/${taskId}`, {
          title: patch.title,
          description: patch.description,
          status: patch.status,
          priority: patch.priority,
          category_id: nextCategoryId,
          goal_id: patch.goal_id,
          project_id: patch.project_id,
          due_date: patch.due_date,
          estimated_minutes: patch.estimated_minutes,
          tags: nextTags,
        })
        .catch((err) => {
          if (axios.isAxiosError(err) && err.response && (err.response.status === 422 || err.response.status >= 500)) {
            triggerPoEvent('error')
          }
        })
    }
  }

  function moveTaskStatus(taskId: number, status: TaskStatus): void {
    const task = tasks.value.find((item) => item.id === taskId)
    if (!task || task.status === status) return

    task.status = status
    if (status === 'done') {
      task.completed_at = new Date().toISOString()
      task.due_label = 'Completed today'
      task.completion_badge = task.completion_badge ?? 'Finished'
    } else {
      task.completed_at = null
    }
    notify(`Moved ${task.code} to ${status === 'todo' ? 'To Do' : status === 'in_progress' ? 'In Progress' : 'Completed'}`)

    if (status === 'done') {
      triggerPoEvent('task_completed')
    } else if (status === 'in_progress') {
      triggerPoEvent('task_started')
    }
    syncCompletedCleanupTimerForTask(task)

    if (isLiveSanctum()) {
      void apiClient.patch(`/tasks/${taskId}`, { status }).catch(() => {
        // Keep local state when task ID is local-only
      })
    }
  }

  function addSubtask(taskId: number, title: string): void {
    const task = tasks.value.find((item) => item.id === taskId)
    const trimmed = title.trim()
    if (!task || !trimmed) return

    const tempId = Date.now()
    const sortOrder = task.subtasks.length + 1
    const newSubtask: Subtask = {
      id: tempId,
      task_id: taskId,
      title: trimmed,
      is_completed: false,
      completed_at: null,
      sort_order: sortOrder,
    }
    task.subtasks.push(newSubtask)

    if (isLiveSanctum()) {
      void apiClient
        .post<{ data?: Subtask }>(`/tasks/${taskId}/subtasks`, {
          title: trimmed,
          sort_order: sortOrder,
        })
        .then((res) => {
          if (res.data?.data) {
            const target = task.subtasks.find((s) => s.id === tempId)
            if (target) Object.assign(target, res.data.data)
          }
        })
        .catch(() => {
          // Keep local subtask when task ID is local-only
        })
    }
  }

  function deleteSubtask(taskId: number, subtaskId: number): void {
    const task = tasks.value.find((item) => item.id === taskId)
    if (!task) return
    task.subtasks = task.subtasks.filter((s) => s.id !== subtaskId)

    if (isLiveSanctum()) {
      void apiClient.delete(`/subtasks/${subtaskId}`).catch(() => {
        // Ignore when deleting local-only subtask ID
      })
    }
  }

  async function uploadTaskAttachments(taskId: number, files: File[]): Promise<{ ok: boolean; error?: string }> {
    const task = tasks.value.find((item) => item.id === taskId)
    if (!task || files.length === 0) return { ok: false, error: 'No files selected' }

    if (!isLiveSanctum() || taskId > 1_000_000_000_000) {
      const localItems: TaskAttachment[] = files.map((file, idx) => ({
        id: Date.now() + idx + 1,
        task_id: taskId,
        original_name: file.name,
        mime_type: file.type || null,
        size_bytes: file.size,
        source: 'web',
        download_url: '',
        local_blob_url: typeof URL !== 'undefined' ? URL.createObjectURL(file) : undefined,
        created_at: new Date().toISOString(),
      }))
      task.attachments = [...localItems, ...(task.attachments ?? [])]
      notify(files.length === 1 ? `Attached ${files[0]!.name}` : `Attached ${files.length} files`)
      return { ok: true }
    }

    try {
      const formData = new FormData()
      files.forEach((file) => formData.append('files[]', file))
      const res = await apiClient.post<{ data?: TaskAttachment[] }>(`/tasks/${taskId}/attachments`, formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
      })
      const created = Array.isArray(res.data?.data) ? res.data.data : []
      task.attachments = [...created, ...(task.attachments ?? [])]
      notify(files.length === 1 ? `Attached ${files[0]!.name}` : `Attached ${files.length} files`)
      return { ok: true }
    } catch (error) {
      const msg = extractApiError(error, 'Failed to attach document')
      notify(msg)
      return { ok: false, error: msg }
    }
  }

  async function downloadTaskAttachment(attachment: TaskAttachment): Promise<void> {
    if (attachment.local_blob_url) {
      const link = document.createElement('a')
      link.href = attachment.local_blob_url
      link.download = attachment.original_name
      link.target = '_blank'
      link.rel = 'noopener'
      document.body.appendChild(link)
      link.click()
      link.remove()
      return
    }

    if (!isLiveSanctum()) return

    try {
      const res = await apiClient.get<Blob>(`/attachments/${attachment.id}`, {
        responseType: 'blob',
      })
      const blobUrl = URL.createObjectURL(res.data)
      const link = document.createElement('a')
      link.href = blobUrl
      link.download = attachment.original_name
      document.body.appendChild(link)
      link.click()
      link.remove()
      setTimeout(() => URL.revokeObjectURL(blobUrl), 10_000)
    } catch (error) {
      notify(extractApiError(error, 'Could not download attachment'))
    }
  }

  function deleteTaskAttachment(taskId: number, attachmentId: number): void {
    const task = tasks.value.find((item) => item.id === taskId)
    if (!task) return

    const existing = (task.attachments ?? []).find((a) => a.id === attachmentId)
    if (existing?.local_blob_url && typeof URL !== 'undefined') {
      URL.revokeObjectURL(existing.local_blob_url)
    }
    task.attachments = (task.attachments ?? []).filter((a) => a.id !== attachmentId)
    notify('Removed attachment')

    if (isLiveSanctum() && attachmentId < 1_000_000_000_000) {
      void apiClient.delete(`/attachments/${attachmentId}`).catch(() => {})
    }
  }

  function deleteTask(taskId: number): void {
    const target = tasks.value.find((item) => item.id === taskId)
    if (!target) return

    previousTasksSnapshot.value = cloneTaskList(tasks.value)
    clearCompletedCleanupTimer(taskId)
    tasks.value = tasks.value.filter((item) => item.id !== taskId)
    if (selectedTaskId.value === taskId) {
      selectedTaskId.value = tasks.value[0]?.id ?? null
    }
    activityLogs.value.unshift({
      id: Date.now(),
      log_name: 'tasks',
      action: 'completed',
      title: `Cleared task ${target.code}: ${target.title}`,
      subtitle: 'Just now',
      created_label: 'Just now',
    })
    notify(`Cleared ${target.code}`)

    if (isLiveSanctum()) {
      void apiClient.delete(`/tasks/${taskId}`).catch(() => {
        // Ignore when deleting local-only task ID
      })
    }
  }

  function clearTasksByStatus(status: TaskStatus): void {
    const count = tasks.value.filter((t) => t.status === status).length
    if (count === 0) return

    previousTasksSnapshot.value = cloneTaskList(tasks.value)
    tasks.value = tasks.value.filter((t) => t.status !== status)
    syncAllCompletedCleanupTimers()
    if (!tasks.value.some((t) => t.id === selectedTaskId.value)) {
      selectedTaskId.value = tasks.value[0]?.id ?? null
    }
    notify(`Cleared ${count} ${status === 'done' ? 'completed' : status === 'in_progress' ? 'in-progress' : 'to-do'} tasks`)
  }

  function clearAllTasks(): void {
    if (tasks.value.length === 0) return
    const total = tasks.value.length
    previousTasksSnapshot.value = cloneTaskList(tasks.value)
    clearAllCompletedCleanupTimers()
    tasks.value = []
    selectedTaskId.value = null
    notify(`Cleared all ${total} tasks`)
  }

  function clearAllTaskCategories(): void {
    const affected = tasks.value.filter(
      (task) =>
        Boolean(task.category_tag) ||
        task.category_id !== null ||
        (task.tags ?? []).some((tag) => tag.trim().startsWith('#')),
    )
    if (affected.length === 0) return

    for (const task of affected) {
      const cleanedTags = buildTagsWithCategory(task.tags, '')
      task.category_tag = ''
      task.category_id = null
      task.tags = cleanedTags

      if (isLiveSanctum()) {
        void apiClient
          .patch(`/tasks/${task.id}`, {
            category_id: null,
            tags: cleanedTags,
          })
          .catch(() => {
            // Keep local cleared state when offline or task ID is local-only
          })
      }
    }

    notify(`Cleared categories from ${affected.length} ${affected.length === 1 ? 'task' : 'tasks'}`)
  }

  function restoreTasks(): void {
    if (previousTasksSnapshot.value.length > 0) {
      tasks.value = cloneTaskList(previousTasksSnapshot.value)
      previousTasksSnapshot.value = []
    } else {
      tasks.value = cloneTaskList(initialTasks)
    }
    selectedTaskId.value = tasks.value[0]?.id ?? null
    syncAllCompletedCleanupTimers()
    notify('Restored tasks')
  }

  const canUndoTaskClear = computed(() => previousTasksSnapshot.value.length > 0)

  function rescheduleTask(taskId: number, dateStr: string): void {
    const task = tasks.value.find((item) => item.id === taskId)
    if (!task) return
    task.due_date = dateStr
    activeCalendarDate.value = dateStr
    const parsed = new Date(`${dateStr}T00:00:00`)
    if (!Number.isNaN(parsed.getTime())) {
      task.due_label = parsed.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })
    }
    notify(`Rescheduled ${task.code} to ${task.due_label}`)

    if (isLiveSanctum()) {
      void apiClient.patch(`/tasks/${taskId}`, { due_date: dateStr }).catch(() => {
        // Keep local reschedule when task ID is local-only
      })
    }
  }

  function addScheduleEntry(payload: {
    title: string
    subtitle?: string | null
    schedule_group?: ScheduleGroup
    day_of_week?: number | null
    days_of_week?: number[]
    start_time: string
    end_time: string
    location?: string | null
    instructor?: string | null
    category?: string | null
    color?: ScheduleColor
    spans_all_days?: boolean
    specific_date?: string | null
    notes?: string | null
    is_active?: boolean
  }): ScheduleEntry[] {
    const title = payload.title.trim()
    if (!title) return []

    const spansAll = Boolean(payload.spans_all_days)
    const targetDays =
      spansAll
        ? [null]
        : Array.isArray(payload.days_of_week) && payload.days_of_week.length > 0
          ? payload.days_of_week
          : [payload.day_of_week ?? 1]

    const baseId = Date.now()
    const created: ScheduleEntry[] = targetDays.map((day, index) => ({
      id: baseId + index,
      title,
      subtitle: payload.subtitle?.trim() || payload.location?.trim() || null,
      schedule_group: payload.schedule_group ?? 'school',
      day_of_week: spansAll ? null : day,
      start_time: payload.start_time,
      end_time: payload.end_time,
      location: payload.location?.trim() || null,
      instructor: payload.instructor?.trim() || null,
      category: payload.category?.trim() || null,
      color: payload.color ?? 'blue',
      spans_all_days: spansAll,
      specific_date: payload.specific_date || null,
      notes: payload.notes?.trim() || null,
      is_active: payload.is_active !== false,
      sort_order: scheduleEntries.value.length + index + 1,
    }))

    scheduleEntries.value.push(...created)
    persistData(STORAGE_KEYS.schedules, scheduleEntries.value)
    notify(created.length > 1 ? `Added "${title}" across ${created.length} days` : `Added "${title}" to schedule`)

    if (isAuthenticated.value && authMode.value === 'sanctum') {
      void apiClient
        .post<{ data?: ScheduleEntry; items?: ScheduleEntry[] }>('/schedules', {
          ...payload,
          title,
          subtitle: payload.subtitle?.trim() || payload.location?.trim() || null,
          day_of_week: spansAll ? null : targetDays[0],
          days_of_week: !spansAll && targetDays.length > 1 ? targetDays : undefined,
        })
        .then((res) => {
          const serverItems = Array.isArray(res.data?.items)
            ? res.data.items
            : res.data?.data
              ? [res.data.data]
              : []
          if (serverItems.length > 0) {
            created.forEach((localItem, idx) => {
              const serverMatch = serverItems[idx]
              if (serverMatch) {
                const target = scheduleEntries.value.find((e) => e.id === localItem.id)
                if (target) Object.assign(target, serverMatch)
              }
            })
            persistData(STORAGE_KEYS.schedules, scheduleEntries.value)
          }
        })
        .catch(() => {
          // Keep local entry when API is unavailable
        })
    }

    return created
  }

  function updateScheduleEntry(id: number, patch: Partial<ScheduleEntry>, message = 'Schedule updated'): void {
    const idx = scheduleEntries.value.findIndex((item) => item.id === id)
    if (idx === -1) return
    const nextSpans = patch.spans_all_days ?? scheduleEntries.value[idx]!.spans_all_days
    const nextPatch: Partial<ScheduleEntry> = {
      ...patch,
      day_of_week: nextSpans
        ? null
        : patch.day_of_week !== undefined
          ? patch.day_of_week
          : scheduleEntries.value[idx]!.day_of_week,
    }
    scheduleEntries.value[idx] = { ...scheduleEntries.value[idx]!, ...nextPatch }
    persistData(STORAGE_KEYS.schedules, scheduleEntries.value)
    if (message) notify(message)

    if (isAuthenticated.value && authMode.value === 'sanctum') {
      void apiClient.patch(`/schedules/${id}`, nextPatch).catch(() => {
        // Ignore when updating seeded local-only ID
      })
    }
  }

  function deleteScheduleEntry(id: number): void {
    const target = scheduleEntries.value.find((item) => item.id === id)
    scheduleEntries.value = scheduleEntries.value.filter((item) => item.id !== id)
    persistData(STORAGE_KEYS.schedules, scheduleEntries.value)
    notify(target ? `Removed "${target.title}"` : 'Schedule item removed')

    if (isAuthenticated.value && authMode.value === 'sanctum') {
      void apiClient.delete(`/schedules/${id}`).catch(() => {
        // Ignore when deleting local-only ID
      })
    }
  }

  function createScheduleTerm(payload: {
    name: string
    date_from: string
    date_end: string
    time_from: string
    time_end: string
  }): ScheduleTerm | null {
    const cleanName = payload.name.trim().toUpperCase()
    if (!cleanName) return null
    const existing = scheduleTerms.value.find((t) => t.name.toUpperCase() === cleanName)
    if (existing) {
      Object.assign(existing, {
        date_from: payload.date_from,
        date_end: payload.date_end,
        time_from: payload.time_from,
        time_end: payload.time_end,
      })
      persistData('novaportfolio.schedule_terms.v1', scheduleTerms.value)
      notify(`Updated term "${cleanName}"`)
      return existing
    }
    const created: ScheduleTerm = {
      id: `term-${Date.now().toString(36)}`,
      name: cleanName,
      date_from: payload.date_from,
      date_end: payload.date_end,
      time_from: payload.time_from,
      time_end: payload.time_end,
    }
    scheduleTerms.value.push(created)
    persistData('novaportfolio.schedule_terms.v1', scheduleTerms.value)
    notify(`Created term "${cleanName}"`)
    return created
  }

  function deleteScheduleTerm(id: string): void {
    scheduleTerms.value = scheduleTerms.value.filter((t) => t.id !== id)
    persistData('novaportfolio.schedule_terms.v1', scheduleTerms.value)
  }

  function copyScheduleFromTerm(sourceTermName: string, targetTermName: string): number {
    const src = sourceTermName.trim().toUpperCase()
    const dst = targetTermName.trim().toUpperCase()
    if (!src || !dst || src === dst) return 0

    const sourceItems = scheduleEntries.value.filter(
      (e) => (e.category ?? '').trim().toUpperCase() === src,
    )
    if (sourceItems.length === 0) {
      notify(`No subjects found in "${src}" to copy`)
      return 0
    }

    let copied = 0
    for (const item of sourceItems) {
      const duplicate = scheduleEntries.value.some(
        (e) =>
          (e.category ?? '').trim().toUpperCase() === dst &&
          e.title === item.title &&
          e.day_of_week === item.day_of_week &&
          e.start_time.slice(0, 5) === item.start_time.slice(0, 5),
      )
      if (!duplicate) {
        addScheduleEntry({
          title: item.title,
          subtitle: item.subtitle,
          schedule_group: item.schedule_group,
          day_of_week: item.day_of_week,
          days_of_week: item.day_of_week ? [item.day_of_week] : [],
          start_time: item.start_time.slice(0, 5),
          end_time: item.end_time.slice(0, 5),
          location: item.location,
          instructor: item.instructor,
          category: dst,
          color: item.color,
          spans_all_days: item.spans_all_days,
          specific_date: item.specific_date,
          notes: item.notes,
          is_active: item.is_active,
        })
        copied++
      }
    }
    notify(copied > 0 ? `Copied ${copied} subject(s) from ${src} to ${dst}` : `All subjects from ${src} already exist in ${dst}`)
    return copied
  }

  function clearSchedulesByTerm(termName?: string | null): void {
    const targetTerm = termName && termName !== 'all' ? termName.trim().toUpperCase() : null
    const toRemove = scheduleEntries.value.filter((e) =>
      targetTerm ? (e.category ?? '').trim().toUpperCase() === targetTerm : true,
    )
    if (toRemove.length === 0) {
      notify('No subjects to clear')
      return
    }

    const removeIds = new Set(toRemove.map((e) => e.id))
    scheduleEntries.value = scheduleEntries.value.filter((e) => !removeIds.has(e.id))
    persistData(STORAGE_KEYS.schedules, scheduleEntries.value)
    notify(targetTerm ? `Cleared ${toRemove.length} subject(s) in ${targetTerm}` : `Cleared all ${toRemove.length} subjects`)

    if (isLiveSanctum()) {
      for (const item of toRemove) {
        void apiClient.delete(`/schedules/${item.id}`).catch(() => {
          // Ignore local-only IDs
        })
      }
    }
  }

  function addTask(payload: {
    title: string
    priority?: TaskPriority
    status?: TaskStatus
    category_tag?: string
    start_date?: string | null
    due_label?: string
    due_date?: string | null
    code?: string
    is_today?: boolean
    files?: File[]
  }): void {
    const trimmed = payload.title.trim()
    if (!trimmed) return

    const nextNum = 120 + tasks.value.length
    const targetStatus = payload.status ?? 'todo'
    const normalizedCategoryTag = (payload.category_tag ?? '').trim()
    const attachedFiles = Array.isArray(payload.files) ? payload.files : []
    const localPreviewAttachments: TaskAttachment[] = attachedFiles.map((file, idx) => ({
      id: Date.now() + idx + 10,
      task_id: 0,
      original_name: file.name,
      mime_type: file.type || null,
      size_bytes: file.size,
      source: 'web',
      download_url: '',
      local_blob_url: typeof URL !== 'undefined' ? URL.createObjectURL(file) : undefined,
      created_at: new Date().toISOString(),
    }))

    const newTask: Task = {
      id: Date.now(),
      code: payload.code?.trim() || `DEV-${nextNum}`,
      category_id: 1,
      category_tag: normalizedCategoryTag,
      goal_id: 1,
      project_id: featuredProject.value?.id ?? null,
      title: trimmed,
      description: null,
      status: targetStatus,
      priority: payload.priority ?? 'high',
      start_date: payload.start_date ?? WORKSPACE_TODAY_ISO,
      due_label: payload.due_label?.trim() || (targetStatus === 'done' ? 'Completed today' : 'Due Today'),
      due_date: payload.due_date ?? WORKSPACE_TODAY_ISO,
      is_overdue: false,
      is_today: payload.is_today ?? true,
      assigned_to_me: true,
      assignee_initials: profile.value.initials,
      assignee_name: profile.value.full_name,
      estimated_minutes: 45,
      tags: normalizedCategoryTag ? ['workspace', normalizedCategoryTag] : ['workspace'],
      completed_at: targetStatus === 'done' ? new Date().toISOString() : null,
      completion_badge: targetStatus === 'done' ? 'Finished' : undefined,
      kanban_order: 0,
      subtasks: [],
      attachments: localPreviewAttachments,
    }

    tasks.value.unshift(newTask)
    selectedTaskId.value = newTask.id
    if (payload.due_date) {
      activeCalendarDate.value = payload.due_date
    } else if (payload.start_date) {
      activeCalendarDate.value = payload.start_date
    }
    activityLogs.value.unshift({
      id: Date.now() + 1,
      log_name: 'tasks',
      action: 'created',
      title: `Created task ${newTask.code}: ${newTask.title}`,
      subtitle: 'Just now',
      created_label: 'Just now',
    })
    notify(`Added ${newTask.code}`)
    if (targetStatus === 'done') {
      triggerPoEvent('task_completed')
    } else if (targetStatus === 'in_progress') {
      triggerPoEvent('task_started')
    }
    syncCompletedCleanupTimerForTask(newTask)

    if (isLiveSanctum()) {
      void apiClient
        .post<{ data?: Partial<Task> & { id: number; title: string } }>('/tasks', {
          title: trimmed,
          status: targetStatus,
          priority: newTask.priority,
          due_date: newTask.due_date,
          estimated_minutes: newTask.estimated_minutes,
          tags: newTask.tags,
        })
        .then(async (res) => {
          if (res.data?.data) {
            const synced = normalizeApiTask(res.data.data)
            const idx = tasks.value.findIndex((t) => t.id === newTask.id)
            if (idx !== -1) {
              clearCompletedCleanupTimer(newTask.id)
              const updatedTask = {
                ...synced,
                category_tag: newTask.category_tag,
                attachments: synced.attachments?.length ? synced.attachments : localPreviewAttachments,
              }
              tasks.value[idx] = updatedTask
              syncCompletedCleanupTimerForTask(updatedTask)
            }
            if (selectedTaskId.value === newTask.id) {
              selectedTaskId.value = synced.id
            }
            if (attachedFiles.length > 0) {
              const formData = new FormData()
              attachedFiles.forEach((file) => formData.append('files[]', file))
              try {
                const upRes = await apiClient.post<{ data?: TaskAttachment[] }>(
                  `/tasks/${synced.id}/attachments`,
                  formData,
                  { headers: { 'Content-Type': 'multipart/form-data' } },
                )
                const uploaded = Array.isArray(upRes.data?.data) ? upRes.data.data : []
                const target = tasks.value.find((t) => t.id === synced.id)
                if (target && uploaded.length > 0) {
                  localPreviewAttachments.forEach((item) => {
                    if (item.local_blob_url && typeof URL !== 'undefined') URL.revokeObjectURL(item.local_blob_url)
                  })
                  target.attachments = uploaded
                }
              } catch {
                // Keep preview attachments if upload fails transiently
              }
            }
          }
        })
        .catch(() => {
          // Keep local task when API is unavailable
        })
    }
  }

  function addCategory(payload: { name: string; type?: Category['type']; color?: string }): void {
    const name = payload.name.trim()
    if (!name) return
    const tempId = Date.now()
    const item: Category = {
      id: tempId,
      name,
      slug: slugify(name),
      type: payload.type ?? 'general',
      color: payload.color ?? '#0277b6',
      sort_order: categories.value.length + 1,
      is_active: true,
    }
    categories.value.push(item)
    notify(`Added category "${name}"`)

    if (isLiveSanctum()) {
      void apiClient
        .post<{ data?: Category }>('/categories', {
          name,
          slug: item.slug,
          type: item.type,
          color: item.color,
          sort_order: item.sort_order,
          is_active: true,
        })
        .then((res) => {
          if (res.data?.data) {
            const target = categories.value.find((c) => c.id === tempId)
            if (target) Object.assign(target, res.data.data)
          }
        })
        .catch(() => {})
    }
  }

  function updateCategory(id: number, patch: Partial<Category>): void {
    const idx = categories.value.findIndex((c) => c.id === id)
    if (idx !== -1) categories.value[idx] = { ...categories.value[idx]!, ...patch, id }
    if (isLiveSanctum()) {
      void apiClient.patch(`/categories/${id}`, patch).catch(() => {})
    }
  }

  function deleteCategory(id: number): void {
    categories.value = categories.value.filter((c) => c.id !== id)
    notify('Category deleted')
    if (isLiveSanctum()) {
      void apiClient.delete(`/categories/${id}`).catch(() => {})
    }
  }

  function addGoal(payload: { title: string; description?: string | null; priority?: TaskPriority; target_date?: string | null }): void {
    const title = payload.title.trim()
    if (!title) return
    const tempId = Date.now()
    const newGoal: Goal = {
      id: tempId,
      category_id: categories.value[0]?.id ?? null,
      title,
      description: payload.description?.trim() || null,
      status: 'in_progress',
      priority: payload.priority ?? 'high',
      progress: 0,
      target_value: 100,
      current_value: 0,
      unit: '%',
      target_date: payload.target_date ?? null,
      is_pinned: false,
    }
    goals.value.unshift(newGoal)
    notify(`Added goal "${title}"`)

    if (isLiveSanctum()) {
      void apiClient
        .post<{ data?: Goal }>('/goals', {
          title,
          description: newGoal.description,
          status: newGoal.status,
          priority: newGoal.priority,
          target_value: newGoal.target_value,
          current_value: newGoal.current_value,
          unit: newGoal.unit,
          target_date: newGoal.target_date,
        })
        .then((res) => {
          if (res.data?.data) {
            const target = goals.value.find((g) => g.id === tempId)
            if (target) Object.assign(target, res.data.data)
          }
        })
        .catch(() => {})
    }
  }

  function updateGoal(id: number, patch: Partial<Goal>): void {
    const idx = goals.value.findIndex((g) => g.id === id)
    if (idx !== -1) {
      goals.value[idx] = { ...goals.value[idx]!, ...patch, id }
      notify('Goal updated')
    }
    if (isLiveSanctum()) {
      void apiClient.patch(`/goals/${id}`, patch).catch(() => {})
    }
  }

  function deleteGoal(id: number): void {
    goals.value = goals.value.filter((g) => g.id !== id)
    notify('Goal deleted')
    if (isLiveSanctum()) {
      void apiClient.delete(`/goals/${id}`).catch(() => {})
    }
  }

  function addNote(payload: { title: string; content?: string | null; tags?: string[]; color?: string | null }): void {
    const title = payload.title.trim()
    if (!title) return
    const tempId = Date.now()
    const newNote: NoteItem = {
      id: tempId,
      category_id: categories.value[0]?.id ?? null,
      goal_id: null,
      project_id: null,
      task_id: null,
      title,
      slug: slugify(title),
      content: payload.content ?? null,
      tags: payload.tags ?? [],
      color: payload.color ?? null,
      is_pinned: false,
      is_archived: false,
      is_public: false,
    }
    notes.value.unshift(newNote)
    notify(`Saved note "${title}"`)

    if (isLiveSanctum()) {
      void apiClient
        .post<{ data?: NoteItem }>('/notes', {
          title,
          slug: newNote.slug,
          content: newNote.content,
          tags: newNote.tags,
          color: newNote.color,
        })
        .then((res) => {
          if (res.data?.data) {
            const target = notes.value.find((n) => n.id === tempId)
            if (target) Object.assign(target, res.data.data)
          }
        })
        .catch(() => {})
    }
  }

  function updateNote(id: number, patch: Partial<NoteItem>): void {
    const idx = notes.value.findIndex((n) => n.id === id)
    if (idx !== -1) {
      notes.value[idx] = { ...notes.value[idx]!, ...patch, id }
      notify('Note updated')
    }
    if (isLiveSanctum()) {
      void apiClient.patch(`/notes/${id}`, patch).catch(() => {})
    }
  }

  function deleteNote(id: number): void {
    notes.value = notes.value.filter((n) => n.id !== id)
    notify('Note deleted')
    if (isLiveSanctum()) {
      void apiClient.delete(`/notes/${id}`).catch(() => {})
    }
  }

  function slugify(value: string): string {
    return (
      value
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-|-$/g, '') || `item-${Date.now()}`
    )
  }

  function updateListItem<T extends { id: number }>(
    list: Ref<T[]>,
    storageKey: string,
    id: number,
    patch: Partial<T>,
    toastText?: string,
  ): void {
    const index = list.value.findIndex((item) => item.id === id)
    if (index === -1) return
    const nextItem = { ...list.value[index]!, ...patch, id }
    list.value.splice(index, 1, nextItem)
    persistData(storageKey, list.value)
    if (toastText) notify(toastText)
  }

  function deleteListItem<T extends { id: number }>(
    list: Ref<T[]>,
    storageKey: string,
    id: number,
    toastText: string,
  ): void {
    if (!list.value.some((item) => item.id === id)) return
    list.value = list.value.filter((item) => item.id !== id)
    persistData(storageKey, list.value)
    notify(toastText)
  }

  function addProject(payload: {
    title: string
    summary: string
    description?: string
    tech_stack: string[]
    live_url?: string | null
    repository_url?: string | null
    client_name?: string | null
    role?: string | null
    status?: Project['status']
    version?: string
    is_featured?: boolean
  }): void {
    const trimmed = payload.title.trim()
    if (!trimmed) return

    if (payload.is_featured) {
      projects.value.forEach((p) => {
        p.is_featured = false
      })
    }

    const summary = payload.summary.trim() || 'Newly added portfolio showcase project.'
    projects.value.unshift({
      id: Date.now(),
      category_id: 1,
      goal_id: 2,
      title: trimmed,
      slug: slugify(trimmed),
      summary,
      description: payload.description?.trim() || summary,
      tech_stack: payload.tech_stack.length ? payload.tech_stack : ['Vue 3', 'Laravel'],
      live_url: payload.live_url?.trim() || null,
      repository_url: payload.repository_url?.trim() || null,
      client_name: payload.client_name?.trim() || 'Personal',
      role: payload.role?.trim() || 'Lead Engineer',
      status: payload.status ?? 'completed',
      version: payload.version?.trim() || 'v1.0',
      views_count: 1,
      is_featured: Boolean(payload.is_featured),
      is_published: true,
      sort_order: 0,
    })
    persistData(STORAGE_KEYS.projects, projects.value)

    activityLogs.value.unshift({
      id: Date.now() + 1,
      log_name: 'projects',
      action: 'created',
      title: `Added project: ${trimmed}`,
      subtitle: 'Just now',
      created_label: 'Just now',
    })
    notify(`Project "${trimmed}" created`)
  }

  function updateProject(id: number, patch: Partial<Project>): void {
    const nextPatch = { ...patch }
    if (typeof patch.title === 'string' && patch.title.trim()) {
      nextPatch.title = patch.title.trim()
      nextPatch.slug = slugify(nextPatch.title)
    }
    updateListItem(projects, STORAGE_KEYS.projects, id, nextPatch, 'Project updated')
  }

  function deleteProject(id: number): void {
    const target = projects.value.find((p) => p.id === id)
    deleteListItem(projects, STORAGE_KEYS.projects, id, target ? `Deleted "${target.title}"` : 'Project deleted')
  }

  async function encodeUploadedImage(
    file: File,
    options: { cropSquare?: boolean; maxSize?: number } = {},
  ): Promise<string | null> {
    if (!file.type.startsWith('image/')) {
      notify('Please choose an image file (PNG, JPG, WebP, GIF, SVG)')
      return null
    }
    if (file.size > 10 * 1024 * 1024) {
      notify('Image must be 10MB or smaller')
      return null
    }
    try {
      const dataUrl = await encodeImageFile(file, options)
      return dataUrl || null
    } catch {
      notify('Could not process image file')
      return null
    }
  }

  function addSkill(payload: {
    name: string
    category_name: string
    proficiency: number
    level: Skill['level']
    years_of_experience: number
    is_featured?: boolean
    image_url?: string | null
    experience_notes?: SkillExperienceNote[]
    certificate_ids?: number[]
    experience_ids?: number[]
  }): void {
    const name = payload.name.trim()
    if (!name) return
    skills.value.unshift({
      id: Date.now(),
      category_id: 1,
      category_name: payload.category_name.trim() || 'General',
      name,
      slug: slugify(name),
      proficiency: Math.min(100, Math.max(1, Math.round(payload.proficiency))),
      level: payload.level,
      years_of_experience: Math.max(0, Number(payload.years_of_experience) || 1),
      is_featured: Boolean(payload.is_featured),
      is_published: true,
      sort_order: 0,
      image_url: payload.image_url?.trim() || null,
      experience_notes: payload.experience_notes ?? [],
      certificate_ids: payload.certificate_ids ?? [],
      experience_ids: payload.experience_ids ?? [],
    })
    persistData(STORAGE_KEYS.skills, skills.value)
    notify(`Skill "${name}" added`)
  }

  function updateSkill(id: number, patch: Partial<Skill>): void {
    const nextPatch = { ...patch }
    if (typeof patch.name === 'string' && patch.name.trim()) {
      nextPatch.name = patch.name.trim()
      nextPatch.slug = slugify(nextPatch.name)
    }
    updateListItem(skills, STORAGE_KEYS.skills, id, nextPatch, 'Skill updated')
  }

  function deleteSkill(id: number): void {
    const target = skills.value.find((s) => s.id === id)
    deleteListItem(skills, STORAGE_KEYS.skills, id, target ? `Deleted "${target.name}"` : 'Skill deleted')
    if (selectedSkillId.value === id) {
      selectedSkillId.value = null
    }
  }

  async function uploadSkillImage(skillId: number, file: File): Promise<boolean> {
    const dataUrl = await encodeUploadedImage(file, { cropSquare: false, maxSize: 720 })
    if (!dataUrl) return false
    updateListItem(skills, STORAGE_KEYS.skills, skillId, { image_url: dataUrl }, 'Skill image uploaded')
    return true
  }

  function addSkillNote(
    skillId: number,
    payload: { title: string; context: string; period: string; content: string },
  ): void {
    const skill = skills.value.find((s) => s.id === skillId)
    if (!skill) return
    const nextNote: SkillExperienceNote = {
      id: Date.now(),
      title: payload.title.trim() || 'Experience Milestone',
      context: payload.context.trim() || 'Production Project',
      period: payload.period.trim() || 'Current',
      content: payload.content.trim(),
      created_at: new Date().toISOString().slice(0, 10),
    }
    const existing = skill.experience_notes ?? []
    updateListItem(
      skills,
      STORAGE_KEYS.skills,
      skillId,
      { experience_notes: [nextNote, ...existing] },
      'Experience note added',
    )
  }

  function updateSkillNote(
    skillId: number,
    noteId: number,
    patch: Partial<SkillExperienceNote>,
  ): void {
    const skill = skills.value.find((s) => s.id === skillId)
    if (!skill) return
    const nextNotes = (skill.experience_notes ?? []).map((n) =>
      n.id === noteId ? { ...n, ...patch, id: noteId } : n,
    )
    updateListItem(
      skills,
      STORAGE_KEYS.skills,
      skillId,
      { experience_notes: nextNotes },
      'Experience note updated',
    )
  }

  function deleteSkillNote(skillId: number, noteId: number): void {
    const skill = skills.value.find((s) => s.id === skillId)
    if (!skill) return
    const nextNotes = (skill.experience_notes ?? []).filter((n) => n.id !== noteId)
    updateListItem(
      skills,
      STORAGE_KEYS.skills,
      skillId,
      { experience_notes: nextNotes },
      'Experience note deleted',
    )
  }

  function toggleSkillRelationId(
    skillId: number,
    field: 'certificate_ids' | 'experience_ids',
    targetId: number,
    noun: string,
  ): void {
    const skill = skills.value.find((s) => s.id === skillId)
    if (!skill) return
    const current = skill[field] ?? []
    const isLinked = current.includes(targetId)
    const nextIds = isLinked ? current.filter((id) => id !== targetId) : [...current, targetId]
    updateListItem(
      skills,
      STORAGE_KEYS.skills,
      skillId,
      { [field]: nextIds },
      isLinked ? `${noun} unlinked from skill` : `${noun} linked to skill`,
    )
  }

  function attachSkillRelationId(
    skillId: number,
    field: 'certificate_ids' | 'experience_ids',
    targetId: number,
  ): void {
    const skill = skills.value.find((s) => s.id === skillId)
    if (!skill) return
    const current = skill[field] ?? []
    if (current.includes(targetId)) return
    updateListItem(skills, STORAGE_KEYS.skills, skillId, { [field]: [...current, targetId] })
  }

  function toggleSkillCertificate(skillId: number, certId: number): void {
    toggleSkillRelationId(skillId, 'certificate_ids', certId, 'Certificate')
  }

  function toggleSkillExperience(skillId: number, expId: number): void {
    toggleSkillRelationId(skillId, 'experience_ids', expId, 'Experience')
  }

  function addExperience(payload: {
    company: string
    position: string
    employment_type: string
    location: string
    work_mode: Experience['work_mode']
    start_date: string
    end_date: string | null
    is_current: boolean
    description: string
    highlights: string[]
    tech_stack: string[]
    link_to_skill_id?: number | null
  }): void {
    const position = payload.position.trim()
    const company = payload.company.trim()
    if (!position || !company) return
    const expId = Date.now()
    experiences.value.unshift({
      id: expId,
      company,
      position,
      employment_type: payload.employment_type.trim() || 'Full-Time',
      location: payload.location.trim() || 'Remote',
      work_mode: payload.work_mode,
      start_date: payload.start_date || '2024-01-01',
      end_date: payload.is_current ? null : payload.end_date || null,
      is_current: payload.is_current,
      description: payload.description.trim(),
      highlights: payload.highlights.filter(Boolean),
      tech_stack: payload.tech_stack.filter(Boolean),
      is_published: true,
    })
    persistData(STORAGE_KEYS.experiences, experiences.value)
    if (payload.link_to_skill_id) {
      attachSkillRelationId(payload.link_to_skill_id, 'experience_ids', expId)
    }
    notify(`Added experience at ${company}`)
  }

  function updateExperience(id: number, patch: Partial<Experience>): void {
    updateListItem(experiences, STORAGE_KEYS.experiences, id, patch, 'Experience updated')
  }

  function deleteExperience(id: number): void {
    const target = experiences.value.find((e) => e.id === id)
    deleteListItem(experiences, STORAGE_KEYS.experiences, id, target ? `Deleted ${target.company} role` : 'Experience deleted')
  }

  function addEducation(payload: {
    institution: string
    degree: string
    field_of_study: string
    location: string
    grade: string | null
    start_date: string
    end_date: string | null
    is_current: boolean
    activities: string[]
  }): void {
    const institution = payload.institution.trim()
    const degree = payload.degree.trim()
    if (!institution || !degree) return
    educationList.value.unshift({
      id: Date.now(),
      institution,
      degree,
      field_of_study: payload.field_of_study.trim() || 'Computer Science',
      location: payload.location.trim() || 'Remote',
      grade: payload.grade?.trim() || null,
      start_date: payload.start_date || '2020-09-01',
      end_date: payload.is_current ? null : payload.end_date || null,
      is_current: payload.is_current,
      activities: payload.activities.filter(Boolean),
      is_published: true,
    })
    persistData(STORAGE_KEYS.education, educationList.value)
    notify(`Added ${degree}`)
  }

  function updateEducation(id: number, patch: Partial<Education>): void {
    updateListItem(educationList, STORAGE_KEYS.education, id, patch, 'Education updated')
  }

  function deleteEducation(id: number): void {
    const target = educationList.value.find((e) => e.id === id)
    deleteListItem(educationList, STORAGE_KEYS.education, id, target ? `Deleted "${target.degree}"` : 'Education deleted')
  }

  function addCertificate(payload: {
    name: string
    issuing_organization: string
    credential_id: string | null
    issue_date: string
    does_not_expire: boolean
    skills: string[]
    image_url?: string | null
    link_to_skill_id?: number | null
  }): void {
    const name = payload.name.trim()
    if (!name) return
    const certId = Date.now()
    certificates.value.unshift({
      id: certId,
      name,
      issuing_organization: payload.issuing_organization.trim() || 'Verified Issuer',
      credential_id: payload.credential_id?.trim() || null,
      issue_date: payload.issue_date || '2025-01-01',
      does_not_expire: payload.does_not_expire,
      skills: payload.skills.filter(Boolean),
      is_published: true,
      image_url: payload.image_url?.trim() || null,
    })
    persistData(STORAGE_KEYS.certificates, certificates.value)
    if (payload.link_to_skill_id) {
      attachSkillRelationId(payload.link_to_skill_id, 'certificate_ids', certId)
    }
    notify(`Added certificate "${name}"`)
  }

  function updateCertificate(id: number, patch: Partial<Certificate>): void {
    updateListItem(certificates, STORAGE_KEYS.certificates, id, patch, 'Certificate updated')
  }

  function deleteCertificate(id: number): void {
    const target = certificates.value.find((c) => c.id === id)
    deleteListItem(certificates, STORAGE_KEYS.certificates, id, target ? `Deleted "${target.name}"` : 'Certificate deleted')
  }

  function addContactMessage(payload: {
    name: string
    email: string
    company?: string | null
    subject: string
    message: string
    location?: string | null
    status?: ContactMessage['status']
  }): void {
    const name = payload.name.trim()
    const email = payload.email.trim()
    const subject = payload.subject.trim()
    const messageBody = payload.message.trim() || 'New portfolio message entry.'
    if (!name || !email || !subject) return
    const tempId = Date.now()
    contacts.value.unshift({
      id: tempId,
      name,
      email,
      company: payload.company?.trim() || null,
      subject,
      message: messageBody,
      status: payload.status ?? 'unread',
      location: payload.location?.trim() || 'Remote',
      received_label: 'Just now',
    })
    persistData(STORAGE_KEYS.contacts, contacts.value)
    notify(`Added message from ${name}`)

    void apiClient
      .post<{ contact?: { id?: number } }>('/contacts', {
        name,
        email,
        company: payload.company?.trim() || null,
        subject,
        message: messageBody,
      })
      .then((res) => {
        backendConnected.value = true
        const serverId = res.data?.contact?.id
        if (typeof serverId === 'number') {
          const entry = contacts.value.find((c) => c.id === tempId)
          if (entry) {
            entry.id = serverId
            persistData(STORAGE_KEYS.contacts, contacts.value)
          }
        }
      })
      .catch(() => {
        // Keep local message if backend is offline
      })
  }

  function updateContactMessage(id: number, patch: Partial<ContactMessage>): void {
    updateListItem(contacts, STORAGE_KEYS.contacts, id, patch, 'Message updated')
    if (isAuthenticated.value && authMode.value === 'sanctum' && patch.status) {
      void apiClient.patch(`/contacts/${id}`, { status: patch.status }).catch(() => {
        // Ignore if local mock contact does not exist in backend DB
      })
    }
  }

  function deleteContactMessage(id: number): void {
    const target = contacts.value.find((c) => c.id === id)
    deleteListItem(contacts, STORAGE_KEYS.contacts, id, target ? `Deleted message from ${target.name}` : 'Message deleted')
    if (isAuthenticated.value && authMode.value === 'sanctum') {
      void apiClient.delete(`/contacts/${id}`).catch(() => {
        // Ignore if local mock contact does not exist in backend DB
      })
    }
  }

  function markContactRead(id: number): void {
    const item = contacts.value.find((c) => c.id === id)
    if (item && item.status === 'unread') {
      item.status = 'read'
      persistData(STORAGE_KEYS.contacts, contacts.value)
      if (isAuthenticated.value && authMode.value === 'sanctum') {
        void apiClient.patch(`/contacts/${id}`, { status: 'read' }).catch(() => {
          // Ignore if local mock contact does not exist in backend DB
        })
      }
    }
  }

  function toggleSetting(id: number): void {
    const setting = settings.value.find((s) => s.id === id)
    if (setting && setting.type === 'boolean') {
      setting.value = setting.value === 'true' ? 'false' : 'true'
      notify(`Updated ${setting.label}`)
    }
  }

  function focusUrgentBlockers(): void {
    activeNav.value = 'dashboard'
    queueFilter.value = 'urgent'
  }

  function updateProfile(patch: Partial<Profile>, message = 'Profile saved'): void {
    const nextName = typeof patch.full_name === 'string' ? patch.full_name.trim() || profile.value.full_name : profile.value.full_name
    const updated: Profile = {
      ...profile.value,
      ...patch,
      full_name: nextName,
      initials: patch.initials ?? deriveInitials(nextName),
    }
    profile.value = updated
    persistData(STORAGE_KEYS.profile, updated)
    if (message) notify(message)
  }

  async function uploadProfileAvatar(file: File): Promise<boolean> {
    const dataUrl = await encodeUploadedImage(file, { cropSquare: true, maxSize: 640 })
    if (!dataUrl) return false
    updateProfile({ avatar_url: dataUrl }, 'Profile photo updated')
    activityLogs.value.unshift({
      id: Date.now(),
      log_name: 'profile',
      action: 'created',
      title: 'Updated profile portrait photo',
      subtitle: profile.value.full_name,
      created_label: 'Just now',
    })
    return true
  }

  function removeProfileAvatar(): void {
    if (!profile.value.avatar_url) return
    updateProfile({ avatar_url: null }, 'Profile photo removed')
  }

  return {
    isAuthenticated,
    authEmail,
    backendConnected,
    backendLatencyMs,
    authMode,
    activeNav,
    isDark,
    sidebarCollapsed,
    mobileMenuOpen,
    searchQuery,
    queueFilter,
    activityRange,
    todoViewMode,
    todoGroupBy,
    selectedTaskId,
    selectedTask,
    selectedSkillId,
    activeCalendarDate,
    workActivityOverrides,
    profile,
    categories,
    goals,
    tasks,
    notes,
    projects,
    skills,
    experiences,
    educationList,
    certificates,
    contacts,
    activityLogs,
    settings,
    heatmapSlots,
    scheduleEvent,
    scheduleEntries,
    scheduleTerms,
    monthlyReviews,
    createModalMode,
    toastMessage,
    sprintGoalPercent,
    totalTasksCount,
    clearedTasksCount,
    pendingTodosCount,
    inProgressCount,
    inProgressUrgentCount,
    inProgressHighCount,
    inProgressNormalCount,
    completionRate,
    sprintAllocatedPercent,
    overdueCount,
    primaryBlockerCode,
    todayQueueTasks,
    todayPendingCount,
    unreadMessagesCount,
    featuredProject,
    setNav,
    checkBackendHealth,
    syncWorkspaceSummary,
    login,
    updateAccountCredentials,
    logout,
    toggleTheme,
    toggleTaskDone,
    toggleSubtask,
    selectTask,
    setActiveCalendarDate,
    toggleWorkActivitySlot,
    updateTask,
    moveTaskStatus,
    rescheduleTask,
    fetchSchedulesFromApi,
    fetchCategoriesFromApi,
    fetchGoalsFromApi,
    fetchTasksFromApi,
    fetchNotesFromApi,
    fetchMonthlyReviewsFromApi,
    saveMonthlyReview,
    deleteMonthlyReview,
    fetchTelegramStatus,
    generateTelegramLinkToken,
    updateTelegramPreferences,
    sendTelegramTest,
    sendTelegramDigest,
    registerTelegramWebhook,
    disconnectTelegram,
    pruneExpiredCompletedTasks,
    COMPLETED_AUTO_DELETE_MS,
    addCategory,
    updateCategory,
    deleteCategory,
    addGoal,
    updateGoal,
    deleteGoal,
    addNote,
    updateNote,
    deleteNote,
    addScheduleEntry,
    updateScheduleEntry,
    deleteScheduleEntry,
    createScheduleTerm,
    deleteScheduleTerm,
    copyScheduleFromTerm,
    clearSchedulesByTerm,
    addSubtask,
    deleteSubtask,
    uploadTaskAttachments,
    downloadTaskAttachment,
    deleteTaskAttachment,
    deleteTask,
    clearTasksByStatus,
    clearAllTasks,
    clearAllTaskCategories,
    restoreTasks,
    canUndoTaskClear,
    addTask,
    addProject,
    updateProject,
    deleteProject,
    addSkill,
    updateSkill,
    deleteSkill,
    encodeUploadedImage,
    uploadSkillImage,
    addSkillNote,
    updateSkillNote,
    deleteSkillNote,
    toggleSkillCertificate,
    toggleSkillExperience,
    addExperience,
    updateExperience,
    deleteExperience,
    addEducation,
    updateEducation,
    deleteEducation,
    addCertificate,
    updateCertificate,
    deleteCertificate,
    addContactMessage,
    updateContactMessage,
    deleteContactMessage,
    markContactRead,
    toggleSetting,
    focusUrgentBlockers,
    updateProfile,
    uploadProfileAvatar,
    removeProfileAvatar,
    notify,
    pauseToast,
    resumeToast,
    dismissToast,
  }
}
