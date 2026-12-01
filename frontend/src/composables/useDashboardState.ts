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
  NavSectionId,
  QueueFilter,
  Task,
  TaskPriority,
  TaskStatus,
  TodoGroupBy,
  TodoViewMode,
} from '@/types/dashboard'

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

const profile = ref(structuredClone(initialProfile))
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
const toastMessage = ref<string | null>(null)
let toastTimer: ReturnType<typeof setTimeout> | null = null

function notify(message: string): void {
  toastMessage.value = message
  if (toastTimer) {
    clearTimeout(toastTimer)
  }
  toastTimer = setTimeout(() => {
    toastMessage.value = null
  }, 3000)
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
    const base = tasks.value
      .filter((task) => task.is_today)
      .sort((a, b) => Number(a.status === 'done') - Number(b.status === 'done'))
    if (queueFilter.value === 'assigned') {
      return base.filter((task) => task.assigned_to_me)
    }
    if (queueFilter.value === 'urgent') {
      return base.filter((task) => task.priority === 'urgent' || task.is_overdue)
    }
    return base
  })

  const todayPendingCount = computed(
    () => tasks.value.filter((task) => task.is_today && task.status !== 'done').length,
  )

  const unreadMessagesCount = computed(
    () => contacts.value.filter((contact) => contact.status === 'unread').length,
  )

  const featuredProject = computed(
    () => projects.value.find((project) => project.is_featured) ?? projects.value[0] ?? null,
  )

  const totalPortfolioReach = computed(() => {
    const sumViews = projects.value.reduce((acc, project) => acc + project.views_count, 0)
    return sumViews
  })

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

  function addTask(payload: {
    title: string
    priority?: TaskPriority
    status?: TaskStatus
    category_tag?: string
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
      start_date: '2024-10-21',
      due_label: payload.due_label?.trim() || (targetStatus === 'done' ? 'Completed today' : 'Due Today'),
      due_date: payload.due_date ?? '2024-10-28',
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
    totalPortfolioReach,
    setNav,
    toggleTheme,
    toggleTaskDone,
    toggleSubtask,
    selectTask,
    updateTask,
    moveTaskStatus,
    addSubtask,
    deleteSubtask,
    addTask,
    addProject,
    markContactRead,
    toggleSetting,
    focusUrgentBlockers,
    notify,
  }
}
