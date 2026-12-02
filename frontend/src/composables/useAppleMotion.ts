/**
 * Apple WWDC Fluid Interfaces motion primitives for the web:
 * - Interruptible springs parameterized by dampingRatio & response (seconds)
 * - Exponential momentum projection for flick targets
 * - Progressive rubber-banding past soft boundaries
 * - Pointer velocity tracking and reduced-motion detection
 */

export interface VelocitySample {
  value: number
  time: number
}

export interface SpringTargetOptions {
  /** 1.0 = critically damped (default, no bounce); ~0.8 = slight overshoot on momentum. */
  dampingRatio?: number
  /** Approximate settle responsiveness in seconds (typical UI range: 0.28 - 0.45). */
  response?: number
  /** Initial velocity override (units/sec), e.g. handed off at gesture release. */
  velocity?: number
  /** Optional precision threshold before snapping cleanly to target. */
  precision?: number
  onUpdate: (value: number) => void
  onComplete?: () => void
}

export function prefersReducedMotion(): boolean {
  if (typeof window === 'undefined' || typeof window.matchMedia !== 'function') return false
  return window.matchMedia('(prefers-reduced-motion: reduce)').matches
}

/**
 * Apple's exponential-decay momentum projection function (WWDC 2018).
 * Use decelerationRate ~0.998 for scroll feel, ~0.99-0.992 for snappy sheets/drawers.
 */
export function projectMomentum(velocityPxPerSec: number, decelerationRate = 0.992): number {
  return ((velocityPxPerSec / 1000) * decelerationRate) / (1 - decelerationRate)
}

/**
 * Progressive boundary resistance (rubber-banding).
 * Increases resistance continuously the further overshoot extends past the edge.
 */
export function rubberband(overshoot: number, dimension = 180, constant = 0.55): number {
  if (dimension <= 0) return 0
  return (overshoot * dimension * constant) / (dimension + constant * Math.abs(overshoot))
}

/**
 * Computes recent pointer velocity (px/sec) from trailing move samples.
 */
export function computePointerVelocity(samples: VelocitySample[], maxAgeMs = 95): number {
  if (samples.length < 2) return 0
  const latest = samples[samples.length - 1]!
  let oldest = samples[0]!

  for (let i = samples.length - 2; i >= 0; i--) {
    const candidate = samples[i]!
    if (latest.time - candidate.time <= maxAgeMs) {
      oldest = candidate
    } else {
      break
    }
  }

  const dtSec = (latest.time - oldest.time) / 1000
  if (dtSec <= 0.002) return 0
  return (latest.value - oldest.value) / dtSec
}

export interface InterruptibleSpring {
  getValue: () => number
  getVelocity: () => number
  /** Immediately sets live position during 1:1 pointer tracking and halts in-flight spring. */
  setImmediate: (value: number) => void
  /** Animates from the live presentation value & velocity toward target cleanly. */
  animateTo: (target: number, options: SpringTargetOptions) => void
  stop: () => void
}

/**
 * Interruptible single-axis spring using designer parameters (dampingRatio, response).
 * Re-targeting keeps the live presentation value and velocity so reversals never brick-wall.
 */
export function createInterruptibleSpring(initialValue = 0): InterruptibleSpring {
  let value = initialValue
  let velocity = 0
  let rafId: number | null = null

  function stop(): void {
    if (rafId !== null) {
      cancelAnimationFrame(rafId)
      rafId = null
    }
  }

  function setImmediate(nextValue: number): void {
    stop()
    value = nextValue
    velocity = 0
  }

  function animateTo(target: number, options: SpringTargetOptions): void {
    stop()

    const {
      dampingRatio = 1.0,
      response = 0.34,
      velocity: injectedVelocity,
      precision = 0.25,
      onUpdate,
      onComplete,
    } = options

    if (typeof injectedVelocity === 'number') {
      velocity = injectedVelocity
    }

    if (prefersReducedMotion()) {
      value = target
      velocity = 0
      onUpdate(value)
      onComplete?.()
      return
    }

    const omega = (2 * Math.PI) / Math.max(response, 0.08)
    const stiffness = omega * omega
    const damping = 2 * dampingRatio * omega

    let lastTime = performance.now()

    const step = (now: number): void => {
      const elapsed = Math.min((now - lastTime) / 1000, 0.04)
      lastTime = now

      // Sub-step at <= 1/120s for numerical stability on snappy responses.
      const subSteps = Math.max(1, Math.ceil(elapsed / 0.008))
      const dt = elapsed / subSteps

      for (let i = 0; i < subSteps; i++) {
        const displacement = value - target
        const force = -stiffness * displacement - damping * velocity
        velocity += force * dt
        value += velocity * dt
      }

      const settled = Math.abs(target - value) < precision && Math.abs(velocity) < precision * 4
      if (settled) {
        value = target
        velocity = 0
        rafId = null
        onUpdate(value)
        onComplete?.()
        return
      }

      onUpdate(value)
      rafId = requestAnimationFrame(step)
    }

    rafId = requestAnimationFrame(step)
  }

  return {
    getValue: () => value,
    getVelocity: () => velocity,
    setImmediate,
    animateTo,
    stop,
  }
}
