import { computed, ref } from 'vue'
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
  HeatmapSlot,
  NavSectionId,
  Profile,
  QueueFilter,
  Task,
  TaskPriority,
  TaskStatus,
  TodoGroupBy,
  TodoViewMode,
} from '@/types/dashboard'

export const WORKSPACE_TODAY_ISO = '2024-10-21'

const activeNav = ref<NavSectionId>('dashboard')
const isDark = ref(false)
const sidebarCollapsed = ref(false)
const mobileMenuOpen = ref(false)
const searchQuery = ref('')
const queueFilter = ref<QueueFilter>('all')
const activityRange = ref<ActivityRange>('weekly')
const todoViewMode = ref<TodoViewMode>('kanban')
const todoGroupBy = ref<TodoGroupBy>('status')
const selectedTaskId = ref<number | null>(301)
const activeCalendarDate = ref<string>(WORKSPACE_TODAY_ISO)
const workActivityOverrides = ref<Record<string, HeatmapSlot['level']>>({})

const PROFILE_STORAGE_KEY = 'novaportfolio.profile.v1'

function loadPersistedProfile(): Profile {
  const base = structuredClone(initialProfile)
  if (typeof window === 'undefined' || !window.localStorage) return base
  try {
    const raw = window.localStorage.getItem(PROFILE_STORAGE_KEY)
    if (!raw) return base
    const parsed = JSON.parse(raw) as Partial<Profile>
    return { ...base, ...parsed }
  } catch {
    return base
  }
}

function persistProfileState(next: Profile): void {
  if (typeof window === 'undefined' || !window.localStorage) return
  try {
    window.localStorage.setItem(PROFILE_STORAGE_KEY, JSON.stringify(next))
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

async function encodeAvatarDataUrl(file: File): Promise<string> {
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

    const targetSize = 480
    const canvas = document.createElement('canvas')
    canvas.width = targetSize
    canvas.height = targetSize
    const ctx = canvas.getContext('2d')
    if (!ctx) throw new Error('Canvas unavailable')

    // Center-crop square so portrait & avatar circles remain crisp without exceeding storage limits
    const minSide = Math.min(img.naturalWidth || img.width, img.naturalHeight || img.height)
    const sx = ((img.naturalWidth || img.width) - minSide) / 2
    const sy = ((img.naturalHeight || img.height) - minSide) / 2
    ctx.drawImage(img, sx, sy, minSide, minSide, 0, 0, targetSize, targetSize)

    return canvas.toDataURL('image/jpeg', 0.88)
  } finally {
    URL.revokeObjectURL(objectUrl)
  }
}

const profile = ref(loadPersistedProfile())
const categories = ref(structuredClone(initialCategories))
const goals = ref(structuredClone(initialGoals))
const tasks = ref(structuredClone(initialTasks))
const projects = ref(structuredClone(initialProjects))
const skills = ref(structuredClone(initialSkills))
const experiences = ref(structuredClone(initialExperiences))
const educationList = ref(structuredClone(initialEducation))
const certificates = ref(structuredClone(initialCertificates))
const contacts = ref(structuredClone(initialContacts))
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

  function addProject(payload: {
    title: string
    summary: string
    tech_stack: string[]
    live_url?: string
    is_featured?: boolean
  }): void {
    const trimmed = payload.title.trim()
    if (!trimmed) return

    if (payload.is_featured) {
      projects.value.forEach((p) => {
        p.is_featured = false
      })
    }

    const slug = trimmed
      .toLowerCase()
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-|-$/g, '')

    projects.value.unshift({
      id: Date.now(),
      category_id: 1,
      goal_id: 2,
      title: trimmed,
      slug,
      summary: payload.summary.trim() || 'Newly added portfolio showcase project.',
      description: payload.summary.trim() || 'Newly added portfolio showcase project.',
      tech_stack: payload.tech_stack.length ? payload.tech_stack : ['Vue 3', 'Laravel'],
      live_url: payload.live_url?.trim() || null,
      repository_url: null,
      client_name: 'Personal',
      role: 'Lead Engineer',
      status: 'completed',
      version: 'Published v1.0',
      views_count: 1,
      is_featured: Boolean(payload.is_featured),
      is_published: true,
      sort_order: 0,
    })

    activityLogs.value.unshift({
      id: Date.now() + 1,
      log_name: 'projects',
      action: 'created',
      title: `Added project: ${trimmed}`,
      subtitle: 'Just now',
      created_label: 'Just now',
    })
    notify(`Project "${trimmed}" added`)
  }

  function markContactRead(id: number): void {
    const item = contacts.value.find((c) => c.id === id)
    if (item && item.status === 'unread') {
      item.status = 'read'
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
    persistProfileState(updated)
    if (message) notify(message)
  }

  async function uploadProfileAvatar(file: File): Promise<boolean> {
    if (!file.type.startsWith('image/')) {
      notify('Please choose an image file (PNG, JPG, WebP, GIF, SVG)')
      return false
    }
    if (file.size > 10 * 1024 * 1024) {
      notify('Image must be 10MB or smaller')
      return false
    }
    try {
      const dataUrl = await encodeAvatarDataUrl(file)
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
    } catch {
      notify('Could not process image file')
      return false
    }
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
