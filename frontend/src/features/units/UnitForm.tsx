import { useState, type SubmitEvent } from 'react';
import { getErrorMessage } from '@/lib/api';
import type { Unit, UnitInput } from '@/types/unit';
import { useSaveUnit } from './useUnits';

interface Props {
  /** 編集するときの単元。新規登録のときは null */
  unit: Unit | null;
  onSaved: (unit: Unit) => void;
}

/** 単元の基本情報（単元名・学年・教材名・本文）の入力フォーム */
export function UnitForm({ unit, onSaved }: Props) {
  const [input, setInput] = useState<UnitInput>({
    title: unit?.title ?? '',
    grade: unit?.grade ?? 1,
    textbook: unit?.textbook ?? '',
    body_text: unit?.body_text ?? '',
  });
  const saveUnit = useSaveUnit(unit?.id ?? null);

  const handleSubmit = (event: SubmitEvent<HTMLFormElement>) => {
    event.preventDefault();
    saveUnit.mutate(input, { onSuccess: onSaved });
  };

  return (
    <form onSubmit={handleSubmit} className="space-y-4 rounded-lg bg-white p-6 shadow-sm">
      <h3 className="font-semibold">基本情報</h3>

      <label className="block">
        <span className="text-sm">単元名（必須）</span>
        <input
          className="mt-1 w-full rounded border border-slate-300 px-3 py-2"
          value={input.title}
          onChange={(event) => {
            setInput({ ...input, title: event.target.value });
          }}
        />
      </label>

      <div className="flex gap-4">
        <label className="block">
          <span className="text-sm">学年</span>
          <select
            className="mt-1 block rounded border border-slate-300 px-3 py-2"
            value={input.grade}
            onChange={(event) => {
              setInput({ ...input, grade: Number(event.target.value) });
            }}
          >
            {[1, 2, 3, 4, 5, 6].map((grade) => (
              <option key={grade} value={grade}>
                {grade}年
              </option>
            ))}
          </select>
        </label>

        <label className="block flex-1">
          <span className="text-sm">教材名</span>
          <input
            className="mt-1 w-full rounded border border-slate-300 px-3 py-2"
            placeholder="例：言語文化"
            value={input.textbook}
            onChange={(event) => {
              setInput({ ...input, textbook: event.target.value });
            }}
          />
        </label>
      </div>

      <label className="block">
        <span className="text-sm">本文（PDF から文字がうまく取れないときは、ここに貼り付けます）</span>
        <textarea
          rows={8}
          className="mt-1 w-full rounded border border-slate-300 px-3 py-2"
          value={input.body_text}
          onChange={(event) => {
            setInput({ ...input, body_text: event.target.value });
          }}
        />
      </label>

      {saveUnit.isError && (
        <p className="rounded bg-red-50 p-2 text-sm text-red-700">
          {getErrorMessage(saveUnit.error)}
        </p>
      )}
      {saveUnit.isSuccess && <p className="text-sm text-green-700">保存しました。</p>}

      <button
        type="submit"
        disabled={saveUnit.isPending}
        className="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700 disabled:opacity-50"
      >
        {saveUnit.isPending ? '保存中…' : '保存'}
      </button>
    </form>
  );
}
