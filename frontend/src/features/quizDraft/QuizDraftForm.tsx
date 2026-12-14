import { useQuestionTypes } from '@/features/questionTypes/useQuestionTypes';
import { totalPoints, useQuizDraftStore } from './quizDraftStore';

function toNonNegativeInt(value: string): number {
  const parsed = Number.parseInt(value, 10);
  return Number.isNaN(parsed) || parsed < 0 ? 0 : parsed;
}

/** 出題設定（形式ごとの問題数と配点）の入力フォーム */
export function QuizDraftForm() {
  const { data: questionTypes, isPending, isError } = useQuestionTypes();
  const sections = useQuizDraftStore((state) => state.sections);
  const setSection = useQuizDraftStore((state) => state.setSection);
  const reset = useQuizDraftStore((state) => state.reset);

  if (isPending) {
    return <p className="text-slate-500">問題形式を読み込んでいます…</p>;
  }

  if (isError) {
    return (
      <p className="rounded-md bg-red-50 p-3 text-red-700">
        問題形式を読み込めませんでした。バックエンドが起動しているか確認してください。
      </p>
    );
  }

  return (
    <div className="space-y-4">
      <table className="w-full border-collapse text-sm">
        <thead>
          <tr className="border-b border-slate-300 text-left">
            <th className="py-2">形式</th>
            <th className="py-2">問題数</th>
            <th className="py-2">配点（1問）</th>
          </tr>
        </thead>
        <tbody>
          {questionTypes.map((type) => {
            const draft = sections[type.key] ?? { count: 0, points: 2 };
            return (
              <tr key={type.key} className="border-b border-slate-200">
                <td className="py-2 pr-4">
                  <div className="font-medium">{type.label}</div>
                  <div className="text-xs text-slate-500">{type.description}</div>
                </td>
                <td className="py-2 pr-4">
                  <input
                    type="number"
                    min={0}
                    className="w-20 rounded border border-slate-300 px-2 py-1"
                    value={draft.count}
                    onChange={(event) => {
                      setSection(type.key, { ...draft, count: toNonNegativeInt(event.target.value) });
                    }}
                  />
                </td>
                <td className="py-2">
                  <input
                    type="number"
                    min={0}
                    className="w-20 rounded border border-slate-300 px-2 py-1"
                    value={draft.points}
                    onChange={(event) => {
                      setSection(type.key, { ...draft, points: toNonNegativeInt(event.target.value) });
                    }}
                  />
                </td>
              </tr>
            );
          })}
        </tbody>
      </table>
      <div className="flex items-center justify-between">
        <p className="text-base">
          合計点：<span className="font-bold">{totalPoints(sections)}</span> 点
        </p>
        <button
          type="button"
          className="rounded border border-slate-300 px-3 py-1 text-sm hover:bg-slate-100"
          onClick={reset}
        >
          リセット
        </button>
      </div>
    </div>
  );
}
