/** バックエンドの App\Enums\QuestionType と対応する問題形式 */
export type QuestionTypeKey =
  | 'kanji_reading'
  | 'kanji_writing'
  | 'yojijukugo'
  | 'comprehension_choice'
  | 'comprehension_written'
  | 'sentence_insertion'
  | 'fill_in_blank';

export interface QuestionType {
  key: QuestionTypeKey;
  label: string;
  description: string;
}

export interface QuestionTypesResponse {
  data: QuestionType[];
}
