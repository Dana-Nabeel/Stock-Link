import { Package, Pencil, Plus } from 'lucide-react';
import { useEffect, useState } from 'react';
import { Navigate, useSearchParams } from 'react-router';
import { FailureNotice } from '@/components/FailureNotice';
import { Notice } from '@/components/Notice';
import { ProductsSkeleton } from '@/components/PageSkeleton';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect, NativeSelectOption } from '@/components/ui/native-select';
import { Sheet, SheetContent, SheetDescription, SheetHeader, SheetTitle } from '@/components/ui/sheet';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import { get, request } from '@/lib/api';
import { useLanguage, useTitle } from '@/lib/i18n';
import { cn } from '@/lib/utils';

const BASE = '/supplier/products';
const PER_PAGE = 50;
const LIMITS = { name: 150, unit: 30 };
const UNITS = ['carton', 'piece', 'kilogram', 'can', 'bundle', 'bag', 'bottle', 'box'];
const EMPTY = { name: '', category_id: '', unit: '', price: '', stock_quantity: '' };

/** One answer per key: a new key (page, language, a change) asks again, and an old answer is never shown. */
function useAnswer(path, key, language) {
    const [answer, setAnswer] = useState(null);

    useEffect(() => {
        let current = true;
        get(path, language).then((result) => current && setAnswer({ key, result }));

        return () => {
            current = false;
        };
    }, [path, key, language]);

    return answer?.key === key ? answer.result : null;
}

const categoryName = (item, language) => (language === 'ar' ? item.category_name_ar : item.category_name_en);

/**
 * Story 3: the supplier's own products. The list stays in view while a product is added or edited in a side panel;
 * a deactivated product stays in the list, marked, and stores no longer see it.
 */
export default function SupplierProductsPage() {
    const { language, t } = useLanguage();
    useTitle('products.title');
    const [search, setSearch] = useSearchParams();
    const page = Math.max(1, Number.parseInt(search.get('page') ?? '1', 10) || 1);
    const [version, setVersion] = useState(0);
    const [done, setDone] = useState(null);
    const [editing, setEditing] = useState(null);

    const list = useAnswer(`${BASE}?page=${page}`, `${language}:${page}:${version}`, language);
    const categories = useAnswer('/categories', `${language}:${version}`, language);

    if (list?.status === 401) {
        return <Navigate to="/login" replace />;
    }
    if (list?.status === 403) {
        return <Navigate to="/home" replace />;
    }

    const changed = (outcome) => {
        setDone(outcome);
        setEditing(null);
        setVersion((count) => count + 1);
    };
    const open = (product) => {
        setDone(null);
        setEditing(product);
    };

    const items = list?.status === 200 ? list.data.items : [];
    const total = list?.status === 200 ? list.data.total : 0;
    const pages = Math.max(1, Math.ceil(total / PER_PAGE));
    const active = categories?.status === 200 ? categories.data.items : [];

    return (
        <div>
            <div className="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 className="text-title font-bold text-ink">{t('products.title')}</h1>
                    <p className="mt-1 text-body text-graphite">
                        {list?.status === 200 ? t('products.count', { count: total }) : t('products.lead')}
                    </p>
                </div>
                <Button onClick={() => open('new')}>
                    <Plus aria-hidden="true" />
                    {t('products.add')}
                </Button>
            </div>

            {done && (
                <Notice tone="success" className="mt-5">
                    {done.message}
                </Notice>
            )}

            <div className="mt-6">
                {list === null && <ProductsSkeleton />}
                {list !== null && list.status !== 200 && (
                    <div className="space-y-4">
                        <FailureNotice outcome={list} />
                        <Button variant="outline" onClick={() => setVersion((count) => count + 1)}>
                            {t('status.retry')}
                        </Button>
                    </div>
                )}
                {list?.status === 200 && total === 0 && (
                    <div className="flex flex-col items-center rounded-2xl border border-dashed border-border px-6 py-12 text-center">
                        <Package className="size-8 text-graphite" aria-hidden="true" />
                        <p className="mt-3 text-lead font-medium text-ink">{t('products.empty_title')}</p>
                        <p className="mt-1 max-w-md text-body text-graphite">{t('products.empty_body')}</p>
                        <Button className="mt-5" onClick={() => open('new')}>
                            <Plus aria-hidden="true" />
                            {t('products.add')}
                        </Button>
                    </div>
                )}
                {items.length > 0 && (
                    <div className="rounded-2xl border border-border shadow-box">
                        <Table>
                            <TableHeader>
                                <TableRow className="hover:bg-transparent">
                                    <TableHead>{t('products.name')}</TableHead>
                                    <TableHead>{t('products.category')}</TableHead>
                                    <TableHead>{t('products.unit')}</TableHead>
                                    <TableHead className="text-end">{t('products.price')}</TableHead>
                                    <TableHead className="text-end">{t('products.stock')}</TableHead>
                                    <TableHead>{t('products.state')}</TableHead>
                                    <TableHead>
                                        <span className="sr-only">{t('products.actions')}</span>
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {items.map((item) => (
                                    <ProductRow
                                        key={`${item.id}:${item.is_active}`}
                                        product={item}
                                        onEdit={() => open(item)}
                                        onChanged={changed}
                                        onStart={() => setDone(null)}
                                    />
                                ))}
                            </TableBody>
                        </Table>
                    </div>
                )}
                {pages > 1 && (
                    <nav aria-label={t('products.pages')} className="mt-4 flex items-center justify-between gap-3">
                        <Button
                            variant="outline"
                            size="sm"
                            disabled={page <= 1}
                            onClick={() => setSearch(page - 1 > 1 ? `?page=${page - 1}` : '')}
                        >
                            {t('admin.previous')}
                        </Button>
                        <span className="text-label text-graphite">{t('admin.page_of', { page, pages })}</span>
                        <Button
                            variant="outline"
                            size="sm"
                            disabled={page >= pages}
                            onClick={() => setSearch(`?page=${page + 1}`)}
                        >
                            {t('admin.next')}
                        </Button>
                    </nav>
                )}
            </div>

            <Sheet open={editing !== null} onOpenChange={(isOpen) => !isOpen && setEditing(null)}>
                <SheetContent closeLabel={t('products.close')} className="overflow-y-auto">
                    {editing !== null && (
                        <ProductForm
                            key={editing === 'new' ? 'new' : editing.id}
                            product={editing === 'new' ? null : editing}
                            categories={categories}
                            active={active}
                            onSaved={changed}
                        />
                    )}
                </SheetContent>
            </Sheet>
        </div>
    );
}

/** One product: its fields and state; deactivating asks for a confirmation in a row of its own. */
function ProductRow({ product, onEdit, onChanged, onStart }) {
    const { language, t } = useLanguage();
    const [confirming, setConfirming] = useState(false);
    const [failure, setFailure] = useState(null);
    const [sending, setSending] = useState(false);

    const deactivate = async () => {
        setSending(true);
        setFailure(null);
        const result = await request('POST', `${BASE}/${product.id}/deactivation`, {}, language);
        setSending(false);
        if (result.status === 200) {
            onChanged(result);

            return;
        }
        setFailure(result);
    };

    return (
        <>
            <TableRow className={cn(!product.is_active && 'text-graphite')}>
                <TableCell className="max-w-64 font-bold break-words text-ink">
                    <bdi>{product.name}</bdi>
                </TableCell>
                <TableCell>{categoryName(product, language)}</TableCell>
                <TableCell>
                    <bdi>{product.unit}</bdi>
                </TableCell>
                <TableCell className="text-end tabular-nums">{product.price}</TableCell>
                <TableCell className="text-end tabular-nums">{product.stock_quantity}</TableCell>
                <TableCell>
                    <span
                        className={cn(
                            'rounded-full px-2.5 py-0.5 text-caption font-medium whitespace-nowrap',
                            product.is_active ? 'bg-accent-subtle text-accent-ink' : 'bg-track text-graphite',
                        )}
                    >
                        {t(product.is_active ? 'products.active' : 'products.inactive')}
                    </span>
                </TableCell>
                <TableCell>
                    <div className="flex justify-end gap-2">
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={onEdit}
                            aria-label={t('products.edit_label', { name: product.name })}
                        >
                            <Pencil aria-hidden="true" />
                            {t('products.edit')}
                        </Button>
                        {product.is_active && !confirming && (
                            <Button
                                size="sm"
                                variant="ghost"
                                onClick={() => {
                                    onStart();
                                    setConfirming(true);
                                }}
                                aria-label={t('products.deactivate_label', { name: product.name })}
                            >
                                {t('products.deactivate')}
                            </Button>
                        )}
                    </div>
                </TableCell>
            </TableRow>
            {confirming && (
                <TableRow className="bg-surface-subtle hover:bg-surface-subtle">
                    <TableCell colSpan={7}>
                        <div className="space-y-3 py-1">
                            <p className="text-body text-ink">
                                {t('products.deactivate_confirm', { name: product.name })}
                            </p>
                            {failure && <FailureNotice outcome={failure} />}
                            <div className="flex flex-wrap gap-3">
                                <Button
                                    size="sm"
                                    variant="destructive"
                                    disabled={sending}
                                    aria-busy={sending}
                                    onClick={deactivate}
                                >
                                    {sending ? t('status.sending') : t('products.deactivate_send')}
                                </Button>
                                <Button
                                    size="sm"
                                    variant="ghost"
                                    disabled={sending}
                                    onClick={() => setConfirming(false)}
                                >
                                    {t('products.cancel')}
                                </Button>
                            </div>
                        </div>
                    </TableCell>
                </TableRow>
            )}
        </>
    );
}

/**
 * Add or edit a product. The category list holds the active categories; a product whose category was deactivated
 * keeps it as the selected option (AC 12.4) and may stay in it.
 */
function ProductForm({ product, categories, active, onSaved }) {
    const { language, t } = useLanguage();
    const [values, setValues] = useState(
        product
            ? {
                  name: product.name,
                  category_id: String(product.category_id),
                  unit: product.unit,
                  price: product.price,
                  stock_quantity: String(product.stock_quantity),
              }
            : EMPTY,
    );
    const [failure, setFailure] = useState(null);
    const [sending, setSending] = useState(false);

    const options = [...active];
    if (product && !active.some((item) => item.id === product.category_id)) {
        options.unshift({
            id: product.category_id,
            name_ar: product.category_name_ar,
            name_en: product.category_name_en,
            inactive: true,
        });
    }
    const errors = failure?.code === 'ValidationFailed' ? failure.errors : {};
    const otherFailure = failure && failure.code !== 'ValidationFailed' ? failure : null;
    const noCategories = categories?.status === 200 && options.length === 0;

    const change = (field) => (event) => {
        setValues({ ...values, [field]: event.target.value });
        setFailure(null);
    };

    const submit = async (event) => {
        event.preventDefault();
        setSending(true);
        setFailure(null);
        const body = { ...values, category_id: values.category_id === '' ? null : Number(values.category_id) };
        const result = product
            ? await request('PATCH', `${BASE}/${product.id}`, body, language)
            : await request('POST', BASE, body, language);
        setSending(false);
        if (result.status === 200 || result.status === 201) {
            onSaved(result);

            return;
        }
        setFailure(result);
    };

    const field = (name, label, input) => (
        <div className="space-y-2">
            <Label htmlFor={`product-${name}`}>{label}</Label>
            {input}
            {errors[name] && (
                <p id={`product-${name}-error`} className="text-caption text-danger">
                    {errors[name]}
                </p>
            )}
        </div>
    );
    const described = (name) => ({
        id: `product-${name}`,
        'aria-invalid': errors[name] ? true : undefined,
        'aria-describedby': errors[name] ? `product-${name}-error` : undefined,
        disabled: sending,
    });

    return (
        <form noValidate onSubmit={submit} className="flex min-h-full flex-col">
            <SheetHeader>
                <SheetTitle>{product ? t('products.edit_title') : t('products.add_title')}</SheetTitle>
                <SheetDescription>{product ? t('products.edit_lead') : t('products.add_lead')}</SheetDescription>
            </SheetHeader>

            <div className="space-y-5 px-6">
                {field(
                    'name',
                    t('products.name'),
                    <Input
                        {...described('name')}
                        dir="auto"
                        value={values.name}
                        maxLength={LIMITS.name}
                        onChange={change('name')}
                    />,
                )}
                {field(
                    'category_id',
                    t('products.category'),
                    <NativeSelect
                        {...described('category_id')}
                        value={values.category_id}
                        onChange={change('category_id')}
                        disabled={sending || categories === null}
                    >
                        <NativeSelectOption value="">
                            {categories === null ? t('status.loading') : t('products.choose_category')}
                        </NativeSelectOption>
                        {options.map((item) => (
                            <NativeSelectOption key={item.id} value={String(item.id)}>
                                {language === 'ar' ? item.name_ar : item.name_en}
                                {item.inactive ? ` (${t('products.category_inactive')})` : ''}
                            </NativeSelectOption>
                        ))}
                    </NativeSelect>,
                )}
                {noCategories && <Notice tone="info">{t('products.no_categories')}</Notice>}
                {field(
                    'unit',
                    t('products.unit'),
                    <>
                        <Input
                            {...described('unit')}
                            dir="auto"
                            list="product-units"
                            value={values.unit}
                            maxLength={LIMITS.unit}
                            onChange={change('unit')}
                        />
                        <datalist id="product-units">
                            {UNITS.map((unit) => (
                                <option key={unit} value={t(`products.units.${unit}`)} />
                            ))}
                        </datalist>
                    </>,
                )}
                <div className="grid gap-5 sm:grid-cols-2">
                    {field(
                        'price',
                        t('products.price'),
                        <Input
                            {...described('price')}
                            dir="ltr"
                            inputMode="decimal"
                            className="tabular-nums"
                            value={values.price}
                            onChange={change('price')}
                        />,
                    )}
                    {field(
                        'stock_quantity',
                        t('products.stock'),
                        <Input
                            {...described('stock_quantity')}
                            dir="ltr"
                            inputMode="numeric"
                            className="tabular-nums"
                            value={values.stock_quantity}
                            onChange={change('stock_quantity')}
                        />,
                    )}
                </div>
                {otherFailure && <FailureNotice outcome={otherFailure} />}
            </div>

            <div className="mt-auto flex flex-wrap gap-3 p-6">
                <Button type="submit" disabled={sending} aria-busy={sending}>
                    {sending ? t('status.sending') : product ? t('products.save') : t('products.add')}
                </Button>
            </div>
        </form>
    );
}
