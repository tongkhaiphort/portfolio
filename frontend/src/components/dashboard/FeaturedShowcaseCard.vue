<script setup lang="ts">
import { useDashboardState } from '@/composables/useDashboardState'
import AppIcon from '@/components/icons/AppIcon.vue'

const { featuredProject, setNav } = useDashboardState()
</script>

<template>
  <section v-if="featuredProject" class="card showcase-card">
    <div class="showcase-header">
      <span class="showcase-label">FEATURED SHOWCASE</span>
      <span class="pill-badge">{{ featuredProject.version }}</span>
    </div>

    <div class="showcase-preview" @click="setNav('projects')">
      <!-- Rendered high-resolution dark UI preview matching the analytics engine card -->
      <div class="mock-screen">
        <div class="mock-sidebar">
          <span class="mock-dot active" />
          <span class="mock-dot" />
          <span class="mock-dot" />
          <span class="mock-dot" />
        </div>
        <div class="mock-canvas">
          <div class="mock-top-bars">
            <span class="mock-kpi" />
            <span class="mock-kpi" />
            <span class="mock-kpi accent" />
          </div>
          <div class="mock-chart-area">
            <svg viewBox="0 0 180 56" class="mock-svg">
              <defs>
                <linearGradient id="featGlow" x1="0" y1="0" x2="0" y2="1">
                  <stop offset="0%" stop-color="#38bdf8" stop-opacity="0.45" />
                  <stop offset="100%" stop-color="#38bdf8" stop-opacity="0" />
                </linearGradient>
              </defs>
              <path
                d="M 0 42 Q 30 35, 52 24 T 98 28 T 142 12 T 180 18 L 180 56 L 0 56 Z"
                fill="url(#featGlow)"
              />
              <path
                d="M 0 42 Q 30 35, 52 24 T 98 28 T 142 12 T 180 18"
                fill="none"
                stroke="#38bdf8"
                stroke-width="2"
              />
              <path
                d="M 0 48 Q 38 42, 74 38 T 135 26 T 180 30"
                fill="none"
                stroke="#818cf8"
                stroke-width="1.5"
                stroke-dasharray="3 2"
              />
            </svg>
          </div>
        </div>
      </div>

      <div class="preview-scrim">
        <span class="preview-title">{{ featuredProject.title }}</span>
        <span class="preview-launch" title="View in Projects">
          <AppIcon name="arrow-up-right" :size="14" />
        </span>
      </div>
    </div>

    <div class="stack-row">
      <span
        v-for="tech in featuredProject.tech_stack.slice(0, 4)"
        :key="tech"
        class="stack-pill"
      >
        {{ tech }}
      </span>
    </div>
  </section>
</template>

<style scoped>
.showcase-card {
  padding: 16px 18px;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.showcase-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.showcase-label {
  font-size: 10.5px;
  font-weight: 600;
  letter-spacing: 0.06em;
  color: var(--text-muted);
}

.showcase-preview {
  position: relative;
  height: 118px;
  border-radius: 10px;
  overflow: hidden;
  border: 1px solid #1e293b;
  background: linear-gradient(135deg, #0b1120 0%, #172554 55%, #0f172a 100%);
  cursor: pointer;
}

.showcase-preview:hover .preview-launch {
  transform: translate(1px, -1px);
}

.mock-screen {
  position: absolute;
  inset: 10px 10px 26px 10px;
  border-radius: 7px;
  background: rgba(15, 23, 42, 0.88);
  border: 1px solid rgba(148, 163, 184, 0.22);
  display: flex;
  overflow: hidden;
}

.mock-sidebar {
  width: 24px;
  padding: 8px 6px;
  border-right: 1px solid rgba(148, 163, 184, 0.14);
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.mock-dot {
  width: 10px;
  height: 4px;
  border-radius: 2px;
  background: rgba(148, 163, 184, 0.28);
}

.mock-dot.active {
  background: #38bdf8;
}

.mock-canvas {
  flex: 1;
  padding: 8px;
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.mock-top-bars {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 5px;
}

.mock-kpi {
  height: 10px;
  border-radius: 3px;
  background: rgba(148, 163, 184, 0.2);
}

.mock-kpi.accent {
  background: rgba(56, 189, 248, 0.35);
}

.mock-chart-area {
  flex: 1;
  border-radius: 4px;
  background: rgba(2, 6, 23, 0.45);
  padding: 2px 4px;
}

.mock-svg {
  width: 100%;
  height: 100%;
}

.preview-scrim {
  position: absolute;
  inset: auto 0 0 0;
  padding: 24px 12px 10px;
  background: linear-gradient(180deg, transparent 0%, rgba(2, 6, 23, 0.94) 68%);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}

.preview-title {
  font-size: 12.5px;
  font-weight: 600;
  color: #ffffff;
}

.preview-launch {
  color: #cbd5e1;
  display: inline-flex;
  transition: transform 0.15s ease;
}

.stack-row {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.stack-pill {
  padding: 2px 8px;
  border-radius: 6px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
  color: var(--text-secondary);
  font-size: 11px;
  font-weight: 500;
}
</style>
