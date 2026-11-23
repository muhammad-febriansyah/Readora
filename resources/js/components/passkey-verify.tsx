import type { UrlMethodPair } from '@inertiajs/core';
import { router } from '@inertiajs/react';
import { usePasskeyVerify } from '@laravel/passkeys/react';
import { KeyRound } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { Spinner } from '@/components/ui/spinner';
import { translatePasskeyError } from '@/lib/passkey-errors';

type Props = {
    routes?: {
        options: UrlMethodPair;
        submit: UrlMethodPair;
    };
    label?: string;
    loadingLabel?: string;
    separator?: string;
    placement?: 'above' | 'below';
    tabIndex?: number;
};

export default function PasskeyVerify({
    routes,
    label,
    loadingLabel,
    separator,
    placement = 'above',
    tabIndex,
}: Props = {}) {
    const { verify, isLoading, error, isSupported } = usePasskeyVerify({
        ...(routes && {
            routes: {
                options: routes.options.url,
                submit: routes.submit.url,
            },
        }),
        onSuccess: (response) => {
            router.visit(response.redirect ?? '/dashboard');
        },
    });

    if (!isSupported) {
        return null;
    }

    const passkeyButton = (
        <div className="grid gap-2">
            <Button
                type="button"
                variant="outline"
                className="w-full bg-card font-semibold"
                onClick={verify}
                disabled={isLoading}
                tabIndex={tabIndex}
            >
                {isLoading ? <Spinner /> : <KeyRound className="h-4 w-4" />}
                {isLoading
                    ? (loadingLabel ?? 'Memverifikasi...')
                    : (label ?? 'Masuk dengan passkey')}
            </Button>
            {error && <InputError message={translatePasskeyError(error)} className="text-center" />}
        </div>
    );

    const divider = (
        <div className="relative my-6">
            <div className="absolute inset-0 flex items-center">
                <Separator className="w-full" />
            </div>
            <div className="relative flex justify-center text-xs uppercase">
                <span className="bg-card px-2 text-muted-foreground">
                    {separator ?? 'Atau lanjutkan dengan email'}
                </span>
            </div>
        </div>
    );

    return placement === 'below' ? (
        <>
            {divider}
            {passkeyButton}
        </>
    ) : (
        <>
            {passkeyButton}
            {divider}
        </>
    );
}
