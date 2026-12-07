import profileAvatar from '@/assets/profile-avatar.jpg'
import type {
  ActivityLogItem,
  Category,
  Certificate,
  ContactMessage,
  Education,
  Experience,
  Goal,
  HeatmapSlot,
  Profile,
  Project,
  ScheduleEntry,
  ScheduleEvent,
  SettingItem,
  Skill,
  Task,
} from '@/types/dashboard'

export const initialProfile: Profile = {
  id: 1,
  user_id: 1,
  full_name: 'Phort Tongkhai',
  initials: 'PT',
  role_title: 'Backend Developer & Full-Stack Builder',
  admin_label: 'Admin',
  headline: 'Backend Developer Building End-to-End Web Applications',
  tagline: 'Year 2 MIS Student at SETEC Institute building RESTful APIs and end-to-end web applications.',
  bio: 'I focus on developing reliable backend systems, designing RESTful APIs, and building practical end-to-end web applications.',
  avatar_url: profileAvatar,
  resume_url: 'https://novaportfolio.dev/resume.pdf',
  email: 'tongkhaiphort@gmail.com',
  phone: '+855 (012) 555-0194',
  location: 'Phnom Penh, Cambodia',
  website_url: 'https://novaportfolio.dev',
  github_url: 'https://github.com/tongkhaiphort',
  linkedin_url: 'https://www.linkedin.com/in/tongkhai-phort-65183339b?utm_source=share_via&utm_content=profile&utm_medium=member_ios',
  facebook_url: 'https://www.facebook.com/share/1CJbQjKdfN/?mibextid=wwXIfr',
  telegram_url: 'https://t.me/tongkhai08',
  twitter_url: null,
  availability_status: 'open_to_work',
  years_of_experience: 2,
  is_public: true,
}

export const initialCategories: Category[] = []

export const initialGoals: Goal[] = []

export const initialTasks: Task[] = []

export const initialProjects: Project[] = [
  {
    id: 3,
    category_id: 1,
    goal_id: 1,
    title: 'CinemaGo â€” Vue Movie App',
    slug: 'vue-movie-app',
    summary: 'A live Vue.js & Vite movie discovery web application hosted on Vercel. Visitors can explore trending films, search and filter movie catalogs, inspect film details, and save titles to favorites.',
    description: 'Built and deployed CinemaGo, a responsive movie discovery app using Vue.js and Vite on Vercel. Features interactive movie browsing, search and filtering, movie detail views with release metadata and ratings, and favorites/watchlist management.',
    tech_stack: ['Vue.js', 'Vite', 'Tailwind CSS', 'Vercel'],
    live_url: 'https://vue-movie-app-roan.vercel.app/',
    repository_url: 'https://github.com/tongkhaiphort',
    client_name: 'Live Project',
    role: 'Frontend Developer',
    status: 'completed',
    version: 'Live on Vercel',
    views_count: 540,
    is_featured: true,
    is_published: true,
    sort_order: 1,
  },
  {
    id: 1,
    category_id: 2,
    goal_id: 1,
    title: 'Restaurant Ordering System',
    slug: 'restaurant-ordering-system',
    summary: 'I coordinate a three-person backend team working on a restaurant ordering system. My focus is the Laravel API for staff login and administration. Working with the frontend team has taught me to think about what each screen needs from the API.',
    description: 'I coordinate a three-person backend team working on a restaurant ordering system. My focus is the Laravel API for staff login and administration. Working with the frontend team has taught me to think about what each screen needs from the API.',
    tech_stack: ['Laravel', 'PHP', 'MySQL', 'REST API'],
    live_url: null,
    repository_url: 'https://github.com/tongkhaiphort',
    client_name: 'Team project',
    role: 'Backend Coordinator (3-person team)',
    status: 'in_progress',
    version: 'In development',
    views_count: 420,
    is_featured: true,
    is_published: true,
    sort_order: 2,
  },
  {
    id: 2,
    category_id: 1,
    goal_id: 1,
    title: 'Personal Portfolio & Task Dashboard',
    slug: 'personal-portfolio-task-dashboard',
    summary: 'Iâ€™m building a portfolio to share my projects and a dashboard to organize my tasks. Iâ€™ve built the login and logout APIs in Laravel. My next step is connecting the Vue.js dashboard so I can manage tasks after signing in.',
    description: 'Iâ€™m building a portfolio to share my projects and a dashboard to organize my tasks. Iâ€™ve built the login and logout APIs in Laravel. My next step is connecting the Vue.js dashboard so I can manage tasks after signing in.',
    tech_stack: ['Laravel', 'Vue.js', 'Tailwind CSS', 'MySQL'],
    live_url: null,
    repository_url: 'https://github.com/tongkhaiphort',
    client_name: 'Personal project',
    role: 'Full-Stack Developer',
    status: 'in_progress',
    version: 'In development',
    views_count: 315,
    is_featured: true,
    is_published: true,
    sort_order: 3,
  },
]

export const initialSkills: Skill[] = [
  {
    id: 1,
    category_id: 1,
    category_name: 'Frontend',
    name: 'Vue.js & Tailwind CSS',
    slug: 'vuejs-tailwind-css',
    proficiency: 88,
    level: 'intermediate',
    years_of_experience: 1.5,
    is_featured: true,
    is_published: true,
    sort_order: 1,
    image_url: null,
    certificate_ids: [],
    experience_notes: [
      {
        id: 901,
        title: 'Frontend Course & Internship',
        context: 'ETEC Center',
        period: 'Frontend Internship',
        content: 'I completed a frontend development course and used these tools during my frontend internship.',
        created_at: '2026-06-10',
      },
    ],
  },
  {
    id: 2,
    category_id: 3,
    category_name: 'Backend',
    name: 'PHP & Laravel',
    slug: 'php-laravel',
    proficiency: 86,
    level: 'intermediate',
    years_of_experience: 1.0,
    is_featured: true,
    is_published: true,
    sort_order: 2,
    image_url: null,
    certificate_ids: [],
    experience_notes: [
      {
        id: 902,
        title: 'Backend Course & API Development',
        context: 'ETEC Center',
        period: 'Backend Internship',
        content: 'I completed a backend development course and now use Laravel to build APIs during my internship.',
        created_at: '2026-10-15',
      },
    ],
  },
  {
    id: 3,
    category_id: 3,
    category_name: 'Database',
    name: 'MySQL',
    slug: 'mysql',
    proficiency: 84,
    level: 'intermediate',
    years_of_experience: 1.5,
    is_featured: true,
    is_published: true,
    sort_order: 3,
    image_url: null,
    certificate_ids: [],
    experience_notes: [
      {
        id: 903,
        title: 'Relational Tables & Laravel Migrations',
        context: 'Projects & Coursework',
        period: 'SETEC & ETEC',
        content: 'I work with tables, relationships, and Laravel migrations for my projects.',
        created_at: '2026-10-20',
      },
    ],
  },
  {
    id: 4,
    category_id: 3,
    category_name: 'Team Workflow',
    name: 'Git & GitHub',
    slug: 'git-github',
    proficiency: 85,
    level: 'intermediate',
    years_of_experience: 1.5,
    is_featured: true,
    is_published: true,
    sort_order: 4,
    image_url: null,
    certificate_ids: [],
    experience_notes: [
      {
        id: 904,
        title: 'Shared Codebase Collaboration',
        context: 'ETEC Center',
        period: 'Internship Workflow',
        content: 'I use commits, branches, and merges to coordinate changes with my team.',
        created_at: '2026-11-01',
      },
    ],
  },
  {
    id: 5,
    category_id: 2,
    category_name: 'Java Backend',
    name: 'Spring Boot',
    slug: 'spring-boot',
    proficiency: 58,
    level: 'beginner',
    years_of_experience: 0.5,
    is_featured: false,
    is_published: true,
    sort_order: 5,
    image_url: null,
    certificate_ids: [],
    experience_notes: [
      {
        id: 905,
        title: 'Java Backend Basics',
        context: 'Continuous Learning',
        period: 'Ongoing',
        content: 'I know the basics and am continuing to learn how to build backend applications with Java.',
        created_at: '2026-11-18',
      },
    ],
  },
]

export const initialExperiences: Experience[] = [
  {
    id: 1,
    company: 'ETEC Center',
    position: 'Backend Intern',
    employment_type: 'Unpaid Internship',
    location: 'Phnom Penh, Cambodia',
    work_mode: 'onsite',
    start_date: '2026-08-01',
    end_date: null,
    is_current: true,
    description: 'My unpaid internship at ETEC Center gave me a chance to put my coursework into practice. One of the most valuable things I learned was how to work on a shared codebase. I use Git branches to develop a feature, share my changes on GitHub, and merge my work with my teammatesâ€™ changes.',
    highlights: [
      'Build RESTful APIs with PHP and Laravel to support frontend screens.',
      'Use Git branches and GitHub merges to collaborate on a shared codebase.',
      'Design MySQL tables, relationships, and Laravel database migrations.',
    ],
    tech_stack: ['PHP', 'Laravel', 'MySQL', 'Git & GitHub'],
    is_published: true,
  },
  {
    id: 2,
    company: 'ETEC Center',
    position: 'Frontend Intern',
    employment_type: 'Internship Completed',
    location: 'Phnom Penh, Cambodia',
    work_mode: 'onsite',
    start_date: '2026-03-01',
    end_date: '2026-07-31',
    is_current: false,
    description: 'Completed my frontend internship building responsive interfaces with Vue.js and Tailwind CSS before continuing at ETEC Center as a backend intern.',
    highlights: [
      'Built interactive UI screens using Vue.js and Tailwind CSS.',
      'Applied frontend coursework in a practical team environment.',
    ],
    tech_stack: ['Vue.js', 'Tailwind CSS', 'JavaScript', 'Git'],
    is_published: true,
  },
]

export const initialEducation: Education[] = [
  {
    id: 1,
    institution: 'SETEC Institute',
    degree: 'Year 2 Student',
    field_of_study: 'Management Information Systems (MIS)',
    location: 'Phnom Penh, Cambodia',
    grade: 'Year 2 Â· Current Student',
    start_date: '2025-01-01',
    end_date: null,
    is_current: true,
    activities: ['Frontend Development Course', 'Backend Development Course'],
    is_published: true,
  },
]

export const initialCertificates: Certificate[] = [
  {
    id: 1,
    name: 'Frontend Development Course',
    issuing_organization: 'ETEC Center',
    credential_id: 'ETEC-FE-2026',
    issue_date: '2026-06-15',
    does_not_expire: true,
    skills: ['Vue.js', 'Tailwind CSS', 'JavaScript'],
    is_published: true,
  },
  {
    id: 2,
    name: 'Backend Development Course',
    issuing_organization: 'ETEC Center',
    credential_id: 'ETEC-BE-2026',
    issue_date: '2026-10-01',
    does_not_expire: true,
    skills: ['PHP', 'Laravel', 'MySQL'],
    is_published: true,
  },
]

export const initialContacts: ContactMessage[] = []

export const initialActivityLogs: ActivityLogItem[] = []

export const initialSettings: SettingItem[] = [
  {
    id: 1,
    group: 'portfolio',
    key: 'public_portfolio_enabled',
    label: 'Public Portfolio Live',
    description: 'Make your public portfolio showcase, skills, and contact form reachable to visitors.',
    value: 'true',
    type: 'boolean',
    is_public: true,
  },
  {
    id: 2,
    group: 'portfolio',
    key: 'open_to_inquiries',
    label: 'Accept Contact Inquiries',
    description: 'Allow recruiters and clients to submit messages protected by Cloudflare Turnstile.',
    value: 'true',
    type: 'boolean',
    is_public: true,
  },
  {
    id: 3,
    group: 'workspace',
    key: 'sprint_goal_percent',
    label: 'Sprint Completion Goal (%)',
    description: 'Target completion threshold shown on the Overview Completion Rate card.',
    value: '80',
    type: 'number',
    is_public: false,
  },
  {
    id: 4,
    group: 'workspace',
    key: 'api_base_url',
    label: 'Laravel REST API Endpoint',
    description: 'Backend endpoint URL used by Axios for authenticated workspace sync.',
    value: 'http://localhost:8000/api',
    type: 'string',
    is_public: false,
  },
]

export const activityDays = [
  { label: '01 Apr', isToday: false },
  { label: '02 Apr', isToday: false },
  { label: '03 Apr', isToday: false },
  { label: '04 Apr', isToday: false },
  { label: '05 Apr', isToday: false },
  { label: '06 Apr', isToday: false },
  { label: '07 Apr', isToday: true },
  { label: '08 Apr', isToday: false },
  { label: '09 Apr', isToday: false },
]

export const activityHours = ['2pm', '1pm', '12pm', '11am']

// Matches visual cadence in reference heatmap (4 rows x 9 cols)
const weeklyHeatmapPattern: Array<Array<'empty' | 'blush' | 'mid' | 'high'>> = [
  // 2pm
  ['empty', 'empty', 'blush', 'blush', 'blush', 'empty', 'mid', 'empty', 'empty'],
  // 1pm
  ['blush', 'high', 'empty', 'empty', 'high', 'high', 'high', 'mid', 'empty'],
  // 12pm
  ['high', 'empty', 'mid', 'mid', 'empty', 'high', 'high', 'empty', 'empty'],
  // 11am
  ['empty', 'high', 'high', 'high', 'blush', 'empty', 'high', 'empty', 'empty'],
]

export const initialHeatmapSlots: HeatmapSlot[] = weeklyHeatmapPattern.flatMap((row, hourIndex) =>
  row.map((level, dayIndex) => {
    const hoursLogged =
      level === 'high' ? 1.0 : level === 'mid' ? 0.7 : level === 'blush' ? 0.4 : 0
    const summaryMap = {
      high: 'Deep engineering focus block',
      mid: 'Code review & architecture sync',
      blush: 'Urgent bug triage / hotfix',
      empty: 'No focus block logged',
    }
    return {
      dayIndex,
      hourIndex,
      level,
      hoursLogged,
      summary: summaryMap[level],
    }
  }),
)

export const initialScheduleEvent: ScheduleEvent = {
  id: 1,
  title: 'Team Sync & Architecture Review',
  time: '09:00',
  dateLabel: '07 Apr (Today)',
  attendees: ['AR'],
  extraCount: 3,
}

export const initialScheduleEntries: ScheduleEntry[] = []

export const reachTrafficVelocity = [180, 240, 215, 295, 260, 340, 420, 485, 510, 455, 360, 410]
