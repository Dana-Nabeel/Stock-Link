import { Languages } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useLanguage } from '@/lib/i18n';

export function LanguageToggle() {
    const { language, t, toggle } = useLanguage();

    return (
        <Button
            variant="ghost"
            size="sm"
            onClick={toggle}
            lang={language === 'ar' ? 'en' : 'ar'}
            title={t('language.switch_label')}
        >
            <Languages aria-hidden="true" />
            {t('language.switch')}
        </Button>
    );
}
