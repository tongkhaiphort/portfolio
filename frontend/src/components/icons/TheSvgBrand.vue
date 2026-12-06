<script setup lang="ts">
import type { Component } from 'vue'
import JavaIcon from '@thesvg/vue/java'
import SpringBootIcon from '@thesvg/vue/spring-boot'
import PhpIcon from '@thesvg/vue/php'
import LaravelIcon from '@thesvg/vue/laravel'
import OpenapiIcon from '@thesvg/vue/openapi'
import CsharpIcon from '@thesvg/vue/csharp'
import CplusplusIcon from '@thesvg/vue/cplusplus'
import FlaskIcon from '@thesvg/vue/flask'
import VueIcon from '@thesvg/vue/vue'
import JavascriptIcon from '@thesvg/vue/javascript'
import TailwindIcon from '@thesvg/vue/tailwindcss'
import BootstrapIcon from '@thesvg/vue/bootstrap'
import Html5Icon from '@thesvg/vue/html5'
import Css3Icon from '@thesvg/vue/css3'
import PostgresqlIcon from '@thesvg/vue/postgresql'
import MysqlIcon from '@thesvg/vue/mysql'
import FigmaIcon from '@thesvg/vue/figma'
import XdIcon from '@thesvg/vue/xd'
import PhotoshopIcon from '@thesvg/vue/photoshop'
import IllustratorIcon from '@thesvg/vue/illustrator'
import IndesignIcon from '@thesvg/vue/indesign'
import GitIcon from '@thesvg/vue/git'
import GithubIcon from '@thesvg/vue/github'
import PostmanIcon from '@thesvg/vue/postman'
import DockerIcon from '@thesvg/vue/docker'
import RedisIcon from '@thesvg/vue/redis'
import ReactIcon from '@thesvg/vue/react'

export type TheSvgKey =
  | 'java'
  | 'spring-boot'
  | 'php'
  | 'laravel'
  | 'openapi'
  | 'csharp'
  | 'cplusplus'
  | 'python'
  | 'flask'
  | 'vue'
  | 'javascript'
  | 'tailwindcss'
  | 'bootstrap'
  | 'html5'
  | 'css3'
  | 'postgresql'
  | 'mysql'
  | 'figma'
  | 'xd'
  | 'photoshop'
  | 'illustrator'
  | 'indesign'
  | 'git'
  | 'github'
  | 'postman'
  | 'vscode'
  | 'docker'
  | 'redis'
  | 'react'

withDefaults(
  defineProps<{
    name: TheSvgKey
    size?: number
  }>(),
  {
    size: 18,
  },
)

const iconMap: Partial<Record<TheSvgKey, Component>> = {
  java: JavaIcon,
  'spring-boot': SpringBootIcon,
  php: PhpIcon,
  laravel: LaravelIcon,
  openapi: OpenapiIcon,
  csharp: CsharpIcon,
  cplusplus: CplusplusIcon,
  flask: FlaskIcon,
  vue: VueIcon,
  javascript: JavascriptIcon,
  tailwindcss: TailwindIcon,
  bootstrap: BootstrapIcon,
  html5: Html5Icon,
  css3: Css3Icon,
  postgresql: PostgresqlIcon,
  mysql: MysqlIcon,
  figma: FigmaIcon,
  xd: XdIcon,
  photoshop: PhotoshopIcon,
  illustrator: IllustratorIcon,
  indesign: IndesignIcon,
  git: GitIcon,
  github: GithubIcon,
  postman: PostmanIcon,
  docker: DockerIcon,
  redis: RedisIcon,
  react: ReactIcon,
}
</script>

<template>
  <!-- Python & VS Code use unique SVG IDs here so their <defs> never collide in the DOM -->
  <svg
    v-if="name === 'python'"
    :width="size"
    :height="size"
    viewBox="16 16 32 32"
    fill="none"
    xmlns="http://www.w3.org/2000/svg"
    class="thesvg-icon"
    aria-hidden="true"
  >
    <path
      fill="url(#thesvg-py-a)"
      d="M31.885 16c-8.124 0-7.617 3.523-7.617 3.523l.01 3.65h7.752v1.095H21.197S16 23.678 16 31.876c0 8.196 4.537 7.906 4.537 7.906h2.708v-3.804s-.146-4.537 4.465-4.537h7.688s4.32.07 4.32-4.175v-7.019S40.374 16 31.885 16zm-4.275 2.454a1.394 1.394 0 1 1 0 2.79 1.393 1.393 0 0 1-1.395-1.395c0-.771.624-1.395 1.395-1.395z"
    />
    <path
      fill="url(#thesvg-py-b)"
      d="M32.115 47.833c8.124 0 7.617-3.523 7.617-3.523l-.01-3.65H31.97v-1.095h10.832S48 40.155 48 31.958c0-8.197-4.537-7.906-4.537-7.906h-2.708v3.803s.146 4.537-4.465 4.537h-7.688s-4.32-.07-4.32 4.175v7.019s-.656 4.247 7.833 4.247zm4.275-2.454a1.393 1.393 0 0 1-1.395-1.395 1.394 1.394 0 1 1 1.395 1.395z"
    />
    <defs>
      <linearGradient id="thesvg-py-a" x1="19.075" x2="34.898" y1="18.782" y2="34.658" gradientUnits="userSpaceOnUse">
        <stop stop-color="#387EB8" />
        <stop offset="1" stop-color="#366994" />
      </linearGradient>
      <linearGradient id="thesvg-py-b" x1="28.809" x2="45.803" y1="28.882" y2="45.163" gradientUnits="userSpaceOnUse">
        <stop stop-color="#FFE052" />
        <stop offset="1" stop-color="#FFC331" />
      </linearGradient>
    </defs>
  </svg>

  <svg
    v-else-if="name === 'vscode'"
    :width="size"
    :height="size"
    viewBox="0 0 100 100"
    fill="none"
    xmlns="http://www.w3.org/2000/svg"
    class="thesvg-icon"
    aria-hidden="true"
  >
    <mask id="thesvg-vsc-a" width="100" height="100" x="0" y="0" mask-type="alpha" maskUnits="userSpaceOnUse">
      <path
        fill="#fff"
        fill-rule="evenodd"
        d="M70.912 99.317a6.223 6.223 0 0 0 4.96-.19l20.589-9.907A6.25 6.25 0 0 0 100 83.587V16.413a6.25 6.25 0 0 0-3.54-5.632L75.874.874a6.226 6.226 0 0 0-7.104 1.21L29.355 38.04 12.187 25.01a4.162 4.162 0 0 0-5.318.236l-5.506 5.009a4.168 4.168 0 0 0-.004 6.162L16.247 50 1.36 63.583a4.168 4.168 0 0 0 .004 6.162l5.506 5.01a4.162 4.162 0 0 0 5.318.236l17.168-13.032L68.77 97.917a6.217 6.217 0 0 0 2.143 1.4ZM75.015 27.3 45.11 50l29.906 22.701V27.3Z"
        clip-rule="evenodd"
      />
    </mask>
    <g mask="url(#thesvg-vsc-a)">
      <path
        fill="#0065A9"
        d="M96.461 10.796 75.857.876a6.23 6.23 0 0 0-7.107 1.207l-67.451 61.5a4.167 4.167 0 0 0 .004 6.162l5.51 5.009a4.167 4.167 0 0 0 5.32.236l81.228-61.62c2.725-2.067 6.639-.124 6.639 3.297v-.24a6.25 6.25 0 0 0-3.539-5.63Z"
      />
      <g filter="url(#thesvg-vsc-b)">
        <path
          fill="#007ACC"
          d="m96.461 89.204-20.604 9.92a6.229 6.229 0 0 1-7.107-1.207l-67.451-61.5a4.167 4.167 0 0 1 .004-6.162l5.51-5.009a4.167 4.167 0 0 1 5.32-.236l81.228 61.62c2.725 2.067 6.639.124 6.639-3.297v.24a6.25 6.25 0 0 1-3.539 5.63Z"
        />
      </g>
      <g filter="url(#thesvg-vsc-c)">
        <path
          fill="#1F9CF0"
          d="M75.858 99.126a6.232 6.232 0 0 1-7.108-1.21c2.306 2.307 6.25.674 6.25-2.588V4.672c0-3.262-3.944-4.895-6.25-2.589a6.232 6.232 0 0 1 7.108-1.21l20.6 9.908A6.25 6.25 0 0 1 100 16.413v67.174a6.25 6.25 0 0 1-3.541 5.633l-20.601 9.906Z"
        />
      </g>
      <path
        fill="url(#thesvg-vsc-d)"
        fill-rule="evenodd"
        d="M70.851 99.317a6.224 6.224 0 0 0 4.96-.19L96.4 89.22a6.25 6.25 0 0 0 3.54-5.633V16.413a6.25 6.25 0 0 0-3.54-5.632L75.812.874a6.226 6.226 0 0 0-7.104 1.21L29.294 38.04 12.126 25.01a4.162 4.162 0 0 0-5.317.236l-5.507 5.009a4.168 4.168 0 0 0-.004 6.162L16.186 50 1.298 63.583a4.168 4.168 0 0 0 .004 6.162l5.507 5.009a4.162 4.162 0 0 0 5.317.236L29.294 61.96l39.414 35.958a6.218 6.218 0 0 0 2.143 1.4ZM74.954 27.3 45.048 50l29.906 22.701V27.3Z"
        clip-rule="evenodd"
        opacity=".25"
        style="mix-blend-mode: overlay"
      />
    </g>
    <defs>
      <filter id="thesvg-vsc-b" width="116.727" height="92.246" x="-8.394" y="15.829" color-interpolation-filters="sRGB" filterUnits="userSpaceOnUse">
        <feFlood flood-opacity="0" result="BackgroundImageFix" />
        <feColorMatrix in="SourceAlpha" values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 127 0" />
        <feOffset />
        <feGaussianBlur stdDeviation="4.167" />
        <feColorMatrix values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0.25 0" />
        <feBlend in2="BackgroundImageFix" mode="overlay" result="effect1_dropShadow" />
        <feBlend in="SourceGraphic" in2="effect1_dropShadow" result="shape" />
      </filter>
      <filter id="thesvg-vsc-c" width="47.917" height="116.151" x="60.417" y="-8.076" color-interpolation-filters="sRGB" filterUnits="userSpaceOnUse">
        <feFlood flood-opacity="0" result="BackgroundImageFix" />
        <feColorMatrix in="SourceAlpha" values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 127 0" />
        <feOffset />
        <feGaussianBlur stdDeviation="4.167" />
        <feColorMatrix values="0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0 0.25 0" />
        <feBlend in2="BackgroundImageFix" mode="overlay" result="effect1_dropShadow" />
        <feBlend in="SourceGraphic" in2="effect1_dropShadow" result="shape" />
      </filter>
      <linearGradient id="thesvg-vsc-d" x1="49.939" x2="49.939" y1=".258" y2="99.742" gradientUnits="userSpaceOnUse">
        <stop stop-color="#fff" />
        <stop offset="1" stop-color="#fff" stop-opacity="0" />
      </linearGradient>
    </defs>
  </svg>

  <component
    :is="iconMap[name]"
    v-else-if="iconMap[name]"
    :width="size"
    :height="size"
    class="thesvg-icon"
    :class="{ 'is-dark-invert': name === 'github' }"
    aria-hidden="true"
  />
</template>

<style scoped>
.thesvg-icon {
  display: block;
  flex-shrink: 0;
  color: #e5f7fc;
}

.thesvg-icon.is-dark-invert {
  filter: brightness(0) invert(1);
}
</style>
