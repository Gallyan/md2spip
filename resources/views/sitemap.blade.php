{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
{!! '<?xml-stylesheet type="text/xsl" href="/sitemap.xsl"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach ($pages as $page)
@foreach (['fr', 'en'] as $locale)
  <url>
    <loc>{{ $page[$locale] }}</loc>
    <lastmod>{{ $lastmod }}</lastmod>
    <changefreq>{{ $page['changefreq'] }}</changefreq>
    <priority>{{ $page['priority'][$locale] }}</priority>
    <xhtml:link rel="alternate" hreflang="fr" href="{{ $page['fr'] }}"/>
    <xhtml:link rel="alternate" hreflang="en" href="{{ $page['en'] }}"/>
    <xhtml:link rel="alternate" hreflang="x-default" href="{{ $page['fr'] }}"/>
  </url>
@endforeach
@endforeach
</urlset>
