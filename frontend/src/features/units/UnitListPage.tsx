import { getErrorMessage } from '@/lib/api';
import { usePageStore } from '@/stores/pageStore';
import { useDeleteUnit, useUnits } from './useUnits';

export function UnitListPage() {
  const { data: units, isPending, isError, error } = useUnits();
  const deleteUnit = useDeleteUnit();
  const goTo = usePageStore((state) => state.goTo);

  return (
    <section className="space-y-4">
      <div className="flex items-center justify-between">
        <h2 className="text-lg font-semibold">単元一覧</h2>
        <button
          type="button"
          className="rounded bg-slate-800 px-3 py-2 text-sm text-white hover:bg-slate-700"
          onClick={() => {
            goTo({ name: 'unitForm', unitId: null });
          }}
        >
          新しい単元を登録
        </button>
      </div>

      {isPending && <p className="text-slate-500">読み込んでいます…</p>}
      {isError && <p className="text-red-700">{getErrorMessage(error)}</p>}

      {units?.length === 0 && (
        <p className="rounded bg-white p-6 text-center text-slate-500">
          まだ単元がありません。「新しい単元を登録」から始めましょう。
        </p>
      )}

      <ul className="space-y-2">
        {units?.map((unit) => (
          <li key={unit.id} className="flex items-center gap-4 rounded bg-white p-4 shadow-sm">
            <div className="flex-1">
              <p className="font-medium">{unit.title}</p>
              <p className="text-sm text-slate-500">
                {unit.grade}年{unit.textbook !== null && ` ・ ${unit.textbook}`}
              </p>
            </div>
            <button
              type="button"
              className="rounded border border-slate-300 px-3 py-1 text-sm hover:bg-slate-100"
              onClick={() => {
                goTo({ name: 'unitForm', unitId: unit.id });
              }}
            >
              編集
            </button>
            <button
              type="button"
              className="rounded border border-red-300 px-3 py-1 text-sm text-red-700 hover:bg-red-50"
              onClick={() => {
                if (window.confirm(`「${unit.title}」を削除します。よろしいですか？`)) {
                  deleteUnit.mutate(unit.id);
                }
              }}
            >
              削除
            </button>
          </li>
        ))}
      </ul>
    </section>
  );
}
