// Components
import { Form, Head } from '@inertiajs/react';
import { Send } from 'lucide-react';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useStatusToast } from '@/hooks/use-status-toast';
import { logout } from '@/routes';
import { send } from '@/routes/verification';

export default function VerifyEmail({ status }: { status?: string }) {
    useStatusToast(status === 'verification-link-sent' ? 'Tautan verifikasi baru sudah dikirim ke alamat email yang kamu daftarkan.' : undefined);

    return (
        <>
            <Head title="Verifikasi email" />

            <Form {...send.form()} className="space-y-6 text-center">
                {({ processing }) => (
                    <>
                        <Button disabled={processing} variant="secondary">
                            {processing ? <Spinner /> : <Send />}
                            Kirim ulang email verifikasi
                        </Button>

                        <TextLink
                            href={logout()}
                            className="mx-auto block text-sm"
                        >
                            Keluar
                        </TextLink>
                    </>
                )}
            </Form>
        </>
    );
}

VerifyEmail.layout = {
    title: 'Verifikasi email',
    description:
        'Verifikasi alamat email kamu dengan mengklik tautan yang baru saja kami kirim.',
};
