import { AppLayout } from '@/components/AppLayout';
import { LoginPage } from '@/features/auth/LoginPage';
import { useCurrentUser } from '@/features/auth/useAuth';
import { QuizDraftForm } from '@/features/quizDraft/QuizDraftForm';
import { UnitFormPage } from '@/features/units/UnitFormPage';
import { UnitListPage } from '@/features/units/UnitListPage';
import { getErrorMessage } from '@/lib/api';
import { usePageStore, type Page } from '@/stores/pageStore';

function CurrentPage({ page }: { page: Page }) {
  switch (page.name) {
    case 'unitList':
      return <UnitListPage />;
    case 'unitForm':
      return <UnitFormPage key={page.unitId ?? 'new'} unitId={page.unitId} />;
    case 'quizDraft':
      return (
        <section className="rounded-lg bg-white p-6 shadow-sm">
          <h2 className="mb-4 text-lg font-semibold">出題設定（試作）</h2>
          <QuizDraftForm />
        </section>
      );
  }
}

export function App() {
  const { data: user, isPending, isError, error } = useCurrentUser();
  const page = usePageStore((state) => state.page);

  if (isPending) {
    return <p className="p-8 text-slate-500">読み込んでいます…</p>;
  }
  if (isError) {
    return <p className="p-8 text-red-700">{getErrorMessage(error)}</p>;
  }
  if (user === null) {
    return <LoginPage />;
  }

  return (
    <AppLayout user={user}>
      <CurrentPage page={page} />
    </AppLayout>
  );
}
