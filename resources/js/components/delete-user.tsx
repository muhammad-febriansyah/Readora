import { Form } from '@inertiajs/react';
import { Trash2, TriangleAlert, X } from 'lucide-react';
import { useRef } from 'react';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import { FormLabel } from '@/components/form-label';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';

export default function DeleteUser() {
    const passwordInput = useRef<HTMLInputElement>(null);

    return (
        <div className="space-y-6">
            <Heading
                variant="small"
                title="Hapus akun"
                description="Hapus akun dan semua datanya"
            />
            <div className="flex flex-col items-start gap-4 rounded-xl bg-destructive/5 p-4">
                <Alert variant="destructive" className="border-0 bg-transparent p-0">
                    <TriangleAlert />
                    <AlertTitle>Peringatan</AlertTitle>
                    <AlertDescription>
                        Lanjutkan dengan hati-hati, tindakan ini tidak bisa dibatalkan.
                    </AlertDescription>
                </Alert>

                <Dialog>
                    <DialogTrigger asChild>
                        <Button
                            variant="destructive"
                            data-test="delete-user-button"
                        >
                            <Trash2 />
                            Hapus akun
                        </Button>
                    </DialogTrigger>
                    <DialogContent>
                        <DialogTitle>
                            Yakin ingin menghapus akun kamu?
                        </DialogTitle>
                        <DialogDescription>
                            Setelah akun dihapus, semua data di dalamnya ikut terhapus permanen. Masukkan kata sandi untuk mengonfirmasi penghapusan akun.
                        </DialogDescription>

                        <Form
                            {...ProfileController.destroy.form()}
                            options={{
                                preserveScroll: true,
                            }}
                            onError={() => passwordInput.current?.focus()}
                            resetOnSuccess
                            className="space-y-6"
                        >
                            {({ resetAndClearErrors, processing, errors }) => (
                                <>
                                    <div className="grid gap-2">
                                        <FormLabel htmlFor="delete-user-password" required>
                                            Kata sandi
                                        </FormLabel>

                                        <PasswordInput
                                            id="delete-user-password"
                                            name="password"
                                            ref={passwordInput}
                                            required
                                            placeholder="Masukkan kata sandi"
                                            autoComplete="current-password"
                                        />

                                        <InputError message={errors.password} />
                                    </div>

                                    <DialogFooter className="gap-2">
                                        <DialogClose asChild>
                                            <Button
                                                variant="secondary"
                                                onClick={() =>
                                                    resetAndClearErrors()
                                                }
                                            >
                                                <X />
                                                Batal
                                            </Button>
                                        </DialogClose>

                                        <Button
                                            type="submit"
                                            variant="destructive"
                                            disabled={processing}
                                            data-test="confirm-delete-user-button"
                                        >
                                            {processing ? <Spinner /> : <Trash2 />}
                                            Hapus akun
                                        </Button>
                                    </DialogFooter>
                                </>
                            )}
                        </Form>
                    </DialogContent>
                </Dialog>
            </div>
        </div>
    );
}
