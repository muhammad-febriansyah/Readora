import { Head } from '@inertiajs/react';
import { edit, index } from '@/actions/App/Http/Controllers/Admin/MembershipPlanController';
import { PlanForm } from '@/components/admin/plan-form';
import { PageHeader } from '@/components/page-header';
import type { AdminPlan } from '@/types';

export default function EditPlan({ plan }: { plan: AdminPlan }) {
    return (
        <>
            <Head title={`Edit ${plan.name}`} />
            <div className="flex max-w-3xl min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title={plan.name}
                    description="Perubahan harga hanya berlaku untuk order baru"
                    breadcrumbs={[
                        { title: 'Paket', href: index() },
                        { title: plan.name, href: edit(plan.id) },
                    ]}
                />
                <PlanForm key={plan.id} plan={plan} />
            </div>
        </>
    );
}
