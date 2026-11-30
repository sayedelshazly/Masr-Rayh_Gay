import { useEffect, useRef, useState } from 'react';
import { Head, router } from '@inertiajs/react';
import AppLayout from '../../Layouts/AppLayout';
import Reveal from '../../Components/Reveal';
import TourCard from '../../Components/TourCard';
import { useLocale } from '../../i18n/LocaleContext';
import { formatPrice, localized } from '../../lib/format';
import Select from '../../Components/Select';

const MAX_PRICE_OPTIONS = ['', 1500, 2000, 4000, 7000, 15000];

const DURATION_OPTIONS = [
    ['', 'tours.durationAny'],
    ['day', 'tours.durationDay'],
    ['2-3', 'tours.duration23'],
    ['4+', 'tours.duration4'],
];

const SORT_OPTIONS = ['featured', 'price_asc', 'price_desc', 'rating', 'duration'];

const SORT_LABEL_KEYS = {
    featured: 'tours.sortFeatured',
    price_asc: 'tours.sortPriceAsc',
    price_desc: 'tours.sortPriceDesc',
    rating: 'tours.sortRating',
    duration: 'tours.sortDuration',
};

const inputClass =
    'w-full rounded-md border border-sand-100/20 bg-white/5 px-4 py-2.5 text-sm font-medium text-sand-100 outline-none transition-colors placeholder:text-sand-100/35 focus:border-gold-500';

export default function ToursIndex({ tours, pagination, destinations, types, filters }) {
    const { t, locale } = useLocale();
    const [search, setSearch] = useState(filters.search ?? '');
    const firstRender = useRef(true);

    const apply = (next) => {
        router.get('/tours', next, { preserveState: true, preserveScroll: true, replace: true });
    };

    // Debounced search: re-query the server 400ms after typing stops.
    useEffect(() => {
        if (firstRender.current) {
            firstRender.current = false;
            return;
        }

        const handle = setTimeout(() => {
            apply({ ...filters, search, page: undefined });
        }, 400);

        return () => clearTimeout(handle);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [search]);

    const hasFilters = filters.search || filters.destination || filters.type || filters.max_price || filters.duration;

    return (
        <AppLayout>
            <Head title={t('tours.metaTitle')} />

            <Reveal>
                <section>
                    <div className="mx-auto max-w-7xl px-4 pb-10 pt-12 text-center sm:px-6">
                        <p className="font-display text-sm font-bold tracking-wide text-gold-300">{t('tours.kicker')}</p>
                        <h1 className="font-display mx-auto mt-2 max-w-3xl text-4xl font-extrabold leading-snug text-sand-100 sm:text-5xl">
                            {t('tours.title')}
                        </h1>
                        <p className="mx-auto mt-4 max-w-2xl leading-loose text-sand-100/70">{t('tours.subtitle')}</p>
                    </div>
                </section>
            </Reveal>

            <Reveal>
            <section className="mx-auto max-w-7xl px-4 pb-16 sm:px-6">
                {/* Filters — every change re-queries the server (Inertia, state preserved) */}
                <div className="relative z-30 grid gap-3 rounded-lg bg-nile-950/70 p-4 shadow-lg shadow-black/25 ring-1 ring-white/10 backdrop-blur sm:grid-cols-2 lg:grid-cols-6">
                    <input
                        type="search"
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        placeholder={t('tours.searchPlaceholder')}
                        className={inputClass}
                        aria-label={t('tours.searchPlaceholder')}
                    />
                    <Select
                        value={filters.destination ?? ''}
                        onChange={(event) => apply({ ...filters, destination: event.target.value, page: undefined })}
                        className={inputClass}
                        aria-label={t('tours.allDestinations')}
                    >
                        <option value="">{t('tours.allDestinations')}</option>
                        {destinations.map((destination) => (
                            <option key={destination.slug} value={destination.slug}>
                                {localized(destination, 'name', locale)}
                            </option>
                        ))}
                    </Select>
                    <Select
                        value={filters.type ?? ''}
                        onChange={(event) => apply({ ...filters, type: event.target.value, page: undefined })}
                        className={inputClass}
                        aria-label={t('tours.allTypes')}
                    >
                        <option value="">{t('tours.allTypes')}</option>
                        {types.map((type) => (
                            <option key={type} value={type}>
                                {t(`tours.types.${type}`)}
                            </option>
                        ))}
                    </Select>
                    <Select
                        value={filters.max_price ?? ''}
                        onChange={(event) => apply({ ...filters, max_price: event.target.value, page: undefined })}
                        className={inputClass}
                        aria-label={t('tours.maxPrice')}
                    >
                        {MAX_PRICE_OPTIONS.map((value) => (
                            <option key={value || 'any'} value={value}>
                                {value === ''
                                    ? `${t('tours.maxPrice')}: ${t('tours.maxPriceAny')}`
                                    : `${t('tours.maxPrice')}: ${formatPrice(value, locale)} ${t('common.currency')}`}
                            </option>
                        ))}
                    </Select>
                    <Select
                        value={filters.duration ?? ''}
                        onChange={(event) => apply({ ...filters, duration: event.target.value, page: undefined })}
                        className={inputClass}
                        aria-label={t('tours.duration')}
                    >
                        {DURATION_OPTIONS.map(([value, key]) => (
                            <option key={value || 'any'} value={value}>
                                {value === '' ? `${t('tours.duration')}: ${t(key)}` : t(key)}
                            </option>
                        ))}
                    </Select>
                    <Select
                        value={filters.sort ?? 'featured'}
                        onChange={(event) => apply({ ...filters, sort: event.target.value, page: undefined })}
                        className={inputClass}
                        aria-label={t('tours.sortFeatured')}
                    >
                        {SORT_OPTIONS.map((option) => (
                            <option key={option} value={option}>
                                {t(SORT_LABEL_KEYS[option])}
                            </option>
                        ))}
                    </Select>
                </div>

                <div className="mt-6 flex flex-wrap items-center justify-between gap-3">
                    <p className="text-sm font-medium text-sand-100/55">
                        <span className="font-display text-lg font-bold text-gold-300">{pagination?.total ?? tours.length}</span>{' '}
                        {t('tours.results')}
                    </p>
                    {hasFilters && (
                        <button
                            type="button"
                            onClick={() => {
                                setSearch('');
                                apply({ search: '', destination: '', type: '', max_price: '', duration: '', sort: filters.sort });
                            }}
                            className="text-sm font-semibold text-gold-300 transition-colors hover:text-gold-500"
                        >
                            {t('tours.resetFilters')}
                        </button>
                    )}
                </div>

                {tours.length > 0 ? (
                    <div className="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        {tours.map((tour) => (
                            <TourCard key={tour.id} tour={tour} />
                        ))}
                    </div>
                ) : (
                    <div className="mt-6 rounded-lg bg-nile-950/70 p-12 text-center shadow-lg shadow-black/25 ring-1 ring-white/10 backdrop-blur">
                        <p aria-hidden="true" className="font-glyph text-5xl text-gold-500/60">𓂀</p>
                        <h2 className="font-display mt-4 text-2xl font-bold text-sand-100">
                            {t('tours.noResultsTitle')}
                        </h2>
                        <p className="mx-auto mt-2 max-w-md text-sand-100/55">{t('tours.noResultsText')}</p>
                    </div>
                )}

                {pagination && pagination.last_page > 1 && (
                    <nav aria-label="pagination" className="mt-10 flex flex-wrap items-center justify-center gap-2">
                        {Array.from({ length: pagination.last_page }, (_, index) => index + 1).map((page) => (
                            <button
                                key={page}
                                type="button"
                                aria-current={page === pagination.current_page ? 'page' : undefined}
                                onClick={() => router.get('/tours', { ...filters, page: page > 1 ? page : undefined }, { preserveState: true, replace: true })}
                                className={`h-10 min-w-10 rounded-md px-3 text-sm font-bold ring-1 transition-colors ${page === pagination.current_page ? 'bg-gold-500 text-nile-950 ring-gold-500' : 'text-sand-100 ring-white/20 hover:ring-gold-500'}`}
                            >
                                {page}
                            </button>
                        ))}
                    </nav>
                )}

            </section>
            </Reveal>
        </AppLayout>
    );
}
