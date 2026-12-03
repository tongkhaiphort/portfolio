import type { InjectionKey } from 'vue'

export interface MagicBentoCardEntry {
  id: number
  element: HTMLElement
  canvas: HTMLCanvasElement | null
  spotlight: boolean
  borderGlow: boolean
  scrollLight: boolean
  accentRgb: [number, number, number] | null
}

export interface MagicBentoStageContext {
  registerCard: (entry: Omit<MagicBentoCardEntry, 'id'>) => number
  unregisterCard: (id: number) => void
  updateCard: (id: number, patch: Partial<Omit<MagicBentoCardEntry, 'id'>>) => void
  notifyLayoutChange: () => void
}

export const MAGIC_BENTO_STAGE_KEY: InjectionKey<MagicBentoStageContext> = Symbol('MagicBentoStage')
