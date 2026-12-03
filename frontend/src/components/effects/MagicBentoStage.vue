<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, provide, ref, watch, type CSSProperties } from 'vue'
import { MAGIC_BENTO_STAGE_KEY, type MagicBentoCardEntry } from './magicBentoContext'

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
  stars: number
  particles: Particle[] | null
  active: boolean
  drawn: boolean
  entered: boolean
  written: Record<string, string>
}

const props = withDefaults(
  defineProps<{
    theme?: 'dark' | 'light'
    glowColor?: string
    spotlightRadius?: number
    scrollLightRadius?: number
    particleCount?: number
    enableSpotlight?: boolean
    enableBorderGlow?: boolean
    enableScrollLight?: boolean
    clickEffect?: boolean
    intro?: boolean
    disableAnimations?: boolean
  }>(),
  {
    theme: 'dark',
    spotlightRadius: 340,
    scrollLightRadius: 460,
    particleCount: 16,
    enableSpotlight: true,
    enableBorderGlow: true,
    enableScrollLight: true,
    clickEffect: true,
    intro: true,
    disableAnimations: false,
  },
)

const THEMES: Record<'dark' | 'light', Record<string, string | number>> = {
  dark: {
    '--mb-surface': 'linear-gradient(180deg, rgba(14, 43, 63, 0.96) 0%, rgba(9, 29, 44, 0.98) 100%)',
    '--mb-edge': 'rgba(186, 230, 253, 0.12)',
    '--mb-highlight': 'rgba(224, 247, 255, 0.1)',
    '--mb-shadow': '0 22px 44px -26px rgba(2, 12, 24, 0.85), 0 8px 18px -12px rgba(2, 12, 24, 0.55)',
    '--mb-glow-alpha': 0.9,
    '--mb-spot-alpha': 0.085,
    '--mb-scroll-spot-alpha': 0.05,
  },
  light: {
    '--mb-surface': 'linear-gradient(180deg, #ffffff 0%, #f3fafe 100%)',
    '--mb-edge': 'rgba(2, 119, 182, 0.14)',
    '--mb-highlight': 'rgba(255, 255, 255, 0.95)',
    '--mb-shadow': '0 20px 42px -28px rgba(3, 48, 73, 0.2), 0 8px 18px -12px rgba(3, 48, 73, 0.1)',
    '--mb-glow-alpha': 0.62,
    '--mb-spot-alpha': 0.045,
    '--mb-scroll-spot-alpha': 0.035,
  },
}

const DEFAULT_GLOW: Record<'dark' | 'light', RgbTuple> = {
  dark: [72, 203, 228],
  light: [2, 132, 199],
}

const rootRef = ref<HTMLElement | null>(null)
const prefersReducedMotion = ref(
  typeof window !== 'undefined' &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches,
)

function clamp(value: number, min: number, max: number): number {
  return Math.min(max, Math.max(min, value))
}

function parseRgb(value?: string): RgbTuple | null {
  if (!value) return null
  const text = value.trim()
  const hex = /^#?([0-9a-f]{3}|[0-9a-f]{6})$/i.exec(text)
  if (hex && hex[1]) {
    const raw = hex[1]
    const full = raw.length === 3 ? raw.replace(/./g, (d) => d + d) : raw
    return [
      parseInt(full.slice(0, 2), 16),
      parseInt(full.slice(2, 4), 16),
      parseInt(full.slice(4, 6), 16),
    ]
  }
  const nums = text.match(/[\d.]+/g)
  if (nums && nums.length >= 3 && /^(rgba?\(|[\d.\s,]+$)/i.test(text)) {
    return [
      clamp(Math.round(parseFloat(nums[0] ?? '0')), 0, 255),
      clamp(Math.round(parseFloat(nums[1] ?? '0')), 0, 255),
      clamp(Math.round(parseFloat(nums[2] ?? '0')), 0, 255),
    ]
  }
  return null
}

const palette = computed<'dark' | 'light'>(() => (props.theme === 'light' ? 'light' : 'dark'))
const glow = computed<RgbTuple>(() => parseRgb(props.glowColor) ?? DEFAULT_GLOW[palette.value])
const motionEnabled = computed(() => !props.disableAnimations && !prefersReducedMotion.value)
const introEnabled = computed(() => motionEnabled.value && props.intro)

const stageStyle = computed<CSSProperties>(() => {
  const pal = palette.value
  const spot = Math.max(80, props.spotlightRadius)
  const scrollSpot = Math.max(120, props.scrollLightRadius)
  const g = glow.value

  return {
    ...THEMES[pal],
    '--mb-glow-rgb': g.join(', '),
    '--mb-spot-size': `${spot}px`,
    '--mb-border-size': `${Math.round(spot * 0.78)}px`,
    '--mb-scroll-size': `${scrollSpot}px`,
    '--mb-scroll-border-size': `${Math.round(scrollSpot * 0.85)}px`,
  } as CSSProperties
})

const cards = new Map<number, MagicBentoCardEntry>()
const states = new Map<number, CardState>()
let nextCardId = 1

let scheduleWake: (() => void) | null = null
let markDirty: (() => void) | null = null
let revealObserver: IntersectionObserver | null = null
let introOrder = 0

function createState(): CardState {
  return {
    hot: 0,
    stars: 0,
    particles: null,
    active: false,
    drawn: false,
    entered: !introEnabled.value,
    written: {},
  }
}

provide(MAGIC_BENTO_STAGE_KEY, {
  registerCard(entry) {
    const id = nextCardId++
    cards.set(id, { id, ...entry })
    const st = createState()
    states.set(id, st)
    if (!introEnabled.value || !revealObserver) {
      entry.element.style.setProperty('--mb-delay', '0ms')
      entry.element.dataset.state = 'in'
      st.entered = true
    } else {
      entry.element.style.setProperty('--mb-delay', `${Math.min(introOrder++ * 55, 340)}ms`)
      revealObserver.observe(entry.element)
    }
    markDirty?.()
    scheduleWake?.()
    return id
  },
  unregisterCard(id) {
    const existing = cards.get(id)
    if (existing && revealObserver) {
      revealObserver.unobserve(existing.element)
    }
    cards.delete(id)
    states.delete(id)
  },
  updateCard(id, patch) {
    const existing = cards.get(id)
    if (!existing) return
    cards.set(id, { ...existing, ...patch })
    markDirty?.()
    scheduleWake?.()
  },
  notifyLayoutChange() {
    markDirty?.()
    scheduleWake?.()
  },
})

onMounted(() => {
  const root = rootRef.value
  if (!root) return

  const mediaQuery = window.matchMedia('(prefers-reduced-motion: reduce)')
  prefersReducedMotion.value = mediaQuery.matches
  const onMotionPrefChange = (e: MediaQueryListEvent) => {
    prefersReducedMotion.value = e.matches
  }
  mediaQuery.addEventListener('change', onMotionPrefChange)

  const pointer = { x: -1e5, y: -1e5, inside: false }
  const light = { x: -1e5, y: -1e5, near: 0, ready: false }
  const scrollBeam = {
    x: 0,
    y: 0,
    tx: 0,
    ty: 0,
    sa: 0,
    targetSa: 0.28,
    energy: 0,
    wheelFrac: 0,
    wheelDeltaAccum: 0,
    lastY: typeof window !== 'undefined' ? window.scrollY : 0,
    ready: false,
  }
  const wave = { x: 0, y: 0, t: -1, duration: 1.05, reach: 900 }
  const rects = new Map<number, DOMRect>()

  let bounds: DOMRect | null = null
  let dirty = true
  let raf = 0
  let last = 0
  let visible = true

  const write = (element: HTMLElement, state: CardState, name: string, value: string) => {
    if (state.written[name] === value) return
    state.written[name] = value
    element.style.setProperty(name, value)
  }

  const measure = () => {
    dirty = false
    bounds = root.getBoundingClientRect()
    rects.clear()
    const ratio = Math.min(window.devicePixelRatio || 1, 2)
    cards.forEach((entry, id) => {
      const rect = entry.element.getBoundingClientRect()
      rects.set(id, rect)
      if (entry.canvas) {
        const w = Math.max(1, Math.round(rect.width * ratio))
        const h = Math.max(1, Math.round(rect.height * ratio))
        if (entry.canvas.width !== w || entry.canvas.height !== h) {
          entry.canvas.width = w
          entry.canvas.height = h
        }
      }
    })
  }

  const updateScrollTargets = () => {
    if (!bounds) return
    const docMax = Math.max(0, document.documentElement.scrollHeight - window.innerHeight)
    const frac =
      docMax > 24
        ? clamp(window.scrollY / docMax, 0, 1)
        : scrollBeam.wheelFrac

    const topY = Math.max(bounds.top + 48, 72)
    const bottomY = Math.min(bounds.bottom - 48, window.innerHeight - 60)
    const spanY = Math.max(120, bottomY - topY)
    scrollBeam.ty = topY + spanY * frac
    scrollBeam.tx =
      bounds.left +
      bounds.width * (0.5 + 0.36 * Math.sin(frac * Math.PI * 1.45 - 0.72))

    if (!scrollBeam.ready) {
      scrollBeam.x = scrollBeam.tx
      scrollBeam.y = scrollBeam.ty
      scrollBeam.ready = true
    }
  }

  const startWave = (x: number, y: number, duration = 1.05) => {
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
      ) + 160
  }

  const seed = (id: number, rect: DOMRect): Particle[] => {
    const count = clamp(Math.round(props.particleCount), 0, 80)
    const state = states.get(id) ?? createState()
    if (state.particles && state.particles.length === count) return state.particles
    state.particles = Array.from({ length: count }, () => ({
      x: Math.random() * rect.width,
      y: Math.random() * rect.height,
      vx: (Math.random() - 0.5) * 5,
      vy: -3 - Math.random() * 8,
      size: 0.6 + Math.random() * 1.0,
      phase: Math.random() * Math.PI * 2,
      rate: 1.1 + Math.random() * 2.1,
    }))
    return state.particles
  }

  const drawStars = (
    entry: MagicBentoCardEntry,
    rect: DOMRect,
    state: CardState,
    lx: number,
    ly: number,
    dt: number,
    now: number,
  ) => {
    const canvas = entry.canvas
    if (!canvas) return
    const ctx = canvas.getContext('2d')
    if (!ctx) return
    const ratio = canvas.width / Math.max(1, rect.width)
    ctx.setTransform(1, 0, 0, 1, 0, 0)
    ctx.clearRect(0, 0, canvas.width, canvas.height)
    if (state.stars < 0.005) return
    const particles = seed(entry.id, rect)
    const reach = Math.max(80, props.spotlightRadius) * 0.72
    const [r, g, b] = entry.accentRgb ?? glow.value
    ctx.setTransform(ratio, 0, 0, ratio, 0, 0)
    for (const p of particles) {
      p.x += p.vx * dt
      p.y += p.vy * dt
      if (p.y < -4) {
        p.y = rect.height + 4
        p.x = Math.random() * rect.width
      }
      if (p.x < -4) p.x = rect.width + 4
      if (p.x > rect.width + 4) p.x = -4
      const dist = Math.hypot(p.x - lx, p.y - ly) / reach
      if (dist >= 1) continue
      const falloff = 1 - dist * dist * (3 - 2 * dist)
      const twinkle = 0.55 + 0.45 * Math.sin(now * 0.001 * p.rate + p.phase)
      const alpha = state.stars * falloff * twinkle
      if (alpha < 0.01) continue
      ctx.fillStyle = `rgba(${r}, ${g}, ${b}, ${alpha.toFixed(3)})`
      ctx.beginPath()
      ctx.arc(p.x, p.y, p.size, 0, Math.PI * 2)
      ctx.fill()
    }
  }

  const frame = (now: number) => {
    raf = 0
    const dt = Math.min(0.05, (now - last) / 1000 || 0.016)
    last = now
    if (dirty) measure()
    updateScrollTargets()

    const motion = motionEnabled.value
    const spotRadius = Math.max(80, props.spotlightRadius)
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
    const fade = 1 - Math.exp(-dt / (near > light.near ? 0.11 : 0.36))
    light.near += (near - light.near) * fade
    if (Math.abs(near - light.near) < 0.002) light.near = near
    else busy = true
    if (Math.abs(pointer.x - light.x) + Math.abs(pointer.y - light.y) > 0.3) busy = true

    // Smooth Scroll Light interpolation + energy decay
    const scrollFollow = 1 - Math.exp(-dt / 0.085)
    scrollBeam.x += (scrollBeam.tx - scrollBeam.x) * scrollFollow
    scrollBeam.y += (scrollBeam.ty - scrollBeam.y) * scrollFollow
    scrollBeam.energy *= Math.exp(-dt / 0.38)
    if (scrollBeam.energy < 0.004) scrollBeam.energy = 0
    else busy = true

    const ambientBase = motion && props.enableScrollLight ? 0.28 : 0
    const targetSa = motion && props.enableScrollLight ? clamp(ambientBase + scrollBeam.energy * 0.72, 0, 1) : 0
    scrollBeam.sa += (targetSa - scrollBeam.sa) * (1 - Math.exp(-dt / (targetSa > scrollBeam.sa ? 0.08 : 0.36)))
    if (Math.abs(targetSa - scrollBeam.sa) < 0.002) scrollBeam.sa = targetSa
    else busy = true
    if (Math.abs(scrollBeam.tx - scrollBeam.x) + Math.abs(scrollBeam.ty - scrollBeam.y) > 0.4) busy = true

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

    cards.forEach((entry, id) => {
      const rect = rects.get(id)
      const state = states.get(id)
      if (!rect || !state) return

      const lx = light.x - rect.left
      const ly = light.y - rect.top
      const sx = scrollBeam.x - rect.left
      const sy = scrollBeam.y - rect.top
      const px = pointer.x - rect.left
      const py = pointer.y - rect.top
      const inside =
        pointer.inside && state.entered && px >= 0 && py >= 0 && px <= rect.width && py <= rect.height

      if (inside !== state.active) {
        state.active = inside
        if (inside) entry.element.dataset.active = ''
        else delete entry.element.dataset.active
      }

      const hotTarget = inside && props.enableSpotlight && entry.spotlight ? 1 : 0
      state.hot += (hotTarget - state.hot) * (1 - Math.exp(-dt / (hotTarget > state.hot ? 0.14 : 0.3)))
      if (Math.abs(hotTarget - state.hot) < 0.002) state.hot = hotTarget
      else busy = true

      write(entry.element, state, '--mb-x', `${lx.toFixed(1)}px`)
      write(entry.element, state, '--mb-y', `${ly.toFixed(1)}px`)
      write(
        entry.element,
        state,
        '--mb-near',
        (props.enableBorderGlow && entry.borderGlow ? light.near : 0).toFixed(3),
      )
      write(entry.element, state, '--mb-hot', state.hot.toFixed(3))
      write(entry.element, state, '--mb-sx', `${sx.toFixed(1)}px`)
      write(entry.element, state, '--mb-sy', `${sy.toFixed(1)}px`)
      write(
        entry.element,
        state,
        '--mb-sa',
        (props.enableScrollLight && entry.scrollLight ? scrollBeam.sa : 0).toFixed(3),
      )
      write(entry.element, state, '--mb-wx', `${(wave.x - rect.left).toFixed(1)}px`)
      write(entry.element, state, '--mb-wy', `${(wave.y - rect.top).toFixed(1)}px`)
      write(entry.element, state, '--mb-wr', `${waveRadius.toFixed(1)}px`)
      write(entry.element, state, '--mb-wa', waveAlpha.toFixed(3))

      if (entry.canvas) {
        const starTarget = inside && motion ? 1 : 0
        state.stars += (starTarget - state.stars) * (1 - Math.exp(-dt / (starTarget ? 0.28 : 0.48)))
        if (state.stars < 0.004 && !starTarget) state.stars = 0
        if (state.stars > 0 || starTarget) {
          drawStars(entry, rect, state, lx, ly, dt, now)
          state.drawn = true
          busy = true
        } else if (state.drawn) {
          drawStars(entry, rect, state, lx, ly, dt, now)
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

  scheduleWake = wake
  markDirty = () => {
    dirty = true
  }

  const triggerScrollPulse = (deltaPixels: number, clientYHint?: number) => {
    if (!motionEnabled.value || !props.enableScrollLight) return
    dirty = true
    scrollBeam.energy = 1
    scrollBeam.wheelDeltaAccum += Math.abs(deltaPixels)

    const docMax = Math.max(0, document.documentElement.scrollHeight - window.innerHeight)
    if (docMax <= 24) {
      scrollBeam.wheelFrac = clamp(scrollBeam.wheelFrac + deltaPixels * 0.0018, 0, 1)
    }

    if (scrollBeam.wheelDeltaAccum >= 180 && wave.t < 0 && bounds) {
      scrollBeam.wheelDeltaAccum = 0
      updateScrollTargets()
      startWave(scrollBeam.tx, clientYHint ?? scrollBeam.ty, 1.0)
    }
    wake()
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
    wake()
  }

  const onClick = (event: MouseEvent) => {
    if (!props.clickEffect || !motionEnabled.value) return
    const target = event.target
    if (!(target instanceof Element)) return
    const cardEl = target.closest('.mb-stage-card')
    if (!(cardEl instanceof HTMLElement)) return
    if (dirty) measure()
    if (event.detail === 0) {
      const rect = cardEl.getBoundingClientRect()
      startWave(rect.left + rect.width / 2, rect.top + rect.height / 2, 1.05)
    } else {
      startWave(event.clientX, event.clientY, 1.05)
    }
    wake()
  }

  const onWindowScroll = () => {
    const nextY = window.scrollY
    const delta = nextY - scrollBeam.lastY
    scrollBeam.lastY = nextY
    triggerScrollPulse(Math.abs(delta) > 0 ? delta : 12)
  }

  const onWheel = (event: WheelEvent) => {
    if (Math.abs(event.deltaY) < 2) return
    triggerScrollPulse(event.deltaY, event.clientY)
  }

  const onResize = () => {
    dirty = true
    wake()
  }

  if (typeof IntersectionObserver !== 'undefined') {
    revealObserver = new IntersectionObserver(
      (entries, observer) => {
        let waveFired = false
        for (const obsEntry of entries) {
          if (!obsEntry.isIntersecting) continue
          const el = obsEntry.target as HTMLElement
          observer.unobserve(el)
          el.dataset.state = 'in'
          cards.forEach((card, id) => {
            if (card.element === el) {
              const st = states.get(id)
              if (st) st.entered = true
            }
          })
          if (!waveFired && bounds && wave.t < 0) {
            waveFired = true
            const r = obsEntry.boundingClientRect
            window.setTimeout(() => {
              startWave(r.left + r.width * 0.2, r.top + r.height * 0.2, 1.35)
              wake()
            }, 140)
          }
        }
        wake()
      },
      { threshold: 0.08 },
    )

    cards.forEach((entry, id) => {
      if (introEnabled.value) {
        entry.element.style.setProperty('--mb-delay', `${Math.min(introOrder++ * 55, 340)}ms`)
        revealObserver?.observe(entry.element)
      } else {
        entry.element.style.setProperty('--mb-delay', '0ms')
        entry.element.dataset.state = 'in'
        const st = states.get(id)
        if (st) st.entered = true
      }
    })
  } else {
    cards.forEach((entry, id) => {
      entry.element.dataset.state = 'in'
      const st = states.get(id)
      if (st) st.entered = true
    })
  }

  const resizeObserver = new ResizeObserver(() => {
    dirty = true
    wake()
  })
  resizeObserver.observe(root)

  const visibilityObserver = new IntersectionObserver((entries) => {
    visible = entries.some((e) => e.isIntersecting)
    if (visible) {
      dirty = true
      wake()
    }
  })
  visibilityObserver.observe(root)

  window.addEventListener('pointermove', onPointerMove, { passive: true })
  window.addEventListener('scroll', onWindowScroll, { passive: true, capture: true })
  window.addEventListener('wheel', onWheel, { passive: true })
  window.addEventListener('resize', onResize, { passive: true })
  document.addEventListener('pointerout', onPointerOut)
  root.addEventListener('click', onClick)

  // Initial scroll light settle + gentle entrance gleam
  measure()
  updateScrollTargets()
  wake()

  onBeforeUnmount(() => {
    cancelAnimationFrame(raf)
    revealObserver?.disconnect()
    revealObserver = null
    resizeObserver.disconnect()
    visibilityObserver.disconnect()
    mediaQuery.removeEventListener('change', onMotionPrefChange)
    window.removeEventListener('pointermove', onPointerMove)
    window.removeEventListener('scroll', onWindowScroll, { capture: true })
    window.removeEventListener('wheel', onWheel)
    window.removeEventListener('resize', onResize)
    document.removeEventListener('pointerout', onPointerOut)
    root.removeEventListener('click', onClick)
    scheduleWake = null
    markDirty = null
  })
})

watch(
  () => [props.theme, props.glowColor, props.spotlightRadius, props.scrollLightRadius, props.enableScrollLight],
  () => {
    markDirty?.()
    scheduleWake?.()
  },
)
</script>

<template>
  <div
    ref="rootRef"
    class="mb-stage"
    :data-motion="motionEnabled ? '' : undefined"
    :data-intro="introEnabled ? '' : undefined"
    :style="stageStyle"
  >
    <slot />
  </div>
</template>

<style>
.mb-stage {
  --mb-spring: cubic-bezier(0.34, 1.35, 0.64, 1);
  display: flex;
  flex-direction: column;
  gap: 16px;
  min-width: 0;
}

.mb-stage-card {
  position: relative;
  display: flex;
  flex-direction: column;
  min-width: 0;
  overflow: hidden;
  border-radius: var(--mb-card-radius, 18px);
  background: var(--mb-surface);
  box-shadow: var(--mb-shadow);
  isolation: isolate;
}

.mb-stage[data-intro] .mb-stage-card {
  opacity: 0;
  transform: translate3d(0, 14px, 0) scale(0.985);
}

.mb-stage[data-intro] .mb-stage-card[data-state='in'] {
  opacity: 1;
  transform: none;
  transition:
    opacity 440ms cubic-bezier(0.22, 1, 0.36, 1) var(--mb-delay, 0ms),
    transform 740ms var(--mb-spring) var(--mb-delay, 0ms);
}

.mb-stage-card__light {
  position: absolute;
  inset: 0;
  z-index: 1;
  border-radius: inherit;
  pointer-events: none;
  background:
    radial-gradient(
      var(--mb-spot-size) circle at var(--mb-x, -999px) var(--mb-y, -999px),
      rgba(var(--mb-card-glow-rgb, var(--mb-glow-rgb)), calc(var(--mb-spot-alpha) * var(--mb-hot, 0) * 1)) 0%,
      rgba(var(--mb-card-glow-rgb, var(--mb-glow-rgb)), calc(var(--mb-spot-alpha) * var(--mb-hot, 0) * 0.72)) 35%,
      rgba(var(--mb-card-glow-rgb, var(--mb-glow-rgb)), calc(var(--mb-spot-alpha) * var(--mb-hot, 0) * 0.25)) 70%,
      rgba(var(--mb-card-glow-rgb, var(--mb-glow-rgb)), 0) 100%
    ),
    radial-gradient(
      var(--mb-scroll-size) circle at var(--mb-sx, -999px) var(--mb-sy, -999px),
      rgba(var(--mb-card-glow-rgb, var(--mb-glow-rgb)), calc(var(--mb-scroll-spot-alpha) * var(--mb-sa, 0) * 1)) 0%,
      rgba(var(--mb-card-glow-rgb, var(--mb-glow-rgb)), calc(var(--mb-scroll-spot-alpha) * var(--mb-sa, 0) * 0.45)) 48%,
      rgba(var(--mb-card-glow-rgb, var(--mb-glow-rgb)), 0) 100%
    );
}

.mb-stage-card__stars {
  position: absolute;
  inset: 0;
  z-index: 1;
  display: block;
  width: 100%;
  height: 100%;
  pointer-events: none;
}

.mb-stage-card__body {
  position: relative;
  z-index: 2;
  flex: 1;
  min-width: 0;
  min-height: 0;
  display: flex;
  flex-direction: column;
}

/* Flatten nested inner .card border/bg with zero specificity so KPI top accents stay crisp */
:where(.mb-stage-card__body > .card) {
  flex: 1;
  min-height: 0;
  border: 0;
  background: transparent;
  box-shadow: none;
  border-radius: inherit;
}

.mb-stage-card__rim {
  position: absolute;
  inset: 0;
  z-index: 3;
  border-radius: inherit;
  box-shadow:
    inset 0 0 0 1px var(--mb-edge),
    inset 0 1px 0 var(--mb-highlight);
  pointer-events: none;
}

.mb-stage-card__border {
  position: absolute;
  inset: 0;
  z-index: 4;
  box-sizing: border-box;
  padding: 1.25px;
  border-radius: inherit;
  pointer-events: none;
  background:
    radial-gradient(
      var(--mb-border-size) circle at var(--mb-x, -999px) var(--mb-y, -999px),
      rgba(var(--mb-card-glow-rgb, var(--mb-glow-rgb)), calc(var(--mb-glow-alpha) * var(--mb-near, 0) * 1)) 0%,
      rgba(var(--mb-card-glow-rgb, var(--mb-glow-rgb)), calc(var(--mb-glow-alpha) * var(--mb-near, 0) * 0.85)) 28%,
      rgba(var(--mb-card-glow-rgb, var(--mb-glow-rgb)), calc(var(--mb-glow-alpha) * var(--mb-near, 0) * 0.42)) 58%,
      rgba(var(--mb-card-glow-rgb, var(--mb-glow-rgb)), 0) 100%
    ),
    radial-gradient(
      var(--mb-scroll-border-size) circle at var(--mb-sx, -999px) var(--mb-sy, -999px),
      rgba(var(--mb-card-glow-rgb, var(--mb-glow-rgb)), calc(var(--mb-glow-alpha) * var(--mb-sa, 0) * 0.95)) 0%,
      rgba(var(--mb-card-glow-rgb, var(--mb-glow-rgb)), calc(var(--mb-glow-alpha) * var(--mb-sa, 0) * 0.56)) 36%,
      rgba(var(--mb-card-glow-rgb, var(--mb-glow-rgb)), calc(var(--mb-glow-alpha) * var(--mb-sa, 0) * 0.16)) 70%,
      rgba(var(--mb-card-glow-rgb, var(--mb-glow-rgb)), 0) 100%
    ),
    radial-gradient(
      circle at var(--mb-wx, -999px) var(--mb-wy, -999px),
      rgba(var(--mb-card-glow-rgb, var(--mb-glow-rgb)), 0) calc(var(--mb-wr, 0px) - 120px),
      rgba(var(--mb-card-glow-rgb, var(--mb-glow-rgb)), calc(var(--mb-glow-alpha) * var(--mb-wa, 0) * 0.25)) calc(var(--mb-wr, 0px) - 65px),
      rgba(var(--mb-card-glow-rgb, var(--mb-glow-rgb)), calc(var(--mb-glow-alpha) * var(--mb-wa, 0) * 0.85)) calc(var(--mb-wr, 0px) - 22px),
      rgba(var(--mb-card-glow-rgb, var(--mb-glow-rgb)), calc(var(--mb-glow-alpha) * var(--mb-wa, 0))) calc(var(--mb-wr, 0px) - 4px),
      rgba(var(--mb-card-glow-rgb, var(--mb-glow-rgb)), 0) var(--mb-wr, 0px)
    );
  -webkit-mask:
    linear-gradient(#000 0 0) content-box,
    linear-gradient(#000 0 0);
  -webkit-mask-composite: xor;
  mask:
    linear-gradient(#000 0 0) content-box exclude,
    linear-gradient(#000 0 0);
}

@media (prefers-reduced-motion: reduce) {
  .mb-stage[data-intro] .mb-stage-card {
    opacity: 1;
    transform: none;
    transition: none;
  }
}
</style>
