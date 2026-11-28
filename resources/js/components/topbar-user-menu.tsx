import { usePage } from '@inertiajs/react';
import { ChevronDown } from 'lucide-react';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { DropdownMenu, DropdownMenuContent, DropdownMenuTrigger } from '@/components/ui/dropdown-menu';
import { UserMenuContent } from '@/components/user-menu-content';
import { useInitials } from '@/hooks/use-initials';

const ROLE_LABELS = {
    admin: 'Administrator',
    user: 'Pengguna',
};

export function TopbarUserMenu() {
    const { auth } = usePage().props;
    const getInitials = useInitials();

    if (!auth.user) {
        return null;
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button type="button" variant="ghost" aria-label="Menu akun" className="h-11 shrink-0 gap-2.5 rounded-full px-1 hover:bg-accent md:px-2">
                    <Avatar className="size-9 overflow-hidden rounded-full">
                        <AvatarImage src={auth.user.avatar_url ?? undefined} alt={auth.user.name} />
                        <AvatarFallback className="bg-accent text-sm font-semibold text-accent-foreground">{getInitials(auth.user.name)}</AvatarFallback>
                    </Avatar>
                    <span className="hidden max-w-40 min-w-0 flex-col text-left leading-tight md:flex">
                        <span className="truncate text-sm font-semibold text-foreground">{auth.user.name}</span>
                        <span className="truncate text-xs font-normal text-muted-foreground">{ROLE_LABELS[auth.user.role]}</span>
                    </span>
                    <ChevronDown className="hidden text-muted-foreground md:block" aria-hidden="true" />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-64 rounded-xl p-1.5">
                <UserMenuContent user={auth.user} />
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
