import { Form, Head } from '@inertiajs/react';
import { LogIn } from 'lucide-react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { FormLabel } from '@/components/form-label';
import { Spinner } from '@/components/ui/spinner';
import { useStatusToast } from '@/hooks/use-status-toast';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
import PasskeyVerify from '@/components/passkey-verify';

type Props = {
    status?: string;
    canResetPassword: boolean;
};

export default function Login({ status, canResetPassword }: Props) {
    useStatusToast(status);

    return (
        <>
            <Head title="Masuk" />

            <Form
                {...store.form()}
                resetOnSuccess={['password']}
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-5">
                            <div className="grid gap-2">
                                <FormLabel required htmlFor="email">Alamat email</FormLabel>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    required
                                    autoFocus
                                    tabIndex={1}
                                    autoComplete="email"
                                    placeholder="nama@email.com"
                                />
                                <InputError message={errors.email} />
                            </div>

                            <div className="grid gap-2">
                                <div className="flex items-center">
                                    <FormLabel required htmlFor="password">Kata sandi</FormLabel>
                                    {canResetPassword && (
                                        <TextLink
                                            href={request()}
                                            className="ml-auto text-sm"
                                            tabIndex={5}
                                        >
                                            Lupa kata sandi?
                                        </TextLink>
                                    )}
                                </div>
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    required
                                    tabIndex={2}
                                    autoComplete="current-password"
                                    placeholder="Kata sandi"
                                />
                                <InputError message={errors.password} />
                            </div>

                            <div className="flex items-center space-x-3">
                                <Checkbox
                                    id="remember"
                                    name="remember"
                                    tabIndex={3}
                                />
                                <FormLabel htmlFor="remember">Ingat saya</FormLabel>
                            </div>

                            <Button
                                type="submit"
                                className="w-full font-semibold"
                                tabIndex={4}
                                disabled={processing}
                                data-test="login-button"
                            >
                                {processing ? <Spinner /> : <LogIn />}
                                Masuk
                            </Button>
                        </div>
                    </>
                )}
            </Form>

            <PasskeyVerify
                placement="below"
                separator="atau"
                label="Lanjutkan dengan passkey"
                tabIndex={6}
            />

            <div className="mt-6 text-center text-sm text-muted-foreground">
                Belum punya akun?{' '}
                <TextLink href={register()} tabIndex={7}>
                    Daftar
                </TextLink>
            </div>
        </>
    );
}

Login.layout = {
    title: 'Masuk ke akun kamu',
    description: 'Masukkan email dan kata sandi untuk melanjutkan',
};
