/// <reference types="vite/client" />

declare module 'react' {
  export type ComponentType<P = Record<string, unknown>> = (props: P) => unknown
  export function createElement(
    component: ComponentType<Record<string, unknown>>,
    props: Record<string, unknown>,
  ): unknown
}

declare module 'react-dom/client' {
  export interface Root {
    render(node: unknown): void
    unmount(): void
  }

  export function createRoot(container: Element): Root
}

declare module '*.jsx' {
  import type { ComponentType } from 'react'

  const component: ComponentType<Record<string, unknown>>
  export default component
}
