<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { useDashboardState } from '@/composables/useDashboardState'
import type { Project } from '@/types/dashboard'
import AppIcon from '@/components/icons/AppIcon.vue'
import ShapeGrid from '@/components/effects/ShapeGrid.vue'
import BlurText from '@/components/effects/BlurText.vue'
import TechText from '@/components/effects/TechText.vue'
import LanyardMount from '@/components/effects/LanyardMount.vue'
import SpecularButton from '@/components/effects/SpecularButton.vue'
import laravelLogo from '@/assets/logos/laravel.png'
import vueLogo from '@/assets/logos/vue.png'
import mysqlLogo from '@/assets/logos/mysql.png'
import javascriptLogo from '@/assets/logos/javascript.png'
import dockerLogo from '@/assets/logos/docker.png'
import githubLogo from '@/assets/logos/github.png'

const { profile, projects, skills, certificates, addContactMessage, notify } =
  useDashboardState()

// Scroll animation, progress bar, and scroll-spy state
const pageRootRef = ref<HTMLElement | null>(null)
const scrollProgress = ref(0)
const isScrolled = ref(false)
const showBackToTop = ref(false)
const mobileMenuOpen = ref(false)
const lanyardSize = ref(0.65)
const activeSection = ref<'home' | 'case-studies' | 'technical-skills' | 'recent-work' | 'contact'>('home')

const navItems: Array<{ id: typeof activeSection.value; label: string }> = [
  { id: 'home', label: 'Home' },
  { id: 'case-studies', label: 'Case Studies' },
  { id: 'technical-skills', label: 'Technical Skills' },
  { id: 'recent-work', label: 'Recent work' },
  { id: 'contact', label: 'Get In Touch' },
]
const skillsInView = ref(false)
let observer: IntersectionObserver | null = null

// Carousel & Quick-View Modal
const carouselPage = ref(0)
const selectedProjectModal = ref<Project | null>(null)

// Contact form
const senderEmail = ref('')
const senderMobile = ref('')
const senderMessage = ref('')
const formSubmitted = ref(false)

const techKeycaps: Array<{ label: string; logo: string; keyword: string; invert?: boolean; softGlow?: boolean }> = [
  { label: 'Laravel', logo: laravelLogo, keyword: 'laravel' },
  { label: 'Vue.js', logo: vueLogo, keyword: 'vue' },
  { label: 'MySQL', logo: mysqlLogo, keyword: 'mysql', softGlow: true },
  { label: 'JavaScript', logo: javascriptLogo, keyword: 'javascript' },
  { label: 'Docker', logo: dockerLogo, keyword: 'docker' },
  { label: 'GitHub', logo: githubLogo, keyword: 'git', invert: true },
]

const caseStudyProjects = computed(() => projects.value.slice(0, 3))

const githubHandle = computed(() => {
  const url = profile.value.github_url?.trim().replace(/\/+$/, '') ?? ''
  return url.split('/').pop() || 'tongkhaiphort'
})

const slideCount = computed(() => Math.max(1, Math.ceil(projects.value.length / 2)))

const visibleCarouselProjects = computed(() => {
  const start = carouselPage.value * 2
  const slice = projects.value.slice(start, start + 2)
  if (slice.length > 0) return slice
  return projects.value.slice(0, 2)
})

function prevSlide(): void {
  carouselPage.value = (carouselPage.value - 1 + slideCount.value) % slideCount.value
}

function nextSlide(): void {
  carouselPage.value = (carouselPage.value + 1) % slideCount.value
}

function scrollToSection(id: typeof activeSection.value): void {
  activeSection.value = id
  mobileMenuOpen.value = false
  const el = document.getElementById(id)
  if (el) {
    el.scrollIntoView({ behavior: 'smooth', block: 'start' })
  }
}

function scrollToTop(): void {
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

function handleTechClick(): void {
  scrollToSection('technical-skills')
}

function submitPublicContact(): void {
  const email = senderEmail.value.trim()
  const body = senderMessage.value.trim()
  if (!email || !body) return

  const senderName = email.split('@')[0]?.replace(/[._-]+/g, ' ') || 'Portfolio Visitor'
  const mobileNote = senderMobile.value.trim() ? `\n\nMobile: ${senderMobile.value.trim()}` : ''

  addContactMessage({
    name: senderName,
    email,
    subject: 'Portfolio Website Inquiry',
    message: `${body}${mobileNote}`,
    location: 'Live Portfolio Visitor',
    status: 'unread',
  })

  senderEmail.value = ''
  senderMobile.value = ''
  senderMessage.value = ''
  formSubmitted.value = true
  notify(`Inquiry sent to ${profile.value.full_name}'s inbox`)
}

function updateScrollTelemetry(): void {
  const scrollTop = window.scrollY || document.documentElement.scrollTop || 0
  const docHeight = document.documentElement.scrollHeight - window.innerHeight
  scrollProgress.value = docHeight > 0 ? Math.min(1, Math.max(0, scrollTop / docHeight)) : 0
  isScrolled.value = scrollTop > 20
  showBackToTop.value = scrollTop > 380

  const sections: Array<typeof activeSection.value> = [
    'home',
    'case-studies',
    'technical-skills',
    'recent-work',
    'contact',
  ]
  const anchorY = scrollTop + window.innerHeight * 0.34
  for (let i = sections.length - 1; i >= 0; i--) {
    const id = sections[i]!
    const node = document.getElementById(id)
    if (node && node.offsetTop <= anchorY) {
      activeSection.value = id
      break
    }
  }
}

function onKeydown(event: KeyboardEvent): void {
  if (event.key === 'Escape') {
    if (selectedProjectModal.value) selectedProjectModal.value = null
    if (mobileMenuOpen.value) mobileMenuOpen.value = false
  }
}

function updateLanyardSize(): void {
  lanyardSize.value = window.innerWidth <= 600 ? 0.84 : 0.65
}

onMounted(() => {
  window.scrollTo(0, 0)
  updateLanyardSize()
  updateScrollTelemetry()
  window.addEventListener('scroll', updateScrollTelemetry, { passive: true })
  window.addEventListener('keydown', onKeydown)
  window.addEventListener('resize', updateLanyardSize)

  const targets = pageRootRef.value?.querySelectorAll('[data-reveal]') ?? []
  const reduceMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches

  if (reduceMotion || typeof IntersectionObserver === 'undefined') {
    targets.forEach((el) => el.classList.add('is-visible'))
    skillsInView.value = true
    return
  }

  observer = new IntersectionObserver(
    (entries) => {
      for (const entry of entries) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible')
          if (entry.target.id === 'technical-skills' || entry.target.closest('#technical-skills')) {
            skillsInView.value = true
          }
          observer?.unobserve(entry.target)
        }
      }
    },
    { threshold: 0.12, rootMargin: '0px 0px -48px 0px' },
  )

  targets.forEach((el) => observer?.observe(el))
})

onUnmounted(() => {
  window.removeEventListener('scroll', updateScrollTelemetry)
  window.removeEventListener('keydown', onKeydown)
  window.removeEventListener('resize', updateLanyardSize)
  observer?.disconnect()
  observer = null
})

function caseStudyAccent(idx: number): 'sky' | 'ocean' | 'deep' {
  const order: Array<'sky' | 'ocean' | 'deep'> = ['sky', 'ocean', 'deep']
  return order[idx % order.length] ?? 'sky'
}
</script>

<template>
  <div ref="pageRootRef" class="portfolio-home">
    <!-- Top Scroll Progress Ribbon -->
    <div class="scroll-progress-track" aria-hidden="true">
      <div class="scroll-progress-fill" :style="{ transform: `scaleX(${scrollProgress})` }" />
    </div>

    <!-- Fixed Top Navigation Bar (stays pinned when scrolling down) -->
    <header class="floating-nav-wrap">
      <nav
        class="floating-nav"
        :class="{ scrolled: isScrolled }"
        aria-label="Portfolio navigation"
      >
        <button
          type="button"
          class="mobile-brand-chip"
          @click="scrollToSection('home')"
        >
          <span class="mobile-brand-dot" />
          <span class="mobile-brand-name">{{ profile.full_name }}</span>
        </button>

        <ul class="nav-links">
          <li v-for="item in navItems" :key="item.id">
            <a
              :href="`#${item.id}`"
              class="nav-link"
              :class="{ active: activeSection === item.id }"
              @click.prevent="scrollToSection(item.id)"
            >
              {{ item.label }}
            </a>
          </li>
        </ul>

        <div class="nav-right-actions">
          <SpecularButton
            v-if="profile.github_url"
            :href="profile.github_url"
            target="_blank"
            rel="noopener noreferrer"
            size="sm"
            :radius="10"
            tint="#48cbe4"
            :tint-opacity="0.08"
            :blur="10"
            text-color="#cbf0f8"
            line-color="#48cbe4"
            base-color="#27617a"
            :idle-intensity="0.4"
            :proximity="150"
            class="icon-spec-btn desktop-only-social"
            aria-label="GitHub"
            title="GitHub"
          >
            <AppIcon name="github" :size="16" />
          </SpecularButton>
          <SpecularButton
            href="#contact"
            size="sm"
            :radius="10"
            tint="#48cbe4"
            :tint-opacity="0.08"
            :blur="10"
            text-color="#cbf0f8"
            line-color="#48cbe4"
            base-color="#27617a"
            :idle-intensity="0.4"
            :proximity="150"
            class="icon-spec-btn desktop-only-social"
            aria-label="Email"
            title="Get In Touch"
            @click.prevent="scrollToSection('contact')"
          >
            <AppIcon name="mail" :size="15" />
          </SpecularButton>

          <SpecularButton
            size="sm"
            :radius="10"
            tint="#48cbe4"
            :tint-opacity="0.12"
            :blur="10"
            text-color="#e5f7fc"
            line-color="#48cbe4"
            base-color="#27617a"
            :idle-intensity="0.45"
            class="icon-spec-btn mobile-menu-btn"
            :aria-expanded="mobileMenuOpen"
            aria-label="Toggle navigation menu"
            @click="mobileMenuOpen = !mobileMenuOpen"
          >
            <AppIcon :name="mobileMenuOpen ? 'close' : 'menu'" :size="17" />
          </SpecularButton>
        </div>
      </nav>

      <!-- Responsive Mobile Menu Drawer -->
      <Transition name="material-pop">
        <div v-if="mobileMenuOpen" class="mobile-nav-drawer">
          <button
            v-for="item in navItems"
            :key="item.id"
            type="button"
            class="mobile-nav-link"
            :class="{ active: activeSection === item.id }"
            @click="scrollToSection(item.id)"
          >
            <span>{{ item.label }}</span>
            <AppIcon name="chevron-right" :size="14" />
          </button>

          <div class="mobile-drawer-footer">
            <SpecularButton
              v-if="profile.github_url"
              :href="profile.github_url"
              target="_blank"
              rel="noopener noreferrer"
              size="sm"
              :radius="10"
              tint="#48cbe4"
              :tint-opacity="0.08"
              :blur="10"
              text-color="#cbf0f8"
              line-color="#48cbe4"
              base-color="#27617a"
              :idle-intensity="0.4"
              class="icon-spec-btn"
              aria-label="GitHub"
            >
              <AppIcon name="github" :size="16" />
            </SpecularButton>
            <SpecularButton
              href="#contact"
              size="sm"
              :radius="10"
              tint="#48cbe4"
              :tint-opacity="0.08"
              :blur="10"
              text-color="#cbf0f8"
              line-color="#48cbe4"
              base-color="#27617a"
              :idle-intensity="0.4"
              class="icon-spec-btn"
              aria-label="Email"
              @click.prevent="scrollToSection('contact')"
            >
              <AppIcon name="mail" :size="15" />
            </SpecularButton>
          </div>
        </div>
      </Transition>
    </header>

    <!-- BAND 1: HERO (#14335e Deep Ocean) -->
    <section id="home" class="band-dark hero-band">
      <ShapeGrid
        class="hero-shape-grid"
        shape="square"
        direction="diagonal"
        line-color="rgba(147, 197, 253, 0.16)"
        hover-color="#38bdf8"
        hover-fill-color="#0284c7"
        :fill-opacity="0.15"
        :cell-size="40"
        :speed="0.5"
        :tilt-x="0"
        :tilt-y="0"
        :rainbow="false"
        aria-hidden="true"
      />
      <div class="ambient-glow glow-left" aria-hidden="true" />
      <div class="ambient-glow glow-right" aria-hidden="true" />

      <div class="section-shell">
        <!-- Hero Content -->
        <div class="hero-content">
          <div class="hero-grid">
            <div class="hero-copy scroll-reveal is-visible">
              <div class="hero-identity">
                <div class="eyebrow-row">
                  <span class="hero-eyebrow">HELLO, I'M</span>
                  <span class="hero-live-pill">
                    <span class="live-dot" />
                    <span>Available for Projects</span>
                  </span>
                </div>

                <h1 class="hero-display">{{ profile.full_name }}</h1>
                <p class="hero-role">{{ profile.role_title || profile.headline }}</p>
              </div>

              <BlurText
                :text="profile.bio"
                effect="blur"
                animate-by="words"
                direction="top"
                stagger-from="start"
                trigger="view"
                :delay="65"
                :step-duration="0.35"
                :blur="10"
                :distance="32"
                class-name="hero-bio"
              />

              <div class="hero-cta-row">
                <SpecularButton
                  size="lg"
                  :radius="14"
                  tint="#0277b6"
                  :tint-opacity="0.34"
                  :blur="12"
                  text-color="#ffffff"
                  line-color="#cbf0f8"
                  base-color="#48cbe4"
                  :intensity="1.15"
                  :idle-intensity="0.48"
                  :shine-size="14"
                  :shine-fade="38"
                  :thickness="1.35"
                  :glow="1.15"
                  :proximity="250"
                  class="hero-cta-btn"
                  @click="scrollToSection('case-studies')"
                >
                  <span>Explore My Projects</span>
                  <AppIcon name="chevron-right" :size="16" />
                </SpecularButton>

                <SpecularButton
                  size="lg"
                  :radius="14"
                  tint="#ffffff"
                  :tint-opacity="0.06"
                  :blur="12"
                  text-color="#e5f7fc"
                  line-color="#48cbe4"
                  base-color="#27617a"
                  :intensity="1"
                  :idle-intensity="0.38"
                  :shine-size="12"
                  :shine-fade="34"
                  :thickness="1.2"
                  :glow="1"
                  :proximity="250"
                  class="hero-cta-btn"
                  @click="scrollToSection('contact')"
                >
                  <AppIcon name="mail" :size="15" />
                  <span>Let's Work Together</span>
                </SpecularButton>
              </div>

              <div class="hero-metrics-inline">
                <div class="h-metric">
                  <strong>{{ projects.length }}+</strong>
                  <span>Shipped Projects</span>
                </div>
                <div class="h-metric-sep" />
                <div class="h-metric">
                  <strong>{{ profile.years_of_experience }}+ yrs</strong>
                  <span>Engineering</span>
                </div>
                <div class="h-metric-sep" />
                <div class="h-metric">
                  <strong>{{ certificates.length }}</strong>
                  <span>Certifications</span>
                </div>
              </div>
            </div>

            <div class="hero-portrait-col scroll-reveal delay-1 is-visible">
              <div class="hero-lanyard">
                <LanyardMount
                  :front-image="profile.avatar_url || undefined"
                  :back-image="profile.avatar_url || undefined"
                  :label="`${profile.full_name} profile badge`"
                  image-fit="cover"
                  card-color="#ffffff"
                  finish="matte"
                  :size="lanyardSize"
                  strap-color="#0277b6"
                  :strap-length="0.16"
                  metal="silver"
                />
              </div>
            </div>
          </div>

          <!-- Specular Tech Keycaps Strip -->
          <div class="tech-strip scroll-reveal delay-2 is-visible">
            <span class="tech-strip-label">Technologies I Work With</span>
            <div class="tech-grid">
              <SpecularButton
                v-for="item in techKeycaps"
                :key="item.label"
                size="md"
                :radius="10"
                tint="#102f43"
                :tint-opacity="0.48"
                :blur="10"
                text-color="#cbf0f8"
                line-color="#48cbe4"
                base-color="#20485e"
                :intensity="1"
                :idle-intensity="0.34"
                :shine-size="12"
                :shine-fade="34"
                :thickness="1.2"
                :glow="0.95"
                :proximity="220"
                class="tech-key-spec"
                @click="handleTechClick"
              >
                <img
                  :src="item.logo"
                  :alt="item.label"
                  class="tech-logo-img"
                  :class="{ 'logo-invert': item.invert, 'logo-glow': item.softGlow }"
                />
                <span>{{ item.label }}</span>
              </SpecularButton>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- BAND 2: CASE STUDIES (#eaf5fe Light Sky Surface) -->
    <main>
      <section id="case-studies" class="band-light">
        <div class="section-shell-narrow">
          <div class="section-head-center scroll-reveal" data-reveal>
            <span class="band-kicker-light">FEATURED ENGINEERING</span>
            <h2 class="band-heading-dark">Case Studies</h2>
            <p class="band-sub-dark">
              Deep dives into production web architectures, AI pipelines, and interactive WebGL tools synced straight from my workspace.
            </p>
          </div>

          <div class="case-studies-stack">
            <article
              v-for="(proj, idx) in caseStudyProjects"
              :key="proj.id"
              class="case-row scroll-reveal"
              :class="idx % 2 === 0 ? 'from-left' : 'from-right'"
              data-reveal
            >
              <div class="case-copy" :class="{ 'order-flip': idx % 2 === 1 }">
                <span class="case-tag" :class="`accent-${caseStudyAccent(idx)}`">
                  {{ proj.client_name || 'Featured Build' }} · {{ proj.version }}
                </span>

                <h3 class="case-title">{{ proj.title }}</h3>
                <p class="case-desc">{{ proj.description || proj.summary }}</p>

                <div class="case-stack-pills">
                  <span v-for="tech in proj.tech_stack" :key="tech" class="sky-chip">
                    {{ tech }}
                  </span>
                </div>

                <div class="case-actions">
                  <SpecularButton
                    size="md"
                    :radius="12"
                    :tint="caseStudyAccent(idx) === 'sky' ? '#0277b6' : caseStudyAccent(idx) === 'ocean' ? '#0b3c68' : '#102f43'"
                    :tint-opacity="0.46"
                    :blur="12"
                    text-color="#ffffff"
                    line-color="#9ce3ef"
                    base-color="#27617a"
                    :intensity="1.08"
                    :idle-intensity="0.42"
                    :thickness="1.25"
                    :glow="1.05"
                    :proximity="230"
                    class="section-cta-spec"
                    @click="selectedProjectModal = proj"
                  >
                    <span>View case study</span>
                    <AppIcon name="chevron-right" :size="15" />
                  </SpecularButton>
                </div>
              </div>

              <!-- Bespoke 3D UI Device Preview Card (Zero External Broken Images) -->
              <div class="case-visual-wrap" :class="{ 'order-visual-flip': idx % 2 === 1 }">
                <div class="case-preview-card" :class="`preview-${caseStudyAccent(idx)}`">
                  <div class="preview-chrome">
                    <div class="chrome-dots">
                      <span /><span /><span />
                    </div>
                    <span class="chrome-url mono">{{ proj.slug }}.novaportfolio.dev</span>
                  </div>

                  <div class="preview-body">
                    <div class="preview-header-row">
                      <span class="preview-pill">{{ proj.role || 'Lead Architect' }}</span>
                      <span class="preview-views mono">{{ proj.views_count.toLocaleString() }} views</span>
                    </div>

                    <div class="preview-mock-bars">
                      <div class="mock-bar-line w-80" />
                      <div class="mock-bar-line w-60" />
                    </div>

                    <div class="preview-stat-grid">
                      <div class="mock-stat">
                        <span class="mock-stat-lbl">Status</span>
                        <strong class="mock-stat-val">{{ proj.status === 'completed' ? 'Live' : 'Active Sprint' }}</strong>
                      </div>
                      <div class="mock-stat">
                        <span class="mock-stat-lbl">Stack</span>
                        <strong class="mock-stat-val">{{ proj.tech_stack[0] || 'Vue 3' }}</strong>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </article>
          </div>
        </div>
      </section>

      <!-- BAND 3: TECHNICAL SKILLS (#14335e Deep Ocean Surface) -->
      <section id="technical-skills" class="band-dark">
        <div class="section-shell-narrow">
          <div class="section-head-center scroll-reveal" data-reveal>
            <span class="band-kicker-sky">CAPABILITIES &amp; PROFICIENCY</span>
            <h2 class="band-heading-light">Technical Skills</h2>
            <p class="band-sub-light">
              Technologies and engineering disciplines powering scalable APIs, responsive frontends, and reliable cloud deployments.
            </p>
          </div>

          <div class="skills-bento-grid">
            <article
              v-for="(skill, sIdx) in skills"
              :key="skill.id"
              class="skill-ocean-card scroll-reveal"
              :style="{ transitionDelay: `${(sIdx % 4) * 85}ms` }"
              data-reveal
            >
              <div class="skill-card-top">
                <div class="skill-title-flex">
                  <div class="skill-logo-box">
                    <img v-if="skill.image_url" :src="skill.image_url" :alt="skill.name" class="skill-logo-img" />
                    <AppIcon v-else name="code" :size="20" class="skill-fallback-icon" />
                  </div>
                  <div>
                    <h3 class="skill-card-name">{{ skill.name }}</h3>
                    <span class="skill-card-cat">{{ skill.category_name }} · {{ skill.years_of_experience }} yrs</span>
                  </div>
                </div>
                <span class="skill-pct-badge mono">{{ skill.proficiency }}%</span>
              </div>

              <div class="skill-bar-track">
                <div
                  class="skill-bar-fill"
                  :style="{ width: skillsInView ? `${skill.proficiency}%` : '0%' }"
                />
              </div>

              <p v-if="(skill.experience_notes ?? []).length" class="skill-note-snippet">
                {{ skill.experience_notes![0]!.title }} — {{ skill.experience_notes![0]!.context }}
              </p>

              <footer class="skill-card-foot">
                <span class="skill-level-label">{{ skill.level }}</span>
                <span class="skill-notes-meta">
                  {{ (skill.experience_notes ?? []).length }} notes · {{ (skill.certificate_ids ?? []).length }} certs
                </span>
              </footer>
            </article>
          </div>
        </div>
      </section>

      <!-- BAND 4: RECENT WORK CAROUSEL (#eaf5fe Light Sky Surface) -->
      <section id="recent-work" class="band-light">
        <div class="section-shell">
          <div class="section-head-center scroll-reveal" data-reveal>
            <span class="band-kicker-light">LATEST RELEASES</span>
            <h2 class="band-heading-dark">Recent Work</h2>
            <p class="band-sub-dark">
              Explore recent builds, developer tooling experiments, and production platforms.
            </p>
          </div>

          <div class="carousel-row scroll-reveal" data-reveal>
            <SpecularButton
              size="sm"
              :radius="999"
              tint="#102f43"
              :tint-opacity="0.62"
              :blur="10"
              text-color="#cbf0f8"
              line-color="#48cbe4"
              base-color="#27617a"
              :idle-intensity="0.4"
              :proximity="180"
              class="prev-next-spec prev-next-btn"
              aria-label="Previous projects"
              @click="prevSlide"
            >
              <AppIcon name="chevron-left" :size="18" />
            </SpecularButton>

            <div class="carousel-grid">
              <article
                v-for="proj in visibleCarouselProjects"
                :key="proj.id"
                class="recent-card"
              >
                <div class="recent-media">
                  <div class="recent-mesh" />
                  <div class="recent-float-chip mono">{{ proj.version }}</div>
                  <div class="recent-title-preview">
                    <span class="recent-client">{{ proj.client_name || 'Personal R&D' }}</span>
                    <h4>{{ proj.title }}</h4>
                  </div>
                </div>

                <div class="recent-copy">
                  <h3 class="recent-card-title">{{ proj.title }}</h3>
                  <p class="recent-card-summary">{{ proj.summary }}</p>
                  <div class="case-stack-pills">
                    <span v-for="tech in proj.tech_stack" :key="tech" class="sky-chip">
                      {{ tech }}
                    </span>
                  </div>
                </div>

                <div class="recent-footer">
                  <SpecularButton
                    size="md"
                    :radius="12"
                    tint="#0277b6"
                    :tint-opacity="0.4"
                    :blur="12"
                    text-color="#ffffff"
                    line-color="#cbf0f8"
                    base-color="#48cbe4"
                    :intensity="1.1"
                    :idle-intensity="0.44"
                    :thickness="1.25"
                    :glow="1.1"
                    :proximity="230"
                    class="section-cta-spec"
                    @click="selectedProjectModal = proj"
                  >
                    <span>View Project</span>
                    <AppIcon name="chevron-right" :size="15" />
                  </SpecularButton>
                </div>
              </article>
            </div>

            <SpecularButton
              size="sm"
              :radius="999"
              tint="#102f43"
              :tint-opacity="0.62"
              :blur="10"
              text-color="#cbf0f8"
              line-color="#48cbe4"
              base-color="#27617a"
              :idle-intensity="0.4"
              :proximity="180"
              class="prev-next-spec prev-next-btn"
              aria-label="Next projects"
              @click="nextSlide"
            >
              <AppIcon name="chevron-right" :size="18" />
            </SpecularButton>
          </div>

          <div v-if="slideCount > 1" class="carousel-dots">
            <button
              v-for="i in slideCount"
              :key="i"
              type="button"
              class="carousel-dot-btn"
              :class="{ active: carouselPage === i - 1 }"
              :aria-label="`Go to slide ${i}`"
              @click="carouselPage = i - 1"
            />
          </div>
        </div>
      </section>

      <!-- BAND 5: GET IN TOUCH (#14335e Deep Ocean Surface) -->
      <section id="contact" class="band-dark">
        <div class="section-shell-tight">
          <div class="section-head-center scroll-reveal" data-reveal>
            <span class="band-kicker-sky">START A CONVERSATION</span>
            <h2 class="band-heading-light">Get In Touch</h2>
            <p class="band-sub-light">
              Open for full-stack architecture, UI engineering, and advisory inquiries. Send a message below and it lands straight in my workspace inbox.
            </p>
          </div>

          <form
            class="contact-form-card scroll-reveal"
            data-reveal
            @submit.prevent="submitPublicContact"
          >
            <label class="ocean-field">
              <span class="ocean-label">Email *</span>
              <input
                v-model="senderEmail"
                type="email"
                required
                placeholder="you@company.com"
                class="ocean-input"
              />
            </label>

            <label class="ocean-field">
              <span class="ocean-label">Mobile (optional)</span>
              <input
                v-model="senderMobile"
                type="tel"
                inputmode="tel"
                placeholder="+1 (415) 555-0194"
                class="ocean-input"
              />
            </label>

            <label class="ocean-field">
              <span class="ocean-label">Message *</span>
              <textarea
                v-model="senderMessage"
                rows="4"
                required
                placeholder="Tell me about your project, role, or timeline..."
                class="ocean-input"
              />
            </label>

            <SpecularButton
              type="submit"
              size="lg"
              :radius="14"
              tint="#0277b6"
              :tint-opacity="0.38"
              :blur="12"
              text-color="#ffffff"
              line-color="#cbf0f8"
              base-color="#48cbe4"
              :intensity="1.15"
              :idle-intensity="0.48"
              :shine-size="14"
              :shine-fade="38"
              :thickness="1.35"
              :glow="1.15"
              :proximity="250"
              class="full-btn"
            >
              <span>Send Message</span>
              <AppIcon name="chevron-right" :size="16" />
            </SpecularButton>

            <p v-if="formSubmitted" class="contact-success-note" role="status">
              <AppIcon name="check" :size="14" />
              <span>Thanks for reaching out — your inquiry has been delivered to Inbox Messages!</span>
            </p>
          </form>
        </div>
      </section>
    </main>

    <!-- BAND 6: FOOTER (#214e8a Ocean Card Band) -->
    <footer class="portfolio-footer">
      <div class="footer-inner">
        <span class="footer-copy">© {{ new Date().getFullYear() }} {{ profile.full_name }} · Full-Stack Developer</span>
        <div class="footer-actions">
          <SpecularButton
            v-if="profile.github_url"
            :href="profile.github_url"
            target="_blank"
            rel="noopener noreferrer"
            size="sm"
            :radius="10"
            tint="#48cbe4"
            :tint-opacity="0.08"
            :blur="10"
            text-color="#cbf0f8"
            line-color="#48cbe4"
            base-color="#27617a"
            :idle-intensity="0.4"
            :proximity="160"
            class="icon-spec-btn"
            aria-label="GitHub"
            title="GitHub"
          >
            <AppIcon name="github" :size="16" />
          </SpecularButton>
          <SpecularButton
            href="#contact"
            size="sm"
            :radius="10"
            tint="#48cbe4"
            :tint-opacity="0.08"
            :blur="10"
            text-color="#cbf0f8"
            line-color="#48cbe4"
            base-color="#27617a"
            :idle-intensity="0.4"
            :proximity="160"
            class="icon-spec-btn"
            aria-label="Email"
            title="Get In Touch"
            @click.prevent="scrollToSection('contact')"
          >
            <AppIcon name="mail" :size="15" />
          </SpecularButton>
        </div>
      </div>
    </footer>

    <!-- Floating Specular Scroll-to-Top Button -->
    <Transition name="material-pop">
      <SpecularButton
        v-if="showBackToTop"
        size="sm"
        :radius="999"
        tint="#0277b6"
        :tint-opacity="0.52"
        :blur="14"
        text-color="#ffffff"
        line-color="#cbf0f8"
        base-color="#48cbe4"
        :intensity="1.15"
        :idle-intensity="0.55"
        :thickness="1.3"
        :glow="1.2"
        :proximity="180"
        class="back-to-top-spec"
        aria-label="Scroll back to top"
        title="Back to top"
        @click="scrollToTop"
      >
        <AppIcon name="chevron-left" :size="17" class="up-chevron" />
      </SpecularButton>
    </Transition>

    <!-- Project Case Study Quick-View Modal -->
    <Teleport to="body">
      <Transition name="material-pop">
        <div
          v-if="selectedProjectModal"
          class="project-modal-backdrop"
          @click.self="selectedProjectModal = null"
        >
          <div class="project-modal card" role="dialog" aria-modal="true">
            <div class="project-modal-head">
              <div>
                <span class="sky-chip">{{ selectedProjectModal.version }}</span>
                <h3 class="pm-title">{{ selectedProjectModal.title }}</h3>
                <p class="pm-client">{{ selectedProjectModal.client_name || 'Personal' }} · {{ selectedProjectModal.role || 'Full-Stack Developer' }}</p>
              </div>
              <SpecularButton
                size="sm"
                :radius="10"
                tint="#102f43"
                :tint-opacity="0.6"
                text-color="#cbf0f8"
                line-color="#48cbe4"
                base-color="#27617a"
                :idle-intensity="0.4"
                class="icon-spec-btn"
                aria-label="Close modal"
                @click="selectedProjectModal = null"
              >
                <AppIcon name="close" :size="16" />
              </SpecularButton>
            </div>

            <p class="pm-desc">{{ selectedProjectModal.description || selectedProjectModal.summary }}</p>

            <div class="case-stack-pills">
              <span v-for="tech in selectedProjectModal.tech_stack" :key="tech" class="sky-chip">
                {{ tech }}
              </span>
            </div>

            <div class="pm-footer">
              <SpecularButton
                size="md"
                :radius="12"
                tint="#102f43"
                :tint-opacity="0.65"
                :blur="10"
                text-color="#e5f7fc"
                line-color="#48cbe4"
                base-color="#27617a"
                :intensity="1.05"
                :idle-intensity="0.42"
                :glow="1"
                @click="selectedProjectModal = null; scrollToSection('contact')"
              >
                <AppIcon name="mail" :size="14" />
                <span>Inquire About This Build</span>
              </SpecularButton>

              <SpecularButton
                v-if="selectedProjectModal.live_url"
                :href="selectedProjectModal.live_url"
                target="_blank"
                rel="noopener noreferrer"
                size="md"
                :radius="12"
                tint="#0277b6"
                :tint-opacity="0.45"
                :blur="10"
                text-color="#ffffff"
                line-color="#cbf0f8"
                base-color="#48cbe4"
                :intensity="1.15"
                :idle-intensity="0.48"
                :glow="1.15"
              >
                <span>Open Live Site</span>
                <AppIcon name="external-link" :size="14" />
              </SpecularButton>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<style scoped>
.portfolio-home {
  --font-display: 'Space Grotesk', var(--font-sans);
  --font-mono-body: 'Space Mono', var(--font-mono);
  min-height: 100vh;
  width: 100%;
  background: #14335e;
  color: #ffffff;
  font-family: var(--font-display);
  overflow-x: clip;
}

/* Scroll Progress Bar */
.scroll-progress-track {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  height: 3px;
  background: rgba(15, 41, 66, 0.25);
  z-index: 90;
  pointer-events: none;
}

.scroll-progress-fill {
  width: 100%;
  height: 100%;
  background: linear-gradient(90deg, #38bdf8 0%, #0ea5e9 55%, #bae6fd 100%);
  transform-origin: left center;
  transition: transform 80ms linear;
}

/* Containers & Alternating Color Bands */
.band-dark {
  position: relative;
  background: #14335e;
  color: #ffffff;
  padding: 80px 0;
  overflow: hidden;
}

.hero-band {
  padding-top: 76px;
}

.band-light {
  background: #eaf5fe;
  color: #0f2942;
  padding: 80px 0;
}

section[id] {
  scroll-margin-top: 84px;
}

#home {
  scroll-margin-top: 0;
}

.section-shell {
  max-width: 1160px;
  margin: 0 auto;
  padding: 0 32px;
  position: relative;
  z-index: 2;
}

.section-shell-narrow {
  max-width: 1040px;
  margin: 0 auto;
  padding: 0 32px;
  position: relative;
  z-index: 2;
}

.section-shell-tight {
  max-width: 640px;
  margin: 0 auto;
  padding: 0 32px;
  position: relative;
  z-index: 2;
}

/* Interactive Hero ShapeGrid Background */
.hero-band > .hero-shape-grid {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  z-index: 0;
  pointer-events: none;
}

/* Subtle Atmospheric Orbs in Dark Hero */
.ambient-glow {
  position: absolute;
  border-radius: 999px;
  pointer-events: none;
  filter: blur(80px);
  opacity: 0.36;
  z-index: 1;
}

.glow-left {
  width: 380px;
  height: 380px;
  top: 60px;
  left: -120px;
  background: #0ea5e9;
}

.glow-right {
  width: 420px;
  height: 420px;
  top: 120px;
  right: -120px;
  background: #38bdf8;
}

/* Fixed Navigation Bar (remains anchored while scrolling down) */
.floating-nav-wrap {
  position: fixed;
  top: 3px;
  left: 0;
  right: 0;
  z-index: 50;
  padding: 0 32px;
  pointer-events: none;
}

.floating-nav {
  max-width: 1096px;
  margin: 0 auto;
  pointer-events: auto;
  background: rgba(33, 78, 138, 0.92);
  backdrop-filter: blur(16px) saturate(160%);
  -webkit-backdrop-filter: blur(16px) saturate(160%);
  border: 1px solid rgba(147, 197, 253, 0.24);
  border-top: none;
  border-radius: 0 0 14px 14px;
  padding: 13px 26px;
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  box-shadow: 0 12px 28px -10px rgba(7, 20, 38, 0.45);
  transition: background-color 200ms ease, box-shadow 200ms ease, border-color 200ms ease;
}

.floating-nav.scrolled {
  background: rgba(20, 51, 94, 0.94);
  border-color: rgba(56, 189, 248, 0.34);
  box-shadow: 0 18px 38px -10px rgba(4, 15, 34, 0.65);
}

.nav-links {
  list-style: none;
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 24px;
  margin: 0;
  padding: 0;
}

.nav-link {
  font-family: var(--font-mono-body);
  font-size: 13.5px;
  color: #93c5fd;
  position: relative;
  padding: 4px 0;
  transition: color 150ms ease;
}

.nav-link::after {
  content: '';
  position: absolute;
  left: 0;
  right: 0;
  bottom: -2px;
  height: 2px;
  border-radius: 999px;
  background: #38bdf8;
  transform: scaleX(0);
  transition: transform 200ms cubic-bezier(0.22, 1, 0.36, 1);
}

.nav-link:hover,
.nav-link.active {
  color: #ffffff;
}

.nav-link.active::after {
  transform: scaleX(1);
}

.nav-right-actions {
  display: flex;
  align-items: center;
  gap: 12px;
}

/* SPECULAR GLASS BUTTON LAYOUT OVERRIDES */
.nav-right-actions .icon-spec-btn,
.mobile-drawer-footer .icon-spec-btn,
.footer-actions .icon-spec-btn,
.project-modal-head .icon-spec-btn {
  width: 34px;
  height: 34px;
  padding: 0;
  flex-shrink: 0;
}

.hero-cta-row .hero-cta-btn {
  font-family: var(--font-display);
  font-weight: 700;
  font-size: 15px;
  padding: 14px 26px;
}

.case-actions .section-cta-spec,
.recent-footer .section-cta-spec {
  font-family: var(--font-display);
  font-weight: 700;
  font-size: 14px;
  padding: 12px 22px;
}

.carousel-row .prev-next-spec {
  width: 46px;
  height: 46px;
  padding: 0;
  flex-shrink: 0;
}

/* HERO SECTION */
.hero-content {
  padding: 64px 0 72px;
  display: flex;
  flex-direction: column;
  gap: 56px;
}

.hero-grid {
  display: grid;
  grid-template-columns: minmax(260px, 0.9fr) minmax(0, 1.25fr);
  grid-template-areas: "portrait copy";
  align-items: center;
  gap: 48px;
}

.hero-copy {
  grid-area: copy;
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 16px;
}

.hero-identity {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 16px;
}

.eyebrow-row {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

.hero-eyebrow {
  font-family: var(--font-mono-body);
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.14em;
  color: #38bdf8;
}

.hero-live-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 10px;
  border-radius: 999px;
  background: rgba(56, 189, 248, 0.14);
  border: 1px solid rgba(56, 189, 248, 0.32);
  font-family: var(--font-mono-body);
  font-size: 11px;
  color: #bae6fd;
}

.live-dot {
  width: 7px;
  height: 7px;
  border-radius: 999px;
  background: #10b981;
  box-shadow: 0 0 10px #10b981;
}

.hero-display {
  font-size: clamp(2.4rem, 5vw, 3.35rem);
  font-weight: 700;
  line-height: 1.08;
  letter-spacing: -0.03em;
  color: #ffffff;
}

.hero-role {
  font-size: 20px;
  font-weight: 700;
  color: #e0f2fe;
}

.hero-bio {
  font-family: var(--font-mono-body);
  font-size: 14px;
  line-height: 1.75;
  color: #93c5fd;
  max-width: 58ch;
}

.hero-cta-row {
  display: flex;
  align-items: center;
  gap: 14px;
  flex-wrap: wrap;
  margin-top: 6px;
}

.hero-metrics-inline {
  margin-top: 10px;
  padding: 12px 18px;
  border-radius: 12px;
  background: rgba(33, 78, 138, 0.45);
  border: 1px solid rgba(147, 197, 253, 0.2);
  display: inline-flex;
  align-items: center;
  gap: 18px;
  flex-wrap: wrap;
}

.h-metric {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.h-metric strong {
  font-size: 18px;
  color: #ffffff;
}

.h-metric span {
  font-family: var(--font-mono-body);
  font-size: 11px;
  color: #93c5fd;
}

.h-metric-sep {
  width: 1px;
  height: 28px;
  background: rgba(147, 197, 253, 0.25);
}

/* Clean Full-Frame Portrait */
.hero-portrait-col {
  grid-area: portrait;
  display: flex;
  justify-content: center;
  align-items: center;
  min-width: 0;
  overflow: visible;
}

.hero-lanyard {
  position: relative;
  top: -76px;
  width: 100%;
  max-width: 560px;
  height: 680px;
  min-height: 680px;
  overflow: visible;
}

.hero-lanyard :deep(.lanyard-mount) {
  width: 100%;
  height: 100%;
  min-height: 0;
}

.hero-lanyard :deep(canvas) {
  display: block;
  width: 100%;
  height: 100%;
}

.portrait-frame {
  width: min(350px, 100%);
  border-radius: 16px;
  overflow: hidden;
  border: 1px solid rgba(147, 197, 253, 0.35);
  background: linear-gradient(145deg, #214e8a 0%, #14335e 100%);
  box-shadow: 0 24px 50px -14px rgba(4, 15, 34, 0.65);
}

.portrait-img {
  width: 100%;
  height: auto;
  display: block;
}

.portrait-monogram {
  width: 100%;
  aspect-ratio: 4 / 5;
  background:
    radial-gradient(circle at 30% 25%, rgba(56, 189, 248, 0.35), transparent 55%),
    linear-gradient(145deg, #214e8a 0%, #0369a1 55%, #0ea5e9 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 86px;
  font-weight: 700;
  color: #ffffff;
}

/* 3D Technology Keycaps */
.tech-strip {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.tech-strip-label {
  font-family: var(--font-mono-body);
  font-size: 13px;
  color: #e0f2fe;
}

.tech-grid {
  display: grid;
  grid-template-columns: repeat(6, minmax(0, 1fr));
  gap: 14px;
}

.tech-grid .tech-key-spec {
  width: 100%;
  padding: 14px 12px;
  font-family: var(--font-display);
  font-size: 15.5px;
  font-weight: 700;
}

.tech-logo-img {
  height: 22px;
  width: auto;
  max-width: 44px;
  object-fit: contain;
  display: block;
  flex-shrink: 0;
}

.tech-logo-img.logo-invert {
  filter: invert(1);
}

.tech-logo-img.logo-glow {
  filter: drop-shadow(0 0 1px rgba(255, 255, 255, 0.45));
}

/* SECTION HEADERS */
.section-head-center {
  text-align: center;
  max-width: 640px;
  margin: 0 auto 56px;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 10px;
}

.band-kicker-light {
  font-family: var(--font-mono-body);
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.14em;
  color: #0369a1;
}

.band-kicker-sky {
  font-family: var(--font-mono-body);
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.14em;
  color: #38bdf8;
}

.band-heading-dark {
  font-size: clamp(1.85rem, 3.2vw, 2.25rem);
  font-weight: 700;
  letter-spacing: -0.02em;
  color: #0f2942;
}

.band-heading-light {
  font-size: clamp(1.85rem, 3.2vw, 2.25rem);
  font-weight: 700;
  letter-spacing: -0.02em;
  color: #ffffff;
}

.band-sub-dark {
  font-family: var(--font-mono-body);
  font-size: 14px;
  line-height: 1.7;
  color: #355372;
}

.band-sub-light {
  font-family: var(--font-mono-body);
  font-size: 14px;
  line-height: 1.7;
  color: #93c5fd;
}

/* CASE STUDIES */
.case-studies-stack {
  display: flex;
  flex-direction: column;
  gap: 64px;
}

.case-row {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  align-items: center;
  gap: 44px;
}

.case-copy {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 14px;
}

.order-flip {
  order: 2;
}

.order-visual-flip {
  order: 1;
}

.case-tag {
  display: inline-flex;
  align-items: center;
  padding: 5px 13px;
  border-radius: 999px;
  font-family: var(--font-mono-body);
  font-size: 11.5px;
  font-weight: 700;
}

.case-tag.accent-sky {
  background: #dff2fe;
  color: #0369a1;
}

.case-tag.accent-ocean {
  background: #e0f2fe;
  color: #214e8a;
}

.case-tag.accent-deep {
  background: #cfe6fa;
  color: #0f2942;
}

.case-title {
  font-size: 26px;
  font-weight: 700;
  letter-spacing: -0.015em;
  color: #0f2942;
}

.case-desc {
  font-family: var(--font-mono-body);
  font-size: 13.5px;
  line-height: 1.75;
  color: #355372;
}

.case-stack-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.sky-chip {
  padding: 3px 10px;
  border-radius: 999px;
  background: #ffffff;
  border: 1px solid #cfe6fa;
  font-family: var(--font-mono-body);
  font-size: 11.5px;
  font-weight: 700;
  color: #0369a1;
}

.case-actions {
  margin-top: 6px;
}

/* Mock Browser Showcase Cards */
.case-preview-card {
  border-radius: 16px;
  border: 1px solid #cfe6fa;
  background: #ffffff;
  overflow: hidden;
  box-shadow:
    0 20px 42px -12px rgba(14, 74, 128, 0.18),
    0 4px 12px rgba(14, 74, 128, 0.08);
  transition: transform 280ms cubic-bezier(0.22, 1, 0.36, 1), box-shadow 280ms ease;
}

@media (hover: hover) and (pointer: fine) {
  .case-preview-card:hover {
    transform: translateY(-6px) rotateX(2deg) rotateY(-2deg);
    box-shadow: 0 28px 54px -14px rgba(14, 165, 233, 0.25);
  }
}

.preview-chrome {
  padding: 10px 14px;
  background: #edf7fe;
  border-bottom: 1px solid #cfe6fa;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.chrome-dots {
  display: inline-flex;
  gap: 5px;
}

.chrome-dots span {
  width: 9px;
  height: 9px;
  border-radius: 999px;
  background: #bae6fd;
}

.chrome-url {
  font-size: 11px;
  color: #5c7a99;
}

.preview-body {
  padding: 24px;
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.preview-sky .preview-body {
  background: linear-gradient(155deg, #ffffff 0%, #edf7fe 100%);
}

.preview-ocean .preview-body {
  background: linear-gradient(155deg, #ffffff 0%, #e0f2fe 100%);
}

.preview-deep .preview-body {
  background: linear-gradient(155deg, #f5faff 0%, #dff2fe 100%);
}

.preview-header-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.preview-pill {
  padding: 4px 10px;
  border-radius: 6px;
  background: #214e8a;
  color: #e0f2fe;
  font-size: 11.5px;
  font-weight: 700;
}

.preview-views {
  font-size: 11.5px;
  color: #5c7a99;
}

.preview-mock-bars {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.mock-bar-line {
  height: 10px;
  border-radius: 999px;
  background: linear-gradient(90deg, #bae6fd 0%, #38bdf8 100%);
}

.mock-bar-line.w-80 {
  width: 82%;
}

.mock-bar-line.w-60 {
  width: 58%;
  opacity: 0.7;
}

.preview-stat-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.mock-stat {
  padding: 12px;
  border-radius: 10px;
  background: #ffffff;
  border: 1px solid #cfe6fa;
  display: flex;
  flex-direction: column;
  gap: 3px;
}

.mock-stat-lbl {
  font-family: var(--font-mono-body);
  font-size: 10.5px;
  color: #5c7a99;
}

.mock-stat-val {
  font-size: 14px;
  color: #0f2942;
}

/* TECHNICAL SKILLS GRID */
.skills-bento-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 22px;
}

.skill-ocean-card {
  padding: 24px;
  border-radius: 12px;
  background: #173a69;
  border: 1px solid #255a9c;
  display: flex;
  flex-direction: column;
  gap: 14px;
  box-shadow: 0 12px 28px -12px rgba(4, 15, 34, 0.55);
  transition: transform 200ms cubic-bezier(0.22, 1, 0.36, 1), border-color 180ms ease;
}

@media (hover: hover) and (pointer: fine) {
  .skill-ocean-card:hover {
    transform: translateY(-4px);
    border-color: #38bdf8;
  }
}

.skill-card-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.skill-title-flex {
  display: flex;
  align-items: center;
  gap: 12px;
}

.skill-logo-box {
  width: 44px;
  height: 44px;
  border-radius: 10px;
  background: #214e8a;
  border: 1px solid rgba(56, 189, 248, 0.35);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  flex-shrink: 0;
}

.skill-logo-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.skill-fallback-icon {
  color: #38bdf8;
}

.skill-card-name {
  font-size: 18px;
  font-weight: 700;
  color: #ffffff;
}

.skill-card-cat {
  font-family: var(--font-mono-body);
  font-size: 11.5px;
  color: #93c5fd;
}

.skill-pct-badge {
  padding: 4px 10px;
  border-radius: 999px;
  background: rgba(56, 189, 248, 0.16);
  border: 1px solid rgba(56, 189, 248, 0.32);
  color: #7dd3fc;
  font-size: 12px;
  font-weight: 700;
}

.skill-bar-track {
  width: 100%;
  height: 7px;
  border-radius: 999px;
  background: #0f2942;
  overflow: hidden;
}

.skill-bar-fill {
  height: 100%;
  border-radius: 999px;
  background: linear-gradient(90deg, #0ea5e9 0%, #38bdf8 65%, #bae6fd 100%);
  transition: width 900ms cubic-bezier(0.22, 1, 0.36, 1);
}

.skill-note-snippet {
  font-family: var(--font-mono-body);
  font-size: 12px;
  color: #cde5fc;
}

.skill-card-foot {
  margin-top: auto;
  padding-top: 12px;
  border-top: 1px solid #255a9c;
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-family: var(--font-mono-body);
  font-size: 11.5px;
  color: #93c5fd;
}

.skill-level-label {
  text-transform: uppercase;
  font-weight: 700;
  color: #e0f2fe;
}

/* RECENT WORK CAROUSEL */
.carousel-row {
  display: flex;
  align-items: center;
  gap: 20px;
}

.carousel-grid {
  flex: 1;
  min-width: 0;
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 28px;
}

.recent-card {
  border-radius: 14px;
  border: 1px solid #cfe6fa;
  background: #ffffff;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  box-shadow: 0 14px 32px -12px rgba(14, 74, 128, 0.14);
  transition: transform 200ms cubic-bezier(0.22, 1, 0.36, 1);
}

@media (hover: hover) and (pointer: fine) {
  .recent-card:hover {
    transform: translateY(-4px);
  }
}

.recent-media {
  position: relative;
  height: 210px;
  background: linear-gradient(135deg, #214e8a 0%, #0369a1 55%, #0ea5e9 100%);
  padding: 20px;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  overflow: hidden;
}

.recent-mesh {
  position: absolute;
  inset: 0;
  background: radial-gradient(circle at 82% 20%, rgba(186, 230, 253, 0.38), transparent 52%);
  pointer-events: none;
}

.recent-float-chip {
  position: relative;
  z-index: 1;
  width: fit-content;
  padding: 4px 10px;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.2);
  border: 1px solid rgba(255, 255, 255, 0.35);
  color: #ffffff;
  font-size: 11px;
  font-weight: 700;
}

.recent-title-preview {
  position: relative;
  z-index: 1;
  color: #ffffff;
}

.recent-client {
  font-family: var(--font-mono-body);
  font-size: 11.5px;
  color: #bae6fd;
}

.recent-title-preview h4 {
  font-size: 20px;
  font-weight: 700;
  margin-top: 2px;
}

.recent-copy {
  padding: 20px 22px 14px;
  display: flex;
  flex-direction: column;
  gap: 10px;
  flex: 1;
}

.recent-card-title {
  font-size: 21px;
  font-weight: 700;
  color: #0f2942;
}

.recent-card-summary {
  font-family: var(--font-mono-body);
  font-size: 13px;
  line-height: 1.65;
  color: #355372;
}

.recent-footer {
  padding: 0 22px 22px;
}

.carousel-dots {
  margin-top: 24px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
}

.carousel-dot-btn {
  width: 9px;
  height: 9px;
  border-radius: 999px;
  border: none;
  background: #bae6fd;
  transition: width 200ms ease, background-color 200ms ease;
}

.carousel-dot-btn.active {
  width: 26px;
  background: #0369a1;
}

/* CONTACT FORM */
.contact-form-card {
  padding: 28px;
  border-radius: 16px;
  background: #173a69;
  border: 1px solid #255a9c;
  display: flex;
  flex-direction: column;
  gap: 16px;
  box-shadow: 0 24px 48px -16px rgba(4, 15, 34, 0.55);
}

.ocean-field {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.ocean-label {
  font-family: var(--font-mono-body);
  font-size: 12px;
  font-weight: 700;
  color: #e0f2fe;
}

.ocean-input {
  width: 100%;
  box-sizing: border-box;
  padding: 10px 14px;
  border-radius: 8px;
  border: 1px solid #cfe6fa;
  background: #ffffff;
  color: #0f2942;
  font-family: var(--font-mono-body);
  font-size: 13px;
  outline: none;
  transition: border-color 140ms ease, box-shadow 140ms ease;
}

.ocean-input:focus {
  border-color: #38bdf8;
  box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.38);
}

.contact-form-card .full-btn {
  width: 100%;
  margin-top: 4px;
  font-family: var(--font-display);
  font-weight: 700;
  font-size: 15px;
}

.contact-success-note {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  padding: 10px 12px;
  border-radius: 8px;
  background: rgba(16, 185, 129, 0.16);
  border: 1px solid rgba(52, 211, 153, 0.35);
  color: #a7f3d0;
  font-family: var(--font-mono-body);
  font-size: 12px;
}

/* FOOTER */
.portfolio-footer {
  background: #214e8a;
  color: #93c5fd;
  padding: 20px 0;
  border-top: 1px solid #255a9c;
}

.footer-inner {
  max-width: 1160px;
  margin: 0 auto;
  padding: 0 32px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
}

.footer-copy {
  font-family: var(--font-mono-body);
  font-size: 12.5px;
}

.footer-actions {
  display: flex;
  align-items: center;
  gap: 10px;
}

/* Floating Specular Scroll-to-Top Button */
.portfolio-home > .back-to-top-spec {
  position: fixed;
  right: 24px;
  bottom: 24px;
  width: 46px;
  height: 46px;
  padding: 0;
  z-index: 45;
}

.up-chevron {
  transform: rotate(90deg);
}

/* Project Quick-View Modal */
.project-modal-backdrop {
  position: fixed;
  inset: 0;
  z-index: 70;
  background: rgba(10, 28, 56, 0.56);
  backdrop-filter: blur(6px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
}

.project-modal {
  width: min(560px, 100%);
  padding: 24px;
  background: #ffffff;
  color: #0f2942;
  border-radius: 16px;
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.project-modal-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
}

.pm-title {
  font-size: 22px;
  font-weight: 700;
  margin-top: 8px;
}

.pm-client {
  font-family: var(--font-mono-body);
  font-size: 12px;
  color: #5c7a99;
}

.pm-desc {
  font-family: var(--font-mono-body);
  font-size: 13.5px;
  line-height: 1.7;
  color: #355372;
}

.pm-footer {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
}

/* INTERSECTION OBSERVER SCROLL REVEAL */
.scroll-reveal {
  opacity: 0;
  transform: translate3d(0, 28px, 0) scale(0.985);
  transition:
    opacity 620ms cubic-bezier(0.22, 1, 0.36, 1),
    transform 620ms cubic-bezier(0.22, 1, 0.36, 1);
  will-change: opacity, transform;
}

.scroll-reveal.from-left {
  transform: translate3d(-26px, 20px, 0);
}

.scroll-reveal.from-right {
  transform: translate3d(26px, 20px, 0);
}

.scroll-reveal.delay-1 {
  transition-delay: 110ms;
}

.scroll-reveal.delay-2 {
  transition-delay: 200ms;
}

.scroll-reveal.is-visible {
  opacity: 1;
  transform: translate3d(0, 0, 0) scale(1);
}

@media (max-width: 960px) {
  .hero-grid,
  .case-row,
  .skills-bento-grid,
  .carousel-grid {
    grid-template-columns: 1fr;
  }

  .hero-grid {
    grid-template-areas:
      "portrait"
      "copy";
    gap: 32px;
  }

  .hero-lanyard {
    top: 0;
    height: 600px;
    min-height: 0;
  }

  .order-flip,
  .order-visual-flip {
    order: initial;
  }

  .tech-grid {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }

  .carousel-row .prev-next-btn {
    display: none;
  }
}

.mobile-brand-chip,
.nav-right-actions .mobile-menu-btn,
.mobile-nav-drawer {
  display: none;
}

@media (max-width: 860px) {
  .floating-nav-wrap {
    padding: 0 14px;
  }

  .floating-nav {
    padding: 10px 14px;
    border-radius: 0 0 12px 12px;
    flex-wrap: nowrap;
  }

  .nav-links,
  .nav-right-actions .desktop-only-social {
    display: none;
  }

  .mobile-brand-chip {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    border: none;
    background: transparent;
    padding: 4px 2px;
    color: #ffffff;
    font-family: var(--font-display);
    font-size: 14.5px;
    font-weight: 700;
    min-width: 0;
  }

  .mobile-brand-dot {
    width: 8px;
    height: 8px;
    border-radius: 999px;
    background: #38bdf8;
    box-shadow: 0 0 8px rgba(56, 189, 248, 0.75);
    flex-shrink: 0;
  }

  .mobile-brand-name {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .nav-right-actions {
    gap: 8px;
    flex-shrink: 0;
  }

  .nav-right-actions .mobile-menu-btn {
    width: 34px;
    height: 34px;
    padding: 0;
    display: inline-flex;
  }

  .mobile-nav-drawer {
    display: flex;
    flex-direction: column;
    gap: 4px;
    margin: 8px auto 0;
    max-width: 1096px;
    padding: 10px;
    border-radius: 14px;
    background: rgba(20, 51, 94, 0.96);
    backdrop-filter: blur(18px) saturate(160%);
    -webkit-backdrop-filter: blur(18px) saturate(160%);
    border: 1px solid rgba(56, 189, 248, 0.35);
    box-shadow: 0 20px 40px -10px rgba(4, 15, 34, 0.72);
    pointer-events: auto;
  }

  .mobile-nav-link {
    width: 100%;
    padding: 10px 12px;
    border-radius: 9px;
    border: none;
    background: transparent;
    color: #cfe6fa;
    font-family: var(--font-mono-body);
    font-size: 13.5px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: space-between;
    text-align: left;
    transition: background-color 140ms ease, color 140ms ease;
  }

  .mobile-nav-link.active,
  .mobile-nav-link:active {
    background: rgba(56, 189, 248, 0.16);
    color: #ffffff;
  }

  .mobile-drawer-footer {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 6px 2px;
    margin-top: 4px;
    border-top: 1px solid rgba(147, 197, 253, 0.2);
  }

  section[id] {
    scroll-margin-top: 72px;
  }

  .hero-band {
    padding-top: 76px;
  }

  .hero-content {
    padding: 26px 0 56px;
    gap: 36px;
  }
}

@media (max-width: 600px) {
  .hero-grid {
    grid-template-columns: minmax(0, 1fr);
    grid-template-areas:
      "portrait"
      "identity"
      "bio"
      "actions"
      "metrics";
    align-items: center;
    gap: 20px;
  }

  .hero-copy {
    display: contents;
  }

  .hero-identity {
    grid-area: identity;
    gap: 10px;
  }

  .hero-display {
    font-size: clamp(1.7rem, 7vw, 2.2rem);
    overflow-wrap: anywhere;
  }

  .hero-role {
    font-size: 16px;
  }

  .eyebrow-row {
    align-items: flex-start;
    gap: 6px;
  }

  .hero-eyebrow,
  .hero-live-pill {
    font-size: 10px;
  }

  .hero-bio {
    grid-area: bio;
  }

  .hero-cta-row {
    grid-area: actions;
  }

  .hero-metrics-inline {
    grid-area: metrics;
  }

  .hero-portrait-col {
    align-self: stretch;
  }

  .hero-lanyard {
    top: -52px;
    height: clamp(420px, 120vw, 520px);
    min-height: 0;
  }

  .hero-metrics-inline {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
    width: 100%;
    padding: 12px 14px;
  }

  .h-metric-sep {
    display: none;
  }

  .hero-cta-row .hero-cta-btn {
    padding: 12px 20px;
    font-size: 14px;
  }

  .tech-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .section-shell,
  .section-shell-narrow,
  .section-shell-tight {
    padding: 0 18px;
  }
}

@media (prefers-reduced-motion: reduce) {
  .scroll-reveal,
  .scroll-reveal.from-left,
  .scroll-reveal.from-right {
    opacity: 1 !important;
    transform: none !important;
    transition: none !important;
  }

  .skill-bar-fill {
    transition: none !important;
  }
}

/* Keep every portfolio section within the Ocean Blue palette. */
.portfolio-home {
  background: #061827;
  color: #cbf0f8;
}

.band-dark {
  background: #061827;
}

.hero-band {
  background:
    radial-gradient(ellipse at 78% 32%, rgba(72, 203, 228, 0.12), transparent 34%),
    linear-gradient(145deg, #03045e 0%, #061827 62%, #082b40 100%);
}

.scroll-progress-track {
  background: rgba(3, 4, 94, 0.42);
}

.scroll-progress-fill {
  background: linear-gradient(90deg, #03045e 0%, #0277b6 48%, #48cbe4 78%, #cbf0f8 100%);
}

.band-light {
  background: #0a2334;
  color: #e5f7fc;
}

.band-dark,
.band-light {
  border-top: 1px solid rgba(72, 203, 228, 0.18);
}

.hero-band {
  border-top: 0;
}

.band-kicker-light,
.band-kicker-sky {
  color: #48cbe4;
}

.band-heading-dark,
.band-heading-light,
.case-title,
.recent-card-title {
  color: #e5f7fc;
}

.hero-eyebrow,
.hero-live-pill,
.hero-bio,
.h-metric span,
.nav-link,
.skill-card-cat,
.skill-card-foot {
  color: #a9cbd6;
}

.nav-link::after,
.skill-bar-fill {
  background: linear-gradient(90deg, #0277b6 0%, #48cbe4 72%, #cbf0f8 100%);
}

.band-sub-dark,
.band-sub-light,
.case-desc,
.recent-card-summary {
  color: #a9cbd6;
}

.case-tag.accent-sky,
.case-tag.accent-ocean,
.case-tag.accent-deep {
  background: rgba(2, 119, 182, 0.2);
  color: #cbf0f8;
}

.sky-chip {
  background: #102f43;
  border-color: #20485e;
  color: #9ce3ef;
}

.case-preview-card,
.recent-card {
  background: #0b2637;
  border-color: #20485e;
  box-shadow: 0 18px 40px -18px rgba(0, 0, 0, 0.6);
}

.preview-chrome {
  background: #102f43;
  border-color: #20485e;
}

.chrome-url,
.preview-views,
.mock-stat-lbl {
  color: #8bb5c3;
}

.preview-sky .preview-body,
.preview-ocean .preview-body,
.preview-deep .preview-body {
  background: linear-gradient(145deg, #0b2637 0%, #102f43 100%);
}

.preview-pill {
  background: #0277b6;
  color: #ffffff;
}

.mock-stat {
  background: #0b2637;
  border-color: #20485e;
}

.mock-stat-val {
  color: #e5f7fc;
}

.carousel-dot-btn {
  background: #27617a;
}

.carousel-dot-btn.active {
  background: #48cbe4;
}

.ocean-input {
  background: #081e2c;
  border-color: #27617a;
  color: #e5f7fc;
}

.ocean-input::placeholder {
  color: #7898a7;
}

.project-modal {
  background: #0b2637;
  color: #e5f7fc;
  border: 1px solid #27617a;
  box-shadow: 0 24px 60px rgba(0, 0, 0, 0.48);
}

.pm-client,
.pm-desc {
  color: #a9cbd6;
}

.portfolio-footer {
  background: #03045e;
  border-color: #20485e;
  color: #a9cbd6;
}
</style>
