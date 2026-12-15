import { useState } from 'react';
import { getErrorMessage } from '@/lib/api';
import type { KanjiItem } from '@/types/unit';
import { useSaveKanji } from './useUnits';

interface Props {
  unitId: number;
  items: KanjiItem[];
}

/** 「下人,げにん」のような1行を、漢字と読みに分ける。読みがない行は無視する */
export function parseKanjiLines(text: string): Omit<KanjiItem, 'id'>[] {
  return text
    .split('\n')
    .map((line) => line.split(/[,、，]/).map((part) => part.trim()))
    .filter((parts): parts is [string, string] => {
      const [kanji, reading] = parts;
      return kanji !== undefined && kanji !== '' && reading !== undefined && reading !== '';
    })
    .map(([kanji, reading]) => ({ kanji, reading }));
}

/** 新出漢字の一覧を、1行に「漢字,読み」で入力する */
export function KanjiEditor({ unitId, items }: Props) {
  const [text, setText] = useState(
    items.map((item) => `${item.kanji},${item.reading}`).join('\n'),
  );
  const saveKanji = useSaveKanji(unitId);
  const parsed = parseKanjiLines(text);

  return (
    <section className="space-y-3 rounded-lg bg-white p-6 shadow-sm">
      <h3 className="font-semibold">新出漢字</h3>
      <p className="text-sm text-slate-500">
        1行に「漢字,読み」の形で入力します（例：下人,げにん）。漢字の問題はこの中からだけ出題します。
      </p>
      <textarea
        rows={8}
        className="w-full rounded border border-slate-300 px-3 py-2 font-mono"
        value={text}
        onChange={(event) => {
          setText(event.target.value);
        }}
      />
      <p className="text-sm text-slate-500">{parsed.length} 語を読み取りました</p>

      {saveKanji.isError && (
        <p className="rounded bg-red-50 p-2 text-sm text-red-700">
          {getErrorMessage(saveKanji.error)}
        </p>
      )}
      {saveKanji.isSuccess && <p className="text-sm text-green-700">保存しました。</p>}

      <button
        type="button"
        disabled={saveKanji.isPending}
        className="rounded bg-slate-800 px-4 py-2 text-white hover:bg-slate-700 disabled:opacity-50"
        onClick={() => {
          saveKanji.mutate(parsed);
        }}
      >
        新出漢字を保存
      </button>
    </section>
  );
}
