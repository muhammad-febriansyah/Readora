import { Head } from '@inertiajs/react';
import { create, index } from '@/actions/App/Http/Controllers/Admin/MembershipPlanController';
import { PlanForm } from '@/components/admin/plan-form';
import { PageHeader } from '@/components/page-header';

export default function CreatePlan() {
    return (
        <>
            <Head title="Tambah paket" />
            <div className="flex max-w-3xl min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="Tambah paket"
                    description="Atur harga, jumlah akun, dan durasi akses"
                    breadcrumbs={[
                        { title: 'Paket', href: index() },
                        { title: 'Tambah paket', href: create() },
                    ]}
                />
                <PlanForm />
            </div>
        </>
    );
}
