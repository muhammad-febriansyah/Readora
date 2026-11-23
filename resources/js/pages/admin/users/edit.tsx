import { Head } from '@inertiajs/react';
import { edit, index, show } from '@/actions/App/Http/Controllers/Admin/UserController';
import { UserForm } from '@/components/admin/user-form';
import { PageHeader } from '@/components/page-header';
import type { AdminUserEditProps } from '@/types';

export default function EditUser({ managedUser: user, isSelf }: AdminUserEditProps) {
    return (
        <>
            <Head title={`Edit ${user.name}`} />
            <div className="flex max-w-3xl min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title={`Edit ${user.name}`}
                    description="Perbarui data akun pengguna"
                    breadcrumbs={[
                        { title: 'Pengguna', href: index() },
                        { title: user.name, href: show(user.id) },
                        { title: 'Edit', href: edit(user.id) },
                    ]}
                />
                <UserForm key={user.id} user={user} isSelf={isSelf} />
            </div>
        </>
    );
}
