import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react';
import ar from '@/lang/ar.json';
import en from '@/lang/en.json';

const catalogs = { ar, en };
const storageKey = 'stocklink.language';
const LanguageContext = createContext(null);

function initialLanguage() {
    const stored = window.localStorage.getItem(storageKey);

    return stored === 'en' ? 'en' : 'ar';
}

/** Arabic (RTL) by default, English (LTR) on request (spec 4.0 "Language"). Sets lang and dir on <html>. */
export function LanguageProvider({ children }) {
    const [language, setLanguage] = useState(initialLanguage);

    useEffect(() => {
        document.documentElement.lang = language;
        document.documentElement.dir = language === 'ar' ? 'rtl' : 'ltr';
        window.localStorage.setItem(storageKey, language);
    }, [language]);

    const t = useCallback(
        (key, values = {}) => {
            const text = key.split('.').reduce((node, part) => node?.[part], catalogs[language]);
            if (typeof text !== 'string') {
                return key;
            }

            return text.replace(/\{(\w+)\}/g, (match, name) => String(values[name] ?? match));
        },
        [language],
    );

    const toggle = useCallback(() => setLanguage((current) => (current === 'ar' ? 'en' : 'ar')), []);
    const value = useMemo(() => ({ language, t, toggle }), [language, t, toggle]);

    return <LanguageContext.Provider value={value}>{children}</LanguageContext.Provider>;
}

export function useLanguage() {
    return useContext(LanguageContext);
}

/** Sets the browser tab title in the current language. */
export function useTitle(key) {
    const { t } = useLanguage();

    useEffect(() => {
        document.title = `${t(key)} | ${t('app.title_suffix')}`;
    }, [key, t]);
}
