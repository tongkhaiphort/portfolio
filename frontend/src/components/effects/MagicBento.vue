<script lang="ts">
import {
  computed,
  defineComponent,
  getCurrentInstance,
  h,
  nextTick,
  onBeforeUnmount,
  onMounted,
  ref,
  watch,
  type Component,
  type CSSProperties,
  type VNode,
} from 'vue'

export type MagicBentoVisualType =
  | 'analytics'
  | 'dashboard'
  | 'collaboration'
  | 'automation'
  | 'integration'
  | 'security'

export interface MagicBentoItem {
  id?: string | number
  label?: string
  title?: string
  description?: string
  visual?: MagicBentoVisualType | Component | VNode
  href?: string
  target?: string
  rel?: string
  colSpan?: number
  rowSpan?: number
  image?: string
  icon?: Component | VNode | string
  clickable?: boolean
  onClick?: (event: MouseEvent) => void
}

type RgbTuple = [number, number, number]

interface Particle {
  x: number
  y: number
  vx: number
  vy: number
  size: number
  phase: number
  rate: number
}

interface CardState {
  hot: number
  rx: number
  ry: number
  tx: number
  ty: number
  vrx: number
  vry: number
  vtx: number
  vty: number
  press: number
  vpress: number
  stars: number
  particles: Particle[] | null
  active: boolean
  drawn: boolean
  written: Record<string, string>
}

interface CurveShape {
  line: string
  area: string
  samples: [number, number][]
}

const THEMES: Record<'dark' | 'light', Record<string, string | number>> = {
  dark: {
    '--mb-surface': 'linear-gradient(180deg, #1a1820 0%, #121116 100%)',
    '--mb-edge': 'rgba(255, 255, 255, 0.07)',
    '--mb-highlight': 'rgba(255, 255, 255, 0.06)',
    '--mb-shadow': '0 24px 48px -28px rgba(0, 0, 0, 0.85), 0 8px 18px -12px rgba(0, 0, 0, 0.6)',
    '--mb-tile': 'linear-gradient(180deg, #3a3644 0%, #27242f 100%)',
    '--mb-tile-edge': 'rgba(255, 255, 255, 0.07)',
    '--mb-tile-highlight': 'rgba(255, 255, 255, 0.12)',
    '--mb-tile-shadow': '0 4px 10px -4px rgba(0, 0, 0, 0.7)',
    '--mb-well': 'rgba(255, 255, 255, 0.03)',
    '--mb-well-edge': 'rgba(255, 255, 255, 0.06)',
    '--mb-ink': '#f4f4f5',
    '--mb-muted': 'rgba(244, 244, 245, 0.6)',
    '--mb-faint': 'rgba(244, 244, 245, 0.3)',
    '--mb-line': 'rgba(244, 244, 245, 0.1)',
    '--mb-secondary': '#a1a1aa',
    '--mb-secondary-ink': '#121016',
    '--mb-cursor-stroke': 'rgba(18, 16, 22, 0.9)',
    '--mb-ring': 'rgba(18, 16, 22, 0.85)',
    '--mb-focus': 'rgba(244, 244, 245, 0.5)',
    '--mb-glow-alpha': 0.85,
    '--mb-spot-alpha': 0.07,
  },
  light: {
    '--mb-surface': 'linear-gradient(180deg, #ffffff 0%, #f7f7f9 100%)',
    '--mb-edge': 'rgba(24, 24, 27, 0.08)',
    '--mb-highlight': 'rgba(255, 255, 255, 1)',
    '--mb-shadow': '0 24px 48px -30px rgba(24, 24, 27, 0.28), 0 8px 18px -14px rgba(24, 24, 27, 0.16)',
    '--mb-tile': 'linear-gradient(180deg, #ffffff 0%, #f6f6f8 100%)',
    '--mb-tile-edge': 'rgba(24, 24, 27, 0.08)',
    '--mb-tile-highlight': 'rgba(255, 255, 255, 1)',
    '--mb-tile-shadow': '0 4px 10px -5px rgba(24, 24, 27, 0.22)',
    '--mb-well': 'rgba(24, 24, 27, 0.025)',
    '--mb-well-edge': 'rgba(24, 24, 27, 0.06)',
    '--mb-ink': '#18181b',
    '--mb-muted': 'rgba(24, 24, 27, 0.6)',
    '--mb-faint': 'rgba(24, 24, 27, 0.3)',
    '--mb-line': 'rgba(24, 24, 27, 0.08)',
    '--mb-secondary': '#71717a',
    '--mb-secondary-ink': '#ffffff',
    '--mb-cursor-stroke': '#ffffff',
    '--mb-ring': '#ffffff',
    '--mb-focus': 'rgba(24, 24, 27, 0.4)',
    '--mb-glow-alpha': 0.5,
    '--mb-spot-alpha': 0.035,
  },
}

const INK: Record<'dark' | 'light', RgbTuple> = {
  dark: [244, 244, 245],
  light: [24, 24, 27],
}

const MIN_CELL = 150
const MIN_PAIR = 200
const STAGGER = 80
const TILT = 6
const MAGNET = 6

const DEFAULT_ITEMS: MagicBentoItem[] = [
  { title: 'Analytics', description: 'Track user behavior', visual: 'analytics' },
  { title: 'Dashboard', description: 'Centralized data view', visual: 'dashboard' },
  {
    title: 'Collaboration',
    description: 'Work together seamlessly',
    visual: 'collaboration',
    colSpan: 2,
    rowSpan: 2,
  },
  {
    title: 'Automation',
    description: 'Streamline workflows',
    visual: 'automation',
    colSpan: 2,
    rowSpan: 2,
  },
  { title: 'Integration', description: 'Connect favorite tools', visual: 'integration' },
  { title: 'Security', description: 'Enterprise-grade protection', visual: 'security' },
]

const CHART = [3.1, 3.8, 3.5, 4.9, 4.4, 5.8, 5.3, 6.9, 6.5, 8.2, 9.4, 12.4]
const BARS = [42, 58, 49, 71, 63, 88, 76]
const MAX_BAR = Math.max(...BARS)

const STEPS = [
  { label: 'Install', time: '8s' },
  { label: 'Build', time: '12s' },
  { label: 'Test', time: '48s' },
  { label: 'Deploy', time: '9s' },
]

const APPS = [
  { name: 'slack', x: '17%', y: '24%', nx: 17, ny: 24 },
  { name: 'github', x: '83%', y: '24%', nx: 83, ny: 24 },
  { name: 'figma', x: '17%', y: '78%', nx: 17, ny: 78 },
  { name: 'notion', x: '83%', y: '78%', nx: 83, ny: 78 },
] as const

const SECURITY_SETTINGS = [
  { name: 'key', label: 'SSO' },
  { name: 'fingerprint', label: '2FA' },
] as const

const REPLAY = new Set([
  'magic-bento-draw',
  'magic-bento-fade',
  'magic-bento-grow',
  'magic-bento-pop',
  'magic-bento-select',
  'magic-bento-wait',
  'magic-bento-run',
  'magic-bento-check',
  'magic-bento-rail',
  'magic-bento-switch-track',
  'magic-bento-switch-knob',
])

const FLOW = new Set([
  'magic-bento-wait',
  'magic-bento-run',
  'magic-bento-check',
  'magic-bento-rail',
  'magic-bento-fade',
])

const clamp = (value: number, min: number, max: number): number =>
  Math.min(max, Math.max(min, value))

const parseRgb = (value?: string): RgbTuple | null => {
  if (!value) return null
  const text = String(value).trim()
  const hex = /^#?([0-9a-f]{3}|[0-9a-f]{6})$/i.exec(text)
  if (hex && hex[1]) {
    const raw = hex[1]
    const full = raw.length === 3 ? raw.replace(/./g, (digit) => digit + digit) : raw
    return [
      parseInt(full.slice(0, 2), 16),
      parseInt(full.slice(2, 4), 16),
      parseInt(full.slice(4, 6), 16),
    ]
  }
  const numbers = text.match(/[\d.]+/g)
  if (numbers && numbers.length >= 3 && /^(rgba?\(|[\d.\s,]+$)/i.test(text)) {
    return [
      clamp(Math.round(parseFloat(numbers[0] ?? '0')), 0, 255),
      clamp(Math.round(parseFloat(numbers[1] ?? '0')), 0, 255),
      clamp(Math.round(parseFloat(numbers[2] ?? '0')), 0, 255),
    ]
  }
  return null
}

const inkFor = (rgb: RgbTuple): string => {
  const r = rgb[0] / 255
  const g = rgb[1] / 255
  const b = rgb[2] / 255
  return 0.2126 * r + 0.7152 * g + 0.0722 * b > 0.55 ? '#121016' : '#ffffff'
}

const curve = (values: readonly number[], width: number, height: number): CurveShape | null => {
  if (values.length < 2) return null
  const top = 6
  const bottom = 2
  const low = Math.min(...values) * 0.7
  const high = Math.max(...values)
  const spanY = high - low || 1
  const points: [number, number][] = values.map((value, index) => [
    (index / (values.length - 1)) * width,
    top + (1 - (value - low) / spanY) * (height - top - bottom),
  ])
  const count = points.length
  const slopes: number[] = []
  for (let i = 0; i < count - 1; i++) {
    const p0 = points[i]!
    const p1 = points[i + 1]!
    const dx = p1[0] - p0[0] || 1
    slopes.push((p1[1] - p0[1]) / dx)
  }
  const tangents: number[] = points.map((_, i) => {
    if (i === 0) return slopes[0] ?? 0
    if (i === count - 1) return slopes[count - 2] ?? 0
    const prev = slopes[i - 1] ?? 0
    const curr = slopes[i] ?? 0
    return prev * curr > 0 ? (prev + curr) / 2 : 0
  })
  for (let i = 0; i < count - 1; i++) {
    const s = slopes[i] ?? 0
    if (s === 0) {
      tangents[i] = 0
      tangents[i + 1] = 0
      continue
    }
    const a = (tangents[i] ?? 0) / s
    const b = (tangents[i + 1] ?? 0) / s
    const length = a * a + b * b
    if (length > 9) {
      const scale = 3 / Math.sqrt(length)
      tangents[i] = scale * a * s
      tangents[i + 1] = scale * b * s
    }
  }
  const pStart = points[0]!
  let line = `M${pStart[0].toFixed(2)},${pStart[1].toFixed(2)}`
  const samples: [number, number][] = []
  for (let i = 0; i < count - 1; i++) {
    const [x0, y0] = points[i]!
    const [x1, y1] = points[i + 1]!
    const third = (x1 - x0) / 3
    const c1: [number, number] = [x0 + third, y0 + (tangents[i] ?? 0) * third]
    const c2: [number, number] = [x1 - third, y1 - (tangents[i + 1] ?? 0) * third]
    line += ` C${c1[0].toFixed(2)},${c1[1].toFixed(2)} ${c2[0].toFixed(2)},${c2[1].toFixed(2)} ${x1.toFixed(2)},${y1.toFixed(2)}`
    for (let step = 0; step < 12; step++) {
      const t = step / 12
      const u = 1 - t
      samples.push([
        u * u * u * x0 + 3 * u * u * t * c1[0] + 3 * u * t * t * c2[0] + t * t * t * x1,
        u * u * u * y0 + 3 * u * u * t * c1[1] + 3 * u * t * t * c2[1] + t * t * t * y1,
      ])
    }
  }
  samples.push(points[count - 1]!)
  const area = `${line} L${width.toFixed(2)},${height.toFixed(2)} L0,${height.toFixed(2)} Z`
  return { line, area, samples }
}

const sampleAt = (samples: readonly [number, number][], x: number): number => {
  if (samples.length === 0) return 0
  if (samples.length === 1) return samples[0]![1]
  let index = 1
  while (index < samples.length - 1 && samples[index]![0] < x) index++
  const [x0, y0] = samples[index - 1]!
  const [x1, y1] = samples[index]!
  const t = x1 === x0 ? 0 : clamp((x - x0) / (x1 - x0), 0, 1)
  return y0 + (y1 - y0) * t
}

const finite = (animation: Animation): boolean => {
  const timing = animation.effect?.getTiming?.()
  return timing ? timing.iterations !== Infinity : false
}

const nameOf = (animation: Animation): string =>
  (animation as CSSAnimation).animationName || ''

const AnalyticsVisual = defineComponent({
  name: 'MagicBentoAnalyticsVisual',
  setup() {
    const chartRef = ref<HTMLElement | null>(null)
    const plotRef = ref<HTMLElement | null>(null)
    const scrubRef = ref<HTMLElement | null>(null)
    const dotRef = ref<HTMLElement | null>(null)
    const valueRef = ref<HTMLElement | null>(null)
    const noteRef = ref<HTMLElement | null>(null)
    const size = ref<{ width: number; height: number } | null>(null)
    let observer: ResizeObserver | null = null

    const shape = computed(() =>
      size.value && size.value.width > 4 && size.value.height > 4
        ? curve(CHART, size.value.width, size.value.height)
        : null,
    )

    onMounted(() => {
      const plot = plotRef.value
      if (!plot) return
      const update = () => {
        const next = { width: plot.clientWidth, height: plot.clientHeight }
        if (
          !size.value ||
          size.value.width !== next.width ||
          size.value.height !== next.height
        ) {
          size.value = next
        }
      }
      update()
      observer = new ResizeObserver(update)
      observer.observe(plot)
    })

    onBeforeUnmount(() => {
      observer?.disconnect()
      observer = null
    })

    const scrub = (event: PointerEvent) => {
      const s = shape.value
      const plot = plotRef.value
      const chart = chartRef.value
      const line = scrubRef.value
      const dot = dotRef.value
      const label = valueRef.value
      const note = noteRef.value
      if (!s || !plot || !chart || !line || !dot || !label || !note) return
      const rect = plot.getBoundingClientRect()
      const x = clamp(event.clientX - rect.left, 0, rect.width)
      const y = sampleAt(s.samples, x)
      const position = (x / Math.max(1, rect.width)) * (CHART.length - 1)
      const index = Math.floor(position)
      const next = Math.min(CHART.length - 1, index + 1)
      const startVal = CHART[index] ?? 0
      const endVal = CHART[next] ?? startVal
      const value = startVal + (endVal - startVal) * (position - index)
      chart.dataset.scrub = ''
      line.style.transform = `translateX(${x.toFixed(1)}px)`
      dot.style.transform = `translateY(${y.toFixed(1)}px)`
      label.textContent = `${value.toFixed(1)}k`
      note.textContent = `Oct ${Math.round(position) + 1}`
    }

    const rest = () => {
      if (chartRef.value) delete chartRef.value.dataset.scrub
      const peakValue = CHART[CHART.length - 1] ?? 12.4
      if (valueRef.value) valueRef.value.textContent = `${peakValue.toFixed(1)}k`
      if (noteRef.value) noteRef.value.textContent = '+18%'
    }

    return () => {
      const s = shape.value
      const dims = size.value
      const peakValue = CHART[CHART.length - 1] ?? 12.4
      return h(
        'div',
        {
          ref: chartRef,
          class: 'magic-bento__chart',
          onPointermove: scrub,
          onPointerdown: scrub,
          onPointerleave: rest,
        },
        [
          h('div', { class: 'magic-bento__figure' }, [
            h('span', { ref: valueRef, class: 'magic-bento__figure-value' }, `${peakValue.toFixed(1)}k`),
            h('span', { ref: noteRef, class: 'magic-bento__figure-note' }, '+18%'),
          ]),
          h('div', { ref: plotRef, class: 'magic-bento__plot' }, [
            s && dims
              ? h(
                  'svg',
                  {
                    viewBox: `0 0 ${dims.width} ${dims.height}`,
                    'aria-hidden': 'true',
                  },
                  [
                    h('path', { class: 'magic-bento__chart-area', d: s.area }),
                    h('path', {
                      class: 'magic-bento__chart-line',
                      d: s.line,
                      pathLength: '1',
                    }),
                  ],
                )
              : null,
            h('span', { ref: scrubRef, class: 'magic-bento__scrub' }, [
              h('span', { ref: dotRef, class: 'magic-bento__scrub-dot' }),
            ]),
          ]),
        ],
      )
    }
  },
})
</script>

<script setup lang="ts">
const props = withDefaults(
  defineProps<{
    items?: MagicBentoItem[]
    columns?: number
    rowHeight?: number
    gap?: number
    radius?: number
    theme?: 'dark' | 'light'
    glowColor?: string
    textAutoHide?: boolean
    enableBorderGlow?: boolean
    enableSpotlight?: boolean
    spotlightRadius?: number
    enableStars?: boolean
    particleCount?: number
    enableTilt?: boolean
    enableMagnetism?: boolean
    clickEffect?: boolean
    intro?: boolean
    disableAnimations?: boolean
    className?: string
    customStyle?: CSSProperties
  }>(),
  {
    items: () => DEFAULT_ITEMS.map((item) => ({ ...item })),
    columns: 4,
    rowHeight: 200,
    gap: 12,
    radius: 20,
    theme: 'dark',
    textAutoHide: true,
    enableBorderGlow: true,
    enableSpotlight: true,
    spotlightRadius: 300,
    enableStars: false,
    particleCount: 24,
    enableTilt: false,
    enableMagnetism: false,
    clickEffect: true,
    intro: true,
    disableAnimations: false,
    className: '',
  },
)

const emit = defineEmits<{
  (e: 'itemClick', item: MagicBentoItem, index: number): void
}>()

const instance = getCurrentInstance()
const rootRef = ref<HTMLElement | null>(null)
const cellRefs: Array<HTMLElement | null> = []
const cardRefs: Array<HTMLElement | null> = []
const starRefs: Array<HTMLCanvasElement | null> = []

const cols = ref(Math.max(1, Math.round(props.columns)))
const prefersReducedMotion = ref(
  typeof window !== 'undefined' &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches,
)

const palette = computed<'dark' | 'light'>(() => (props.theme === 'light' ? 'light' : 'dark'))
const glow = computed<RgbTuple>(() => parseRgb(props.glowColor) ?? INK[palette.value])
const accent = computed<RgbTuple>(() => parseRgb(props.glowColor) ?? INK[palette.value])
const motionEnabled = computed(() => !props.disableAnimations && !prefersReducedMotion.value)
const introEnabled = computed(() => motionEnabled.value && props.intro)

const hasItemClickListener = computed(() =>
  Boolean(instance?.vnode.props && 'onItemClick' in instance.vnode.props),
)

const spanCols = computed(() => Math.max(1, cols.value))

const gridStyle = computed<CSSProperties>(() => {
  const pal = palette.value
  const corner = Math.max(0, props.radius)
  const span = spanCols.value
  const rowH = Math.max(40, props.rowHeight)
  const gpx = Math.max(0, props.gap)
  const spot = Math.max(40, props.spotlightRadius)
  const g = glow.value
  const acc = accent.value

  return {
    ...THEMES[pal],
    '--mb-glow-rgb': g.join(', '),
    '--mb-accent-rgb': acc.join(', '),
    '--mb-accent-ink': inkFor(acc),
    '--mb-radius': `${corner}px`,
    '--mb-inner-radius': `${Math.round(clamp(corner * 0.5, 6, 12))}px`,
    '--mb-pad': `${Math.round(clamp(corner * 0.85, 14, 20))}px`,
    '--mb-spot-size': `${spot}px`,
    '--mb-border-size': `${Math.round(spot * 0.75)}px`,
    gridTemplateColumns: `repeat(${span}, minmax(0, 1fr))`,
    gridAutoRows: span === 1 ? `minmax(${rowH}px, auto)` : `${rowH}px`,
    gap: `${gpx}px`,
    ...props.customStyle,
  } as CSSProperties
})

function setCellRef(el: unknown, index: number): void {
  cellRefs[index] = el instanceof HTMLElement ? el : null
}

function setCardRef(el: unknown, index: number): void {
  cardRefs[index] = el instanceof HTMLElement ? el : null
}

function setStarRef(el: unknown, index: number): void {
  starRefs[index] = el instanceof HTMLCanvasElement ? el : null
}

function isBuiltInVisual(visual: MagicBentoItem['visual']): visual is MagicBentoVisualType {
  return (
    visual === 'analytics' ||
    visual === 'dashboard' ||
    visual === 'collaboration' ||
    visual === 'automation' ||
    visual === 'integration' ||
    visual === 'security'
  )
}

function isItemClickable(entry: MagicBentoItem): boolean {
  return Boolean(entry.href || entry.onClick || entry.clickable || hasItemClickListener.value)
}

function cellGridStyle(entry: MagicBentoItem): CSSProperties {
  const colSpan = Math.min(spanCols.value, Math.max(1, Math.round(entry.colSpan ?? 1)))
  const rowSpan = Math.max(1, Math.round(entry.rowSpan ?? 1))
  return {
    gridColumn: `span ${colSpan}`,
    gridRow: `span ${rowSpan}`,
  }
}

function handleCardClick(event: MouseEvent, entry: MagicBentoItem, index: number): void {
  if (!isItemClickable(entry)) return
  entry.onClick?.(event)
  emit('itemClick', entry, index)
}

let engineSync: (() => void) | null = null
let engineCleanup: (() => void) | null = null

function updateCols(root: HTMLElement): void {
  const width = root.clientWidth
  if (width <= 0) return
  const targetCols = Math.max(1, Math.round(props.columns))
  const gapPx = Math.max(0, props.gap)
  const cellWidth = (count: number) => (width - gapPx * (count - 1)) / count
  cols.value =
    cellWidth(targetCols) >= MIN_CELL
      ? targetCols
      : targetCols >= 2 && cellWidth(2) >= MIN_PAIR
        ? 2
        : 1
}

onMounted(() => {
  const root = rootRef.value
  if (!root) return

  const mediaQuery = window.matchMedia('(prefers-reduced-motion: reduce)')
  prefersReducedMotion.value = mediaQuery.matches
  const onMotionPrefChange = (e: MediaQueryListEvent) => {
    prefersReducedMotion.value = e.matches
  }
  mediaQuery.addEventListener('change', onMotionPrefChange)

  const pointer = { x: -1e5, y: -1e5, inside: false, down: -1 }
  const light = { x: -1e5, y: -1e5, near: 0, ready: false }
  const states: CardState[] = []
  const wave = { x: 0, y: 0, t: -1, duration: 1.1, reach: 800 }
  let rects: Array<DOMRect | null> = []
  let bounds: DOMRect | null = null
  let dirty = true
  let raf = 0
  let last = 0
  let visible = true
  let entered = !introEnabled.value
  let settleTimer = 0
  let introTimer = 0
  const lastFlow: number[] = []

  const stateFor = (index: number): CardState => {
    let existing = states[index]
    if (!existing) {
      existing = {
        hot: 0,
        rx: 0,
        ry: 0,
        tx: 0,
        ty: 0,
        vrx: 0,
        vry: 0,
        vtx: 0,
        vty: 0,
        press: 1,
        vpress: 0,
        stars: 0,
        particles: null,
        active: false,
        drawn: false,
        written: {},
      }
      states[index] = existing
    }
    return existing
  }

  const write = (element: HTMLElement, state: CardState, name: string, value: string) => {
    if (state.written[name] === value) return
    state.written[name] = value
    element.style.setProperty(name, value)
  }

  const measure = () => {
    dirty = false
    bounds = root.getBoundingClientRect()
    const count = props.items.length
    cellRefs.length = count
    cardRefs.length = count
    starRefs.length = count
    rects = cellRefs.map((cell) => (cell ? cell.getBoundingClientRect() : null))
    const ratio = Math.min(window.devicePixelRatio || 1, 2)
    starRefs.forEach((canvas, index) => {
      const rect = rects[index]
      if (!canvas || !rect) return
      const width = Math.max(1, Math.round(rect.width * ratio))
      const height = Math.max(1, Math.round(rect.height * ratio))
      if (canvas.width !== width || canvas.height !== height) {
        canvas.width = width
        canvas.height = height
      }
    })
  }

  const seed = (index: number, rect: DOMRect): Particle[] => {
    const count = clamp(Math.round(props.particleCount), 0, 120)
    const state = stateFor(index)
    if (state.particles && state.particles.length === count) return state.particles
    state.particles = Array.from({ length: count }, () => ({
      x: Math.random() * rect.width,
      y: Math.random() * rect.height,
      vx: (Math.random() - 0.5) * 6,
      vy: -4 - Math.random() * 10,
      size: 0.6 + Math.random() * 1.1,
      phase: Math.random() * Math.PI * 2,
      rate: 1.2 + Math.random() * 2.4,
    }))
    return state.particles
  }

  const drawStars = (
    index: number,
    rect: DOMRect,
    state: CardState,
    lx: number,
    ly: number,
    dt: number,
    now: number,
  ) => {
    const canvas = starRefs[index]
    if (!canvas) return
    const context = canvas.getContext('2d')
    if (!context) return
    const ratio = canvas.width / Math.max(1, rect.width)
    context.setTransform(1, 0, 0, 1, 0, 0)
    context.clearRect(0, 0, canvas.width, canvas.height)
    if (state.stars < 0.004) return
    const particles = seed(index, rect)
    const reach = Math.max(40, props.spotlightRadius) * 0.75
    const [r, g, b] = glow.value
    context.setTransform(ratio, 0, 0, ratio, 0, 0)
    for (const particle of particles) {
      particle.x += particle.vx * dt
      particle.y += particle.vy * dt
      if (particle.y < -4) {
        particle.y = rect.height + 4
        particle.x = Math.random() * rect.width
      }
      if (particle.x < -4) particle.x = rect.width + 4
      if (particle.x > rect.width + 4) particle.x = -4
      const distance = Math.hypot(particle.x - lx, particle.y - ly) / reach
      if (distance >= 1) continue
      const falloff = 1 - distance * distance * (3 - 2 * distance)
      const twinkle = 0.55 + 0.45 * Math.sin(now * 0.001 * particle.rate + particle.phase)
      const alpha = state.stars * falloff * twinkle
      if (alpha < 0.01) continue
      context.fillStyle = `rgba(${r}, ${g}, ${b}, ${alpha.toFixed(3)})`
      context.beginPath()
      context.arc(particle.x, particle.y, particle.size, 0, Math.PI * 2)
      context.fill()
    }
  }

  const replay = (card: HTMLElement, filter: Set<string>) => {
    if (!motionEnabled.value || !card.getAnimations) return
    for (const animation of card.getAnimations({ subtree: true })) {
      if (!filter.has(nameOf(animation)) || !finite(animation)) continue
      const target = animation.effect instanceof KeyframeEffect ? animation.effect.target : null
      if (target instanceof Element && target.classList.contains('magic-bento__cursor')) continue
      animation.currentTime = 0
      animation.play()
    }
  }

  const startWave = (x: number, y: number, duration: number) => {
    if (!motionEnabled.value || !bounds) return
    wave.x = x
    wave.y = y
    wave.t = 0
    wave.duration = duration
    wave.reach =
      Math.max(
        Math.hypot(x - bounds.left, y - bounds.top),
        Math.hypot(x - bounds.right, y - bounds.top),
        Math.hypot(x - bounds.left, y - bounds.bottom),
        Math.hypot(x - bounds.right, y - bounds.bottom),
      ) + 140
  }

  const stepSpring = (
    val: number,
    vel: number,
    target: number,
    steps: number,
    hStep: number,
  ): [number, number, boolean] => {
    let nextVal = val
    let nextVel = vel
    for (let step = 0; step < steps; step++) {
      nextVel += (170 * (target - nextVal) - 20 * nextVel) * hStep
      nextVal += nextVel * hStep
    }
    if (Math.abs(target - nextVal) < 0.002 && Math.abs(nextVel) < 0.01) {
      return [target, 0, false]
    }
    return [nextVal, nextVel, true]
  }

  const frame = (now: number) => {
    raf = 0
    const dt = Math.min(0.05, (now - last) / 1000 || 0)
    last = now
    if (dirty) measure()

    const motion = motionEnabled.value
    const spotRadius = Math.max(40, props.spotlightRadius)
    let busy = false

    const margin = spotRadius * 0.5
    const near =
      pointer.inside &&
      bounds &&
      pointer.x > bounds.left - margin &&
      pointer.x < bounds.right + margin &&
      pointer.y > bounds.top - margin &&
      pointer.y < bounds.bottom + margin
        ? 1
        : 0

    if (!light.ready && near) {
      light.x = pointer.x
      light.y = pointer.y
      light.ready = true
    }

    const follow = 1 - Math.exp(-dt / 0.05)
    light.x += (pointer.x - light.x) * follow
    light.y += (pointer.y - light.y) * follow
    const fade = 1 - Math.exp(-dt / (near > light.near ? 0.12 : 0.4))
    light.near += (near - light.near) * fade
    if (Math.abs(near - light.near) < 0.002) light.near = near
    else busy = true
    if (Math.abs(pointer.x - light.x) + Math.abs(pointer.y - light.y) > 0.3) busy = true

    let waveRadius = 0
    let waveAlpha = 0
    if (wave.t >= 0) {
      wave.t += dt
      const progress = Math.min(1, wave.t / wave.duration)
      waveRadius = wave.reach * (1 - Math.pow(1 - progress, 2.2))
      waveAlpha = Math.pow(1 - progress, 1.3)
      if (progress >= 1) {
        wave.t = -1
        waveAlpha = 0
      } else {
        busy = true
      }
    }

    cardRefs.forEach((card, index) => {
      const rect = rects[index]
      if (!card || !rect) return
      const state = stateFor(index)
      const lx = light.x - rect.left
      const ly = light.y - rect.top
      const px = pointer.x - rect.left
      const py = pointer.y - rect.top
      const inside =
        pointer.inside && entered && px >= 0 && py >= 0 && px <= rect.width && py <= rect.height

      if (inside !== state.active) {
        state.active = inside
        if (inside) {
          card.dataset.active = ''
          if (now - (lastFlow[index] ?? -1e9) > 3200 && card.querySelector('.magic-bento__steps')) {
            lastFlow[index] = now
            replay(card, FLOW)
          }
        } else {
          delete card.dataset.active
        }
      }

      const hotTarget = inside && props.enableSpotlight ? 1 : 0
      state.hot += (hotTarget - state.hot) * (1 - Math.exp(-dt / (hotTarget > state.hot ? 0.14 : 0.32)))
      if (Math.abs(hotTarget - state.hot) < 0.002) state.hot = hotTarget
      else busy = true

      const u = clamp(px / Math.max(1, rect.width), 0, 1) - 0.5
      const v = clamp(py / Math.max(1, rect.height), 0, 1) - 0.5
      const tilt = inside && props.enableTilt && motion
      const magnet = inside && props.enableMagnetism && motion

      const steps = Math.max(1, Math.ceil(dt / (1 / 240)))
      const hStep = dt / steps

      const [nextRx, nextVrx, busyRx] = stepSpring(state.rx, state.vrx, tilt ? -v * 2 * TILT : 0, steps, hStep)
      const [nextRy, nextVry, busyRy] = stepSpring(state.ry, state.vry, tilt ? u * 2 * TILT : 0, steps, hStep)
      const [nextTx, nextVtx, busyTx] = stepSpring(state.tx, state.vtx, magnet ? u * 2 * MAGNET : 0, steps, hStep)
      const [nextTy, nextVty, busyTy] = stepSpring(state.ty, state.vty, magnet ? v * 2 * MAGNET : 0, steps, hStep)
      state.rx = nextRx
      state.vrx = nextVrx
      state.ry = nextRy
      state.vry = nextVry
      state.tx = nextTx
      state.vtx = nextVtx
      state.ty = nextTy
      state.vty = nextVty
      if (busyRx || busyRy || busyTx || busyTy) busy = true

      const pressTarget = pointer.down === index && props.clickEffect && motion ? 0.985 : 1
      for (let step = 0; step < steps; step++) {
        state.vpress += (420 * (pressTarget - state.press) - 28 * state.vpress) * hStep
        state.press += state.vpress * hStep
      }
      if (Math.abs(pressTarget - state.press) < 0.0002 && Math.abs(state.vpress) < 0.001) {
        state.press = pressTarget
        state.vpress = 0
      } else {
        busy = true
      }

      write(card, state, '--mb-x', `${lx.toFixed(1)}px`)
      write(card, state, '--mb-y', `${ly.toFixed(1)}px`)
      write(card, state, '--mb-near', (props.enableBorderGlow ? light.near : 0).toFixed(3))
      write(card, state, '--mb-hot', state.hot.toFixed(3))
      write(card, state, '--mb-rx', `${state.rx.toFixed(3)}deg`)
      write(card, state, '--mb-ry', `${state.ry.toFixed(3)}deg`)
      write(card, state, '--mb-tx', `${state.tx.toFixed(2)}px`)
      write(card, state, '--mb-ty', `${state.ty.toFixed(2)}px`)
      write(card, state, '--mb-press', state.press.toFixed(4))
      write(card, state, '--mb-wx', `${(wave.x - rect.left).toFixed(1)}px`)
      write(card, state, '--mb-wy', `${(wave.y - rect.top).toFixed(1)}px`)
      write(card, state, '--mb-wr', `${waveRadius.toFixed(1)}px`)
      write(card, state, '--mb-wa', waveAlpha.toFixed(3))

      if (props.enableStars && starRefs[index]) {
        const starTarget = inside && motion ? 1 : 0
        state.stars += (starTarget - state.stars) * (1 - Math.exp(-dt / (starTarget ? 0.3 : 0.5)))
        if (state.stars < 0.004 && !starTarget) state.stars = 0
        if (state.stars > 0 || starTarget) {
          drawStars(index, rect, state, lx, ly, dt, now)
          state.drawn = true
          busy = true
        } else if (state.drawn) {
          drawStars(index, rect, state, lx, ly, dt, now)
          state.drawn = false
        }
      }
    })

    if (busy && visible) raf = requestAnimationFrame(frame)
  }

  const wake = () => {
    if (raf || !visible) return
    last = performance.now()
    raf = requestAnimationFrame(frame)
  }

  const cardIndex = (target: EventTarget | null): number => {
    if (!(target instanceof Element)) return -1
    const card = target.closest('.magic-bento__card')
    return card instanceof HTMLElement ? cardRefs.indexOf(card) : -1
  }

  const onPointerMove = (event: PointerEvent) => {
    pointer.x = event.clientX
    pointer.y = event.clientY
    pointer.inside = true
    wake()
  }

  const onPointerOut = (event: PointerEvent) => {
    if (event.relatedTarget) return
    pointer.inside = false
    pointer.down = -1
    wake()
  }

  const onPointerDown = (event: PointerEvent) => {
    pointer.x = event.clientX
    pointer.y = event.clientY
    pointer.inside = true
    pointer.down = cardIndex(event.target)
    wake()
  }

  const release = () => {
    if (pointer.down < 0) return
    pointer.down = -1
    wake()
  }

  const activate = (index: number, x: number, y: number) => {
    const card = cardRefs[index]
    if (!card) return
    if (props.clickEffect) {
      if (dirty) measure()
      startWave(x, y, 1.1)
      replay(card, REPLAY)
      lastFlow[index] = performance.now()
    }
    wake()
  }

  const onClick = (event: MouseEvent) => {
    const index = cardIndex(event.target)
    const card = cardRefs[index]
    if (!card) return
    if (event.detail === 0) {
      const rect = card.getBoundingClientRect()
      activate(index, rect.left + rect.width / 2, rect.top + rect.height / 2)
    } else {
      activate(index, event.clientX, event.clientY)
    }
  }

  const onKeyDown = (event: KeyboardEvent) => {
    if (event.key !== 'Enter' && event.key !== ' ') return
    const card = cardRefs[cardIndex(event.target)]
    if (!card || event.target !== card || card.tagName === 'A') return
    event.preventDefault()
    card.click()
  }

  const onScroll = () => {
    dirty = true
    wake()
  }

  updateCols(root)
  const resizeObserver = new ResizeObserver(() => {
    updateCols(root)
    dirty = true
    wake()
  })
  resizeObserver.observe(root)

  const enter = () => {
    entered = true
    let order = 0
    cellRefs.forEach((cell) => {
      if (!cell) return
      cell.style.setProperty('--mb-delay', `${order++ * STAGGER}ms`)
      cell.dataset.state = 'in'
    })
    if (dirty) measure()
    introTimer = window.setTimeout(() => {
      if (bounds) startWave(bounds.left, bounds.top, 1.7)
      wake()
    }, 260)
    settleTimer = window.setTimeout(() => {
      cellRefs.forEach((cell) => cell?.style.setProperty('--mb-delay', '0ms'))
    }, order * STAGGER + 2600)
    wake()
  }

  let gate: IntersectionObserver | null = null
  if (introEnabled.value && typeof IntersectionObserver !== 'undefined') {
    gate = new IntersectionObserver(
      (entries, observer) => {
        if (!entries.some((entry) => entry.isIntersecting)) return
        observer.disconnect()
        enter()
      },
      { threshold: 0.15 },
    )
    gate.observe(root)
  } else {
    cellRefs.forEach((cell) => {
      if (!cell) return
      cell.style.setProperty('--mb-delay', '0ms')
      cell.dataset.state = 'in'
    })
    if (motionEnabled.value && root.getAnimations) {
      for (const animation of root.getAnimations({ subtree: true })) {
        if (REPLAY.has(nameOf(animation)) && finite(animation)) animation.finish()
      }
    }
  }

  const visibility = new IntersectionObserver((entries) => {
    visible = entries.some((entry) => entry.isIntersecting)
    if (visible) {
      dirty = true
      wake()
    }
  })
  visibility.observe(root)

  window.addEventListener('pointermove', onPointerMove, { passive: true })
  window.addEventListener('pointerdown', onPointerDown, { passive: true })
  window.addEventListener('pointerup', release, { passive: true })
  window.addEventListener('pointercancel', release, { passive: true })
  window.addEventListener('scroll', onScroll, { passive: true, capture: true })
  window.addEventListener('resize', onScroll, { passive: true })
  document.addEventListener('pointerout', onPointerOut)
  root.addEventListener('click', onClick)
  root.addEventListener('keydown', onKeyDown)

  engineSync = () => {
    updateCols(root)
    cellRefs.forEach((cell) => {
      if (!cell || (!entered && introEnabled.value)) return
      if (cell.dataset.state !== 'in') {
        cell.style.setProperty('--mb-delay', '0ms')
        cell.dataset.state = 'in'
      }
    })
    dirty = true
    wake()
  }

  engineCleanup = () => {
    cancelAnimationFrame(raf)
    window.clearTimeout(settleTimer)
    window.clearTimeout(introTimer)
    gate?.disconnect()
    visibility.disconnect()
    resizeObserver.disconnect()
    mediaQuery.removeEventListener('change', onMotionPrefChange)
    window.removeEventListener('pointermove', onPointerMove)
    window.removeEventListener('pointerdown', onPointerDown)
    window.removeEventListener('pointerup', release)
    window.removeEventListener('pointercancel', release)
    window.removeEventListener('scroll', onScroll, { capture: true })
    window.removeEventListener('resize', onScroll)
    document.removeEventListener('pointerout', onPointerOut)
    root.removeEventListener('click', onClick)
    root.removeEventListener('keydown', onKeyDown)
    engineSync = null
  }
})

watch(
  () => [
    props.items,
    props.columns,
    props.rowHeight,
    props.gap,
    props.radius,
    props.enableStars,
    props.enableSpotlight,
    props.enableBorderGlow,
    props.theme,
    props.glowColor,
  ],
  async () => {
    await nextTick()
    engineSync?.()
  },
  { flush: 'post' },
)

onBeforeUnmount(() => {
  engineCleanup?.()
  engineCleanup = null
})
</script>

<template>
  <div
    ref="rootRef"
    :class="['magic-bento', className]"
    :data-autohide="textAutoHide ? '' : undefined"
    :data-motion="motionEnabled ? '' : undefined"
    :data-intro="introEnabled ? '' : undefined"
    :style="gridStyle"
  >
    <div
      v-for="(entry, index) in items"
      :key="entry.id ?? index"
      :ref="(el) => setCellRef(el, index)"
      class="magic-bento__cell"
      :style="cellGridStyle(entry)"
    >
      <component
        :is="entry.href ? 'a' : 'div'"
        :ref="(el: unknown) => setCardRef(el, index)"
        class="magic-bento__card"
        :data-clickable="isItemClickable(entry) ? '' : undefined"
        :data-image="entry.image ? '' : undefined"
        :href="entry.href"
        :target="entry.href ? entry.target : undefined"
        :rel="entry.href ? entry.rel : undefined"
        :role="!entry.href && isItemClickable(entry) ? 'button' : undefined"
        :tabindex="!entry.href && isItemClickable(entry) ? 0 : undefined"
        :aria-label="!entry.href && isItemClickable(entry) ? entry.title : undefined"
        @click="(e: MouseEvent) => handleCardClick(e, entry, index)"
      >
        <img
          v-if="entry.image"
          class="magic-bento__image"
          :src="entry.image"
          alt=""
          draggable="false"
        />
        <span v-if="entry.image" class="magic-bento__scrim" />
        <span v-if="enableSpotlight" class="magic-bento__light" />
        <canvas
          v-if="enableStars"
          :ref="(el) => setStarRef(el, index)"
          class="magic-bento__stars"
          aria-hidden="true"
        />

        <div class="magic-bento__content">
          <slot :name="`content-${index}`" :item="entry" :index="index">
            <div v-if="entry.icon || entry.label || $slots[`icon-${index}`]" class="magic-bento__header">
              <span v-if="entry.icon || $slots[`icon-${index}`]" class="magic-bento__icon">
                <slot :name="`icon-${index}`" :item="entry">
                  <span v-if="typeof entry.icon === 'string'">{{ entry.icon }}</span>
                  <component :is="entry.icon" v-else />
                </slot>
              </span>
              <span v-if="entry.label" class="magic-bento__label">{{ entry.label }}</span>
            </div>

            <div v-if="entry.visual || $slots[`visual-${index}`]" class="magic-bento__visual" aria-hidden="true">
              <slot :name="`visual-${index}`" :item="entry">
                <AnalyticsVisual v-if="entry.visual === 'analytics'" />

                <div v-else-if="entry.visual === 'dashboard'" class="magic-bento__bars">
                  <div class="magic-bento__figure">
                    <span class="magic-bento__figure-value">$48.2k</span>
                    <span class="magic-bento__figure-note">Weekly</span>
                  </div>
                  <div class="magic-bento__bars-plot">
                    <span
                      v-for="(barHeight, barIdx) in BARS"
                      :key="barIdx"
                      class="magic-bento__bar"
                      :data-peak="barHeight === MAX_BAR ? '' : undefined"
                      :style="{ '--h': barHeight / 100, '--i': barIdx }"
                    />
                  </div>
                </div>

                <div v-else-if="entry.visual === 'collaboration'" class="magic-bento__collab magic-bento__well">
                  <span class="magic-bento__doc-title">Launch plan</span>
                  <div class="magic-bento__lines">
                    <span class="magic-bento__line" :style="{ '--w': '92%' }" />
                    <span class="magic-bento__line" :style="{ '--w': '78%' }" />
                    <span class="magic-bento__line" :style="{ '--w': '86%' }" />
                    <span class="magic-bento__line" :style="{ '--w': '44%' }" />
                    <span class="magic-bento__line magic-bento__line--gap" :style="{ '--w': '88%' }" />
                    <span class="magic-bento__line" :style="{ '--w': '70%' }">
                      <span class="magic-bento__selection" :style="{ '--from': '18%', '--span': '58%' }">
                        <span class="magic-bento__caret" />
                      </span>
                    </span>
                    <span class="magic-bento__line" :style="{ '--w': '82%' }" />
                  </div>
                  <span
                    class="magic-bento__cursor magic-bento__cursor--primary"
                    :style="{ '--x': '58%', '--y': '52%', '--i': 0, '--path': 'magic-bento-path-a' }"
                  >
                    <svg width="16" height="18" viewBox="0 0 16 18" aria-hidden="true">
                      <path
                        d="M2.2 1.6 13.4 9.9c.5.4.3 1.2-.4 1.3l-4.6.6-2.2 4.2c-.3.6-1.2.5-1.4-.1L1.2 2.4c-.2-.6.5-1.1 1-.8Z"
                        stroke-width="1.2"
                        stroke-linejoin="round"
                      />
                    </svg>
                    <span class="magic-bento__cursor-name">Maya</span>
                  </span>
                  <span
                    class="magic-bento__cursor magic-bento__cursor--secondary"
                    :style="{ '--x': '30%', '--y': '24%', '--i': 1, '--path': 'magic-bento-path-b' }"
                  >
                    <svg width="16" height="18" viewBox="0 0 16 18" aria-hidden="true">
                      <path
                        d="M2.2 1.6 13.4 9.9c.5.4.3 1.2-.4 1.3l-4.6.6-2.2 4.2c-.3.6-1.2.5-1.4-.1L1.2 2.4c-.2-.6.5-1.1 1-.8Z"
                        stroke-width="1.2"
                        stroke-linejoin="round"
                      />
                    </svg>
                    <span class="magic-bento__cursor-name">Leo</span>
                  </span>
                </div>

                <div v-else-if="entry.visual === 'automation'" class="magic-bento__flow" :style="{ '--n': STEPS.length }">
                  <div class="magic-bento__flow-trigger magic-bento__tile">
                    <span class="magic-bento__flow-glyph">
                      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="6" y1="3" x2="6" y2="15" />
                        <circle cx="18" cy="6" r="3" />
                        <circle cx="6" cy="18" r="3" />
                        <path d="M18 9a9 9 0 0 1-9 9" />
                      </svg>
                    </span>
                    <span class="magic-bento__flow-copy">
                      <span class="magic-bento__flow-name">Push to main</span>
                      <span class="magic-bento__flow-meta magic-bento__flow-hash">a1c9f3e</span>
                    </span>
                  </div>
                  <ol class="magic-bento__steps magic-bento__well">
                    <span class="magic-bento__rail" aria-hidden="true">
                      <span class="magic-bento__rail-fill" />
                    </span>
                    <li
                      v-for="(step, stepIdx) in STEPS"
                      :key="step.label"
                      class="magic-bento__step"
                      :style="{ '--i': stepIdx }"
                    >
                      <span class="magic-bento__status">
                        <span class="magic-bento__pending" />
                        <span class="magic-bento__spinner" />
                        <span class="magic-bento__done">
                          <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M5 13l4 4L19 7" />
                          </svg>
                        </span>
                      </span>
                      {{ step.label }}
                      <span class="magic-bento__step-time">{{ step.time }}</span>
                    </li>
                  </ol>
                </div>

                <div v-else-if="entry.visual === 'integration'" class="magic-bento__hub">
                  <svg class="magic-bento__hub-links" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
                    <line
                      v-for="app in APPS"
                      :key="app.name"
                      :x1="app.nx"
                      :y1="app.ny"
                      x2="50"
                      y2="51"
                      pathLength="1"
                    />
                  </svg>
                  <span
                    v-for="(app, appIdx) in APPS"
                    :key="`packet-${appIdx}`"
                    class="magic-bento__packet"
                    :style="{ '--x': app.x, '--y': app.y, '--i': appIdx }"
                  />
                  <span
                    v-for="(app, appIdx) in APPS"
                    :key="app.name"
                    class="magic-bento__hub-node magic-bento__tile"
                    :style="{ '--x': app.x, '--y': app.y, '--s': '26px', '--i': appIdx + 1 }"
                  >
                    <svg v-if="app.name === 'slack'" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M14.5 10c-.83 0-1.5-.67-1.5-1.5v-5c0-.83.67-1.5 1.5-1.5s1.5.67 1.5 1.5v5c0 .83-.67 1.5-1.5 1.5z" />
                      <path d="M20.5 10H19V8.5c0-.83.67-1.5 1.5-1.5s1.5.67 1.5 1.5-.67 1.5-1.5 1.5z" />
                      <path d="M9.5 14c.83 0 1.5.67 1.5 1.5v5c0 .83-.67 1.5-1.5 1.5S8 21.33 8 20.5v-5c0-.83.67-1.5 1.5-1.5z" />
                      <path d="M3.5 14H5v1.5c0 .83-.67 1.5-1.5 1.5S2 16.33 2 15.5 2.67 14 3.5 14z" />
                      <path d="M14 14.5c0-.83.67-1.5 1.5-1.5h5c.83 0 1.5.67 1.5 1.5s-.67 1.5-1.5 1.5h-5c-.83 0-1.5-.67-1.5-1.5z" />
                      <path d="M15.5 19H14v1.5c0 .83.67 1.5 1.5 1.5s1.5-.67 1.5-1.5-.67-1.5-1.5-1.5z" />
                      <path d="M10 9.5C10 8.67 9.33 8 8.5 8h-5C2.67 8 2 8.67 2 9.5S2.67 11 3.5 11h5c.83 0 1.5-.67 1.5-1.5z" />
                      <path d="M8.5 5H10V3.5C10 2.67 9.33 2 8.5 2S7 2.67 7 3.5 7.67 5 8.5 5z" />
                    </svg>
                    <svg v-else-if="app.name === 'github'" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M15 22v-4a4.8 4.8 0 0 0-1-3.5c3 0 6-2 6-5.5.08-1.25-.27-2.48-1-3.5.28-1.15.28-2.35 0-3.5 0 0-1 0-3 1.5-2.64-.5-5.36-.5-8 0C6 2 5 2 5 2c-.3 1.15-.3 2.35 0 3.5A5.403 5.403 0 0 0 4 9c0 3.5 3 5.5 6 5.5-.39.49-.68 1.05-.85 1.65-.17.6-.22 1.23-.15 1.85v4" />
                      <path d="M9 18c-4.51 2-5-2-7-2" />
                    </svg>
                    <svg v-else-if="app.name === 'figma'" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M5 5.5A3.5 3.5 0 0 1 8.5 2H12v7H8.5A3.5 3.5 0 0 1 5 5.5z" />
                      <path d="M12 2h3.5a3.5 3.5 0 1 1 0 7H12V2z" />
                      <path d="M12 12.5a3.5 3.5 0 1 1 7 0 3.5 3.5 0 1 1-7 0z" />
                      <path d="M5 19.5A3.5 3.5 0 0 1 8.5 16H12v3.5a3.5 3.5 0 1 1-7 0z" />
                      <path d="M5 12.5A3.5 3.5 0 0 1 8.5 9H12v7H8.5A3.5 3.5 0 0 1 5 12.5z" />
                    </svg>
                    <svg v-else width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M4 5.5 17 4l3 2v12.5L7 20l-3-2V5.5Z" />
                      <path d="M8.5 16V9l6.5 6.5V8.5" />
                    </svg>
                  </span>
                  <span
                    class="magic-bento__hub-node magic-bento__tile"
                    :style="{ '--x': '50%', '--y': '51%', '--s': '34px', '--i': 0 }"
                  >
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z" />
                      <path d="M5 3v4" />
                      <path d="M3 5h4" />
                    </svg>
                  </span>
                </div>

                <div v-else-if="entry.visual === 'security'" class="magic-bento__shield">
                  <div
                    v-for="(setting, settingIdx) in SECURITY_SETTINGS"
                    :key="setting.label"
                    class="magic-bento__setting magic-bento__tile"
                  >
                    <svg v-if="setting.name === 'key'" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <circle cx="7.5" cy="15.5" r="5.5" />
                      <path d="m21 2-9.6 9.6" />
                      <path d="m15.5 7.5 3 3L22 7l-3-3" />
                    </svg>
                    <svg v-else width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                      <path d="M12 10a2 2 0 0 0-2 2c0 1.02-.1 2.51-.26 4" />
                      <path d="M14 13.12c0 2.38 0 6.38-1 8.88" />
                      <path d="M17.29 21.02c.12-.6.43-2.3.5-3.02" />
                      <path d="M2 12a10 10 0 0 1 18-6" />
                      <path d="M2 16h.01" />
                      <path d="M21.8 16c.2-2 .131-5.354 0-6" />
                      <path d="M5 19.5C5.5 18 6 15 6 12a6 6 0 0 1 .34-2" />
                      <path d="M8.65 22c.21-.66.45-1.32.57-2" />
                      <path d="M9 6.8a6 6 0 0 1 9 5.2v2" />
                    </svg>
                    <span class="magic-bento__setting-label">{{ setting.label }}</span>
                    <span class="magic-bento__switch" :style="{ '--i': settingIdx }" />
                  </div>
                </div>

                <component :is="entry.visual" v-else-if="!isBuiltInVisual(entry.visual)" />
              </slot>
            </div>

            <div v-if="entry.title || entry.description" class="magic-bento__text">
              <h3 v-if="entry.title" class="magic-bento__title">{{ entry.title }}</h3>
              <p v-if="entry.description" class="magic-bento__description">{{ entry.description }}</p>
            </div>
          </slot>
        </div>

        <span class="magic-bento__rim" />
        <span class="magic-bento__border" />
      </component>
    </div>
  </div>
</template>

<style>
.magic-bento {
  --mb-spring: cubic-bezier(0.34, 1.4, 0.64, 1);
  position: relative;
  box-sizing: border-box;
  display: grid;
  grid-auto-flow: row dense;
  width: 100%;
  color: var(--mb-ink);
  font-feature-settings: 'tnum' 0;
  -webkit-tap-highlight-color: transparent;
}

@supports (transition-timing-function: linear(0, 1)) {
  .magic-bento {
    --mb-spring: linear(
      0,
      0.0603,
      0.2033,
      0.3821,
      0.5633,
      0.7258,
      0.8584,
      0.9574,
      1.0242,
      1.0634,
      1.0809,
      1.0828,
      1.0747,
      1.0613,
      1.046,
      1.0313,
      1.0186,
      1.0085,
      1.0012,
      0.9965,
      0.994,
      0.9931,
      0.9933,
      0.9941,
      0.9953,
      0.9966,
      0.9978,
      0.9988,
      1
    );
  }
}

.magic-bento__cell {
  position: relative;
  min-width: 0;
  min-height: 0;
  --mb-delay: 0ms;
}

.magic-bento[data-intro] .magic-bento__cell {
  opacity: 0;
  transform: translate3d(0, 16px, 0) scale(0.97);
}

.magic-bento[data-intro] .magic-bento__cell[data-state='in'] {
  opacity: 1;
  transform: none;
  transition:
    opacity 420ms cubic-bezier(0.22, 1, 0.36, 1) var(--mb-delay),
    transform 760ms var(--mb-spring) var(--mb-delay);
}

.magic-bento__card {
  position: relative;
  box-sizing: border-box;
  display: flex;
  width: 100%;
  height: 100%;
  flex-direction: column;
  overflow: hidden;
  border-radius: var(--mb-radius);
  background: var(--mb-surface);
  box-shadow: var(--mb-shadow);
  color: var(--mb-ink);
  text-decoration: none;
  isolation: isolate;
  outline: none;
  transform: perspective(900px) translate3d(var(--mb-tx, 0px), var(--mb-ty, 0px), 0) rotateX(var(--mb-rx, 0deg))
    rotateY(var(--mb-ry, 0deg)) scale(var(--mb-press, 1));
  user-select: none;
  -webkit-user-select: none;
}

.magic-bento__card[data-clickable] {
  cursor: pointer;
}

.magic-bento__card:focus-visible {
  box-shadow:
    var(--mb-shadow),
    0 0 0 2px var(--mb-focus);
}

.magic-bento__image {
  position: absolute;
  inset: 0;
  z-index: 0;
  width: 100%;
  height: 100%;
  object-fit: cover;
  pointer-events: none;
}

.magic-bento__scrim {
  position: absolute;
  inset: 0;
  z-index: 0;
  background: linear-gradient(
    to top,
    rgba(10, 9, 13, 0.82) 0%,
    rgba(10, 9, 13, 0.7) 14%,
    rgba(10, 9, 13, 0.46) 30%,
    rgba(10, 9, 13, 0.2) 46%,
    rgba(10, 9, 13, 0.05) 60%,
    rgba(10, 9, 13, 0) 72%
  );
  pointer-events: none;
}

.magic-bento__light {
  position: absolute;
  inset: 0;
  z-index: 1;
  border-radius: inherit;
  background: radial-gradient(
    var(--mb-spot-size) circle at var(--mb-x, -999px) var(--mb-y, -999px),
    rgba(var(--mb-glow-rgb), calc(var(--mb-spot-alpha) * var(--mb-hot, 0) * 1)) 0%,
    rgba(var(--mb-glow-rgb), calc(var(--mb-spot-alpha) * var(--mb-hot, 0) * 0.973)) 15%,
    rgba(var(--mb-glow-rgb), calc(var(--mb-spot-alpha) * var(--mb-hot, 0) * 0.837)) 30%,
    rgba(var(--mb-glow-rgb), calc(var(--mb-spot-alpha) * var(--mb-hot, 0) * 0.593)) 45%,
    rgba(var(--mb-glow-rgb), calc(var(--mb-spot-alpha) * var(--mb-hot, 0) * 0.317)) 60%,
    rgba(var(--mb-glow-rgb), calc(var(--mb-spot-alpha) * var(--mb-hot, 0) * 0.104)) 75%,
    rgba(var(--mb-glow-rgb), calc(var(--mb-spot-alpha) * var(--mb-hot, 0) * 0.009)) 90%,
    rgba(var(--mb-glow-rgb), 0) 100%
  );
  pointer-events: none;
}

.magic-bento__stars {
  position: absolute;
  inset: 0;
  z-index: 1;
  display: block;
  width: 100%;
  height: 100%;
  pointer-events: none;
}

.magic-bento__rim {
  position: absolute;
  inset: 0;
  z-index: 3;
  border-radius: inherit;
  box-shadow:
    inset 0 0 0 1px var(--mb-edge),
    inset 0 1px 0 var(--mb-highlight);
  pointer-events: none;
}

.magic-bento__border {
  position: absolute;
  inset: 0;
  z-index: 4;
  box-sizing: border-box;
  padding: 1px;
  border-radius: inherit;
  background:
    radial-gradient(
      var(--mb-border-size) circle at var(--mb-x, -999px) var(--mb-y, -999px),
      rgba(var(--mb-glow-rgb), calc(var(--mb-glow-alpha) * var(--mb-near, 0) * 1)) 0%,
      rgba(var(--mb-glow-rgb), calc(var(--mb-glow-alpha) * var(--mb-near, 0) * 0.973)) 15%,
      rgba(var(--mb-glow-rgb), calc(var(--mb-glow-alpha) * var(--mb-near, 0) * 0.837)) 30%,
      rgba(var(--mb-glow-rgb), calc(var(--mb-glow-alpha) * var(--mb-near, 0) * 0.593)) 45%,
      rgba(var(--mb-glow-rgb), calc(var(--mb-glow-alpha) * var(--mb-near, 0) * 0.317)) 60%,
      rgba(var(--mb-glow-rgb), calc(var(--mb-glow-alpha) * var(--mb-near, 0) * 0.104)) 75%,
      rgba(var(--mb-glow-rgb), calc(var(--mb-glow-alpha) * var(--mb-near, 0) * 0.009)) 90%,
      rgba(var(--mb-glow-rgb), 0) 100%
    ),
    radial-gradient(
      circle at var(--mb-wx, -999px) var(--mb-wy, -999px),
      rgba(var(--mb-glow-rgb), 0) calc(var(--mb-wr, 0px) - 110px),
      rgba(var(--mb-glow-rgb), calc(var(--mb-glow-alpha) * var(--mb-wa, 0) * 0.1)) calc(var(--mb-wr, 0px) - 80px),
      rgba(var(--mb-glow-rgb), calc(var(--mb-glow-alpha) * var(--mb-wa, 0) * 0.32)) calc(var(--mb-wr, 0px) - 52px),
      rgba(var(--mb-glow-rgb), calc(var(--mb-glow-alpha) * var(--mb-wa, 0) * 0.68)) calc(var(--mb-wr, 0px) - 28px),
      rgba(var(--mb-glow-rgb), calc(var(--mb-glow-alpha) * var(--mb-wa, 0) * 0.94)) calc(var(--mb-wr, 0px) - 10px),
      rgba(var(--mb-glow-rgb), calc(var(--mb-glow-alpha) * var(--mb-wa, 0))) calc(var(--mb-wr, 0px) - 3px),
      rgba(var(--mb-glow-rgb), 0) var(--mb-wr, 0px)
    );
  -webkit-mask:
    linear-gradient(#000 0 0) content-box,
    linear-gradient(#000 0 0);
  -webkit-mask-composite: xor;
  mask:
    linear-gradient(#000 0 0) content-box exclude,
    linear-gradient(#000 0 0);
  pointer-events: none;
}

.magic-bento__content {
  position: relative;
  z-index: 2;
  box-sizing: border-box;
  display: flex;
  min-height: 0;
  flex: 1;
  flex-direction: column;
  gap: 12px;
  padding: var(--mb-pad);
}

.magic-bento__header {
  display: flex;
  min-width: 0;
  align-items: center;
  gap: 8px;
  color: var(--mb-muted);
  font-size: 12px;
  font-weight: 500;
  line-height: 16px;
}

.magic-bento__icon {
  display: grid;
  width: 16px;
  height: 16px;
  flex: none;
  place-items: center;
  color: var(--mb-ink);
}

.magic-bento__label {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.magic-bento__visual {
  position: relative;
  display: flex;
  min-height: 0;
  flex: 1;
  flex-direction: column;
  justify-content: center;
  container-type: size;
}

.magic-bento__text {
  display: flex;
  flex-direction: column;
  gap: 4px;
  margin-top: auto;
}

.magic-bento__title {
  margin: 0;
  color: var(--mb-ink);
  font-size: 15px;
  font-weight: 600;
  letter-spacing: -0.01em;
  line-height: 20px;
}

.magic-bento__description {
  margin: 0;
  color: var(--mb-muted);
  font-size: 13px;
  line-height: 1.45;
}

.magic-bento[data-autohide] .magic-bento__title,
.magic-bento[data-autohide] .magic-bento__description {
  display: -webkit-box;
  overflow: hidden;
  -webkit-box-orient: vertical;
}

.magic-bento[data-autohide] .magic-bento__title {
  -webkit-line-clamp: 1;
  line-clamp: 1;
}

.magic-bento[data-autohide] .magic-bento__description {
  -webkit-line-clamp: 2;
  line-clamp: 2;
}

.magic-bento__card[data-image] .magic-bento__header,
.magic-bento__card[data-image] .magic-bento__description {
  color: rgba(244, 244, 245, 0.72);
}

.magic-bento__card[data-image] .magic-bento__title,
.magic-bento__card[data-image] .magic-bento__icon {
  color: #f4f4f5;
}

.magic-bento__well {
  position: relative;
  box-sizing: border-box;
  border-radius: var(--mb-inner-radius);
  background: var(--mb-well);
  box-shadow: inset 0 0 0 1px var(--mb-well-edge);
}

.magic-bento__tile {
  position: relative;
  box-sizing: border-box;
  border-radius: var(--mb-inner-radius);
  background: var(--mb-tile);
  box-shadow: var(--mb-tile-shadow);
}

.magic-bento__tile::after {
  content: '';
  position: absolute;
  inset: 0;
  border-radius: inherit;
  box-shadow:
    inset 0 0 0 1px var(--mb-tile-edge),
    inset 0 1px 0 var(--mb-tile-highlight);
  pointer-events: none;
}

.magic-bento__chart {
  display: flex;
  min-height: 0;
  flex: 1;
  flex-direction: column;
  touch-action: pan-y;
}

.magic-bento__figure {
  display: flex;
  min-width: 0;
  align-items: baseline;
  gap: 6px;
  white-space: nowrap;
}

.magic-bento__figure-value {
  color: var(--mb-ink);
  font-size: 15px;
  font-variant-numeric: tabular-nums;
  font-weight: 600;
  letter-spacing: -0.02em;
  line-height: 18px;
}

.magic-bento__figure-note {
  min-width: 0;
  overflow: hidden;
  color: var(--mb-muted);
  text-overflow: ellipsis;
  font-size: 11.5px;
  font-variant-numeric: tabular-nums;
  line-height: 14px;
}

.magic-bento__plot {
  position: relative;
  min-height: 0;
  flex: 1;
  margin-top: 6px;
}

.magic-bento__plot svg {
  position: absolute;
  inset: 0;
  display: block;
  width: 100%;
  height: 100%;
  overflow: visible;
}

.magic-bento__chart-area {
  fill: rgba(var(--mb-accent-rgb), 0.14);
}

.magic-bento__chart-line {
  fill: none;
  stroke: rgb(var(--mb-accent-rgb));
  stroke-linecap: round;
  stroke-linejoin: round;
  stroke-width: 1.6;
}

.magic-bento__scrub {
  position: absolute;
  top: 0;
  bottom: 0;
  left: 0;
  width: 1px;
  background: linear-gradient(to bottom, rgba(var(--mb-accent-rgb), 0), rgba(var(--mb-accent-rgb), 0.35));
  opacity: 0;
  pointer-events: none;
  transition: opacity 180ms ease;
}

.magic-bento__scrub-dot {
  position: absolute;
  top: 0;
  left: 0;
  width: 7px;
  height: 7px;
  margin: -3.5px 0 0 -3px;
  border-radius: 50%;
  background: rgb(var(--mb-accent-rgb));
  box-shadow: 0 0 0 3px var(--mb-ring);
}

.magic-bento__chart[data-scrub] .magic-bento__scrub {
  opacity: 1;
}

.magic-bento__bars {
  display: flex;
  min-height: 0;
  flex: 1;
  flex-direction: column;
}

.magic-bento__bars-plot {
  display: flex;
  min-height: 0;
  flex: 1;
  align-items: flex-end;
  gap: 5px;
  margin-top: 8px;
}

.magic-bento__bar {
  position: relative;
  height: calc(var(--h) * 100%);
  min-height: 3px;
  flex: 1;
  border-radius: 3px 3px 2px 2px;
  background: rgba(var(--mb-accent-rgb), 0.18);
  transform-origin: 50% 100%;
  transition:
    background-color 200ms ease,
    filter 200ms ease;
}

.magic-bento__bar[data-peak] {
  background: rgb(var(--mb-accent-rgb));
}

@media (hover: hover) {
  .magic-bento__bar:hover {
    background: rgba(var(--mb-accent-rgb), 0.42);
  }

  .magic-bento__bar[data-peak]:hover {
    background: rgb(var(--mb-accent-rgb));
    filter: brightness(1.1);
  }
}

.magic-bento__collab {
  position: relative;
  display: flex;
  min-height: 0;
  flex-direction: column;
  overflow: hidden;
  padding: 16px 16px 22px;
}

.magic-bento__doc-title {
  color: var(--mb-ink);
  font-size: 13px;
  font-weight: 600;
  line-height: 18px;
}

.magic-bento__lines {
  display: flex;
  flex-direction: column;
  gap: 10px;
  margin-top: 18px;
}

.magic-bento__line {
  position: relative;
  width: var(--w);
  height: 6px;
  border-radius: 3px;
  background: var(--mb-line);
}

.magic-bento__line--gap {
  margin-top: 8px;
}

.magic-bento__selection {
  position: absolute;
  top: -4px;
  bottom: -4px;
  left: var(--from);
  width: var(--span);
  border-radius: 3px;
  background: rgba(var(--mb-accent-rgb), 0.16);
}

.magic-bento__caret {
  position: absolute;
  top: -5px;
  right: -1px;
  bottom: -5px;
  width: 1.5px;
  border-radius: 1px;
  background: rgb(var(--mb-accent-rgb));
}

.magic-bento__cursor {
  position: absolute;
  top: var(--y);
  left: var(--x);
  z-index: 2;
  display: flex;
  align-items: flex-start;
  pointer-events: none;
}

.magic-bento__cursor svg {
  display: block;
  flex: none;
  filter: drop-shadow(0 1px 1.5px rgba(0, 0, 0, 0.35));
}

.magic-bento__cursor-name {
  margin: 13px 0 0 -2px;
  padding: 2px 7px;
  border-radius: 7px;
  font-size: 10.5px;
  font-weight: 600;
  line-height: 14px;
  white-space: nowrap;
}

.magic-bento__cursor--primary svg path {
  fill: rgb(var(--mb-accent-rgb));
  stroke: var(--mb-cursor-stroke);
}

.magic-bento__cursor--primary .magic-bento__cursor-name {
  background: rgb(var(--mb-accent-rgb));
  color: var(--mb-accent-ink);
}

.magic-bento__cursor--secondary svg path {
  fill: var(--mb-secondary);
  stroke: var(--mb-cursor-stroke);
}

.magic-bento__cursor--secondary .magic-bento__cursor-name {
  background: var(--mb-secondary);
  color: var(--mb-secondary-ink);
}

.magic-bento__flow {
  position: relative;
  display: flex;
  min-height: 0;
  flex-direction: column;
  gap: 8px;
}

.magic-bento__flow-trigger {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 8px 12px 8px 8px;
}

.magic-bento__flow-glyph {
  display: grid;
  width: 28px;
  height: 28px;
  flex: none;
  place-items: center;
  border-radius: calc(var(--mb-inner-radius) - 2px);
  background: var(--mb-well);
  color: var(--mb-ink);
}

.magic-bento__flow-copy {
  display: flex;
  min-width: 0;
  flex-direction: column;
}

.magic-bento__flow-name {
  overflow: hidden;
  color: var(--mb-ink);
  font-size: 13px;
  font-weight: 600;
  line-height: 17px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.magic-bento__flow-meta {
  overflow: hidden;
  color: var(--mb-muted);
  font-size: 11.5px;
  line-height: 15px;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.magic-bento__flow-hash {
  font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
  font-size: 11px;
}

.magic-bento__steps {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 2px;
  margin: 0;
  padding: 2px 0 0;
  list-style: none;
}

.magic-bento__rail {
  position: absolute;
  top: 16px;
  bottom: 16px;
  left: 21px;
  width: 1px;
  background: var(--mb-line);
}

.magic-bento__rail-fill {
  position: absolute;
  inset: 0;
  background: rgba(var(--mb-accent-rgb), 0.55);
  transform-origin: 50% 0;
}

.magic-bento__step {
  position: relative;
  display: flex;
  height: 33px;
  align-items: center;
  gap: 10px;
  padding: 0 12px 0 14px;
  color: var(--mb-ink);
  font-size: 13px;
  line-height: 16px;
}

.magic-bento__status {
  position: relative;
  display: grid;
  width: 16px;
  height: 16px;
  flex: none;
  place-items: center;
}

.magic-bento__status > * {
  grid-area: 1 / 1;
}

.magic-bento__pending {
  width: 12px;
  height: 12px;
  box-sizing: border-box;
  border: 1.5px dashed var(--mb-faint);
  border-radius: 50%;
  opacity: 0;
}

.magic-bento__spinner {
  width: 14px;
  height: 14px;
  box-sizing: border-box;
  border: 1.5px solid rgba(var(--mb-accent-rgb), 0.22);
  border-top-color: rgb(var(--mb-accent-rgb));
  border-radius: 50%;
  opacity: 0;
}

.magic-bento__done {
  display: grid;
  width: 16px;
  height: 16px;
  place-items: center;
  border-radius: 50%;
  background: rgb(var(--mb-accent-rgb));
  color: var(--mb-accent-ink);
}

.magic-bento__step-time {
  margin-left: auto;
  color: var(--mb-muted);
  font-size: 12px;
  font-variant-numeric: tabular-nums;
}

.magic-bento__hub {
  position: relative;
  width: 100%;
  max-width: 240px;
  min-height: 0;
  flex: 1;
  margin: 0 auto;
}

.magic-bento__hub-links {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  overflow: visible;
}

.magic-bento__hub-links line {
  stroke: var(--mb-line);
  stroke-width: 1;
  vector-effect: non-scaling-stroke;
}

.magic-bento__hub-node {
  --size: min(var(--s), 30cqh);
  position: absolute;
  top: var(--y);
  left: var(--x);
  display: grid;
  width: var(--size);
  height: var(--size);
  place-items: center;
  margin: calc(var(--size) * -0.5) 0 0 calc(var(--size) * -0.5);
  color: var(--mb-ink);
}

.magic-bento__hub-node.magic-bento__tile {
  border-radius: calc(var(--size) * 0.3);
}

.magic-bento__packet {
  position: absolute;
  top: var(--y);
  left: var(--x);
  width: 4px;
  height: 4px;
  margin: -2px 0 0 -2px;
  border-radius: 50%;
  background: rgb(var(--mb-accent-rgb));
  opacity: 0;
}

.magic-bento__shield {
  display: flex;
  width: 100%;
  max-width: 320px;
  min-height: 0;
  flex: 1;
  flex-direction: column;
  justify-content: center;
  gap: 8px;
}

.magic-bento__setting {
  display: flex;
  height: 32px;
  flex: none;
  align-items: center;
  gap: 8px;
  padding: 0 8px 0 10px;
  color: var(--mb-ink);
  font-size: 12.5px;
  font-weight: 500;
  line-height: 16px;
}

.magic-bento__setting-label {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

@container (max-height: 78px) {
  .magic-bento__setting ~ .magic-bento__setting {
    display: none;
  }
}

@container (max-height: 60px) {
  .magic-bento__hub {
    display: none;
  }
}

@container (max-height: 38px) {
  .magic-bento__shield,
  .magic-bento__chart,
  .magic-bento__bars {
    visibility: hidden;
  }
}

.magic-bento__switch {
  position: relative;
  width: 26px;
  height: 16px;
  flex: none;
  margin-left: auto;
  border-radius: 8px;
  background: rgb(var(--mb-accent-rgb));
  transition: background-color 220ms ease;
}

.magic-bento__switch::after {
  content: '';
  position: absolute;
  top: 2px;
  left: 2px;
  width: 12px;
  height: 12px;
  border-radius: 50%;
  background: var(--mb-accent-ink);
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
  transform: translateX(10px);
  transition: transform 320ms var(--mb-spring);
}

.magic-bento__switch[data-off] {
  background: var(--mb-line);
}

.magic-bento__switch[data-off]::after {
  background: var(--mb-ink);
  transform: none;
}

.magic-bento[data-motion] .magic-bento__chart-line {
  stroke-dasharray: 1;
  animation: magic-bento-draw 1100ms cubic-bezier(0.65, 0, 0.35, 1) calc(var(--mb-delay) + 220ms) both paused;
}

.magic-bento[data-motion] .magic-bento__chart-area {
  animation: magic-bento-fade 700ms ease calc(var(--mb-delay) + 700ms) both paused;
}

.magic-bento[data-motion] .magic-bento__bar {
  animation: magic-bento-grow 760ms var(--mb-spring) calc(var(--mb-delay) + 200ms + var(--i) * 55ms) both paused;
}

.magic-bento[data-motion] .magic-bento__cursor {
  animation:
    magic-bento-pop 420ms var(--mb-spring) calc(var(--mb-delay) + 600ms + var(--i) * 160ms) both paused,
    var(--path) 9s ease-in-out calc(var(--i) * -3s) infinite paused;
}

.magic-bento[data-motion] .magic-bento__selection {
  animation: magic-bento-select 900ms cubic-bezier(0.65, 0, 0.35, 1) calc(var(--mb-delay) + 760ms) both paused;
}

.magic-bento[data-motion] .magic-bento__caret {
  animation: magic-bento-blink 1.1s steps(1) infinite paused;
}

.magic-bento[data-motion] .magic-bento__pending {
  animation: magic-bento-wait 1ms linear calc(var(--mb-delay) + 360ms + var(--i) * 520ms) both paused;
}

.magic-bento[data-motion] .magic-bento__spinner {
  animation:
    magic-bento-run 520ms linear calc(var(--mb-delay) + 360ms + var(--i) * 520ms) both paused,
    magic-bento-spin 700ms linear infinite paused;
}

.magic-bento[data-motion] .magic-bento__done {
  animation: magic-bento-check 420ms var(--mb-spring) calc(var(--mb-delay) + 880ms + var(--i) * 520ms) both paused;
}

.magic-bento[data-motion] .magic-bento__step-time {
  animation: magic-bento-fade 300ms ease calc(var(--mb-delay) + 880ms + var(--i) * 520ms) both paused;
}

.magic-bento[data-motion] .magic-bento__rail-fill {
  animation: magic-bento-rail calc(var(--n) * 520ms) linear calc(var(--mb-delay) + 360ms) both paused;
}

.magic-bento[data-motion] .magic-bento__hub-node {
  animation: magic-bento-pop 520ms var(--mb-spring) calc(var(--mb-delay) + 200ms + var(--i) * 70ms) both paused;
}

.magic-bento[data-motion] .magic-bento__hub-links line {
  stroke-dasharray: 1;
  animation: magic-bento-draw 700ms cubic-bezier(0.65, 0, 0.35, 1) calc(var(--mb-delay) + 360ms) both paused;
}

.magic-bento[data-motion] .magic-bento__card[data-active] .magic-bento__packet {
  animation: magic-bento-packet 1.8s cubic-bezier(0.45, 0, 0.55, 1) calc(var(--i) * 0.45s) infinite;
}

.magic-bento[data-motion] .magic-bento__switch {
  animation: magic-bento-switch-track 420ms ease calc(var(--mb-delay) + 520ms + var(--i) * 200ms) both paused;
}

.magic-bento[data-motion] .magic-bento__switch::after {
  animation: magic-bento-switch-knob 520ms var(--mb-spring) calc(var(--mb-delay) + 520ms + var(--i) * 200ms) both paused;
}

.magic-bento[data-motion] .magic-bento__switch[data-off],
.magic-bento[data-motion] .magic-bento__switch[data-off]::after {
  animation: none;
}

.magic-bento[data-motion]
  .magic-bento__cell[data-state='in']
  :is(
    .magic-bento__chart-line,
    .magic-bento__chart-area,
    .magic-bento__bar,
    .magic-bento__selection,
    .magic-bento__pending,
    .magic-bento__spinner,
    .magic-bento__done,
    .magic-bento__step-time,
    .magic-bento__rail-fill,
    .magic-bento__hub-node,
    .magic-bento__hub-links line,
    .magic-bento__switch
  ) {
  animation-play-state: running;
}

.magic-bento[data-motion] .magic-bento__cell[data-state='in'] .magic-bento__switch::after {
  animation-play-state: running;
}

.magic-bento[data-motion] .magic-bento__cell[data-state='in'] .magic-bento__cursor {
  animation-play-state: running, paused;
}

.magic-bento[data-motion] .magic-bento__cell[data-state='in'] .magic-bento__card[data-active] .magic-bento__cursor {
  animation-play-state: running, running;
}

.magic-bento[data-motion] .magic-bento__card[data-active] .magic-bento__caret {
  animation-play-state: running;
}

.magic-bento[data-motion] .magic-bento__cell[data-state='in'] .magic-bento__spinner {
  animation-play-state: running, running;
}

@keyframes magic-bento-draw {
  from {
    stroke-dashoffset: 1;
  }
  to {
    stroke-dashoffset: 0;
  }
}

@keyframes magic-bento-fade {
  from {
    opacity: 0;
  }
  to {
    opacity: 1;
  }
}

@keyframes magic-bento-grow {
  from {
    transform: scaleY(0);
  }
  to {
    transform: scaleY(1);
  }
}

@keyframes magic-bento-pop {
  from {
    opacity: 0;
    scale: 0.6;
  }
  to {
    opacity: 1;
    scale: 1;
  }
}

@keyframes magic-bento-select {
  from {
    clip-path: inset(0 100% 0 0);
  }
  to {
    clip-path: inset(0 0 0 0);
  }
}

@keyframes magic-bento-blink {
  0% {
    opacity: 1;
  }
  50% {
    opacity: 0;
  }
}

@keyframes magic-bento-wait {
  from {
    opacity: 1;
  }
  to {
    opacity: 0;
  }
}

@keyframes magic-bento-run {
  0% {
    opacity: 0;
  }
  1%,
  92% {
    opacity: 1;
  }
  100% {
    opacity: 0;
  }
}

@keyframes magic-bento-spin {
  to {
    rotate: 360deg;
  }
}

@keyframes magic-bento-check {
  from {
    opacity: 0;
    scale: 0.4;
  }
  to {
    opacity: 1;
    scale: 1;
  }
}

@keyframes magic-bento-rail {
  from {
    transform: scaleY(0);
  }
  to {
    transform: scaleY(1);
  }
}

@keyframes magic-bento-packet {
  0% {
    top: var(--y);
    left: var(--x);
    opacity: 0;
  }
  15% {
    opacity: 1;
  }
  80% {
    opacity: 1;
  }
  100% {
    top: 50%;
    left: 50%;
    opacity: 0;
  }
}

@keyframes magic-bento-switch-track {
  from {
    background-color: var(--mb-line);
  }
  to {
    background-color: rgb(var(--mb-accent-rgb));
  }
}

@keyframes magic-bento-switch-knob {
  from {
    background: var(--mb-ink);
    transform: none;
  }
  to {
    background: var(--mb-accent-ink);
    transform: translateX(10px);
  }
}

@keyframes magic-bento-path-a {
  0%,
  100% {
    translate: 0 0;
  }
  30% {
    translate: 46px -18px;
  }
  62% {
    translate: 12px 26px;
  }
}

@keyframes magic-bento-path-b {
  0%,
  100% {
    translate: 0 0;
  }
  35% {
    translate: -40px 14px;
  }
  70% {
    translate: -8px -22px;
  }
}
</style>
