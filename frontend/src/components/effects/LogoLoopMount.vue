<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { createElement } from 'react'
import { createRoot, type Root } from 'react-dom/client'
import TechLogoLoop from './TechLogoLoop.jsx'

const props = withDefaults(
  defineProps<{
    speed?: number
    direction?: 'left' | 'right' | 'up' | 'down'
    width?: number | string
    logoHeight?: number
    gap?: number
    hoverSpeed?: number
    pauseOnHover?: boolean
    fadeOut?: boolean
    fadeOutWidth?: number
    scaleOnHover?: boolean
    layout?: 'line' | 'wave' | 'arc' | 'orbit'
    bend?: number
    focus?: number
    magnify?: number
    tiltX?: number
    tiltY?: number
    step?: boolean
    muted?: number
    labels?: 'none' | 'inline' | 'below' | 'hover'
    draggable?: boolean
    scrollBoost?: number
    intro?: boolean
    ariaLabel?: string
    className?: string
  }>(),
  {
    speed: 52,
    direction: 'left',
    width: '100%',
    logoHeight: 14,
    gap: 12,
    pauseOnHover: false,
    hoverSpeed: undefined,
    fadeOut: true,
    fadeOutWidth: 0.22,
    scaleOnHover: false,
    layout: 'line',
    bend: 0.5,
    focus: 0,
    magnify: 0,
    tiltX: 0,
    tiltY: 0,
    step: false,
    muted: 0,
    labels: 'none',
    draggable: true,
    scrollBoost: 0.2,
    intro: true,
    ariaLabel: 'Technologies I work with',
    className: 'tech-logoloop',
  },
)

const host = ref<HTMLElement | null>(null)
let root: Root | null = null

function renderLoop() {
  if (!root) return
  root.render(createElement(TechLogoLoop, { ...props }))
}

onMounted(() => {
  if (!host.value) return
  root = createRoot(host.value)
  renderLoop()
})

watch(() => ({ ...props }), renderLoop)

onBeforeUnmount(() => {
  root?.unmount()
  root = null
})
</script>

<template>
  <div ref="host" class="logo-loop-mount" />
</template>

<style scoped>
.logo-loop-mount {
  width: 100%;
  min-width: 0;
}
</style>
