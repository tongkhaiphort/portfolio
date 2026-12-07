<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { useDashboardState } from '@/composables/useDashboardState'
import type {
  Certificate,
  ContactMessage,
  Education,
  Experience,
  Project,
  Skill,
} from '@/types/dashboard'
import AppIcon from '@/components/icons/AppIcon.vue'
import { triggerPoEvent } from '@/composables/usePoPet'

export type CrudEntityKind =
  | 'project'
  | 'skill'
  | 'experience'
  | 'education'
  | 'certificate'
  | 'message'

export interface CrudModalTarget {
  kind: CrudEntityKind
  mode: 'create' | 'edit'
  item?: Project | Skill | Experience | Education | Certificate | ContactMessage | null
  linkToSkillId?: number | null
  prefillTech?: string
}

const props = defineProps<{
  target: CrudModalTarget | null
}>()

const emit = defineEmits<{
  close: []
}>()

const {
  encodeUploadedImage,
  addProject,
  updateProject,
  addSkill,
  updateSkill,
  addExperience,
  updateExperience,
  addEducation,
  updateEducation,
  addCertificate,
  updateCertificate,
  addContactMessage,
  updateContactMessage,
} = useDashboardState()

const formError = ref('')
const modalFileInputRef = ref<HTMLInputElement | null>(null)
const isImageDragOver = ref(false)

// Unified field state per entity kind (only relevant fields shown per kind)
const projectForm = ref({
  title: '',
  summary: '',
  description: '',
  client_name: '',
  role: '',
  version: 'v1.0',
  status: 'completed' as Project['status'],
  tech_stack: '',
  live_url: '',
  repository_url: '',
  is_featured: false,
})

const skillForm = ref({
  name: '',
  category_name: 'Frontend',
  proficiency: 85,
  level: 'advanced' as Skill['level'],
  years_of_experience: 3,
  is_featured: false,
  image_url: '',
})

const expForm = ref({
  position: '',
  company: '',
  employment_type: 'Full-Time',
  location: 'San Francisco, CA',
  work_mode: 'hybrid' as Experience['work_mode'],
  start_date: '2024-01-01',
  end_date: '',
  is_current: true,
  description: '',
  highlights: '',
  tech_stack: '',
})

const eduForm = ref({
  degree: '',
  institution: '',
  field_of_study: '',
  location: '',
  grade: '',
  start_date: '2020-09-01',
  end_date: '2024-06-01',
  is_current: false,
  activities: '',
})

const certForm = ref({
  name: '',
  issuing_organization: '',
  credential_id: '',
  issue_date: '2025-03-01',
  does_not_expire: false,
  skills: '',
  image_url: '',
})

const msgForm = ref({
  name: '',
  email: '',
  company: '',
  location: 'San Francisco, CA',
  subject: '',
  status: 'unread' as ContactMessage['status'],
  message: '',
})

function splitCsv(raw: string): string[] {
  return raw
    .split(',')
    .map((s) => s.trim())
    .filter(Boolean)
}

watch(
  () => props.target,
  (next) => {
    formError.value = ''
    if (!next) return

    if (next.kind === 'project') {
      const p = next.item as Project | undefined
      projectForm.value = {
        title: p?.title ?? '',
        summary: p?.summary ?? '',
        description: p?.description ?? '',
        client_name: p?.client_name ?? 'Personal',
        role: p?.role ?? 'Lead Engineer',
        version: p?.version ?? 'v1.0',
        status: p?.status ?? 'completed',
        tech_stack: p?.tech_stack.join(', ') ?? 'Vue 3, TypeScript',
        live_url: p?.live_url ?? '',
        repository_url: p?.repository_url ?? '',
        is_featured: p?.is_featured ?? false,
      }
    } else if (next.kind === 'skill') {
      const s = next.item as Skill | undefined
      skillForm.value = {
        name: s?.name ?? '',
        category_name: s?.category_name ?? 'Frontend',
        proficiency: s?.proficiency ?? 85,
        level: s?.level ?? 'advanced',
        years_of_experience: s?.years_of_experience ?? 3,
        is_featured: s?.is_featured ?? false,
        image_url: s?.image_url ?? '',
      }
    } else if (next.kind === 'experience') {
      const e = next.item as Experience | undefined
      expForm.value = {
        position: e?.position ?? '',
        company: e?.company ?? '',
        employment_type: e?.employment_type ?? 'Full-Time',
        location: e?.location ?? 'Remote',
        work_mode: e?.work_mode ?? 'remote',
        start_date: e?.start_date ?? '2024-01-01',
        end_date: e?.end_date ?? '',
        is_current: e?.is_current ?? true,
        description: e?.description ?? '',
        highlights: e?.highlights.join('\n') ?? '',
        tech_stack: e?.tech_stack.join(', ') ?? (next.prefillTech || 'Vue 3, Laravel'),
      }
    } else if (next.kind === 'education') {
      const ed = next.item as Education | undefined
      eduForm.value = {
        degree: ed?.degree ?? '',
        institution: ed?.institution ?? '',
        field_of_study: ed?.field_of_study ?? '',
        location: ed?.location ?? '',
        grade: ed?.grade ?? '',
        start_date: ed?.start_date ?? '2020-09-01',
        end_date: ed?.end_date ?? '',
        is_current: ed?.is_current ?? false,
        activities: ed?.activities.join(', ') ?? '',
      }
    } else if (next.kind === 'certificate') {
      const c = next.item as Certificate | undefined
      certForm.value = {
        name: c?.name ?? '',
        issuing_organization: c?.issuing_organization ?? '',
        credential_id: c?.credential_id ?? '',
        issue_date: c?.issue_date ?? '2025-03-01',
        does_not_expire: c?.does_not_expire ?? false,
        skills: c?.skills.join(', ') ?? (next.prefillTech || ''),
        image_url: c?.image_url ?? '',
      }
    } else if (next.kind === 'message') {
      const m = next.item as ContactMessage | undefined
      msgForm.value = {
        name: m?.name ?? '',
        email: m?.email ?? '',
        company: m?.company ?? '',
        location: m?.location ?? 'San Francisco, CA',
        subject: m?.subject ?? '',
        status: m?.status ?? 'unread',
        message: m?.message ?? '',
      }
    }
  },
  { immediate: true },
)

async function processModalImage(file: File | undefined): Promise<void> {
  if (!file || !props.target) return
  const dataUrl = await encodeUploadedImage(file, { cropSquare: false, maxSize: 720 })
  if (!dataUrl) return
  if (props.target.kind === 'skill') skillForm.value.image_url = dataUrl
  else if (props.target.kind === 'certificate') certForm.value.image_url = dataUrl
}

function triggerModalImageUpload(): void {
  modalFileInputRef.value?.click()
}

async function onModalImageSelected(event: Event): Promise<void> {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  input.value = ''
  await processModalImage(file)
}

async function onModalImageDrop(event: DragEvent): Promise<void> {
  isImageDragOver.value = false
  await processModalImage(event.dataTransfer?.files?.[0])
}

const modalHeading = computed(() => {
  if (!props.target) return ''
  const verb = props.target.mode === 'create' ? 'Create' : 'Edit'
  const nouns: Record<CrudEntityKind, string> = {
    project: 'Project',
    skill: 'Skill',
    experience: 'Work Experience',
    education: 'Education',
    certificate: 'Certificate',
    message: 'Message',
  }
  return `${verb} ${nouns[props.target.kind]}`
})

function handleSubmit(): void {
  if (!props.target) return
  const { kind, mode, item } = props.target
  formError.value = ''

  if (kind === 'project') {
    if (!projectForm.value.title.trim()) {
      formError.value = 'Project title is required.'
      triggerPoEvent('error')
      return
    }
    const payload = {
      title: projectForm.value.title.trim(),
      summary: projectForm.value.summary.trim() || 'Portfolio engineering project.',
      description: projectForm.value.description.trim() || projectForm.value.summary.trim(),
      client_name: projectForm.value.client_name.trim() || 'Personal',
      role: projectForm.value.role.trim() || 'Lead Engineer',
      version: projectForm.value.version.trim() || 'v1.0',
      status: projectForm.value.status,
      tech_stack: splitCsv(projectForm.value.tech_stack),
      live_url: projectForm.value.live_url.trim() || null,
      repository_url: projectForm.value.repository_url.trim() || null,
      is_featured: projectForm.value.is_featured,
    }
    if (mode === 'create') addProject(payload)
    else if (item) updateProject(item.id, payload)
  } else if (kind === 'skill') {
    if (!skillForm.value.name.trim()) {
      formError.value = 'Skill name is required.'
      triggerPoEvent('error')
      return
    }
    const payload = {
      name: skillForm.value.name.trim(),
      category_name: skillForm.value.category_name.trim() || 'General',
      proficiency: Number(skillForm.value.proficiency) || 80,
      level: skillForm.value.level,
      years_of_experience: Number(skillForm.value.years_of_experience) || 1,
      is_featured: skillForm.value.is_featured,
      image_url: skillForm.value.image_url.trim() || null,
    }
    if (mode === 'create') addSkill(payload)
    else if (item) updateSkill(item.id, payload)
  } else if (kind === 'experience') {
    if (!expForm.value.position.trim() || !expForm.value.company.trim()) {
      formError.value = 'Position and Company are required.'
      triggerPoEvent('error')
      return
    }
    const payload = {
      position: expForm.value.position.trim(),
      company: expForm.value.company.trim(),
      employment_type: expForm.value.employment_type.trim() || 'Full-Time',
      location: expForm.value.location.trim() || 'Remote',
      work_mode: expForm.value.work_mode,
      start_date: expForm.value.start_date || '2024-01-01',
      end_date: expForm.value.is_current ? null : expForm.value.end_date || null,
      is_current: expForm.value.is_current,
      description: expForm.value.description.trim(),
      highlights: expForm.value.highlights
        .split('\n')
        .map((line) => line.trim())
        .filter(Boolean),
      tech_stack: splitCsv(expForm.value.tech_stack),
      link_to_skill_id: props.target.linkToSkillId ?? null,
    }
    if (mode === 'create') addExperience(payload)
    else if (item) updateExperience(item.id, payload)
  } else if (kind === 'education') {
    if (!eduForm.value.degree.trim() || !eduForm.value.institution.trim()) {
      formError.value = 'Degree and Institution are required.'
      triggerPoEvent('error')
      return
    }
    const payload = {
      degree: eduForm.value.degree.trim(),
      institution: eduForm.value.institution.trim(),
      field_of_study: eduForm.value.field_of_study.trim() || 'Computer Science',
      location: eduForm.value.location.trim() || 'Remote',
      grade: eduForm.value.grade.trim() || null,
      start_date: eduForm.value.start_date || '2020-09-01',
      end_date: eduForm.value.is_current ? null : eduForm.value.end_date || null,
      is_current: eduForm.value.is_current,
      activities: splitCsv(eduForm.value.activities),
    }
    if (mode === 'create') addEducation(payload)
    else if (item) updateEducation(item.id, payload)
  } else if (kind === 'certificate') {
    if (!certForm.value.name.trim()) {
      formError.value = 'Certificate name is required.'
      triggerPoEvent('error')
      return
    }
    const payload = {
      name: certForm.value.name.trim(),
      issuing_organization: certForm.value.issuing_organization.trim() || 'Certified Body',
      credential_id: certForm.value.credential_id.trim() || null,
      issue_date: certForm.value.issue_date || '2025-01-01',
      does_not_expire: certForm.value.does_not_expire,
      skills: splitCsv(certForm.value.skills),
      image_url: certForm.value.image_url.trim() || null,
      link_to_skill_id: props.target.linkToSkillId ?? null,
    }
    if (mode === 'create') addCertificate(payload)
    else if (item) updateCertificate(item.id, payload)
  } else if (kind === 'message') {
    if (!msgForm.value.name.trim() || !msgForm.value.email.trim() || !msgForm.value.subject.trim()) {
      formError.value = 'Sender name, email, and subject are required.'
      triggerPoEvent('error')
      return
    }
    const payload = {
      name: msgForm.value.name.trim(),
      email: msgForm.value.email.trim(),
      company: msgForm.value.company.trim() || null,
      location: msgForm.value.location.trim() || 'Remote',
      subject: msgForm.value.subject.trim(),
      status: msgForm.value.status,
      message: msgForm.value.message.trim() || 'Portfolio contact inquiry.',
    }
    if (mode === 'create') addContactMessage(payload)
    else if (item) updateContactMessage(item.id, payload)
  }

  emit('close')
}

function onKeydown(event: KeyboardEvent): void {
  if (event.key === 'Escape' && props.target) {
    emit('close')
  }
}

onMounted(() => window.addEventListener('keydown', onKeydown))
onUnmounted(() => window.removeEventListener('keydown', onKeydown))
</script>

<template>
  <Teleport to="body">
    <Transition name="material-pop">
      <div
        v-if="target"
        class="crud-backdrop"
        @click.self="emit('close')"
      >
        <div class="crud-modal card" role="dialog" aria-modal="true">
          <div class="crud-modal-head">
            <h3 class="crud-modal-title">{{ modalHeading }}</h3>
            <button type="button" class="close-btn" aria-label="Close modal" @click="emit('close')">
              <AppIcon name="close" :size="15" />
            </button>
          </div>

          <form class="crud-form" novalidate @submit.prevent="handleSubmit">
            <input
              ref="modalFileInputRef"
              type="file"
              accept="image/*"
              class="sr-only-input"
              aria-label="Upload image file"
              @change="onModalImageSelected"
            />
            <p v-if="formError" class="form-error-banner">{{ formError }}</p>

            <!-- PROJECT FORM -->
            <template v-if="target.kind === 'project'">
              <div class="form-grid">
                <label class="field full-span">
                  <span class="field-label">Project Title *</span>
                  <input v-model="projectForm.title" type="text" class="field-input" placeholder="e.g. Realtime AI Telemetry" autofocus />
                </label>

                <label class="field">
                  <span class="field-label">Client / Organization</span>
                  <input v-model="projectForm.client_name" type="text" class="field-input" />
                </label>

                <label class="field">
                  <span class="field-label">Role</span>
                  <input v-model="projectForm.role" type="text" class="field-input" />
                </label>

                <label class="field">
                  <span class="field-label">Version Badge</span>
                  <input v-model="projectForm.version" type="text" class="field-input" placeholder="e.g. v2.1" />
                </label>

                <label class="field">
                  <span class="field-label">Status</span>
                  <select v-model="projectForm.status" class="field-input">
                    <option value="completed">Completed</option>
                    <option value="in_progress">In Progress</option>
                    <option value="planned">Planned</option>
                    <option value="archived">Archived</option>
                  </select>
                </label>

                <label class="field full-span">
                  <span class="field-label">Summary</span>
                  <textarea v-model="projectForm.summary" rows="2" class="field-input" placeholder="Brief overview of impact and scope..." />
                </label>

                <label class="field full-span">
                  <span class="field-label">Tech Stack (comma separated)</span>
                  <input v-model="projectForm.tech_stack" type="text" class="field-input" placeholder="Vue 3, TypeScript, Laravel" />
                </label>

                <label class="field">
                  <span class="field-label">Live URL</span>
                  <input v-model="projectForm.live_url" type="url" class="field-input" placeholder="https://..." />
                </label>

                <label class="field">
                  <span class="field-label">Repository URL</span>
                  <input v-model="projectForm.repository_url" type="url" class="field-input" placeholder="https://github.com/..." />
                </label>

                <label class="check-toggle full-span">
                  <input v-model="projectForm.is_featured" type="checkbox" />
                  <span>Mark as Featured Case Study</span>
                </label>
              </div>
            </template>

            <!-- SKILL FORM -->
            <template v-else-if="target.kind === 'skill'">
              <div class="form-grid">
                <label class="field">
                  <span class="field-label">Skill Name *</span>
                  <input v-model="skillForm.name" type="text" class="field-input" placeholder="e.g. Vue 3 & TypeScript" autofocus />
                </label>

                <label class="field">
                  <span class="field-label">Category</span>
                  <input v-model="skillForm.category_name" type="text" class="field-input" placeholder="e.g. Frontend, Backend, AI" />
                </label>

                <label class="field">
                  <span class="field-label">Proficiency ({{ skillForm.proficiency }}%)</span>
                  <input v-model.number="skillForm.proficiency" type="range" min="1" max="100" class="range-slider" />
                </label>

                <label class="field">
                  <span class="field-label">Years Experience</span>
                  <input v-model.number="skillForm.years_of_experience" type="number" step="0.5" min="0" class="field-input" />
                </label>

                <label class="field">
                  <span class="field-label">Level</span>
                  <select v-model="skillForm.level" class="field-input">
                    <option value="beginner">Beginner</option>
                    <option value="intermediate">Intermediate</option>
                    <option value="advanced">Advanced</option>
                    <option value="expert">Expert</option>
                  </select>
                </label>

                <label class="check-toggle" style="align-self: end; padding-bottom: 6px;">
                  <input v-model="skillForm.is_featured" type="checkbox" />
                  <span>Featured Skill</span>
                </label>

                <div class="field full-span">
                  <span class="field-label">Skill Logo / Image</span>
                  <div
                    class="image-upload-row"
                    :class="{ 'drag-over': isImageDragOver }"
                    @dragover.prevent="isImageDragOver = true"
                    @dragleave="isImageDragOver = false"
                    @drop.prevent="onModalImageDrop"
                  >
                    <button
                      type="button"
                      class="image-preview-tile"
                      title="Click or drag an image to upload"
                      @click="triggerModalImageUpload"
                    >
                      <img v-if="skillForm.image_url" :src="skillForm.image_url" :alt="skillForm.name || 'Skill icon'" class="preview-img" />
                      <AppIcon v-else name="camera" :size="18" />
                    </button>
                    <div class="image-upload-controls">
                      <div class="upload-btn-group">
                        <button type="button" class="btn" @click="triggerModalImageUpload">
                          <AppIcon name="camera" :size="13" />
                          <span>{{ skillForm.image_url ? 'Change Image' : 'Upload Image' }}</span>
                        </button>
                        <button
                          v-if="skillForm.image_url"
                          type="button"
                          class="btn"
                          @click="skillForm.image_url = ''"
                        >
                          Remove
                        </button>
                      </div>
                      <input
                        v-model="skillForm.image_url"
                        type="url"
                        class="field-input"
                        placeholder="Or paste image URL (https://...)"
                      />
                    </div>
                  </div>
                </div>
              </div>
            </template>

            <!-- EXPERIENCE FORM -->
            <template v-else-if="target.kind === 'experience'">
              <div class="form-grid">
                <label class="field">
                  <span class="field-label">Position / Title *</span>
                  <input v-model="expForm.position" type="text" class="field-input" placeholder="e.g. Senior Full-Stack Engineer" autofocus />
                </label>

                <label class="field">
                  <span class="field-label">Company *</span>
                  <input v-model="expForm.company" type="text" class="field-input" placeholder="e.g. Acme Cloud" />
                </label>

                <label class="field">
                  <span class="field-label">Location</span>
                  <input v-model="expForm.location" type="text" class="field-input" />
                </label>

                <label class="field">
                  <span class="field-label">Work Mode</span>
                  <select v-model="expForm.work_mode" class="field-input">
                    <option value="remote">Remote</option>
                    <option value="hybrid">Hybrid</option>
                    <option value="onsite">Onsite</option>
                  </select>
                </label>

                <label class="field">
                  <span class="field-label">Start Date</span>
                  <input v-model="expForm.start_date" type="date" class="field-input" />
                </label>

                <label class="field">
                  <span class="field-label">End Date</span>
                  <input v-model="expForm.end_date" type="date" class="field-input" :disabled="expForm.is_current" />
                </label>

                <label class="check-toggle full-span">
                  <input v-model="expForm.is_current" type="checkbox" />
                  <span>I currently work in this role</span>
                </label>

                <label class="field full-span">
                  <span class="field-label">Description</span>
                  <textarea v-model="expForm.description" rows="2" class="field-input" />
                </label>

                <label class="field full-span">
                  <span class="field-label">Key Highlights (one per line)</span>
                  <textarea v-model="expForm.highlights" rows="3" class="field-input" placeholder="Reduced latency by 60%..." />
                </label>

                <label class="field full-span">
                  <span class="field-label">Tech Stack (comma separated)</span>
                  <input v-model="expForm.tech_stack" type="text" class="field-input" />
                </label>
              </div>
            </template>

            <!-- EDUCATION FORM -->
            <template v-else-if="target.kind === 'education'">
              <div class="form-grid">
                <label class="field">
                  <span class="field-label">Degree *</span>
                  <input v-model="eduForm.degree" type="text" class="field-input" placeholder="e.g. B.S. in Computer Science" autofocus />
                </label>

                <label class="field">
                  <span class="field-label">Institution *</span>
                  <input v-model="eduForm.institution" type="text" class="field-input" placeholder="e.g. MIT" />
                </label>

                <label class="field">
                  <span class="field-label">Field of Study</span>
                  <input v-model="eduForm.field_of_study" type="text" class="field-input" />
                </label>

                <label class="field">
                  <span class="field-label">Grade / GPA</span>
                  <input v-model="eduForm.grade" type="text" class="field-input" placeholder="e.g. 3.9 GPA" />
                </label>

                <label class="field">
                  <span class="field-label">Location</span>
                  <input v-model="eduForm.location" type="text" class="field-input" />
                </label>

                <label class="field">
                  <span class="field-label">Activities (comma separated)</span>
                  <input v-model="eduForm.activities" type="text" class="field-input" />
                </label>

                <label class="field">
                  <span class="field-label">Start Date</span>
                  <input v-model="eduForm.start_date" type="date" class="field-input" />
                </label>

                <label class="field">
                  <span class="field-label">End Date</span>
                  <input v-model="eduForm.end_date" type="date" class="field-input" :disabled="eduForm.is_current" />
                </label>
              </div>
            </template>

            <!-- CERTIFICATE FORM -->
            <template v-else-if="target.kind === 'certificate'">
              <div class="form-grid">
                <label class="field full-span">
                  <span class="field-label">Certificate Name *</span>
                  <input v-model="certForm.name" type="text" class="field-input" placeholder="e.g. AWS Solutions Architect" autofocus />
                </label>

                <label class="field">
                  <span class="field-label">Issuing Organization</span>
                  <input v-model="certForm.issuing_organization" type="text" class="field-input" />
                </label>

                <label class="field">
                  <span class="field-label">Credential ID</span>
                  <input v-model="certForm.credential_id" type="text" class="field-input" />
                </label>

                <label class="field">
                  <span class="field-label">Issue Date</span>
                  <input v-model="certForm.issue_date" type="date" class="field-input" />
                </label>

                <label class="field">
                  <span class="field-label">Skills Covered (comma separated)</span>
                  <input v-model="certForm.skills" type="text" class="field-input" />
                </label>

                <div class="field full-span">
                  <span class="field-label">Certificate Badge / Scan Image (optional)</span>
                  <div
                    class="image-upload-row"
                    :class="{ 'drag-over': isImageDragOver }"
                    @dragover.prevent="isImageDragOver = true"
                    @dragleave="isImageDragOver = false"
                    @drop.prevent="onModalImageDrop"
                  >
                    <button
                      type="button"
                      class="image-preview-tile"
                      title="Click or drag certificate image"
                      @click="triggerModalImageUpload"
                    >
                      <img v-if="certForm.image_url" :src="certForm.image_url" :alt="certForm.name || 'Certificate'" class="preview-img" />
                      <AppIcon v-else name="camera" :size="18" />
                    </button>
                    <div class="image-upload-controls">
                      <div class="upload-btn-group">
                        <button type="button" class="btn" @click="triggerModalImageUpload">
                          <AppIcon name="camera" :size="13" />
                          <span>{{ certForm.image_url ? 'Change Image' : 'Upload Certificate Image' }}</span>
                        </button>
                        <button
                          v-if="certForm.image_url"
                          type="button"
                          class="btn"
                          @click="certForm.image_url = ''"
                        >
                          Remove
                        </button>
                      </div>
                      <input
                        v-model="certForm.image_url"
                        type="url"
                        class="field-input"
                        placeholder="Or paste certificate image URL (https://...)"
                      />
                    </div>
                  </div>
                </div>
              </div>
            </template>

            <!-- MESSAGE FORM -->
            <template v-else-if="target.kind === 'message'">
              <div class="form-grid">
                <label class="field">
                  <span class="field-label">Sender Name *</span>
                  <input v-model="msgForm.name" type="text" class="field-input" placeholder="e.g. Elena Rostova" autofocus />
                </label>

                <label class="field">
                  <span class="field-label">Sender Email *</span>
                  <input v-model="msgForm.email" type="email" class="field-input" placeholder="name@company.com" />
                </label>

                <label class="field">
                  <span class="field-label">Company</span>
                  <input v-model="msgForm.company" type="text" class="field-input" />
                </label>

                <label class="field">
                  <span class="field-label">Status</span>
                  <select v-model="msgForm.status" class="field-input">
                    <option value="unread">Unread</option>
                    <option value="read">Read</option>
                    <option value="replied">Replied</option>
                    <option value="archived">Archived</option>
                  </select>
                </label>

                <label class="field full-span">
                  <span class="field-label">Subject *</span>
                  <input v-model="msgForm.subject" type="text" class="field-input" />
                </label>

                <label class="field full-span">
                  <span class="field-label">Message</span>
                  <textarea v-model="msgForm.message" rows="3" class="field-input" />
                </label>
              </div>
            </template>

            <div class="crud-modal-footer">
              <button type="button" class="btn" @click="emit('close')">Cancel</button>
              <button type="submit" class="btn btn-primary">
                <AppIcon name="check" :size="14" />
                <span>{{ target.mode === 'create' ? 'Create Entry' : 'Save Changes' }}</span>
              </button>
            </div>
          </form>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<style scoped>
.crud-backdrop {
  position: fixed;
  inset: 0;
  z-index: 60;
  background: rgba(10, 28, 56, 0.44);
  backdrop-filter: blur(5px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
}

.crud-modal {
  width: min(580px, 100%);
  max-height: calc(100vh - 40px);
  overflow-y: auto;
  padding: 20px 22px;
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.crud-modal-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.crud-modal-title {
  font-size: 16px;
  font-weight: 700;
  letter-spacing: -0.02em;
}

.close-btn {
  width: 30px;
  height: 30px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
  color: var(--text-secondary);
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.crud-form {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.form-error-banner {
  padding: 8px 12px;
  border-radius: 8px;
  background: var(--danger-bg);
  border: 1px solid var(--danger-border);
  color: var(--danger-text);
  font-size: 12px;
  font-weight: 600;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.full-span {
  grid-column: 1 / -1;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 4px;
  min-width: 0;
}

.field-label {
  font-size: 11.5px;
  font-weight: 600;
  color: var(--text-secondary);
}

.field-input {
  width: 100%;
  min-width: 0;
  box-sizing: border-box;
  padding: 8px 10px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface-subtle);
  font-size: 13px;
  outline: none;
  transition: border-color 140ms ease, box-shadow 140ms ease;
}

.field-input:focus {
  border-color: var(--accent-primary);
  box-shadow: 0 0 0 3px var(--accent-primary-glow);
}

.range-slider {
  width: 100%;
  accent-color: var(--accent-primary);
  margin-top: 8px;
}

.check-toggle {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-size: 12.5px;
  font-weight: 500;
  color: var(--text-secondary);
  cursor: pointer;
}

.check-toggle input {
  width: 15px;
  height: 15px;
  accent-color: var(--accent-primary);
}

.crud-modal-footer {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  padding-top: 4px;
}

.sr-only-input {
  position: absolute;
  width: 1px;
  height: 1px;
  opacity: 0;
  pointer-events: none;
}

.image-upload-row {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px;
  border-radius: 10px;
  border: 1px dashed var(--border-color);
  background: var(--bg-surface-subtle);
  transition: border-color 140ms ease, background-color 140ms ease;
}

.image-upload-row.drag-over {
  border-color: var(--accent-primary);
  background: var(--accent-soft);
}

.image-preview-tile {
  width: 64px;
  height: 64px;
  border-radius: 10px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface);
  color: var(--text-muted);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  flex-shrink: 0;
  padding: 0;
}

.preview-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

.image-upload-controls {
  flex: 1;
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.upload-btn-group {
  display: flex;
  align-items: center;
  gap: 6px;
  flex-wrap: wrap;
}

@media (max-width: 640px) {
  .form-grid {
    grid-template-columns: 1fr;
  }
}
</style>
