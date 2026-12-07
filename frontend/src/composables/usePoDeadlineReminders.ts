import { onMounted, onUnmounted, watch } from 'vue'
import { useDashboardState } from '@/composables/useDashboardState'
import { triggerPoEvent } from '@/composables/usePoPet'

const STORAGE_KEY = 'novaportfolio.po_deadline_notified.v1'
const REMINDER_DAYS = [2, 1] as const
const INITIAL_DELAY_MS = 5000
const CHECK_INTERVAL_MS = 30 * 60 * 1000
const TASKS_CHANGED_DEBOUNCE_MS = 1500
const BETWEEN_REMINDERS_MS = 4600
const BUBBLE_MS = 4200
const MAX_REMINDERS_PER_CHECK = 3

function loadNotified(): Set<string> {
  if (typeof window === 'undefined') return new Set()
  try {
    const raw = window.localStorage.getItem(STORAGE_KEY)
    const parsed: unknown = raw ? JSON.parse(raw) : []
    return new Set(Array.isArray(parsed) ? parsed.filter((v): v is string => typeof v === 'string') : [])
  } catch {
    return new Set()
  }
}

function saveNotified(keys: Set<string>): void {
  if (typeof window === 'undefined') return
  try {
    window.localStorage.setItem(STORAGE_KEY, JSON.stringify(Array.from(keys).slice(-300)))
  } catch {
    // Ignore storage quota errors
  }
}

/** Whole calendar days from today (local time) until an ISO `YYYY-MM-DD` date. */
function daysUntil(dueIso: string): number | null {
  const [y, m, d] = dueIso.slice(0, 10).split('-').map(Number)
  if (!y || !m || !d) return null
  const now = new Date()
  const today = new Date(now.getFullYear(), now.getMonth(), now.getDate())
  const due = new Date(y, m - 1, d)
  return Math.round((due.getTime() - today.getTime()) / 86_400_000)
}

function shortTitle(title: string): string {
  const clean = title.trim()
  return clean.length > 26 ? `${clean.slice(0, 25)}…` : clean
}

/**
 * PO nudges the user 2 days and 1 day before a task's due date.
 * Each (task, due date, days-left) reminder is shown once and remembered across reloads.
 */
export function usePoDeadlineReminders(): void {
  const { tasks } = useDashboardState()

  const timers = new Set<ReturnType<typeof setTimeout>>()
  let intervalId: ReturnType<typeof setInterval> | null = null
  let debounceId: ReturnType<typeof setTimeout> | null = null

  function schedule(fn: () => void, delayMs: number): void {
    const id = setTimeout(() => {
      timers.delete(id)
      fn()
    }, delayMs)
    timers.add(id)
  }

  function runCheck(): void {
    const notified = loadNotified()
    const pending: Array<{ key: string; message: string; days: number }> = []

    for (const task of tasks.value) {
      if (!task.due_date || task.status === 'done' || task.status === 'cancelled') continue
      const days = daysUntil(task.due_date)
      if (days === null || !(REMINDER_DAYS as readonly number[]).includes(days)) continue

      const key = `${task.id}:${task.due_date.slice(0, 10)}:${days}`
      if (notified.has(key)) continue

      const when = days === 1 ? 'is due tomorrow!' : 'is due in 2 days.'
      pending.push({ key, days, message: `“${shortTitle(task.title)}” ${when}` })
    }

    if (pending.length === 0) return

    // Most urgent first, a few at a time so PO stays calm
    pending.sort((a, b) => a.days - b.days)
    const batch = pending.slice(0, MAX_REMINDERS_PER_CHECK)

    batch.forEach((item, index) => {
      notified.add(item.key)
      schedule(() => {
        triggerPoEvent('deadline_reminder', { message: item.message, durationMs: BUBBLE_MS })
      }, index * BETWEEN_REMINDERS_MS)
    })
    saveNotified(notified)
  }

  onMounted(() => {
    schedule(runCheck, INITIAL_DELAY_MS)
    intervalId = setInterval(runCheck, CHECK_INTERVAL_MS)
  })

  watch(
    tasks,
    () => {
      if (debounceId !== null) clearTimeout(debounceId)
      debounceId = setTimeout(runCheck, TASKS_CHANGED_DEBOUNCE_MS)
    },
    { deep: true },
  )

  onUnmounted(() => {
    if (intervalId !== null) clearInterval(intervalId)
    if (debounceId !== null) clearTimeout(debounceId)
    timers.forEach((id) => clearTimeout(id))
    timers.clear()
  })
}
