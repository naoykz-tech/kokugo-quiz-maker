import { useQuery } from '@tanstack/react-query';
import { api } from '@/lib/api';
import type { QuestionType, QuestionTypesResponse } from '@/types/questionType';

async function fetchQuestionTypes(): Promise<QuestionType[]> {
  const response = await api.get<QuestionTypesResponse>('/question-types');
  return response.data.data;
}

/** 問題形式の一覧（サーバー状態）を取得する */
export function useQuestionTypes() {
  return useQuery({
    queryKey: ['question-types'],
    queryFn: fetchQuestionTypes,
    staleTime: Infinity,
  });
}
