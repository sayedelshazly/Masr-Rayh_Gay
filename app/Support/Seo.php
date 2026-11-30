<?php

namespace App\Support;

use App\Models\Destination;
use App\Models\Tour;

/**
 * Search-visibility payloads: each public page passes an `seo`
 * prop (description, image, JSON-LD) that the root Blade template
 * prints into the initial HTML — so crawlers see real structured
 * data without waiting for the app to render.
 */
class Seo
{
    public const BRAND = 'Masr Rayh Gay — مصر رايح جاي';

    /** Social-share picture used when a page has none of its own (1200x630). */
    public static function defaultImage(): string
    {
        return url('/images/og/og-home.jpg');
    }

    /** Short text for search results: Arabic first, English after it, cut at a word. */
    public static function snippet(?string $ar, ?string $en, int $max = 158): ?string
    {
        $text = trim(implode(' | ', array_filter([trim((string) $ar), trim((string) $en)])));

        return $text === '' ? null : \Illuminate\Support\Str::limit($text, $max, '…', preserveWords: true);
    }

    /** The seo prop for a plain page. `noindex` keeps private pages out of search. */
    public static function page(string $title, ?string $description = null, ?string $image = null, bool $noindex = false): array
    {
        return [
            'title' => $title.' | '.self::BRAND,
            'description' => $description,
            'image' => $image,
            'noindex' => $noindex,
        ];
    }

    public static function agency(): array
    {
        return [
            '@type' => 'TravelAgency',
            'name' => 'Masr Rayh Gay — مصر رايح جاي',
            'url' => url('/'),
            'logo' => url('/favicon.svg'),
            'image' => url('/images/destinations/cairo-giza.jpg'),
            'telephone' => '+20 109 968 7091',
            'email' => 'selshazly724@gmail.com',
            'priceRange' => 'EGP',
            'address' => ['@type' => 'PostalAddress', 'addressCountry' => 'EG'],
        ];
    }

    public static function website(): array
    {
        return [
            '@type' => 'WebSite',
            'name' => 'Masr Rayh Gay — مصر رايح جاي',
            'url' => url('/'),
            'inLanguage' => ['ar', 'en'],
        ];
    }

    public static function breadcrumbs(array $items): array
    {
        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($items)
                ->values()
                ->map(fn (array $item, int $index) => [
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => $item[0],
                    'item' => $item[1],
                ])
                ->all(),
        ];
    }

    /**
     * The seo prop for a tour page. The aggregate rating is only
     * advertised once the tour has real, approved traveller
     * reviews — never with editorial numbers.
     */
    public static function forTour(Tour $tour, bool $hasRealReviews): array
    {
        $trip = [
            '@type' => 'TouristTrip',
            'name' => $tour->title_ar,
            'alternateName' => $tour->title_en,
            'description' => $tour->summary_ar,
            'image' => $tour->image ? url($tour->image) : null,
            'touristType' => 'Travellers',
            'offers' => [
                '@type' => 'Offer',
                'url' => route('tours.show', $tour),
                'price' => (float) $tour->price,
                'priceCurrency' => 'EGP',
                'availability' => 'https://schema.org/InStock',
            ],
        ];

        if ($hasRealReviews) {
            $trip['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => (float) $tour->rating,
                'reviewCount' => (int) $tour->reviews_count,
            ];
        }

        return [
            'title' => "{$tour->title_ar} - {$tour->title_en} | ".self::BRAND,
            'description' => self::snippet($tour->summary_ar, $tour->summary_en),
            'image' => $tour->image ? url($tour->image) : self::defaultImage(),
            'jsonLd' => [
                '@context' => 'https://schema.org',
                '@graph' => [
                    $trip,
                    self::breadcrumbs([
                        ['الرئيسية', url('/')],
                        ['الرحلات', route('tours.index')],
                        [$tour->title_ar, route('tours.show', $tour)],
                    ]),
                ],
            ],
        ];
    }

    public static function forDestination(Destination $destination): array
    {
        return [
            'title' => "{$destination->name_ar} - {$destination->name_en} | ".self::BRAND,
            'description' => self::snippet($destination->tagline_ar ?? $destination->description_ar, $destination->tagline_en ?? $destination->description_en),
            'image' => $destination->image ? url($destination->image) : self::defaultImage(),
            'jsonLd' => [
                '@context' => 'https://schema.org',
                '@graph' => [
                    [
                        '@type' => 'TouristDestination',
                        'name' => $destination->name_ar,
                        'alternateName' => $destination->name_en,
                        'description' => $destination->description_ar,
                        'image' => $destination->image ? url($destination->image) : null,
                    ],
                    self::breadcrumbs([
                        ['الرئيسية', url('/')],
                        ['الوجهات', route('destinations.index')],
                        [$destination->name_ar, route('destinations.show', $destination)],
                    ]),
                ],
            ],
        ];
    }

    public static function forHome(): array
    {
        return [
            'title' => 'مصر رايح جاي - رحلات في مصر بمرشدين خبراء | Masr Rayh Gay',
            'image' => self::defaultImage(),
            'jsonLd' => [
                '@context' => 'https://schema.org',
                '@graph' => [self::agency(), self::website()],
            ],
        ];
    }
}
