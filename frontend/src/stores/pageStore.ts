import { create } from 'zustand';

/**
 * いま表示している画面。
 * 画面の切り替えはこのストアで行う（URL は変わらない）。
 */
export type Page =
  | { name: 'unitList' }
  | { name: 'unitForm'; unitId: number | null }
  | { name: 'quizDraft' };

interface PageState {
  page: Page;
  goTo: (page: Page) => void;
}

export const usePageStore = create<PageState>()((set) => ({
  page: { name: 'unitList' },
  goTo: (page) => {
    set({ page });
  },
}));
