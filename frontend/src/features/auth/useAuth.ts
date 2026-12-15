import axios from 'axios';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { api, fetchCsrfCookie } from '@/lib/api';
import type { User } from '@/types/user';

const userKey = ['user'] as const;

/**
 * ログイン中の教員。ログインしていなければ null。
 */
export function useCurrentUser() {
  return useQuery({
    queryKey: userKey,
    queryFn: async (): Promise<User | null> => {
      try {
        const response = await api.get<{ data: User }>('/user');
        return response.data.data;
      } catch (error) {
        if (axios.isAxiosError(error) && error.response?.status === 401) {
          return null;
        }
        throw error;
      }
    },
    staleTime: Infinity,
  });
}

interface LoginInput {
  email: string;
  password: string;
}

export function useLogin() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async (input: LoginInput): Promise<User> => {
      await fetchCsrfCookie();
      const response = await api.post<{ data: User }>('/login', input);
      return response.data.data;
    },
    onSuccess: (user) => {
      queryClient.setQueryData(userKey, user);
    },
  });
}

export function useLogout() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async (): Promise<void> => {
      await api.post('/logout');
    },
    onSuccess: () => {
      // ほかの教員のデータが残らないよう、取得済みのデータをすべて捨てる
      queryClient.clear();
      queryClient.setQueryData(userKey, null);
    },
  });
}
