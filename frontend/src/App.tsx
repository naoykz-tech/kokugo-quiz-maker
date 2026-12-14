import { QuizDraftForm } from '@/features/quizDraft/QuizDraftForm';

export function App() {
  return (
    <div className="min-h-screen">
      <header className="no-print border-b border-slate-200 bg-white">
        <div className="mx-auto max-w-4xl px-4 py-4">
          <h1 className="text-xl font-bold">国語小テスト作成アプリ</h1>
          <p className="text-sm text-slate-500">
            本文と標準問題から、Claude を使って縦書きの小テストを作ります
          </p>
        </div>
      </header>
      <main className="mx-auto max-w-4xl px-4 py-8">
        <section className="rounded-lg bg-white p-6 shadow-sm">
          <h2 className="mb-4 text-lg font-semibold">出題設定（試作）</h2>
          <QuizDraftForm />
        </section>
      </main>
    </div>
  );
}
