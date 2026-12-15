export interface KanjiItem {
  id: number;
  kanji: string;
  reading: string;
}

export type UnitFileKind = 'body_pdf' | 'standard_questions';

export interface UnitFile {
  id: number;
  kind: UnitFileKind;
  original_name: string;
  size: number;
}

export interface Unit {
  id: number;
  title: string;
  grade: number;
  textbook: string | null;
  body_text: string | null;
  /** 一覧では返ってこない（詳細のときだけ） */
  kanji_items?: KanjiItem[];
  files?: UnitFile[];
  updated_at: string | null;
}

/** 単元の登録・更新で送る値 */
export interface UnitInput {
  title: string;
  grade: number;
  textbook: string;
  body_text: string;
}
