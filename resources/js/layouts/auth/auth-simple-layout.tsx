import { usePage } from '@inertiajs/react';
import type { AuthLayoutProps } from '@/types';

export default function AuthSimpleLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const { name, site } = usePage().props;

    return (
        <div className="flex min-h-svh items-center justify-center bg-background p-4 sm:p-6">
            <main className="w-full max-w-md rounded-2xl bg-card p-6 **:data-[slot=button]:h-11 **:data-[slot=button]:rounded-full **:data-[slot=button]:shadow-none **:data-[slot=input]:h-11 **:data-[slot=input]:rounded-full **:data-[slot=input]:border-0 **:data-[slot=input]:bg-background **:data-[slot=input]:shadow-none sm:p-8">
                <div className="mb-6 flex flex-col gap-1.5 text-center">
                    {site.logo_url && (
                        <img src={site.logo_url} alt={name} className="mx-auto mb-3 h-12 w-auto max-w-40 object-contain" />
                    )}
                    <h1 className="text-2xl font-semibold tracking-tight text-balance">
                        {title}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {description}
                    </p>
                </div>
                {children}
            </main>
        </div>
    );
}
