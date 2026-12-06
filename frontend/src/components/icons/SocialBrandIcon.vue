<script setup lang="ts">
import { TECH_BRAND_SPECS } from './techBrandData'

export type SocialBrandKey = 'github' | 'linkedin' | 'facebook' | 'gmail' | 'telegram'

withDefaults(
  defineProps<{
    name: SocialBrandKey
    size?: number
  }>(),
  {
    size: 16,
  },
)

const githubSpec = TECH_BRAND_SPECS.github
</script>

<template>
  <svg
    v-if="name === 'github'"
    :width="size"
    :height="size"
    :viewBox="githubSpec.viewBox"
    fill="none"
    xmlns="http://www.w3.org/2000/svg"
    class="social-brand-svg"
    aria-hidden="true"
  >
    <path
      v-for="(path, idx) in githubSpec.paths"
      :key="idx"
      :d="path.d"
      :fill="path.fill"
      :fill-rule="path.fillRule"
      :clip-rule="path.clipRule"
      :transform="path.transform"
    />
  </svg>

  <svg
    v-else-if="name === 'linkedin'"
    :width="size"
    :height="size"
    xmlns="http://www.w3.org/2000/svg"
    preserveAspectRatio="xMidYMid"
    viewBox="0 0 256 256"
    class="social-brand-svg"
    aria-hidden="true"
  >
    <path
      d="M218.123 218.127h-37.931v-59.403c0-14.165-.253-32.4-19.728-32.4-19.756 0-22.779 15.434-22.779 31.369v60.43h-37.93V95.967h36.413v16.694h.51a39.907 39.907 0 0 1 35.928-19.733c38.445 0 45.533 25.288 45.533 58.186l-.016 67.013ZM56.955 79.27c-12.157.002-22.014-9.852-22.016-22.009-.002-12.157 9.851-22.014 22.008-22.016 12.157-.003 22.014 9.851 22.016 22.008A22.013 22.013 0 0 1 56.955 79.27m18.966 138.858H37.95V95.967h37.97v122.16ZM237.033.018H18.89C8.58-.098.125 8.161-.001 18.471v219.053c.122 10.315 8.576 18.582 18.89 18.474h218.144c10.336.128 18.823-8.139 18.966-18.474V18.454c-.147-10.33-8.635-18.588-18.966-18.453"
      fill="#0A66C2"
    />
  </svg>

  <svg
    v-else-if="name === 'facebook'"
    :width="size"
    :height="size"
    xmlns="http://www.w3.org/2000/svg"
    viewBox="0 0 666.667 666.667"
    class="social-brand-svg"
    aria-hidden="true"
  >
    <defs>
      <clipPath id="fb-brand-clip" clipPathUnits="userSpaceOnUse">
        <path d="M0 700h700V0H0Z" />
      </clipPath>
    </defs>
    <g clip-path="url(#fb-brand-clip)" transform="matrix(1.33333 0 0 -1.33333 -133.333 800)">
      <path
        d="M0 0c0 138.071-111.929 250-250 250S-500 138.071-500 0c0-117.245 80.715-215.622 189.606-242.638v166.242h-51.552V0h51.552v32.919c0 85.092 38.508 124.532 122.048 124.532 15.838 0 43.167-3.105 54.347-6.211V81.986c-5.901.621-16.149.932-28.882.932-40.993 0-56.832-15.528-56.832-55.9V0h81.659l-14.028-76.396h-67.631v-171.773C-95.927-233.218 0-127.818 0 0"
        style="fill:#0866ff;fill-opacity:1;fill-rule:nonzero;stroke:none"
        transform="translate(600 350)"
      />
      <path
        d="m0 0 14.029 76.396H-67.63v27.019c0 40.372 15.838 55.899 56.831 55.899 12.733 0 22.981-.31 28.882-.931v69.253c-11.18 3.106-38.509 6.212-54.347 6.212-83.539 0-122.048-39.441-122.048-124.533V76.396h-51.552V0h51.552v-166.242a250.559 250.559 0 0 1 60.394-7.362c10.254 0 20.358.632 30.288 1.831V0Z"
        style="fill:#fff;fill-opacity:1;fill-rule:nonzero;stroke:none"
        transform="translate(447.918 273.604)"
      />
    </g>
  </svg>

  <svg
    v-else-if="name === 'gmail'"
    :width="Math.round(size * 1.28)"
    :height="size"
    xmlns="http://www.w3.org/2000/svg"
    viewBox="0 49.4 512 399.42"
    class="social-brand-svg"
    aria-hidden="true"
  >
    <g fill="none" fill-rule="evenodd">
      <g fill-rule="nonzero">
        <path fill="#4285f4" d="M34.91 448.818h81.454V251L0 163.727V413.91c0 19.287 15.622 34.91 34.91 34.91z" />
        <path fill="#34a853" d="M395.636 448.818h81.455c19.287 0 34.909-15.622 34.909-34.909V163.727L395.636 251z" />
        <path fill="#fbbc04" d="M395.636 99.727V251L512 163.727v-46.545c0-43.142-49.25-67.782-83.782-41.891z" />
      </g>
      <path fill="#ea4335" d="M116.364 251V99.727L256 204.455 395.636 99.727V251L256 355.727z" />
      <path fill="#c5221f" fill-rule="nonzero" d="M0 117.182v46.545L116.364 251V99.727L83.782 75.291C49.25 49.4 0 74.04 0 117.18z" />
    </g>
  </svg>

  <svg
    v-else-if="name === 'telegram'"
    :width="size"
    :height="size"
    viewBox="0 0 256 256"
    xmlns="http://www.w3.org/2000/svg"
    preserveAspectRatio="xMidYMid"
    class="social-brand-svg"
    aria-hidden="true"
  >
    <defs>
      <linearGradient id="tg-brand-grad" x1="50%" x2="50%" y1="0%" y2="100%">
        <stop offset="0%" stop-color="#2AABEE" />
        <stop offset="100%" stop-color="#229ED9" />
      </linearGradient>
    </defs>
    <path
      fill="url(#tg-brand-grad)"
      d="M128 0C94.06 0 61.48 13.494 37.5 37.49A128.038 128.038 0 0 0 0 128c0 33.934 13.5 66.514 37.5 90.51C61.48 242.506 94.06 256 128 256s66.52-13.494 90.5-37.49c24-23.996 37.5-56.576 37.5-90.51 0-33.934-13.5-66.514-37.5-90.51C194.52 13.494 161.94 0 128 0Z"
    />
    <path
      fill="#FFF"
      d="M57.94 126.648c37.32-16.256 62.2-26.974 74.64-32.152 35.56-14.786 42.94-17.354 47.76-17.441 1.06-.017 3.42.245 4.96 1.49 1.28 1.05 1.64 2.47 1.82 3.467.16.996.38 3.266.2 5.038-1.92 20.24-10.26 69.356-14.5 92.026-1.78 9.592-5.32 12.808-8.74 13.122-7.44.684-13.08-4.912-20.28-9.63-11.26-7.386-17.62-11.982-28.56-19.188-12.64-8.328-4.44-12.906 2.76-20.386 1.88-1.958 34.64-31.748 35.26-34.45.08-.338.16-1.598-.6-2.262-.74-.666-1.84-.438-2.64-.258-1.14.256-19.12 12.152-54 35.686-5.1 3.508-9.72 5.218-13.88 5.128-4.56-.098-13.36-2.584-19.9-4.708-8-2.606-14.38-3.984-13.82-8.41.28-2.304 3.46-4.662 9.52-7.072Z"
    />
  </svg>
</template>

<style scoped>
.social-brand-svg {
  display: block;
  flex-shrink: 0;
}
</style>
