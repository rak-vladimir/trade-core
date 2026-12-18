import i18n from '@/i18n';

export function formatDate(date: string): string {
    return new Intl.DateTimeFormat(i18n.global.locale.value, {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(date));
}
