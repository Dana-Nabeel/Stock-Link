import { useEffect, useRef } from 'react';
import { AppSidebar, MobileNav } from '@/components/AppSidebar';
import { LanguageToggle } from '@/components/LanguageToggle';
import { Logo } from '@/components/Logo';
import { LogoutButton } from '@/components/LogoutButton';
import { Notice } from '@/components/Notice';
import { NotificationBell } from '@/components/NotificationBell';
import { useAccount } from '@/lib/account';
import { CartProvider } from '@/lib/cart';
import { useLanguage } from '@/lib/i18n';
import { useLogout } from '@/lib/logout';
import { NotificationsProvider } from '@/lib/notifications';

/**
 * Signed-in pages: the sidebar beside a header and one surface that fills the window. Below the sidebar's
 * breakpoint the header shows the logo and the menu becomes a row of links. A store's cart is read here once, so the
 * menu's count and the store pages share it (Story 5); so are the notifications behind the bell (Story 9). After a
 * log out nothing of the frame is left on the screen (Story 16).
 */
export function HomeLayout({ children }) {
    const { t } = useLanguage();
    const account = useAccount();
    const { status, logOut } = useLogout();
    const failure = useRef(null);
    useEffect(() => {
        if (status === 'failed') {
            failure.current?.scrollIntoView({ block: 'center' });
        }
    }, [status]);

    if (status === 'left') {
        return <div className="min-h-screen bg-canvas" />;
    }

    const logoutButton = (place) => <LogoutButton place={place} sending={status === 'sending'} onLogout={logOut} />;

    return (
        <CartProvider enabled={account?.role === 'store'}>
            <NotificationsProvider>
                <div className="min-h-screen bg-canvas p-2">
                    <div className="flex items-start gap-4">
                        <AppSidebar logout={logoutButton('sidebar')} />
                        <div className="flex min-h-[calc(100vh-1rem)] min-w-0 flex-1 flex-col gap-2">
                            <header className="flex items-center justify-between gap-4 rounded-[28px] bg-surface shadow-box px-5 py-4 sm:px-10 lg:justify-end">
                                <Logo className="lg:hidden" />
                                <div className="flex items-center gap-2 sm:gap-3">
                                    <LanguageToggle />
                                    <NotificationBell />
                                    {logoutButton('header')}
                                </div>
                            </header>
                            <MobileNav />
                            <main className="flex-1 rounded-[28px] bg-surface shadow-box px-5 py-8 sm:p-10">
                                <div className="mx-auto w-full max-w-6xl">
                                    {status === 'failed' && (
                                        <div ref={failure} className="mb-6">
                                            <Notice tone="danger">{t('nav.logout_failed')}</Notice>
                                        </div>
                                    )}
                                    {children}
                                </div>
                            </main>
                        </div>
                    </div>
                </div>
            </NotificationsProvider>
        </CartProvider>
    );
}
