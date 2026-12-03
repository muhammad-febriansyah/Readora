import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { Card, CardContent } from '@/components/ui/card';

const numberFormatter = new Intl.NumberFormat('id-ID');

type StatCardProps = {
    icon: LucideIcon;
    label: string;
    value: number;
    displayValue?: string;
    detail: ReactNode;
};

export function StatCard({ icon: Icon, label, value, displayValue, detail }: StatCardProps) {
    return (
        <Card className="gap-0 py-0">
            <CardContent className="flex items-start gap-4 p-5">
                <span className="flex size-11 shrink-0 items-center justify-center rounded-xl bg-accent text-accent-foreground">
                    <Icon className="size-5" aria-hidden="true" />
                </span>
                <div className="min-w-0">
                    <p className="text-sm text-muted-foreground">{label}</p>
                    <p className="mt-0.5 text-2xl font-bold tracking-tight tabular-nums">{displayValue ?? numberFormatter.format(value)}</p>
                    <div className="mt-1 text-xs text-muted-foreground">{detail}</div>
                </div>
            </CardContent>
        </Card>
    );
}
