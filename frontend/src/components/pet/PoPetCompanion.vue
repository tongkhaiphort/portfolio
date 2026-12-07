<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { usePoPet, type PoPetPose } from '@/composables/usePoPet'
import { usePoDeadlineReminders } from '@/composables/usePoDeadlineReminders'
import petManifest from '@/assets/pet/clawd-chef/pet.json'
import spriteSheetUrl from '@/assets/pet/clawd-chef/spritesheet.webp'

const props = defineProps<{
  canSpeak?: boolean
}>()

interface SpriteFrame {
  row: number
  col: number
}

type IdleMode = 'walk' | 'look' | 'rest'

// Spritesheet: 1536x2288 = 8 cols x 11 rows of 192x208 px frames (24x26 logical pixels @ 8x)
const CELL_W = 24
const CELL_H = 26

const ROW_SEQUENCES = {
  idle: [0, 1, 2, 3, 4, 5, 6].map((col) => ({ row: 0, col })),
  walkRight: [0, 1, 2, 3, 4, 5, 6, 7].map((col) => ({ row: 1, col })),
  walkLeft: [0, 1, 2, 3, 4, 5, 6, 7].map((col) => ({ row: 2, col })),
  wave: [0, 1, 2, 1, 2, 3].map((col) => ({ row: 3, col })),
  jump: [0, 1, 2, 3, 4].map((col) => ({ row: 4, col })),
  excitedPot: [0, 1, 2, 3, 4, 5, 6, 7].map((col) => ({ row: 5, col })),
  cookStart: [0, 1, 2, 3, 4, 5].map((col) => ({ row: 6, col })),
  cookLoop: [0, 1, 2, 3, 4, 5].map((col) => ({ row: 7, col })),
  cookSparkle: [0, 1, 2, 3, 4, 5].map((col) => ({ row: 8, col })),
  lookAround: [0, 1, 2, 3, 4, 5, 6, 7].map((col) => ({ row: 9, col })),
  curiousError: [5, 6, 7, 6].map((col) => ({ row: 10, col })),
} as const

const POSE_TIMELINE: Record<
  Exclude<PoPetPose, 'idle'>,
  { frames: SpriteFrame[]; stepMs: number; loop: boolean }
> = {
  greeting: {
    frames: [...ROW_SEQUENCES.wave, { row: 0, col: 0 }, { row: 0, col: 1 }],
    stepMs: 135,
    loop: true,
  },
  welcome_back: {
    frames: [...ROW_SEQUENCES.wave, { row: 3, col: 1 }, { row: 3, col: 2 }],
    stepMs: 120,
    loop: true,
  },
  task_started: {
    frames: [...ROW_SEQUENCES.cookStart, ...ROW_SEQUENCES.cookLoop],
    stepMs: 120,
    loop: true,
  },
  task_completed: {
    frames: [
      ...ROW_SEQUENCES.cookSparkle,
      ...ROW_SEQUENCES.jump,
      { row: 8, col: 4 },
      { row: 8, col: 5 },
      { row: 8, col: 4 },
    ],
    stepMs: 115,
    loop: false,
  },
  error: {
    frames: ROW_SEQUENCES.curiousError,
    stepMs: 210,
    loop: true,
  },
  break_reminder: {
    frames: ROW_SEQUENCES.excitedPot,
    stepMs: 125,
    loop: true,
  },
  pet_tapped: {
    frames: [...ROW_SEQUENCES.jump, { row: 3, col: 1 }, { row: 3, col: 2 }],
    stepMs: 105,
    loop: false,
  },
  session_end: {
    frames: ROW_SEQUENCES.wave,
    stepMs: 145,
    loop: true,
  },
  // Waves for attention, then glances around at the due-soon task
  deadline_reminder: {
    frames: [...ROW_SEQUENCES.wave, ...ROW_SEQUENCES.lookAround],
    stepMs: 130,
    loop: true,
  },
}

const WALK_SPEED_PX_PER_SEC = 64
const WALK_FRAME_MS = 115
const LOOK_FRAME_MS = 170
const REST_FRAME_MS = 210
const EDGE_MARGIN = 8

const {
  currentPose,
  speechMessage,
  speechVisible,
  eventSequence,
  reducedMotion,
  triggerPoEvent,
  dismissPoSpeech,
  startActivityMonitors,
} = usePoPet()

usePoDeadlineReminders()

const activeFrame = ref<SpriteFrame>({ row: 0, col: 0 })
const posX = ref(0)
const posY = ref(0)
const spriteScale = ref(4)
const bubbleShift = ref(0)
const bubbleRef = ref<HTMLElement | null>(null)

let eventTimerId: ReturnType<typeof setInterval> | null = null
let rafId: number | null = null
let lastTimestamp = 0
let stopMonitors: (() => void) | null = null

// Idle roaming state machine: walk around the dashboard -> look around / rest -> walk again
let idleMode: IdleMode = 'rest'
let modeElapsed = 0
let modeDuration = 1400
let frameElapsed = 0
let frameIndex = 0
let facing: 'left' | 'right' = 'left'
let targetX = 0
let targetY = 0
let lookRepeats = 1

const spriteWidth = computed(() => CELL_W * spriteScale.value)
const spriteHeight = computed(() => CELL_H * spriteScale.value)

function getBounds(): { minX: number; maxX: number; minY: number; maxY: number } {
  const vw = typeof window === 'undefined' ? 1280 : window.innerWidth
  const vh = typeof window === 'undefined' ? 800 : window.innerHeight
  const topInset = vw <= 640 ? 72 : 84 // keep room for the speech bubble under the top bar
  const minX = EDGE_MARGIN
  const maxX = Math.max(minX, vw - spriteWidth.value - EDGE_MARGIN)
  const minY = topInset
  const maxY = Math.max(minY, vh - spriteHeight.value - EDGE_MARGIN)
  return { minX, maxX, minY, maxY }
}

function updateScale(): void {
  spriteScale.value = typeof window !== 'undefined' && window.innerWidth <= 640 ? 3 : 4
}

function placeAtHome(): void {
  const b = getBounds()
  posX.value = b.maxX - 12
  posY.value = b.maxY
  targetX = posX.value
  targetY = posY.value
}

function clampToBounds(): void {
  const b = getBounds()
  posX.value = Math.min(Math.max(posX.value, b.minX), b.maxX)
  posY.value = Math.min(Math.max(posY.value, b.minY), b.maxY)
  targetX = Math.min(Math.max(targetX, b.minX), b.maxX)
  targetY = Math.min(Math.max(targetY, b.minY), b.maxY)
}

function pickWalkTarget(): void {
  const b = getBounds()
  let nx = posX.value
  let ny = posY.value
  for (let attempt = 0; attempt < 8; attempt += 1) {
    nx = b.minX + Math.random() * (b.maxX - b.minX)
    ny = b.minY + Math.random() * (b.maxY - b.minY)
    if (Math.hypot(nx - posX.value, ny - posY.value) >= 160) break
  }
  targetX = nx
  targetY = ny
}

function enterIdleMode(next: IdleMode): void {
  idleMode = next
  modeElapsed = 0
  frameElapsed = 0
  frameIndex = 0

  if (next === 'walk') {
    pickWalkTarget()
    facing = targetX >= posX.value ? 'right' : 'left'
    const row = facing === 'right' ? ROW_SEQUENCES.walkRight : ROW_SEQUENCES.walkLeft
    activeFrame.value = row[0] ?? { row: 1, col: 0 }
  } else if (next === 'look') {
    lookRepeats = Math.random() < 0.45 ? 2 : 1
    modeDuration = lookRepeats * ROW_SEQUENCES.lookAround.length * LOOK_FRAME_MS
    activeFrame.value = ROW_SEQUENCES.lookAround[0] ?? { row: 9, col: 0 }
  } else {
    modeDuration = 1300 + Math.random() * 1700
    activeFrame.value = ROW_SEQUENCES.idle[0] ?? { row: 0, col: 0 }
  }
}

function chooseModeAfterWalk(): void {
  enterIdleMode(Math.random() < 0.65 ? 'look' : 'rest')
}

function stepIdle(dtMs: number): void {
  modeElapsed += dtMs
  frameElapsed += dtMs

  if (idleMode === 'walk') {
    const dx = targetX - posX.value
    const dy = targetY - posY.value
    const dist = Math.hypot(dx, dy)
    const stride = (WALK_SPEED_PX_PER_SEC * dtMs) / 1000

    if (dist <= stride) {
      posX.value = targetX
      posY.value = targetY
      chooseModeAfterWalk()
      return
    }

    posX.value += (dx / dist) * stride
    posY.value += (dy / dist) * stride
    if (Math.abs(dx) > 6) {
      facing = dx > 0 ? 'right' : 'left'
    }

    if (frameElapsed >= WALK_FRAME_MS) {
      frameElapsed = 0
      frameIndex = (frameIndex + 1) % 8
    }
    const row = facing === 'right' ? ROW_SEQUENCES.walkRight : ROW_SEQUENCES.walkLeft
    activeFrame.value = row[frameIndex] ?? { row: 1, col: 0 }
    return
  }

  if (idleMode === 'look') {
    if (frameElapsed >= LOOK_FRAME_MS) {
      frameElapsed = 0
      frameIndex += 1
    }
    const seq = ROW_SEQUENCES.lookAround
    activeFrame.value = seq[frameIndex % seq.length] ?? { row: 9, col: 0 }
    if (modeElapsed >= modeDuration) {
      enterIdleMode('walk')
    }
    return
  }

  // rest: calm standing / blinking loop
  if (frameElapsed >= REST_FRAME_MS) {
    frameElapsed = 0
    frameIndex += 1
  }
  const idleSeq = ROW_SEQUENCES.idle
  activeFrame.value = idleSeq[frameIndex % idleSeq.length] ?? { row: 0, col: 0 }
  if (modeElapsed >= modeDuration) {
    enterIdleMode('walk')
  }
}

function updateBubbleShift(): void {
  if (!speechVisible.value) {
    bubbleShift.value = 0
    return
  }
  const bubbleWidth = bubbleRef.value?.offsetWidth ?? 0
  if (!bubbleWidth) return
  const vw = window.innerWidth
  const center = posX.value + spriteWidth.value / 2
  const desiredLeft = center - bubbleWidth / 2
  const clampedLeft = Math.min(Math.max(desiredLeft, EDGE_MARGIN), vw - EDGE_MARGIN - bubbleWidth)
  bubbleShift.value = Math.round(clampedLeft - desiredLeft)
}

function tick(timestamp: number): void {
  const dt = lastTimestamp ? Math.min(timestamp - lastTimestamp, 64) : 16
  lastTimestamp = timestamp

  if (!reducedMotion.value && currentPose.value === 'idle') {
    stepIdle(dt)
  }
  updateBubbleShift()

  rafId = requestAnimationFrame(tick)
}

function clearEventTimer(): void {
  if (eventTimerId !== null) {
    clearInterval(eventTimerId)
    eventTimerId = null
  }
}

function startPoseRunner(pose: PoPetPose): void {
  clearEventTimer()

  if (reducedMotion.value) {
    activeFrame.value = { row: 0, col: 0 }
    return
  }

  if (pose === 'idle') {
    // Resume roaming from a calm standing moment; rAF loop drives walking/looking
    enterIdleMode('rest')
    return
  }

  const config = POSE_TIMELINE[pose]
  let idx = 0
  activeFrame.value = config.frames[0] ?? { row: 0, col: 0 }

  eventTimerId = setInterval(() => {
    idx += 1
    if (idx >= config.frames.length) {
      if (config.loop) {
        idx = 0
      } else {
        activeFrame.value = config.frames[config.frames.length - 1] ?? { row: 0, col: 0 }
        clearEventTimer()
        return
      }
    }
    activeFrame.value = config.frames[idx] ?? { row: 0, col: 0 }
  }, config.stepMs)
}

function handleResize(): void {
  updateScale()
  if (reducedMotion.value) {
    placeAtHome()
  } else {
    clampToBounds()
  }
}

watch([currentPose, eventSequence], ([pose]) => {
  startPoseRunner(pose)
})

watch(reducedMotion, (reduced) => {
  if (reduced) {
    clearEventTimer()
    activeFrame.value = { row: 0, col: 0 }
    placeAtHome()
  } else {
    startPoseRunner(currentPose.value)
  }
})

onMounted(() => {
  updateScale()
  placeAtHome()
  stopMonitors = startActivityMonitors(() => props.canSpeak !== false)
  startPoseRunner(currentPose.value)
  window.addEventListener('resize', handleResize, { passive: true })
  rafId = requestAnimationFrame(tick)
})

onUnmounted(() => {
  clearEventTimer()
  if (rafId !== null) {
    cancelAnimationFrame(rafId)
    rafId = null
  }
  window.removeEventListener('resize', handleResize)
  stopMonitors?.()
  stopMonitors = null
})

const dockStyle = computed(() => ({
  '--sprite-scale': String(spriteScale.value),
  transform: `translate3d(${Math.round(posX.value)}px, ${Math.round(posY.value)}px, 0)`,
}))

const spriteStyle = computed(() => ({
  backgroundImage: `url(${spriteSheetUrl})`,
  '--po-col': String(activeFrame.value.col),
  '--po-row': String(activeFrame.value.row),
}))

const bubbleAnchorStyle = computed(() => ({
  '--bubble-shift': `${bubbleShift.value}px`,
}))

function handleTapPo(): void {
  triggerPoEvent('pet_tapped')
}
</script>

<template>
  <aside
    class="po-dock"
    :style="dockStyle"
    :aria-label="`PO (${petManifest.displayName}) virtual coding buddy`"
  >
    <div class="po-bubble-anchor" :style="bubbleAnchorStyle">
      <Transition name="po-bubble-pop">
        <div
          v-if="speechVisible && speechMessage"
          ref="bubbleRef"
          class="po-speech-bubble"
          role="status"
          aria-live="polite"
          @click="dismissPoSpeech"
        >
          <span class="po-speech-text">{{ speechMessage }}</span>
          <span class="po-speech-tail" aria-hidden="true" />
        </div>
      </Transition>
    </div>

    <button
      type="button"
      class="po-pet-btn"
      title="PO — your coding buddy"
      aria-label="PO coding buddy. Tap or click to interact."
      @click="handleTapPo"
    >
      <span class="po-sprite-frame" :style="spriteStyle" aria-hidden="true" />
    </button>
  </aside>
</template>

<style scoped>
.po-dock {
  --sprite-scale: 4;
  position: fixed;
  left: 0;
  top: 0;
  width: calc(24px * var(--sprite-scale));
  height: calc(26px * var(--sprite-scale));
  z-index: 68;
  pointer-events: none;
  background: transparent;
  will-change: transform;
}

.po-pet-btn {
  pointer-events: auto;
  display: block;
  width: 100%;
  height: 100%;
  padding: 0;
  margin: 0;
  border: none;
  background: transparent;
  cursor: pointer;
  user-select: none;
  -webkit-tap-highlight-color: transparent;
  outline: none;
}

.po-pet-btn:focus-visible {
  outline: 2px solid var(--accent-primary, #3b82f6);
  outline-offset: 2px;
  border-radius: 8px;
}

.po-sprite-frame {
  --po-col: 0;
  --po-row: 0;
  display: block;
  width: 100%;
  height: 100%;
  background-color: transparent;
  background-repeat: no-repeat;
  background-size:
    calc(192px * var(--sprite-scale))
    calc(286px * var(--sprite-scale));
  background-position:
    calc(var(--po-col) * -24px * var(--sprite-scale))
    calc(var(--po-row) * -26px * var(--sprite-scale));
  image-rendering: pixelated;
  image-rendering: crisp-edges;
}

/* Speech bubble follows PO and stays inside the viewport */
.po-bubble-anchor {
  --bubble-shift: 0px;
  position: absolute;
  left: 50%;
  bottom: 100%;
  width: max-content;
  max-width: min(250px, calc(100vw - 32px));
  transform: translateX(calc(-50% + var(--bubble-shift)));
  pointer-events: none;
}

.po-speech-bubble {
  pointer-events: auto;
  position: relative;
  margin-bottom: 8px;
  padding: 8px 12px;
  border-radius: 10px;
  background: rgba(20, 22, 31, 0.96);
  border: 2px solid rgba(252, 121, 76, 0.72);
  color: #f8fafc;
  font-size: 13px;
  font-weight: 600;
  line-height: 1.35;
  letter-spacing: 0.01em;
  box-shadow:
    0 10px 24px -6px rgba(0, 0, 0, 0.45),
    0 0 0 1px rgba(255, 255, 255, 0.08) inset;
  cursor: pointer;
}

:root:not([data-theme='dark']) .po-speech-bubble {
  background: #ffffff;
  border: 2px solid #fc794c;
  color: #0f172a;
  box-shadow:
    0 10px 24px -6px rgba(15, 23, 42, 0.18),
    0 2px 6px rgba(252, 121, 76, 0.14);
}

.po-speech-text {
  display: block;
  word-break: break-word;
}

.po-speech-tail {
  position: absolute;
  bottom: -7px;
  left: clamp(14px, calc(50% - var(--bubble-shift) - 5px), calc(100% - 24px));
  width: 10px;
  height: 10px;
  background: inherit;
  border-right: 2px solid rgba(252, 121, 76, 0.72);
  border-bottom: 2px solid rgba(252, 121, 76, 0.72);
  transform: rotate(45deg);
}

:root:not([data-theme='dark']) .po-speech-tail {
  border-right-color: #fc794c;
  border-bottom-color: #fc794c;
}

.po-bubble-pop-enter-active {
  transition: opacity 180ms ease-out, transform 200ms cubic-bezier(0.22, 1, 0.36, 1);
}

.po-bubble-pop-leave-active {
  transition: opacity 160ms ease-in, transform 160ms ease-in;
}

.po-bubble-pop-enter-from,
.po-bubble-pop-leave-to {
  opacity: 0;
  transform: translateY(6px) scale(0.94);
}

@media (prefers-reduced-motion: reduce) {
  .po-bubble-pop-enter-active,
  .po-bubble-pop-leave-active {
    transition: none !important;
  }
}

@media (max-width: 640px) {
  .po-speech-bubble {
    font-size: 12.5px;
    padding: 7px 10px;
  }
}
</style>
