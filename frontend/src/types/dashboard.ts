export type NavSectionId =
  | 'dashboard'
  | 'todos'
  | 'calendar'
  | 'schedule'
  | 'monthly-review'
  | 'profile'
  | 'projects'
  | 'skills'
  | 'experiences'
  | 'education'
  | 'messages'
  | 'settings'
  | 'public-portfolio'
  | 'login'

export type TaskStatus = 'todo' | 'in_progress' | 'review' | 'done' | 'cancelled'
export type TaskPriority = 'low' | 'normal' | 'medium' | 'high' | 'urgent'
export type QueueFilter = 'all' | 'assigned' | 'urgent'
export type ActivityRange = 'weekly' | 'monthly' | 'sprint'
export type TodoViewMode = 'list' | 'kanban' | 'calendar'
export type TodoGroupBy = 'status' | 'priority' | 'category'

export interface Profile {
  id: number
  user_id: number | null
  full_name: string
  initials: string
  role_title: string
  admin_label: string
  headline: string
  tagline: string
  bio: string
  avatar_url: string | null
  resume_url: string | null
  email: string
  phone: string | null
  location: string
  website_url: string | null
  github_url: string | null
  linkedin_url: string | null
  facebook_url?: string | null
  telegram_url?: string | null
  twitter_url: string | null
  availability_status: 'available' | 'open_to_work' | 'busy' | 'unavailable'
  years_of_experience: number
  is_public: boolean
}

export interface Category {
  id: number
  name: string
  slug: string
  type: 'project' | 'skill' | 'goal' | 'task' | 'note' | 'general'
  color: string
  sort_order: number
  is_active: boolean
}

export interface Subtask {
  id: number
  task_id: number
  title: string
  is_completed: boolean
  completed_at: string | null
  sort_order: number
}

export interface TaskAttachment {
  id: number
  task_id: number
  original_name: string
  mime_type: string | null
  size_bytes: number | null
  source: string
  download_url: string
  local_blob_url?: string
  created_at?: string | null
}

export interface Task {
  id: number
  code: string
  category_id: number | null
  category_tag: string
  goal_id: number | null
  project_id: number | null
  title: string
  description: string | null
  status: TaskStatus
  priority: TaskPriority
  start_date: string | null
  due_label: string
  due_date: string | null
  is_overdue: boolean
  is_today: boolean
  assigned_to_me: boolean
  assignee_initials: string
  assignee_name: string
  extra_assignees?: string[]
  estimated_minutes: number | null
  tags: string[]
  completed_at: string | null
  completion_badge?: 'Finished' | 'Verified'
  visual_widget?: 'oauth-diagram' | 'webp-preview'
  kanban_order?: number
  subtasks: Subtask[]
  attachments?: TaskAttachment[]
}

export interface Goal {
  id: number
  category_id: number | null
  title: string
  description: string | null
  status: 'not_started' | 'in_progress' | 'completed' | 'on_hold'
  priority: TaskPriority
  progress: number
  target_value: number | null
  current_value: number
  unit: string | null
  target_date: string | null
  is_pinned: boolean
}

export interface NoteItem {
  id: number
  category_id: number | null
  goal_id: number | null
  project_id: number | null
  task_id: number | null
  title: string
  slug: string
  content: string | null
  tags: string[]
  color: string | null
  is_pinned: boolean
  is_archived: boolean
  is_public: boolean
}

export interface Project {
  id: number
  category_id: number | null
  goal_id: number | null
  title: string
  slug: string
  summary: string
  description: string
  tech_stack: string[]
  live_url: string | null
  repository_url: string | null
  image_url?: string | null
  client_name: string | null
  role: string | null
  status: 'planned' | 'in_progress' | 'completed' | 'archived'
  version: string
  views_count: number
  is_featured: boolean
  is_published: boolean
  sort_order: number
}

export interface SkillExperienceNote {
  id: number
  title: string
  context: string
  period: string
  content: string
  created_at: string
}

export interface Skill {
  id: number
  category_id: number | null
  category_name: string
  name: string
  slug: string
  proficiency: number
  level: 'beginner' | 'intermediate' | 'advanced' | 'expert'
  years_of_experience: number
  is_featured: boolean
  is_published: boolean
  sort_order: number
  image_url?: string | null
  experience_notes?: SkillExperienceNote[]
  certificate_ids?: number[]
  experience_ids?: number[]
}

export interface Experience {
  id: number
  company: string
  position: string
  employment_type: string
  location: string
  work_mode: 'onsite' | 'remote' | 'hybrid'
  start_date: string
  end_date: string | null
  is_current: boolean
  description: string
  highlights: string[]
  tech_stack: string[]
  is_published: boolean
}

export interface Education {
  id: number
  institution: string
  degree: string
  field_of_study: string
  location: string
  grade: string | null
  start_date: string
  end_date: string | null
  is_current: boolean
  activities: string[]
  is_published: boolean
}

export interface Certificate {
  id: number
  name: string
  issuing_organization: string
  credential_id: string | null
  issue_date: string
  does_not_expire: boolean
  skills: string[]
  is_published: boolean
  image_url?: string | null
}

export interface ContactMessage {
  id: number
  name: string
  email: string
  company: string | null
  subject: string
  message: string
  status: 'unread' | 'read' | 'replied' | 'archived'
  location: string | null
  received_label: string
}

export interface ActivityLogItem {
  id: number
  log_name: string
  action: 'commit' | 'view' | 'completed' | 'created' | 'message'
  title: string
  highlight_code?: string
  subtitle: string
  created_label: string
}

export interface SettingItem {
  id: number
  group: string
  key: string
  label: string
  description: string
  value: string
  type: 'boolean' | 'string' | 'number'
  is_public: boolean
}

export interface HeatmapSlot {
  dayIndex: number
  hourIndex: number
  level: 'empty' | 'blush' | 'mid' | 'high'
  hoursLogged: number
  summary: string
}

export interface ScheduleEvent {
  id: number
  title: string
  time: string
  dateLabel: string
  attendees: string[]
  extraCount: number
}

export type ScheduleGroup = 'school' | 'daily' | 'work' | 'personal'
export type ScheduleColor = 'emerald' | 'blue' | 'amber' | 'violet' | 'rose' | 'cyan' | 'slate'

export interface ScheduleTerm {
  id: string
  name: string
  date_from: string
  date_end: string
  time_from: string
  time_end: string
}

export interface ScheduleEntry {
  id: number
  title: string
  subtitle: string | null
  schedule_group: ScheduleGroup
  day_of_week: number | null
  start_time: string
  end_time: string
  location: string | null
  instructor: string | null
  category: string | null
  color: ScheduleColor
  spans_all_days: boolean
  specific_date: string | null
  notes: string | null
  is_active: boolean
  sort_order: number
}

export type LifePillar = 'programming' | 'body' | 'mindset' | 'daily_life'

export type PillarRatings = Partial<Record<LifePillar, number>>

export interface MonthlyTodoSnapshotItem {
  id: number
  code: string
  title: string
  status: TaskStatus
  priority: TaskPriority
  category_tag: string
  pillar: LifePillar
  date: string | null
  completed_at: string | null
}

export interface MonthlyRecordedSummary {
  total_tasks: number
  completed_tasks: number
  pending_tasks: number
  completion_rate: number
  active_days: number
  balance_score: number
  score: number
  grade: string
  pillar_counts: Record<LifePillar, { total: number; completed: number; share: number }>
  items?: MonthlyTodoSnapshotItem[]
}

export interface MonthlyReviewRecord {
  id?: number
  month: string
  overall_rating: number | null
  pillar_ratings: PillarRatings | null
  reflection: string | null
  recorded_summary: MonthlyRecordedSummary | null
  recorded_at: string | null
}

export interface TelegramConnectionInfo {
  linked: boolean
  chat_id: string | null
  telegram_username: string | null
  first_name: string | null
  is_active: boolean
  notify_new_contact: boolean
  notify_deadlines: boolean
  notify_daily_summary: boolean
  last_interaction_at: string | null
  last_notified_at: string | null
  link_token: string | null
  link_command: string | null
  deep_link: string | null
}

export interface TelegramBotStatus {
  bot_configured: boolean
  bot_username: string | null
  webhook_endpoint: string
  connection: TelegramConnectionInfo
}
