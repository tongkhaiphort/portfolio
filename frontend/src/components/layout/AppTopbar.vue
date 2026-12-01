<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { useDashboardState } from '@/composables/useDashboardState'
import type { NavSectionId } from '@/types/dashboard'
import AppIcon from '@/components/icons/AppIcon.vue'

const {
  activeNav,
  isDark,
  sidebarCollapsed,
  mobileMenuOpen,
  searchQuery,
  profile,
  tasks,
  projects,
  skills,
  contacts,
  unreadMessagesCount,
  setNav,
  toggleTheme,
} = useDashboardState()

const searchInputRef = ref<HTMLInputElement | null>(null)
const showNotifications = ref(false)
const showSearchResults = ref(false)

const breadcrumbMap: Record<NavSectionId, { group: string; page: string }> = {
  dashboard: { group: 'Dashboard', page: 'Overview' },
  todos: { group: 'Workspace', page: 'Todo List' },
  calendar: { group: 'Workspace', page: 'Calendar' },
  profile: { group: 'Portfolio', page: 'My Profile' },
  projects: { group: 'Portfolio', page: 'Projects' },
  skills: { group: 'Portfolio', page: 'Skills' },
  experiences: { group: 'Portfolio', page: 'Work Experience' },
  education: { group: 'Portfolio', page: 'Education' },
  messages: { group: 'Portfolio', page: 'Messages' },
  settings: { group: 'System', page: 'Settings' },
  'public-portfolio': { group: 'Public', page: 'Live Portfolio' },
}

const currentCrumb = computed(() => breadcrumbMap[activeNav.value])

const searchResults = computed(() => {
  const q = searchQuery.value.trim().toLowerCase()
  if (!q) return []

  const matchedTasks = tasks.value
    .filter((t) => t.title.toLowerCase().includes(q) || t.code.toLowerCase().includes(q))
    .slice(0, 3)
    .map((t) => ({ id: `t-${t.id}`, label: `${t.code} · ${t.title}`, type: 'Task', nav: 'todos' as NavSectionId }))

  const matchedProjects = projects.value
    .filter((p) => p.title.toLowerCase().includes(q) || p.tech_stack.some((s) => s.toLowerCase().includes(q)))
    .slice(0, 2)
    .map((p) => ({ id: `p-${p.id}`, label: p.title, type: 'Project', nav: 'projects' as NavSectionId }))

  const matchedSkills = skills.value
    .filter((s) => s.name.toLowerCase().includes(q))
    .slice(0, 2)
    .map((s) => ({ id: `s-${s.id}`, label: s.name, type: 'Skill', nav: 'skills' as NavSectionId }))

  return [...matchedTasks, ...matchedProjects, ...matchedSkills]
})

function handleSidebarToggle(): void {
  if (window.innerWidth <= 960) {
    mobileMenuOpen.value = !mobileMenuOpen.value
  } else {
    sidebarCollapsed.value = !sidebarCollapsed.value
  }
}

function handleKeydown(event: KeyboardEvent): void {
  if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {
    event.preventDefault()
    searchInputRef.value?.focus()
    showSearchResults.value = true
  } else if (event.key === 'Escape') {
    showSearchResults.value = false
    showNotifications.value = false
  }
}

function selectResult(nav: NavSectionId): void {
  setNav(nav)
  showSearchResults.value = false
  searchQuery.value = ''
}

onMounted(() => {
  window.addEventListener('keydown', handleKeydown)
})

onUnmounted(() => {
  window.removeEventListener('keydown', handleKeydown)
})
</script>

<template>
  <header class="topbar">
    <div class="topbar-left">
      <button
        type="button"
        class="icon-btn"
        aria-label="Toggle sidebar"
        @click="handleSidebarToggle"
      >
        <AppIcon name="panel-left" :size="16" />
      </button>

      <nav class="breadcrumb" aria-label="Breadcrumb">
        <span class="crumb-muted">{{ currentCrumb.group }}</span>
        <span class="crumb-sep">&gt;</span>
        <span class="crumb-current">{{ currentCrumb.page }}</span>
      </nav>
    </div>

    <div class="topbar-center">
      <div class="search-box">
        <AppIcon name="search" :size="14" class="search-icon" />
        <input
          ref="searchInputRef"
          v-model="searchQuery"
          type="text"
          class="search-input"
          placeholder="Search tasks, projects, skills..."
          @focus="showSearchResults = true"
        />
        <kbd class="kbd-hint mono">⌘K</kbd>

        <div v-if="showSearchResults && searchQuery.trim()" class="search-dropdown card">
          <div v-if="searchResults.length === 0" class="search-empty">
            No matching tasks, projects, or skills.
          </div>
          <button
            v-for="item in searchResults"
            :key="item.id"
            type="button"
            class="search-result-row"
            @click="selectResult(item.nav)"
          >
            <span class="result-type">{{ item.type }}</span>
            <span class="result-label">{{ item.label }}</span>
          </button>
        </div>
      </div>
    </div>

    <div class="topbar-right">
      <button
        type="button"
        class="icon-btn"
        :title="isDark ? 'Switch to light mode' : 'Switch to dark mode'"
        @click="toggleTheme"
      >
        <AppIcon :name="isDark ? 'sun' : 'moon'" :size="16" />
      </button>

      <div class="notif-wrap">
        <button
          type="button"
          class="icon-btn"
          aria-label="Notifications"
          @click="showNotifications = !showNotifications"
        >
          <AppIcon name="bell" :size="16" />
          <span v-if="unreadMessagesCount > 0" class="notif-dot" />
        </button>

        <div v-if="showNotifications" class="notif-popover card">
          <div class="notif-header">
            <span>Notifications</span>
            <button type="button" class="notif-link" @click="setNav('messages'); showNotifications = false">
              View inbox
            </button>
          </div>
          <div
            v-for="msg in contacts.slice(0, 3)"
            :key="msg.id"
            class="notif-item"
            @click="setNav('messages'); showNotifications = false"
          >
            <div class="notif-title">{{ msg.name }} · {{ msg.company || 'Visitor' }}</div>
            <div class="notif-sub">{{ msg.subject }}</div>
          </div>
        </div>
      </div>

      <button type="button" class="profile-chip" @click="setNav('profile')">
        <span class="chip-avatar">{{ profile.initials }}</span>
        <span class="chip-meta">
          <span class="chip-name">{{ profile.full_name }}</span>
          <span class="chip-role">{{ profile.admin_label }}</span>
        </span>
        <AppIcon name="chevron-down" :size="14" class="chip-chevron" />
      </button>
    </div>
  </header>
</template>

<style scoped>
.topbar {
  height: 58px;
  padding: 0 24px;
  background: var(--bg-surface);
  border-bottom: 1px solid var(--border-color);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  position: sticky;
  top: 0;
  z-index: 30;
}

.topbar-left {
  display: flex;
  align-items: center;
  gap: 12px;
  min-width: 0;
}

.icon-btn {
  width: 32px;
  height: 32px;
  border-radius: 8px;
  border: 1px solid transparent;
  background: transparent;
  color: var(--text-secondary);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  position: relative;
  transition: background-color 0.15s ease, color 0.15s ease;
}

.icon-btn:hover {
  background: var(--bg-surface-subtle);
  color: var(--text-primary);
}

.breadcrumb {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
  white-space: nowrap;
}

.crumb-muted {
  color: var(--text-muted);
}

.crumb-sep {
  color: var(--text-subtle);
  font-size: 11px;
}

.crumb-current {
  color: var(--text-primary);
  font-weight: 600;
}

.topbar-center {
  flex: 1;
  max-width: 380px;
}

.search-box {
  position: relative;
  display: flex;
  align-items: center;
  width: 100%;
  height: 34px;
  padding: 0 10px;
  border-radius: 8px;
  background: var(--bg-surface-subtle);
  border: 1px solid var(--border-color);
}

.search-box:focus-within {
  background: var(--bg-surface);
  border-color: var(--text-muted);
}

.search-icon {
  color: var(--text-subtle);
  flex-shrink: 0;
  margin-right: 8px;
}

.search-input {
  flex: 1;
  min-width: 0;
  border: none;
  outline: none;
  background: transparent;
  font-size: 12.5px;
  color: var(--text-primary);
}

.search-input::placeholder {
  color: var(--text-subtle);
}

.kbd-hint {
  font-size: 10.5px;
  padding: 1px 5px;
  border-radius: 4px;
  background: var(--bg-surface);
  border: 1px solid var(--border-color);
  color: var(--text-muted);
}

.search-dropdown {
  position: absolute;
  top: calc(100% + 6px);
  left: 0;
  right: 0;
  padding: 6px;
  box-shadow: var(--shadow-popover);
  z-index: 50;
}

.search-empty {
  padding: 10px;
  font-size: 12px;
  color: var(--text-muted);
  text-align: center;
}

.search-result-row {
  width: 100%;
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 7px 8px;
  border: none;
  background: transparent;
  border-radius: 6px;
  text-align: left;
  font-size: 12.5px;
}

.search-result-row:hover {
  background: var(--bg-surface-subtle);
}

.result-type {
  font-size: 10px;
  font-weight: 600;
  text-transform: uppercase;
  padding: 2px 6px;
  border-radius: 4px;
  background: var(--bg-surface-subtle);
  color: var(--text-secondary);
}

.result-label {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.topbar-right {
  display: flex;
  align-items: center;
  gap: 8px;
}

.notif-wrap {
  position: relative;
}

.notif-dot {
  position: absolute;
  top: 7px;
  right: 7px;
  width: 6px;
  height: 6px;
  border-radius: 999px;
  background: var(--danger-dot);
  border: 1.5px solid var(--bg-surface);
}

.notif-popover {
  position: absolute;
  right: 0;
  top: calc(100% + 8px);
  width: 280px;
  padding: 10px;
  box-shadow: var(--shadow-popover);
  z-index: 50;
}

.notif-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 12px;
  font-weight: 600;
  padding-bottom: 8px;
  border-bottom: 1px solid var(--border-subtle);
}

.notif-link {
  border: none;
  background: transparent;
  font-size: 11px;
  color: var(--text-muted);
}

.notif-link:hover {
  color: var(--text-primary);
}

.notif-item {
  padding: 8px 6px;
  border-radius: 6px;
  cursor: pointer;
}

.notif-item:hover {
  background: var(--bg-surface-subtle);
}

.notif-title {
  font-size: 12px;
  font-weight: 600;
}

.notif-sub {
  font-size: 11.5px;
  color: var(--text-muted);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.profile-chip {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 4px 8px 4px 4px;
  border-radius: 999px;
  border: 1px solid transparent;
  background: transparent;
}

.profile-chip:hover {
  background: var(--bg-surface-subtle);
}

.chip-avatar {
  width: 28px;
  height: 28px;
  border-radius: 999px;
  background: #0f172a;
  color: #ffffff;
  font-size: 11px;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.chip-meta {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  line-height: 1.15;
}

.chip-name {
  font-size: 12.5px;
  font-weight: 600;
  color: var(--text-primary);
}

.chip-role {
  font-size: 10.5px;
  color: var(--text-muted);
}

.chip-chevron {
  color: var(--text-subtle);
}

@media (max-width: 760px) {
  .topbar {
    padding: 0 14px;
  }

  .topbar-center {
    display: none;
  }

  .chip-meta {
    display: none;
  }
}
</style>
