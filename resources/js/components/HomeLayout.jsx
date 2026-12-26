import { LanguageToggle } from '@/components/LanguageToggle';
import { Logo } from '@/components/Logo';

/** Signed-in pages: a header with the logo and the language switch over one surface that fills the window. */
export function HomeLayout({ children }) {
    return (
        <div className="min-h-screen bg-canvas p-2">
            <div className="flex min-h-[calc(100vh-1rem)] flex-col gap-2">
                <header className="flex items-center justify-between gap-4 rounded-[28px] bg-surface px-5 py-4 sm:px-10">
                    <Logo />
                    <LanguageToggle />
                </header>
                <main className="flex-1 rounded-[28px] bg-surface px-5 py-8 sm:p-10">
                    <div className="mx-auto w-full max-w-6xl">{children}</div>
                </main>
            </div>
        </div>
    );
}
