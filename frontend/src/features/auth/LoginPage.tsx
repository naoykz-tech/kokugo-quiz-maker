import { useState, type SubmitEvent } from 'react';
import { getErrorMessage } from '@/lib/api';
import { useLogin } from './useAuth';

export function LoginPage() {
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const login = useLogin();

  const handleSubmit = (event: SubmitEvent<HTMLFormElement>) => {
    event.preventDefault();
    login.mutate({ email, password });
  };

  return (
    <div className="flex min-h-screen items-center justify-center p-4">
      <form
        onSubmit={handleSubmit}
        className="w-full max-w-sm space-y-4 rounded-lg bg-white p-6 shadow-sm"
      >
        <h1 className="text-xl font-bold">国語小テスト作成アプリ</h1>

        <label className="block">
          <span className="text-sm">メールアドレス</span>
          <input
            type="email"
            autoComplete="username"
            required
            className="mt-1 w-full rounded border border-slate-300 px-3 py-2"
            value={email}
            onChange={(event) => {
              setEmail(event.target.value);
            }}
          />
        </label>

        <label className="block">
          <span className="text-sm">パスワード</span>
          <input
            type="password"
            autoComplete="current-password"
            required
            className="mt-1 w-full rounded border border-slate-300 px-3 py-2"
            value={password}
            onChange={(event) => {
              setPassword(event.target.value);
            }}
          />
        </label>

        {login.isError && (
          <p className="rounded bg-red-50 p-2 text-sm text-red-700">
            {getErrorMessage(login.error)}
          </p>
        )}

        <button
          type="submit"
          disabled={login.isPending}
          className="w-full rounded bg-slate-800 py-2 text-white hover:bg-slate-700 disabled:opacity-50"
        >
          {login.isPending ? 'ログイン中…' : 'ログイン'}
        </button>
      </form>
    </div>
  );
}
