import type { ReactNode } from 'react';
import { Breadcrumbs } from '@/components/breadcrumbs';
import { dashboard } from '@/routes';
import type { BreadcrumbItem } from '@/types';

type PageHeaderProps = {
    title: string;
    description: string;
    breadcrumbs?: BreadcrumbItem[];
    actions?: ReactNode;
};

export function PageHeader({ title, description, breadcrumbs = [], actions }: PageHeaderProps) {
    return (
        <header className="flex min-w-0 flex-col gap-3">
            <Breadcrumbs breadcrumbs={[{ title: 'Dasbor', href: dashboard() }, ...breadcrumbs]} />
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div className="min-w-0 flex-1">
                    <h1 className="text-xl font-semibold tracking-tight text-balance">{title}</h1>
                    <p className="mt-0.5 text-sm text-muted-foreground">{description}</p>
                </div>
                {actions && <div className="flex shrink-0 flex-wrap items-center gap-2">{actions}</div>}
            </div>
        </header>
    );
}
