import { AppSidebar, MobileNav } from '@/components/AppSidebar';
import { LanguageToggle } from '@/components/LanguageToggle';
import { Logo } from '@/components/Logo';
import { NotificationBell } from '@/components/NotificationBell';
import { useAccount } from '@/lib/account';
import { CartProvider } from '@/lib/cart';
import { NotificationsProvider } from '@/lib/notifications';

/**
 * Signed-in pages: the sidebar beside a header and one surface that fills the window. Below the sidebar's
 * breakpoint the header shows the logo and the menu becomes a row of links. A store's cart is read here once, so the
 * menu's count and the store pages share it (Story 5); so are the notifications behind the bell (Story 9).
 */
export function HomeLayout({ children }) {
    const account = useAccount();

    return (
        <CartProvider enabled={account?.role === 'store'}>
            <NotificationsProvider>
                <div className="min-h-screen bg-canvas p-2">
                    <div className="flex items-start gap-4">
                        <AppSidebar />
                        <div className="flex min-h-[calc(100vh-1rem)] min-w-0 flex-1 flex-col gap-2">
                            <header className="flex items-center justify-between gap-4 rounded-[28px] bg-surface shadow-box px-5 py-4 sm:px-10 lg:justify-end">
                                <Logo className="lg:hidden" />
                                <div className="flex items-center gap-2 sm:gap-3">
                                    <LanguageToggle />
                                    <NotificationBell />
                                </div>
                            </header>
                            <MobileNav />
                            <main className="flex-1 rounded-[28px] bg-surface shadow-box px-5 py-8 sm:p-10">
                                <div className="mx-auto w-full max-w-6xl">{children}</div>
                            </main>
                        </div>
                    </div>
                </div>
            </NotificationsProvider>
        </CartProvider>
    );
}
