import { Link, usePage } from '@inertiajs/react';
import { BadgeCheck, BadgeMinus, Banknote, BookOpenCheck, ChartColumn, CircleHelp, Coins, FilePenLine, FileSpreadsheet, FileText, Flag, FolderTree, GalleryHorizontal, Handshake, History, LayoutGrid, LibraryBig, MapPin, Megaphone, MessageCircleQuestion, MessageSquare, MessageSquareQuote, Mic, Newspaper, ReceiptText, RotateCcw, Search, SlidersHorizontal, Smartphone, TicketPercent, UserRoundPen, Users } from 'lucide-react';
import { index as activityIndex } from '@/actions/App/Http/Controllers/Admin/AdminActivityController';
import { index as affiliatesIndex, withdrawals as withdrawalsIndex } from '@/actions/App/Http/Controllers/Admin/AffiliateController';
import { books as bookStats, locations as locationAnalytics, overview as analyticsOverview, search as searchAnalytics } from '@/actions/App/Http/Controllers/Admin/AnalyticsController';
import { index as transactionReport } from '@/actions/App/Http/Controllers/Admin/TransactionReportController';
import { edit as editAiTokenCosts } from '@/actions/App/Http/Controllers/Admin/AiTokenCostController';
import { index as aiTopUpsIndex } from '@/actions/App/Http/Controllers/Admin/AiTopUpPackageController';
import { index as announcementsIndex } from '@/actions/App/Http/Controllers/Admin/AnnouncementController';
import { index as appScreenshotsIndex } from '@/actions/App/Http/Controllers/Admin/AppScreenshotController';
import { index as authorsIndex } from '@/actions/App/Http/Controllers/Admin/AuthorController';
import { index as bannersIndex } from '@/actions/App/Http/Controllers/Admin/BannerController';
import { index as booksIndex } from '@/actions/App/Http/Controllers/Admin/BookController';
import { index as categoriesIndex } from '@/actions/App/Http/Controllers/Admin/CategoryController';
import { index as aiReportsIndex } from '@/actions/App/Http/Controllers/Admin/AiMessageReportController';
import { index as commentsIndex } from '@/actions/App/Http/Controllers/Admin/CommentController';
import { index as contentIndex } from '@/actions/App/Http/Controllers/Admin/ContentPageController';
import { index as couponsIndex } from '@/actions/App/Http/Controllers/Admin/CouponController';
import { index as faqsIndex } from '@/actions/App/Http/Controllers/Admin/FaqController';
import { index as plansIndex } from '@/actions/App/Http/Controllers/Admin/MembershipPlanController';
import { index as ordersIndex } from '@/actions/App/Http/Controllers/Admin/OrderController';
import { index as refundsIndex } from '@/actions/App/Http/Controllers/Admin/RefundRequestController';
import { edit as editSiteSettings } from '@/actions/App/Http/Controllers/Admin/SiteSettingController';
import { index as summariesIndex } from '@/actions/App/Http/Controllers/Admin/SummaryLibraryController';
import { index as summaryReportsIndex } from '@/actions/App/Http/Controllers/Admin/SummaryReportController';
import { index as testimonialsIndex } from '@/actions/App/Http/Controllers/Admin/TestimonialController';
import { index as voiceSamplesIndex } from '@/actions/App/Http/Controllers/Admin/VoiceSampleController';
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
                              isActive: url.startsWith('/admin/books') && !/^\/admin\/books\/\d+\/(summaries|setup)/.test(url),
                          },
                          { title: 'Ringkasan', href: summariesIndex(), icon: FilePenLine, isActive: url.startsWith('/admin/summaries') || /^\/admin\/books\/\d+\/(summaries|setup)/.test(url) },
                          { title: 'Contoh Suara', href: voiceSamplesIndex(), icon: Mic, isActive: url.startsWith('/admin/voice-samples') },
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
                          { title: 'Testimoni', href: testimonialsIndex(), icon: MessageSquareQuote, isActive: url.startsWith('/admin/testimonials') },
                          { title: 'Screenshot Aplikasi', href: appScreenshotsIndex(), icon: Smartphone, isActive: url.startsWith('/admin/app-screenshots') },
                          { title: 'FAQ', href: faqsIndex(), icon: CircleHelp, isActive: url.startsWith('/admin/faqs') },
                      ],
                  },
                  {
                      label: 'Interaksi',
                      items: [
                          { title: 'Banner', href: bannersIndex(), icon: GalleryHorizontal, isActive: url.startsWith('/admin/banners') },
                          { title: 'Pengumuman', href: announcementsIndex(), icon: Megaphone, isActive: url.startsWith('/admin/announcements') },
                          { title: 'Komentar', href: commentsIndex(), icon: MessageSquare, isActive: url.startsWith('/admin/comments') },
                          { title: 'Laporan Libbi', href: aiReportsIndex(), icon: MessageCircleQuestion, isActive: url.startsWith('/admin/ai-reports') },
                          { title: 'Laporan Ringkasan', href: summaryReportsIndex(), icon: Flag, isActive: url.startsWith('/admin/summary-reports') },
                      ],
                  },
                  {
                      label: 'Penjualan',
                      items: [
                          { title: 'Paket', href: plansIndex(), icon: BadgeCheck, isActive: url.startsWith('/admin/plans') },
                          { title: 'Top Up AI', href: aiTopUpsIndex(), icon: Coins, isActive: url.startsWith('/admin/ai-top-ups') },
                          { title: 'Potongan Token', href: editAiTokenCosts(), icon: BadgeMinus, isActive: url.startsWith('/admin/ai-token-costs') },
                          { title: 'Kupon', href: couponsIndex(), icon: TicketPercent, isActive: url.startsWith('/admin/coupons') },
                          { title: 'Order', href: ordersIndex(), icon: ReceiptText, isActive: url.startsWith('/admin/orders') },
                          { title: 'Refund', href: refundsIndex(), icon: RotateCcw, isActive: url.startsWith('/admin/refunds') },
                          { title: 'Afiliasi', href: affiliatesIndex(), icon: Handshake, isActive: url.startsWith('/admin/affiliates') },
                          { title: 'Penarikan', href: withdrawalsIndex(), icon: Banknote, isActive: url.startsWith('/admin/withdrawals') },
                      ],
                  },
                  {
                      label: 'Analitik',
                      items: [
                          { title: 'Ikhtisar', href: analyticsOverview(), icon: ChartColumn, isActive: url === '/admin/analytics' || url.startsWith('/admin/analytics?') },
                          { title: 'Laporan Transaksi', href: transactionReport(), icon: FileSpreadsheet, isActive: url.startsWith('/admin/reports/transactions') },
                          { title: 'Statistik Buku', href: bookStats(), icon: BookOpenCheck, isActive: url.startsWith('/admin/analytics/books') },
                          { title: 'Pencarian', href: searchAnalytics(), icon: Search, isActive: url.startsWith('/admin/analytics/search') },
                          { title: 'Lokasi Pengguna', href: locationAnalytics(), icon: MapPin, isActive: url.startsWith('/admin/analytics/locations') },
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
                          { title: 'Audit Log', href: activityIndex(), icon: History, isActive: url.startsWith('/admin/activity') },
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
                            className="h-14 gap-2 px-1.5 hover:bg-transparent active:bg-transparent group-data-[collapsible=icon]:size-11! group-data-[collapsible=icon]:justify-center"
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
