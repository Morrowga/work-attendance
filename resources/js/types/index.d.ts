import type { LucideIcon } from 'lucide-vue-next';
import type { Config } from 'ziggy-js';

export interface Auth {
    [x: string]: string[];
    user: User;
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    href: string;
    icon?: LucideIcon;
    isActive?: boolean;
    onClick?: () => void; // Add this optional property
}

export type AppPageProps<T extends Record<string, unknown> = Record<string, unknown>> = T & {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    ziggy: Config & { location: string };
    sidebarOpen: boolean;
};

export interface User {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
}

// Pagination interface
export interface PaginationMeta {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number;
    to: number;
}

// Table column interface
export interface TableColumn<T = any> {
    key: keyof T | string;
    label: string;
    sortable?: boolean;
    class?: string;
    render?: (item: T) => any;
}

// Generic paginated response
export interface PaginatedResponse<T> {
    data: T[];
    pagination: PaginationMeta;
}

export type BreadcrumbItemType = BreadcrumbItem;
