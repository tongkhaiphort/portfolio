import { computed, ref, type Ref } from 'vue'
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
  initialScheduleEvent,
  initialSettings,
  initialSkills,
  initialTasks,
} from '@/data/mockDashboard'
import type {
  ActivityRange,
  Certificate,
  ContactMessage,
  Education,
  Experience,
  HeatmapSlot,
  NavSectionId,
  Profile,
  Project,
  QueueFilter,
  Skill,
  SkillExperienceNote,
  Task,
  TaskPriority,
  TaskStatus,
  TodoGroupBy,
  TodoViewMode,
} from '@/types/dashboard'

export const WORKSPACE_TODAY_ISO = '2024-10-21'

const activeNav = ref<NavSectionId>('dashboard')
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

      if (mutated) persistData(STORAGE_KEYS.profile, loaded)
    } catch {
      // Ignore storage access errors cleanly
    }
  }
  return loaded
}

const profile = ref(loadInitialProfile())
const categories = ref(structuredClone(initialCategories))
const goals = ref(structuredClone(initialGoals))
const tasks = ref(structuredClone(initialTasks))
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
    activeNav.value = section
    mobileMenuOpen.value = false
    selectedSkillId.value = null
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
    } else {
      task.due_label = task.is_overdue ? 'Due 2h ago' : 'Due Today'
    }
  }

  function toggleSubtask(taskId: number, subtaskId: number): void {
    const task = tasks.value.find((item) => item.id === taskId)
    const subtask = task?.subtasks.find((item) => item.id === subtaskId)
    if (!subtask) return
    subtask.is_completed = !subtask.is_completed
    subtask.completed_at = subtask.is_completed ? new Date().toISOString() : null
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

  function updateTask(taskId: number, patch: Partial<Task>): void {
    const task = tasks.value.find((item) => item.id === taskId)
    if (!task) return

    Object.assign(task, patch)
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
  }

  function addSubtask(taskId: number, title: string): void {
    const task = tasks.value.find((item) => item.id === taskId)
    const trimmed = title.trim()
    if (!task || !trimmed) return

    task.subtasks.push({
      id: Date.now(),
      task_id: taskId,
      title: trimmed,
      is_completed: false,
      completed_at: null,
      sort_order: task.subtasks.length + 1,
    })
  }

  function deleteSubtask(taskId: number, subtaskId: number): void {
    const task = tasks.value.find((item) => item.id === taskId)
    if (!task) return
    task.subtasks = task.subtasks.filter((s) => s.id !== subtaskId)
  }

  function deleteTask(taskId: number): void {
    const target = tasks.value.find((item) => item.id === taskId)
    if (!target) return

    previousTasksSnapshot.value = cloneTaskList(tasks.value)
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
  }

  function clearTasksByStatus(status: TaskStatus): void {
    const count = tasks.value.filter((t) => t.status === status).length
    if (count === 0) return

    previousTasksSnapshot.value = cloneTaskList(tasks.value)
    tasks.value = tasks.value.filter((t) => t.status !== status)
    if (!tasks.value.some((t) => t.id === selectedTaskId.value)) {
      selectedTaskId.value = tasks.value[0]?.id ?? null
    }
    notify(`Cleared ${count} ${status === 'done' ? 'completed' : status === 'in_progress' ? 'in-progress' : 'to-do'} tasks`)
  }

  function clearAllTasks(): void {
    if (tasks.value.length === 0) return
    const total = tasks.value.length
    previousTasksSnapshot.value = cloneTaskList(tasks.value)
    tasks.value = []
    selectedTaskId.value = null
    notify(`Cleared all ${total} tasks`)
  }

  function restoreTasks(): void {
    if (previousTasksSnapshot.value.length > 0) {
      tasks.value = cloneTaskList(previousTasksSnapshot.value)
      previousTasksSnapshot.value = []
    } else {
      tasks.value = cloneTaskList(initialTasks)
    }
    selectedTaskId.value = tasks.value[0]?.id ?? null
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
  }): void {
    const trimmed = payload.title.trim()
    if (!trimmed) return

    const nextNum = 120 + tasks.value.length
    const targetStatus = payload.status ?? 'todo'
    const newTask: Task = {
      id: Date.now(),
      code: payload.code?.trim() || `DEV-${nextNum}`,
      category_id: 1,
      category_tag: payload.category_tag ?? '#Frontend',
      goal_id: 1,
      project_id: featuredProject.value?.id ?? null,
      title: trimmed,
      description: null,
      status: targetStatus,
      priority: payload.priority ?? 'high',
      start_date: payload.start_date ?? '2024-10-21',
      due_label: payload.due_label?.trim() || (targetStatus === 'done' ? 'Completed today' : 'Due Today'),
      due_date: payload.due_date ?? '2024-10-21',
      is_overdue: false,
      is_today: payload.is_today ?? true,
      assigned_to_me: true,
      assignee_initials: profile.value.initials,
      assignee_name: profile.value.full_name,
      estimated_minutes: 45,
      tags: ['workspace'],
      completed_at: targetStatus === 'done' ? new Date().toISOString() : null,
      completion_badge: targetStatus === 'done' ? 'Finished' : undefined,
      kanban_order: 0,
      subtasks: [],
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
    if (!name || !email || !subject) return
    contacts.value.unshift({
      id: Date.now(),
      name,
      email,
      company: payload.company?.trim() || null,
      subject,
      message: payload.message.trim() || 'New portfolio message entry.',
      status: payload.status ?? 'unread',
      location: payload.location?.trim() || 'Remote',
      received_label: 'Just now',
    })
    persistData(STORAGE_KEYS.contacts, contacts.value)
    notify(`Added message from ${name}`)
  }

  function updateContactMessage(id: number, patch: Partial<ContactMessage>): void {
    updateListItem(contacts, STORAGE_KEYS.contacts, id, patch, 'Message updated')
  }

  function deleteContactMessage(id: number): void {
    const target = contacts.value.find((c) => c.id === id)
    deleteListItem(contacts, STORAGE_KEYS.contacts, id, target ? `Deleted message from ${target.name}` : 'Message deleted')
  }

  function markContactRead(id: number): void {
    const item = contacts.value.find((c) => c.id === id)
    if (item && item.status === 'unread') {
      item.status = 'read'
      persistData(STORAGE_KEYS.contacts, contacts.value)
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
    toggleTheme,
    toggleTaskDone,
    toggleSubtask,
    selectTask,
    setActiveCalendarDate,
    toggleWorkActivitySlot,
    updateTask,
    moveTaskStatus,
    rescheduleTask,
    addSubtask,
    deleteSubtask,
    deleteTask,
    clearTasksByStatus,
    clearAllTasks,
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
