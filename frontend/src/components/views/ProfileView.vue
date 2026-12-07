<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useDashboardState } from '@/composables/useDashboardState'
import type { NavSectionId, Profile } from '@/types/dashboard'
import AppIcon from '@/components/icons/AppIcon.vue'
import { triggerPoEvent } from '@/composables/usePoPet'

const {
  profile,
  projects,
  skills,
  contacts,
  tasks,
  activityLogs,
  featuredProject,
  totalTasksCount,
  clearedTasksCount,
  pendingTodosCount,
  overdueCount,
  unreadMessagesCount,
  createModalMode,
  setNav,
  updateProfile,
  uploadProfileAvatar,
  removeProfileAvatar,
  notify,
} = useDashboardState()

const fileInputRef = ref<HTMLInputElement | null>(null)
const isDragOver = ref(false)
const isUploading = ref(false)
const isEditing = ref(false)
const summaryScope = ref<'month' | 'all'>('month')
const projectFilter = ref<'all' | 'completed' | 'in_progress'>('all')
const customAvatarUrl = ref('')
const nameError = ref('')
const emailError = ref('')

// Editable profile draft
const draft = ref({
  full_name: profile.value.full_name,
  role_title: profile.value.role_title,
  headline: profile.value.headline,
  phone: profile.value.phone ?? '',
  email: profile.value.email,
  location: profile.value.location,
  website_url: profile.value.website_url ?? '',
  github_url: profile.value.github_url ?? '',
  availability_status: profile.value.availability_status,
  bio: profile.value.bio,
})

function syncDraft(): void {
  draft.value = {
    full_name: profile.value.full_name,
    role_title: profile.value.role_title,
    headline: profile.value.headline,
    phone: profile.value.phone ?? '',
    email: profile.value.email,
    location: profile.value.location,
    website_url: profile.value.website_url ?? '',
    github_url: profile.value.github_url ?? '',
    availability_status: profile.value.availability_status,
    bio: profile.value.bio,
  }
  customAvatarUrl.value = profile.value.avatar_url?.startsWith('http') ? profile.value.avatar_url : ''
  nameError.value = ''
  emailError.value = ''
}

watch(
  () => profile.value,
  () => {
    if (!isEditing.value) syncDraft()
  },
  { deep: true },
)

function triggerPhotoUpload(): void {
  fileInputRef.value?.click()
}

async function processFile(file: File | undefined): Promise<void> {
  if (!file || isUploading.value) return
  isUploading.value = true
  try {
    await uploadProfileAvatar(file)
  } finally {
    isUploading.value = false
  }
}

async function onFileSelected(event: Event): Promise<void> {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  input.value = ''
  await processFile(file)
}

async function onFileDrop(event: DragEvent): Promise<void> {
  isDragOver.value = false
  const file = event.dataTransfer?.files?.[0]
  await processFile(file)
}

function applyAvatarUrl(): void {
  const url = customAvatarUrl.value.trim()
  if (!url) return
  if (!/^https?:\/\/.+/i.test(url) && !url.startsWith('data:image/')) {
    notify('Please enter a valid http(s) image URL')
    return
  }
  updateProfile({ avatar_url: url }, 'Profile image URL applied')
}

function toggleEditMode(): void {
  isEditing.value = !isEditing.value
  if (isEditing.value) syncDraft()
}

function saveProfileDraft(): void {
  const name = draft.value.full_name.trim()
  const email = draft.value.email.trim()
  nameError.value = name ? '' : 'Full name is required.'
  emailError.value = email && email.includes('@') ? '' : 'Enter a valid email address.'
  if (nameError.value || emailError.value) {
    triggerPoEvent('error')
    return
  }

  updateProfile(
    {
      full_name: name,
      role_title: draft.value.role_title.trim() || 'Full-Stack Developer',
      headline: draft.value.headline.trim(),
      phone: draft.value.phone.trim() || null,
      email,
      location: draft.value.location.trim(),
      website_url: draft.value.website_url.trim() || null,
      github_url: draft.value.github_url.trim() || null,
      availability_status: draft.value.availability_status as Profile['availability_status'],
      bio: draft.value.bio.trim(),
    },
    'Profile changes saved',
  )
  isEditing.value = false
}

function shareProfileLink(): void {
  const targetUrl = profile.value.website_url || 'https://novaportfolio.dev'
  if (typeof navigator !== 'undefined' && navigator.clipboard?.writeText) {
    navigator.clipboard.writeText(targetUrl).catch(() => {})
  }
  notify(`Copied ${targetUrl}`)
}

const availabilityText = computed(() => {
  const map: Record<Profile['availability_status'], string> = {
    open_to_work: 'Open to work',
    available: 'Available for advisory',
    busy: 'Focused on sprint',
    unavailable: 'Unavailable',
  }
  return map[profile.value.availability_status]
})

const filteredProjects = computed(() => {
  if (projectFilter.value === 'all') return projects.value
  return projects.value.filter((p) => p.status === projectFilter.value)
})

const summaryTiles = computed(() => {
  const factor = summaryScope.value === 'all' ? totalTasksCount.value : pendingTodosCount.value
  return [
    {
      id: 'tasks',
      title: summaryScope.value === 'all' ? 'All Sprint Tasks' : 'Open Sprint Tasks',
      updated: 'Updated Today',
      count: factor,
      tone: 'lime',
      targetNav: 'todos' as NavSectionId,
    },
    {
      id: 'skills',
      title: 'Core Stack Modules',
      updated: `${profile.value.years_of_experience} yrs exp`,
      count: skills.value.length,
      tone: 'mint',
      targetNav: 'skills' as NavSectionId,
    },
    {
      id: 'attention',
      title: 'Inbox & Urgent Queue',
      updated: `${unreadMessagesCount.value} unread msgs`,
      count: unreadMessagesCount.value + overdueCount.value,
      tone: 'rose',
      targetNav: 'messages' as NavSectionId,
    },
  ]
})

const feedEntries = computed(() => {
  const fromContacts = contacts.value.slice(0, 2).map((c, idx) => ({
    id: `c-${c.id}`,
    name: c.name,
    initials: c.name
      .split(' ')
      .map((part) => part[0] ?? '')
      .join('')
      .slice(0, 2)
      .toUpperCase(),
    subtitle: c.subject,
    time: c.received_label,
    tagLeft: c.company || 'Visitor',
    tagRight: c.status === 'unread' ? 'Unread' : 'Replied',
    icon: (idx === 0 ? 'mail' : 'user') as 'mail' | 'user',
    nav: 'messages' as NavSectionId,
  }))

  const fromLogs = activityLogs.value.slice(0, 2).map((log) => ({
    id: `a-${log.id}`,
    name: log.title,
    initials: profile.value.initials,
    subtitle: log.subtitle,
    time: log.created_label,
    tagLeft: log.log_name,
    tagRight: log.action,
    icon: 'check-circle' as const,
    nav: 'dashboard' as NavSectionId,
  }))

  return [...fromContacts, ...fromLogs].slice(0, 4)
})
</script>

<template>
  <div class="profile-page">
    <!-- Top Header Row matching reference layout -->
    <div class="profile-top-bar">
      <div class="title-side">
        <h1 class="page-title">My Profile</h1>
        <span class="status-pill">
          <span class="status-dot" />
          {{ availabilityText }}
        </span>
      </div>

      <div class="collab-cluster">
        <span class="collab-label">Collaborators <strong>(3)</strong></span>
        <div class="collab-avatars">
          <span class="collab-av main" :title="profile.full_name">
            <img v-if="profile.avatar_url" :src="profile.avatar_url" :alt="profile.full_name" class="av-img" />
            <span v-else>{{ profile.initials }}</span>
          </span>
          <span class="collab-av alt-1" title="Marcus Kim">MK</span>
          <span class="collab-av alt-2" title="Sofia Lindqvist">SL</span>
        </div>
        <button type="button" class="btn" @click="setNav('public-portfolio')">
          <AppIcon name="external-link" :size="13" />
          <span>Public Preview</span>
        </button>
      </div>
    </div>

    <div class="profile-grid">
      <!-- LEFT COLUMN: Hero Profile Card + My Summary + Projects -->
      <div class="left-column">
        <!-- 1. HERO PROFILE CARD -->
        <section class="card hero-profile-card">
          <input
            ref="fileInputRef"
            type="file"
            accept="image/*"
            class="sr-file-input"
            aria-label="Upload profile photo"
            @change="onFileSelected"
          />

          <div class="hero-main-row">
            <!-- Uploadable Portrait Frame -->
            <div class="portrait-column">
              <button
                type="button"
                class="portrait-dropzone"
                :class="{ 'drag-over': isDragOver, 'has-photo': Boolean(profile.avatar_url) }"
                title="Click or drag an image here to upload profile photo"
                @click="triggerPhotoUpload"
                @dragover.prevent="isDragOver = true"
                @dragleave="isDragOver = false"
                @drop.prevent="onFileDrop"
              >
                <img
                  v-if="profile.avatar_url"
                  :src="profile.avatar_url"
                  :alt="profile.full_name"
                  class="portrait-img"
                />
                <div v-else class="portrait-placeholder">
                  <span class="portrait-initials">{{ profile.initials }}</span>
                </div>

                <div class="portrait-hover-veil">
                  <AppIcon name="camera" :size="16" />
                  <span>{{ isUploading ? 'Saving...' : profile.avatar_url ? 'Change' : 'Upload' }}</span>
                </div>

                <span class="camera-corner-badge" aria-hidden="true">
                  <AppIcon name="camera" :size="11" />
                </span>
              </button>

              <div class="portrait-quick-links">
                <button type="button" class="mini-text-link" @click="triggerPhotoUpload">
                  {{ profile.avatar_url ? 'Upload new' : 'Upload photo' }}
                </button>
                <button
                  v-if="profile.avatar_url"
                  type="button"
                  class="mini-text-link danger"
                  @click="removeProfileAvatar"
                >
                  Remove
                </button>
              </div>
            </div>

            <!-- Profile Info & Actions -->
            <div class="identity-column">
              <div class="identity-head">
                <div>
                  <h2 class="profile-name">{{ profile.full_name }}</h2>
                  <p class="profile-sub">
                    {{ profile.role_title }} · {{ profile.years_of_experience }}+ years experience
                  </p>
                </div>

                <div class="hero-icon-actions">
                  <button
                    type="button"
                    class="circle-action-btn"
                    title="Upload profile photo"
                    @click="triggerPhotoUpload"
                  >
                    <AppIcon name="upload" :size="14" />
                  </button>
                  <button
                    type="button"
                    class="circle-action-btn"
                    title="Share portfolio URL"
                    @click="shareProfileLink"
                  >
                    <AppIcon name="share" :size="14" />
                  </button>
                  <button
                    type="button"
                    class="circle-action-btn"
                    :class="{ active: isEditing }"
                    title="Edit profile details"
                    @click="toggleEditMode"
                  >
                    <AppIcon name="edit" :size="14" />
                  </button>
                </div>
              </div>
            </div>

            <div class="identity-details-grid">
              <div class="contact-meta-grid">
                <div class="meta-cell">
                  <AppIcon name="phone" :size="14" class="meta-icon" />
                  <span>{{ profile.phone || 'Add phone number' }}</span>
                </div>
                <div class="meta-cell">
                  <AppIcon name="mail" :size="14" class="meta-icon" />
                  <span>{{ profile.email }}</span>
                </div>
                <div class="meta-cell">
                  <AppIcon name="map-pin" :size="14" class="meta-icon" />
                  <span>{{ profile.location }}</span>
                </div>
                <div class="meta-cell">
                  <AppIcon name="building" :size="14" class="meta-icon" />
                  <span>{{ profile.headline }}</span>
                </div>
              </div>

              <div class="hero-metrics-strip">
                <div class="metric-col">
                  <span class="metric-label">Total Projects</span>
                  <strong class="metric-num">{{ projects.length }}</strong>
                  <span class="metric-bar-track">
                    <span class="metric-bar-fill coral" style="width: 100%" />
                  </span>
                </div>

                <div class="metric-col">
                  <span class="metric-label">Tasks Completed</span>
                  <strong class="metric-num">{{ clearedTasksCount }}</strong>
                  <span class="metric-bar-track">
                    <span class="metric-bar-fill aqua" style="width: 100%" />
                  </span>
                </div>

                <div class="metric-col">
                  <span class="metric-label">Core Skills</span>
                  <strong class="metric-num">{{ skills.length }}</strong>
                  <span class="metric-bar-track">
                    <span class="metric-bar-fill lime" style="width: 100%" />
                  </span>
                </div>
              </div>
            </div>
          </div>

          <!-- Inline Expandable Profile & Photo Editor -->
          <div v-if="isEditing" class="edit-drawer">
            <div class="edit-drawer-head">
              <span class="drawer-heading">Edit Profile &amp; Photo</span>
              <div class="upload-bar">
                <button type="button" class="btn btn-primary compact-btn" @click="triggerPhotoUpload">
                  <AppIcon name="camera" :size="13" />
                  <span>Upload Image</span>
                </button>
                <div class="url-apply-group">
                  <input
                    v-model="customAvatarUrl"
                    type="url"
                    class="field-input compact-input"
                    placeholder="Or paste image URL (https://...)"
                  />
                  <button type="button" class="btn compact-btn" @click="applyAvatarUrl">Use URL</button>
                </div>
              </div>
            </div>

            <div class="edit-form-grid">
              <label class="field">
                <span class="field-label">Full Name</span>
                <input
                  v-model="draft.full_name"
                  type="text"
                  class="field-input"
                  :class="{ invalid: Boolean(nameError) }"
                  @input="nameError = ''"
                />
                <span v-if="nameError" class="inline-error">{{ nameError }}</span>
              </label>

              <label class="field">
                <span class="field-label">Role Title</span>
                <input v-model="draft.role_title" type="text" class="field-input" />
              </label>

              <label class="field">
                <span class="field-label">Email</span>
                <input
                  v-model="draft.email"
                  type="email"
                  class="field-input"
                  :class="{ invalid: Boolean(emailError) }"
                  @input="emailError = ''"
                />
                <span v-if="emailError" class="inline-error">{{ emailError }}</span>
              </label>

              <label class="field">
                <span class="field-label">Phone</span>
                <input v-model="draft.phone" type="text" class="field-input" />
              </label>

              <label class="field">
                <span class="field-label">Location</span>
                <input v-model="draft.location" type="text" class="field-input" />
              </label>

              <label class="field">
                <span class="field-label">Availability</span>
                <select v-model="draft.availability_status" class="field-input">
                  <option value="open_to_work">Open to work</option>
                  <option value="available">Available for advisory</option>
                  <option value="busy">Focused on sprint</option>
                  <option value="unavailable">Unavailable</option>
                </select>
              </label>

              <label class="field full-span">
                <span class="field-label">Headline</span>
                <input v-model="draft.headline" type="text" class="field-input" />
              </label>

              <label class="field">
                <span class="field-label">Website URL</span>
                <input v-model="draft.website_url" type="url" class="field-input" />
              </label>

              <label class="field">
                <span class="field-label">GitHub URL</span>
                <input v-model="draft.github_url" type="url" class="field-input" />
              </label>

              <label class="field full-span">
                <span class="field-label">Bio</span>
                <textarea v-model="draft.bio" rows="3" class="field-input" />
              </label>
            </div>

            <div class="edit-actions">
              <button type="button" class="btn" @click="isEditing = false">Cancel</button>
              <button type="button" class="btn btn-primary" @click="saveProfileDraft">
                <AppIcon name="check" :size="13" />
                <span>Save Profile</span>
              </button>
            </div>
          </div>
        </section>

        <!-- 2. MY SUMMARY BENTO CARD -->
        <section class="card summary-card">
          <div class="section-head">
            <h2 class="section-title">My Summary</h2>
            <div class="section-tools">
              <select v-model="summaryScope" class="filter-chip-select" aria-label="Summary range">
                <option value="month">This Month</option>
                <option value="all">All Time</option>
              </select>
              <button
                type="button"
                class="circle-action-btn sm"
                title="Refresh metrics"
                @click="notify('Summary metrics refreshed')"
              >
                <AppIcon name="refresh" :size="13" />
              </button>
            </div>
          </div>

          <div class="bento-row">
            <article
              v-for="tile in summaryTiles"
              :key="tile.id"
              class="bento-tile"
              :class="`bento-${tile.tone}`"
              @click="setNav(tile.targetNav)"
            >
              <div class="bento-top">
                <span class="bento-title">{{ tile.title }}</span>
                <span class="bento-arrow-circle" aria-hidden="true">
                  <AppIcon name="arrow-up-right" :size="13" />
                </span>
              </div>

              <div class="bento-foot">
                <span class="bento-updated">{{ tile.updated }}</span>
                <span class="bento-count-circle">{{ tile.count }}</span>
              </div>
            </article>
          </div>
        </section>

        <!-- 3. PROJECTS / FEATURED OBJECTS CARD -->
        <section class="card objects-card">
          <div class="section-head">
            <h2 class="section-title">
              Portfolio Projects <span class="count-muted">({{ filteredProjects.length }})</span>
            </h2>
            <div class="section-tools">
              <select v-model="projectFilter" class="filter-chip-select" aria-label="Filter projects">
                <option value="all">All Projects</option>
                <option value="completed">Completed</option>
                <option value="in_progress">In Progress</option>
              </select>
              <button
                type="button"
                class="circle-action-btn sm"
                title="Add new project"
                @click="createModalMode = 'project'"
              >
                <AppIcon name="plus" :size="13" />
              </button>
            </div>
          </div>

          <div class="objects-grid">
            <article
              v-for="(proj, idx) in filteredProjects.slice(0, 4)"
              :key="proj.id"
              class="object-card"
              @click="setNav('projects')"
            >
              <div class="object-thumb" :class="`thumb-tone-${idx % 3}`">
                <span class="thumb-pill" :class="{ live: proj.status === 'completed' }">
                  {{ proj.version }}
                </span>
                <button
                  type="button"
                  class="thumb-open-btn"
                  :title="`Open ${proj.title}`"
                  @click.stop="setNav('projects')"
                >
                  <AppIcon name="arrow-up-right" :size="13" />
                </button>
                <div class="thumb-ui-lines" aria-hidden="true">
                  <span class="t-line short" />
                  <span class="t-line wide" />
                </div>
              </div>

              <div class="object-meta">
                <h3 class="object-title">{{ proj.title }}</h3>
                <p class="object-sub">{{ proj.role || proj.client_name }} · {{ proj.views_count.toLocaleString() }} views</p>
                <div class="object-tags">
                  <span v-for="tech in proj.tech_stack.slice(0, 3)" :key="tech" class="ticket-code">
                    {{ tech }}
                  </span>
                </div>
              </div>
            </article>
          </div>
        </section>
      </div>

      <!-- RIGHT RAIL: LIVE FEED -->
      <aside class="card live-feed-card">
        <div class="section-head">
          <h2 class="section-title">Live Feed</h2>
          <button
            type="button"
            class="circle-action-btn sm"
            title="Sync feed"
            @click="notify('Live feed up to date')"
          >
            <AppIcon name="refresh" :size="13" />
          </button>
        </div>

        <div class="feed-timeline">
          <!-- Featured Showcase Highlight Entry -->
          <div v-if="featuredProject" class="feed-row">
            <div class="feed-time-col">
              <span class="feed-node-icon">
                <AppIcon name="sparkles" :size="11" />
              </span>
              <span class="feed-day">Today</span>
              <span class="feed-clock">Live</span>
            </div>

            <div class="feed-entry-card featured">
              <div class="feed-visual-banner">
                <span class="banner-tag">{{ featuredProject.version }}</span>
                <span class="banner-caption">Showcase Active</span>
              </div>
              <div class="feed-entry-title">{{ featuredProject.title }}</div>
              <div class="feed-entry-sub">{{ featuredProject.summary }}</div>
              <div class="feed-entry-foot">
                <button type="button" class="feed-pill-btn" @click="setNav('public-portfolio')">
                  View Live Site
                </button>
                <div class="mini-cluster">
                  <span class="mini-cluster-badge">+{{ tasks.length }}</span>
                  <span class="mini-cluster-av">
                    <img v-if="profile.avatar_url" :src="profile.avatar_url" :alt="profile.initials" class="av-img" />
                    <span v-else>{{ profile.initials }}</span>
                  </span>
                </div>
              </div>
            </div>
          </div>

          <!-- Contact & Activity Entries -->
          <div v-for="entry in feedEntries" :key="entry.id" class="feed-row">
            <div class="feed-time-col">
              <span class="feed-node-icon">
                <AppIcon :name="entry.icon" :size="11" />
              </span>
              <span class="feed-clock">{{ entry.time }}</span>
            </div>

            <div class="feed-entry-card">
              <div class="feed-entry-top">
                <span class="entry-avatar">{{ entry.initials }}</span>
                <div class="entry-copy">
                  <div class="feed-entry-title">{{ entry.name }}</div>
                  <div class="feed-entry-sub">{{ entry.subtitle }}</div>
                </div>
                <button
                  type="button"
                  class="circle-action-btn xs"
                  title="Open section"
                  @click="setNav(entry.nav)"
                >
                  <AppIcon name="arrow-up-right" :size="11" />
                </button>
              </div>
              <div class="feed-entry-foot">
                <span class="feed-tag">{{ entry.tagLeft }}</span>
                <span class="feed-tag">{{ entry.tagRight }}</span>
              </div>
            </div>
          </div>
        </div>
      </aside>
    </div>
  </div>
</template>

<style scoped>
.profile-page {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.profile-top-bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}

.title-side {
  display: flex;
  align-items: center;
  gap: 10px;
}

.page-title {
  font-size: clamp(1.35rem, 2.2vw, 1.65rem);
  font-weight: 700;
  line-height: 1.1;
  letter-spacing: -0.028em;
  color: var(--text-primary);
}

.status-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 4px 10px;
  border-radius: 999px;
  background: var(--success-bg);
  border: 1px solid var(--success-border);
  color: var(--success-text);
  font-size: 11.5px;
  font-weight: 600;
}

.status-dot {
  width: 6px;
  height: 6px;
  border-radius: 999px;
  background: var(--success-dot);
}

.collab-cluster {
  display: flex;
  align-items: center;
  gap: 10px;
}

.collab-label {
  font-size: 12.5px;
  color: var(--text-muted);
}

.collab-label strong {
  color: var(--text-primary);
}

.collab-avatars {
  display: inline-flex;
  align-items: center;
}

.collab-av {
  width: 28px;
  height: 28px;
  border-radius: 999px;
  border: 2px solid var(--bg-surface);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 10.5px;
  font-weight: 700;
  color: #ffffff;
  overflow: hidden;
  background: linear-gradient(135deg, var(--accent-primary-top), var(--accent-primary-hover));
  box-shadow: 0 2px 6px rgba(14, 74, 128, 0.16);
}

.collab-av + .collab-av {
  margin-left: -7px;
}

.collab-av.alt-1 {
  background: linear-gradient(135deg, #14b8a6, #0d9488);
}

.collab-av.alt-2 {
  background: linear-gradient(135deg, #f59e0b, #d97706);
}

.av-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

/* Main 2-column split */
.profile-grid {
  display: grid;
  grid-template-columns: minmax(0, 1fr) minmax(280px, 340px);
  gap: 16px;
  align-items: start;
  width: 100%;
  min-width: 0;
}

.left-column {
  display: flex;
  flex-direction: column;
  gap: 16px;
  min-width: 0;
  width: 100%;
}

/* 1. HERO PROFILE CARD */
.hero-profile-card {
  padding: 22px 24px;
  display: flex;
  flex-direction: column;
  gap: 18px;
  width: 100%;
  min-width: 0;
}

.sr-file-input {
  position: absolute;
  width: 1px;
  height: 1px;
  opacity: 0;
  pointer-events: none;
}

.hero-main-row {
  display: grid;
  grid-template-columns: 260px minmax(0, 1fr);
  grid-template-areas:
    "portrait identity"
    "portrait details";
  gap: 18px 24px;
  align-items: start;
  min-width: 0;
}

.portrait-column {
  grid-area: portrait;
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 6px;
  min-width: 0;
}

.portrait-dropzone {
  position: relative;
  width: 240px;
  height: 280px;
  border-radius: 14px;
  border: 1.5px solid var(--border-color);
  background: var(--bg-surface-subtle);
  padding: 0;
  overflow: hidden;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.8),
    0 3px 0 var(--btn-lip),
    0 8px 18px -6px rgba(14, 74, 128, 0.16);
  transition: transform 140ms var(--ease-out), border-color 140ms ease, box-shadow 140ms var(--ease-out);
}

@media (hover: hover) and (pointer: fine) {
  .portrait-dropzone:hover {
    transform: translateY(-1px);
    border-color: var(--accent-primary);
  }
}

.portrait-dropzone:active {
  transform: scale(0.97);
}

.portrait-dropzone.drag-over {
  border: 2px dashed var(--accent-primary);
  box-shadow: 0 0 0 4px var(--accent-primary-glow);
}

.portrait-img {
  width: 100%;
  height: 100%;
  object-fit: contain;
  object-position: center;
  background: #f3f5f8;
  display: block;
}

.portrait-placeholder {
  width: 100%;
  height: 100%;
  background: linear-gradient(145deg, #214e8a 0%, #2d74c8 55%, #52b1f2 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  color: #ffffff;
}

.portrait-initials {
  font-size: 32px;
  font-weight: 700;
  letter-spacing: -0.03em;
}

.portrait-hover-veil {
  position: absolute;
  inset: 0;
  background: rgba(3, 24, 39, 0.12);
  color: #ffffff;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 4px;
  font-size: 11px;
  font-weight: 600;
  text-shadow: 0 1px 3px rgba(0, 0, 0, 0.55);
  opacity: 0;
  transition: opacity 150ms var(--ease-out);
}

.portrait-hover-veil span {
  padding: 4px 10px;
  border-radius: 999px;
  background: rgba(3, 24, 39, 0.76);
}

.portrait-dropzone:hover .portrait-hover-veil,
.portrait-dropzone:focus-visible .portrait-hover-veil,
.portrait-dropzone.drag-over .portrait-hover-veil {
  opacity: 1;
}

.camera-corner-badge {
  position: absolute;
  right: 8px;
  bottom: 8px;
  width: 28px;
  height: 28px;
  border-radius: 999px;
  background: linear-gradient(180deg, var(--accent-primary-top) 0%, var(--accent-primary) 100%);
  color: #ffffff;
  border: 1.5px solid #ffffff;
  box-shadow: 0 2px 6px rgba(12, 35, 68, 0.28);
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.portrait-quick-links {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  align-self: flex-start;
}

.mini-text-link {
  border: none;
  background: transparent;
  padding: 0;
  font-size: 11px;
  font-weight: 600;
  color: var(--accent-text);
}

.mini-text-link:hover {
  text-decoration: underline;
}

.mini-text-link.danger {
  color: var(--danger-text);
}

.identity-column {
  grid-area: identity;
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 0;
}

.identity-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 10px;
}

.profile-name {
  font-size: clamp(26px, 2.2vw, 34px);
  font-weight: 700;
  letter-spacing: -0.02em;
  line-height: 1.2;
}

.profile-sub {
  margin-top: 2px;
  font-size: 14px;
  color: var(--text-muted);
}

.hero-icon-actions {
  display: flex;
  align-items: center;
  gap: 6px;
}

.circle-action-btn {
  width: 32px;
  height: 32px;
  border-radius: 999px;
  border: 1px solid var(--border-color);
  background: linear-gradient(180deg, var(--btn-bg-top) 0%, var(--btn-bg-bottom) 100%);
  color: var(--text-secondary);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.75),
    0 2px 0 var(--btn-lip);
  transition: transform 130ms var(--ease-out), box-shadow 130ms var(--ease-out), color 140ms ease;
}

.circle-action-btn.sm {
  width: 28px;
  height: 28px;
}

.circle-action-btn.xs {
  width: 24px;
  height: 24px;
}

@media (hover: hover) and (pointer: fine) {
  .circle-action-btn:hover {
    transform: translateY(-1px);
    color: var(--accent-text);
    border-color: var(--accent-soft-border);
  }
}

.circle-action-btn:active {
  transform: translateY(1px) scale(0.95);
}

.circle-action-btn.active {
  background: linear-gradient(180deg, var(--accent-primary-top) 0%, var(--accent-primary) 100%);
  border-color: var(--accent-primary-lip);
  color: #ffffff;
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.3),
    0 2px 0 var(--accent-primary-lip);
}

.identity-details-grid {
  grid-area: details;
  display: grid;
  grid-template-columns: minmax(0, 1.05fr) minmax(0, 0.95fr);
  align-items: start;
  gap: 20px;
  min-width: 0;
}

.contact-meta-grid {
  display: flex;
  flex-direction: column;
  gap: 14px;
  min-width: 0;
}

.meta-cell {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 14px;
  color: var(--text-secondary);
  min-width: 0;
}

.meta-cell span {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.meta-icon {
  color: var(--text-muted);
  flex-shrink: 0;
}

/* 3-metric strip with colored underlines */
.hero-metrics-strip {
  display: flex;
  flex-direction: column;
  gap: 12px;
  min-width: 0;
}

.metric-col {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  align-items: center;
  gap: 5px 10px;
}

.metric-label {
  font-size: 13px;
  color: var(--text-muted);
  font-weight: 500;
}

.metric-num {
  font-size: 18px;
  font-weight: 700;
  letter-spacing: -0.025em;
  font-variant-numeric: tabular-nums;
  line-height: 1.1;
}

.metric-bar-track {
  grid-column: 1 / -1;
  height: 4px;
  width: 100%;
  border-radius: 999px;
  background: var(--bg-surface-subtle);
  overflow: hidden;
  margin-top: 2px;
}

.metric-bar-fill {
  display: block;
  height: 100%;
  border-radius: 999px;
  transition: width 240ms var(--ease-out);
}

.metric-bar-fill.coral {
  background: linear-gradient(90deg, #fda4af 0%, #fb7185 100%);
}

.metric-bar-fill.aqua {
  background: linear-gradient(90deg, #67e8f9 0%, #0ea5e9 100%);
}

.metric-bar-fill.lime {
  background: linear-gradient(90deg, #bef264 0%, #22c55e 100%);
}

/* Expandable Edit Profile & Photo Drawer */
.edit-drawer {
  padding: 16px;
  border-radius: 12px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
  display: flex;
  flex-direction: column;
  gap: 14px;
  width: 100%;
  min-width: 0;
}

.edit-drawer-head {
  display: flex;
  flex-direction: column;
  gap: 10px;
  min-width: 0;
}

.drawer-heading {
  font-size: 12.5px;
  font-weight: 700;
  color: var(--text-primary);
}

.upload-bar {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
  min-width: 0;
}

.url-apply-group {
  flex: 1;
  min-width: 0;
  display: flex;
  align-items: center;
  gap: 6px;
}

.compact-btn {
  height: 31px;
  padding: 0 11px;
  font-size: 12px;
  flex-shrink: 0;
}

.compact-input {
  height: 31px;
  padding: 0 10px;
  font-size: 12px;
  min-width: 0;
}

.edit-form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px 12px;
  width: 100%;
  min-width: 0;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
}

.full-span {
  grid-column: 1 / -1;
}

.field-label {
  font-size: 11px;
  font-weight: 600;
  color: var(--text-secondary);
}

.field-input {
  width: 100%;
  min-width: 0;
  box-sizing: border-box;
  padding: 7px 10px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface);
  font-size: 12.5px;
  outline: none;
  transition: border-color 140ms ease, box-shadow 140ms ease;
}

.field-input:focus {
  border-color: var(--accent-primary);
  box-shadow: 0 0 0 3px var(--accent-primary-glow);
}

.field-input.invalid {
  border-color: var(--danger-text);
  box-shadow: 0 0 0 3px var(--danger-bg);
}

.inline-error {
  font-size: 11px;
  font-weight: 500;
  color: var(--danger-text);
}

.edit-actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
}

/* 2. MY SUMMARY BENTO CARD */
.summary-card,
.objects-card,
.live-feed-card {
  padding: 18px 20px;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.section-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
}

.section-title {
  font-size: 15px;
  font-weight: 700;
  letter-spacing: -0.015em;
}

.count-muted {
  color: var(--text-muted);
  font-weight: 500;
}

.section-tools {
  display: flex;
  align-items: center;
  gap: 6px;
}

.filter-chip-select {
  height: 28px;
  padding: 0 10px;
  border-radius: 999px;
  border: 1px solid var(--border-color);
  background: linear-gradient(180deg, var(--btn-bg-top) 0%, var(--btn-bg-bottom) 100%);
  font-size: 11.5px;
  font-weight: 600;
  color: var(--text-secondary);
  box-shadow: 0 1.5px 0 var(--btn-lip);
  cursor: pointer;
}

.bento-row {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 10px;
}

.bento-tile {
  padding: 14px;
  border-radius: 14px;
  min-height: 114px;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  gap: 14px;
  cursor: pointer;
  border: 1px solid rgba(15, 41, 66, 0.08);
  box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.55), 0 2px 0 rgba(14, 74, 128, 0.08);
  transition: transform 140ms var(--ease-out), box-shadow 140ms var(--ease-out);
}

@media (hover: hover) and (pointer: fine) {
  .bento-tile:hover {
    transform: translateY(-2px);
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.65), 0 6px 14px -4px rgba(14, 74, 128, 0.14);
  }
}

.bento-tile:active {
  transform: scale(0.97);
}

.bento-lime {
  background: #dcfce7;
  color: #14532d;
}

.bento-mint {
  background: #cffafe;
  color: #164e63;
}

.bento-rose {
  background: #ffe4e6;
  color: #881337;
}

:root[data-theme='dark'] .bento-lime {
  background: rgba(34, 197, 94, 0.18);
  border-color: rgba(74, 222, 128, 0.25);
  color: #bbf7d0;
}

:root[data-theme='dark'] .bento-mint {
  background: rgba(29, 78, 216, 0.22);
  border-color: rgba(59, 130, 246, 0.32);
  color: #bfdbfe;
}

:root[data-theme='dark'] .bento-rose {
  background: rgba(244, 63, 94, 0.2);
  border-color: rgba(251, 113, 133, 0.28);
  color: #fecdd3;
}

.bento-top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 8px;
}

.bento-title {
  font-size: 13px;
  font-weight: 700;
  line-height: 1.25;
}

.bento-arrow-circle,
.bento-count-circle {
  width: 28px;
  height: 28px;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.55);
  border: 1px solid rgba(15, 41, 66, 0.12);
  color: inherit;
  font-size: 11.5px;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

:root[data-theme='dark'] .bento-arrow-circle,
:root[data-theme='dark'] .bento-count-circle {
  background: rgba(255, 255, 255, 0.12);
  border-color: rgba(255, 255, 255, 0.18);
}

.bento-foot {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 6px;
}

.bento-updated {
  font-size: 10.5px;
  opacity: 0.8;
}

/* 3. PROJECTS / NEW OBJECTS GRID */
.objects-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.object-card {
  border-radius: 13px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
  overflow: hidden;
  cursor: pointer;
  transition: transform 140ms var(--ease-out), border-color 140ms ease;
}

@media (hover: hover) and (pointer: fine) {
  .object-card:hover {
    transform: translateY(-2px);
    border-color: var(--accent-soft-border);
  }
}

.object-card:active {
  transform: scale(0.98);
}

.object-thumb {
  position: relative;
  height: 92px;
  padding: 10px;
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
}

.thumb-tone-0 {
  background: linear-gradient(135deg, #bfdbfe 0%, #2563eb 100%);
}

.thumb-tone-1 {
  background: linear-gradient(135deg, #a7f3d0 0%, #34d399 100%);
}

.thumb-tone-2 {
  background: linear-gradient(135deg, #c7d2fe 0%, #60a5fa 100%);
}

.thumb-pill {
  padding: 2px 8px;
  border-radius: 999px;
  font-size: 10px;
  font-weight: 700;
  background: rgba(15, 41, 66, 0.78);
  color: #ffffff;
}

.thumb-pill.live {
  background: #0d9488;
}

.thumb-open-btn {
  width: 26px;
  height: 26px;
  border-radius: 999px;
  border: 1px solid rgba(255, 255, 255, 0.7);
  background: rgba(255, 255, 255, 0.85);
  color: #0f2942;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.thumb-ui-lines {
  position: absolute;
  left: 10px;
  right: 10px;
  bottom: 10px;
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.t-line {
  height: 5px;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.55);
}

.t-line.short {
  width: 45%;
}

.t-line.wide {
  width: 80%;
}

.object-meta {
  padding: 11px 12px;
  display: flex;
  flex-direction: column;
  gap: 5px;
  background: var(--bg-surface);
}

.object-title {
  font-size: 13px;
  font-weight: 600;
  line-height: 1.3;
}

.object-sub {
  font-size: 11px;
  color: var(--text-muted);
}

.object-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
  margin-top: 2px;
}

/* RIGHT RAIL: LIVE FEED */
.feed-timeline {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.feed-row {
  display: grid;
  grid-template-columns: 46px minmax(0, 1fr);
  gap: 10px;
  align-items: start;
}

.feed-time-col {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 3px;
  text-align: center;
  padding-top: 4px;
}

.feed-node-icon {
  width: 24px;
  height: 24px;
  border-radius: 999px;
  background: var(--bg-surface-subtle);
  border: 1px solid var(--border-color);
  color: var(--accent-text);
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.feed-day,
.feed-clock {
  font-size: 10px;
  color: var(--text-subtle);
  line-height: 1.2;
}

.feed-entry-card {
  padding: 11px;
  border-radius: 12px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.feed-visual-banner {
  height: 76px;
  border-radius: 9px;
  background: linear-gradient(135deg, #214e8a 0%, #3b96e8 100%);
  padding: 9px;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  color: #ffffff;
}

.banner-tag {
  width: fit-content;
  padding: 2px 7px;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.22);
  font-size: 10px;
  font-weight: 700;
}

.banner-caption {
  font-size: 11px;
  font-weight: 600;
  opacity: 0.92;
}

.feed-entry-top {
  display: flex;
  align-items: center;
  gap: 8px;
}

.entry-avatar {
  width: 28px;
  height: 28px;
  border-radius: 999px;
  background: linear-gradient(135deg, var(--accent-primary-top), var(--accent-primary-hover));
  color: #ffffff;
  font-size: 10px;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.entry-copy {
  flex: 1;
  min-width: 0;
}

.feed-entry-title {
  font-size: 12px;
  font-weight: 600;
  color: var(--text-primary);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.feed-entry-sub {
  font-size: 11px;
  color: var(--text-muted);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.feed-entry-foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 6px;
}

.feed-pill-btn {
  border: 1px solid var(--border-color);
  background: var(--bg-surface);
  color: var(--text-primary);
  border-radius: 999px;
  padding: 3px 9px;
  font-size: 10.5px;
  font-weight: 600;
}

.feed-tag {
  padding: 2px 8px;
  border-radius: 999px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface);
  color: var(--text-secondary);
  font-size: 10px;
  font-weight: 500;
}

.mini-cluster {
  display: inline-flex;
  align-items: center;
}

.mini-cluster-badge,
.mini-cluster-av {
  width: 22px;
  height: 22px;
  border-radius: 999px;
  font-size: 9px;
  font-weight: 700;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  border: 1.5px solid var(--bg-surface);
}

.mini-cluster-badge {
  background: #0f2942;
  color: #ffffff;
}

.mini-cluster-av {
  margin-left: -6px;
  background: var(--accent-primary);
  color: #ffffff;
}

@media (max-width: 1100px) {
  .profile-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 720px) {
  .hero-main-row {
    grid-template-columns: minmax(124px, 0.9fr) minmax(0, 1fr);
    grid-template-areas:
      "portrait identity"
      "details details";
    gap: 16px 12px;
  }

  .portrait-column {
    align-items: flex-start;
  }

  .portrait-dropzone {
    width: min(100%, 170px);
    height: 190px;
  }

  .portrait-quick-links {
    align-self: flex-start;
  }

  .identity-head {
    flex-direction: column;
    gap: 10px;
  }

  .profile-name {
    font-size: clamp(22px, 6vw, 28px);
    overflow-wrap: anywhere;
  }

  .profile-sub {
    font-size: 12px;
  }

  .hero-icon-actions {
    flex-wrap: wrap;
    gap: 4px;
  }

  .identity-details-grid {
    grid-template-columns: 1fr;
    gap: 22px;
  }

  .contact-meta-grid,
  .hero-metrics-strip,
  .bento-row,
  .objects-grid,
  .edit-form-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 400px) {
  .hero-main-row {
    grid-template-columns: 118px minmax(0, 1fr);
  }

  .portrait-dropzone {
    height: 164px;
  }
}
</style>
