import { getErrorMessage } from '@/lib/api';
import { usePageStore } from '@/stores/pageStore';
import { KanjiEditor } from './KanjiEditor';
import { UnitFilesSection } from './UnitFilesSection';
import { UnitForm } from './UnitForm';
import { useUnit } from './useUnits';

interface Props {
  unitId: number | null;
}

/** 単元の登録・編集画面 */
export function UnitFormPage({ unitId }: Props) {
  const goTo = usePageStore((state) => state.goTo);

  const backButton = (
    <button
      type="button"
      className="text-sm text-slate-600 hover:underline"
      onClick={() => {
        goTo({ name: 'unitList' });
      }}
    >
      ← 単元一覧へ戻る
    </button>
  );

  if (unitId === null) {
    return (
      <div className="space-y-4">
        {backButton}
        <h2 className="text-lg font-semibold">新しい単元を登録</h2>
        <UnitForm
          unit={null}
          onSaved={(unit) => {
            // 登録できたら編集画面に切り替え、新出漢字や PDF を続けて登録できるようにする
            goTo({ name: 'unitForm', unitId: unit.id });
          }}
        />
      </div>
    );
  }

  return (
    <div className="space-y-4">
      {backButton}
      <ExistingUnit unitId={unitId} />
    </div>
  );
}

function ExistingUnit({ unitId }: { unitId: number }) {
  const { data: unit, isPending, isError, error } = useUnit(unitId);

  if (isPending) {
    return <p className="text-slate-500">読み込んでいます…</p>;
  }
  if (isError) {
    return <p className="text-red-700">{getErrorMessage(error)}</p>;
  }

  return (
    <>
      <h2 className="text-lg font-semibold">単元の編集：{unit.title}</h2>
      <UnitForm key={unit.id} unit={unit} onSaved={() => undefined} />
      <KanjiEditor key={`kanji-${String(unit.id)}`} unitId={unit.id} items={unit.kanji_items ?? []} />
      <UnitFilesSection unitId={unit.id} files={unit.files ?? []} />
    </>
  );
}
