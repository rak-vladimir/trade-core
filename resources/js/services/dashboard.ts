import api from '@/services/api';
import type { DashboardData } from '@/types/dashboard';

export async function getDashboard(): Promise<DashboardData> {
    const { data } = await api.get<{ data: DashboardData }>('/dashboard');

    return data.data;
}
