import type { ReactNode } from 'react';
import { useLogout } from '@/features/auth/useAuth';
import { usePageStore } from '@/stores/pageStore';
import type { User } from '@/types/user';

interface Props {
  user: User;
  children: ReactNode;
}

/** ログイン後の画面の共通部分（上のメニュー） */
export function AppLayout({ user, children }: Props) {
  const page = usePageStore((state) => state.page);
  const goTo = usePageStore((state) => state.goTo);
  const logout = useLogout();

  const navClass = (active: boolean) =>
    `rounded px-3 py-1 text-sm ${active ? 'bg-slate-800 text-white' : 'hover:bg-slate-100'}`;

  return (
    <div className="min-h-screen">
      <header className="no-print border-b border-slate-200 bg-white">
        <div className="mx-auto flex max-w-4xl flex-wrap items-center gap-4 px-4 py-3">
          <h1 className="text-lg font-bold">国語小テスト作成アプリ</h1>
          <nav className="flex gap-2">
            <button
              type="button"
              className={navClass(page.name === 'unitList' || page.name === 'unitForm')}
              onClick={() => {
                goTo({ name: 'unitList' });
              }}
            >
              単元
            </button>
            <button
              type="button"
              className={navClass(page.name === 'quizDraft')}
              onClick={() => {
                goTo({ name: 'quizDraft' });
              }}
            >
              出題設定
            </button>
          </nav>
          <div className="ml-auto flex items-center gap-3 text-sm">
            <span>{user.name} 先生</span>
            <button
              type="button"
              className="rounded border border-slate-300 px-2 py-1 hover:bg-slate-100"
              onClick={() => {
                logout.mutate();
              }}
            >
              ログアウト
            </button>
          </div>
        </div>
      </header>
      <main className="mx-auto max-w-4xl px-4 py-8">{children}</main>
    </div>
  );
}
