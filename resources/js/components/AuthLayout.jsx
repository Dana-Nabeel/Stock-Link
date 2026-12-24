import { ClipboardCheck, MailCheck, UserRoundPlus } from 'lucide-react';
import { useId, useRef } from 'react';
import { LanguageToggle } from '@/components/LanguageToggle';
import { Logo, markOnDark } from '@/components/Logo';
import { useLanguage } from '@/lib/i18n';
import { useEntrance } from '@/lib/motion/useEntrance';

// Each registration step with the icon that names it (design-system.md: Lucide icons, no numbered markers).
const steps = [
    { step: 1, Icon: UserRoundPlus },
    { step: 2, Icon: MailCheck },
    { step: 3, Icon: ClipboardCheck },
];

/**
 * "STOCK LINK" drawn like the logo mark (stocklink-mark-dark-bg.svg): a wide stroke with a hollow line through its
 * middle, filled with the mark's teal gradient at the mark's 10% opacity. textLength fits the word to the panel width,
 * so the whole word always shows.
 */
function WordmarkWatermark() {
    const id = useId();
    const text = {
        x: 300,
        y: 78,
        textAnchor: 'middle',
        textLength: 572,
        lengthAdjust: 'spacing',
        fontSize: 86,
        fontWeight: 700,
        fill: 'none',
        strokeLinejoin: 'round',
    };

    return (
        <svg
            aria-hidden="true"
            viewBox="0 12 600 72"
            className="pointer-events-none absolute inset-x-10 bottom-8 w-[calc(100%-5rem)] opacity-10"
        >
            <defs>
                <linearGradient id={`${id}g`} x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stopColor="#0FA3A0" />
                    <stop offset="1" stopColor="#7FE3D8" />
                </linearGradient>
                <mask id={`${id}m`} maskUnits="userSpaceOnUse" x="0" y="12" width="600" height="72">
                    <text {...text} stroke="#fff" strokeWidth="9">
                        STOCK LINK
                    </text>
                    <text {...text} stroke="#000" strokeWidth="3.5">
                        STOCK LINK
                    </text>
                </mask>
            </defs>
            <rect y="12" width="600" height="72" fill={`url(#${id}g)`} mask={`url(#${id}m)`} />
        </svg>
    );
}

/**
 * Registration screens: the form card on the start side, and on wide screens the brand-gradient panel with the
 * three registration steps and the faint logo and "STOCK LINK" watermark (design-system.md, "Logo").
 */
export function AuthLayout({ children }) {
    const { t } = useLanguage();
    const panel = useRef(null);
    useEntrance(panel);

    return (
        <div className="min-h-screen bg-canvas p-2">
            <div className="grid min-h-[calc(100vh-1rem)] gap-2 lg:grid-cols-[minmax(0,1.05fr)_minmax(0,0.95fr)]">
                <main className="flex flex-col rounded-[28px] bg-surface px-5 py-6 sm:p-10">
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
                    className="relative hidden overflow-hidden rounded-[28px] bg-brand-gradient p-10 text-accent-foreground @container lg:sticky lg:top-2 lg:flex lg:h-[calc(100vh-1rem)] lg:flex-col lg:self-start"
                >
                    <img
                        src={markOnDark}
                        alt=""
                        aria-hidden="true"
                        className="pointer-events-none absolute -end-24 -top-16 size-96 opacity-10"
                    />

                    <WordmarkWatermark />

                    <h2 data-enter className="relative max-w-md text-title font-bold">
                        {t('panel.title')}
                    </h2>
                    <p data-enter className="relative mt-2 max-w-md text-lead">
                        {t('panel.lead')}
                    </p>

                    <section className="relative mt-auto pt-6 pb-[14cqi]" aria-labelledby="steps-title">
                        <h3 id="steps-title" data-enter className="mb-3 text-label font-medium">
                            {t('panel.steps_title')}
                        </h3>
                        <ol className="grid auto-rows-fr gap-3">
                            {steps.map(({ step, Icon }) => (
                                <li
                                    key={step}
                                    data-enter-step
                                    className="flex items-center gap-4 rounded-2xl bg-sidebar/40 p-4"
                                >
                                    <span className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-accent-foreground/10">
                                        <Icon className="size-5" strokeWidth={1.75} aria-hidden="true" />
                                    </span>
                                    <span>
                                        <span className="block text-body font-bold">
                                            {t(`panel.step_${step}_title`)}
                                        </span>
                                        <span className="mt-0.5 block text-caption opacity-90">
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
