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
