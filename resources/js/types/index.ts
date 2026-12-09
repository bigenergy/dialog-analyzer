import type { LucideIcon } from 'lucide-vue-next';

export interface EnumValue<T extends string = string> {
    value: T;
    label: string;
}

export type SeverityValue = 'low' | 'medium' | 'high';
export type OutcomeValue = 'purchased' | 'not_purchased';

export interface User {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    role: EnumValue<'admin' | 'analyst'>;
    is_admin: boolean;
}

export interface Auth {
    user: User;
}

export interface Flash {
    /** Уникален для каждого нового набора сообщений; null, если сообщений нет. */
    id: string | null;
    success: string | null;
    warning: string | null;
    error: string | null;
}

export interface SharedData {
    name: string;
    auth: Auth;
    flash: Flash;
    errors: Record<string, string>;
    ziggy: {
        location: string;
        url: string;
        port: null | number;
        defaults: Record<string, unknown>;
        routes: Record<string, string>;
    };
    [key: string]: unknown;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export type BreadcrumbItemType = BreadcrumbItem;

export interface NavItem {
    title: string;
    href: string;
    icon?: LucideIcon;
    isActive?: boolean;
}

/** Пагинация Laravel в виде, который отдаёт JsonResource::collection(paginator). */
export interface Paginated<T> {
    data: T[];
    links: { first: string | null; last: string | null; prev: string | null; next: string | null };
    meta: {
        current_page: number;
        last_page: number;
        from: number | null;
        to: number | null;
        total: number;
        per_page: number;
        links: { url: string | null; label: string; active: boolean }[];
    };
}

export interface Person {
    id: number;
    name: string;
}

export interface DialogListItem {
    id: number;
    title: string | null;
    channel: EnumValue;
    outcome: EnumValue<OutcomeValue>;
    manager: Person;
    client: Person;
    last_message_at: string | null;
    messages_count: number;
    events: Record<SeverityValue, number>;
}

export interface Dialog {
    id: number;
    title: string | null;
    channel: EnumValue;
    outcome: EnumValue<OutcomeValue>;
    manager: Person;
    client: Person & { contact: string | null };
    started_at: string;
    last_message_at: string | null;
    analyzed_at: string | null;
}

export interface Message {
    id: number;
    position: number;
    sender: EnumValue<'client' | 'manager'>;
    body: string;
    sent_at: string;
}

export interface DialogEvent {
    id: number;
    severity: EnumValue<SeverityValue>;
    summary: string;
    context: Record<string, unknown>;
    rule: { id: number; code: string; name: string; description: string | null };
    message_ids: number[];
    message_positions: number[];
    detected_at: string;
}

export type ParamType = 'integer' | 'keywords' | 'choice' | 'boolean';

/** Значение параметра в форме: ключевые слова редактируются текстом, по одному на строку. */
export type ParamValue = string | number | boolean;

export interface ParamSchema {
    name: string;
    type: ParamType;
    label: string;
    help: string | null;
    default: unknown;
    options: { value: string; label: string }[];
    min: number | null;
    max: number | null;
}

export interface DetectorSchema {
    key: string;
    name: string;
    description: string;
    parameters: ParamSchema[];
}

export interface AnalysisRule {
    id: number;
    code: string;
    name: string;
    description: string | null;
    detector: { key: string; name: string | null; missing: boolean };
    severity: EnumValue<SeverityValue>;
    outcome_filter: EnumValue<OutcomeValue> | null;
    params: Record<string, unknown>;
    is_enabled: boolean;
    events_count?: number;
    dialogs_count?: number;
    updated_at: string | null;
}
