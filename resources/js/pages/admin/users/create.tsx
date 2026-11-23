import { Head } from '@inertiajs/react';
import { create, index } from '@/actions/App/Http/Controllers/Admin/UserController';
import { UserForm } from '@/components/admin/user-form';
import { PageHeader } from '@/components/page-header';

export default function CreateUser() {
    return (
        <>
            <Head title="Tambah pengguna" />
            <div className="flex max-w-3xl min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="Tambah pengguna"
                    description="Buat akun baru dan tentukan role-nya"
                    breadcrumbs={[
                        { title: 'Pengguna', href: index() },
                        { title: 'Tambah pengguna', href: create() },
                    ]}
                />
                <UserForm />
            </div>
        </>
    );
}
