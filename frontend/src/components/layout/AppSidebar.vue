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
  notify,
} = useDashboardState()

const workspaceItems = computed<NavItem[]>(() => [
  { id: 'dashboard', label: 'Dashboard', icon: 'dashboard' },
  { id: 'todos', label: 'Todo List', icon: 'check-circle', badge: pendingTodosCount.value },
  { id: 'calendar', label: 'Calendar', icon: 'calendar' },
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
        <div class="user-avatar">{{ profile.initials }}</div>
        <div v-if="!sidebarCollapsed" class="user-meta">
          <div class="user-name">{{ profile.full_name }}</div>
          <div class="user-role">{{ profile.role_title }}</div>
        </div>
        <button
          v-if="!sidebarCollapsed"
          type="button"
          class="logout-btn"
          title="Session options"
          @click="notify('Signed in as ' + profile.email)"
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
  background: var(--sidebar-bg);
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
  width: 28px;
  height: 28px;
  border-radius: 7px;
  background: #ffffff;
  color: #0f172a;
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
  background: rgba(255, 255, 255, 0.08);
  color: #94a3b8;
  border: 1px solid rgba(255, 255, 255, 0.08);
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
  border-radius: 8px;
  border: none;
  background: transparent;
  color: #94a3b8;
  font-size: 13px;
  font-weight: 500;
  text-align: left;
  transition: background-color 0.15s ease, color 0.15s ease;
}

.sidebar.collapsed .nav-item {
  justify-content: center;
  padding: 9px;
}

.nav-item:hover {
  background: rgba(255, 255, 255, 0.05);
  color: #f8fafc;
}

.nav-item.active {
  background: var(--sidebar-active-bg);
  color: var(--sidebar-text-active);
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

.sidebar.collapsed .user-card {
  justify-content: center;
  padding: 6px;
}

.user-avatar {
  width: 30px;
  height: 30px;
  border-radius: 999px;
  background: #1e293b;
  border: 1px solid rgba(255, 255, 255, 0.18);
  color: #ffffff;
  font-size: 11px;
  font-weight: 600;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.user-meta {
  flex: 1;
  min-width: 0;
}

.user-name {
  font-size: 12.5px;
  font-weight: 600;
  color: #f8fafc;
  line-height: 1.25;
}

.user-role {
  font-size: 11px;
  color: #94a3b8;
  line-height: 1.25;
}

.logout-btn {
  width: 26px;
  height: 26px;
  border-radius: 6px;
  border: none;
  background: transparent;
  color: #94a3b8;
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
