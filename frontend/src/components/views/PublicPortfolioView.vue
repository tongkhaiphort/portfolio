<script setup lang="ts">
import { ref } from 'vue'
import { useDashboardState } from '@/composables/useDashboardState'
import AppIcon from '@/components/icons/AppIcon.vue'

const { profile, projects, skills, experiences, contacts, setNav, notify } = useDashboardState()

const senderName = ref('')
const senderEmail = ref('')
const senderMessage = ref('')

function submitPublicContact(): void {
  if (!senderName.value.trim() || !senderEmail.value.trim() || !senderMessage.value.trim()) return
  contacts.value.unshift({
    id: Date.now(),
    name: senderName.value.trim(),
    email: senderEmail.value.trim(),
    company: null,
    subject: 'Portfolio Website Inquiry',
    message: senderMessage.value.trim(),
    status: 'unread',
    location: 'Web Visitor',
    received_label: 'Just now',
  })
  senderName.value = ''
  senderEmail.value = ''
  senderMessage.value = ''
  notify('Message delivered to Alex Rivera’s inbox')
}
</script>

<template>
  <div class="public-wrap">
    <div class="preview-banner">
      <span>Live Public Portfolio Preview</span>
      <button type="button" class="btn" @click="setNav('dashboard')">
        ← Back to Admin Dashboard
      </button>
    </div>

    <section class="card hero-card">
      <div class="hero-identity-row">
        <div v-if="profile.avatar_url" class="pub-avatar-frame">
          <img :src="profile.avatar_url" :alt="profile.full_name" class="pub-avatar-img" />
        </div>
        <div class="hero-copy">
          <div class="hero-badge">
            <span class="live-dot" />
            Available for Lead Engineering & Advisory
          </div>
          <h1>{{ profile.full_name }}</h1>
          <p class="hero-headline">{{ profile.headline }}</p>
        </div>
      </div>
      <p class="hero-bio">{{ profile.bio }}</p>
    </section>

    <section class="pub-section">
      <h2 class="pub-heading">Featured Engineering Projects</h2>
      <div class="pub-grid">
        <article v-for="proj in projects" :key="proj.id" class="card pub-card">
          <div class="pub-card-top">
            <h3>{{ proj.title }}</h3>
            <span class="pill-badge">{{ proj.version }}</span>
          </div>
          <p>{{ proj.description }}</p>
          <div class="tag-row">
            <span v-for="tech in proj.tech_stack" :key="tech" class="ticket-code">{{ tech }}</span>
          </div>
        </article>
      </div>
    </section>

    <section class="pub-two">
      <div class="card pub-card">
        <h2 class="pub-heading">Core Stack</h2>
        <div class="skill-bars">
          <div v-for="skill in skills" :key="skill.id" class="skill-item">
            <div class="skill-line">
              <span>{{ skill.name }}</span>
              <span class="mono">{{ skill.proficiency }}%</span>
            </div>
            <div class="bar-track">
              <div class="bar-fill" :style="{ width: skill.proficiency + '%' }" />
            </div>
          </div>
        </div>
      </div>

      <div class="card pub-card">
        <h2 class="pub-heading">Get in Touch</h2>
        <form class="contact-form" @submit.prevent="submitPublicContact">
          <input v-model="senderName" type="text" class="field-input" placeholder="Your name" required />
          <input v-model="senderEmail" type="email" class="field-input" placeholder="you@company.com" required />
          <textarea v-model="senderMessage" rows="3" class="field-input" placeholder="Project or role details..." required />
          <button type="submit" class="btn btn-primary">
            <AppIcon name="mail" :size="14" /> Send Inquiry
          </button>
        </form>
      </div>
    </section>

    <section class="pub-section">
      <h2 class="pub-heading">Experience</h2>
      <div class="pub-grid">
        <article v-for="exp in experiences" :key="exp.id" class="card pub-card">
          <h3>{{ exp.position }} · {{ exp.company }}</h3>
          <span class="meta">{{ exp.start_date }} — {{ exp.is_current ? 'Present' : exp.end_date }}</span>
          <p>{{ exp.description }}</p>
        </article>
      </div>
    </section>
  </div>
</template>

<style scoped>
.public-wrap {
  max-width: 1080px;
  margin: 0 auto;
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.preview-banner {
  padding: 12px 16px;
  border-radius: 12px;
  background: linear-gradient(125deg, #214e8a 0%, #2d74c8 50%, #52b1f2 100%);
  border: 1px solid rgba(186, 230, 253, 0.45);
  color: #ffffff;
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 12.5px;
  font-weight: 500;
  box-shadow: 0 8px 20px -6px rgba(21, 58, 108, 0.32);
}

.hero-card {
  padding: 28px;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.hero-identity-row {
  display: flex;
  align-items: center;
  gap: 18px;
}

.hero-copy {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.pub-avatar-frame {
  width: 78px;
  height: 78px;
  border-radius: 16px;
  overflow: hidden;
  border: 2px solid var(--border-color);
  box-shadow: var(--shadow-card);
  flex-shrink: 0;
}

.pub-avatar-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

.hero-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  width: fit-content;
  padding: 4px 10px;
  border-radius: 999px;
  background: var(--success-bg);
  color: var(--success-text);
  font-size: 11.5px;
  font-weight: 600;
}

.live-dot {
  width: 6px;
  height: 6px;
  border-radius: 999px;
  background: var(--success-dot);
}

.hero-card h1 {
  font-size: 28px;
  font-weight: 700;
  letter-spacing: -0.03em;
}

.hero-headline {
  font-size: 15px;
  font-weight: 600;
  color: var(--text-secondary);
}

.hero-bio {
  font-size: 13.5px;
  color: var(--text-muted);
  max-width: 72ch;
}

.pub-section {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.pub-heading {
  font-size: 15px;
  font-weight: 600;
}

.pub-grid,
.pub-two {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
}

.pub-card {
  padding: 18px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.pub-card p {
  font-size: 12.5px;
  color: var(--text-secondary);
}

.pub-card-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}

.tag-row {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.skill-bars {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.skill-line {
  display: flex;
  justify-content: space-between;
  font-size: 12px;
  margin-bottom: 4px;
}

.bar-track {
  height: 5px;
  border-radius: 999px;
  background: var(--bg-surface-subtle);
  overflow: hidden;
}

.bar-fill {
  height: 100%;
  background: linear-gradient(90deg, var(--accent-primary-hover) 0%, var(--accent-primary-top) 100%);
}

.contact-form {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.field-input {
  padding: 8px 10px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface);
  font-size: 13px;
}

.meta {
  font-size: 11.5px;
  color: var(--text-muted);
}

@media (max-width: 760px) {
  .pub-grid,
  .pub-two {
    grid-template-columns: 1fr;
  }
}
</style>
