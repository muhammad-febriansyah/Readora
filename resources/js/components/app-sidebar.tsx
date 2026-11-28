import { Link, usePage } from '@inertiajs/react';
import { BadgeCheck, Banknote, FileText, Flag, FolderTree, GalleryHorizontal, Handshake, LayoutGrid, LibraryBig, Megaphone, MessageSquare, Newspaper, ReceiptText, RotateCcw, SlidersHorizontal, TicketPercent, UserRoundPen, Users } from 'lucide-react';
import { index as affiliatesIndex, withdrawals as withdrawalsIndex } from '@/actions/App/Http/Controllers/Admin/AffiliateController';
import { index as announcementsIndex } from '@/actions/App/Http/Controllers/Admin/AnnouncementController';
import { index as authorsIndex } from '@/actions/App/Http/Controllers/Admin/AuthorController';
import { index as bannersIndex } from '@/actions/App/Http/Controllers/Admin/BannerController';
import { index as booksIndex } from '@/actions/App/Http/Controllers/Admin/BookController';
import { index as categoriesIndex } from '@/actions/App/Http/Controllers/Admin/CategoryController';
import { index as commentsIndex } from '@/actions/App/Http/Controllers/Admin/CommentController';
import { index as contentIndex } from '@/actions/App/Http/Controllers/Admin/ContentPageController';
import { index as couponsIndex } from '@/actions/App/Http/Controllers/Admin/CouponController';
import { index as plansIndex } from '@/actions/App/Http/Controllers/Admin/MembershipPlanController';
import { index as ordersIndex } from '@/actions/App/Http/Controllers/Admin/OrderController';
import { index as refundsIndex } from '@/actions/App/Http/Controllers/Admin/RefundRequestController';
import { edit as editSiteSettings } from '@/actions/App/Http/Controllers/Admin/SiteSettingController';
import { index as summaryReportsIndex } from '@/actions/App/Http/Controllers/Admin/SummaryReportController';
import { index as usersIndex } from '@/actions/App/Http/Controllers/Admin/UserController';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import {
    Sidebar,
    SidebarContent,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavGroup } from '@/types';

const mainNavGroup: NavGroup = {
    label: 'Utama',
    items: [
        {
            title: 'Dasbor',
            href: dashboard(),
            icon: LayoutGrid,
        },
    ],
};

export function AppSidebar() {
    const { auth } = usePage().props;
    const { url } = usePage();

    const navGroups: NavGroup[] =
        auth.user?.role === 'admin'
            ? [
                  mainNavGroup,
                  {
                      label: 'Konten',
                      items: [
                          {
                              title: 'Buku',
                              href: booksIndex(),
                              icon: LibraryBig,
                              isActive: url.startsWith('/admin/books'),
                          },
                          {
                              title: 'Kategori',
                              href: categoriesIndex(),
                              icon: FolderTree,
                              isActive: url.startsWith('/admin/categories'),
                          },
                          {
                              title: 'Penulis',
                              href: authorsIndex(),
                              icon: UserRoundPen,
                              isActive: url.startsWith('/admin/authors'),
                          },
                          { title: 'Blog', href: contentIndex('blog'), icon: Newspaper, isActive: url.startsWith('/admin/content/blog') },
                          { title: 'Halaman', href: contentIndex('page'), icon: FileText, isActive: url.startsWith('/admin/content/page') },
                      ],
                  },
                  {
                      label: 'Interaksi',
                      items: [
                          { title: 'Banner', href: bannersIndex(), icon: GalleryHorizontal, isActive: url.startsWith('/admin/banners') },
                          { title: 'Pengumuman', href: announcementsIndex(), icon: Megaphone, isActive: url.startsWith('/admin/announcements') },
                          { title: 'Komentar', href: commentsIndex(), icon: MessageSquare, isActive: url.startsWith('/admin/comments') },
                          { title: 'Laporan Ringkasan', href: summaryReportsIndex(), icon: Flag, isActive: url.startsWith('/admin/summary-reports') },
                      ],
                  },
                  {
                      label: 'Penjualan',
                      items: [
                          { title: 'Paket', href: plansIndex(), icon: BadgeCheck, isActive: url.startsWith('/admin/plans') },
                          { title: 'Kupon', href: couponsIndex(), icon: TicketPercent, isActive: url.startsWith('/admin/coupons') },
                          { title: 'Order', href: ordersIndex(), icon: ReceiptText, isActive: url.startsWith('/admin/orders') },
                          { title: 'Refund', href: refundsIndex(), icon: RotateCcw, isActive: url.startsWith('/admin/refunds') },
                          { title: 'Afiliasi', href: affiliatesIndex(), icon: Handshake, isActive: url.startsWith('/admin/affiliates') },
                          { title: 'Penarikan', href: withdrawalsIndex(), icon: Banknote, isActive: url.startsWith('/admin/withdrawals') },
                      ],
                  },
                  {
                      label: 'Sistem',
                      items: [
                          {
                              title: 'Pengguna',
                              href: usersIndex(),
                              icon: Users,
                              isActive: url.startsWith('/admin/users'),
                          },
                          {
                              title: 'Pengaturan Situs',
                              href: editSiteSettings('general'),
                              icon: SlidersHorizontal,
                              isActive: url.startsWith('/admin/settings'),
                          },
                      ],
                  },
              ]
            : [mainNavGroup];

    return (
        <Sidebar collapsible="icon" variant="sidebar" className="group-data-[side=left]:border-r-0">
            <SidebarHeader className="h-16 shrink-0 justify-center px-3 py-0">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton
                            size="lg"
                            asChild
                            className="h-11 gap-2 px-1.5 hover:bg-transparent active:bg-transparent group-data-[collapsible=icon]:size-11! group-data-[collapsible=icon]:justify-center"
                        >
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent className="gap-1 pt-2">
                <NavMain groups={navGroups} />
            </SidebarContent>
        </Sidebar>
    );
}
