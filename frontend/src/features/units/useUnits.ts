import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { api } from '@/lib/api';
import type { KanjiItem, Unit, UnitFile, UnitFileKind, UnitInput } from '@/types/unit';

const unitsKey = ['units'] as const;
const unitKey = (id: number) => ['units', id] as const;

/** 単元の一覧 */
export function useUnits() {
  return useQuery({
    queryKey: unitsKey,
    queryFn: async (): Promise<Unit[]> => {
      const response = await api.get<{ data: Unit[] }>('/units');
      return response.data.data;
    },
  });
}

/** 単元1件（新出漢字・資料ファイルつき） */
export function useUnit(id: number) {
  return useQuery({
    queryKey: unitKey(id),
    queryFn: async (): Promise<Unit> => {
      const response = await api.get<{ data: Unit }>(`/units/${String(id)}`);
      return response.data.data;
    },
  });
}

/** 単元の登録（id が null）または更新 */
export function useSaveUnit(id: number | null) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async (input: UnitInput): Promise<Unit> => {
      const response =
        id === null
          ? await api.post<{ data: Unit }>('/units', input)
          : await api.put<{ data: Unit }>(`/units/${String(id)}`, input);
      return response.data.data;
    },
    onSuccess: async (unit) => {
      queryClient.setQueryData(unitKey(unit.id), unit);
      await queryClient.invalidateQueries({ queryKey: unitsKey, exact: true });
    },
  });
}

export function useDeleteUnit() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async (id: number): Promise<void> => {
      await api.delete(`/units/${String(id)}`);
    },
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: unitsKey });
    },
  });
}

/** 新出漢字をまるごと置き換える */
export function useSaveKanji(unitId: number) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async (items: Omit<KanjiItem, 'id'>[]): Promise<KanjiItem[]> => {
      const response = await api.put<{ data: KanjiItem[] }>(`/units/${String(unitId)}/kanji`, {
        items,
      });
      return response.data.data;
    },
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: unitKey(unitId) });
    },
  });
}

export function useUploadUnitFile(unitId: number) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async (input: { kind: UnitFileKind; file: File }): Promise<UnitFile> => {
      const form = new FormData();
      form.append('kind', input.kind);
      form.append('file', input.file);
      const response = await api.post<{ data: UnitFile }>(
        `/units/${String(unitId)}/files`,
        form,
      );
      return response.data.data;
    },
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: unitKey(unitId) });
    },
  });
}

export function useDeleteUnitFile(unitId: number) {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async (fileId: number): Promise<void> => {
      await api.delete(`/unit-files/${String(fileId)}`);
    },
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: unitKey(unitId) });
    },
  });
}
