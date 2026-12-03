<script lang="ts">
// Shared WebGL2 renderer so unlimited SpecularButton instances share one WebGL2 context
const VERTEX = `#version 300 es
in vec2 aPosition;
void main() {
  gl_Position = vec4(aPosition, 0.0, 1.0);
}`

const FRAGMENT = `#version 300 es
precision highp float;
uniform vec2 uCenter;
uniform vec2 uHalf;
uniform float uRadius;
uniform float uPx;
uniform float uSpot;
uniform vec2 uEntry;
uniform vec3 uLineColor;
uniform vec3 uBaseColor;
uniform float uIntensity;
uniform vec2 uWindow;
uniform float uThickness;
uniform float uGlow;
out vec4 outColor;

float roundedBox(vec2 p, vec2 b, float r) {
  vec2 q = abs(p) - b + r;
  return length(max(q, 0.0)) + min(max(q.x, q.y), 0.0) - r;
}

float loopPosition(vec2 p, vec2 b, float r) {
  vec2 inner = b - r;
  float arc = 1.5707963 * r;
  float quarter = inner.x + inner.y + arc;
  vec2 a = abs(p);
  vec2 q = a - inner;
  float s = q.x > 0.0 && q.y > 0.0
    ? inner.y + atan(q.y, q.x) * r
    : (q.x > q.y ? min(a.y, inner.y) : inner.y + arc + inner.x - min(a.x, inner.x));
  if (p.x < 0.0) s = p.y >= 0.0 ? 2.0 * quarter - s : 2.0 * quarter + s;
  else if (p.y < 0.0) s = 4.0 * quarter - s;
  return s / max(4.0 * quarter, 0.0001);
}

float lobe(float position, float center) {
  float gap = abs(fract(position - center + 0.5) - 0.5);
  return 1.0 - smoothstep(uWindow.x, uWindow.x + uWindow.y, gap);
}

void main() {
  vec2 p = gl_FragCoord.xy - uCenter;
  float d = roundedBox(p, uHalf, uRadius);
  float position = loopPosition(p, uHalf, uRadius);
  float key = lobe(position, uSpot);
  float back = lobe(position, uSpot + 0.5);
  float streak = key + back * 0.45;
  float width = max(uThickness * uPx * mix(1.0, max(key, back), 0.6), 0.35);
  float band = smoothstep(-width - 0.6, -width + 0.6, d) * (1.0 - smoothstep(-0.6, 0.6, d));
  float hair = smoothstep(-uPx - 0.6, -uPx + 0.6, d) * (1.0 - smoothstep(-0.6, 0.6, d));
  float inside = 1.0 - smoothstep(-0.6, 0.6, d);
  vec2 pool = (p - uEntry) / (uHalf.y * vec2(1.6, 1.1));
  float glow = streak * 0.2 * exp(-abs(d + width * 0.5) / (5.0 * uPx)) + inside * 0.08 * exp(-dot(pool, pool));
  float light = clamp((band * streak + glow * uGlow) * uIntensity, 0.0, 1.0);
  vec4 base = vec4(uBaseColor, 1.0) * hair * 0.6;
  outColor = vec4(uLineColor, 1.0) * light + base * (1.0 - light);
}`

const UNIFORM_NAMES = [
  'uCenter',
  'uHalf',
  'uRadius',
  'uPx',
  'uSpot',
  'uEntry',
  'uLineColor',
  'uBaseColor',
  'uIntensity',
  'uWindow',
  'uThickness',
  'uGlow',
] as const

type UniformName = (typeof UNIFORM_NAMES)[number]

interface SharedGlContext {
  glCanvas: HTMLCanvasElement
  gl: WebGL2RenderingContext
  program: WebGLProgram
  vao: WebGLVertexArrayObject | null
  uniforms: Record<UniformName, WebGLUniformLocation | null>
}

const compileShader = (gl: WebGL2RenderingContext, type: number, source: string): WebGLShader | null => {
  const shader = gl.createShader(type)
  if (!shader) return null
  gl.shaderSource(shader, source)
  gl.compileShader(shader)
  if (gl.getShaderParameter(shader, gl.COMPILE_STATUS)) return shader
  gl.deleteShader(shader)
  return null
}

const linkProgram = (gl: WebGL2RenderingContext): WebGLProgram | null => {
  const vertex = compileShader(gl, gl.VERTEX_SHADER, VERTEX)
  const fragment = compileShader(gl, gl.FRAGMENT_SHADER, FRAGMENT)
  const program = gl.createProgram()
  if (!vertex || !fragment || !program) return null
  gl.attachShader(program, vertex)
  gl.attachShader(program, fragment)
  gl.bindAttribLocation(program, 0, 'aPosition')
  gl.linkProgram(program)
  gl.deleteShader(vertex)
  gl.deleteShader(fragment)
  if (gl.getProgramParameter(program, gl.LINK_STATUS)) return program
  gl.deleteProgram(program)
  return null
}

let sharedGl: SharedGlContext | null = null
let glUnavailable = false
let probeCtx: CanvasRenderingContext2D | null = null
const colorCache = new Map<string, [number, number, number]>()

const getSharedGl = (): SharedGlContext | null => {
  if (glUnavailable || typeof document === 'undefined') return null
  if (sharedGl && !sharedGl.gl.isContextLost()) return sharedGl

  const glCanvas = document.createElement('canvas')
  const gl = glCanvas.getContext('webgl2', {
    alpha: true,
    premultipliedAlpha: true,
    antialias: false,
    depth: false,
    stencil: false,
  })
  if (!gl) {
    glUnavailable = true
    return null
  }
  const program = linkProgram(gl)
  if (!program) {
    glUnavailable = true
    return null
  }

  const uniforms = {} as Record<UniformName, WebGLUniformLocation | null>
  for (const name of UNIFORM_NAMES) {
    uniforms[name] = gl.getUniformLocation(program, name)
  }

  const buffer = gl.createBuffer()
  const vao = gl.createVertexArray()
  gl.bindVertexArray(vao)
  gl.bindBuffer(gl.ARRAY_BUFFER, buffer)
  gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW)
  gl.enableVertexAttribArray(0)
  gl.vertexAttribPointer(0, 2, gl.FLOAT, false, 0, 0)
  gl.bindVertexArray(null)

  sharedGl = { glCanvas, gl, program, vao, uniforms }
  return sharedGl
}

const resolveRgb = (value: string): [number, number, number] => {
  const cached = colorCache.get(value)
  if (cached) return cached
  let rgb: [number, number, number] = [1, 1, 1]
  if (!probeCtx && typeof document !== 'undefined') {
    probeCtx = document.createElement('canvas').getContext('2d', { willReadFrequently: true })
  }
  if (probeCtx) {
    probeCtx.clearRect(0, 0, 1, 1)
    probeCtx.fillStyle = '#000000'
    probeCtx.fillStyle = value
    probeCtx.fillRect(0, 0, 1, 1)
    const d = probeCtx.getImageData(0, 0, 1, 1).data
    rgb = [(d[0] ?? 255) / 255, (d[1] ?? 255) / 255, (d[2] ?? 255) / 255]
  }
  colorCache.set(value, rgb)
  return rgb
}
</script>

<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch, type CSSProperties } from 'vue'

export type SpecularButtonSize = 'sm' | 'md' | 'lg'

interface Props {
  size?: SpecularButtonSize
  radius?: number
  tint?: string
  tintOpacity?: number
  blur?: number
  textColor?: string
  lineColor?: string
  baseColor?: string
  intensity?: number
  idleIntensity?: number
  shineSize?: number
  shineFade?: number
  thickness?: number
  glow?: number
  speed?: number
  followMouse?: boolean
  proximity?: number
  autoAnimate?: boolean
  disabled?: boolean
  type?: 'button' | 'submit' | 'reset'
  href?: string
  target?: string
  rel?: string
  className?: string
  customStyle?: CSSProperties
}

const props = withDefaults(defineProps<Props>(), {
  size: 'lg',
  radius: 18,
  tint: '#ffffff',
  tintOpacity: 0.04,
  blur: 0,
  textColor: '#f5f5f5',
  lineColor: '#ffffff',
  baseColor: '#525252',
  intensity: 1,
  idleIntensity: 0.35,
  shineSize: 10,
  shineFade: 34,
  thickness: 1.2,
  glow: 1,
  speed: 0.35,
  followMouse: true,
  proximity: 250,
  autoAnimate: false,
  disabled: false,
  type: 'button',
  href: undefined,
  target: undefined,
  rel: undefined,
  className: '',
  customStyle: undefined,
})

const PAD = 24
const TAU = Math.PI * 2

const clamp = (value: number, min: number, max: number): number => Math.min(max, Math.max(min, value))
const wrap = (value: number): number => value - Math.floor(value)

const loopPosition = (x: number, y: number, halfX: number, halfY: number, r: number): number => {
  const innerX = halfX - r
  const innerY = halfY - r
  const arc = (Math.PI / 2) * r
  const quarter = innerX + innerY + arc
  const ax = Math.abs(x)
  const ay = Math.abs(y)
  const qx = ax - innerX
  const qy = ay - innerY
  let s: number
  if (qx > 0 && qy > 0) s = innerY + Math.atan2(qy, qx) * r
  else if (qx > qy) s = Math.min(ay, innerY)
  else s = innerY + arc + innerX - Math.min(ax, innerX)
  if (x < 0) s = y >= 0 ? 2 * quarter - s : 2 * quarter + s
  else if (y < 0) s = 4 * quarter - s
  return wrap(s / Math.max(4 * quarter, 0.0001))
}

const rimPoint = (position: number, halfX: number, halfY: number, r: number): [number, number] => {
  const innerX = halfX - r
  const innerY = halfY - r
  const arc = (Math.PI / 2) * r
  const quarter = innerX + innerY + arc
  let s = wrap(position) * 4 * quarter
  let signX = 1
  let signY = 1
  if (s > 3 * quarter) {
    s = 4 * quarter - s
    signY = -1
  } else if (s > 2 * quarter) {
    s -= 2 * quarter
    signX = -1
    signY = -1
  } else if (s > quarter) {
    s = 2 * quarter - s
    signX = -1
  }
  let x = innerX - (s - innerY - arc)
  let y = halfY
  if (s <= innerY) {
    x = halfX
    y = s
  } else if (s <= innerY + arc) {
    const angle = (s - innerY) / Math.max(r, 0.0001)
    x = innerX + Math.cos(angle) * r
    y = innerY + Math.sin(angle) * r
  }
  return [x * signX, y * signY]
}

const buttonRef = ref<HTMLElement | null>(null)
const canvasRef = ref<HTMLCanvasElement | null>(null)

const buttonStyle = computed<CSSProperties>(
  () =>
    ({
      '--sb-radius': `${props.radius}px`,
      '--sb-tint': props.tint,
      '--sb-tint-opacity': String(props.tintOpacity),
      '--sb-blur': `${props.blur}px`,
      '--sb-text-color': props.textColor,
      ...props.customStyle,
    }) as CSSProperties,
)

let wakeFn: (() => void) | null = null
let cleanupFn: (() => void) | null = null

const getSettings = () => ({
  radius: Math.max(0, props.radius),
  lineColor: String(props.lineColor),
  baseColor: String(props.baseColor),
  intensity: Math.max(0, props.intensity),
  idleIntensity: clamp(props.idleIntensity, 0, 1),
  shineSize: Math.max(0, props.shineSize),
  shineFade: Math.max(0, props.shineFade),
  thickness: Math.max(0, props.thickness),
  glow: Math.max(0, props.glow),
  speed: props.speed,
  followMouse: props.followMouse,
  proximity: Math.max(1, props.proximity),
  autoAnimate: props.autoAnimate,
  disabled: props.disabled,
})

let currentSettings = getSettings()

watch(
  () => ({ ...props }),
  () => {
    currentSettings = getSettings()
    wakeFn?.()
  },
  { deep: true },
)

onMounted(() => {
  const button = buttonRef.value
  const canvas = canvasRef.value
  const ctx2d = canvas?.getContext('2d') ?? null
  if (!button || !canvas || !ctx2d) return

  const reduce = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false
  const view = { width: 1, height: 1, ratio: 1 }
  const pointer = { x: 0, y: 0, known: false }
  const state = { spot: 0, level: 0, press: 0, ready: false }
  let raf = 0
  let last = 0
  let visible = true

  const cornerRadius = (s: ReturnType<typeof getSettings>) =>
    Math.min(s.radius, view.width / 2, view.height / 2)

  const restSpot = (s: ReturnType<typeof getSettings>) => {
    const r = cornerRadius(s)
    const inset = r * (1 - Math.SQRT1_2)
    return loopPosition(
      inset - view.width / 2,
      view.height / 2 - inset,
      view.width / 2,
      view.height / 2,
      r,
    )
  }

  const aim = (s: ReturnType<typeof getSettings>) => {
    if (!s.followMouse || s.disabled || !pointer.known) return null
    const rect = button.getBoundingClientRect()
    const scale = rect.width / view.width || 1
    const halfX = view.width / 2
    const halfY = view.height / 2
    const x = (pointer.x - rect.left - rect.width / 2) / scale
    const y = (rect.top + rect.height / 2 - pointer.y) / scale
    const distance = Math.hypot(Math.max(Math.abs(x) - halfX, 0), Math.max(Math.abs(y) - halfY, 0))
    const t = clamp(1 - distance / s.proximity, 0, 1)
    const near = t * t * (3 - 2 * t)
    const nearest = loopPosition(x, y, halfX, halfY, cornerRadius(s))
    if (distance > 0) return { spot: nearest, near }
    const depth = clamp(Math.min(halfX - Math.abs(x), halfY - Math.abs(y)) / (halfY * 0.8), 0, 1)
    const sway = restSpot(s) - (x / halfX) * 0.06 - (y / halfY) * 0.02
    const offset = sway - nearest - Math.round(sway - nearest)
    return { spot: wrap(nearest + offset * depth * depth * (3 - 2 * depth)), near }
  }

  const draw = (s: ReturnType<typeof getSettings>) => {
    const shared = getSharedGl()
    const cw = canvas.width
    const ch = canvas.height
    if (cw <= 0 || ch <= 0) return

    if (!shared) {
      // Fallback subtle crisp border if WebGL2 is unsupported
      ctx2d.clearRect(0, 0, cw, ch)
      return
    }

    const { glCanvas, gl, program, vao, uniforms } = shared
    if (glCanvas.width < cw) glCanvas.width = cw
    if (glCanvas.height < ch) glCanvas.height = ch

    const { width, height } = view
    const scaleX = cw / (width + PAD * 2)
    const scaleY = ch / (height + PAD * 2)

    gl.enable(gl.SCISSOR_TEST)
    gl.scissor(0, 0, cw, ch)
    gl.viewport(0, 0, cw, ch)
    gl.clearColor(0, 0, 0, 0)
    gl.clear(gl.COLOR_BUFFER_BIT)
    gl.useProgram(program)
    gl.uniform2f(uniforms.uCenter, (PAD + width / 2) * scaleX, (PAD + height / 2) * scaleY)
    gl.uniform2f(uniforms.uHalf, (width / 2) * scaleX, (height / 2) * scaleY)
    gl.uniform1f(uniforms.uRadius, Math.min(s.radius, width / 2, height / 2) * scaleX)
    gl.uniform1f(uniforms.uPx, view.ratio)
    const r = Math.min(s.radius, width / 2, height / 2)
    const [rimX, rimY] = rimPoint(state.spot, width / 2, height / 2, r)
    const pull =
      1 - Math.min(0.35 * (height / 2), Math.hypot(rimX, rimY)) / Math.max(Math.hypot(rimX, rimY), 0.0001)
    gl.uniform1f(uniforms.uSpot, state.spot)
    gl.uniform2f(uniforms.uEntry, rimX * pull * scaleX, rimY * pull * scaleY)
    gl.uniform3fv(uniforms.uLineColor, resolveRgb(s.lineColor))
    gl.uniform3fv(uniforms.uBaseColor, resolveRgb(s.baseColor))
    gl.uniform1f(uniforms.uIntensity, s.intensity * (state.level + state.press * 0.8))
    gl.uniform2f(
      uniforms.uWindow,
      s.shineSize / 360 + state.press * 0.06,
      s.shineFade / 360 + 0.0001,
    )
    gl.uniform1f(uniforms.uThickness, s.thickness)
    gl.uniform1f(uniforms.uGlow, s.glow)
    gl.bindVertexArray(vao)
    gl.drawArrays(gl.TRIANGLES, 0, 3)
    gl.bindVertexArray(null)
    gl.disable(gl.SCISSOR_TEST)

    ctx2d.clearRect(0, 0, cw, ch)
    ctx2d.drawImage(glCanvas, 0, glCanvas.height - ch, cw, ch, 0, 0, cw, ch)
  }

  const frame = (now: number) => {
    raf = 0
    if (!visible) return
    const s = currentSettings
    const dt = last ? Math.min(0.05, (now - last) / 1000 || 0) : 1 / 60
    last = now
    const target = aim(s)
    const spinning = s.autoAnimate && !reduce
    const steering = !!target && target.near > 0
    if (!state.ready) {
      state.spot = restSpot(s)
      state.level = s.autoAnimate ? 1 : s.idleIntensity
      state.ready = true
    }
    let diff = 0
    if (spinning && !steering) state.spot = wrap(state.spot + (s.speed / TAU) * dt)
    else {
      diff = (steering && target ? target.spot : restSpot(s)) - state.spot
      diff -= Math.round(diff)
      state.spot = wrap(state.spot + diff * (1 - Math.exp(-dt * 8)))
    }
    const level = s.autoAnimate
      ? 1
      : s.idleIntensity + (1 - s.idleIntensity) * (target ? target.near : 0)
    state.level += (level - state.level) * (1 - Math.exp(-dt * 7))
    state.press *= Math.exp(-dt * 5)
    draw(s)
    const settling =
      Math.abs(diff) > 0.0002 || Math.abs(level - state.level) > 0.001 || state.press > 0.002
    if (settling || (spinning && !steering)) raf = requestAnimationFrame(frame)
    else last = 0
  }

  const wake = () => {
    if (!raf && visible) raf = requestAnimationFrame(frame)
  }

  const measure = (entry?: ResizeObserverEntry) => {
    const box = entry?.borderBoxSize?.[0]
    view.width = Math.max(1, box ? box.inlineSize : button.offsetWidth)
    view.height = Math.max(1, box ? box.blockSize : button.offsetHeight)
    view.ratio = Math.min(window.devicePixelRatio || 1, 3)
    canvas.width = Math.max(1, Math.round((view.width + PAD * 2) * view.ratio))
    canvas.height = Math.max(1, Math.round((view.height + PAD * 2) * view.ratio))
    if (state.ready) draw(currentSettings)
    wake()
  }

  const onPointerMove = (event: PointerEvent) => {
    pointer.x = event.clientX
    pointer.y = event.clientY
    pointer.known = true
    wake()
  }

  const onPointerDown = (event: PointerEvent) => {
    pointer.x = event.clientX
    pointer.y = event.clientY
    pointer.known = true
    if (!currentSettings.disabled) state.press = 1
    wake()
  }

  const onPointerEnd = (event: PointerEvent) => {
    if (event.pointerType === 'mouse') return
    pointer.known = false
    wake()
  }

  const onPointerLeave = () => {
    pointer.known = false
    wake()
  }

  const resizeObserver = new ResizeObserver((entries) => measure(entries[entries.length - 1]))
  resizeObserver.observe(button)
  const intersection = new IntersectionObserver((entries) => {
    visible = entries.some((entry) => entry.isIntersecting)
    if (visible) {
      last = 0
      wake()
    }
  })
  intersection.observe(button)
  window.addEventListener('pointermove', onPointerMove, { passive: true })
  window.addEventListener('pointerup', onPointerEnd, { passive: true })
  window.addEventListener('pointercancel', onPointerEnd, { passive: true })
  document.documentElement.addEventListener('pointerleave', onPointerLeave)
  button.addEventListener('pointerdown', onPointerDown)
  measure()
  wakeFn = wake

  cleanupFn = () => {
    cancelAnimationFrame(raf)
    wakeFn = null
    resizeObserver.disconnect()
    intersection.disconnect()
    window.removeEventListener('pointermove', onPointerMove)
    window.removeEventListener('pointerup', onPointerEnd)
    window.removeEventListener('pointercancel', onPointerEnd)
    document.documentElement.removeEventListener('pointerleave', onPointerLeave)
    button.removeEventListener('pointerdown', onPointerDown)
  }
})

onUnmounted(() => {
  cleanupFn?.()
  cleanupFn = null
})
</script>

<template>
  <a
    v-if="href"
    ref="buttonRef"
    :href="href"
    :target="target"
    :rel="rel"
    :class="['specular-button', `specular-button--${size}`, className]"
    :style="buttonStyle"
  >
    <canvas ref="canvasRef" class="specular-button__light" aria-hidden="true" />
    <span class="specular-button__label">
      <slot>Get Started</slot>
    </span>
  </a>

  <button
    v-else
    ref="buttonRef"
    :type="type"
    :disabled="disabled"
    :class="['specular-button', `specular-button--${size}`, className]"
    :style="buttonStyle"
  >
    <canvas ref="canvasRef" class="specular-button__light" aria-hidden="true" />
    <span class="specular-button__label">
      <slot>Get Started</slot>
    </span>
  </button>
</template>

<style scoped>
.specular-button {
  --sb-radius: 18px;
  --sb-tint: #ffffff;
  --sb-tint-opacity: 0.04;
  --sb-blur: 0px;
  --sb-text-color: #f5f5f5;

  position: relative;
  isolation: isolate;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.5em;
  margin: 0;
  border: 0;
  border-radius: var(--sb-radius);
  font: inherit;
  font-weight: 600;
  line-height: 1;
  letter-spacing: 0.01em;
  text-decoration: none;
  color: var(--sb-text-color);
  background: color-mix(in srgb, var(--sb-tint) calc(var(--sb-tint-opacity) * 100%), transparent);
  box-shadow: 0 10px 24px -14px rgba(0, 0, 0, 0.45);
  -webkit-backdrop-filter: blur(var(--sb-blur));
  backdrop-filter: blur(var(--sb-blur));
  cursor: pointer;
  outline: none;
  user-select: none;
  -webkit-tap-highlight-color: transparent;
  transition: transform 0.25s cubic-bezier(0.2, 0.8, 0.2, 1);
}

.specular-button:active {
  transform: scale(0.97);
}

.specular-button:focus-visible {
  outline: 2px solid color-mix(in srgb, var(--sb-text-color) 55%, transparent);
  outline-offset: 3px;
}

.specular-button:disabled {
  opacity: 0.5;
  cursor: default;
}

.specular-button:disabled:active {
  transform: none;
}

.specular-button--sm {
  padding: 10px 20px;
  font-size: 0.875rem;
}

.specular-button--md {
  padding: 14px 28px;
  font-size: 1rem;
}

.specular-button--lg {
  padding: 18px 38px;
  font-size: 1.125rem;
}

.specular-button__light {
  position: absolute;
  inset: -24px;
  z-index: 1;
  display: block;
  width: calc(100% + 48px);
  height: calc(100% + 48px);
  pointer-events: none;
}

.specular-button__label {
  position: relative;
  z-index: 2;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: inherit;
}
</style>
