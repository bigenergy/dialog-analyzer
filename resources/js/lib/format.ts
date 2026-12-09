const dateTime = new Intl.DateTimeFormat('ru-RU', {
    day: 'numeric',
    month: 'short',
    hour: '2-digit',
    minute: '2-digit',
});

const dateTimeWithYear = new Intl.DateTimeFormat('ru-RU', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
});

const timeOnly = new Intl.DateTimeFormat('ru-RU', { hour: '2-digit', minute: '2-digit' });
const dayOnly = new Intl.DateTimeFormat('ru-RU', { day: 'numeric', month: 'long', weekday: 'short' });

/** «9 дек., 14:05» в часовом поясе браузера; год добавляется, если он не текущий. */
export function formatDateTime(iso: string | null): string {
    if (!iso) return '—';
    const date = new Date(iso);
    return date.getFullYear() === new Date().getFullYear() ? dateTime.format(date) : dateTimeWithYear.format(date);
}

export function formatTime(iso: string): string {
    return timeOnly.format(new Date(iso));
}

export function formatDay(iso: string): string {
    return dayOnly.format(new Date(iso));
}

export function isSameDay(a: string, b: string): boolean {
    return new Date(a).toDateString() === new Date(b).toDateString();
}

/** Склонение: plural(3, ['событие', 'события', 'событий']) → «события». */
export function plural(n: number, forms: [string, string, string]): string {
    const mod10 = n % 10;
    const mod100 = n % 100;
    if (mod10 === 1 && mod100 !== 11) return forms[0];
    if (mod10 >= 2 && mod10 <= 4 && (mod100 < 12 || mod100 > 14)) return forms[1];
    return forms[2];
}
