import { Head } from '@inertiajs/react';
import { edit, index } from '@/actions/App/Http/Controllers/Admin/CouponController';
import { CouponForm } from '@/components/admin/coupon-form';
import { PageHeader } from '@/components/page-header';
import type { AdminCoupon } from '@/types';

export default function EditCoupon({ coupon }: { coupon: AdminCoupon }) {
    return (
        <>
            <Head title={`Edit ${coupon.code}`} />
            <div className="flex max-w-3xl min-w-0 flex-1 flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title={coupon.code}
                    description={`Sudah dipakai ${coupon.redeemed_count} kali`}
                    breadcrumbs={[
                        { title: 'Kupon', href: index() },
                        { title: coupon.code, href: edit(coupon.id) },
                    ]}
                />
                <CouponForm key={coupon.id} coupon={coupon} />
            </div>
        </>
    );
}
