<script setup lang="ts">
import { computed, ref } from 'vue'
import { reachTrafficVelocity } from '@/data/mockDashboard'
import { useDashboardState } from '@/composables/useDashboardState'
import AppIcon from '@/components/icons/AppIcon.vue'

const { projects, contacts, totalPortfolioReach, setNav } = useDashboardState()
const activePointIndex = ref<number | null>(null)

const formattedReach = computed(() => {
  const value = totalPortfolioReach.value
  if (value >= 1000) {
    return `${(value / 1000).toFixed(1)}k`
  }
  return String(value)
})

const formattedImpressions = computed(() => totalPortfolioReach.value.toLocaleString('en-US'))

const chartPoints = computed(() => {
  const width = 260
  const height = 56
  const padX = 6
  const padY = 8
  const max = Math.max(...reachTrafficVelocity)
  const min = Math.min(...reachTrafficVelocity)
  const span = max - min || 1

  return reachTrafficVelocity.map((val, idx) => {
    const x = padX + (idx / (reachTrafficVelocity.length - 1)) * (width - padX * 2)
    const y = height - padY - ((val - min) / span) * (height - padY * 2)
    return { x, y, val }
  })
})

const smoothLinePath = computed(() => {
  const pts = chartPoints.value
  if (pts.length === 0) return ''
  let d = `M ${pts[0]!.x.toFixed(1)} ${pts[0]!.y.toFixed(1)}`
  for (let i = 0; i < pts.length - 1; i++) {
    const p0 = pts[i]!
    const p1 = pts[i + 1]!
    const cx = ((p0.x + p1.x) / 2).toFixed(1)
    d += ` C ${cx} ${p0.y.toFixed(1)}, ${cx} ${p1.y.toFixed(1)}, ${p1.x.toFixed(1)} ${p1.y.toFixed(1)}`
  }
  return d
})

const areaPath = computed(() => {
  const pts = chartPoints.value
  if (pts.length === 0) return ''
  const first = pts[0]!
  const last = pts[pts.length - 1]!
  return `${smoothLinePath.value} L ${last.x.toFixed(1)} 56 L ${first.x.toFixed(1)} 56 Z`
})

const highlightPoint = computed(() => {
  const idx = activePointIndex.value ?? Math.max(0, chartPoints.value.length - 2)
  return chartPoints.value[idx] ?? chartPoints.value[0]
})
</script>

<template>
  <section class="card reach-card">
    <div class="reach-header">
      <div class="header-left">
        <AppIcon name="globe" :size="15" class="header-icon" />
        <h2 class="card-title">Portfolio Reach</h2>
      </div>

      <span class="live-pill">
        <span class="live-dot" />
        Live
      </span>
    </div>

    <div class="reach-stats">
      <button type="button" class="mini-stat" @click="setNav('projects')">
        <span class="mini-val">{{ projects.length }}</span>
        <span class="mini-lbl">Projects</span>
      </button>

      <div class="mini-stat highlight">
        <span class="mini-val">{{ formattedReach }}</span>
        <span class="mini-lbl good">+18% mo</span>
      </div>

      <button type="button" class="mini-stat" @click="setNav('messages')">
        <span class="mini-val">{{ contacts.length }}</span>
        <span class="mini-lbl">Inquiries</span>
      </button>
    </div>

    <div class="velocity-row">
      <span>Traffic 30D Velocity</span>
      <span class="impressions">
        {{
          activePointIndex !== null && highlightPoint
            ? `${highlightPoint.val} daily views`
            : `${formattedImpressions} impressions`
        }}
      </span>
    </div>

    <div class="sparkline-box">
      <svg viewBox="0 0 260 58" class="sparkline-svg" preserveAspectRatio="none">
        <defs>
          <linearGradient id="reachGradient" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="currentColor" stop-opacity="0.14" />
            <stop offset="100%" stop-color="currentColor" stop-opacity="0.01" />
          </linearGradient>
        </defs>

        <path :d="areaPath" fill="url(#reachGradient)" />
        <path
          :d="smoothLinePath"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
        />

        <circle
          v-if="highlightPoint"
          :cx="highlightPoint.x"
          :cy="highlightPoint.y"
          r="3.5"
          class="active-dot"
        />

        <rect
          v-for="(pt, idx) in chartPoints"
          :key="idx"
          :x="pt.x - 10"
          y="0"
          width="20"
          height="58"
          fill="transparent"
          @mouseenter="activePointIndex = idx"
          @mouseleave="activePointIndex = null"
        />
      </svg>
    </div>
  </section>
</template>

<style scoped>
.reach-card {
  padding: 16px 18px;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.reach-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 8px;
}

.header-icon {
  color: var(--text-muted);
}

.card-title {
  font-size: 14px;
  font-weight: 600;
}

.live-pill {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  padding: 2px 8px;
  border-radius: 999px;
  background: #0f172a;
  color: #ffffff;
  font-size: 11px;
  font-weight: 500;
}

.live-dot {
  width: 6px;
  height: 6px;
  border-radius: 999px;
  background: #10b981;
}

.reach-stats {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 8px;
}

.mini-stat {
  border: 1px solid var(--border-color);
  background: var(--bg-surface);
  border-radius: 9px;
  padding: 10px 8px;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 2px;
  text-align: center;
  transition: background-color 0.15s ease;
}

button.mini-stat:hover {
  background: var(--bg-surface-subtle);
}

.mini-stat.highlight {
  background: var(--bg-surface-subtle);
}

.mini-val {
  font-size: 18px;
  font-weight: 700;
  letter-spacing: -0.02em;
  line-height: 1.15;
  color: var(--text-primary);
}

.mini-lbl {
  font-size: 10.5px;
  color: var(--text-muted);
}

.mini-lbl.good {
  color: var(--success-text);
  font-weight: 600;
}

.velocity-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 11px;
  color: var(--text-muted);
}

.impressions {
  color: var(--text-secondary);
  font-weight: 600;
}

.sparkline-box {
  width: 100%;
  height: 58px;
  color: var(--text-primary);
}

.sparkline-svg {
  width: 100%;
  height: 100%;
  overflow: visible;
}

.active-dot {
  fill: var(--text-primary);
  stroke: var(--bg-surface);
  stroke-width: 2;
}
</style>
