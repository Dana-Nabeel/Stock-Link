import { lazy, StrictMode, Suspense } from 'react';
import { createRoot } from 'react-dom/client';
import { BrowserRouter, Navigate, Route, Routes } from 'react-router';
import { PageSkeleton } from '@/components/PageSkeleton';
import { LanguageProvider } from '@/lib/i18n';

// Each page is its own file, downloaded when it is first opened; meanwhile its skeleton shows (design-system.md).
const RegisterPage = lazy(() => import('@/pages/RegisterPage'));
const VerifyEmailPage = lazy(() => import('@/pages/VerifyEmailPage'));
const ReapplyPage = lazy(() => import('@/pages/ReapplyPage'));

const page = (Page, Skeleton = PageSkeleton) => (
    <Suspense fallback={<Skeleton />}>
        <Page />
    </Suspense>
);

createRoot(document.getElementById('app')).render(
    <StrictMode>
        <LanguageProvider>
            <BrowserRouter>
                <Routes>
                    <Route path="/register" element={page(RegisterPage)} />
                    <Route path="/verify-email/:token" element={page(VerifyEmailPage)} />
                    <Route path="/reapply/:token" element={page(ReapplyPage)} />
                    {/* Log in arrives with Story 1; until then every other path opens registration. */}
                    <Route path="*" element={<Navigate to="/register" replace />} />
                </Routes>
            </BrowserRouter>
        </LanguageProvider>
    </StrictMode>,
);
