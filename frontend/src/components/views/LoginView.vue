<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useDashboardState } from '@/composables/useDashboardState'
import AppIcon from '@/components/icons/AppIcon.vue'
import ShapeGrid from '@/components/effects/ShapeGrid.vue'
import MagicBentoStage from '@/components/effects/MagicBentoStage.vue'
import MagicBentoCard from '@/components/effects/MagicBentoCard.vue'
import SpecularButton from '@/components/effects/SpecularButton.vue'
import HalftoneReveal from '@/components/effects/HalftoneReveal.vue'
import TechText from '@/components/effects/TechText.vue'
import defaultAvatar from '@/assets/profile-avatar.jpg'

const {
  isDark,
  backendConnected,
  backendLatencyMs,
  profile,
  checkBackendHealth,
  login,
  setNav,
  toggleTheme,
} = useDashboardState()

onMounted(() => {
  void checkBackendHealth()
})

const email = ref('')
const password = ref('')
const rememberMe = ref(true)
const showPassword = ref(false)
const isSubmitting = ref(false)
const shakeForm = ref(false)
const formError = ref('')
const fieldErrors = ref<{
  email?: string
  password?: string
}>({})

function clearErrors(): void {
  formError.value = ''
  shakeForm.value = false
}

function triggerShake(): void {
  shakeForm.value = false
  requestAnimationFrame(() => {
    shakeForm.value = true
  })
}

function validateLoginForm(): boolean {
  const nextErrors: typeof fieldErrors.value = {}
  const trimmedEmail = email.value.trim()

  if (!trimmedEmail) {
    nextErrors.email = 'Workspace email is required.'
  } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(trimmedEmail)) {
    nextErrors.email = 'Enter a valid email address.'
  }

  if (!password.value) {
    nextErrors.password = 'Passphrase is required.'
  } else if (password.value.length < 6) {
    nextErrors.password = 'Passphrase must be at least 6 characters.'
  }

  fieldErrors.value = nextErrors
  return Object.keys(nextErrors).length === 0
}

function useOwnerEmailShortcut(): void {
  clearErrors()
  fieldErrors.value = {}
  email.value = 'tongkhaiphort@gmail.com'
}

async function handleSubmit(): Promise<void> {
  if (isSubmitting.value) return
  clearErrors()

  if (!validateLoginForm()) {
    triggerShake()
    return
  }

  isSubmitting.value = true
  try {
    const result = await login({
      email: email.value,
      password: password.value,
      remember: rememberMe.value,
    })

    if (!result.ok) {
      formError.value = result.error || 'Authentication failed. Check your credentials.'
      triggerShake()
    }
  } finally {
    isSubmitting.value = false
  }
}
</script>

<template>
  <div class="login-page" :class="{ 'is-light': !isDark }">
    <!-- Atmospheric Geometric Background -->
    <div class="login-backdrop" aria-hidden="true">
      <ShapeGrid
        shape="square"
        direction="diagonal"
        :speed="0.32"
        :cell-size="44"
        :line-width="1"
        :line-color="isDark ? 'rgba(72, 203, 228, 0.11)' : 'rgba(2, 119, 182, 0.09)'"
        :hover-color="isDark ? '#48cbe4' : '#0284c7'"
        :hover-fill-color="isDark ? '#38bdf8' : '#0284c7'"
        :fill-opacity="isDark ? 0.14 : 0.1"
        :glow="0.35"
        :opacity="isDark ? 0.85 : 0.72"
      />
      <div class="backdrop-vignette" />
      <div class="aurora-orb orb-top" />
      <div class="aurora-orb orb-bottom" />
    </div>

    <!-- Floating Top Utility Bar -->
    <header class="login-topbar">
      <div class="topbar-inner">
        <button type="button" class="brand-pill" @click="setNav('public-portfolio')">
          <span class="brand-pill-icon">
            <AppIcon name="brand" :size="15" />
          </span>
          <span class="brand-pill-text">NovaPortfolio</span>
          <span class="brand-pill-sep">·</span>
          <span class="brand-pill-sub mono">ADMIN GATE</span>
        </button>

        <div class="topbar-actions">
          <button
            type="button"
            class="util-btn"
            @click="setNav('public-portfolio')"
          >
            <AppIcon name="external-link" :size="13" />
            <span>Public Portfolio</span>
          </button>

          <button
            type="button"
            class="util-btn util-icon-btn"
            :title="isDark ? 'Switch to light mode' : 'Switch to dark mode'"
            :aria-label="isDark ? 'Switch to light mode' : 'Switch to dark mode'"
            @click="toggleTheme"
          >
            <AppIcon :name="isDark ? 'sun' : 'moon'" :size="15" />
          </button>
        </div>
      </div>
    </header>

    <!-- Main MagicBento Auth Stage -->
    <main class="login-main">
      <MagicBentoStage
        :theme="isDark ? 'dark' : 'light'"
        :glow-color="isDark ? '#38bdf8' : '#0284c7'"
        :spotlight-radius="360"
        :scroll-light-radius="500"
        :enable-scroll-light="true"
        :enable-border-glow="true"
        :enable-spotlight="true"
        :click-effect="true"
        class="login-stage"
      >
        <div class="auth-bento-grid">
          <!-- Left HalftoneReveal Portrait Panel -->
          <MagicBentoCard
            tag="aside"
            :radius="22"
            :spotlight="false"
            :enable-stars="false"
            :glow-color="isDark ? '#48cbe4' : '#0284c7'"
            class="showcase-card"
          >
            <HalftoneReveal
              :src="profile.avatar_url || defaultAvatar"
              fit="cover"
              mode="mono"
              shape="dot"
              :cell-size="6"
              :angle="45"
              :dot-scale="0.96"
              :ink-color="isDark ? '#0b2239' : '#0c2338'"
              :paper-color="isDark ? '#e8f1f8' : '#f3f5f8'"
              :contrast="1.15"
              :brightness="0.03"
              :reveal-radius="160"
              :softness="0.6"
              :linger="1.2"
              :auto-key="false"
              click-burst
              intro
              class-name="showcase-halftone"
            />
          </MagicBentoCard>

          <!-- Right Sign-In Form Panel -->
          <MagicBentoCard
            tag="section"
            :radius="22"
            :enable-stars="isDark"
            :glow-color="isDark ? '#38bdf8' : '#0277b6'"
            class="auth-card"
            :class="{ 'is-shaking': shakeForm }"
          >
            <div class="auth-inner">
              <div class="auth-header">
                <span class="auth-eyebrow">AUTHENTICATION</span>
                <h1 class="sr-only">{{ profile.full_name }}</h1>
                <div class="auth-title-stage">
                  <TechText
                    :text="profile.full_name"
                    :font-weight="600"
                    :font-size="46"
                    :letter-spacing="-0.04"
                    align="left"
                    :color="isDark ? '#f1f5f9' : '#0b2239'"
                    :accent-color="isDark ? '#48cbe4' : '#0284c7'"
                    reveal="letter"
                    :dash-length="4"
                    :dash-gap="2"
                    :specks="15"
                    intro="none"
                    :intro-duration="2"
                    click-kick
                    :guides="false"
                  />
                </div>
                <p class="auth-subtitle">
                  Enter your owner credentials to access admin studio controls.
                </p>
              </div>

              <form class="auth-form" novalidate @submit.prevent="handleSubmit">
                <!-- Email Input -->
                <div class="field-group" :class="{ 'has-error': Boolean(fieldErrors.email) }">
                  <div class="label-row">
                    <label class="field-label" for="login-email">Workspace Email</label>
                    <button
                      type="button"
                      class="hint-trigger"
                      @click="useOwnerEmailShortcut"
                    >
                      Use owner email
                    </button>
                  </div>
                  <div class="input-shell">
                    <span class="input-icon">
                      <AppIcon name="mail" :size="15" />
                    </span>
                    <input
                      id="login-email"
                      v-model="email"
                      type="email"
                      autocomplete="email"
                      placeholder="tongkhaiphort@gmail.com"
                      :aria-invalid="Boolean(fieldErrors.email)"
                      @input="fieldErrors.email = undefined; clearErrors()"
                    />
                  </div>
                  <p v-if="fieldErrors.email" class="field-error">{{ fieldErrors.email }}</p>
                </div>

                <!-- Password Input -->
                <div
                  class="field-group"
                  :class="{ 'has-error': Boolean(fieldErrors.password) }"
                >
                  <div class="label-row">
                    <label class="field-label" for="login-password">Passphrase</label>
                  </div>
                  <div class="input-shell">
                    <span class="input-icon">
                      <AppIcon name="key" :size="15" />
                    </span>
                    <input
                      id="login-password"
                      v-model="password"
                      :type="showPassword ? 'text' : 'password'"
                      autocomplete="current-password"
                      placeholder="Enter owner passphrase"
                      :aria-invalid="Boolean(fieldErrors.password)"
                      @input="fieldErrors.password = undefined; clearErrors()"
                    />
                    <button
                      type="button"
                      class="eye-toggle"
                      :aria-label="showPassword ? 'Hide passphrase' : 'Show passphrase'"
                      :title="showPassword ? 'Hide passphrase' : 'Show passphrase'"
                      @click="showPassword = !showPassword"
                    >
                      <svg v-if="showPassword" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94" />
                        <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19" />
                        <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24" />
                        <line x1="1" y1="1" x2="23" y2="23" />
                      </svg>
                      <AppIcon v-else name="eye" :size="15" />
                    </button>
                  </div>
                  <p v-if="fieldErrors.password" class="field-error">{{ fieldErrors.password }}</p>
                </div>

                <!-- Options Row -->
                <div class="options-row">
                  <label class="remember-check">
                    <input v-model="rememberMe" type="checkbox" />
                    <span class="check-box" aria-hidden="true">
                      <AppIcon v-if="rememberMe" name="check" :size="11" :stroke-width="2.7" />
                    </span>
                    <span>Keep session signed in</span>
                  </label>

                  <span class="session-badge" :class="{ 'is-online': backendConnected }">
                    <span class="status-dot" :class="{ online: backendConnected }" />
                    <span>
                      {{
                        backendConnected
                          ? `Laravel Sanctum · ${backendLatencyMs ?? 12}ms`
                          : 'Laravel API offline'
                      }}
                    </span>
                  </span>
                </div>

                <!-- Feedback Banner -->
                <Transition name="hint-fold">
                  <div v-if="formError" class="form-error-banner" role="alert">
                    <AppIcon name="alert-triangle" :size="15" />
                    <span>{{ formError }}</span>
                  </div>
                </Transition>

                <!-- Primary Specular CTA -->
                <SpecularButton
                  type="submit"
                  size="md"
                  :radius="14"
                  :disabled="isSubmitting"
                  :tint="isDark ? '#0284c7' : '#0277b6'"
                  :tint-opacity="isDark ? 0.42 : 0.92"
                  :blur="8"
                  text-color="#ffffff"
                  :line-color="isDark ? '#7dd3fc' : '#e0f2fe'"
                  :base-color="isDark ? '#1e5b7c' : '#0369a1'"
                  :intensity="1.05"
                  :idle-intensity="0.4"
                  :glow="1"
                  follow-mouse
                  class-name="login-submit-btn"
                >
                  <span v-if="isSubmitting" class="btn-spinner" aria-hidden="true" />
                  <AppIcon v-else name="sparkles" :size="15" />
                  <span>
                    {{ isSubmitting ? 'Processing...' : 'Unlock Admin Workspace' }}
                  </span>
                </SpecularButton>

                <div class="auth-divider">
                  <span>QUICK ACTIONS</span>
                </div>

                <div class="auth-alt-actions">
                  <button type="button" class="alt-action-btn" @click="setNav('public-portfolio')">
                    <AppIcon name="globe" :size="14" />
                    <span>View Public Portfolio</span>
                  </button>
                </div>
              </form>
            </div>
          </MagicBentoCard>
        </div>
      </MagicBentoStage>
    </main>
  </div>
</template>

<style scoped>
.login-page {
  --login-bg: #04131f;
  --login-panel-sub: rgba(16, 47, 67, 0.65);
  --login-border: rgba(72, 203, 228, 0.2);
  --login-input-bg: rgba(7, 29, 44, 0.72);
  --login-input-hover: rgba(11, 38, 55, 0.9);
  --bg-sky-atmosphere: linear-gradient(180deg, #0b2b40 0%, #071d2c 45%, #04131f 100%);
  --bg-surface: #0b2637;
  --surface-glass: rgba(8, 35, 52, 0.82);
  --border-color: #20485e;
  --border-subtle: #16384b;
  --text-primary: #e5f7fc;
  --text-secondary: #bbdce6;
  --text-muted: #8bb5c3;
  --text-subtle: #658d9d;
  --accent-primary: #0277b6;
  --accent-primary-top: #48cbe4;
  --accent-soft: rgba(72, 203, 228, 0.16);
  --accent-soft-border: rgba(203, 240, 248, 0.32);
  --accent-text: #8de0ee;
  position: relative;
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  background: var(--bg-sky-atmosphere, var(--login-bg));
  color: var(--text-primary);
  overflow-x: hidden;
}

.login-page.is-light {
  --login-bg: #e8f7fb;
  --login-panel-sub: rgba(234, 247, 250, 0.8);
  --login-border: rgba(2, 119, 182, 0.16);
  --login-input-bg: rgba(255, 255, 255, 0.9);
  --login-input-hover: #ffffff;
  --bg-sky-atmosphere: linear-gradient(180deg, #cbf0f8 0%, #e0f5fa 240px, #edf9fc 600px, #f5fbfd 100%);
  --bg-surface: #ffffff;
  --surface-glass: rgba(255, 255, 255, 0.68);
  --border-color: #c5e8ef;
  --border-subtle: #e1f1f5;
  --text-primary: #08283b;
  --text-secondary: #31596b;
  --text-muted: #557789;
  --text-subtle: #7898a7;
  --accent-primary: #0277b6;
  --accent-primary-top: #48cbe4;
  --accent-soft: #cbf0f8;
  --accent-soft-border: #9cdeeb;
  --accent-text: #035d8c;
}

.login-backdrop {
  position: fixed;
  inset: 0;
  z-index: 0;
  pointer-events: auto;
}

.backdrop-vignette {
  position: absolute;
  inset: 0;
  pointer-events: none;
  background: radial-gradient(
    ellipse 85% 75% at 50% 48%,
    transparent 20%,
    rgba(4, 19, 31, 0.55) 100%
  );
}

.login-page.is-light .backdrop-vignette {
  background: radial-gradient(
    ellipse 85% 75% at 50% 48%,
    transparent 25%,
    rgba(203, 240, 248, 0.55) 100%
  );
}

.aurora-orb {
  position: absolute;
  border-radius: 999px;
  filter: blur(80px);
  pointer-events: none;
  opacity: 0.28;
}

.orb-top {
  width: 460px;
  height: 460px;
  top: -150px;
  right: 8%;
  background: radial-gradient(circle, #38bdf8 0%, transparent 70%);
}

.orb-bottom {
  width: 420px;
  height: 420px;
  bottom: -140px;
  left: 6%;
  background: radial-gradient(circle, #0284c7 0%, transparent 70%);
}

.login-topbar {
  position: relative;
  z-index: 10;
  padding: 18px 24px 0;
}

.topbar-inner {
  max-width: 1040px;
  margin: 0 auto;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.brand-pill {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 7px 13px 7px 9px;
  border-radius: 999px;
  border: 1px solid var(--border-color);
  background: var(--surface-glass);
  backdrop-filter: blur(12px);
  -webkit-backdrop-filter: blur(12px);
  color: var(--text-primary);
  font-size: 13px;
  font-weight: 600;
  transition: transform 160ms var(--ease-out), border-color 160ms ease;
}

.brand-pill:hover {
  transform: translateY(-1px);
  border-color: var(--accent-soft-border);
}

.brand-pill-icon {
  width: 24px;
  height: 24px;
  border-radius: 8px;
  display: grid;
  place-items: center;
  background: linear-gradient(135deg, var(--accent-primary-top) 0%, var(--accent-primary) 100%);
  color: #ffffff;
}

.brand-pill-sep {
  color: var(--text-subtle);
}

.brand-pill-sub {
  font-size: 10.5px;
  font-weight: 600;
  letter-spacing: 0.06em;
  color: var(--accent-text);
}

.topbar-actions {
  display: flex;
  align-items: center;
  gap: 8px;
}

.util-btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  height: 36px;
  padding: 0 13px;
  border-radius: 10px;
  border: 1px solid var(--border-color);
  background: var(--surface-glass);
  backdrop-filter: blur(12px);
  -webkit-backdrop-filter: blur(12px);
  color: var(--text-secondary);
  font-size: 12.5px;
  font-weight: 600;
  transition:
    transform 150ms var(--ease-out),
    border-color 150ms ease,
    color 150ms ease;
}

.util-btn:hover {
  transform: translateY(-1px);
  border-color: var(--accent-soft-border);
  color: var(--text-primary);
}

.util-icon-btn {
  width: 36px;
  padding: 0;
  justify-content: center;
}

.login-main {
  position: relative;
  z-index: 5;
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 28px 24px 40px;
}

.login-stage {
  width: 100%;
  max-width: 1040px;
}

.auth-bento-grid {
  display: grid;
  grid-template-columns: 0.94fr 1.06fr;
  gap: 18px;
  align-items: stretch;
}

/* Full Halftone Portrait Panel */
.showcase-card {
  min-height: 540px;
}

.showcase-card :deep(.mb-stage-card__body) {
  height: 100%;
  border-radius: inherit;
}

:deep(.showcase-halftone) {
  flex: 1;
  width: 100%;
  height: 100%;
  background: #e8f1f8;
  border-radius: inherit;
  cursor: crosshair;
}

.login-page.is-light :deep(.showcase-halftone) {
  background: #f3f5f8;
}

/* Auth Card Panel */
.auth-inner {
  flex: 1;
  display: flex;
  flex-direction: column;
  justify-content: center;
  padding: 36px 38px;
  gap: 24px;
}

.auth-card.is-shaking {
  animation: authShake 360ms cubic-bezier(0.36, 0.07, 0.19, 0.97) both;
}

@keyframes authShake {
  10%,
  90% {
    transform: translateX(-2px);
  }
  20%,
  80% {
    transform: translateX(4px);
  }
  30%,
  50%,
  70% {
    transform: translateX(-5px);
  }
  40%,
  60% {
    transform: translateX(5px);
  }
}

.auth-header {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.auth-eyebrow {
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.09em;
  color: var(--accent-text);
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

.auth-title-stage {
  position: relative;
  width: calc(100% + 28px);
  height: 82px;
  margin: -10px -14px -8px;
}

.auth-subtitle {
  margin: 0;
  font-size: 13.5px;
  color: var(--text-muted);
  line-height: 1.45;
}

.auth-form {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.field-group {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.label-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}

.field-label {
  font-size: 12.5px;
  font-weight: 600;
  color: var(--text-secondary);
}

.hint-trigger {
  border: none;
  background: transparent;
  padding: 0;
  font-size: 12px;
  font-weight: 600;
  color: var(--accent-text);
  cursor: pointer;
}

.hint-trigger:hover {
  text-decoration: underline;
}

.input-shell {
  position: relative;
  display: flex;
  align-items: center;
  height: 44px;
  border-radius: 12px;
  border: 1px solid var(--border-color);
  background: var(--login-input-bg);
  transition:
    border-color 160ms ease,
    background-color 160ms ease,
    box-shadow 160ms ease;
}

.input-shell:hover {
  background: var(--login-input-hover);
}

.input-shell:focus-within {
  border-color: var(--accent-primary-top);
  box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.16);
}

.field-group.has-error .input-shell {
  border-color: var(--danger-dot);
  box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.14);
}

.input-icon {
  padding-left: 13px;
  padding-right: 10px;
  display: inline-flex;
  align-items: center;
  color: var(--text-muted);
  pointer-events: none;
}

.input-shell input {
  flex: 1;
  min-width: 0;
  height: 100%;
  border: none;
  background: transparent;
  color: var(--text-primary);
  font-size: 13.5px;
  font-family: inherit;
  padding-right: 12px;
  outline: none;
}

.input-shell input::placeholder {
  color: var(--text-subtle);
}

.eye-toggle {
  height: 100%;
  padding: 0 13px;
  border: none;
  background: transparent;
  color: var(--text-muted);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: color 150ms ease;
}

.eye-toggle:hover {
  color: var(--text-primary);
}

.field-error {
  margin: 0;
  font-size: 12px;
  font-weight: 500;
  color: var(--danger-text);
}

.demo-hint-box {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 10px 12px;
  border-radius: 11px;
  border: 1px solid var(--accent-soft-border);
  background: var(--accent-soft);
}

.demo-hint-copy {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.demo-hint-title {
  font-size: 11.5px;
  font-weight: 700;
  color: var(--accent-text);
}

.demo-hint-creds {
  font-size: 11.5px;
  color: var(--text-primary);
  word-break: break-all;
}

.demo-fill-pill {
  flex-shrink: 0;
  padding: 6px 11px;
  border-radius: 8px;
  border: 1px solid var(--accent-soft-border);
  background: var(--bg-surface);
  color: var(--text-primary);
  font-size: 11.5px;
  font-weight: 600;
  cursor: pointer;
}

.demo-fill-pill:hover {
  border-color: var(--accent-primary);
}

.options-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  flex-wrap: wrap;
}

.remember-check {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-size: 12.5px;
  color: var(--text-secondary);
  cursor: pointer;
  user-select: none;
}

.remember-check input {
  position: absolute;
  opacity: 0;
  width: 0;
  height: 0;
}

.check-box {
  width: 17px;
  height: 17px;
  border-radius: 5px;
  border: 1px solid var(--border-color);
  background: var(--login-input-bg);
  display: grid;
  place-items: center;
  color: #ffffff;
  transition: background-color 140ms ease, border-color 140ms ease;
}

.remember-check input:checked + .check-box {
  background: var(--accent-primary);
  border-color: var(--accent-primary-top);
}

.remember-check input:focus-visible + .check-box {
  box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.2);
}

.session-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 11.5px;
  font-weight: 600;
  color: var(--text-muted);
}

.session-badge.is-online {
  color: var(--success-text, #10b981);
}

.status-dot {
  width: 7px;
  height: 7px;
  border-radius: 999px;
  background: var(--text-subtle);
}

.status-dot.online {
  background: #10b981;
  box-shadow: 0 0 8px rgba(16, 185, 129, 0.7);
}

.form-error-banner {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 12px;
  border-radius: 11px;
  border: 1px solid var(--danger-border);
  background: var(--danger-bg);
  color: var(--danger-text);
  font-size: 12.5px;
  font-weight: 600;
}

:deep(.login-submit-btn) {
  width: 100%;
  height: 46px;
  padding: 0 20px !important;
  font-size: 14px !important;
}

.btn-spinner {
  width: 14px;
  height: 14px;
  border-radius: 50%;
  border: 2px solid rgba(255, 255, 255, 0.3);
  border-top-color: #ffffff;
  animation: loginSpin 700ms linear infinite;
}

@keyframes loginSpin {
  to {
    transform: rotate(360deg);
  }
}

.auth-divider {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-top: 4px;
  color: var(--text-subtle);
  font-size: 10.5px;
  font-weight: 700;
  letter-spacing: 0.08em;
}

.auth-divider::before,
.auth-divider::after {
  content: '';
  flex: 1;
  height: 1px;
  background: var(--border-subtle);
}

.auth-alt-actions {
  display: grid;
  grid-template-columns: 1fr;
  gap: 10px;
}

.alt-action-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  height: 38px;
  padding: 0 12px;
  border-radius: 11px;
  border: 1px solid var(--border-color);
  background: var(--login-panel-sub);
  color: var(--text-secondary);
  font-size: 12.5px;
  font-weight: 600;
  cursor: pointer;
  transition: border-color 150ms ease, color 150ms ease, transform 150ms var(--ease-out);
}

.alt-action-btn:hover {
  transform: translateY(-1px);
  border-color: var(--accent-soft-border);
  color: var(--text-primary);
}

.hint-fold-enter-active,
.hint-fold-leave-active {
  transition: opacity 200ms ease, transform 200ms ease;
}

.hint-fold-enter-from,
.hint-fold-leave-to {
  opacity: 0;
  transform: translateY(-4px);
}

@media (max-width: 900px) {
  .auth-bento-grid {
    grid-template-columns: 1fr;
  }

  .showcase-card {
    min-height: 380px;
  }

  .auth-inner {
    padding: 26px 24px;
  }
}

@media (max-width: 520px) {
  .login-topbar {
    padding: 14px 14px 0;
  }

  .login-main {
    padding: 18px 14px 28px;
  }

  .auth-title-stage {
    height: 70px;
    margin: -8px -14px -6px;
  }

  .brand-pill-sep,
  .brand-pill-sub {
    display: none;
  }
}
</style>
