import { Link, router, usePage } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import { Bell, BellOff, CircleAlert, RefreshCw, Sparkles } from 'lucide-react';
import { useState } from 'react';
import { EmptyState } from '@/components/empty-state';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle, SheetTrigger } from '@/components/ui/sheet';
import { Skeleton } from '@/components/ui/skeleton';
import { cn } from '@/lib/utils';
import type { AdminNotification } from '@/types';

const MAX_BADGE_COUNT = 9;

const dateFormatter = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });

const NOTIFICATION_STYLES: Record<AdminNotification['type'], { icon: LucideIcon; className: string }> = {
    setup: { icon: Sparkles, className: 'bg-accent text-accent-foreground' },
    voice_failed: { icon: CircleAlert, className: 'bg-destructive/10 text-destructive' },
    voice_stale: { icon: RefreshCw, className: 'bg-accent text-accent-foreground' },
};

function NotificationRow({ notification, onNavigate }: { notification: AdminNotification; onNavigate: () => void }) {
    const { icon: Icon, className } = NOTIFICATION_STYLES[notification.type];

    return (
        <Link href={notification.url} onClick={onNavigate} className="flex items-start gap-3 rounded-xl bg-background p-3 transition-colors hover:bg-accent">
            <span className={cn('flex size-9 shrink-0 items-center justify-center rounded-lg', className)}>
                <Icon className="size-4" aria-hidden="true" />
            </span>
            <span className="min-w-0 flex-1">
                <span className="line-clamp-1 text-sm font-semibold">{notification.title}</span>
                <span className="mt-0.5 block text-xs text-muted-foreground">{notification.description}</span>
                {notification.occurred_at && <span className="mt-1 block text-xs text-muted-foreground">{dateFormatter.format(new Date(notification.occurred_at))}</span>}
            </span>
        </Link>
    );
}

function NotificationSkeleton() {
    return (
        <div className="flex flex-col gap-2" aria-label="Memuat notifikasi">
            {[0, 1, 2].map((row) => (
                <div key={row} className="flex items-start gap-3 rounded-xl bg-background p-3">
                    <Skeleton className="size-9 shrink-0 rounded-lg" />
                    <div className="flex flex-1 flex-col gap-2 py-0.5">
                        <Skeleton className="h-3.5 w-3/4" />
                        <Skeleton className="h-3 w-1/2" />
                    </div>
                </div>
            ))}
        </div>
    );
}

export function NotificationSheet() {
    const { notificationCount, notifications } = usePage().props;
    const [isOpen, setIsOpen] = useState(false);
    const [isLoading, setIsLoading] = useState(false);
    const [hasLoadFailed, setHasLoadFailed] = useState(false);

    function handleOpenChange(nextIsOpen: boolean): void {
        setIsOpen(nextIsOpen);

        if (!nextIsOpen) {
            return;
        }

        setIsLoading(true);
        setHasLoadFailed(false);

        router.reload({
            only: ['notifications', 'notificationCount'],
            async: true,
            showProgress: false,
            onError: () => setHasLoadFailed(true),
            onHttpException: () => {
                setHasLoadFailed(true);

                return false;
            },
            onNetworkError: () => {
                setHasLoadFailed(true);

                return false;
            },
            onFinish: () => setIsLoading(false),
        });
    }

    return (
        <Sheet open={isOpen} onOpenChange={handleOpenChange}>
            <SheetTrigger asChild>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    aria-label={notificationCount > 0 ? `Notifikasi, ${notificationCount} perlu ditindak` : 'Notifikasi'}
                    className="relative size-10 shrink-0 rounded-xl bg-background hover:bg-accent hover:text-accent-foreground"
                >
                    <Bell />
                    {notificationCount > 0 && (
                        <Badge variant="destructive" className="absolute -top-1 -right-1 h-4.5 min-w-4.5 justify-center rounded-full border-0 bg-destructive px-1 text-[10px] leading-none text-white">
                            {notificationCount > MAX_BADGE_COUNT ? `${MAX_BADGE_COUNT}+` : notificationCount}
                        </Badge>
                    )}
                </Button>
            </SheetTrigger>
            <SheetContent className="w-full gap-0 border-l-0 bg-card shadow-none sm:max-w-md">
                <SheetHeader className="p-5 pr-12">
                    <SheetTitle className="text-lg">Notifikasi</SheetTitle>
                    <SheetDescription>{notificationCount > 0 ? `${notificationCount} hal perlu ditindak` : 'Tidak ada yang perlu ditindak'}</SheetDescription>
                </SheetHeader>
                <div className="min-h-0 flex-1 overflow-y-auto px-5 pb-5">
                    {isLoading && !notifications ? (
                        <NotificationSkeleton />
                    ) : hasLoadFailed ? (
                        <EmptyState icon={CircleAlert} title="Notifikasi gagal dimuat" description="Tutup panel ini lalu coba buka lagi." />
                    ) : !notifications || notifications.length === 0 ? (
                        <EmptyState icon={BellOff} title="Semua beres" description="Belum ada notifikasi baru." />
                    ) : (
                        <div className="flex flex-col gap-2">
                            {notifications.map((notification) => (
                                <NotificationRow key={notification.key} notification={notification} onNavigate={() => setIsOpen(false)} />
                            ))}
                        </div>
                    )}
                </div>
            </SheetContent>
        </Sheet>
    );
}
