import { Head } from '@inertiajs/react';
import { create, index } from '@/actions/App/Http/Controllers/Admin/CouponController';
import { CouponForm } from '@/components/admin/coupon-form';
import { PageHeader } from '@/components/page-header';

export default function CreateCoupon() {
    return (
        <>
            <Head title="Tambah kupon" />
            <div className="flex max-w-3xl min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title="Tambah kupon"
                    description="Atur diskon, batas pemakaian, dan masa berlaku"
                    breadcrumbs={[
                        { title: 'Kupon', href: index() },
                        { title: 'Tambah kupon', href: create() },
                    ]}
                />
                <CouponForm />
            </div>
        </>
    );
}
