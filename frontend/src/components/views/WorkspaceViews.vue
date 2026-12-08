<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { useDashboardState } from '@/composables/useDashboardState'
import type { ContactMessage, Project, Skill, TelegramBotStatus } from '@/types/dashboard'
import AppIcon from '@/components/icons/AppIcon.vue'
import SocialBrandIcon from '@/components/icons/SocialBrandIcon.vue'
import ProfileView from '@/components/views/ProfileView.vue'
import SkillDetailView from '@/components/views/SkillDetailView.vue'
import CrudEntityModal, {
  type CrudEntityKind,
  type CrudModalTarget,
} from '@/components/modals/CrudEntityModal.vue'

const {
  activeNav,
  authEmail,
  authMode,
  projects,
  skills,
  selectedSkillId,
  experiences,
  educationList,
  certificates,
  contacts,
  settings,
  updateProject,
  deleteProject,
  deleteSkill,
  uploadSkillImage,
  deleteExperience,
  deleteEducation,
  deleteCertificate,
  updateContactMessage,
  deleteContactMessage,
  markContactRead,
  toggleSetting,
  updateAccountCredentials,
  fetchTelegramStatus,
  generateTelegramLinkToken,
  updateTelegramPreferences,
  sendTelegramTest,
  sendTelegramDigest,
  registerTelegramWebhook,
  disconnectTelegram,
  notify,
} = useDashboardState()

const credEmail = ref(authEmail.value)
const credCurrentPassword = ref('')
const credNewPassword = ref('')
const credConfirmPassword = ref('')
const credSaving = ref(false)
const credError = ref('')
const credSuccess = ref('')

const tgStatus = ref<TelegramBotStatus | null>(null)
const tgLoading = ref(false)
const tgBusy = ref(false)
const tgChatIdInput = ref('')
const tgMsg = ref('')
const tgErr = ref('')

async function loadTelegramPanel(): Promise<void> {
  if (authMode.value !== 'sanctum') return
  tgLoading.value = true
  tgErr.value = ''
  try {
    const res = await fetchTelegramStatus()
    if (res.ok && res.status) {
      tgStatus.value = res.status
      tgChatIdInput.value = res.status.connection.chat_id ?? ''
    } else if (res.error) {
      tgErr.value = res.error
    }
  } finally {
    tgLoading.value = false
  }
}

watch(
  [activeNav, authMode],
  ([nav, mode]) => {
    if (nav === 'settings' && mode === 'sanctum') {
      void loadTelegramPanel()
    }
  },
  { immediate: true },
)

async function handleGenerateLink(): Promise<void> {
  if (tgBusy.value) return
  tgBusy.value = true
  tgErr.value = ''
  tgMsg.value = ''
  try {
    const res = await generateTelegramLinkToken()
    if (!res.ok) {
      tgErr.value = res.error || 'Could not generate link code.'
      return
    }
    await loadTelegramPanel()
    tgMsg.value = `Send "${res.link_command}" to your Telegram bot within 30 minutes.`
  } finally {
    tgBusy.value = false
  }
}

async function copyLinkCommand(cmd: string): Promise<void> {
  if (typeof navigator !== 'undefined' && navigator.clipboard) {
    await navigator.clipboard.writeText(cmd).catch(() => {})
    notify(`Copied ${cmd}`)
  }
}

async function handleToggleTgPref(
  key: 'notify_new_contact' | 'notify_deadlines' | 'notify_daily_summary',
): Promise<void> {
  if (!tgStatus.value || tgBusy.value) return
  tgBusy.value = true
  tgErr.value = ''
  try {
    const nextVal = !tgStatus.value.connection[key]
    const res = await updateTelegramPreferences({ [key]: nextVal })
    if (res.ok) {
      tgStatus.value.connection[key] = nextVal
    } else {
      tgErr.value = res.error || 'Failed to update preference.'
    }
  } finally {
    tgBusy.value = false
  }
}

async function handleSaveManualChatId(): Promise<void> {
  if (tgBusy.value) return
  const cleanId = tgChatIdInput.value.trim()
  if (cleanId && !/^-?\d{5,20}$/.test(cleanId)) {
    tgErr.value = 'Chat ID must be numeric digits (e.g. 123456789). Paste /link ... inside your Telegram chat, not here!'
    return
  }
  tgBusy.value = true
  tgErr.value = ''
  tgMsg.value = ''
  try {
    const res = await updateTelegramPreferences({
      chat_id: cleanId || null,
      is_active: true,
    })
    if (!res.ok) {
      tgErr.value = res.error || 'Could not save Chat ID.'
      return
    }
    await loadTelegramPanel()
    tgMsg.value = 'Chat ID saved.'
  } finally {
    tgBusy.value = false
  }
}

async function handleSendTgTest(): Promise<void> {
  if (tgBusy.value) return
  tgBusy.value = true
  tgErr.value = ''
  tgMsg.value = ''
  try {
    const res = await sendTelegramTest()
    if (res.ok) tgMsg.value = res.message || 'Test message delivered!'
    else tgErr.value = res.error || 'Failed to send test ping.'
  } finally {
    tgBusy.value = false
  }
}

async function handleSendTgDigest(): Promise<void> {
  if (tgBusy.value) return
  tgBusy.value = true
  tgErr.value = ''
  tgMsg.value = ''
  try {
    const res = await sendTelegramDigest()
    if (res.ok) tgMsg.value = res.message || 'Sent daily brief & deadline reminders!'
    else tgErr.value = res.error || 'Failed to send digest.'
  } finally {
    tgBusy.value = false
  }
}

async function handleRegisterWebhook(): Promise<void> {
  if (tgBusy.value) return
  tgBusy.value = true
  tgErr.value = ''
  tgMsg.value = ''
  try {
    const res = await registerTelegramWebhook()
    if (res.ok) tgMsg.value = `Webhook registered: ${res.webhook_url}`
    else tgErr.value = res.error || 'Failed to register webhook.'
  } finally {
    tgBusy.value = false
  }
}

async function handleDisconnectTg(): Promise<void> {
  if (tgBusy.value) return
  tgBusy.value = true
  tgErr.value = ''
  tgMsg.value = ''
  try {
    const res = await disconnectTelegram()
    if (res.ok) {
      await loadTelegramPanel()
      tgMsg.value = 'Disconnected Telegram chat.'
    } else {
      tgErr.value = res.error || 'Failed to disconnect.'
    }
  } finally {
    tgBusy.value = false
  }
}

async function saveCredentials(): Promise<void> {
  if (credSaving.value) return
  credError.value = ''
  credSuccess.value = ''
  credSaving.value = true
  try {
    const result = await updateAccountCredentials({
      email: credEmail.value,
      current_password: credCurrentPassword.value,
      new_password: credNewPassword.value || undefined,
      new_password_confirmation: credConfirmPassword.value || undefined,
    })
    if (!result.ok) {
      credError.value = result.error || 'Could not update credentials.'
      return
    }
    credCurrentPassword.value = ''
    credNewPassword.value = ''
    credConfirmPassword.value = ''
    credSuccess.value = result.message || 'Account email and passphrase updated.'
  } finally {
    credSaving.value = false
  }
}

const modalTarget = ref<CrudModalTarget | null>(null)
const pendingDeleteKey = ref<string | null>(null)
const gridSkillFileRef = ref<HTMLInputElement | null>(null)
const uploadTargetSkillId = ref<number | null>(null)

const selectedSkill = computed(
  () => skills.value.find((s) => s.id === selectedSkillId.value) ?? null,
)

function triggerSkillCardUpload(skillId: number): void {
  uploadTargetSkillId.value = skillId
  gridSkillFileRef.value?.click()
}

async function onGridSkillFileChange(event: Event): Promise<void> {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  input.value = ''
  if (file && uploadTargetSkillId.value !== null) {
    await uploadSkillImage(uploadTargetSkillId.value, file)
  }
  uploadTargetSkillId.value = null
}

function getSkillCertificateCount(skill: Skill): number {
  const manual = new Set(skill.certificate_ids ?? [])
  const keys = skill.name
    .toLowerCase()
    .split(/[^a-z0-9+.#]+/)
    .map((w) => w.trim())
    .filter((w) => w.length >= 2)
  return certificates.value.filter((cert) => {
    if (manual.has(cert.id)) return true
    const haystack = `${cert.name} ${cert.skills.join(' ')}`.toLowerCase()
    return keys.some((k) => haystack.includes(k))
  }).length
}

// Optional filters for Projects and Messages views
const projectStatusFilter = ref<'all' | Project['status']>('all')
const messageStatusFilter = ref<'all' | ContactMessage['status']>('all')

const filteredProjects = computed(() => {
  if (projectStatusFilter.value === 'all') return projects.value
  return projects.value.filter((p) => p.status === projectStatusFilter.value)
})

const filteredContacts = computed(() => {
  if (messageStatusFilter.value === 'all') return contacts.value
  return contacts.value.filter((m) => m.status === messageStatusFilter.value)
})

function openCreate(kind: CrudEntityKind): void {
  pendingDeleteKey.value = null
  modalTarget.value = { kind, mode: 'create' }
}

function openEdit(kind: CrudEntityKind, item: NonNullable<CrudModalTarget['item']>): void {
  pendingDeleteKey.value = null
  modalTarget.value = { kind, mode: 'edit', item }
}

function requestDelete(key: string): void {
  pendingDeleteKey.value = key
}

function confirmDelete(kind: CrudEntityKind, id: number): void {
  pendingDeleteKey.value = null
  if (kind === 'project') deleteProject(id)
  else if (kind === 'skill') deleteSkill(id)
  else if (kind === 'experience') deleteExperience(id)
  else if (kind === 'education') deleteEducation(id)
  else if (kind === 'certificate') deleteCertificate(id)
  else if (kind === 'message') deleteContactMessage(id)
}

function toggleProjectFeatured(proj: Project): void {
  updateProject(proj.id, { is_featured: !proj.is_featured })
}

function cycleMessageStatus(msg: ContactMessage): void {
  const nextStatus: ContactMessage['status'] =
    msg.status === 'unread' ? 'read' : msg.status === 'read' ? 'replied' : 'read'
  updateContactMessage(msg.id, { status: nextStatus })
}

function formatProjectStatus(status: Project['status']): string {
  if (status === 'in_progress') return 'In Progress'
  return status.charAt(0).toUpperCase() + status.slice(1)
}
</script>

<template>
  <ProfileView v-if="activeNav === 'profile'" />

  <div v-else class="subview-wrap">
    <!-- PROJECTS -->
    <template v-if="activeNav === 'projects'">
      <div class="view-head">
        <div>
          <div class="head-title-row">
            <h1 class="view-title">Projects</h1>
            <span class="count-pill">{{ filteredProjects.length }}</span>
          </div>
          <p class="view-sub">Create, edit, or organize engineering case studies and portfolio launches.</p>
        </div>

        <div class="head-actions">
          <div class="filter-pills">
            <button
              v-for="tab in ['all', 'completed', 'in_progress', 'planned'] as const"
              :key="tab"
              type="button"
              class="pill-btn"
              :class="{ active: projectStatusFilter === tab }"
              @click="projectStatusFilter = tab"
            >
              {{ tab === 'in_progress' ? 'In Progress' : tab }}
            </button>
          </div>
          <button type="button" class="btn btn-primary" @click="openCreate('project')">
            <AppIcon name="plus" :size="14" />
            <span>Add Project</span>
          </button>
        </div>
      </div>

      <div v-if="filteredProjects.length" class="cards-grid">
        <article v-for="proj in filteredProjects" :key="proj.id" class="card item-card">
          <div class="item-top">
            <div class="badge-group">
              <span class="pill-badge">{{ proj.version }}</span>
              <button
                type="button"
                class="featured-tag-btn"
                :class="{ active: proj.is_featured }"
                :title="proj.is_featured ? 'Unfeature project' : 'Mark as featured'"
                @click="toggleProjectFeatured(proj)"
              >
                {{ proj.is_featured ? 'Featured' : 'Feature' }}
              </button>
            </div>

            <div class="crud-actions">
              <template v-if="pendingDeleteKey === `project-${proj.id}`">
                <button type="button" class="confirm-del-btn" @click="confirmDelete('project', proj.id)">Delete</button>
                <button type="button" class="cancel-del-btn" @click="pendingDeleteKey = null">Cancel</button>
              </template>
              <template v-else>
                <button type="button" class="icon-action-btn" title="Edit project" aria-label="Edit project" @click="openEdit('project', proj)">
                  <AppIcon name="edit" :size="13" />
                </button>
                <button type="button" class="icon-action-btn danger" title="Delete project" aria-label="Delete project" @click="requestDelete(`project-${proj.id}`)">
                  <AppIcon name="trash" :size="13" />
                </button>
              </template>
            </div>
          </div>

          <h3>{{ proj.title }}</h3>
          <p class="card-subline">{{ proj.client_name || 'Internal' }} · {{ proj.role || 'Engineer' }}</p>
          <p>{{ proj.summary }}</p>

          <div class="tag-list">
            <span v-for="tech in proj.tech_stack" :key="tech" class="ticket-code">{{ tech }}</span>
          </div>

          <div class="item-foot">
            <span class="row-meta">{{ proj.views_count.toLocaleString() }} views</span>
            <div class="foot-right">
              <a
                v-if="proj.live_url"
                :href="proj.live_url"
                target="_blank"
                rel="noopener noreferrer"
                class="live-link"
                title="Open live project"
              >
                <AppIcon name="external-link" :size="12" />
              </a>
              <span class="pill-badge">{{ formatProjectStatus(proj.status) }}</span>
            </div>
          </div>
        </article>
      </div>
      <div v-else class="card panel empty-panel">
        <p class="desc-text">No projects match this filter yet.</p>
        <button type="button" class="btn btn-primary" @click="openCreate('project')">
          <AppIcon name="plus" :size="14" /> Create First Project
        </button>
      </div>
    </template>

    <!-- SKILLS (DETAIL VIEW OR GRID) -->
    <template v-else-if="activeNav === 'skills'">
      <SkillDetailView
        v-if="selectedSkill"
        :skill="selectedSkill"
        @back="selectedSkillId = null"
        @edit-skill="(s) => openEdit('skill', s)"
        @create-certificate="(skillId) => { modalTarget = { kind: 'certificate', mode: 'create', linkToSkillId: skillId, prefillTech: selectedSkill?.name } }"
        @edit-certificate="(c) => openEdit('certificate', c)"
        @create-experience="(skillId) => { modalTarget = { kind: 'experience', mode: 'create', linkToSkillId: skillId, prefillTech: selectedSkill?.name } }"
        @edit-experience="(e) => openEdit('experience', e)"
      />

      <template v-else>
        <input
          ref="gridSkillFileRef"
          type="file"
          accept="image/*"
          class="sr-only-input"
          aria-label="Upload skill image"
          @change="onGridSkillFileChange"
        />

        <div class="view-head">
          <div>
            <div class="head-title-row">
              <h1 class="view-title">Skills Matrix</h1>
              <span class="count-pill">{{ skills.length }}</span>
            </div>
            <p class="view-sub">Click any skill to add experience notes &amp; certificates, or upload a skill image.</p>
          </div>

          <button type="button" class="btn btn-primary" @click="openCreate('skill')">
            <AppIcon name="plus" :size="14" />
            <span>Add Skill</span>
          </button>
        </div>

        <div v-if="skills.length" class="cards-grid">
          <article
            v-for="skill in skills"
            :key="skill.id"
            class="card item-card skill-grid-card"
            @click="selectedSkillId = skill.id"
          >
            <div class="item-top">
              <div class="badge-group">
                <span class="pill-badge">{{ skill.category_name }}</span>
                <span v-if="skill.is_featured" class="featured-tag">Core</span>
              </div>

              <div class="crud-actions" @click.stop>
                <template v-if="pendingDeleteKey === `skill-${skill.id}`">
                  <button type="button" class="confirm-del-btn" @click="confirmDelete('skill', skill.id)">Delete</button>
                  <button type="button" class="cancel-del-btn" @click="pendingDeleteKey = null">Cancel</button>
                </template>
                <template v-else>
                  <button
                    type="button"
                    class="icon-action-btn"
                    title="Upload skill image"
                    aria-label="Upload skill image"
                    @click="triggerSkillCardUpload(skill.id)"
                  >
                    <AppIcon name="camera" :size="13" />
                  </button>
                  <button type="button" class="icon-action-btn" title="Edit skill" aria-label="Edit skill" @click="openEdit('skill', skill)">
                    <AppIcon name="edit" :size="13" />
                  </button>
                  <button type="button" class="icon-action-btn danger" title="Delete skill" aria-label="Delete skill" @click="requestDelete(`skill-${skill.id}`)">
                    <AppIcon name="trash" :size="13" />
                  </button>
                </template>
              </div>
            </div>

            <div class="skill-card-identity">
              <button
                type="button"
                class="skill-thumb-btn"
                title="Upload image for this skill"
                @click.stop="triggerSkillCardUpload(skill.id)"
              >
                <img v-if="skill.image_url" :src="skill.image_url" :alt="skill.name" class="skill-thumb-img" />
                <span v-else class="skill-thumb-mono">{{ skill.name.slice(0, 2).toUpperCase() }}</span>
                <span class="thumb-cam-badge">
                  <AppIcon name="camera" :size="10" />
                </span>
              </button>

              <div class="skill-title-copy">
                <h3>{{ skill.name }}</h3>
                <div class="skill-sub-meta">
                  <span class="mono skill-pct">{{ skill.proficiency }}%</span>
                  <span>·</span>
                  <span>{{ skill.years_of_experience }} yrs</span>
                </div>
              </div>
            </div>

            <div class="progress-bar">
              <div class="progress-inner" :style="{ width: skill.proficiency + '%' }" />
            </div>

            <div class="item-foot">
              <span class="detail-meta-links">
                {{ (skill.experience_notes ?? []).length }} Notes · {{ getSkillCertificateCount(skill) }} Certs
              </span>
              <span class="open-detail-cue">
                <span>Details</span>
                <AppIcon name="chevron-right" :size="12" />
              </span>
            </div>
          </article>
        </div>
        <div v-else class="card panel empty-panel">
          <p class="desc-text">No skills added yet.</p>
          <button type="button" class="btn btn-primary" @click="openCreate('skill')">
            <AppIcon name="plus" :size="14" /> Add Skill
          </button>
        </div>
      </template>
    </template>

    <!-- WORK EXPERIENCE -->
    <template v-else-if="activeNav === 'experiences'">
      <div class="view-head">
        <div>
          <div class="head-title-row">
            <h1 class="view-title">Work Experience</h1>
            <span class="count-pill">{{ experiences.length }}</span>
          </div>
          <p class="view-sub">Add, update, or remove career roles, leadership scope, and impact highlights.</p>
        </div>

        <button type="button" class="btn btn-primary" @click="openCreate('experience')">
          <AppIcon name="plus" :size="14" />
          <span>Add Experience</span>
        </button>
      </div>

      <div v-if="experiences.length" class="stack-col">
        <article v-for="exp in experiences" :key="exp.id" class="card panel">
          <div class="item-top">
            <div>
              <h3>{{ exp.position }} · {{ exp.company }}</h3>
              <p class="row-meta">
                {{ exp.start_date }} — {{ exp.is_current ? 'Present' : exp.end_date || 'N/A' }} · {{ exp.location }}
              </p>
            </div>

            <div class="crud-actions">
              <span class="pill-badge cap">{{ exp.work_mode }}</span>
              <template v-if="pendingDeleteKey === `exp-${exp.id}`">
                <button type="button" class="confirm-del-btn" @click="confirmDelete('experience', exp.id)">Delete</button>
                <button type="button" class="cancel-del-btn" @click="pendingDeleteKey = null">Cancel</button>
              </template>
              <template v-else>
                <button type="button" class="icon-action-btn" title="Edit experience" aria-label="Edit experience" @click="openEdit('experience', exp)">
                  <AppIcon name="edit" :size="13" />
                </button>
                <button type="button" class="icon-action-btn danger" title="Delete experience" aria-label="Delete experience" @click="requestDelete(`exp-${exp.id}`)">
                  <AppIcon name="trash" :size="13" />
                </button>
              </template>
            </div>
          </div>

          <p v-if="exp.description" class="desc-text">{{ exp.description }}</p>

          <ul v-if="exp.highlights.length" class="bullet-list">
            <li v-for="hl in exp.highlights" :key="hl">{{ hl }}</li>
          </ul>

          <div v-if="exp.tech_stack.length" class="tag-list">
            <span v-for="tech in exp.tech_stack" :key="tech" class="ticket-code">{{ tech }}</span>
          </div>
        </article>
      </div>
      <div v-else class="card panel empty-panel">
        <p class="desc-text">No work experiences recorded yet.</p>
        <button type="button" class="btn btn-primary" @click="openCreate('experience')">
          <AppIcon name="plus" :size="14" /> Add Work Experience
        </button>
      </div>
    </template>

    <!-- EDUCATION & CERTIFICATES -->
    <template v-else-if="activeNav === 'education'">
      <div class="view-head">
        <div>
          <h1 class="view-title">Education &amp; Certificates</h1>
          <p class="view-sub">Manage academic degrees and verified cloud/engineering credentials.</p>
        </div>

        <div class="head-actions">
          <button type="button" class="btn" @click="openCreate('certificate')">
            <AppIcon name="plus" :size="14" />
            <span>Add Certificate</span>
          </button>
          <button type="button" class="btn btn-primary" @click="openCreate('education')">
            <AppIcon name="plus" :size="14" />
            <span>Add Education</span>
          </button>
        </div>
      </div>

      <div class="grid-two">
        <!-- Education Column -->
        <div class="card panel">
          <div class="panel-head">
            <div class="head-title-row">
              <h3 class="section-heading">Education</h3>
              <span class="count-pill">{{ educationList.length }}</span>
            </div>
            <button type="button" class="mini-add-btn" @click="openCreate('education')">
              <AppIcon name="plus" :size="12" /> Add
            </button>
          </div>

          <div v-for="edu in educationList" :key="edu.id" class="event-box">
            <div class="event-top">
              <strong>{{ edu.degree }} — {{ edu.institution }}</strong>
              <div class="crud-actions">
                <template v-if="pendingDeleteKey === `edu-${edu.id}`">
                  <button type="button" class="confirm-del-btn" @click="confirmDelete('education', edu.id)">Delete</button>
                  <button type="button" class="cancel-del-btn" @click="pendingDeleteKey = null">Cancel</button>
                </template>
                <template v-else>
                  <button type="button" class="icon-action-btn" title="Edit education" aria-label="Edit education" @click="openEdit('education', edu)">
                    <AppIcon name="edit" :size="13" />
                  </button>
                  <button type="button" class="icon-action-btn danger" title="Delete education" aria-label="Delete education" @click="requestDelete(`edu-${edu.id}`)">
                    <AppIcon name="trash" :size="13" />
                  </button>
                </template>
              </div>
            </div>
            <p>{{ edu.field_of_study }}{{ edu.grade ? ` · ${edu.grade}` : '' }}</p>
            <p>{{ edu.start_date }} — {{ edu.is_current ? 'Present' : edu.end_date || 'N/A' }} · {{ edu.location }}</p>
          </div>

          <p v-if="!educationList.length" class="row-meta">No education entries yet.</p>
        </div>

        <!-- Certificates Column -->
        <div class="card panel">
          <div class="panel-head">
            <div class="head-title-row">
              <h3 class="section-heading">Certificates</h3>
              <span class="count-pill">{{ certificates.length }}</span>
            </div>
            <button type="button" class="mini-add-btn" @click="openCreate('certificate')">
              <AppIcon name="plus" :size="12" /> Add
            </button>
          </div>

          <div v-for="cert in certificates" :key="cert.id" class="event-box">
            <div class="event-top">
              <strong>{{ cert.name }}</strong>
              <div class="crud-actions">
                <template v-if="pendingDeleteKey === `cert-${cert.id}`">
                  <button type="button" class="confirm-del-btn" @click="confirmDelete('certificate', cert.id)">Delete</button>
                  <button type="button" class="cancel-del-btn" @click="pendingDeleteKey = null">Cancel</button>
                </template>
                <template v-else>
                  <button type="button" class="icon-action-btn" title="Edit certificate" aria-label="Edit certificate" @click="openEdit('certificate', cert)">
                    <AppIcon name="edit" :size="13" />
                  </button>
                  <button type="button" class="icon-action-btn danger" title="Delete certificate" aria-label="Delete certificate" @click="requestDelete(`cert-${cert.id}`)">
                    <AppIcon name="trash" :size="13" />
                  </button>
                </template>
              </div>
            </div>
            <p>
              {{ cert.issuing_organization }}
              <template v-if="cert.credential_id"> · <span class="mono">{{ cert.credential_id }}</span></template>
            </p>
            <div v-if="cert.skills.length" class="tag-list" style="margin-top: 6px;">
              <span v-for="s in cert.skills" :key="s" class="ticket-code">{{ s }}</span>
            </div>
          </div>

          <p v-if="!certificates.length" class="row-meta">No certificates added yet.</p>
        </div>
      </div>
    </template>

    <!-- MESSAGES -->
    <template v-else-if="activeNav === 'messages'">
      <div class="view-head">
        <div>
          <div class="head-title-row">
            <h1 class="view-title">Inbox Messages</h1>
            <span class="count-pill">{{ filteredContacts.length }}</span>
          </div>
          <p class="view-sub">Create notes/inquiries, update status or reply state, and remove messages.</p>
        </div>

        <div class="head-actions">
          <div class="filter-pills">
            <button
              v-for="tab in ['all', 'unread', 'read', 'replied', 'archived'] as const"
              :key="tab"
              type="button"
              class="pill-btn"
              :class="{ active: messageStatusFilter === tab }"
              @click="messageStatusFilter = tab"
            >
              {{ tab }}
            </button>
          </div>

          <button type="button" class="btn btn-primary" @click="openCreate('message')">
            <AppIcon name="plus" :size="14" />
            <span>New Message</span>
          </button>
        </div>
      </div>

      <div v-if="filteredContacts.length" class="stack-col">
        <article
          v-for="msg in filteredContacts"
          :key="msg.id"
          class="card panel msg-card"
          @click="markContactRead(msg.id)"
        >
          <div class="item-top">
            <div>
              <h3>{{ msg.name }} <span class="row-meta">({{ msg.company || msg.email }})</span></h3>
              <div class="msg-subject">{{ msg.subject }}</div>
            </div>

            <div class="crud-actions" @click.stop>
              <button
                type="button"
                class="pill-badge status-toggle-btn"
                :class="{ unread: msg.status === 'unread' }"
                title="Click to cycle message status"
                @click="cycleMessageStatus(msg)"
              >
                {{ msg.status }}
              </button>

              <template v-if="pendingDeleteKey === `msg-${msg.id}`">
                <button type="button" class="confirm-del-btn" @click="confirmDelete('message', msg.id)">Delete</button>
                <button type="button" class="cancel-del-btn" @click="pendingDeleteKey = null">Cancel</button>
              </template>
              <template v-else>
                <button type="button" class="icon-action-btn" title="Edit message" aria-label="Edit message" @click="openEdit('message', msg)">
                  <AppIcon name="edit" :size="13" />
                </button>
                <button type="button" class="icon-action-btn danger" title="Delete message" aria-label="Delete message" @click="requestDelete(`msg-${msg.id}`)">
                  <AppIcon name="trash" :size="13" />
                </button>
              </template>
            </div>
          </div>

          <p class="desc-text">{{ msg.message }}</p>
          <div class="item-foot">
            <span class="row-meta">{{ msg.received_label }} · {{ msg.location || 'Remote' }}</span>
            <span class="row-meta mono">{{ msg.email }}</span>
          </div>
        </article>
      </div>
      <div v-else class="card panel empty-panel">
        <p class="desc-text">No messages match this status filter.</p>
        <button type="button" class="btn btn-primary" @click="openCreate('message')">
          <AppIcon name="plus" :size="14" /> Log New Message
        </button>
      </div>
    </template>

    <!-- SETTINGS -->
    <template v-else-if="activeNav === 'settings'">
      <div class="view-head">
        <div>
          <h1 class="view-title">System Settings</h1>
          <p class="view-sub">Workspace preferences and REST API integration config.</p>
        </div>
      </div>
      <div class="card panel list-rows">
        <div v-for="item in settings" :key="item.id" class="list-row">
          <div class="row-main">
            <div class="row-title">{{ item.label }}</div>
            <div class="row-meta">{{ item.description }}</div>
          </div>
          <button
            v-if="item.type === 'boolean'"
            type="button"
            class="btn"
            @click="toggleSetting(item.id)"
          >
            {{ item.value === 'true' ? 'Enabled' : 'Disabled' }}
          </button>
          <span v-else class="ticket-code">{{ item.value }}</span>
        </div>
      </div>

      <div class="card panel">
        <div class="panel-head">
          <div>
            <h2 class="row-title">Account Security · Email &amp; Password Reset</h2>
            <p class="row-meta">
              Update your Laravel Sanctum login email or passphrase ({{ authMode === 'sanctum' ? 'Connected to Sanctum' : 'API offline' }}).
            </p>
          </div>
          <span class="ticket-code">{{ authEmail }}</span>
        </div>

        <form class="sec-form" @submit.prevent="saveCredentials">
          <div class="sec-grid">
            <label class="sec-field">
              <span>Login Email</span>
              <input v-model="credEmail" type="email" required placeholder="tongkhaiphort@gmail.com" />
            </label>
            <label class="sec-field">
              <span>Current Passphrase</span>
              <input v-model="credCurrentPassword" type="password" required placeholder="Required to confirm changes" />
            </label>
            <label class="sec-field">
              <span>New Passphrase (optional)</span>
              <input v-model="credNewPassword" type="password" placeholder="Leave blank to keep current" />
            </label>
            <label class="sec-field">
              <span>Confirm New Passphrase</span>
              <input v-model="credConfirmPassword" type="password" placeholder="Re-enter new passphrase" />
            </label>
          </div>

          <p v-if="credError" class="sec-msg err">{{ credError }}</p>
          <p v-if="credSuccess" class="sec-msg ok">{{ credSuccess }}</p>

          <div class="sec-actions">
            <button type="submit" class="btn btn-primary" :disabled="credSaving">
              {{ credSaving ? 'Updating...' : 'Update Email & Password' }}
            </button>
          </div>
        </form>
      </div>

      <!-- Telegram Bot Integration Card -->
      <div class="card panel">
        <div class="panel-head">
          <div class="tg-title-wrap">
            <span class="tg-brand-badge">
              <SocialBrandIcon name="telegram" :size="16" />
            </span>
            <div>
              <h2 class="row-title">Telegram Bot Integration · PO Assistant</h2>
              <p class="row-meta">
                Receive portfolio contact alerts, manage todos via <code>/add</code> &amp; <code>/tasks</code>, check 1-month life balance (<code>/month</code>), and get 1–2 day deadline reminders.
              </p>
            </div>
          </div>
          <div class="badge-group">
            <span
              class="ticket-code"
              :class="{ 'tg-ok-badge': tgStatus?.connection.linked }"
            >
              <template v-if="authMode !== 'sanctum'">API Offline</template>
              <template v-else-if="tgLoading">Checking...</template>
              <template v-else-if="tgStatus?.connection.linked">
                Linked {{ tgStatus.connection.telegram_username ? `@${tgStatus.connection.telegram_username}` : `(${tgStatus.connection.chat_id})` }}
              </template>
              <template v-else>Not Linked</template>
            </span>
            <button type="button" class="btn" :disabled="tgLoading || authMode !== 'sanctum'" @click="loadTelegramPanel">
              <AppIcon name="refresh" :size="13" />
              <span>Refresh</span>
            </button>
          </div>
        </div>

        <p v-if="authMode !== 'sanctum'" class="sec-msg err">
          Connect your frontend to the Laravel backend API (Sanctum) to link and configure Telegram Bot notifications.
        </p>

        <template v-else-if="tgStatus">
          <p v-if="!tgStatus.bot_configured" class="sec-msg err">
            Set <code>TELEGRAM_BOT_TOKEN</code> (and optional <code>TELEGRAM_BOT_USERNAME</code>, <code>TELEGRAM_WEBHOOK_SECRET</code>) in Render or <code>backend/.env</code>.
          </p>

          <div class="tg-actions-bar">
            <button type="button" class="btn btn-primary" :disabled="tgBusy" @click="handleGenerateLink">
              <AppIcon name="key" :size="13" />
              <span>Generate Link Code</span>
            </button>

            <a
              v-if="tgStatus.connection.deep_link"
              :href="tgStatus.connection.deep_link"
              target="_blank"
              rel="noopener noreferrer"
              class="btn"
            >
              <AppIcon name="external-link" :size="13" />
              <span>Open in Telegram</span>
            </a>

            <button
              type="button"
              class="btn"
              :disabled="tgBusy || !tgStatus.bot_configured || !tgStatus.connection.linked"
              @click="handleSendTgTest"
            >
              <span>Send Test Ping</span>
            </button>

            <button
              type="button"
              class="btn"
              :disabled="tgBusy || !tgStatus.bot_configured || !tgStatus.connection.linked"
              @click="handleSendTgDigest"
            >
              <span>Send Daily Brief</span>
            </button>

            <button
              type="button"
              class="btn"
              :disabled="tgBusy || !tgStatus.bot_configured"
              @click="handleRegisterWebhook"
            >
              <span>Register Webhook</span>
            </button>

            <button
              v-if="tgStatus.connection.linked"
              type="button"
              class="btn"
              :disabled="tgBusy"
              @click="handleDisconnectTg"
            >
              <span>Disconnect</span>
            </button>
          </div>

          <div v-if="tgStatus.connection.link_command" class="tg-link-box">
            <span class="row-meta">Send this command to your Telegram bot (expires in 30 min):</span>
            <div class="tg-code-row">
              <code class="mono tg-cmd">{{ tgStatus.connection.link_command }}</code>
              <button type="button" class="btn" @click="copyLinkCommand(tgStatus.connection.link_command)">
                Copy
              </button>
            </div>
          </div>

          <form class="tg-chatid-row" @submit.prevent="handleSaveManualChatId">
            <label class="sec-field tg-chatid-field">
              <span>Numeric Telegram Chat ID (optional — send /link codes in Telegram app, not here)</span>
              <input v-model="tgChatIdInput" type="text" class="mono" placeholder="e.g. 123456789" />
            </label>
            <button type="submit" class="btn" :disabled="tgBusy">Save Chat ID</button>
          </form>

          <div class="list-rows tg-prefs">
            <div class="list-row">
              <div class="row-main">
                <div class="row-title">Portfolio Contact Alerts</div>
                <div class="row-meta">Instant Telegram message with quick "Mark Read" button when a visitor submits your contact form.</div>
              </div>
              <button type="button" class="btn" :disabled="tgBusy" @click="handleToggleTgPref('notify_new_contact')">
                {{ tgStatus.connection.notify_new_contact ? 'Enabled' : 'Disabled' }}
              </button>
            </div>

            <div class="list-row">
              <div class="row-main">
                <div class="row-title">1–2 Day Deadline Alerts</div>
                <div class="row-meta">Send reminders to Telegram for tasks due today, tomorrow, or in 2 days (via <code>php artisan telegram:remind</code>).</div>
              </div>
              <button type="button" class="btn" :disabled="tgBusy" @click="handleToggleTgPref('notify_deadlines')">
                {{ tgStatus.connection.notify_deadlines ? 'Enabled' : 'Disabled' }}
              </button>
            </div>

            <div class="list-row">
              <div class="row-main">
                <div class="row-title">Daily Schedule &amp; Life Balance Brief</div>
                <div class="row-meta">Morning summary of your classes, active todos, and Body / Mindset / Daily Life balance.</div>
              </div>
              <button type="button" class="btn" :disabled="tgBusy" @click="handleToggleTgPref('notify_daily_summary')">
                {{ tgStatus.connection.notify_daily_summary ? 'Enabled' : 'Disabled' }}
              </button>
            </div>
          </div>

          <div class="tg-commands-help mono">
            Commands: /start · /help · /add · /addmany · /plan · /today · /tomorrow · /week · /month · /tasks · /done · /edit · /delete · /progress · /overdue · /reschedule · /repeat · /remind · /settings · /cancel
            <br />
            Local dev polling: <code>php artisan telegram:poll</code> · Webhook URL: <code>{{ tgStatus.webhook_endpoint }}</code>
          </div>
        </template>

        <p v-if="tgErr" class="sec-msg err">{{ tgErr }}</p>
        <p v-if="tgMsg" class="sec-msg ok">{{ tgMsg }}</p>
      </div>
    </template>
  </div>

  <!-- Shared Create / Edit Modal for Projects through Messages -->
  <CrudEntityModal :target="modalTarget" @close="modalTarget = null" />
</template>

<style scoped>
.subview-wrap {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.view-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}

.head-title-row {
  display: inline-flex;
  align-items: center;
  gap: 8px;
}

.head-actions {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.count-pill {
  padding: 2px 8px;
  border-radius: 999px;
  font-size: 11px;
  font-weight: 700;
  background: var(--accent-soft);
  color: var(--accent-text);
}

.view-title {
  font-size: 20px;
  font-weight: 700;
  letter-spacing: -0.02em;
}

.view-sub {
  font-size: 12.5px;
  color: var(--text-muted);
  margin-top: 2px;
}

.cards-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 14px;
}

.grid-two {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
}

.stack-col {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.item-card,
.panel {
  padding: 16px 18px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.empty-panel {
  align-items: center;
  text-align: center;
  padding: 28px;
}

.item-top,
.panel-head,
.item-foot,
.event-top,
.skill-title-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}

.badge-group,
.crud-actions,
.foot-right {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}

.card-subline {
  font-size: 11.5px;
  font-weight: 600;
  color: var(--text-muted);
  margin-top: -4px;
}

.item-card p,
.desc-text {
  font-size: 12.5px;
  color: var(--text-secondary);
}

.skill-pct {
  font-weight: 700;
  font-size: 12.5px;
  color: var(--accent-text);
}

.cap {
  text-transform: capitalize;
}

.progress-bar {
  width: 100%;
  height: 6px;
  border-radius: 999px;
  background: var(--bg-surface-subtle);
  overflow: hidden;
}

.progress-inner {
  height: 100%;
  background: linear-gradient(90deg, var(--accent-primary-hover) 0%, var(--accent-primary-top) 100%);
  transition: width 220ms var(--ease-out);
}

.filter-pills {
  display: flex;
  gap: 5px;
  flex-wrap: wrap;
}

.pill-btn {
  border: 1px solid var(--border-color);
  background: linear-gradient(180deg, var(--btn-bg-top) 0%, var(--btn-bg-bottom) 100%);
  border-radius: 7px;
  padding: 5px 11px;
  font-size: 11.5px;
  font-weight: 600;
  text-transform: capitalize;
  color: var(--text-secondary);
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.7),
    0 2px 0 var(--btn-lip);
  transition: transform 120ms var(--ease-out), box-shadow 120ms var(--ease-out), color 140ms ease;
}

@media (hover: hover) and (pointer: fine) {
  .pill-btn:hover {
    transform: translateY(-1px);
    color: var(--text-primary);
  }
}

.pill-btn:active {
  transform: scale(0.97);
}

.pill-btn.active {
  background: linear-gradient(180deg, var(--accent-primary-top) 0%, var(--accent-primary) 100%);
  color: var(--accent-primary-text);
  border-color: var(--accent-primary-lip);
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.3),
    0 2px 0 var(--accent-primary-lip),
    0 4px 10px var(--accent-primary-glow);
}

.icon-action-btn {
  width: 26px;
  height: 26px;
  border-radius: 7px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
  color: var(--text-muted);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  transition: color 130ms ease, border-color 130ms ease, background-color 130ms ease, transform 90ms ease;
}

@media (hover: hover) and (pointer: fine) {
  .icon-action-btn:hover {
    color: var(--accent-text);
    border-color: var(--accent-soft-border);
    background: var(--accent-soft);
  }

  .icon-action-btn.danger:hover {
    color: var(--danger-text);
    border-color: var(--danger-border);
    background: var(--danger-bg);
  }
}

.icon-action-btn:active {
  transform: scale(0.93);
}

.confirm-del-btn,
.cancel-del-btn {
  height: 24px;
  padding: 0 8px;
  border-radius: 6px;
  font-size: 11px;
  font-weight: 600;
}

.confirm-del-btn {
  border: 1px solid var(--danger-border);
  background: var(--danger-bg);
  color: var(--danger-text);
}

.cancel-del-btn {
  border: 1px solid var(--border-color);
  background: var(--bg-surface);
  color: var(--text-secondary);
}

.mini-add-btn {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  height: 26px;
  padding: 0 9px;
  border-radius: 7px;
  border: 1px solid var(--accent-soft-border);
  background: var(--accent-soft);
  color: var(--accent-text);
  font-size: 11.5px;
  font-weight: 600;
}

.live-link {
  color: var(--accent-text);
  display: inline-flex;
  align-items: center;
  padding: 3px;
}

.featured-tag-btn {
  font-size: 10.5px;
  font-weight: 600;
  padding: 2px 8px;
  border-radius: 999px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
  color: var(--text-muted);
}

.featured-tag-btn.active,
.featured-tag {
  font-size: 10.5px;
  font-weight: 600;
  padding: 2px 8px;
  border-radius: 999px;
  background: var(--success-bg);
  border: 1px solid var(--success-border);
  color: var(--success-text);
}

.list-rows {
  display: flex;
  flex-direction: column;
}

.list-row {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 0;
  border-bottom: 1px solid var(--border-subtle);
}

.list-row:last-child {
  border-bottom: none;
}

.row-main {
  flex: 1;
  min-width: 0;
}

.row-title {
  font-size: 13px;
  font-weight: 500;
}

.row-meta {
  font-size: 11.5px;
  color: var(--text-muted);
}

.section-heading {
  font-size: 14px;
  font-weight: 600;
}

.event-box {
  padding: 11px 12px;
  border-radius: 9px;
  background: var(--bg-surface-subtle);
  border: 1px solid var(--border-subtle);
  font-size: 12.5px;
}

.event-box p {
  font-size: 11.5px;
  color: var(--text-muted);
  margin-top: 3px;
}

.tag-list {
  display: flex;
  flex-wrap: wrap;
  gap: 5px;
}

.bullet-list {
  padding-left: 18px;
  font-size: 12.5px;
  color: var(--text-secondary);
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.msg-card {
  cursor: pointer;
}

.msg-subject {
  font-size: 12.5px;
  font-weight: 600;
  color: var(--text-secondary);
  margin-top: 2px;
}

.status-toggle-btn {
  border: 1px solid var(--border-color);
  text-transform: capitalize;
  cursor: pointer;
}

.pill-badge.unread {
  background: var(--danger-bg);
  border-color: var(--danger-border);
  color: var(--danger-text);
}

@media (max-width: 760px) {
  .grid-two {
    grid-template-columns: 1fr;
  }
}

.sr-only-input {
  position: absolute;
  width: 1px;
  height: 1px;
  opacity: 0;
  pointer-events: none;
}

.skill-grid-card {
  cursor: pointer;
  transition: transform 140ms var(--ease-out), border-color 140ms ease, box-shadow 140ms ease;
}

@media (hover: hover) and (pointer: fine) {
  .skill-grid-card:hover {
    transform: translateY(-2px);
    border-color: var(--accent-soft-border);
  }
}

.skill-card-identity {
  display: flex;
  align-items: center;
  gap: 12px;
}

.skill-thumb-btn {
  position: relative;
  width: 48px;
  height: 48px;
  border-radius: 12px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
  padding: 0;
  overflow: visible;
  flex-shrink: 0;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.skill-thumb-img {
  width: 100%;
  height: 100%;
  border-radius: 11px;
  object-fit: cover;
  display: block;
}

.skill-thumb-mono {
  width: 100%;
  height: 100%;
  border-radius: 11px;
  background: linear-gradient(145deg, #214e8a 0%, #0ea5e9 100%);
  color: #ffffff;
  font-size: 14px;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
}

.thumb-cam-badge {
  position: absolute;
  right: -4px;
  bottom: -4px;
  width: 18px;
  height: 18px;
  border-radius: 999px;
  background: var(--bg-surface);
  border: 1px solid var(--border-color);
  color: var(--accent-text);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 2px 5px rgba(15, 23, 42, 0.14);
}

.skill-title-copy {
  flex: 1;
  min-width: 0;
}

.skill-title-copy h3 {
  font-size: 14.5px;
  font-weight: 700;
  line-height: 1.25;
}

.skill-sub-meta {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 11.5px;
  color: var(--text-muted);
  margin-top: 2px;
}

.detail-meta-links {
  font-size: 11.5px;
  font-weight: 500;
  color: var(--text-muted);
}

.open-detail-cue {
  display: inline-flex;
  align-items: center;
  gap: 3px;
  font-size: 11.5px;
  font-weight: 600;
  color: var(--accent-text);
}

.sec-form {
  display: flex;
  flex-direction: column;
  gap: 12px;
  margin-top: 6px;
}

.sec-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.sec-field {
  display: flex;
  flex-direction: column;
  gap: 5px;
  font-size: 12px;
  font-weight: 600;
  color: var(--text-secondary);
}

.sec-field input {
  height: 38px;
  padding: 0 11px;
  border-radius: 9px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
  color: var(--text-primary);
  font-size: 13px;
  font-family: inherit;
}

.sec-msg {
  margin: 0;
  font-size: 12.5px;
  font-weight: 600;
}

.sec-msg.err {
  color: var(--danger-text);
}

.sec-msg.ok {
  color: var(--success-text);
}

.sec-actions {
  display: flex;
  justify-content: flex-end;
}

.tg-title-wrap {
  display: flex;
  align-items: center;
  gap: 10px;
}

.tg-brand-badge {
  width: 34px;
  height: 34px;
  border-radius: 10px;
  background: rgba(34, 158, 217, 0.14);
  border: 1px solid rgba(34, 158, 217, 0.34);
  color: #38bdf8;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.tg-ok-badge {
  color: var(--success-text);
  border-color: rgba(16, 185, 129, 0.4);
}

.tg-actions-bar {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.tg-link-box {
  padding: 10px 12px;
  border-radius: 10px;
  border: 1px solid rgba(59, 130, 246, 0.3);
  background: rgba(59, 130, 246, 0.08);
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.tg-code-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  flex-wrap: wrap;
}

.tg-cmd {
  font-size: 13px;
  font-weight: 700;
  color: var(--text-primary);
}

.tg-chatid-row {
  display: flex;
  align-items: flex-end;
  gap: 10px;
  flex-wrap: wrap;
}

.tg-chatid-field {
  flex: 1;
  min-width: 200px;
}

.tg-prefs {
  margin-top: 4px;
}

.tg-commands-help {
  padding: 10px 12px;
  border-radius: 9px;
  background: var(--bg-surface-subtle);
  border: 1px solid var(--border-color);
  font-size: 11px;
  line-height: 1.6;
  color: var(--text-muted);
}

@media (max-width: 720px) {
  .sec-grid {
    grid-template-columns: 1fr;
  }
}
</style>
