import { useRef } from 'react';
import { LanguageToggle } from '@/components/LanguageToggle';
import { Logo, markOnDark } from '@/components/Logo';
import { useLanguage } from '@/lib/i18n';
import { useEntrance } from '@/lib/motion/useEntrance';

const steps = [1, 2, 3];

/**
 * Registration screens: the form card on the start side, and on wide screens the brand-gradient panel with the
 * three registration steps and the faint logo and "STOCK LINK" watermark (design-system.md, "Logo").
 */
export function AuthLayout({ children }) {
    const { t } = useLanguage();
    const panel = useRef(null);
    useEntrance(panel);

    return (
        <div className="min-h-screen bg-canvas p-3 sm:p-5">
            <div className="mx-auto grid min-h-[calc(100vh-2.5rem)] max-w-6xl gap-5 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)]">
                <main className="flex flex-col rounded-[28px] bg-surface px-5 py-6 sm:px-10 sm:py-8">
                    <header className="flex items-center justify-between gap-4">
                        <Logo />
                        <LanguageToggle />
                    </header>
                    <div className="flex flex-1 flex-col justify-center py-8">
                        <div className="mx-auto w-full max-w-lg">{children}</div>
                    </div>
                </main>

                <aside
                    ref={panel}
                    className="relative hidden overflow-hidden rounded-[28px] bg-brand-gradient p-10 text-accent-foreground lg:sticky lg:top-5 lg:flex lg:h-[calc(100vh-2.5rem)] lg:flex-col lg:self-start"
                >
                    <img
                        src={markOnDark}
                        alt=""
                        aria-hidden="true"
                        className="pointer-events-none absolute -end-24 -top-16 size-96 opacity-10"
                    />
                    <span
                        aria-hidden="true"
                        dir="ltr"
                        className="pointer-events-none absolute -bottom-3 start-8 text-7xl leading-none font-semibold tracking-[0.06em] whitespace-nowrap opacity-[0.07]"
                    >
                        STOCK LINK
                    </span>

                    <h2 data-enter className="max-w-sm text-[1.625rem] leading-[1.4] font-semibold">
                        {t('panel.title')}
                    </h2>
                    <p data-enter className="mt-3 max-w-sm leading-relaxed">
                        {t('panel.lead')}
                    </p>

                    <section className="relative mt-auto" aria-labelledby="steps-title">
                        <h3 id="steps-title" data-enter className="mb-4 text-sm font-medium">
                            {t('panel.steps_title')}
                        </h3>
                        <ol className="space-y-3">
                            {steps.map((step) => (
                                <li key={step} data-enter className="flex gap-4 rounded-2xl bg-sidebar/40 p-4">
                                    <span className="flex size-8 shrink-0 items-center justify-center rounded-full border border-accent-foreground/40 text-sm font-semibold tabular-nums">
                                        {step}
                                    </span>
                                    <span>
                                        <span className="block font-semibold">{t(`panel.step_${step}_title`)}</span>
                                        <span className="block text-sm leading-relaxed">
                                            {t(`panel.step_${step}_body`)}
                                        </span>
                                    </span>
                                </li>
                            ))}
                        </ol>
                    </section>
                </aside>
            </div>
        </div>
    );
}
