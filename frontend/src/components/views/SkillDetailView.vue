<script setup lang="ts">
import { computed, ref } from 'vue'
import { useDashboardState } from '@/composables/useDashboardState'
import type { Certificate, Experience, Skill, SkillExperienceNote } from '@/types/dashboard'
import AppIcon from '@/components/icons/AppIcon.vue'
import { triggerPoEvent } from '@/composables/usePoPet'

const props = defineProps<{
  skill: Skill
}>()

const emit = defineEmits<{
  back: []
  editSkill: [skill: Skill]
  createCertificate: [skillId: number]
  editCertificate: [cert: Certificate]
  createExperience: [skillId: number]
  editExperience: [exp: Experience]
}>()

const {
  experiences,
  certificates,
  updateSkill,
  deleteSkill,
  deleteExperience,
  uploadSkillImage,
  addSkillNote,
  updateSkillNote,
  deleteSkillNote,
  toggleSkillCertificate,
  toggleSkillExperience,
  notify,
} = useDashboardState()

const fileInputRef = ref<HTMLInputElement | null>(null)
const isDragOver = ref(false)
const isUploading = ref(false)
const confirmDeleteSkill = ref(false)
const showCertPicker = ref(false)
const showExpPicker = ref(false)
const deletingExpId = ref<number | null>(null)

// Add Note state
const isAddingNote = ref(false)
const noteError = ref('')
const newNote = ref({
  title: '',
  context: '',
  period: '',
  content: '',
})

// Edit Note state
const editingNoteId = ref<number | null>(null)
const editNoteDraft = ref({
  title: '',
  context: '',
  period: '',
  content: '',
})

function triggerImageUpload(): void {
  fileInputRef.value?.click()
}

async function handleImageFile(file: File | undefined): Promise<void> {
  if (!file || isUploading.value) return
  isUploading.value = true
  try {
    await uploadSkillImage(props.skill.id, file)
  } finally {
    isUploading.value = false
  }
}

async function onFileSelected(event: Event): Promise<void> {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  input.value = ''
  await handleImageFile(file)
}

async function onImageDrop(event: DragEvent): Promise<void> {
  isDragOver.value = false
  await handleImageFile(event.dataTransfer?.files?.[0])
}

function submitNewNote(): void {
  if (!newNote.value.title.trim() || !newNote.value.content.trim()) {
    noteError.value = 'Please enter a note title and description.'
    triggerPoEvent('error')
    return
  }
  addSkillNote(props.skill.id, newNote.value)
  newNote.value = { title: '', context: '', period: '', content: '' }
  noteError.value = ''
  isAddingNote.value = false
}

function startEditNote(note: SkillExperienceNote): void {
  editingNoteId.value = note.id
  editNoteDraft.value = {
    title: note.title,
    context: note.context,
    period: note.period,
    content: note.content,
  }
}

function saveEditedNote(noteId: number): void {
  if (!editNoteDraft.value.title.trim() || !editNoteDraft.value.content.trim()) return
  updateSkillNote(props.skill.id, noteId, {
    title: editNoteDraft.value.title.trim(),
    context: editNoteDraft.value.context.trim() || 'Project',
    period: editNoteDraft.value.period.trim() || 'Current',
    content: editNoteDraft.value.content.trim(),
  })
  editingNoteId.value = null
}

function confirmRemoveSkill(): void {
  deleteSkill(props.skill.id)
  emit('back')
}

function skillKeywords(skill: Skill): string[] {
  return skill.name
    .toLowerCase()
    .split(/[^a-z0-9+.#]+/)
    .map((w) => w.trim())
    .filter((w) => w.length >= 2)
}

const experienceNotes = computed(() => props.skill.experience_notes ?? [])

const relatedExperiences = computed(() => {
  const manualIds = new Set(props.skill.experience_ids ?? [])
  const keys = skillKeywords(props.skill)
  return experiences.value.filter((exp) => {
    if (manualIds.has(exp.id)) return true
    if (!keys.length) return false
    const haystack = `${exp.position} ${exp.description} ${exp.tech_stack.join(' ')}`.toLowerCase()
    return keys.some((k) => haystack.includes(k))
  })
})

function isExpManuallyLinked(expId: number): boolean {
  return (props.skill.experience_ids ?? []).includes(expId)
}

function confirmDeleteExp(expId: number): void {
  deletingExpId.value = null
  deleteExperience(expId)
}

const linkedCertificates = computed(() => {
  const manualIds = new Set(props.skill.certificate_ids ?? [])
  const keys = skillKeywords(props.skill)
  return certificates.value.filter((cert) => {
    if (manualIds.has(cert.id)) return true
    const haystack = `${cert.name} ${cert.skills.join(' ')}`.toLowerCase()
    return keys.some((k) => haystack.includes(k))
  })
})

function isManuallyLinked(certId: number): boolean {
  return (props.skill.certificate_ids ?? []).includes(certId)
}

function copyCredential(id: string | null): void {
  if (!id) return
  if (typeof navigator !== 'undefined' && navigator.clipboard?.writeText) {
    navigator.clipboard.writeText(id).catch(() => {})
  }
  notify(`Copied credential ID: ${id}`)
}
</script>

<template>
  <div class="skill-detail-wrap">
    <input
      ref="fileInputRef"
      type="file"
      accept="image/*"
      class="sr-only-input"
      aria-label="Upload skill image"
      @change="onFileSelected"
    />

    <!-- Top Back & Action Bar -->
    <div class="detail-topbar">
      <button type="button" class="btn back-btn" @click="emit('back')">
        <AppIcon name="chevron-left" :size="15" />
        <span>Back to Skills</span>
      </button>

      <div class="top-actions">
        <button type="button" class="btn" @click="triggerImageUpload">
          <AppIcon name="camera" :size="13" />
          <span>{{ skill.image_url ? 'Change Image' : 'Upload Image' }}</span>
        </button>

        <button type="button" class="btn" @click="emit('editSkill', skill)">
          <AppIcon name="edit" :size="13" />
          <span>Edit Skill</span>
        </button>

        <template v-if="confirmDeleteSkill">
          <button type="button" class="btn danger-solid" @click="confirmRemoveSkill">
            Confirm Delete
          </button>
          <button type="button" class="btn" @click="confirmDeleteSkill = false">
            Cancel
          </button>
        </template>
        <button
          v-else
          type="button"
          class="btn danger-outline"
          title="Delete this skill"
          @click="confirmDeleteSkill = true"
        >
          <AppIcon name="trash" :size="13" />
        </button>
      </div>
    </div>

    <!-- SKILL HERO HEADER CARD WITH LARGE IMAGE UPLOAD -->
    <section class="card skill-hero-card">
      <button
        type="button"
        class="skill-hero-image-box"
        :class="{ 'drag-over': isDragOver }"
        title="Click or drag & drop an image for this skill"
        @click="triggerImageUpload"
        @dragover.prevent="isDragOver = true"
        @dragleave="isDragOver = false"
        @drop.prevent="onImageDrop"
      >
        <img
          v-if="skill.image_url"
          :src="skill.image_url"
          :alt="skill.name"
          class="hero-skill-img"
        />
        <div v-else class="hero-skill-emblem">
          <span>{{ skill.name.slice(0, 2).toUpperCase() }}</span>
        </div>

        <div class="image-hover-scrim">
          <AppIcon name="camera" :size="20" />
          <span>{{ isUploading ? 'Uploading...' : skill.image_url ? 'Replace' : 'Upload Image' }}</span>
        </div>
      </button>

      <div class="skill-hero-meta">
        <div class="hero-badges-row">
          <span class="pill-badge">{{ skill.category_name }}</span>
          <span class="pill-badge level-badge">{{ skill.level }}</span>
          <span v-if="skill.is_featured" class="featured-pill">Core Skill</span>
        </div>

        <h1 class="detail-title">{{ skill.name }}</h1>

        <div class="proficiency-summary">
          <div class="prof-labels">
            <span>{{ skill.years_of_experience }} years hands-on experience</span>
            <strong class="mono prof-val">{{ skill.proficiency }}% Proficiency</strong>
          </div>
          <div class="progress-bar large">
            <div class="progress-inner" :style="{ width: skill.proficiency + '%' }" />
          </div>
        </div>

        <div v-if="skill.image_url" class="img-quick-links">
          <button
            type="button"
            class="text-link danger"
            @click="updateSkill(skill.id, { image_url: null })"
          >
            Remove uploaded image
          </button>
        </div>
      </div>
    </section>

    <!-- TWO-COLUMN WORKSPACE: EXPERIENCE NOTES (LEFT) + CERTIFICATES (RIGHT) -->
    <div class="detail-grid">
      <!-- LEFT: EXPERIENCE NOTES + RELATED WORK HISTORY -->
      <div class="detail-col">
        <section class="card section-panel">
          <div class="panel-head">
            <div class="head-left-group">
              <AppIcon name="briefcase" :size="16" class="accent-icon" />
              <h2 class="panel-title">Experience Notes</h2>
              <span class="count-pill">{{ experienceNotes.length }}</span>
            </div>

            <button
              type="button"
              class="btn btn-primary compact-btn"
              @click="isAddingNote = !isAddingNote; noteError = ''"
            >
              <AppIcon :name="isAddingNote ? 'close' : 'plus'" :size="13" />
              <span>{{ isAddingNote ? 'Close' : 'Add Note' }}</span>
            </button>
          </div>

          <!-- Add Experience Note Form -->
          <div v-if="isAddingNote" class="note-composer">
            <p v-if="noteError" class="inline-error-box">{{ noteError }}</p>
            <div class="composer-grid">
              <label class="field">
                <span class="field-label">Note Title / Project *</span>
                <input
                  v-model="newNote.title"
                  type="text"
                  class="field-input"
                  placeholder="e.g. Scaled production Vue 3 SPA"
                />
              </label>

              <label class="field">
                <span class="field-label">Company / Context</span>
                <input
                  v-model="newNote.context"
                  type="text"
                  class="field-input"
                  placeholder="e.g. Veridian Cloud"
                />
              </label>

              <label class="field full-span">
                <span class="field-label">Timeframe / Period</span>
                <input
                  v-model="newNote.period"
                  type="text"
                  class="field-input"
                  placeholder="e.g. 2024 – Present"
                />
              </label>

              <label class="field full-span">
                <span class="field-label">Experience Details &amp; Key Outcomes *</span>
                <textarea
                  v-model="newNote.content"
                  rows="3"
                  class="field-input"
                  placeholder="Document how you applied this skill, architecture decisions, performance wins..."
                />
              </label>
            </div>

            <div class="composer-actions">
              <button type="button" class="btn compact-btn" @click="isAddingNote = false">Cancel</button>
              <button type="button" class="btn btn-primary compact-btn" @click="submitNewNote">
                <AppIcon name="check" :size="13" />
                <span>Save Note</span>
              </button>
            </div>
          </div>

          <!-- Saved Notes List -->
          <div v-if="experienceNotes.length" class="notes-list">
            <article v-for="note in experienceNotes" :key="note.id" class="note-card">
              <template v-if="editingNoteId === note.id">
                <div class="composer-grid">
                  <label class="field">
                    <span class="field-label">Title</span>
                    <input v-model="editNoteDraft.title" type="text" class="field-input" />
                  </label>
                  <label class="field">
                    <span class="field-label">Context</span>
                    <input v-model="editNoteDraft.context" type="text" class="field-input" />
                  </label>
                  <label class="field full-span">
                    <span class="field-label">Period</span>
                    <input v-model="editNoteDraft.period" type="text" class="field-input" />
                  </label>
                  <label class="field full-span">
                    <span class="field-label">Experience Details</span>
                    <textarea v-model="editNoteDraft.content" rows="3" class="field-input" />
                  </label>
                </div>
                <div class="composer-actions" style="margin-top: 8px;">
                  <button type="button" class="btn compact-btn" @click="editingNoteId = null">Cancel</button>
                  <button type="button" class="btn btn-primary compact-btn" @click="saveEditedNote(note.id)">
                    Save
                  </button>
                </div>
              </template>

              <template v-else>
                <div class="note-top">
                  <div>
                    <h3 class="note-title">{{ note.title }}</h3>
                    <div class="note-meta">
                      <span>{{ note.context }}</span>
                      <span>·</span>
                      <span>{{ note.period }}</span>
                    </div>
                  </div>
                  <div class="note-actions">
                    <button
                      type="button"
                      class="icon-action-btn"
                      title="Edit note"
                      aria-label="Edit note"
                      @click="startEditNote(note)"
                    >
                      <AppIcon name="edit" :size="12" />
                    </button>
                    <button
                      type="button"
                      class="icon-action-btn danger"
                      title="Delete note"
                      aria-label="Delete note"
                      @click="deleteSkillNote(skill.id, note.id)"
                    >
                      <AppIcon name="trash" :size="12" />
                    </button>
                  </div>
                </div>
                <p class="note-body">{{ note.content }}</p>
              </template>
            </article>
          </div>
          <p v-else class="empty-hint">
            No custom experience notes yet. Click <strong>Add Note</strong> above to document how you used {{ skill.name }}.
          </p>
        </section>

        <!-- Editable & Linkable Work Experience History -->
        <section class="card section-panel">
          <div class="panel-head">
            <div class="head-left-group">
              <AppIcon name="sparkles" :size="15" class="accent-icon" />
              <h2 class="panel-title">Applied in Work Experience</h2>
              <span class="count-pill">{{ relatedExperiences.length }}</span>
            </div>

            <div class="cert-head-actions">
              <button
                type="button"
                class="btn compact-btn"
                @click="showExpPicker = !showExpPicker"
              >
                {{ showExpPicker ? 'Done' : 'Link Existing' }}
              </button>
              <button
                type="button"
                class="btn btn-primary compact-btn"
                @click="emit('createExperience', skill.id)"
              >
                <AppIcon name="plus" :size="13" />
                <span>New Role</span>
              </button>
            </div>
          </div>

          <div v-if="showExpPicker" class="cert-picker-box">
            <div class="picker-title">Select work experience roles where you applied {{ skill.name }}:</div>
            <label v-for="exp in experiences" :key="exp.id" class="picker-row">
              <input
                type="checkbox"
                :checked="isExpManuallyLinked(exp.id)"
                @change="toggleSkillExperience(skill.id, exp.id)"
              />
              <span>{{ exp.position }} — <em>{{ exp.company }}</em></span>
            </label>
          </div>

          <div v-if="relatedExperiences.length" class="exp-list">
            <article v-for="exp in relatedExperiences" :key="exp.id" class="exp-ref-item">
              <div class="exp-ref-head">
                <div>
                  <strong>{{ exp.position }} · {{ exp.company }}</strong>
                  <div class="note-meta">
                    <span>{{ exp.start_date }} — {{ exp.is_current ? 'Present' : exp.end_date || 'N/A' }}</span>
                    <span>·</span>
                    <span>{{ exp.location }}</span>
                  </div>
                </div>

                <div class="note-actions">
                  <span class="pill-badge level-badge">{{ exp.work_mode }}</span>
                  <template v-if="deletingExpId === exp.id">
                    <button type="button" class="confirm-del-btn" @click="confirmDeleteExp(exp.id)">Delete</button>
                    <button type="button" class="cancel-del-btn" @click="deletingExpId = null">Cancel</button>
                  </template>
                  <template v-else>
                    <button
                      type="button"
                      class="icon-action-btn"
                      title="Edit work experience"
                      aria-label="Edit work experience"
                      @click="emit('editExperience', exp)"
                    >
                      <AppIcon name="edit" :size="12" />
                    </button>
                    <button
                      v-if="isExpManuallyLinked(exp.id)"
                      type="button"
                      class="icon-action-btn danger"
                      title="Unlink from skill"
                      aria-label="Unlink from skill"
                      @click="toggleSkillExperience(skill.id, exp.id)"
                    >
                      <AppIcon name="close" :size="12" />
                    </button>
                    <button
                      type="button"
                      class="icon-action-btn danger"
                      title="Delete work experience"
                      aria-label="Delete work experience"
                      @click="deletingExpId = exp.id"
                    >
                      <AppIcon name="trash" :size="12" />
                    </button>
                  </template>
                </div>
              </div>

              <p v-if="exp.description" class="exp-ref-desc">{{ exp.description }}</p>

              <div v-if="exp.tech_stack.length" class="tag-list">
                <span v-for="tech in exp.tech_stack" :key="tech" class="ticket-code">{{ tech }}</span>
              </div>
            </article>
          </div>
          <p v-else class="empty-hint">
            No Work Experience roles linked to {{ skill.name }} yet. Click <strong>Link Existing</strong> or <strong>New Role</strong> above.
          </p>
        </section>
      </div>

      <!-- RIGHT: CERTIFICATES FOR THIS SKILL -->
      <div class="detail-col">
        <section class="card section-panel">
          <div class="panel-head">
            <div class="head-left-group">
              <AppIcon name="graduation" :size="16" class="accent-icon" />
              <h2 class="panel-title">Certificates</h2>
              <span class="count-pill">{{ linkedCertificates.length }}</span>
            </div>

            <div class="cert-head-actions">
              <button
                type="button"
                class="btn compact-btn"
                @click="showCertPicker = !showCertPicker"
              >
                {{ showCertPicker ? 'Done' : 'Link Existing' }}
              </button>
              <button
                type="button"
                class="btn btn-primary compact-btn"
                @click="emit('createCertificate', skill.id)"
              >
                <AppIcon name="plus" :size="13" />
                <span>New Cert</span>
              </button>
            </div>
          </div>

          <!-- Link Existing Certificate Checklist -->
          <div v-if="showCertPicker" class="cert-picker-box">
            <div class="picker-title">Select certificates to display on this skill:</div>
            <label v-for="cert in certificates" :key="cert.id" class="picker-row">
              <input
                type="checkbox"
                :checked="isManuallyLinked(cert.id)"
                @change="toggleSkillCertificate(skill.id, cert.id)"
              />
              <span>{{ cert.name }} — <em>{{ cert.issuing_organization }}</em></span>
            </label>
          </div>

          <!-- Displayed Certificates List -->
          <div v-if="linkedCertificates.length" class="certs-list">
            <article v-for="cert in linkedCertificates" :key="cert.id" class="cert-card">
              <img
                v-if="cert.image_url"
                :src="cert.image_url"
                :alt="cert.name"
                class="cert-banner-img"
              />

              <div class="cert-card-top">
                <div>
                  <h3 class="cert-title">{{ cert.name }}</h3>
                  <div class="cert-issuer">{{ cert.issuing_organization }} · Issued {{ cert.issue_date }}</div>
                </div>

                <div class="note-actions">
                  <button
                    type="button"
                    class="icon-action-btn"
                    title="Edit certificate"
                    aria-label="Edit certificate"
                    @click="emit('editCertificate', cert)"
                  >
                    <AppIcon name="edit" :size="12" />
                  </button>
                  <button
                    v-if="isManuallyLinked(cert.id)"
                    type="button"
                    class="icon-action-btn danger"
                    title="Unlink from skill"
                    aria-label="Unlink from skill"
                    @click="toggleSkillCertificate(skill.id, cert.id)"
                  >
                    <AppIcon name="close" :size="12" />
                  </button>
                </div>
              </div>

              <div class="cert-meta-row">
                <button
                  v-if="cert.credential_id"
                  type="button"
                  class="cred-chip mono"
                  title="Copy credential ID"
                  @click="copyCredential(cert.credential_id)"
                >
                  ID: {{ cert.credential_id }}
                </button>
                <span class="pill-badge">{{ cert.does_not_expire ? 'No Expiration' : 'Verified' }}</span>
              </div>

              <div v-if="cert.skills.length" class="tag-list">
                <span v-for="tag in cert.skills" :key="tag" class="ticket-code">{{ tag }}</span>
              </div>
            </article>
          </div>
          <p v-else class="empty-hint">
            No certificates linked to {{ skill.name }} yet. Click <strong>Link Existing</strong> or <strong>New Cert</strong> above.
          </p>
        </section>
      </div>
    </div>
  </div>
</template>

<style scoped>
.skill-detail-wrap {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.sr-only-input {
  position: absolute;
  width: 1px;
  height: 1px;
  opacity: 0;
  pointer-events: none;
}

.detail-topbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}

.top-actions,
.cert-head-actions {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.compact-btn {
  height: 30px;
  padding: 0 11px;
  font-size: 12px;
}

.danger-outline {
  color: var(--danger-text);
  border-color: var(--danger-border);
}

.danger-solid {
  background: var(--danger-text);
  border-color: var(--danger-lip);
  color: #ffffff;
}

/* HERO CARD */
.skill-hero-card {
  padding: 20px 22px;
  display: flex;
  align-items: center;
  gap: 22px;
  flex-wrap: wrap;
}

.skill-hero-image-box {
  position: relative;
  width: 124px;
  height: 124px;
  border-radius: 18px;
  border: 2px dashed var(--border-color);
  background: var(--bg-surface-subtle);
  padding: 0;
  overflow: hidden;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  transition: border-color 140ms ease, transform 140ms var(--ease-out), box-shadow 140ms ease;
}

.skill-hero-image-box:has(img) {
  border-style: solid;
  border-color: var(--accent-soft-border);
  box-shadow: 0 10px 24px -8px rgba(14, 74, 128, 0.18);
}

@media (hover: hover) and (pointer: fine) {
  .skill-hero-image-box:hover {
    border-color: var(--accent-primary);
    transform: translateY(-2px);
  }
}

.skill-hero-image-box.drag-over {
  border-color: var(--accent-primary);
  box-shadow: 0 0 0 4px var(--accent-primary-glow);
}

.hero-skill-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

.hero-skill-emblem {
  width: 100%;
  height: 100%;
  background: linear-gradient(145deg, #1e4b86 0%, #2563eb 55%, #38bdf8 100%);
  color: #ffffff;
  font-size: 32px;
  font-weight: 700;
  display: flex;
  align-items: center;
  justify-content: center;
}

.image-hover-scrim {
  position: absolute;
  inset: 0;
  background: rgba(12, 35, 68, 0.58);
  color: #ffffff;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 4px;
  font-size: 11.5px;
  font-weight: 600;
  opacity: 0;
  transition: opacity 140ms ease;
}

.skill-hero-image-box:hover .image-hover-scrim,
.skill-hero-image-box.drag-over .image-hover-scrim {
  opacity: 1;
}

.skill-hero-meta {
  flex: 1;
  min-width: 220px;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.hero-badges-row {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
}

.level-badge {
  text-transform: capitalize;
}

.featured-pill {
  font-size: 11px;
  font-weight: 600;
  padding: 2px 8px;
  border-radius: 999px;
  background: var(--success-bg);
  border: 1px solid var(--success-border);
  color: var(--success-text);
}

.detail-title {
  font-size: clamp(1.3rem, 2vw, 1.6rem);
  font-weight: 700;
  letter-spacing: -0.025em;
  color: var(--text-primary);
}

.proficiency-summary {
  display: flex;
  flex-direction: column;
  gap: 6px;
  max-width: 480px;
}

.prof-labels {
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 12.5px;
  color: var(--text-muted);
}

.prof-val {
  color: var(--accent-text);
}

.progress-bar.large {
  width: 100%;
  height: 8px;
  border-radius: 999px;
  background: var(--bg-surface-subtle);
  overflow: hidden;
}

.progress-inner {
  height: 100%;
  background: linear-gradient(90deg, var(--accent-primary-hover) 0%, var(--accent-primary-top) 100%);
}

.text-link {
  border: none;
  background: transparent;
  padding: 0;
  font-size: 11.5px;
  font-weight: 600;
}

.text-link.danger {
  color: var(--danger-text);
}

/* DETAIL GRID */
.detail-grid {
  display: grid;
  grid-template-columns: minmax(0, 1.3fr) minmax(300px, 1fr);
  gap: 16px;
  align-items: start;
}

.detail-col {
  display: flex;
  flex-direction: column;
  gap: 16px;
  min-width: 0;
}

.section-panel {
  padding: 18px 20px;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.panel-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  flex-wrap: wrap;
}

.head-left-group {
  display: inline-flex;
  align-items: center;
  gap: 8px;
}

.accent-icon {
  color: var(--accent-text);
}

.panel-title {
  font-size: 15.5px;
  font-weight: 700;
}

.count-pill {
  padding: 1px 8px;
  border-radius: 999px;
  font-size: 11px;
  font-weight: 700;
  background: var(--accent-soft);
  color: var(--accent-text);
}

/* NOTE COMPOSER & CARDS */
.note-composer {
  padding: 14px;
  border-radius: 12px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.inline-error-box {
  padding: 7px 10px;
  border-radius: 7px;
  background: var(--danger-bg);
  color: var(--danger-text);
  font-size: 12px;
  font-weight: 600;
}

.composer-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px;
}

.full-span {
  grid-column: 1 / -1;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.field-label {
  font-size: 11px;
  font-weight: 600;
  color: var(--text-secondary);
}

.field-input {
  width: 100%;
  box-sizing: border-box;
  padding: 7px 10px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface);
  font-size: 12.5px;
  outline: none;
}

.field-input:focus {
  border-color: var(--accent-primary);
  box-shadow: 0 0 0 3px var(--accent-primary-glow);
}

.composer-actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
}

.notes-list,
.exp-list,
.certs-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.note-card,
.exp-ref-item,
.cert-card {
  padding: 13px 14px;
  border-radius: 11px;
  border: 1px solid var(--border-subtle);
  background: var(--bg-surface-subtle);
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.note-top,
.exp-ref-head,
.cert-card-top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 10px;
}

.note-title,
.cert-title {
  font-size: 13.5px;
  font-weight: 700;
  color: var(--text-primary);
}

.note-meta,
.cert-issuer {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 11.5px;
  color: var(--text-muted);
  margin-top: 2px;
}

.note-body,
.exp-ref-desc {
  font-size: 12.5px;
  line-height: 1.5;
  color: var(--text-secondary);
}

.note-actions {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  flex-shrink: 0;
}

.icon-action-btn {
  width: 26px;
  height: 26px;
  border-radius: 7px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface);
  color: var(--text-muted);
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

@media (hover: hover) and (pointer: fine) {
  .icon-action-btn:hover {
    color: var(--accent-text);
    border-color: var(--accent-soft-border);
  }

  .icon-action-btn.danger:hover {
    color: var(--danger-text);
    border-color: var(--danger-border);
  }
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

/* CERTIFICATES */
.cert-picker-box {
  padding: 12px;
  border-radius: 10px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.picker-title {
  font-size: 12px;
  font-weight: 600;
  color: var(--text-secondary);
}

.picker-row {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 12px;
  cursor: pointer;
}

.cert-banner-img {
  width: 100%;
  max-height: 160px;
  object-fit: cover;
  border-radius: 8px;
  border: 1px solid var(--border-subtle);
}

.cert-meta-row {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.cred-chip {
  padding: 2px 8px;
  border-radius: 6px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface);
  color: var(--text-secondary);
  font-size: 11px;
}

.tag-list {
  display: flex;
  flex-wrap: wrap;
  gap: 5px;
}

.empty-hint {
  font-size: 12.5px;
  color: var(--text-muted);
  padding: 6px 0;
}

@media (max-width: 960px) {
  .detail-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 640px) {
  .composer-grid {
    grid-template-columns: 1fr;
  }
}
</style>
