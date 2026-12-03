<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, ref, watch, type CSSProperties } from 'vue'

export type BlurTextEffect = 'blur' | 'zoom' | 'tilt' | 'focus' | 'drift'
export type BlurTextAnimateBy = 'words' | 'letters'
export type BlurTextDirection = 'top' | 'bottom' | 'left' | 'right'
export type BlurTextStaggerFrom = 'start' | 'center' | 'end' | 'random'
export type BlurTextTrigger = 'view' | 'load' | 'hover' | 'click'

type Snapshot = Record<string, string | number>

interface Props {
  text?: string
  effect?: BlurTextEffect
  animateBy?: BlurTextAnimateBy
  direction?: BlurTextDirection
  staggerFrom?: BlurTextStaggerFrom
  trigger?: BlurTextTrigger
  delay?: number
  stepDuration?: number
  loop?: boolean
  loopDelay?: number
  blur?: number
  distance?: number
  color?: string
  fromColor?: string
  focusOnHover?: boolean
  threshold?: number
  rootMargin?: string
  animationFrom?: Snapshot
  animationTo?: Snapshot[]
  easing?: number[] | string
  className?: string
}

const props = withDefaults(defineProps<Props>(), {
  text: '',
  effect: 'blur',
  animateBy: 'words',
  direction: 'top',
  staggerFrom: 'start',
  trigger: 'view',
  delay: 200,
  stepDuration: 0.35,
  loop: false,
  loopDelay: 2,
  blur: 10,
  distance: 50,
  color: undefined,
  fromColor: undefined,
  focusOnHover: false,
  threshold: 0.1,
  rootMargin: '0px',
  animationFrom: undefined,
  animationTo: undefined,
  easing: undefined,
  className: '',
})

const emit = defineEmits<{
  (e: 'animationComplete'): void
}>()

const AXES: Record<BlurTextDirection, ['x' | 'y', number]> = {
  top: ['y', -1],
  bottom: ['y', 1],
  left: ['x', -1],
  right: ['x', 1],
}

const EASE_OUT = [0.33, 1, 0.68, 1]
const EASE_IN_OUT = [0.65, 0, 0.35, 1]
const EASE_IN = [0.55, 0, 0.9, 0.45]
const CSS_EASE = 'cubic-bezier(0.22, 1, 0.36, 1)'

const blurTo = (px: number): string => `blur(${Math.max(0, px)}px)`

const toCssEasing = (ease: number[] | string | undefined, fallback: number[] | string): string => {
  const target = ease ?? fallback
  if (typeof target === 'string') return target
  if (Array.isArray(target) && target.length === 4) {
    return `cubic-bezier(${target.join(', ')})`
  }
  return CSS_EASE
}

const buildEffect = (
  effect: BlurTextEffect,
  direction: BlurTextDirection,
  blur: number,
  distance: number,
) => {
  const [axis, sign] = AXES[direction] ?? AXES.top
  const b = Math.max(0, blur)
  const d = distance

  if (effect === 'zoom') {
    return {
      from: { filter: blurTo(b * 1.2), opacity: 0, scale: 1.4, [axis]: sign * d * 0.35 } as Snapshot,
      steps: [
        { filter: blurTo(b * 0.2), opacity: 0.9, scale: 0.97, [axis]: -sign * d * 0.03 } as Snapshot,
        { filter: blurTo(0), opacity: 1, scale: 1, [axis]: 0 } as Snapshot,
      ],
      exit: { filter: blurTo(b), opacity: 0, scale: 0.82, [axis]: -sign * d * 0.2 } as Snapshot,
      times: [0, 0.6, 1],
      fade: EASE_OUT,
      settle: 0.5,
      exitEase: EASE_IN,
      origin: undefined,
    }
  }

  if (effect === 'tilt') {
    const rotate = axis === 'y' ? 'rotateX' : 'rotateY'
    const lean = axis === 'y' ? -sign : sign
    return {
      from: {
        filter: blurTo(b),
        opacity: 0,
        [rotate]: lean * 55,
        [axis]: sign * d * 0.5,
        transformPerspective: 600,
      } as Snapshot,
      steps: [
        {
          filter: blurTo(b * 0.15),
          opacity: 0.95,
          [rotate]: -lean * 8,
          [axis]: -sign * d * 0.04,
          transformPerspective: 600,
        } as Snapshot,
        { filter: blurTo(0), opacity: 1, [rotate]: 0, [axis]: 0, transformPerspective: 600 } as Snapshot,
      ],
      exit: {
        filter: blurTo(b),
        opacity: 0,
        [rotate]: -lean * 40,
        [axis]: -sign * d * 0.3,
        transformPerspective: 600,
      } as Snapshot,
      times: [0, 0.6, 1],
      fade: EASE_OUT,
      settle: 0.8,
      origin: {
        transformOrigin: `${axis === 'x' ? (sign < 0 ? '0%' : '100%') : '50%'} ${axis === 'y' ? (sign < 0 ? '0%' : '100%') : '50%'}`,
      },
      exitEase: EASE_IN,
    }
  }

  if (effect === 'focus') {
    const soft: Snapshot = { filter: blurTo(b * 1.4), opacity: 0.32, scale: 1.12 }
    return {
      from: soft,
      steps: [
        { filter: blurTo(b * 0.1), opacity: 0.95, scale: 0.995 } as Snapshot,
        { filter: blurTo(0), opacity: 1, scale: 1 } as Snapshot,
      ],
      exit: soft,
      times: [0, 0.72, 1],
      fade: EASE_IN_OUT,
      settle: 1,
      origin: undefined,
      exitEase: EASE_IN_OUT,
    }
  }

  if (effect === 'drift') {
    const h = direction === 'right' ? 1 : -1
    const v = axis === 'y' ? sign : 0
    return {
      from: { filter: blurTo(b), opacity: 0, x: h * d * 1.6, y: v * d * 0.3, skewX: h * 28 } as Snapshot,
      steps: [
        { filter: blurTo(b * 0.15), opacity: 0.95, x: -h * d * 0.06, y: 0, skewX: -h * 7 } as Snapshot,
        { filter: blurTo(0), opacity: 1, x: 0, y: 0, skewX: 0 } as Snapshot,
      ],
      exit: { filter: blurTo(b), opacity: 0, x: -h * d * 1.2, y: -v * d * 0.2, skewX: h * 20 } as Snapshot,
      times: [0, 0.62, 1],
      fade: EASE_OUT,
      settle: 0.55,
      origin: undefined,
      exitEase: EASE_IN,
    }
  }

  return {
    from: { filter: blurTo(b), opacity: 0, [axis]: sign * d } as Snapshot,
    steps: [
      { filter: blurTo(b / 2), opacity: 0.5, [axis]: (-sign * d) / 10 } as Snapshot,
      { filter: blurTo(0), opacity: 1, [axis]: 0 } as Snapshot,
    ],
    exit: { filter: blurTo(b), opacity: 0, [axis]: -sign * d * 0.6 } as Snapshot,
    times: [0, 0.5, 1],
    fade: CSS_EASE,
    settle: 0.5,
    origin: undefined,
    exitEase: EASE_IN,
  }
}

const snapshotToKeyframe = (snap: Snapshot, colorOverride?: string): Keyframe => {
  const kf: Keyframe = {}
  const transforms: string[] = []

  if (snap.transformPerspective !== undefined) {
    transforms.push(`perspective(${Number(snap.transformPerspective)}px)`)
  }
  if (snap.x !== undefined || snap.y !== undefined) {
    const tx = typeof snap.x === 'number' ? `${snap.x}px` : String(snap.x ?? '0px')
    const ty = typeof snap.y === 'number' ? `${snap.y}px` : String(snap.y ?? '0px')
    transforms.push(`translate3d(${tx}, ${ty}, 0)`)
  }
  if (snap.scale !== undefined) {
    transforms.push(`scale(${snap.scale})`)
  }
  if (snap.rotateX !== undefined) {
    transforms.push(`rotateX(${typeof snap.rotateX === 'number' ? `${snap.rotateX}deg` : snap.rotateX})`)
  }
  if (snap.rotateY !== undefined) {
    transforms.push(`rotateY(${typeof snap.rotateY === 'number' ? `${snap.rotateY}deg` : snap.rotateY})`)
  }
  if (snap.skewX !== undefined) {
    transforms.push(`skewX(${typeof snap.skewX === 'number' ? `${snap.skewX}deg` : snap.skewX})`)
  }

  if (transforms.length > 0) kf.transform = transforms.join(' ')
  if (snap.opacity !== undefined) kf.opacity = Number(snap.opacity)
  if (snap.filter !== undefined) kf.filter = String(snap.filter)
  if (colorOverride !== undefined) kf.color = colorOverride

  return kf
}

const buildRanks = (count: number, staggerFrom: BlurTextStaggerFrom, seedText: string): number[] => {
  const ranks = Array.from({ length: count }, (_, i) => i)
  if (staggerFrom === 'end') return ranks.map((i) => count - 1 - i)
  if (staggerFrom === 'center') {
    const mid = (count - 1) / 2
    const offset = count % 2 === 0 ? 0.5 : 0
    return ranks.map((i) => Math.abs(i - mid) - offset)
  }
  if (staggerFrom === 'random') {
    let seed = 2166136261
    for (let i = 0; i < seedText.length; i++) {
      seed = Math.imul(seed ^ seedText.charCodeAt(i), 16777619) >>> 0
    }
    const next = () => {
      seed = (Math.imul(seed, 1664525) + 1013904223) >>> 0
      return seed / 4294967296
    }
    const order = ranks.slice()
    for (let i = order.length - 1; i > 0; i--) {
      const j = Math.floor(next() * (i + 1))
      const tmp = order[i]!
      order[i] = order[j]!
      order[j] = tmp
    }
    order.forEach((piece, rank) => {
      ranks[piece] = rank
    })
  }
  return ranks
}

interface PieceItem {
  word: number
  content: string
  key: string
}

type Phase = 'from' | 'in' | 'rest' | 'out'

const startPhaseFor = (trigger: BlurTextTrigger): Phase =>
  trigger === 'load' ? 'in' : trigger === 'hover' || trigger === 'click' ? 'rest' : 'from'

const rootRef = ref<HTMLElement | null>(null)
const pieceRefs = ref<Array<HTMLElement | null>>([])
const phase = ref<Phase>(startPhaseFor(props.trigger))
const focusWord = ref(-1)
const settled = ref(phase.value === 'rest')
const engineReady = ref(false)

let intersectionObserver: IntersectionObserver | null = null
let phaseTimer = 0
let activeAnimations: Animation[] = []
let prefersReducedMotion = false

const fx = computed(() => buildEffect(props.effect, props.direction, props.blur, props.distance))
const custom = computed(() => Boolean(props.animationFrom || props.animationTo || props.easing))
const fromSnapshot = computed<Snapshot>(() => props.animationFrom ?? fx.value.from)
const toSnapshots = computed<Snapshot[]>(() => props.animationTo ?? fx.value.steps)
const exitSnapshot = computed<Snapshot>(() => props.animationFrom ?? fx.value.exit)
const restSnapshot = computed<Snapshot>(
  () => toSnapshots.value[toSnapshots.value.length - 1] ?? { opacity: 1, filter: 'blur(0px)' },
)

const stepCount = computed(() => toSnapshots.value.length + 1)
const totalDuration = computed(() => props.stepDuration * Math.max(1, stepCount.value - 1))
const times = computed(() =>
  props.animationTo
    ? Array.from({ length: stepCount.value }, (_, i) => (stepCount.value === 1 ? 0 : i / (stepCount.value - 1)))
    : fx.value.times,
)
const stagger = computed(() => Math.max(0, props.delay) / 1000)
const exitDuration = computed(() => props.stepDuration * 1.3)
const exitStagger = computed(() => stagger.value * 0.4)

const words = computed(() => props.text.split(' '))

const pieces = computed<PieceItem[]>(() => {
  const list: PieceItem[] = []
  words.value.forEach((word, w) => {
    const isLast = w === words.value.length - 1
    if (props.animateBy === 'words') {
      list.push({ word: w, content: isLast ? word : `${word}\u00A0`, key: `word-${w}` })
      return
    }
    Array.from(word).forEach((char, c) =>
      list.push({ word: w, content: char, key: `char-${w}-${c}` }),
    )
    if (!isLast) list.push({ word: w, content: '\u00A0', key: `space-${w}` })
  })
  return list
})

const groups = computed<number[][]>(() => {
  const list: number[][] = words.value.map(() => [])
  pieces.value.forEach((piece, index) => {
    list[piece.word]?.push(index)
  })
  return list
})

const ranks = computed(() => buildRanks(pieces.value.length, props.staggerFrom, props.text))
const maxRank = computed(() => ranks.value.reduce((max, rank) => Math.max(max, rank), 0))

const inTotalMs = computed(
  () =>
    (totalDuration.value * (custom.value ? 1 : Math.max(1, fx.value.settle * 1.4)) +
      maxRank.value * stagger.value) *
    1000,
)
const outTotalMs = computed(() => (exitDuration.value + maxRank.value * exitStagger.value) * 1000)

const setPieceRef = (index: number, el: unknown) => {
  pieceRefs.value[index] = el instanceof HTMLElement ? el : null
}

const clearAnimations = () => {
  activeAnimations.forEach((anim) => {
    try {
      anim.cancel()
    } catch {
      // Ignore canceled animation cleanup error
    }
  })
  activeAnimations = []
}

const applySnapshotToElement = (el: HTMLElement, snap: Snapshot, tintColor?: string) => {
  const kf = snapshotToKeyframe(snap, tintColor)
  el.style.opacity = kf.opacity !== undefined ? String(kf.opacity) : '1'
  el.style.filter = typeof kf.filter === 'string' ? kf.filter : 'none'
  el.style.transform = typeof kf.transform === 'string' ? kf.transform : 'none'
  el.style.color = tintColor ?? ''
}

const runPhaseAnimations = (currentPhase: Phase) => {
  clearAnimations()

  const list = pieces.value
  const elements = pieceRefs.value
  const originStyle = fx.value.origin && !custom.value ? fx.value.origin.transformOrigin : '50% 50%'

  if (prefersReducedMotion) {
    list.forEach((_, idx) => {
      const el = elements[idx]
      if (!el) return
      applySnapshotToElement(el, restSnapshot.value)
    })
    return
  }

  if (currentPhase === 'from') {
    list.forEach((_, idx) => {
      const el = elements[idx]
      if (!el) return
      el.style.transformOrigin = originStyle
      applySnapshotToElement(el, fromSnapshot.value, props.fromColor)
    })
    return
  }

  if (currentPhase === 'rest') {
    list.forEach((_, idx) => {
      const el = elements[idx]
      if (!el) return
      el.style.transformOrigin = originStyle
      applySnapshotToElement(el, restSnapshot.value)
    })
    return
  }

  if (currentPhase === 'in') {
    const durationMs = Math.max(16, totalDuration.value * 1000)
    const easingCss = toCssEasing(props.easing, fx.value.fade)
    const frames = [fromSnapshot.value, ...toSnapshots.value]
    const offsets = times.value

    list.forEach((_, idx) => {
      const el = elements[idx]
      if (!el) return
      const rank = ranks.value[idx] ?? idx
      const delayMs = rank * stagger.value * 1000
      el.style.transformOrigin = originStyle
      applySnapshotToElement(el, fromSnapshot.value, props.fromColor)

      const keyframes: Keyframe[] = frames.map((snap, stepIdx) => {
        const isLast = stepIdx === frames.length - 1
        const colorStep = props.fromColor
          ? stepIdx === 0
            ? props.fromColor
            : isLast
              ? props.color || 'currentColor'
              : undefined
          : undefined
        const kf = snapshotToKeyframe(snap, colorStep)
        const offset = offsets[stepIdx]
        if (offset !== undefined) kf.offset = offset
        return kf
      })

      const anim = el.animate(keyframes, {
        duration: durationMs,
        delay: delayMs,
        easing: easingCss,
        fill: 'forwards',
      })
      activeAnimations.push(anim)
    })
    return
  }

  if (currentPhase === 'out') {
    const durationMs = Math.max(16, exitDuration.value * 1000)
    const easingCss = toCssEasing(props.easing, fx.value.exitEase)

    list.forEach((_, idx) => {
      const el = elements[idx]
      if (!el) return
      const rank = ranks.value[idx] ?? idx
      const delayMs = rank * exitStagger.value * 1000
      el.style.transformOrigin = originStyle

      const keyframes: Keyframe[] = [
        snapshotToKeyframe(restSnapshot.value, props.fromColor ? props.color || 'currentColor' : undefined),
        snapshotToKeyframe(exitSnapshot.value, props.fromColor),
      ]
      const anim = el.animate(keyframes, {
        duration: durationMs,
        delay: delayMs,
        easing: easingCss,
        fill: 'forwards',
      })
      activeAnimations.push(anim)
    })
  }
}

const schedulePhaseEffects = (currentPhase: Phase) => {
  window.clearTimeout(phaseTimer)
  if (currentPhase === 'in') {
    settled.value = false
    phaseTimer = window.setTimeout(() => {
      settled.value = true
      emit('animationComplete')
      if (props.loop) {
        phaseTimer = window.setTimeout(() => {
          phase.value = 'out'
        }, Math.max(0, props.loopDelay) * 1000)
      }
    }, prefersReducedMotion ? 0 : inTotalMs.value)
  } else if (currentPhase === 'rest') {
    settled.value = true
    if (props.loop) {
      phaseTimer = window.setTimeout(() => {
        phase.value = 'out'
      }, Math.max(0, props.loopDelay) * 1000)
    }
  } else if (currentPhase === 'out') {
    settled.value = false
    phaseTimer = window.setTimeout(() => {
      phase.value = 'in'
    }, prefersReducedMotion ? 0 : outTotalMs.value)
  }
}

const setupViewObserver = () => {
  intersectionObserver?.disconnect()
  intersectionObserver = null
  if (phase.value !== 'from' || props.trigger !== 'view') return
  const el = rootRef.value
  if (!el) return

  if (prefersReducedMotion || typeof IntersectionObserver === 'undefined') {
    phase.value = 'in'
    return
  }

  intersectionObserver = new IntersectionObserver(
    ([entry]) => {
      if (entry?.isIntersecting) {
        if (phase.value === 'from') phase.value = 'in'
        intersectionObserver?.disconnect()
        intersectionObserver = null
      }
    },
    { threshold: props.threshold, rootMargin: props.rootMargin },
  )
  intersectionObserver.observe(el)
}

const replay = () => {
  if (phase.value === 'out' || phase.value === 'from') return
  phase.value = 'out'
}

const handleRootEnter = () => {
  if (props.trigger === 'hover' && settled.value) replay()
}

const handleRootClick = () => {
  if (props.trigger === 'click') replay()
}

const wordStyle = (w: number): CSSProperties => {
  if (!props.focusOnHover) return { display: 'inline-flex' }
  const dim = Math.min(6, Math.max(2, props.blur * 0.3))
  const dimmed = focusWord.value !== -1 && focusWord.value !== w
  return {
    display: 'inline-flex',
    filter: dimmed ? `blur(${dim}px)` : 'blur(0px)',
    opacity: dimmed ? 0.3 : 1,
    transition: `filter 0.45s ${CSS_EASE}, opacity 0.45s ${CSS_EASE}`,
  }
}

watch(phase, async (nextPhase) => {
  await nextTick()
  runPhaseAnimations(nextPhase)
  schedulePhaseEffects(nextPhase)
})

watch(
  () => [props.text, props.animateBy, props.trigger],
  async () => {
    window.clearTimeout(phaseTimer)
    clearAnimations()
    pieceRefs.value = []
    phase.value = startPhaseFor(props.trigger)
    await nextTick()
    if (props.trigger === 'view') setupViewObserver()
    runPhaseAnimations(phase.value)
    schedulePhaseEffects(phase.value)
  },
)

onMounted(() => {
  prefersReducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false
  runPhaseAnimations(phase.value)
  engineReady.value = true
  schedulePhaseEffects(phase.value)
  if (props.trigger === 'view') setupViewObserver()
})

onUnmounted(() => {
  window.clearTimeout(phaseTimer)
  intersectionObserver?.disconnect()
  intersectionObserver = null
  clearAnimations()
})
</script>

<template>
  <p
    ref="rootRef"
    :class="['blur-text', { 'blur-text--hidden': phase === 'from' || (!engineReady && phase === 'in') }, className]"
    :style="{
      color: color || undefined,
      cursor: trigger === 'click' ? 'pointer' : undefined,
    }"
    @pointerenter="handleRootEnter"
    @click="handleRootClick"
  >
    <span class="blur-text-sr-only">{{ text }}</span>
    <span
      v-for="(indices, w) in groups"
      :key="`word-${w}`"
      :style="wordStyle(w)"
      @pointerenter="focusOnHover ? (focusWord = w) : undefined"
      @pointerleave="focusOnHover ? (focusWord = -1) : undefined"
    >
      <span
        v-for="idx in indices"
        :key="pieces[idx]?.key ?? idx"
        :ref="(el) => setPieceRef(idx, el)"
        aria-hidden="true"
        class="blur-text-piece"
      >{{ pieces[idx]?.content }}</span>
    </span>
  </p>
</template>

<style scoped>
.blur-text {
  display: flex;
  flex-wrap: wrap;
  margin: 0;
}

.blur-text-sr-only {
  position: absolute;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  border: 0;
  user-select: none;
}

.blur-text-piece {
  display: inline-block;
  will-change: transform, filter, opacity;
}

.blur-text--hidden .blur-text-piece {
  opacity: 0;
}
</style>
