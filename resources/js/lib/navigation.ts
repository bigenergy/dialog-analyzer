const LIST_URL_KEY = 'dialogs-list-url';

/** Запоминаем адрес списка с фильтрами, чтобы «Все диалоги» возвращала к тому же срезу. */
export function rememberDialogsListUrl(url: string): void {
    if (url.startsWith('/dialogs')) {
        sessionStorage.setItem(LIST_URL_KEY, url);
    }
}

export function dialogsListUrl(): string {
    return sessionStorage.getItem(LIST_URL_KEY) ?? '/dialogs';
}
