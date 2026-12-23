import markOnDark from '../../images/brand/stocklink-mark-dark-bg.svg';
import markOnLight from '../../images/brand/stocklink-mark-light-bg.svg';
import { useLanguage } from '@/lib/i18n';
import { cn } from '@/lib/utils';

/** The SL mark with the wordmark of the current language (design-system.md, "Logo"). */
export function Logo({ onDark = false, className }) {
    const { t } = useLanguage();

    return (
        <span className={cn('inline-flex items-center gap-2.5', className)}>
            <img src={onDark ? markOnDark : markOnLight} alt="" aria-hidden="true" className="size-9" />
            <span
                className={cn('text-lg leading-normal font-semibold', onDark ? 'text-accent-foreground' : 'text-ink')}
            >
                {t('app.name')}
            </span>
        </span>
    );
}

export { markOnDark };
