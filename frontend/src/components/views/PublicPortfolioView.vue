<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { useDashboardState } from '@/composables/useDashboardState'
import AppIcon from '@/components/icons/AppIcon.vue'
import SocialBrandIcon, { type SocialBrandKey } from '@/components/icons/SocialBrandIcon.vue'
import ShapeGrid from '@/components/effects/ShapeGrid.vue'
import BlurText from '@/components/effects/BlurText.vue'
import TechText from '@/components/effects/TechText.vue'
import LanyardMount from '@/components/effects/LanyardMount.vue'
import LogoLoopMount from '@/components/effects/LogoLoopMount.vue'
import SpecularButton from '@/components/effects/SpecularButton.vue'
import PortfolioShowcaseSections from '@/components/portfolio/PortfolioShowcaseSections.vue'

const { profile, educationList, addContactMessage, notify } =
  useDashboardState()

// Scroll animation, progress bar, and scroll-spy state
const pageRootRef = ref<HTMLElement | null>(null)
const heroBandRef = ref<HTMLElement | null>(null)
const heroPortraitSlotRef = ref<HTMLElement | null>(null)
const scrollProgress = ref(0)
const isScrolled = ref(false)
const showBackToTop = ref(false)
const mobileMenuOpen = ref(false)
const isNarrowViewport = typeof window !== 'undefined' && window.innerWidth <= 960
const lanyardSize = ref(isNarrowViewport ? 0.28 : 0.5)
const lanyardAnchor = ref(isNarrowViewport ? 0.5 : 0.68)
const lanyardStrapLength = ref(isNarrowViewport ? 0.08 : 0.28)
const activeSection = ref<'home' | 'about' | 'tech-stack' | 'journey' | 'projects' | 'recognition' | 'contact'>('home')

const navItems: Array<{ id: typeof activeSection.value; label: string }> = [
  { id: 'home', label: 'Home' },
  { id: 'about', label: 'About Me' },
  { id: 'tech-stack', label: 'Tech Stack' },
  { id: 'journey', label: 'Journey' },
  { id: 'projects', label: 'Projects' },
  { id: 'recognition', label: 'Recognition' },
  { id: 'contact', label: 'Get in Touch' },
]
let observer: IntersectionObserver | null = null
let heroResizeObserver: ResizeObserver | null = null

// Contact form
const senderEmail = ref('')
const senderMobile = ref('')
const senderMessage = ref('')
const formSubmitted = ref(false)

const heroRoleParts = computed(() => {
  const raw = (profile.value.role_title || profile.value.headline || 'Backend Intern & Web Developer').trim()
  const ampIdx = raw.indexOf('&')
  if (ampIdx > 0) {
    return {
      primary: raw.slice(0, ampIdx).trim(),
      secondary: raw.slice(ampIdx).trim(),
    }
  }
  const dotIdx = raw.indexOf('·')
  if (dotIdx > 0) {
    return {
      primary: raw.slice(0, dotIdx).trim(),
      secondary: `& ${raw.slice(dotIdx + 1).trim()}`,
    }
  }
  return { primary: raw, secondary: '' }
})

const heroEducationValue = computed(() => {
  const edu = educationList.value[0]
  if (!edu) return 'Year 2, Management Information Systems (MIS) — SETEC Institute'
  const yearLabel = edu.degree.replace(/\s*Student$/i, '').trim()
  const field = edu.field_of_study?.trim() || 'Management Information Systems (MIS)'
  return `${yearLabel}, ${field} — ${edu.institution}`
})

const heroSocialLinks = computed(() => {
  const items: Array<{ label: string; icon: SocialBrandKey; href: string; external: boolean }> = []
  if (profile.value.github_url) {
    items.push({ label: 'GitHub', icon: 'github', href: profile.value.github_url, external: true })
  }
  if (profile.value.linkedin_url) {
    items.push({ label: 'LinkedIn', icon: 'linkedin', href: profile.value.linkedin_url, external: true })
  }
  if (profile.value.facebook_url) {
    items.push({ label: 'Facebook', icon: 'facebook', href: profile.value.facebook_url, external: true })
  }
  if (profile.value.email) {
    items.push({ label: 'Email', icon: 'gmail', href: `mailto:${profile.value.email}`, external: false })
  }
  if (profile.value.telegram_url) {
    items.push({ label: 'Telegram', icon: 'telegram', href: profile.value.telegram_url, external: true })
  }
  return items
})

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
    'about',
    'tech-stack',
    'journey',
    'projects',
    'recognition',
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
    if (mobileMenuOpen.value) mobileMenuOpen.value = false
  }
}

function updateLanyardLayout(): void {
  const band = heroBandRef.value
  const slot = heroPortraitSlotRef.value
  if (!band || !slot) {
    const stacked = window.innerWidth <= 960
    lanyardSize.value = stacked ? 0.28 : 0.5
    lanyardAnchor.value = stacked ? 0.5 : 0.68
    lanyardStrapLength.value = stacked ? 0.08 : 0.28
    return
  }

  const bandRect = band.getBoundingClientRect()
  const slotRect = slot.getBoundingClientRect()
  const bandWidth = Math.max(1, bandRect.width)
  const bandHeight = Math.max(1, bandRect.height)

  const centerX = (slotRect.left + slotRect.width / 2 - bandRect.left) / bandWidth
  lanyardAnchor.value = Math.min(0.85, Math.max(0.15, centerX))

  const isStacked = window.innerWidth <= 960
  const maxMobileCardHeight = Math.min(415, bandWidth * 0.76 * (2.25 / 1.6))
  const targetCardHeight = isStacked
    ? Math.min(maxMobileCardHeight, Math.max(310, slotRect.height * 0.9))
    : Math.min(410, Math.max(290, slotRect.height * 0.82))

  lanyardSize.value = Math.min(0.84, Math.max(0.18, targetCardHeight / bandHeight))

  const slotCenterY = slotRect.top - bandRect.top + slotRect.height / 2
  const desiredTopPx = Math.max(isStacked ? 84 : 88, slotCenterY - targetCardHeight / 2)
  const topFraction = desiredTopPx / bandHeight
  lanyardStrapLength.value = Math.min(1, Math.max(0, (topFraction - 0.08) / 0.36))
}

function handleResizeLayout(): void {
  updateLanyardLayout()
}

onMounted(() => {
  window.scrollTo(0, 0)
  handleResizeLayout()
  updateScrollTelemetry()
  window.addEventListener('scroll', updateScrollTelemetry, { passive: true })
  window.addEventListener('keydown', onKeydown)
  window.addEventListener('resize', handleResizeLayout)

  if (typeof ResizeObserver !== 'undefined') {
    heroResizeObserver = new ResizeObserver(handleResizeLayout)
    if (heroBandRef.value) heroResizeObserver.observe(heroBandRef.value)
    if (heroPortraitSlotRef.value) heroResizeObserver.observe(heroPortraitSlotRef.value)
  }

  const targets = pageRootRef.value?.querySelectorAll('[data-reveal]') ?? []
  const reduceMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches

  if (reduceMotion || typeof IntersectionObserver === 'undefined') {
    targets.forEach((el) => el.classList.add('is-visible'))
    return
  }

  observer = new IntersectionObserver(
    (entries) => {
      for (const entry of entries) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible')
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
  window.removeEventListener('resize', handleResizeLayout)
  heroResizeObserver?.disconnect()
  heroResizeObserver = null
  observer?.disconnect()
  observer = null
})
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
    <section id="home" ref="heroBandRef" class="band-dark hero-band">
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
                <span class="hero-live-pill hero-anim" style="--d: 0.05s">
                  <span class="live-dot" />
                  <span>Open to new projects</span>
                </span>

                <span class="hero-eyebrow hero-anim" style="--d: 0.18s">Hello, I'm</span>

                <div class="hero-name-stage hero-anim hero-anim-fade" style="--d: 0.28s">
                  <h1 class="sr-only">{{ profile.full_name }}</h1>
                  <TechText
                    :text="profile.full_name"
                    font-family="'Space Grotesk', system-ui, sans-serif"
                    :font-weight="600"
                    :font-size="60"
                    :letter-spacing="-0.03"
                    align="left"
                    color="#ffffff"
                    accent-color="#48cbe4"
                    reveal="area"
                    :dash-length="4"
                    :dash-gap="2"
                    :specks="0"
                    intro="type"
                    :intro-duration="1.4"
                    click-kick
                    :guides="false"
                    :reach="240"
                    :softness="0.85"
                    line-style="solid"
                    :stroke-width="1"
                    :labels="false"
                  />
                </div>

                <p class="hero-role hero-anim" style="--d: 0.55s">
                  <span class="hero-role-primary">{{ heroRoleParts.primary }}</span>
                  <span v-if="heroRoleParts.secondary" class="hero-role-secondary">
                    {{ ' ' + heroRoleParts.secondary }}
                  </span>
                </p>

                <p class="hero-edu-line hero-anim" style="--d: 0.68s">
                  <AppIcon name="graduation" :size="16" class="hero-edu-icon" />
                  <span>{{ heroEducationValue }}</span>
                </p>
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

              <div class="hero-cta-row hero-anim" style="--d: 0.9s">
                <SpecularButton
                  size="lg"
                  :radius="14"
                  tint="#0277b6"
                  :tint-opacity="0.58"
                  :blur="12"
                  text-color="#ffffff"
                  line-color="#cbf0f8"
                  base-color="#48cbe4"
                  :intensity="1.15"
                  :idle-intensity="0.52"
                  :shine-size="14"
                  :shine-fade="38"
                  :thickness="1.35"
                  :glow="1.15"
                  :proximity="250"
                  class="hero-cta-btn"
                  @click="scrollToSection('projects')"
                >
                  <span>View my projects</span>
                  <AppIcon name="chevron-right" :size="15" />
                </SpecularButton>

                <SpecularButton
                  size="lg"
                  :radius="14"
                  tint="#102f43"
                  :tint-opacity="0.52"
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
                  <span>Get in touch</span>
                </SpecularButton>
              </div>

              <div v-if="heroSocialLinks.length" class="hero-social-pills" aria-label="Direct social and contact links">
                <a
                  v-for="(item, sIdx) in heroSocialLinks"
                  :key="item.label"
                  :href="item.href"
                  :target="item.external ? '_blank' : undefined"
                  :rel="item.external ? 'noopener noreferrer' : undefined"
                  class="hero-social-pill hero-anim hero-anim-pop"
                  :style="{ '--d': `${1.05 + sIdx * 0.08}s` }"
                >
                  <SocialBrandIcon :name="item.icon" :size="15" />
                  <span>{{ item.label }}</span>
                </a>
              </div>
            </div>

            <div ref="heroPortraitSlotRef" class="hero-portrait-col scroll-reveal delay-1 is-visible" aria-hidden="true" />
          </div>

          <!-- React Bits LogoLoop Tech Strip -->
          <div class="tech-strip hero-anim" style="--d: 1.4s">
            <LogoLoopMount
              :speed="52"
              direction="left"
              :logo-height="14"
              :gap="12"
              :pause-on-hover="false"
              :fade-out="true"
              :fade-out-width="0.22"
              :scale-on-hover="false"
              :scroll-boost="0.25"
              :draggable="true"
              labels="none"
              aria-label="Technologies I work with"
            />
          </div>
        </div>
      </div>

      <!-- Full-Section Interactive Lanyard Stage (free movement across entire hero section) -->
      <div class="hero-lanyard-stage">
        <LanyardMount
          :front-image="profile.avatar_url || undefined"
          :back-image="profile.avatar_url || undefined"
          :label="`${profile.full_name} profile badge`"
          image-fit="cover"
          card-color="#ffffff"
          finish="matte"
          :size="lanyardSize"
          :anchor="lanyardAnchor"
          strap-color="#0277b6"
          :strap-length="lanyardStrapLength"
          :breeze="0.42"
          metal="silver"
          pass-through
          scroll-reactive
        />
      </div>
    </section>

    <main>
      <PortfolioShowcaseSections />

      <!-- BAND 7: GET IN TOUCH (#061827 Deep Ocean Surface) -->
      <section id="contact" class="band-dark">
        <div class="section-shell-tight">
          <div class="section-head-center scroll-reveal" data-reveal>
            <span class="band-kicker-sky">CONTACT</span>
            <h2 class="band-heading-light">Get in Touch</h2>
            <p class="band-sub-light">
              Have a question about one of my projects, or an idea for something we could build together? I’d be happy to hear from you.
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
        <span class="footer-copy">© {{ new Date().getFullYear() }} {{ profile.full_name }} · Web Development Student · Backend Intern at ETEC Center</span>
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
  padding: 58px 0;
  overflow: hidden;
}

.hero-band {
  padding: 76px 0 0;
}

.band-light {
  background: #eaf5fe;
  color: #0f2942;
  padding: 58px 0;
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
  will-change: transform, opacity;
}

.glow-left {
  width: 380px;
  height: 380px;
  top: 60px;
  left: -120px;
  background: #0ea5e9;
  animation: heroOrbDriftA 16s ease-in-out infinite alternate;
}

.glow-right {
  width: 420px;
  height: 420px;
  top: 120px;
  right: -120px;
  background: #38bdf8;
  animation: heroOrbDriftB 19s ease-in-out infinite alternate;
}

/* HOME HERO ANIMATIONS */
.hero-anim {
  animation: heroRise 0.85s cubic-bezier(0.22, 1, 0.36, 1) both;
  animation-delay: var(--d, 0s);
}

.hero-anim-fade {
  animation-name: heroFade;
}

.hero-anim-pop {
  animation-name: heroPop;
  animation-duration: 0.6s;
}

@keyframes heroRise {
  from {
    opacity: 0;
    transform: translate3d(0, 22px, 0);
    filter: blur(6px);
  }
  to {
    opacity: 1;
    transform: none;
    filter: none;
  }
}

@keyframes heroFade {
  from {
    opacity: 0;
  }
  to {
    opacity: 1;
  }
}

@keyframes heroPop {
  from {
    opacity: 0;
    transform: translate3d(0, 14px, 0) scale(0.9);
  }
  to {
    opacity: 1;
    transform: none;
  }
}

@keyframes heroOrbDriftA {
  0% {
    transform: translate3d(0, 0, 0) scale(1);
    opacity: 0.3;
  }
  50% {
    transform: translate3d(90px, 50px, 0) scale(1.12);
    opacity: 0.42;
  }
  100% {
    transform: translate3d(30px, 120px, 0) scale(0.95);
    opacity: 0.32;
  }
}

@keyframes heroOrbDriftB {
  0% {
    transform: translate3d(0, 0, 0) scale(1);
    opacity: 0.34;
  }
  50% {
    transform: translate3d(-110px, -40px, 0) scale(1.1);
    opacity: 0.44;
  }
  100% {
    transform: translate3d(-40px, 70px, 0) scale(0.92);
    opacity: 0.3;
  }
}

@keyframes heroLivePing {
  0% {
    transform: scale(1);
    opacity: 0.75;
  }
  80%,
  100% {
    transform: scale(2.8);
    opacity: 0;
  }
}

@keyframes heroRoleShimmer {
  0% {
    background-position: 200% 50%;
  }
  100% {
    background-position: -200% 50%;
  }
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
.footer-actions .icon-spec-btn {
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

/* HERO SECTION */
.hero-content {
  padding: 46px 0 36px;
  display: flex;
  flex-direction: column;
  gap: 38px;
}

.hero-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.25fr) minmax(260px, 0.9fr);
  grid-template-areas: "copy portrait";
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
  gap: 10px;
}

.hero-live-pill {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 6px 14px;
  margin-bottom: 4px;
  border-radius: 999px;
  background: rgba(16, 47, 67, 0.62);
  border: 1px solid rgba(156, 227, 239, 0.2);
  font-family: var(--font-display);
  font-size: 12.5px;
  font-weight: 500;
  color: #cbd5e1;
}

.hero-eyebrow {
  font-family: var(--font-display);
  font-size: clamp(1.1rem, 2vw, 1.35rem);
  font-weight: 500;
  letter-spacing: -0.01em;
  color: #9bbcd0;
}

.live-dot {
  position: relative;
  width: 7px;
  height: 7px;
  border-radius: 999px;
  background: #34d399;
  box-shadow: 0 0 10px #34d399;
}

.live-dot::after {
  content: '';
  position: absolute;
  inset: 0;
  border-radius: inherit;
  background: #34d399;
  animation: heroLivePing 2s cubic-bezier(0, 0, 0.2, 1) infinite;
}

.sr-only {
  position: absolute;
  width: 1px;
  height: 1px;
  padding: 0;
  margin: -1px;
  overflow: hidden;
  clip: rect(0, 0, 0, 0);
  white-space: nowrap;
  border: 0;
}

.hero-name-stage {
  position: relative;
  z-index: 2;
  width: calc(100% + 14px);
  height: 118px;
  margin: -26px 0 -24px -14px;
}

.hero-display {
  font-size: clamp(2.65rem, 5.2vw, 3.75rem);
  font-weight: 700;
  line-height: 1.05;
  letter-spacing: -0.03em;
  color: #7dd3fc;
  background: linear-gradient(125deg, #a5f3fc 0%, #48cbe4 45%, #818cf8 100%);
  -webkit-background-clip: text;
  background-clip: text;
  -webkit-text-fill-color: transparent;
}

.hero-role {
  font-size: clamp(1.15rem, 2.2vw, 1.45rem);
  line-height: 1.3;
  font-weight: 700;
  color: #ffffff;
}

.hero-role-secondary {
  font-weight: 500;
  color: #a9cbd6;
}

.hero-role-primary {
  background: linear-gradient(
    100deg,
    #ffffff 0%,
    #ffffff 40%,
    #9ce3ef 50%,
    #ffffff 60%,
    #ffffff 100%
  );
  background-size: 200% 100%;
  -webkit-background-clip: text;
  background-clip: text;
  -webkit-text-fill-color: transparent;
  animation: heroRoleShimmer 5s linear 1.6s infinite;
}

.hero-edu-line {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  margin-top: 2px;
  font-family: var(--font-display);
  font-size: 14px;
  font-weight: 500;
  color: #93c5fd;
}

.hero-edu-icon {
  color: #7dd3fc;
  flex-shrink: 0;
}

.hero-bio {
  font-family: var(--font-display);
  font-size: 15.5px;
  line-height: 1.65;
  color: #b4d2df;
  max-width: 50ch;
}

.hero-cta-row {
  display: flex;
  align-items: center;
  gap: 12px;
  flex-wrap: wrap;
  margin-top: 6px;
}

.hero-social-pills {
  margin-top: 8px;
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
}

.hero-social-pill {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 8px 14px;
  border-radius: 999px;
  background: rgba(16, 47, 67, 0.54);
  border: 1px solid rgba(156, 227, 239, 0.16);
  color: #cde6f0;
  font-family: var(--font-display);
  font-size: 13px;
  font-weight: 500;
  outline: none;
  transition: transform 160ms ease, border-color 160ms ease, background-color 160ms ease, box-shadow 160ms ease, color 160ms ease;
}

.hero-social-pill:hover {
  transform: translateY(-1px);
  border-color: #48cbe4;
  background: rgba(2, 119, 182, 0.34);
  color: #ffffff;
}

.hero-social-pill:focus-visible {
  border-color: #48cbe4;
  box-shadow: 0 0 0 2px rgba(72, 203, 228, 0.45);
  color: #ffffff;
}

/* Hero Lanyard Portrait Slot & Full-Section Stage */
.hero-portrait-col {
  grid-area: portrait;
  display: flex;
  justify-content: center;
  align-items: center;
  min-width: 0;
  min-height: 460px;
  pointer-events: none;
}

.hero-lanyard-stage {
  position: absolute;
  inset: 0;
  z-index: 4;
  pointer-events: none;
  animation: heroFade 1.1s ease-out 0.35s both;
}

.hero-lanyard-stage :deep(.lanyard-mount),
.hero-lanyard-stage :deep(canvas) {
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

/* Minimal LogoLoop Tech Pill Strip */
.tech-strip {
  display: flex;
  flex-direction: column;
  min-width: 0;
  width: 100%;
  max-width: 960px;
  margin: 0 auto;
}

/* SECTION HEADERS */
.section-head-center {
  text-align: center;
  max-width: 640px;
  margin: 0 auto 36px;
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
  .hero-grid {
    grid-template-columns: 1fr;
    grid-template-areas:
      "portrait"
      "copy";
    gap: 32px;
  }

  .hero-portrait-col {
    min-height: 430px;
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
    padding: 72px 0 0;
  }

  .hero-content {
    padding: 18px 0 24px;
    gap: 24px;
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
      "socials";
    align-items: center;
    gap: 18px;
  }

  .hero-copy {
    display: contents;
  }

  .hero-identity {
    grid-area: identity;
    gap: 8px;
  }

  .hero-display {
    font-size: clamp(2rem, 8.5vw, 2.5rem);
    overflow-wrap: anywhere;
  }

  .hero-name-stage {
    height: 94px;
    margin: -18px 0 -16px -14px;
  }

  .hero-role {
    font-size: 17px;
  }

  .hero-eyebrow {
    font-size: 16px;
  }

  .hero-live-pill {
    font-size: 11.5px;
  }

  .hero-edu-line {
    font-size: 13px;
  }

  .hero-bio {
    grid-area: bio;
    font-size: 14.5px;
  }

  .hero-cta-row {
    grid-area: actions;
  }

  .hero-social-pills {
    grid-area: socials;
    gap: 8px;
  }

  .hero-portrait-col {
    align-self: stretch;
    min-height: clamp(390px, 108vw, 450px);
  }

  .hero-cta-row .hero-cta-btn {
    padding: 12px 20px;
    font-size: 14px;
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

  .hero-anim,
  .ambient-glow,
  .live-dot::after,
  .hero-role-primary,
  .hero-lanyard-stage {
    animation: none !important;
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
.band-heading-light {
  color: #e5f7fc;
}

.nav-link {
  color: #a9cbd6;
}

.nav-link::after {
  background: linear-gradient(90deg, #0277b6 0%, #48cbe4 72%, #cbf0f8 100%);
}

.band-sub-dark,
.band-sub-light {
  color: #a9cbd6;
}

.ocean-input {
  background: #081e2c;
  border-color: #27617a;
  color: #e5f7fc;
}

.ocean-input::placeholder {
  color: #7898a7;
}

.portfolio-footer {
  background: #03045e;
  border-color: #20485e;
  color: #a9cbd6;
}
</style>
