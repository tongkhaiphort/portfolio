<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { createElement } from 'react'
import { createRoot, type Root } from 'react-dom/client'
import Lanyard from './Lanyard.jsx'
import './Lanyard.css'

const props = defineProps({
  frontImage: { type: String, default: undefined },
  backImage: { type: String, default: undefined },
  label: { type: String, default: 'Interactive profile badge' },
  imageFit: { type: String, default: 'cover' },
  cardColor: { type: String, default: '#ffffff' },
  orientation: { type: String, default: 'portrait' },
  finish: { type: String, default: 'matte' },
  cornerRadius: { type: Number, default: 0.3 },
  size: { type: Number, default: 0.65 },
  anchor: { type: [String, Number], default: 'center' },
  strapLength: { type: Number, default: 0.5 },
  strapColor: { type: String, default: '#0277b6' },
  strapWidth: { type: Number, default: 0.65 },
  metal: { type: String, default: 'silver' },
  gravity: { type: Number, default: 0.8 },
  damping: { type: Number, default: 0.55 },
  elasticity: { type: Number, default: 0.5 },
  breeze: { type: Number, default: 0.25 },
  interactive: { type: Boolean, default: true },
  intro: { type: Boolean, default: true },
  passThrough: { type: Boolean, default: false },
  scrollReactive: { type: Boolean, default: false },
})

const host = ref<HTMLElement | null>(null)
let root: Root | null = null

function renderLanyard() {
  if (!root) return
  const { label, ...lanyardProps } = props
  root.render(createElement(Lanyard, lanyardProps))
}

onMounted(() => {
  if (!host.value) return
  root = createRoot(host.value)
  renderLanyard()
})

watch(() => ({ ...props }), renderLanyard)

onBeforeUnmount(() => {
  root?.unmount()
  root = null
})
</script>

<template>
  <div
    ref="host"
    class="lanyard-mount"
    :style="{ pointerEvents: passThrough ? 'none' : undefined }"
    role="img"
    :aria-label="label"
  />
</template>

<style scoped>
.lanyard-mount {
  width: 100%;
  height: 100%;
  min-height: 360px;
}
</style>
