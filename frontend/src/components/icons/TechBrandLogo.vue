<script setup lang="ts">
import { computed } from 'vue'
import { TECH_BRAND_SPECS, type TechLogoKey } from './techBrandData'

export type { TechLogoKey }

const props = withDefaults(
  defineProps<{
    name: TechLogoKey
    size?: number
  }>(),
  {
    size: 22,
  },
)

const spec = computed(() => TECH_BRAND_SPECS[props.name])
</script>

<template>
  <svg
    :width="Math.round(size * spec.widthFactor)"
    :height="size"
    :viewBox="spec.viewBox"
    :preserveAspectRatio="spec.preserveAspectRatio"
    :fill="spec.fillNone ? 'none' : undefined"
    xmlns="http://www.w3.org/2000/svg"
    class="tech-brand-svg"
    aria-hidden="true"
  >
    <path
      v-for="(path, idx) in spec.paths"
      :key="idx"
      :d="path.d"
      :fill="path.fill"
      :fill-rule="path.fillRule"
      :clip-rule="path.clipRule"
      :transform="path.transform"
    />
  </svg>
</template>

<style scoped>
.tech-brand-svg {
  display: block;
  flex-shrink: 0;
}
</style>
