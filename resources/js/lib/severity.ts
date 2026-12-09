import type { SeverityValue } from '@/types';

export const severityOrder: SeverityValue[] = ['high', 'medium', 'low'];

export const severityLabels: Record<SeverityValue, string> = {
    high: 'Высокая',
    medium: 'Средняя',
    low: 'Низкая',
};

/** Классы Tailwind для бейджей и меток критичности (светлая и тёмная тема). */
export const severityClasses: Record<SeverityValue, { badge: string; dot: string; ring: string; soft: string }> = {
    high: {
        badge: 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-200',
        dot: 'bg-red-500',
        ring: 'ring-red-400 dark:ring-red-500',
        soft: 'border-red-200 bg-red-50/60 dark:border-red-900 dark:bg-red-950/40',
    },
    medium: {
        badge: 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-200',
        dot: 'bg-amber-500',
        ring: 'ring-amber-400 dark:ring-amber-500',
        soft: 'border-amber-200 bg-amber-50/60 dark:border-amber-900 dark:bg-amber-950/40',
    },
    low: {
        badge: 'bg-sky-100 text-sky-800 dark:bg-sky-950 dark:text-sky-200',
        dot: 'bg-sky-500',
        ring: 'ring-sky-400 dark:ring-sky-500',
        soft: 'border-sky-200 bg-sky-50/60 dark:border-sky-900 dark:bg-sky-950/40',
    },
};
