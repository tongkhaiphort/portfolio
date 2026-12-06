import type { IconName } from '@/components/icons/AppIcon.vue'
import type { TheSvgKey } from '@/components/icons/TheSvgBrand.vue'
import cinemagoPreview from '@/assets/projects/cinemago-preview.jpg'
import smartTourismPreview from '@/assets/projects/smart-tourism-preview.jpg'
import skShoesPreview from '@/assets/projects/sk-shoes-preview.jpg'
import certJavaSpringBoot from '@/assets/certificates/cert-java-springboot.jpg'
import certPhpLaravel from '@/assets/certificates/cert-php-laravel.jpg'
import certKruInternship from '@/assets/certificates/cert-kru-internship.jpg'
import certFrontendVue from '@/assets/certificates/cert-frontend-vue.jpg'
import certCppOopAlgo from '@/assets/certificates/cert-cpp-oop-algo.jpg'
import certComputerNetwork from '@/assets/certificates/cert-computer-network.jpg'
import certPythonFlask from '@/assets/certificates/cert-python-flask.jpg'

export interface HighlightMetric {
  value: string
  label: string
}

export interface QuickInfoRow {
  label: string
  value: string
  highlight?: boolean
}

export interface CorePrinciple {
  title: string
  description: string
  icon: IconName
}

export interface TechToolItem {
  label: string
  icon: TheSvgKey
  secondaryIcon?: TheSvgKey
  note?: string
}

export interface TechStackCategory {
  category: string
  focusBadge: string
  description: string
  icon: IconName
  tools: TechToolItem[]
}

export interface JourneyCertificate {
  id: string
  title: string
  issuer: string
  granted: string
  credentialId: string
  image: string
}

export interface DevJourneyItem {
  period: string
  title: string
  organization?: string
  description: string
  current?: boolean
  certificates?: JourneyCertificate[]
}

export interface TrainingRecognitionItem {
  certificateId: string
  category: 'COURSE' | 'INTERNSHIP'
  status: string
  title: string
  issuer: string
  granted: string
  credentialId: string
  summary: string
  ctaLabel: string
}

export interface ShowcaseProject {
  number: string
  title: string
  focusBadge: string
  techStack: Array<{ label: string; icon: TheSvgKey }>
  overview: string
  highlights: string[]
  liveUrl?: string
  sourceUrl?: string
  previewImage?: string
}

export const ABOUT_SECTION_HEADER = {
  kicker: 'ABOUT ME',
  heading: 'Backend Developer Building End-to-End Web Applications',
  subtitle:
    'I focus on developing reliable backend systems, designing RESTful APIs, and building practical web applications that solve real-world problems.',
}

export const ABOUT_HIGHLIGHTS: HighlightMetric[] = [
  { value: '1+', label: 'Year of Intensive Coding' },
  { value: '20+', label: 'Technologies & Design Tools Explored' },
  { value: '3', label: 'Featured Full-Stack & Web Projects' },
]

export const ABOUT_NARRATIVE: string[] = [
  'I am Phort Tong Khai, a Year 2 Management Information Systems (MIS) student at SETEC Institute with a strong interest in backend development. My programming journey started with C++, Object-Oriented Programming (OOP), algorithms, computer networking, and Python (Flask) at ETEC, and I have expanded my experience through hands-on projects, a frontend developer internship, and specialized backend training using Java, Spring Boot, PHP, Laravel, and C#.',
  'I enjoy designing relational databases, developing RESTful APIs, implementing authentication and authorization, and organizing business logic into clean, maintainable code. I focus on building reliable applications with proper validation, structured architecture, and clear error handling.',
  'Alongside backend development, I work with Vue.js, JavaScript, Tailwind CSS, Bootstrap, HTML, and CSS—supported by UI/UX design skills in Figma, Adobe XD, Photoshop, Illustrator, and InDesign—to build responsive user interfaces and integrate them seamlessly with backend services. This allows me to understand and execute the full development lifecycle, from database schema design to user experience.',
  'Currently, I am advancing my skills through a Java & Spring Boot Backend Scholarship while strengthening my knowledge in backend architecture, API testing with Postman, PostgreSQL database optimization, and scalable system design. My goal is to become a skilled backend developer by continuously learning, solving practical problems, and building applications that people can rely on.',
]

export const QUICK_INFO_ITEMS: QuickInfoRow[] = [
  { label: 'Name', value: 'Phort Tong Khai' },
  { label: 'Based in', value: 'Cambodia' },
  { label: 'Education', value: 'Year 2, Management Information Systems (MIS) — SETEC Institute' },
  {
    label: 'Specialization',
    value: 'RESTful APIs, relational database design, authentication, and backend development (Java Spring Boot & PHP Laravel)',
  },
  {
    label: 'Currently Improving',
    value: 'Java Spring Boot architecture, API testing (Postman), PostgreSQL optimization, and scalable backend patterns',
  },
  {
    label: 'Availability',
    value: 'Open to backend or full-stack internships and junior developer opportunities',
    highlight: true,
  },
]

export const CORE_PRINCIPLES: CorePrinciple[] = [
  {
    title: 'Schema First',
    description:
      'I design normalized, clear database relationships in MySQL and PostgreSQL before writing API endpoints.',
    icon: 'database',
  },
  {
    title: 'Reliable by Design',
    description:
      'I prioritize input validation, role-based authentication, clear error handling, and clean, maintainable OOP code.',
    icon: 'shield',
  },
  {
    title: 'Build, Test & Improve',
    description:
      'I build practical, real-world applications—from restaurant management systems to smart tourism platforms—and continuously refine them through API testing, team collaboration, and hands-on iteration.',
    icon: 'git-commit',
  },
]

export const TECH_STACK_CATEGORIES: TechStackCategory[] = [
  {
    category: 'Backend',
    focusBadge: 'Core Specialization',
    description:
      'Designing structured RESTful APIs, role-based access control, validation pipelines, and clean OOP business logic grounded in Java, PHP, C#, C++, and Python.',
    icon: 'terminal',
    tools: [
      { label: 'Java', icon: 'java' },
      { label: 'Spring Boot', icon: 'spring-boot' },
      { label: 'PHP', icon: 'php' },
      { label: 'Laravel', icon: 'laravel' },
      { label: 'RESTful API Design', icon: 'openapi' },
      { label: 'C#', icon: 'csharp' },
      { label: 'C++', icon: 'cplusplus' },
      { label: 'Python (Flask)', icon: 'python', secondaryIcon: 'flask' },
    ],
  },
  {
    category: 'Frontend',
    focusBadge: 'Client Interfaces',
    description:
      'Building reactive single-page web interfaces, responsive grid systems, and seamless REST API integrations that turn backend workflows into clear screens.',
    icon: 'code',
    tools: [
      { label: 'Vue.js', icon: 'vue' },
      { label: 'JavaScript (ES6+)', icon: 'javascript' },
      { label: 'Tailwind CSS', icon: 'tailwindcss' },
      { label: 'Bootstrap 5', icon: 'bootstrap' },
      { label: 'HTML5', icon: 'html5' },
      { label: 'CSS3', icon: 'css3' },
    ],
  },
  {
    category: 'Databases',
    focusBadge: 'Schema & Storage',
    description:
      'Modeling normalized relational schemas, foreign-key integrity, Laravel migrations, and query optimization before writing endpoints.',
    icon: 'database',
    tools: [
      { label: 'PostgreSQL', icon: 'postgresql', note: 'Schemas, complex joins & query tuning' },
      { label: 'MySQL', icon: 'mysql', note: 'ER modeling, relationships & migrations' },
    ],
  },
  {
    category: 'UI/UX & Design',
    focusBadge: 'Product Craft',
    description:
      'Wireframing user journeys, reusable component layouts, and crisp visual assets so backend-powered applications feel effortless to navigate.',
    icon: 'layers',
    tools: [
      { label: 'Figma', icon: 'figma' },
      { label: 'Adobe XD', icon: 'xd' },
      { label: 'Photoshop', icon: 'photoshop' },
      { label: 'Illustrator', icon: 'illustrator' },
      { label: 'InDesign', icon: 'indesign' },
    ],
  },
  {
    category: 'Developer Tools',
    focusBadge: 'Workflow & Ops',
    description:
      'Collaborating through Git branches, GitHub pull requests, Postman API collection testing, containerized Docker runs, and daily VS Code debugging.',
    icon: 'sliders',
    tools: [
      { label: 'Git', icon: 'git' },
      { label: 'GitHub', icon: 'github' },
      { label: 'Postman', icon: 'postman' },
      { label: 'VS Code', icon: 'vscode' },
      { label: 'Docker', icon: 'docker' },
    ],
  },
]

export const DEV_JOURNEY_ITEMS: DevJourneyItem[] = [
  {
    period: 'Present',
    title: 'Year 2 MIS Student',
    organization: 'SETEC Institute',
    description:
      'Advancing coursework in database normalization, software engineering, and enterprise information systems while building full-stack portfolio applications.',
    current: true,
  },
  {
    period: 'September 15, 2026',
    title: 'Backend Development Scholarship',
    organization: 'Java & Spring Boot · ETEC Center',
    description:
      'Selected for specialized backend engineering training focused on enterprise Java architecture, REST API development, and relational database integration.',
    current: true,
    certificates: [
      {
        id: 'java-springboot',
        title: 'Basic / Advance Java, SpringBoot & Project Courses',
        issuer: 'ETEC Center',
        granted: 'September 15, 2026',
        credentialId: '2610475 ETEC',
        image: certJavaSpringBoot,
      },
    ],
  },
  {
    period: 'August 15, 2026',
    title: 'PHP & Laravel Full-Stack Program (4 Months)',
    organization: 'ETEC Center',
    description:
      'Mastered Object-Oriented PHP, MVC architecture, MySQL database design, authentication, and full-stack web application development with Laravel.',
    certificates: [
      {
        id: 'php-laravel',
        title: 'Basic / Advance PHP / OOP / MySQL / Laravel & Project Courses',
        issuer: 'ETEC Center',
        granted: 'August 15, 2026',
        credentialId: '2609141 ETEC',
        image: certPhpLaravel,
      },
    ],
  },
  {
    period: 'July 15, 2026',
    title: 'Frontend Developer Internship (10 Weeks)',
    organization: 'KRU IT Solution · ETEC Center',
    description:
      'Collaborated in an agile team environment at KRU IT Solution to build responsive web interfaces, integrate REST APIs, and manage version control workflows using Git.',
    certificates: [
      {
        id: 'kru-internship',
        title: 'Internship in Frontend Development',
        issuer: 'KRU IT Solution · ETEC Center',
        granted: 'July 15, 2026',
        credentialId: '0002026123',
        image: certKruInternship,
      },
    ],
  },
  {
    period: 'June 15, 2026',
    title: 'Modern Frontend Web Development (4 Months)',
    organization: 'ETEC Center',
    description:
      'Completed intensive training in HTML5, CSS3, Bootstrap, JavaScript, and reactive single-page applications using Vue.js.',
    certificates: [
      {
        id: 'frontend-vue',
        title: 'HTML, CSS, Bootstrap, JavaScript, VueJs & Project Courses',
        issuer: 'ETEC Center',
        granted: 'June 15, 2026',
        credentialId: '2607098 ETEC',
        image: certFrontendVue,
      },
    ],
  },
  {
    period: 'March 15, 2026',
    title: 'C++, OOP, Algorithms & Computer Networking (3.5 Months)',
    organization: 'ETEC Center',
    description:
      'Built a core computer science foundation in data structures, algorithms, Object-Oriented Programming (OOP), and network configuration.',
    certificates: [
      {
        id: 'cpp-oop-algo',
        title: 'Basic / Advance C++ / OOP / Algorithm & Project Courses',
        issuer: 'ETEC Center',
        granted: 'March 15, 2026',
        credentialId: '000191329ETEC',
        image: certCppOopAlgo,
      },
      {
        id: 'computer-network',
        title: 'Basic Computer / Network & Installation',
        issuer: 'ETEC Center',
        granted: 'March 15, 2026',
        credentialId: '000191233ETEC',
        image: certComputerNetwork,
      },
    ],
  },
  {
    period: 'March 15, 2026',
    title: 'Python & Flask Fundamentals (10 Weeks)',
    organization: 'ETEC Center · Server-Side Foundations',
    description:
      'Learned backend scripting, lightweight web routing, and server-side fundamentals with Python and Flask.',
    certificates: [
      {
        id: 'python-flask',
        title: 'Basic Python / Flask & Project Courses',
        issuer: 'ETEC Center',
        granted: 'March 15, 2026',
        credentialId: '3396ETEC',
        image: certPythonFlask,
      },
    ],
  },
]

export interface JourneyCertificateEntry extends JourneyCertificate {
  milestone: string
}

export const ALL_JOURNEY_CERTIFICATES: JourneyCertificateEntry[] = DEV_JOURNEY_ITEMS.flatMap(
  (item) =>
    (item.certificates ?? []).map((cert) => ({
      ...cert,
      milestone: item.title,
    })),
)

export const FEATURED_SHOWCASE_PROJECTS: ShowcaseProject[] = [
  {
    number: '01',
    title: 'Smart Tourism Platform',
    focusBadge: 'Backend & Full-Stack',
    techStack: [
      { label: 'Java', icon: 'java' },
      { label: 'Spring Boot', icon: 'spring-boot' },
      { label: 'PostgreSQL', icon: 'postgresql' },
      { label: 'Redis', icon: 'redis' },
      { label: 'Docker', icon: 'docker' },
      { label: 'React', icon: 'react' },
    ],
    overview:
      'A multi-role tourism, hospitality, and ticketing management platform designed to streamline bookings for hotels, restaurants, and local attractions. Built with a scalable REST API, role-based access control, and relational data modeling.',
    highlights: ['Multi-Role RBAC', 'Ticketing & Booking Flows', 'Redis Caching & Docker'],
    liveUrl: 'https://frontend-five-flax-uvf62aosky.vercel.app/',
    sourceUrl: 'https://github.com/orgs/TOURISM-PROJECT-SPRING/repositories',
    previewImage: smartTourismPreview,
  },
  {
    number: '02',
    title: 'Movie Discovery Web App',
    focusBadge: 'Frontend',
    techStack: [
      { label: 'Vue.js', icon: 'vue' },
      { label: 'JavaScript', icon: 'javascript' },
      { label: 'Tailwind CSS', icon: 'tailwindcss' },
      { label: 'CSS3', icon: 'css3' },
    ],
    overview:
      'An interactive, responsive frontend web application featuring dynamic movie sliders, category filtering, and clean UI components optimized for smooth user browsing.',
    highlights: ['Dynamic Movie Sliders', 'Category Filtering', 'Responsive Vue UI'],
    liveUrl: 'https://vue-movie-app-roan.vercel.app/',
    previewImage: cinemagoPreview,
  },
  {
    number: '03',
    title: 'SK-Shoes',
    focusBadge: 'Frontend · SETEC Assignment',
    techStack: [
      { label: 'HTML5', icon: 'html5' },
      { label: 'CSS3', icon: 'css3' },
      { label: 'JavaScript', icon: 'javascript' },
    ],
    overview:
      'A responsive running footwear e-commerce storefront developed as a SETEC Institute frontend assignment. Features an English/Khmer language switcher, featured sneaker hero, multi-brand strip, and storefront navigation across Home, Shop, Service, and Contact pages.',
    highlights: ['SETEC Assignment', 'ENG / KH Switcher', 'Responsive Storefront UI'],
    liveUrl: 'https://sk-shoes-front-end-project.vercel.app/project.html',
    sourceUrl: 'https://github.com/tongkhai-star/SkShoes_FrontEnd_Project',
    previewImage: skShoesPreview,
  },
]

export const TRAINING_RECOGNITION_ITEMS: TrainingRecognitionItem[] = [
  {
    certificateId: 'java-springboot',
    category: 'COURSE',
    status: 'Completed',
    title: 'Java & Spring Boot Training',
    issuer: 'ETEC Center',
    granted: 'September 15, 2026',
    credentialId: '2610475 ETEC',
    summary:
      'Completed intensive training in Java, Spring Boot, RESTful API development, and relational database integration.',
    ctaLabel: 'View Training Document',
  },
  {
    certificateId: 'php-laravel',
    category: 'COURSE',
    status: 'Completed',
    title: 'PHP & Laravel Training',
    issuer: 'ETEC Center',
    granted: 'August 15, 2026',
    credentialId: '2609141 ETEC',
    summary:
      'Completed training in Object-Oriented PHP, Laravel MVC architecture, Eloquent ORM, authentication, MySQL schema design, and CRUD operations.',
    ctaLabel: 'View Training Document',
  },
  {
    certificateId: 'kru-internship',
    category: 'INTERNSHIP',
    status: 'Completed',
    title: 'Frontend Developer Internship',
    issuer: 'KRU IT Solution · ETEC Center',
    granted: 'July 15, 2026',
    credentialId: '0002026123',
    summary:
      'Gained practical software development experience building responsive web interfaces, integrating REST APIs, and collaborating on team tasks.',
    ctaLabel: 'View Internship Certificate',
  },
  {
    certificateId: 'frontend-vue',
    category: 'COURSE',
    status: 'Completed',
    title: 'Modern Frontend Web Development',
    issuer: 'ETEC Center',
    granted: 'June 15, 2026',
    credentialId: '2607098 ETEC',
    summary:
      'Studied HTML5, CSS3, Bootstrap, JavaScript, and interactive single-page web interfaces with Vue.js.',
    ctaLabel: 'View Training Document',
  },
  {
    certificateId: 'cpp-oop-algo',
    category: 'COURSE',
    status: 'Completed',
    title: 'C++, OOP & Algorithms Training',
    issuer: 'ETEC Center',
    granted: 'March 15, 2026',
    credentialId: '000191329ETEC',
    summary:
      'Built core programming problem-solving skills across C++, Object-Oriented Programming (OOP), data structures, and algorithms.',
    ctaLabel: 'View Training Document',
  },
  {
    certificateId: 'computer-network',
    category: 'COURSE',
    status: 'Completed',
    title: 'Computer Networking & Installation',
    issuer: 'ETEC Center',
    granted: 'March 15, 2026',
    credentialId: '000191233ETEC',
    summary:
      'Completed practical training in system hardware installation, operating environment setup, and computer network configuration.',
    ctaLabel: 'View Training Document',
  },
  {
    certificateId: 'python-flask',
    category: 'COURSE',
    status: 'Completed',
    title: 'Python & Flask Fundamentals',
    issuer: 'ETEC Center',
    granted: 'March 15, 2026',
    credentialId: '3396ETEC',
    summary:
      'Learned backend scripting, lightweight HTTP routing, and server-side web fundamentals using Python and Flask.',
    ctaLabel: 'View Training Document',
  },
]
