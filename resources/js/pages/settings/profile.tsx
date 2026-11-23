import { Form, Head, usePage } from '@inertiajs/react';
import { Link } from '@inertiajs/react';
import { Save } from 'lucide-react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import { AvatarUpload } from '@/components/avatar-upload';
import DeleteUser from '@/components/delete-user';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { FormLabel } from '@/components/form-label';
import type { Auth } from '@/types';
import { useStatusToast } from '@/hooks/use-status-toast';
import { send } from '@/routes/verification';

type PageProps = {
    auth: Auth;
};

export default function Profile({
    mustVerifyEmail,
    status,
    contact,
}: {
    mustVerifyEmail: boolean;
    status?: string;
    contact: { phone: string | null; address: string | null };
}) {
    const { auth } = usePage<PageProps>().props;

    useStatusToast(status === 'verification-link-sent' ? 'Tautan verifikasi baru sudah dikirim ke alamat email kamu.' : undefined);

    return (
        <>
            <Head title="Pengaturan profil" />

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Profil"
                    description="Perbarui foto, nama, email, telepon, dan alamat kamu"
                />

                <Form
                    {...ProfileController.update.form()}
                    options={{
                        preserveScroll: true,
                    }}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <AvatarUpload
                                key={auth.user.avatar_url ?? 'no-avatar'}
                                userName={auth.user.name}
                                avatarUrl={auth.user.avatar_url}
                                error={errors.avatar}
                            />

                            <div className="grid gap-2">
                                <FormLabel required htmlFor="name">Nama</FormLabel>

                                <Input
                                    id="name"
                                    className="mt-1 block w-full"
                                    defaultValue={auth.user.name}
                                    name="name"
                                    required
                                    autoComplete="name"
                                    placeholder="Nama lengkap"
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.name}
                                />
                            </div>

                            <div className="grid gap-2">
                                <FormLabel required htmlFor="email">Alamat email</FormLabel>

                                <Input
                                    id="email"
                                    type="email"
                                    className="mt-1 block w-full"
                                    defaultValue={auth.user.email}
                                    name="email"
                                    required
                                    autoComplete="username"
                                    placeholder="Alamat email"
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.email}
                                />
                            </div>

                            <div className="grid gap-2">
                                <FormLabel htmlFor="phone">Nomor telepon</FormLabel>

                                <Input
                                    id="phone"
                                    type="tel"
                                    inputMode="tel"
                                    className="mt-1 block w-full"
                                    defaultValue={contact.phone ?? ''}
                                    name="phone"
                                    autoComplete="tel"
                                    maxLength={16}
                                    placeholder="081234567890"
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.phone}
                                />
                            </div>

                            <div className="grid gap-2">
                                <FormLabel htmlFor="address">Alamat</FormLabel>

                                <Textarea
                                    id="address"
                                    className="mt-1 block w-full"
                                    defaultValue={contact.address ?? ''}
                                    name="address"
                                    autoComplete="street-address"
                                    maxLength={500}
                                    rows={3}
                                    placeholder="Jalan, kota, provinsi, kode pos"
                                />

                                <InputError
                                    className="mt-2"
                                    message={errors.address}
                                />
                            </div>

                            {mustVerifyEmail &&
                                auth.user.email_verified_at === null && (
                                    <div>
                                        <p className="-mt-4 text-sm text-muted-foreground">
                                            Alamat email kamu belum diverifikasi.{' '}
                                            <Link
                                                href={send()}
                                                as="button"
                                                className="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current!"
                                            >
                                                Klik di sini untuk mengirim ulang email verifikasi.
                                            </Link>
                                        </p>
                                    </div>
                                )}

                            <div className="flex items-center gap-4">
                                <Button
                                    disabled={processing}
                                    data-test="update-profile-button"
                                >

                                    {processing ? <Spinner /> : <Save />}

                                    Simpan
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>

            <DeleteUser />
        </>
    );
}

