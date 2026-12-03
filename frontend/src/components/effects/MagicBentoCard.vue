<script setup lang="ts">
import { computed, inject, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { MAGIC_BENTO_STAGE_KEY } from './magicBentoContext'

const props = withDefaults(
  defineProps<{
    tag?: string
    radius?: number
    spotlight?: boolean
    borderGlow?: boolean
    scrollLight?: boolean
    enableStars?: boolean
    glowColor?: string
  }>(),
  {
    tag: 'div',
    radius: 18,
    spotlight: true,
    borderGlow: true,
    scrollLight: true,
    enableStars: false,
  },
)

const stage = inject(MAGIC_BENTO_STAGE_KEY, null)
const cardRef = ref<HTMLElement | null>(null)
const canvasRef = ref<HTMLCanvasElement | null>(null)
let cardId: number | null = null

function parseRgb(value?: string): [number, number, number] | null {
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
  if (nums && nums.length >= 3) {
    return [
      Math.min(255, Math.max(0, Math.round(parseFloat(nums[0] ?? '0')))),
      Math.min(255, Math.max(0, Math.round(parseFloat(nums[1] ?? '0')))),
      Math.min(255, Math.max(0, Math.round(parseFloat(nums[2] ?? '0')))),
    ]
  }
  return null
}

const cardStyle = computed(() => {
  const accent = parseRgb(props.glowColor)
  return {
    '--mb-card-radius': `${Math.max(0, props.radius)}px`,
    ...(accent ? { '--mb-card-glow-rgb': accent.join(', ') } : {}),
  }
})

onMounted(() => {
  if (!stage || !cardRef.value) return
  cardId = stage.registerCard({
    element: cardRef.value,
    canvas: canvasRef.value,
    spotlight: props.spotlight,
    borderGlow: props.borderGlow,
    scrollLight: props.scrollLight,
    accentRgb: parseRgb(props.glowColor),
  })
})

watch(
  () => [props.spotlight, props.borderGlow, props.scrollLight, props.enableStars, props.glowColor],
  () => {
    if (!stage || cardId === null) return
    stage.updateCard(cardId, {
      canvas: canvasRef.value,
      spotlight: props.spotlight,
      borderGlow: props.borderGlow,
      scrollLight: props.scrollLight,
      accentRgb: parseRgb(props.glowColor),
    })
  },
)

onBeforeUnmount(() => {
  if (stage && cardId !== null) {
    stage.unregisterCard(cardId)
    cardId = null
  }
})
</script>

<template>
  <component
    :is="tag"
    ref="cardRef"
    class="mb-stage-card"
    :style="cardStyle"
  >
    <span v-if="spotlight || scrollLight" class="mb-stage-card__light" aria-hidden="true" />
    <canvas
      v-if="enableStars"
      ref="canvasRef"
      class="mb-stage-card__stars"
      aria-hidden="true"
    />
    <div class="mb-stage-card__body">
      <slot />
    </div>
    <span class="mb-stage-card__rim" aria-hidden="true" />
    <span v-if="borderGlow || scrollLight" class="mb-stage-card__border" aria-hidden="true" />
  </component>
</template>
