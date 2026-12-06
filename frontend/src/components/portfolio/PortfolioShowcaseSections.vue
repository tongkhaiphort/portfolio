<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import AppIcon from '@/components/icons/AppIcon.vue'
import TheSvgBrand from '@/components/icons/TheSvgBrand.vue'
import SpecularButton from '@/components/effects/SpecularButton.vue'
import {
  ABOUT_HIGHLIGHTS,
  ABOUT_NARRATIVE,
  ABOUT_SECTION_HEADER,
  ALL_JOURNEY_CERTIFICATES,
  CORE_PRINCIPLES,
  DEV_JOURNEY_ITEMS,
  FEATURED_SHOWCASE_PROJECTS,
  QUICK_INFO_ITEMS,
  TECH_STACK_CATEGORIES,
  TRAINING_RECOGNITION_ITEMS,
} from '@/data/portfolioShowcase'

const activeCertificateId = ref<string | null>(null)
let previousBodyOverflow = ''

const activeCertificate = computed(() => {
  if (!activeCertificateId.value) return null
  return ALL_JOURNEY_CERTIFICATES.find((cert) => cert.id === activeCertificateId.value) ?? null
})

function openCertificateById(certId: string) {
  activeCertificateId.value = certId
}

function closeCertificate() {
  activeCertificateId.value = null
}

function handleLightboxKeydown(event: KeyboardEvent) {
  if (activeCertificateId.value !== null && event.key === 'Escape') {
    event.preventDefault()
    closeCertificate()
  }
}

watch(activeCertificate, (cert, prevCert) => {
  if (typeof document === 'undefined') return
  if (cert && !prevCert) {
    previousBodyOverflow = document.body.style.overflow
    document.body.style.overflow = 'hidden'
  } else if (!cert && prevCert) {
    document.body.style.overflow = previousBodyOverflow
  }
})

onMounted(() => {
  window.addEventListener('keydown', handleLightboxKeydown)
})

onUnmounted(() => {
  window.removeEventListener('keydown', handleLightboxKeydown)
  if (typeof document !== 'undefined' && activeCertificate.value) {
    document.body.style.overflow = previousBodyOverflow
  }
})
</script>

<template>
  <!-- BAND 2: ABOUT ME (#0a2334 Dark Ocean Surface) -->
  <section id="about" class="band-light">
    <div class="section-shell-narrow">
      <div class="section-head-left scroll-reveal" data-reveal>
        <span class="band-kicker-sky">{{ ABOUT_SECTION_HEADER.kicker }}</span>
        <h2 class="band-heading-light">{{ ABOUT_SECTION_HEADER.heading }}</h2>
        <p class="band-sub-light">{{ ABOUT_SECTION_HEADER.subtitle }}</p>
      </div>

      <!-- Highlights KPI Bar -->
      <div class="highlights-grid scroll-reveal" data-reveal>
        <div
          v-for="item in ABOUT_HIGHLIGHTS"
          :key="item.label"
          class="highlight-stat-card"
        >
          <strong class="highlight-value">{{ item.value }}</strong>
          <span class="highlight-label">{{ item.label }}</span>
        </div>
      </div>

      <!-- Narrative & Quick Info Bento -->
      <div class="about-main-grid">
        <article class="about-story-card scroll-reveal" data-reveal>
          <div class="story-card-head">
            <span class="story-kicker mono">BACKGROUND &amp; FOCUS</span>
            <span class="story-role-pill mono">Backend &amp; Full-Stack</span>
          </div>
          <div class="story-paragraphs">
            <p v-for="(paragraph, pIdx) in ABOUT_NARRATIVE" :key="pIdx">
              {{ paragraph }}
            </p>
          </div>
        </article>

        <aside class="quick-info-card scroll-reveal delay-1" data-reveal aria-label="Quick Info">
          <div class="quick-info-head">
            <h3 class="quick-info-title">Quick Info</h3>
            <span class="quick-info-badge mono">PROFILE SPEC</span>
          </div>

          <dl class="quick-info-list">
            <div
              v-for="row in QUICK_INFO_ITEMS"
              :key="row.label"
              class="quick-info-row"
              :class="{ 'is-highlighted': row.highlight }"
            >
              <dt class="qi-label mono">{{ row.label }}</dt>
              <dd class="qi-value">
                <span v-if="row.highlight" class="qi-status-dot" aria-hidden="true" />
                <span>{{ row.value }}</span>
              </dd>
            </div>
          </dl>
        </aside>
      </div>

      <!-- Core Principles -->
      <div class="principles-block">
        <div class="subblock-head scroll-reveal" data-reveal>
          <span class="band-kicker-sky">HOW I BUILD</span>
          <h3 class="subblock-title">Core Principles</h3>
        </div>

        <div class="principles-grid">
          <article
            v-for="(principle, idx) in CORE_PRINCIPLES"
            :key="principle.title"
            class="principle-card scroll-reveal"
            :style="{ transitionDelay: `${idx * 70}ms` }"
            data-reveal
          >
            <div class="principle-icon-box">
              <AppIcon :name="principle.icon" :size="20" />
            </div>
            <h4 class="principle-title">{{ principle.title }}</h4>
            <p class="principle-desc">{{ principle.description }}</p>
          </article>
        </div>
      </div>
    </div>
  </section>

  <!-- BAND 3: TECH STACK (#061827 Deep Ocean Surface) -->
  <section id="tech-stack" class="band-dark">
    <div class="section-shell-narrow">
      <div class="section-head-left scroll-reveal" data-reveal>
        <span class="band-kicker-sky">SKILLS &amp; TOOLING</span>
        <h2 class="band-heading-light">Tech Stack</h2>
        <p class="band-sub-light">
          Core backend frameworks, responsive frontend technologies, relational databases, UI/UX design suite, and daily engineering tools used across my projects.
        </p>
      </div>

      <div class="stack-bento-grid">
        <article
          v-for="(group, gIdx) in TECH_STACK_CATEGORIES"
          :key="group.category"
          class="stack-bento-card scroll-reveal"
          :class="{ 'is-featured-cat': gIdx < 2 }"
          :style="{ transitionDelay: `${(gIdx % 5) * 60}ms` }"
          data-reveal
        >
          <div class="stack-card-head">
            <div class="stack-title-wrap">
              <span class="stack-icon-pill">
                <AppIcon :name="group.icon" :size="18" />
              </span>
              <div>
                <h3 class="stack-cat-title">{{ group.category }}</h3>
                <span class="stack-focus-sub mono">{{ group.focusBadge }}</span>
              </div>
            </div>
            <span class="stack-count-badge mono">{{ group.tools.length }} tools</span>
          </div>

          <p class="stack-card-desc">{{ group.description }}</p>

          <div class="stack-chips-wrap" :class="{ 'is-detailed-list': group.tools.some((t) => Boolean(t.note)) }">
            <div
              v-for="tool in group.tools"
              :key="tool.label"
              class="stack-tool-chip"
              :class="{ 'has-note': Boolean(tool.note) }"
            >
              <span class="stack-tool-icons">
                <TheSvgBrand :name="tool.icon" :size="tool.note ? 22 : 17" />
                <TheSvgBrand v-if="tool.secondaryIcon" :name="tool.secondaryIcon" :size="16" />
              </span>
              <div v-if="tool.note" class="stack-tool-detail">
                <strong>{{ tool.label }}</strong>
                <span>{{ tool.note }}</span>
              </div>
              <span v-else>{{ tool.label }}</span>
            </div>
          </div>
        </article>
      </div>

      <p class="stack-attribution mono">
        Brand SVG icons powered by
        <a href="https://thesvg.org/" target="_blank" rel="noopener noreferrer">thesvg.org</a>
      </p>
    </div>
  </section>

  <!-- BAND 4: DEVELOPMENT JOURNEY & EXPERIENCE (#0a2334 Dark Ocean Surface) -->
  <section id="journey" class="band-light">
    <div class="section-shell-narrow">
      <div class="section-head-left scroll-reveal" data-reveal>
        <span class="band-kicker-sky">TIMELINE &amp; EXPERIENCE</span>
        <h2 class="band-heading-light">Development Journey &amp; Experience</h2>
        <p class="band-sub-light">
          Education, scholarships, internships, and intensive software development programs shaping my backend path.
        </p>
      </div>

      <div class="journey-timeline">
        <article
          v-for="(item, jIdx) in DEV_JOURNEY_ITEMS"
          :key="`${item.period}-${item.title}`"
          class="journey-row scroll-reveal"
          :class="{ 'is-current': item.current }"
          :style="{ transitionDelay: `${Math.min(jIdx, 4) * 55}ms` }"
          data-reveal
        >
          <div class="journey-rail-marker" aria-hidden="true">
            <span class="journey-node-dot" :class="{ active: item.current }" />
          </div>

          <div class="journey-card">
            <div class="journey-meta-row">
              <span class="journey-period-pill mono" :class="{ active: item.current }">
                <span v-if="item.current" class="live-pulse-dot" />
                {{ item.period }}
              </span>
              <span v-if="item.organization" class="journey-org-pill mono">
                {{ item.organization }}
              </span>
            </div>

            <h3 class="journey-title">{{ item.title }}</h3>
            <p class="journey-desc">{{ item.description }}</p>
          </div>
        </article>
      </div>
    </div>
  </section>

  <!-- BAND 5: FEATURED PROJECTS (#061827 Deep Ocean Surface) -->
  <section id="projects" class="band-dark">
    <div class="section-shell-narrow">
      <div class="section-head-left scroll-reveal" data-reveal>
        <span class="band-kicker-sky">SELECTED WORK</span>
        <h2 class="band-heading-light">Featured Projects</h2>
        <p class="band-sub-light">
          Practical backend APIs, multi-role management systems, and interactive frontend web applications.
        </p>
      </div>

      <div class="featured-projects-grid">
        <article
          v-for="(proj, pIdx) in FEATURED_SHOWCASE_PROJECTS"
          :key="proj.title"
          class="featured-proj-card scroll-reveal"
          :class="{
            'has-visual-showcase': Boolean(proj.previewImage),
            'is-full-span': !proj.previewImage && FEATURED_SHOWCASE_PROJECTS.filter((p) => !p.previewImage).length === 1,
          }"
          :style="{ transitionDelay: `${pIdx * 70}ms` }"
          data-reveal
        >
          <div class="proj-card-copy">
            <div class="proj-top-row">
              <span class="proj-num-badge mono">{{ proj.number }}</span>
              <span class="proj-focus-badge mono">{{ proj.focusBadge }}</span>
            </div>

            <h3 class="proj-card-title">{{ proj.title }}</h3>
            <p class="proj-card-overview">{{ proj.overview }}</p>

            <div class="proj-highlights-row">
              <span
                v-for="point in proj.highlights"
                :key="point"
                class="proj-highlight-tag mono"
              >
                {{ point }}
              </span>
            </div>

            <div class="proj-stack-pills">
              <span v-for="tech in proj.techStack" :key="tech.label" class="sky-chip">
                <TheSvgBrand :name="tech.icon" :size="13" />
                <span>{{ tech.label }}</span>
              </span>
            </div>

            <div v-if="proj.liveUrl || proj.sourceUrl" class="proj-actions-row">
              <SpecularButton
                v-if="proj.liveUrl"
                :href="proj.liveUrl"
                target="_blank"
                rel="noopener noreferrer"
                size="md"
                :radius="12"
                tint="#0277b6"
                :tint-opacity="0.54"
                :blur="12"
                text-color="#ffffff"
                line-color="#9ce3ef"
                base-color="#48cbe4"
                :intensity="1.15"
                :idle-intensity="0.48"
                :thickness="1.3"
                :glow="1.15"
                :proximity="230"
                class="proj-live-cta"
              >
                <span>Open Live Project</span>
                <AppIcon name="external-link" :size="14" />
              </SpecularButton>

              <SpecularButton
                v-if="proj.sourceUrl"
                :href="proj.sourceUrl"
                target="_blank"
                rel="noopener noreferrer"
                size="md"
                :radius="12"
                tint="#102f43"
                :tint-opacity="0.58"
                :blur="12"
                text-color="#e5f7fc"
                line-color="#48cbe4"
                base-color="#27617a"
                :intensity="1.05"
                :idle-intensity="0.4"
                :thickness="1.2"
                :glow="1"
                :proximity="230"
                class="proj-live-cta"
              >
                <TheSvgBrand name="github" :size="15" />
                <span>Source Code</span>
                <AppIcon name="arrow-up-right" :size="13" />
              </SpecularButton>
            </div>
          </div>

          <div v-if="proj.previewImage" class="proj-browser-wrap">
            <div class="proj-browser-card">
              <div class="proj-browser-chrome">
                <div class="chrome-dots">
                  <span /><span /><span />
                </div>
                <a
                  v-if="proj.liveUrl"
                  :href="proj.liveUrl"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="chrome-url mono"
                >
                  {{ proj.liveUrl.replace(/^https?:\/\//, '').replace(/\/$/, '') }} ↗
                </a>
              </div>

              <a
                v-if="proj.liveUrl"
                :href="proj.liveUrl"
                target="_blank"
                rel="noopener noreferrer"
                class="proj-preview-link"
                :aria-label="`Open ${proj.title} live website`"
              >
                <img
                  :src="proj.previewImage"
                  :alt="`${proj.title} preview screenshot`"
                  class="proj-preview-img"
                  loading="lazy"
                />
                <span class="proj-preview-overlay">
                  <span class="overlay-pill-btn mono">
                    <span>Visit Live Site</span>
                    <AppIcon name="external-link" :size="12" />
                  </span>
                </span>
              </a>
            </div>
          </div>
        </article>
      </div>
    </div>
  </section>

  <!-- BAND 6: CERTIFICATIONS & TRAINING (#0a2334 Dark Ocean Surface) -->
  <section id="recognition" class="band-light">
    <div class="section-shell-narrow">
      <div class="section-head-left scroll-reveal" data-reveal>
        <span class="band-kicker-sky">CERTIFICATIONS &amp; TRAINING</span>
        <h2 class="band-heading-light">Learning &amp; Recognition</h2>
        <p class="band-sub-light">
          Official course completions and internship credentials across Java &amp; Spring Boot, PHP &amp; Laravel, modern frontend engineering, and computer systems.
        </p>
      </div>

      <div class="training-grid">
        <article
          v-for="(item, tIdx) in TRAINING_RECOGNITION_ITEMS"
          :key="item.certificateId"
          class="training-card scroll-reveal"
          :class="{
            'is-internship': item.category === 'INTERNSHIP',
            'is-full-span':
              TRAINING_RECOGNITION_ITEMS.length % 2 === 1 &&
              tIdx === TRAINING_RECOGNITION_ITEMS.length - 1,
          }"
          :style="{ transitionDelay: `${Math.min(tIdx, 5) * 55}ms` }"
          data-reveal
        >
          <div class="training-card-top">
            <span class="training-kicker mono" :class="{ internship: item.category === 'INTERNSHIP' }">
              {{ item.category }}
            </span>
            <span class="training-status-pill">{{ item.status }}</span>
          </div>

          <div class="training-heading-group">
            <h3 class="training-title">{{ item.title }}</h3>
            <div class="training-org-row mono">
              <span>{{ item.issuer }}</span>
              <span aria-hidden="true">·</span>
              <span>{{ item.granted }}</span>
              <span aria-hidden="true">·</span>
              <span>ID: {{ item.credentialId }}</span>
            </div>
          </div>

          <p class="training-summary">{{ item.summary }}</p>

          <button
            type="button"
            class="training-doc-btn"
            @click="openCertificateById(item.certificateId)"
          >
            <span>{{ item.ctaLabel }}</span>
            <AppIcon name="arrow-up-right" :size="14" />
          </button>
        </article>
      </div>
    </div>
  </section>

  <!-- SIMPLE CERTIFICATE IMAGE VIEWER -->
  <Teleport to="body">
    <div
      v-if="activeCertificate"
      class="cert-lightbox-backdrop"
      role="dialog"
      aria-modal="true"
      :aria-label="`${activeCertificate.title} Certificate`"
      @click.self="closeCertificate"
    >
      <button
        type="button"
        class="cert-simple-close"
        aria-label="Close certificate preview"
        @click="closeCertificate"
      >
        <AppIcon name="close" :size="20" />
      </button>

      <img
        :src="activeCertificate.image"
        :alt="`${activeCertificate.title} Certificate`"
        class="cert-simple-img"
      />
    </div>
  </Teleport>
</template>

<style scoped>
.band-dark {
  background: #061827;
  color: #e5f7fc;
  padding: 84px 0;
  border-top: 1px solid rgba(72, 203, 228, 0.18);
}

.band-light {
  background: #0a2334;
  color: #e5f7fc;
  padding: 84px 0;
  border-top: 1px solid rgba(72, 203, 228, 0.18);
}

section[id] {
  scroll-margin-top: 84px;
}

.section-shell-narrow {
  max-width: 1160px;
  margin: 0 auto;
  padding: 0 32px;
}

.section-head-left {
  text-align: left;
  max-width: 760px;
  margin: 0 0 44px;
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 12px;
}

.band-kicker-sky {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  font-family: var(--font-mono-body);
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.14em;
  color: #48cbe4;
}

.band-kicker-sky::before {
  content: '';
  width: 24px;
  height: 1.5px;
  background: currentColor;
  opacity: 0.72;
}

.band-heading-light {
  font-size: clamp(2rem, 3.8vw, 2.75rem);
  font-weight: 700;
  line-height: 1.14;
  letter-spacing: -0.025em;
  color: #ffffff;
}

.band-sub-light {
  font-family: var(--font-display);
  font-size: 15.5px;
  line-height: 1.72;
  color: #a9cbd6;
  max-width: 62ch;
}

.mono {
  font-family: var(--font-mono-body);
}

/* ABOUT ME: HIGHLIGHTS */
.highlights-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
  margin-bottom: 24px;
}

.highlight-stat-card {
  position: relative;
  padding: 22px 24px;
  border-radius: 15px;
  background: linear-gradient(155deg, #0b2637 0%, #102f43 100%);
  border: 1px solid #20485e;
  border-top: 2px solid rgba(72, 203, 228, 0.55);
  box-shadow: 0 16px 34px -18px rgba(0, 0, 0, 0.58);
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.highlight-value {
  font-size: clamp(2rem, 3.6vw, 2.55rem);
  font-weight: 700;
  line-height: 1.05;
  letter-spacing: -0.02em;
  color: #7dd3fc;
  background: linear-gradient(125deg, #cbf0f8 0%, #48cbe4 55%, #38bdf8 100%);
  -webkit-background-clip: text;
  background-clip: text;
  -webkit-text-fill-color: transparent;
}

.highlight-label {
  font-family: var(--font-mono-body);
  font-size: 12.5px;
  line-height: 1.45;
  color: #a9cbd6;
}

/* ABOUT ME: NARRATIVE + QUICK INFO */
.about-main-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr);
  gap: 36px;
  align-items: start;
}

.about-story-card {
  padding: 4px 0 0;
  background: transparent;
  border: 0;
  border-radius: 0;
  box-shadow: none;
}

.quick-info-card {
  padding: 26px;
  border-radius: 16px;
  background: linear-gradient(155deg, #0b2637 0%, #102f43 100%);
  border: 1px solid rgba(72, 203, 228, 0.24);
  box-shadow:
    inset 0 1px 0 rgba(203, 240, 248, 0.08),
    0 20px 42px -18px rgba(0, 0, 0, 0.58);
}

.story-card-head,
.quick-info-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding-bottom: 14px;
  margin-bottom: 18px;
  border-bottom: 1px solid rgba(72, 203, 228, 0.16);
}

.story-kicker,
.quick-info-badge {
  font-size: 10.5px;
  font-weight: 700;
  letter-spacing: 0.1em;
  color: #48cbe4;
}

.story-role-pill {
  padding: 3px 10px;
  border-radius: 999px;
  background: rgba(2, 119, 182, 0.28);
  border: 1px solid rgba(72, 203, 228, 0.35);
  color: #cbf0f8;
  font-size: 11px;
  font-weight: 700;
}

.story-paragraphs {
  display: flex;
  flex-direction: column;
  gap: 15px;
  font-family: var(--font-display);
  font-size: 15px;
  line-height: 1.82;
  color: #cde6f0;
}

.quick-info-title {
  font-size: 18px;
  font-weight: 700;
  color: #ffffff;
}

.quick-info-list {
  display: flex;
  flex-direction: column;
  gap: 13px;
  margin: 0;
}

.quick-info-row {
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding-bottom: 12px;
  border-bottom: 1px solid rgba(32, 72, 94, 0.72);
}

.quick-info-row:last-child {
  padding-bottom: 0;
  border-bottom: 0;
}

.qi-label {
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  color: #7dd3fc;
}

.qi-value {
  margin: 0;
  font-family: var(--font-display);
  font-size: 13.8px;
  line-height: 1.55;
  color: #e5f7fc;
  display: flex;
  align-items: flex-start;
  gap: 8px;
}

.quick-info-row.is-highlighted .qi-value {
  color: #a7f3d0;
  font-weight: 600;
}

.qi-status-dot {
  width: 8px;
  height: 8px;
  margin-top: 6px;
  border-radius: 999px;
  background: #34d399;
  box-shadow: 0 0 8px rgba(52, 211, 153, 0.85);
  flex-shrink: 0;
}

/* CORE PRINCIPLES */
.principles-block {
  margin-top: 40px;
}

.subblock-head {
  display: flex;
  flex-direction: column;
  gap: 6px;
  margin-bottom: 18px;
}

.subblock-title {
  font-size: 22px;
  font-weight: 700;
  color: #ffffff;
}

.principles-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
}

.principle-card {
  padding: 22px;
  border-radius: 15px;
  background: linear-gradient(155deg, #0b2637 0%, #102f43 100%);
  border: 1px solid #20485e;
  display: flex;
  flex-direction: column;
  gap: 11px;
  transition: transform 200ms cubic-bezier(0.22, 1, 0.36, 1), border-color 180ms ease;
}

@media (hover: hover) and (pointer: fine) {
  .principle-card:hover {
    transform: translateY(-4px);
    border-color: #48cbe4;
  }
}

.principle-icon-box {
  width: 40px;
  height: 40px;
  border-radius: 10px;
  background: rgba(2, 119, 182, 0.28);
  border: 1px solid rgba(72, 203, 228, 0.38);
  color: #7dd3fc;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.principle-title {
  font-size: 17px;
  font-weight: 700;
  color: #ffffff;
}

.principle-desc {
  font-family: var(--font-display);
  font-size: 13.8px;
  line-height: 1.68;
  color: #a9cbd6;
}

/* TECH STACK BENTO */
.stack-bento-grid {
  display: grid;
  grid-template-columns: repeat(6, minmax(0, 1fr));
  gap: 18px;
}

.stack-bento-card {
  grid-column: span 2;
  padding: 24px;
  border-radius: 16px;
  background: linear-gradient(155deg, #0b2637 0%, #102f43 100%);
  border: 1px solid #20485e;
  border-top: 2px solid rgba(72, 203, 228, 0.35);
  box-shadow:
    inset 0 1px 0 rgba(203, 240, 248, 0.08),
    0 18px 36px -18px rgba(0, 0, 0, 0.58);
  display: flex;
  flex-direction: column;
  gap: 15px;
  transition: transform 200ms cubic-bezier(0.22, 1, 0.36, 1), border-color 180ms ease;
}

.stack-bento-card:nth-child(1),
.stack-bento-card:nth-child(2) {
  grid-column: span 3;
}

@media (hover: hover) and (pointer: fine) {
  .stack-bento-card:hover {
    transform: translateY(-4px);
    border-color: #48cbe4;
  }
}

.stack-card-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 10px;
}

.stack-title-wrap {
  display: flex;
  align-items: center;
  gap: 12px;
}

.stack-icon-pill {
  width: 40px;
  height: 40px;
  border-radius: 11px;
  background: rgba(2, 119, 182, 0.28);
  border: 1px solid rgba(72, 203, 228, 0.42);
  color: #7dd3fc;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.stack-cat-title {
  font-size: 18px;
  font-weight: 700;
  color: #ffffff;
  line-height: 1.2;
}

.stack-focus-sub {
  display: block;
  margin-top: 2px;
  font-size: 10.5px;
  font-weight: 700;
  letter-spacing: 0.04em;
  color: #48cbe4;
}

.stack-count-badge {
  padding: 3px 10px;
  border-radius: 999px;
  background: rgba(6, 24, 39, 0.68);
  border: 1px solid #20485e;
  font-size: 11px;
  color: #8bb5c3;
  flex-shrink: 0;
}

.stack-card-desc {
  font-family: var(--font-display);
  font-size: 13.7px;
  line-height: 1.65;
  color: #a9cbd6;
}

.stack-chips-wrap {
  display: flex;
  flex-wrap: wrap;
  gap: 9px;
  margin-top: auto;
}

.stack-chips-wrap.is-detailed-list {
  flex-direction: column;
}

.stack-tool-chip {
  display: inline-flex;
  align-items: center;
  gap: 9px;
  padding: 8px 12px;
  border-radius: 10px;
  background: rgba(6, 24, 39, 0.78);
  border: 1px solid rgba(72, 203, 228, 0.2);
  font-family: var(--font-display);
  font-size: 13px;
  font-weight: 600;
  color: #e5f7fc;
  transition: transform 140ms ease, border-color 140ms ease, background-color 140ms ease, color 140ms ease;
}

.stack-tool-chip.has-note {
  width: 100%;
  padding: 10px 13px;
  gap: 12px;
}

.stack-tool-chip:hover {
  transform: translateY(-1px);
  border-color: #48cbe4;
  background: rgba(2, 119, 182, 0.32);
  color: #ffffff;
}

.stack-tool-icons {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  flex-shrink: 0;
}

.stack-tool-detail {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.stack-tool-detail strong {
  font-size: 13.5px;
  font-weight: 700;
  color: #ffffff;
  line-height: 1.2;
}

.stack-tool-detail span {
  font-family: var(--font-mono-body);
  font-size: 11px;
  color: #8bb5c3;
  line-height: 1.4;
}

.stack-attribution {
  margin-top: 20px;
  text-align: center;
  font-size: 11.5px;
  color: #7898a7;
}

.stack-attribution a {
  color: #48cbe4;
  text-decoration: underline;
  text-underline-offset: 3px;
}

.stack-attribution a:hover {
  color: #cbf0f8;
}

/* DEVELOPMENT JOURNEY TIMELINE */
.journey-timeline {
  position: relative;
  display: flex;
  flex-direction: column;
  gap: 18px;
  padding-left: 30px;
}

.journey-timeline::before {
  content: '';
  position: absolute;
  left: 9px;
  top: 12px;
  bottom: 12px;
  width: 2px;
  background: linear-gradient(180deg, #48cbe4 0%, rgba(32, 72, 94, 0.65) 100%);
  border-radius: 999px;
}

.journey-row {
  position: relative;
}

.journey-rail-marker {
  position: absolute;
  left: -30px;
  top: 22px;
  width: 20px;
  display: flex;
  justify-content: center;
}

.journey-node-dot {
  width: 12px;
  height: 12px;
  border-radius: 999px;
  background: #0b2637;
  border: 2px solid #48cbe4;
}

.journey-node-dot.active {
  background: #34d399;
  border-color: #a7f3d0;
  box-shadow: 0 0 12px rgba(52, 211, 153, 0.85);
}

.journey-card {
  padding: 20px 24px;
  border-radius: 15px;
  background: linear-gradient(155deg, #0b2637 0%, #102f43 100%);
  border: 1px solid #20485e;
  display: flex;
  flex-direction: column;
  gap: 8px;
  transition: border-color 180ms ease, transform 200ms cubic-bezier(0.22, 1, 0.36, 1);
}

.journey-row.is-current .journey-card {
  border-color: rgba(52, 211, 153, 0.38);
}

@media (hover: hover) and (pointer: fine) {
  .journey-card:hover {
    transform: translateX(4px);
    border-color: #48cbe4;
  }
}

.journey-meta-row {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.journey-period-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 3px 10px;
  border-radius: 999px;
  background: rgba(2, 119, 182, 0.26);
  border: 1px solid rgba(72, 203, 228, 0.35);
  font-size: 11px;
  font-weight: 700;
  color: #9ce3ef;
}

.journey-period-pill.active {
  background: rgba(16, 185, 129, 0.18);
  border-color: rgba(52, 211, 153, 0.45);
  color: #a7f3d0;
}

.live-pulse-dot {
  width: 6px;
  height: 6px;
  border-radius: 999px;
  background: #34d399;
  box-shadow: 0 0 8px rgba(52, 211, 153, 0.9);
}

.journey-org-pill {
  padding: 3px 10px;
  border-radius: 999px;
  background: rgba(6, 24, 39, 0.65);
  border: 1px solid #20485e;
  font-size: 11px;
  color: #a9cbd6;
}

.journey-title {
  font-size: 18px;
  font-weight: 700;
  color: #ffffff;
}

.journey-desc {
  font-family: var(--font-display);
  font-size: 14px;
  line-height: 1.68;
  color: #a9cbd6;
}

/* SIMPLE CERTIFICATE IMAGE LIGHTBOX */
.cert-lightbox-backdrop {
  position: fixed;
  inset: 0;
  z-index: 120;
  padding: 24px;
  background: rgba(2, 10, 18, 0.9);
  backdrop-filter: blur(8px);
  display: flex;
  align-items: center;
  justify-content: center;
}

.cert-simple-close {
  position: fixed;
  top: 20px;
  right: 20px;
  width: 40px;
  height: 40px;
  border-radius: 999px;
  border: 1px solid rgba(255, 255, 255, 0.22);
  background: rgba(6, 24, 39, 0.85);
  color: #ffffff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: background-color 150ms ease, border-color 150ms ease;
}

.cert-simple-close:hover {
  background: #0277b6;
  border-color: #48cbe4;
}

.cert-simple-img {
  max-width: 92vw;
  max-height: 88vh;
  width: auto;
  height: auto;
  object-fit: contain;
  border-radius: 10px;
  box-shadow: 0 24px 60px rgba(0, 0, 0, 0.78);
  display: block;
}

/* FEATURED PROJECTS */
.featured-projects-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 20px;
}

.featured-proj-card {
  padding: 26px;
  border-radius: 16px;
  background: linear-gradient(155deg, #0b2637 0%, #102f43 100%);
  border: 1px solid #20485e;
  box-shadow: 0 20px 42px -18px rgba(0, 0, 0, 0.58);
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  gap: 18px;
  transition: transform 220ms cubic-bezier(0.22, 1, 0.36, 1), border-color 180ms ease;
}

.featured-proj-card.is-full-span {
  grid-column: 1 / -1;
}

.featured-proj-card.has-visual-showcase {
  grid-column: 1 / -1;
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1.15fr);
  align-items: center;
  gap: 26px;
}

@media (hover: hover) and (pointer: fine) {
  .featured-proj-card:hover {
    transform: translateY(-4px);
    border-color: #48cbe4;
  }
}

.proj-card-copy {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 13px;
  min-width: 0;
}

.proj-top-row {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.proj-num-badge {
  padding: 3px 9px;
  border-radius: 7px;
  background: rgba(6, 24, 39, 0.72);
  border: 1px solid #20485e;
  font-size: 11px;
  font-weight: 700;
  color: #7dd3fc;
}

.proj-focus-badge {
  padding: 4px 11px;
  border-radius: 999px;
  background: rgba(2, 119, 182, 0.25);
  border: 1px solid rgba(72, 203, 228, 0.38);
  font-size: 11px;
  font-weight: 700;
  color: #cbf0f8;
}

.proj-card-title {
  font-size: 22px;
  font-weight: 700;
  letter-spacing: -0.015em;
  color: #ffffff;
}

.proj-card-overview {
  font-family: var(--font-display);
  font-size: 14.3px;
  line-height: 1.7;
  color: #cde6f0;
}

.proj-highlights-row,
.proj-stack-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 7px;
}

.proj-highlight-tag {
  padding: 3px 9px;
  border-radius: 6px;
  background: rgba(6, 24, 39, 0.65);
  border: 1px solid rgba(72, 203, 228, 0.16);
  font-size: 11px;
  color: #8bb5c3;
}

.sky-chip {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 10px;
  border-radius: 999px;
  background: #102f43;
  border: 1px solid #27617a;
  font-family: var(--font-mono-body);
  font-size: 11.5px;
  font-weight: 700;
  color: #9ce3ef;
}

.proj-actions-row {
  margin-top: 4px;
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}

.proj-actions-row .proj-live-cta {
  padding: 11px 20px;
  font-family: var(--font-display);
  font-size: 14px;
  font-weight: 700;
}

.proj-browser-wrap {
  min-width: 0;
  width: 100%;
}

.proj-browser-card {
  width: 100%;
  border-radius: 14px;
  border: 1px solid #20485e;
  background: #061827;
  overflow: hidden;
  box-shadow: 0 18px 40px -16px rgba(0, 0, 0, 0.65);
}

.proj-browser-chrome {
  padding: 9px 13px;
  background: #102f43;
  border-bottom: 1px solid #20485e;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
}

.chrome-dots {
  display: inline-flex;
  gap: 5px;
  flex-shrink: 0;
}

.chrome-dots span {
  width: 8px;
  height: 8px;
  border-radius: 999px;
  background: #48cbe4;
  opacity: 0.65;
}

.chrome-url {
  font-size: 11px;
  color: #9ce3ef;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.chrome-url:hover {
  color: #ffffff;
  text-decoration: underline;
}

.proj-preview-link {
  position: relative;
  display: block;
  width: 100%;
  overflow: hidden;
}

.proj-preview-img {
  width: 100%;
  height: auto;
  display: block;
  transition: transform 320ms cubic-bezier(0.22, 1, 0.36, 1);
}

.proj-preview-link:hover .proj-preview-img {
  transform: scale(1.02);
}

.proj-preview-overlay {
  position: absolute;
  inset: 0;
  background: linear-gradient(180deg, transparent 58%, rgba(6, 24, 39, 0.78) 100%);
  display: flex;
  align-items: flex-end;
  justify-content: flex-end;
  padding: 12px;
}

.overlay-pill-btn {
  border: 1px solid rgba(72, 203, 228, 0.45);
  background: rgba(2, 119, 182, 0.9);
  color: #ffffff;
  border-radius: 999px;
  padding: 6px 12px;
  font-size: 11.5px;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

/* CERTIFICATIONS & TRAINING (LEARNING & RECOGNITION) */
.training-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 18px;
}

.training-card {
  padding: 24px 26px;
  border-radius: 16px;
  background: linear-gradient(155deg, rgba(11, 38, 55, 0.92) 0%, rgba(16, 47, 67, 0.94) 100%);
  border: 1px solid #20485e;
  display: flex;
  flex-direction: column;
  gap: 12px;
  box-shadow: 0 18px 40px -22px rgba(0, 0, 0, 0.72);
  transition:
    transform 200ms cubic-bezier(0.22, 1, 0.36, 1),
    border-color 180ms ease,
    box-shadow 180ms ease;
}

.training-card.is-full-span {
  grid-column: 1 / -1;
}

@media (hover: hover) and (pointer: fine) {
  .training-card:hover {
    transform: translateY(-3px);
    border-color: #48cbe4;
    box-shadow: 0 24px 48px -20px rgba(2, 119, 182, 0.35);
  }
}

.training-card-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.training-kicker {
  font-size: 11.5px;
  font-weight: 700;
  letter-spacing: 0.1em;
  color: #48cbe4;
}

.training-kicker.internship {
  color: #34d399;
}

.training-status-pill {
  padding: 4px 12px;
  border-radius: 999px;
  background: rgba(6, 24, 39, 0.65);
  border: 1px solid rgba(72, 203, 228, 0.24);
  font-family: var(--font-display);
  font-size: 11.5px;
  font-weight: 600;
  color: #cbd5e1;
}

.training-heading-group {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.training-title {
  font-size: 18.5px;
  font-weight: 700;
  letter-spacing: -0.015em;
  color: #ffffff;
  line-height: 1.3;
}

.training-org-row {
  display: flex;
  align-items: center;
  gap: 7px;
  flex-wrap: wrap;
  font-size: 11.5px;
  color: #8bb5c3;
}

.training-summary {
  font-family: var(--font-display);
  font-size: 14px;
  line-height: 1.66;
  color: #cde6f0;
}

.training-doc-btn {
  margin-top: auto;
  align-self: flex-start;
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 18px;
  border-radius: 10px;
  background: rgba(2, 119, 182, 0.24);
  border: 1px solid rgba(72, 203, 228, 0.42);
  font-family: var(--font-display);
  font-size: 13px;
  font-weight: 700;
  color: #cbf0f8;
  cursor: pointer;
  transition:
    transform 160ms cubic-bezier(0.22, 1, 0.36, 1),
    background-color 160ms ease,
    border-color 160ms ease,
    color 160ms ease;
}

@media (hover: hover) and (pointer: fine) {
  .training-doc-btn:hover {
    transform: translateY(-1px);
    background: rgba(2, 119, 182, 0.48);
    border-color: #48cbe4;
    color: #ffffff;
  }
}

/* SCROLL REVEAL */
.scroll-reveal {
  opacity: 0;
  transform: translate3d(0, 26px, 0) scale(0.985);
  transition:
    opacity 620ms cubic-bezier(0.22, 1, 0.36, 1),
    transform 620ms cubic-bezier(0.22, 1, 0.36, 1);
  will-change: opacity, transform;
}

.scroll-reveal.delay-1 {
  transition-delay: 110ms;
}

.scroll-reveal.is-visible {
  opacity: 1;
  transform: translate3d(0, 0, 0) scale(1);
}

@media (max-width: 960px) {
  .about-main-grid,
  .principles-grid,
  .featured-projects-grid,
  .featured-proj-card.has-visual-showcase,
  .training-grid {
    grid-template-columns: 1fr;
  }

  .training-card.is-full-span {
    grid-column: span 1;
  }

  .stack-bento-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .stack-bento-card,
  .stack-bento-card:nth-child(1),
  .stack-bento-card:nth-child(2) {
    grid-column: span 1;
  }
}

@media (max-width: 600px) {
  .band-dark,
  .band-light {
    padding: 62px 0;
  }

  .section-shell-narrow {
    padding: 0 18px;
  }

  .highlights-grid,
  .stack-bento-grid {
    grid-template-columns: 1fr;
  }

  .about-story-card {
    padding: 0;
  }

  .quick-info-card,
  .featured-proj-card,
  .journey-card,
  .training-card {
    padding: 20px;
  }

  .journey-timeline {
    padding-left: 24px;
  }

  .journey-timeline::before {
    left: 6px;
  }

  .journey-rail-marker {
    left: -24px;
    width: 14px;
  }

  .cert-lightbox-backdrop {
    padding: 14px;
  }

  .cert-simple-close {
    top: 12px;
    right: 12px;
    width: 36px;
    height: 36px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .scroll-reveal {
    opacity: 1 !important;
    transform: none !important;
    transition: none !important;
  }
}
</style>
