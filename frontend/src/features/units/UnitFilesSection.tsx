import { useState } from 'react';
import { getErrorMessage } from '@/lib/api';
import type { UnitFile, UnitFileKind } from '@/types/unit';
import { useDeleteUnitFile, useUploadUnitFile } from './useUnits';

interface Props {
  unitId: number;
  files: UnitFile[];
}

const kindLabels: Record<UnitFileKind, string> = {
  body_pdf: '本文PDF',
  standard_questions: '標準問題',
};

/** 本文PDF・標準問題PDFのアップロードと一覧 */
export function UnitFilesSection({ unitId, files }: Props) {
  const [kind, setKind] = useState<UnitFileKind>('body_pdf');
  const upload = useUploadUnitFile(unitId);
  const deleteFile = useDeleteUnitFile(unitId);

  return (
    <section className="space-y-3 rounded-lg bg-white p-6 shadow-sm">
      <h3 className="font-semibold">資料ファイル（PDF、20MBまで）</h3>

      <ul className="space-y-1 text-sm">
        {files.length === 0 && <li className="text-slate-500">まだありません</li>}
        {files.map((file) => (
          <li key={file.id} className="flex items-center gap-3">
            <span className="rounded bg-slate-100 px-2 py-0.5">{kindLabels[file.kind]}</span>
            <a
              className="text-blue-700 underline"
              href={`/api/unit-files/${String(file.id)}`}
              target="_blank"
              rel="noreferrer"
            >
              {file.original_name}
            </a>
            <button
              type="button"
              className="ml-auto text-red-700 hover:underline"
              onClick={() => {
                if (window.confirm(`「${file.original_name}」を削除しますか？`)) {
                  deleteFile.mutate(file.id);
                }
              }}
            >
              削除
            </button>
          </li>
        ))}
      </ul>

      <div className="flex flex-wrap items-center gap-3">
        <select
          className="rounded border border-slate-300 px-2 py-1"
          value={kind}
          onChange={(event) => {
            setKind(event.target.value === 'standard_questions' ? 'standard_questions' : 'body_pdf');
          }}
        >
          <option value="body_pdf">{kindLabels.body_pdf}</option>
          <option value="standard_questions">{kindLabels.standard_questions}</option>
        </select>
        <input
          type="file"
          accept="application/pdf"
          disabled={upload.isPending}
          onChange={(event) => {
            const file = event.target.files?.[0];
            if (file !== undefined) {
              upload.mutate({ kind, file });
              event.target.value = '';
            }
          }}
        />
        {upload.isPending && <span className="text-sm text-slate-500">アップロード中…</span>}
      </div>

      {upload.isError && (
        <p className="rounded bg-red-50 p-2 text-sm text-red-700">
          {getErrorMessage(upload.error)}
        </p>
      )}
    </section>
  );
}
