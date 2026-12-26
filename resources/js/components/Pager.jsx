import { Button } from '@/components/ui/button';
import { useLanguage } from '@/lib/i18n';

/** Previous and next for a paginated list (50 a page, spec 4.1); nothing when there is one page. */
export function Pager({ page, pages, label, onChange }) {
    const { t } = useLanguage();

    if (pages <= 1) {
        return null;
    }

    return (
        <nav aria-label={label} className="mt-4 flex items-center justify-between gap-3">
            <Button variant="outline" size="sm" disabled={page <= 1} onClick={() => onChange(page - 1)}>
                {t('admin.previous')}
            </Button>
            <span className="text-label text-graphite">{t('admin.page_of', { page, pages })}</span>
            <Button variant="outline" size="sm" disabled={page >= pages} onClick={() => onChange(page + 1)}>
                {t('admin.next')}
            </Button>
        </nav>
    );
}
