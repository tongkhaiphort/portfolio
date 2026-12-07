<script setup lang="ts">
import { computed } from 'vue'
import { useDashboardState } from '@/composables/useDashboardState'
import type { NavSectionId } from '@/types/dashboard'
import AppIcon, { type IconName } from '@/components/icons/AppIcon.vue'

interface NavItem {
  id: NavSectionId
  label: string
  icon: IconName
  badge?: number
}

const {
  activeNav,
  sidebarCollapsed,
  mobileMenuOpen,
  profile,
  pendingTodosCount,
  unreadMessagesCount,
  setNav,
  logout,
} = useDashboardState()

const workspaceItems = computed<NavItem[]>(() => [
  { id: 'dashboard', label: 'Dashboard', icon: 'dashboard' },
  { id: 'todos', label: 'Todo List', icon: 'check-circle', badge: pendingTodosCount.value },
  { id: 'calendar', label: 'Calendar', icon: 'calendar' },
  { id: 'schedule', label: 'Weekly Schedule', icon: 'clock' },
  { id: 'monthly-review', label: 'Monthly Review', icon: 'bar-chart' },
])

const portfolioItems = computed<NavItem[]>(() => [
  { id: 'profile', label: 'My Profile', icon: 'user' },
  { id: 'projects', label: 'Projects', icon: 'folder' },
  { id: 'skills', label: 'Skills', icon: 'code' },
  { id: 'experiences', label: 'Work Experience', icon: 'briefcase' },
  { id: 'education', label: 'Education', icon: 'graduation' },
  { id: 'messages', label: 'Messages', icon: 'mail', badge: unreadMessagesCount.value },
])

const systemItems: NavItem[] = [
  { id: 'settings', label: 'Settings', icon: 'settings' },
  { id: 'public-portfolio', label: 'View Public Portfolio', icon: 'external-link' },
]
</script>

<template>
  <div
    v-if="mobileMenuOpen"
    class="sidebar-backdrop"
    @click="mobileMenuOpen = false"
  />

  <aside
    class="sidebar"
    :class="{ collapsed: sidebarCollapsed, 'mobile-open': mobileMenuOpen }"
  >
    <div class="sidebar-header">
      <button type="button" class="brand-row" @click="setNav('dashboard')">
        <span class="brand-badge">
          <AppIcon name="brand" :size="16" />
        </span>
        <span v-if="!sidebarCollapsed" class="brand-name">NovaPortfolio</span>
      </button>
      <span v-if="!sidebarCollapsed" class="version-pill mono">v2.4</span>
    </div>

    <nav class="sidebar-nav">
      <div class="nav-group">
        <div v-if="!sidebarCollapsed" class="nav-label">WORKSPACE</div>
        <button
          v-for="item in workspaceItems"
          :key="item.id"
          type="button"
          class="nav-item"
          :class="{ active: activeNav === item.id }"
          :title="sidebarCollapsed ? item.label : undefined"
          @click="setNav(item.id)"
        >
          <span class="nav-icon-wrap">
            <AppIcon :name="item.icon" :size="16" />
          </span>
          <span v-if="!sidebarCollapsed" class="nav-text">{{ item.label }}</span>
          <span
            v-if="!sidebarCollapsed && item.badge && item.badge > 0"
            class="nav-badge"
            :class="{ 'badge-alert': item.id === 'messages', 'badge-sky': item.id === 'todos' }"
          >
            {{ item.badge }}
          </span>
        </button>
      </div>

      <div class="nav-group">
        <div v-if="!sidebarCollapsed" class="nav-label">PORTFOLIO MANAGEMENT</div>
        <button
          v-for="item in portfolioItems"
          :key="item.id"
          type="button"
          class="nav-item"
          :class="{ active: activeNav === item.id }"
          :title="sidebarCollapsed ? item.label : undefined"
          @click="setNav(item.id)"
        >
          <span class="nav-icon-wrap">
            <AppIcon :name="item.icon" :size="16" />
          </span>
          <span v-if="!sidebarCollapsed" class="nav-text">{{ item.label }}</span>
          <span
            v-if="!sidebarCollapsed && item.badge && item.badge > 0"
            class="nav-badge"
            :class="{ 'badge-alert': item.id === 'messages', 'badge-sky': item.id === 'todos' }"
          >
            {{ item.badge }}
          </span>
        </button>
      </div>

      <div class="nav-group">
        <div v-if="!sidebarCollapsed" class="nav-label">SYSTEM</div>
        <button
          v-for="item in systemItems"
          :key="item.id"
          type="button"
          class="nav-item"
          :class="{ active: activeNav === item.id }"
          :title="sidebarCollapsed ? item.label : undefined"
          @click="setNav(item.id)"
        >
          <span class="nav-icon-wrap">
            <AppIcon :name="item.icon" :size="16" />
          </span>
          <span v-if="!sidebarCollapsed" class="nav-text">{{ item.label }}</span>
        </button>
      </div>
    </nav>

    <div class="sidebar-footer">
      <div class="user-card">
        <button type="button" class="user-profile-link" title="Open My Profile" @click="setNav('profile')">
          <div class="user-avatar">
            <img v-if="profile.avatar_url" :src="profile.avatar_url" :alt="profile.full_name" class="user-avatar-img" />
            <span v-else>{{ profile.initials }}</span>
          </div>
          <div v-if="!sidebarCollapsed" class="user-meta">
            <div class="user-name">{{ profile.full_name }}</div>
            <div class="user-role">{{ profile.role_title }}</div>
          </div>
        </button>
        <button
          v-if="!sidebarCollapsed"
          type="button"
          class="logout-btn"
          title="Sign out"
          aria-label="Sign out"
          @click="logout()"
        >
          <AppIcon name="logout" :size="15" />
        </button>
      </div>
    </div>
  </aside>
</template>

<style scoped>
.sidebar-backdrop {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.45);
  z-index: 35;
  display: none;
}

.sidebar {
  width: 236px;
  min-width: 236px;
  height: 100vh;
  position: sticky;
  top: 0;
  display: flex;
  flex-direction: column;
  background: linear-gradient(180deg, var(--sidebar-bg) 0%, var(--sidebar-bg-deep) 100%);
  color: var(--sidebar-text);
  border-right: 1px solid var(--sidebar-border);
  transition: width 0.2s ease, min-width 0.2s ease, transform 0.2s ease;
  z-index: 40;
}

.sidebar.collapsed {
  width: 68px;
  min-width: 68px;
}

.sidebar-header {
  height: 58px;
  padding: 0 14px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  border-bottom: 1px solid var(--sidebar-border);
}

.brand-row {
  display: flex;
  align-items: center;
  gap: 10px;
  background: transparent;
  border: none;
  color: #ffffff;
  padding: 2px 0;
}

.brand-badge {
  width: 29px;
  height: 29px;
  border-radius: 8px;
  background: linear-gradient(180deg, #2563eb 0%, #1e40af 100%);
  color: #ffffff;
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.4),
    0 2px 0 #172554,
    0 4px 12px rgba(29, 78, 216, 0.42);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.brand-name {
  font-size: 14px;
  font-weight: 600;
  letter-spacing: -0.02em;
}

.version-pill {
  font-size: 10px;
  padding: 2px 6px;
  border-radius: 5px;
  background: rgba(29, 78, 216, 0.22);
  color: #93c5fd;
  border: 1px solid rgba(59, 130, 246, 0.34);
}

.sidebar-nav {
  flex: 1;
  overflow-y: auto;
  padding: 16px 10px;
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.nav-group {
  display: flex;
  flex-direction: column;
  gap: 3px;
}

.nav-label {
  padding: 0 10px 6px;
  font-size: 10px;
  font-weight: 600;
  letter-spacing: 0.08em;
  color: var(--sidebar-text-muted);
}

.nav-item {
  width: 100%;
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 8px 10px;
  border-radius: 9px;
  border: 1px solid transparent;
  background: transparent;
  color: #a1a1aa;
  font-size: 13px;
  font-weight: 500;
  text-align: left;
  position: relative;
  transition: background-color 0.15s ease, color 0.15s ease, transform 0.1s ease;
}

.sidebar.collapsed .nav-item {
  justify-content: center;
  padding: 9px;
}

.nav-item:hover {
  background: rgba(255, 255, 255, 0.06);
  color: #f4f4f6;
}

.nav-item:active {
  transform: translateY(1px);
}

.nav-item.active {
  background: var(--sidebar-active-bg);
  border-color: rgba(255, 255, 255, 0.12);
  color: var(--sidebar-text-active);
  box-shadow:
    inset 0 1px 0 rgba(255, 255, 255, 0.12),
    0 2px 0 rgba(0, 0, 0, 0.5),
    0 4px 14px rgba(0, 0, 0, 0.35);
}

.nav-item.active .nav-icon-wrap {
  color: #3b82f6;
}

.nav-icon-wrap {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  opacity: 0.9;
}

.nav-text {
  flex: 1;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.nav-badge {
  min-width: 20px;
  height: 18px;
  padding: 0 6px;
  border-radius: 999px;
  background: rgba(148, 163, 184, 0.18);
  color: #e2e8f0;
  font-size: 11px;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.nav-badge.badge-sky {
  background: linear-gradient(180deg, #2563eb 0%, #1d4ed8 100%);
  color: #ffffff;
  box-shadow: 0 1px 0 #172554;
}

.nav-badge.badge-alert {
  background: linear-gradient(180deg, #f43f5e 0%, #e11d48 100%);
  color: #ffffff;
  box-shadow: 0 1px 0 #881337;
}

.sidebar-footer {
  padding: 12px 10px;
  border-top: 1px solid var(--sidebar-border);
}

.user-card {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 8px 10px;
  border-radius: 10px;
  background: rgba(255, 255, 255, 0.04);
  border: 1px solid rgba(255, 255, 255, 0.06);
}

.user-profile-link {
  flex: 1;
  min-width: 0;
  display: flex;
  align-items: center;
  gap: 10px;
  border: none;
  background: transparent;
  padding: 0;
  text-align: left;
  color: inherit;
}

.sidebar.collapsed .user-card {
  justify-content: center;
  padding: 6px;
}

.user-avatar {
  width: 30px;
  height: 30px;
  border-radius: 999px;
  background: linear-gradient(135deg, #2563eb 0%, #1e40af 100%);
  border: 1px solid rgba(255, 255, 255, 0.28);
  color: #ffffff;
  font-size: 11px;
  font-weight: 600;
  box-shadow: 0 2px 6px rgba(29, 78, 216, 0.4);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  overflow: hidden;
}

.user-avatar-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  object-position: center 20%;
  display: block;
}

.user-meta {
  flex: 1;
  min-width: 0;
}

.user-name {
  font-size: 12.5px;
  font-weight: 600;
  color: #ffffff;
  line-height: 1.25;
}

.user-role {
  font-size: 11px;
  color: #a1a1aa;
  line-height: 1.25;
}

.logout-btn {
  width: 26px;
  height: 26px;
  border-radius: 6px;
  border: none;
  background: transparent;
  color: #a1a1aa;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.logout-btn:hover {
  background: rgba(255, 255, 255, 0.08);
  color: #ffffff;
}

@media (max-width: 960px) {
  .sidebar-backdrop {
    display: block;
  }

  .sidebar {
    position: fixed;
    left: 0;
    top: 0;
    transform: translateX(-100%);
  }

  .sidebar.mobile-open {
    transform: translateX(0);
  }
}
</style>
