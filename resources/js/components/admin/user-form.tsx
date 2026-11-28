import { Form } from '@inertiajs/react';
import { Save } from 'lucide-react';
import { useState } from 'react';
import { store, update } from '@/actions/App/Http/Controllers/Admin/UserController';
import { CheckboxField, FieldShell, SelectField, TextareaField, TextField } from '@/components/admin/setting-fields';
import { AvatarUpload } from '@/components/avatar-upload';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { ADMIN_FIELD_STYLES } from '@/lib/admin';
import { cn } from '@/lib/utils';
import type { AdminEditableUser } from '@/types';

const ROLE_OPTIONS = [
    { value: 'user', label: 'Pengguna' },
    { value: 'admin', label: 'Admin' },
];

export function UserForm({ user, isSelf = false }: { user?: AdminEditableUser; isSelf?: boolean }) {
    const [role, setRole] = useState<string>(user?.role ?? 'user');
    const formDefinition = user ? update.form(user.id) : store.form();

    return (
        <Form {...formDefinition} options={{ preserveScroll: true }} resetOnError={['password', 'password_confirmation']} className={cn('grid gap-5 rounded-2xl bg-card p-5 sm:p-6 md:grid-cols-2', ADMIN_FIELD_STYLES)}>
            {({ processing, errors }) => (
                <>
                    <div className="md:col-span-2">
                        <AvatarUpload key={user?.avatar_url ?? 'no-avatar'} userName={user?.name ?? 'Pengguna baru'} avatarUrl={user?.avatar_url ?? null} error={errors.avatar} />
                    </div>
                    <TextField name="name" label="Nama" value={user?.name} error={errors.name} required maxLength={255} autoComplete="off" placeholder="Nama lengkap" />
                    <TextField name="email" type="email" label="Email" value={user?.email} error={errors.email} required maxLength={255} autoComplete="off" placeholder="nama@email.com" />
                    <TextField name="phone" type="tel" inputMode="tel" label="Nomor telepon" value={user?.phone} error={errors.phone} maxLength={16} autoComplete="off" placeholder="081234567890" />
                    {isSelf ? (
                        <p className="self-center text-sm text-muted-foreground">Role, verifikasi, dan kata sandi akun sendiri diubah dari Pengaturan Akun.</p>
                    ) : (
                        <SelectField name="role" label="Role" value={role} onValueChange={setRole} options={ROLE_OPTIONS} placeholder="Pilih role" required error={errors.role} />
                    )}
                    <div className="md:col-span-2">
                        <TextareaField name="address" label="Alamat" value={user?.address} error={errors.address} maxLength={500} rows={3} placeholder="Jalan, kota, provinsi, kode pos" />
                    </div>
                    {!isSelf && (
                        <>
                            <FieldShell name="password" label={user ? 'Kata sandi baru' : 'Kata sandi'} error={errors.password} required={!user} hint={user ? 'Kosongkan jika tidak diubah. Pengguna akan keluar dari semua perangkat.' : undefined}>
                                <PasswordInput id="password" name="password" required={!user} autoComplete="new-password" aria-invalid={Boolean(errors.password)} placeholder="Minimal 8 karakter" />
                            </FieldShell>
                            <FieldShell name="password_confirmation" label="Konfirmasi kata sandi" required={!user}>
                                <PasswordInput id="password_confirmation" name="password_confirmation" required={!user} autoComplete="new-password" placeholder="Ulangi kata sandi" />
                            </FieldShell>
                            <div className="md:col-span-2">
                                <CheckboxField name="is_verified" label="Email sudah terverifikasi" description="Jika tidak dicentang, pengguna harus verifikasi email sebelum masuk." checked={user?.is_verified ?? true} />
                            </div>
                        </>
                    )}
                    <div className="flex justify-end md:col-span-2">
                        <Button type="submit" disabled={processing} className="h-11 rounded-full px-6 font-semibold shadow-none" data-test="save-user-button">
                            {processing ? <Spinner /> : <Save />}
                            {user ? 'Simpan pengguna' : 'Buat pengguna'}
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}
