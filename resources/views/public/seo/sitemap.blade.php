{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"
        xmlns:xhtml="http://www.w3.org/1999/xhtml"
        xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
@foreach($urls as $u)
    <url>
        <loc>{{ $u['loc'] }}</loc>
        <xhtml:link rel="alternate" hreflang="ar" href="{{ $u['ar'] }}" />
        <xhtml:link rel="alternate" hreflang="en" href="{{ $u['en'] }}" />
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ $u['ar'] }}" />
        <lastmod>{{ $u['lastmod'] }}</lastmod>
        @if(!empty($u['changefreq']))
        <changefreq>{{ $u['changefreq'] }}</changefreq>
        @endif
        <priority>{{ $u['priority'] }}</priority>
        @if(!empty($u['image']['loc']))
        <image:image>
            <image:loc>{{ $u['image']['loc'] }}</image:loc>
            @if(!empty($u['image']['title']))
            <image:title>{{ $u['image']['title'] }}</image:title>
            @endif
        </image:image>
        @endif
    </url>
@endforeach
</urlset>
