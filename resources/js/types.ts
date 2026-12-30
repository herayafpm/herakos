export interface PropertyOption {
    id: number;
    name: string;
    city?: string | null;
}

export interface Access {
    is_manager: boolean;
    is_staff: boolean;
    is_tenant: boolean;
    properties: PropertyOption[];
    permissions: string[];
    finance_property_ids: number[];
}

export interface AuthUser {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    role: string;
    role_label: string;
}

export interface Flash {
    success?: string | null;
    error?: string | null;
    invite_url?: string | null;
}

export interface Site {
    name: string;
    tagline: string;
    whatsapp: string | null;
}

export interface NotificationItem {
    id: string;
    title: string;
    body: string;
    url: string | null;
    read_at: string | null;
    created_at: string | null;
    created_label: string | null;
}

export interface NotificationsShared {
    unread_count: number;
    items: NotificationItem[];
    push?: {
        public_key: string | null;
        enabled: boolean;
    };
}

export interface PageProps {
    [key: string]: any;
    auth: { user: AuthUser | null };
    access: Access;
    flash: Flash;
    notifications: NotificationsShared;
    site: Site;
    errors?: Record<string, string>;
}

export interface Paginator<T = any> {
    data: T[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    links: { url: string | null; label: string; active: boolean }[];
}

export interface StatusBadge {
    status: string;
    status_label: string;
    status_color: string;
    overdue?: boolean;
}
