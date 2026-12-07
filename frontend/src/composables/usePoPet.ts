import { computed, ref } from 'vue'

export type PoPetEvent =
  | 'greeting'
  | 'welcome_back'
  | 'task_started'
  | 'task_completed'
  | 'error'
  | 'break_reminder'
  | 'pet_tapped'
  | 'session_end'
  | 'deadline_reminder'

export type PoPetPose = 'idle' | PoPetEvent

const BUBBLE_DURATION_MS = 3000
const AWAY_BREAK_MS = 25_000
const INACTIVE_BREAK_MS = 120_000
const WORK_BREAK_REMINDER_MS = 25 * 60 * 1000

const MORNING_GREETINGS = ['good morning', 'Rise and shine!', 'Coffee’s ready!']
const AFTERNOON_GREETINGS = ['Good afternoon!', 'How’s your day going?']
const EVENING_GREETINGS = ['Good evening!', 'Evening coding session?']
const ANYTIME_GREETINGS = ['hello', 'Hey there!']

const EVENT_MESSAGES: Record<Exclude<PoPetEvent, 'greeting'>, readonly string[]> = {
  welcome_back: ['Welcome back!', 'I saved your seat.', 'There you are!'],
  task_started: ['Let’s do this!', 'One step at a time.', 'I’ll keep you company.'],
  task_completed: ['good', 'Nice work!', 'You did it!', 'That deserves a coffee!'],
  error: ['Let’s try again.', 'We’ll figure it out.', 'Let’s take a look.'],
  break_reminder: ['Coffee break?', 'Time for a stretch!', 'I’ll watch the laptop.'],
  pet_tapped: ['Boop!', 'Hey, that tickles!', 'Careful with my coffee!'],
  session_end: ['See you next time!', 'Rest those eyes.', 'PO signing off.'],
  // Fallbacks only; real deadline reminders pass a task-specific message
  deadline_reminder: ['A deadline is coming up!', 'Heads up, deadline soon!'],
}

const currentPose = ref<PoPetPose>('idle')
const speechMessage = ref('')
const speechVisible = ref(false)
const eventSequence = ref(0)
const reducedMotion = ref(false)
const hasGreetedInSession = ref(false)

let lastSpokenLine: string | null = null
const lastLineByEvent: Partial<Record<PoPetEvent, string>> = {}
let bubbleTimeoutId: ReturnType<typeof setTimeout> | null = null
let hiddenTimestamp: number | null = null
let lastInteractionAt = Date.now()
let workSessionStartedAt = Date.now()
let mountTimestamp = Date.now()

function getGreetingPool(hour: number): string[] {
  let periodLines: string[]
  if (hour >= 5 && hour < 12) {
    periodLines = MORNING_GREETINGS
  } else if (hour >= 12 && hour < 17) {
    periodLines = AFTERNOON_GREETINGS
  } else {
    periodLines = EVENING_GREETINGS
  }
  return [...periodLines, ...ANYTIME_GREETINGS]
}

function pickNonRepeatingLine(event: PoPetEvent, hour = new Date().getHours()): string {
  const pool =
    event === 'greeting' ? getGreetingPool(hour) : [...EVENT_MESSAGES[event]]

  if (pool.length <= 1) {
    return pool[0] ?? 'hello'
  }

  const prevForEvent = lastLineByEvent[event]
  let candidates = pool.filter((line) => line !== lastSpokenLine && line !== prevForEvent)
  if (candidates.length === 0) {
    candidates = pool.filter((line) => line !== lastSpokenLine)
  }
  if (candidates.length === 0) {
    candidates = pool
  }

  const chosen = candidates[Math.floor(Math.random() * candidates.length)] ?? pool[0]!
  lastSpokenLine = chosen
  lastLineByEvent[event] = chosen
  return chosen
}

function clearBubbleTimer(): void {
  if (bubbleTimeoutId !== null) {
    clearTimeout(bubbleTimeoutId)
    bubbleTimeoutId = null
  }
}

export function triggerPoEvent(
  event: PoPetEvent,
  options: { message?: string; durationMs?: number } = {},
): void {
  clearBubbleTimer()

  const line = options.message ?? pickNonRepeatingLine(event)
  if (options.message) {
    lastSpokenLine = options.message
    lastLineByEvent[event] = options.message
  }
  currentPose.value = event
  speechMessage.value = line
  speechVisible.value = true
  eventSequence.value += 1

  if (event === 'break_reminder' || event === 'welcome_back' || event === 'greeting') {
    workSessionStartedAt = Date.now()
  }

  bubbleTimeoutId = setTimeout(() => {
    speechVisible.value = false
    currentPose.value = 'idle'
    bubbleTimeoutId = null
  }, options.durationMs ?? BUBBLE_DURATION_MS)
}

export function triggerPoGreetingIfNeeded(): void {
  if (hasGreetedInSession.value) return
  hasGreetedInSession.value = true
  mountTimestamp = Date.now()
  workSessionStartedAt = Date.now()
  triggerPoEvent('greeting')
}

export function resetPoSessionGreeting(): void {
  hasGreetedInSession.value = false
}

export function dismissPoSpeech(): void {
  clearBubbleTimer()
  speechVisible.value = false
  currentPose.value = 'idle'
}

export function usePoPet() {
  const isAnimating = computed(() => !reducedMotion.value)

  function syncReducedMotion(): (() => void) | undefined {
    if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') {
      return undefined
    }
    const mq = window.matchMedia('(prefers-reduced-motion: reduce)')
    reducedMotion.value = mq.matches
    const onChange = (e: MediaQueryListEvent): void => {
      reducedMotion.value = e.matches
    }
    if (typeof mq.addEventListener === 'function') {
      mq.addEventListener('change', onChange)
      return () => mq.removeEventListener('change', onChange)
    }
    return undefined
  }

  function startActivityMonitors(canSpeak: () => boolean): () => void {
    if (typeof window === 'undefined' || typeof document === 'undefined') {
      return () => {}
    }

    const stopMotionListener = syncReducedMotion()
    mountTimestamp = Date.now()
    lastInteractionAt = Date.now()
    workSessionStartedAt = Date.now()

    const handleUserActivity = (): void => {
      const now = Date.now()
      const wasInactive = now - lastInteractionAt >= INACTIVE_BREAK_MS
      lastInteractionAt = now

      if (
        wasInactive &&
        canSpeak() &&
        now - mountTimestamp > 5000 &&
        currentPose.value === 'idle'
      ) {
        triggerPoEvent('welcome_back')
      }
    }

    const handleVisibilityChange = (): void => {
      if (document.hidden) {
        hiddenTimestamp = Date.now()
        return
      }
      const now = Date.now()
      lastInteractionAt = now
      if (
        hiddenTimestamp !== null &&
        now - hiddenTimestamp >= AWAY_BREAK_MS &&
        canSpeak() &&
        now - mountTimestamp > 5000
      ) {
        triggerPoEvent('welcome_back')
      }
      hiddenTimestamp = null
    }

    const breakCheckInterval = window.setInterval(() => {
      if (!canSpeak() || document.hidden) return
      const now = Date.now()
      const activelyWorking = now - lastInteractionAt < INACTIVE_BREAK_MS
      if (
        activelyWorking &&
        now - workSessionStartedAt >= WORK_BREAK_REMINDER_MS &&
        currentPose.value === 'idle'
      ) {
        triggerPoEvent('break_reminder')
      }
    }, 30_000)

    window.addEventListener('pointerdown', handleUserActivity, { passive: true })
    window.addEventListener('keydown', handleUserActivity, { passive: true })
    document.addEventListener('visibilitychange', handleVisibilityChange)

    return () => {
      stopMotionListener?.()
      window.removeEventListener('pointerdown', handleUserActivity)
      window.removeEventListener('keydown', handleUserActivity)
      document.removeEventListener('visibilitychange', handleVisibilityChange)
      window.clearInterval(breakCheckInterval)
    }
  }

  return {
    currentPose,
    speechMessage,
    speechVisible,
    eventSequence,
    reducedMotion,
    isAnimating,
    triggerPoEvent,
    triggerPoGreetingIfNeeded,
    resetPoSessionGreeting,
    dismissPoSpeech,
    startActivityMonitors,
  }
}
