import axios from 'axios';

/**
 * バックエンド（Laravel）API 用の Axios インスタンス。
 * 同一オリジンで動かし、Cookie によるセッション認証（Sanctum）を前提にする。
 */
export const api = axios.create({
  baseURL: '/api',
  withCredentials: true,
  withXSRFToken: true,
  headers: {
    Accept: 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
});

/**
 * ログインの前に呼ぶ。CSRF 対策用の Cookie（XSRF-TOKEN）を受け取る。
 */
export async function fetchCsrfCookie(): Promise<void> {
  await axios.get('/sanctum/csrf-cookie', { withCredentials: true });
}

/** Laravel が入力エラー（422）のときに返す形 */
interface ValidationErrorBody {
  message: string;
  errors?: Record<string, string[]>;
}

function isValidationErrorBody(value: unknown): value is ValidationErrorBody {
  return typeof value === 'object' && value !== null && 'message' in value;
}

/**
 * エラーを画面に出す日本語のメッセージに変える。
 */
export function getErrorMessage(error: unknown): string {
  if (axios.isAxiosError(error)) {
    const body: unknown = error.response?.data;
    if (isValidationErrorBody(body)) {
      const first = Object.values(body.errors ?? {})[0]?.[0];
      return first ?? body.message;
    }
    if (error.response === undefined) {
      return 'サーバーにつながりません。Docker が起動しているか確認してください。';
    }
  }
  return 'エラーが起きました。もう一度お試しください。';
}
