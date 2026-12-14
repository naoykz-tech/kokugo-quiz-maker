import { create } from 'zustand';
import type { QuestionTypeKey } from '@/types/questionType';

export interface SectionDraft {
  count: number;
  points: number;
}

interface QuizDraftState {
  /** 形式ごとの問題数・配点（保存前の入力中の値だけを持つ） */
  sections: Partial<Record<QuestionTypeKey, SectionDraft>>;
  setSection: (key: QuestionTypeKey, draft: SectionDraft) => void;
  reset: () => void;
}

/**
 * 出題設定の入力途中の状態。
 * 保存済みのテストはサーバー状態（TanStack Query）で扱い、ここには複製しない。
 */
export const useQuizDraftStore = create<QuizDraftState>()((set) => ({
  sections: {},
  setSection: (key, draft) => {
    set((state) => ({ sections: { ...state.sections, [key]: draft } }));
  },
  reset: () => {
    set({ sections: {} });
  },
}));

export function totalPoints(sections: QuizDraftState['sections']): number {
  return Object.values(sections).reduce(
    (sum, section) => sum + section.count * section.points,
    0,
  );
}
