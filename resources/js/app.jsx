import { lazy, StrictMode, Suspense } from 'react';
import { createRoot } from 'react-dom/client';
import { BrowserRouter, Navigate, Outlet, Route, Routes } from 'react-router';
import { AuthLayout } from '@/components/AuthLayout';
import { HomeLayout } from '@/components/HomeLayout';
import {
    AccountsPageSkeleton,
    AdminQueueSkeleton,
    BrowsePageSkeleton,
    CartPageSkeleton,
    CategoriesPageSkeleton,
    FormSkeleton,
    HistoryPageSkeleton,
    HomeSkeleton,
    IncomingOrdersPageSkeleton,
    LoginSkeleton,
    NotificationsPageSkeleton,
    ProductsPageSkeleton,
} from '@/components/PageSkeleton';
import { LanguageProvider } from '@/lib/i18n';

// Each page is its own file, downloaded when it is first opened; meanwhile its skeleton shows (design-system.md).
const LoginPage = lazy(() => import('@/pages/LoginPage'));
const HomePage = lazy(() => import('@/pages/HomePage'));
const RegisterPage = lazy(() => import('@/pages/RegisterPage'));
const VerifyEmailPage = lazy(() => import('@/pages/VerifyEmailPage'));
const ReapplyPage = lazy(() => import('@/pages/ReapplyPage'));
const AdminRegistrationsPage = lazy(() => import('@/pages/AdminRegistrationsPage'));
const AdminAccountsPage = lazy(() => import('@/pages/AdminAccountsPage'));
const AdminCategoriesPage = lazy(() => import('@/pages/AdminCategoriesPage'));
const SupplierProductsPage = lazy(() => import('@/pages/SupplierProductsPage'));
const SupplierOrdersPage = lazy(() => import('@/pages/SupplierOrdersPage'));
const StoreSuppliersPage = lazy(() => import('@/pages/StoreSuppliersPage'));
const StoreCatalogPage = lazy(() => import('@/pages/StoreCatalogPage'));
const StoreOrdersPage = lazy(() => import('@/pages/StoreOrdersPage'));
const StoreCartPage = lazy(() => import('@/pages/StoreCartPage'));
const NotificationsPage = lazy(() => import('@/pages/NotificationsPage'));

const page = (Page, Skeleton = FormSkeleton) => (
    <Suspense fallback={<Skeleton />}>
        <Page />
    </Suspense>
);

/*
 * The frame of each group of pages is a parent route, so it is drawn once: it stays while a page's code downloads and
 * when moving between its pages. Only the content inside it waits, behind its own skeleton.
 */
const authFrame = (
    <AuthLayout>
        <Outlet />
    </AuthLayout>
);
const homeFrame = (
    <HomeLayout>
        <Outlet />
    </HomeLayout>
);

createRoot(document.getElementById('app')).render(
    <StrictMode>
        <LanguageProvider>
            <BrowserRouter>
                <Routes>
                    <Route element={authFrame}>
                        <Route path="/login" element={page(LoginPage, LoginSkeleton)} />
                        <Route path="/register" element={page(RegisterPage)} />
                        <Route path="/verify-email/:token" element={page(VerifyEmailPage)} />
                        <Route path="/reapply/:token" element={page(ReapplyPage)} />
                    </Route>
                    <Route element={homeFrame}>
                        <Route path="/home" element={page(HomePage, HomeSkeleton)} />
                        <Route
                            path="/admin/registrations/:id?"
                            element={page(AdminRegistrationsPage, AdminQueueSkeleton)}
                        />
                        <Route path="/admin/accounts/:id?" element={page(AdminAccountsPage, AccountsPageSkeleton)} />
                        <Route path="/admin/categories" element={page(AdminCategoriesPage, CategoriesPageSkeleton)} />
                        <Route path="/supplier/products" element={page(SupplierProductsPage, ProductsPageSkeleton)} />
                        <Route
                            path="/supplier/orders/:id?"
                            element={page(SupplierOrdersPage, IncomingOrdersPageSkeleton)}
                        />
                        <Route path="/store/suppliers" element={page(StoreSuppliersPage, BrowsePageSkeleton)} />
                        <Route path="/store/suppliers/:id" element={page(StoreCatalogPage, BrowsePageSkeleton)} />
                        <Route path="/store/orders/:id?" element={page(StoreOrdersPage, HistoryPageSkeleton)} />
                        <Route path="/store/cart" element={page(StoreCartPage, CartPageSkeleton)} />
                        <Route path="/notifications" element={page(NotificationsPage, NotificationsPageSkeleton)} />
                    </Route>
                    <Route path="*" element={<Navigate to="/login" replace />} />
                </Routes>
            </BrowserRouter>
        </LanguageProvider>
    </StrictMode>,
);
