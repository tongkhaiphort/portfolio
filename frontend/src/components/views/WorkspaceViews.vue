<script setup lang="ts">
import { useDashboardState } from '@/composables/useDashboardState'
import AppIcon from '@/components/icons/AppIcon.vue'
import ProfileView from '@/components/views/ProfileView.vue'

const {
  activeNav,
  projects,
  skills,
  experiences,
  educationList,
  certificates,
  contacts,
  settings,
  createModalMode,
  markContactRead,
  toggleSetting,
} = useDashboardState()
</script>

<template>
  <ProfileView v-if="activeNav === 'profile'" />

  <div v-else class="subview-wrap">
    <!-- PROJECTS -->
    <template v-if="activeNav === 'projects'">
      <div class="view-head">
        <div>
          <h1 class="view-title">Projects</h1>
          <p class="view-sub">Published case studies and engineering showcases.</p>
        </div>
        <button type="button" class="btn btn-primary" @click="createModalMode = 'project'">
          <AppIcon name="plus" :size="14" /> Add Project
        </button>
      </div>
      <div class="cards-grid">
        <article v-for="proj in projects" :key="proj.id" class="card item-card">
          <div class="item-top">
            <span class="pill-badge">{{ proj.version }}</span>
            <span v-if="proj.is_featured" class="featured-tag">Featured</span>
          </div>
          <h3>{{ proj.title }}</h3>
          <p>{{ proj.summary }}</p>
          <div class="tag-list">
            <span v-for="tech in proj.tech_stack" :key="tech" class="ticket-code">{{ tech }}</span>
          </div>
          <div class="item-foot">
            <span>{{ proj.views_count.toLocaleString() }} views</span>
            <span class="pill-badge">{{ proj.status }}</span>
          </div>
        </article>
      </div>
    </template>

    <!-- SKILLS -->
    <template v-else-if="activeNav === 'skills'">
      <div class="view-head">
        <div>
          <h1 class="view-title">Skills Matrix</h1>
          <p class="view-sub">Technical stack proficiency and experience years.</p>
        </div>
      </div>
      <div class="cards-grid">
        <article v-for="skill in skills" :key="skill.id" class="card item-card">
          <div class="item-top">
            <span class="pill-badge">{{ skill.category_name }}</span>
            <span class="mono">{{ skill.proficiency }}%</span>
          </div>
          <h3>{{ skill.name }}</h3>
          <div class="progress-bar">
            <div class="progress-inner" :style="{ width: skill.proficiency + '%' }" />
          </div>
          <div class="item-foot">
            <span>{{ skill.years_of_experience }} yrs experience</span>
            <span class="pill-badge">{{ skill.level }}</span>
          </div>
        </article>
      </div>
    </template>

    <!-- WORK EXPERIENCE -->
    <template v-else-if="activeNav === 'experiences'">
      <div class="view-head">
        <div>
          <h1 class="view-title">Work Experience</h1>
          <p class="view-sub">Career roles, leadership scope, and impact highlights.</p>
        </div>
      </div>
      <div class="stack-col">
        <article v-for="exp in experiences" :key="exp.id" class="card panel">
          <div class="item-top">
            <div>
              <h3>{{ exp.position }} · {{ exp.company }}</h3>
              <p class="row-meta">{{ exp.start_date }} — {{ exp.is_current ? 'Present' : exp.end_date }} · {{ exp.location }}</p>
            </div>
            <span class="pill-badge">{{ exp.work_mode }}</span>
          </div>
          <p class="desc-text">{{ exp.description }}</p>
          <ul class="bullet-list">
            <li v-for="hl in exp.highlights" :key="hl">{{ hl }}</li>
          </ul>
        </article>
      </div>
    </template>

    <!-- EDUCATION -->
    <template v-else-if="activeNav === 'education'">
      <div class="view-head">
        <div>
          <h1 class="view-title">Education & Certificates</h1>
          <p class="view-sub">Academic background and verified cloud/engineering credentials.</p>
        </div>
      </div>
      <div class="grid-two">
        <div class="card panel">
          <h3 class="section-heading">Education</h3>
          <div v-for="edu in educationList" :key="edu.id" class="event-box">
            <strong>{{ edu.degree }} — {{ edu.institution }}</strong>
            <p>{{ edu.field_of_study }} · {{ edu.grade }}</p>
          </div>
        </div>
        <div class="card panel">
          <h3 class="section-heading">Certificates</h3>
          <div v-for="cert in certificates" :key="cert.id" class="event-box">
            <strong>{{ cert.name }}</strong>
            <p>{{ cert.issuing_organization }} · <span class="mono">{{ cert.credential_id }}</span></p>
          </div>
        </div>
      </div>
    </template>

    <!-- MESSAGES -->
    <template v-else-if="activeNav === 'messages'">
      <div class="view-head">
        <div>
          <h1 class="view-title">Inbox Messages</h1>
          <p class="view-sub">Recruiter & client contact submissions from your portfolio.</p>
        </div>
      </div>
      <div class="stack-col">
        <article
          v-for="msg in contacts"
          :key="msg.id"
          class="card panel msg-card"
          @click="markContactRead(msg.id)"
        >
          <div class="item-top">
            <div>
              <h3>{{ msg.name }} <span class="row-meta">({{ msg.company || msg.email }})</span></h3>
              <div class="msg-subject">{{ msg.subject }}</div>
            </div>
            <span class="pill-badge" :class="{ unread: msg.status === 'unread' }">
              {{ msg.status }}
            </span>
          </div>
          <p class="desc-text">{{ msg.message }}</p>
          <div class="row-meta">{{ msg.received_label }} · {{ msg.location }}</div>
        </article>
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
    </template>
  </div>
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

.view-title {
  font-size: 20px;
  font-weight: 700;
  letter-spacing: -0.02em;
}

.view-sub {
  font-size: 12.5px;
  color: var(--text-muted);
}

.goals-row,
.cards-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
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

.goal-card,
.item-card,
.panel {
  padding: 16px 18px;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.goal-top,
.item-top,
.panel-head,
.item-foot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}

.goal-pct {
  font-weight: 600;
}

.goal-card p,
.item-card p,
.desc-text {
  font-size: 12.5px;
  color: var(--text-secondary);
}

.progress-bar {
  width: 100%;
  height: 5px;
  border-radius: 999px;
  background: var(--bg-surface-subtle);
  overflow: hidden;
}

.progress-inner {
  height: 100%;
  background: linear-gradient(90deg, var(--accent-primary-hover) 0%, var(--accent-primary-top) 100%);
}

.filter-pills {
  display: flex;
  gap: 5px;
}

.pill-btn {
  border: 1px solid var(--border-color);
  background: linear-gradient(180deg, var(--btn-bg-top) 0%, var(--btn-bg-bottom) 100%);
  border-radius: 7px;
  padding: 4px 11px;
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

.check-box {
  width: 17px;
  height: 17px;
  border-radius: 5px;
  border: 1.5px solid #cbd5e1;
  background: var(--bg-surface);
  color: #ffffff;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.check-box.checked {
  background: var(--accent-primary);
  border-color: var(--accent-primary-lip);
}

.row-main {
  flex: 1;
  min-width: 0;
}

.row-title {
  font-size: 13px;
  font-weight: 500;
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.row-title.strike {
  text-decoration: line-through;
  color: var(--text-subtle);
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
  padding: 10px 12px;
  border-radius: 8px;
  background: var(--bg-surface-subtle);
  font-size: 12.5px;
}

.event-box p {
  font-size: 11.5px;
  color: var(--text-muted);
  margin-top: 2px;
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
  gap: 5px;
}

.field-label {
  font-size: 11.5px;
  font-weight: 600;
  color: var(--text-secondary);
}

.field-input {
  padding: 8px 10px;
  border-radius: 8px;
  border: 1px solid var(--border-color);
  background: var(--bg-surface);
  font-size: 13px;
}

.tag-list {
  display: flex;
  flex-wrap: wrap;
  gap: 5px;
}

.featured-tag {
  font-size: 10.5px;
  font-weight: 600;
  padding: 2px 7px;
  border-radius: 999px;
  background: var(--success-bg);
  color: var(--success-text);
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

.pill-badge.unread {
  background: var(--danger-bg);
  color: var(--danger-text);
}

@media (max-width: 760px) {
  .grid-two,
  .form-grid {
    grid-template-columns: 1fr;
  }
}
</style>
