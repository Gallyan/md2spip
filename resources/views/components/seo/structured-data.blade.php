@php
    $locale = \App\Support\LocaleUrls::locale();
    $currentUrl = \App\Support\LocaleUrls::current();
    $isGuide = request()->routeIs('guide', 'en.guide');
    $home = url('/');
    $jsonFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR;
    $json = fn (mixed $value): string => json_encode($value, $jsonFlags);
    $social = collect(config('legal.social'))->filter()->values();
@endphp
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@graph": [
        {
            "@@type": "WebSite",
            "@@id": {!! $json("{$home}/#website") !!},
            "name": {!! $json(config('app.name')) !!},
            "alternateName": "markdown2spip",
            "url": {!! $json($home) !!},
            "description": {!! $json(__('messages.meta.description_short')) !!},
            "inLanguage": ["fr", "en"],
            "publisher": { "@@id": {!! $json("{$home}/#person") !!} }
        },
        {
            "@@type": "Person",
            "@@id": {!! $json("{$home}/#person") !!},
            "name": {!! $json(config('legal.editor_name')) !!},
            "url": {!! $json(config('legal.social.website') ?? 'https://www.orsal.fr') !!},
            "jobTitle": {!! $json(__('messages.seo.person.job_title')) !!},
            "knowsAbout": {!! $json(__('messages.seo.person.knows_about')) !!}@if ($social->isNotEmpty()),
            "sameAs": {!! $json($social) !!}@endif

        },
        @if ($isGuide)
        {
            "@@type": "FAQPage",
            "@@id": {!! $json("{$currentUrl}#faq") !!},
            "inLanguage": {!! $json($locale) !!},
            "mainEntity": {!! $json(collect((array) __('messages.seo.faqs'))->map(fn (array $faq): array => [
                '@type' => 'Question',
                'name' => $faq['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['a']],
            ])->values()) !!}
        }
        @else
        {
            "@@type": ["WebApplication", "SoftwareApplication"],
            "@@id": {!! $json("{$home}/#application") !!},
            "name": {!! $json(config('app.name')) !!},
            "alternateName": "markdown2spip",
            "description": {!! $json(__('messages.seo.app_description')) !!},
            "url": {!! $json($currentUrl) !!},
            "applicationCategory": "UtilitiesApplication",
            "applicationSubCategory": "Text conversion tool",
            "operatingSystem": "Any",
            "browserRequirements": "Requires JavaScript",
            "inLanguage": {!! $json($locale) !!},
            "image": {!! $json(asset('og-image.png')) !!},
            "screenshot": {
                "@@type": "ImageObject",
                "url": {!! $json(asset('og-image.png')) !!},
                "width": 1320,
                "height": 755,
                "caption": {!! $json(__('messages.meta.image_alt')) !!}
            },
            "keywords": {!! $json(__('messages.seo.app_keywords')) !!},
            "dateCreated": "2026-01-01",
            "datePublished": "2026-01-15",
            "isAccessibleForFree": true,
            "license": "https://www.gnu.org/licenses/agpl-3.0",
            "isBasedOn": {
                "@@type": "SoftwareSourceCode",
                "codeRepository": "https://github.com/Gallyan/md2spip",
                "programmingLanguage": ["PHP", "JavaScript"],
                "license": "https://www.gnu.org/licenses/agpl-3.0"
            },
            "offers": {
                "@@type": "Offer",
                "price": "0",
                "priceCurrency": "EUR"
            },
            "featureList": {!! $json((array) __('messages.seo.features')) !!},
            "potentialAction": {
                "@@type": "CreateAction",
                "target": {
                    "@@type": "EntryPoint",
                    "urlTemplate": {!! $json($home) !!},
                    "actionPlatform": [
                        "http://schema.org/DesktopWebPlatform",
                        "http://schema.org/MobileWebPlatform"
                    ]
                }
            },
            "author": { "@@id": {!! $json("{$home}/#person") !!} },
            "creator": { "@@id": {!! $json("{$home}/#person") !!} },
            "publisher": { "@@id": {!! $json("{$home}/#person") !!} }
        }
        @endif
    ]
}
</script>
