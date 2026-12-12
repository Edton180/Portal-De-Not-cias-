@php($gate = (bool) setting('privacy.cookie_banner', true))
@if (setting('analytics.ga4'))
    <script {!! $gate ? 'type="text/plain" data-consent="analytics"' : 'async' !!} src="https://www.googletagmanager.com/gtag/js?id={{ setting('analytics.ga4') }}"></script>
    <script {!! $gate ? 'type="text/plain" data-consent="analytics"' : '' !!}>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config',@json(setting('analytics.ga4')));</script>
@endif
@if (setting('analytics.gtm'))
    <script {!! $gate ? 'type="text/plain" data-consent="analytics"' : '' !!}>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer',@json(setting('analytics.gtm')));</script>
@endif
@if (setting('analytics.meta_pixel'))
    <script {!! $gate ? 'type="text/plain" data-consent="analytics"' : '' !!}>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init',@json(setting('analytics.meta_pixel')));fbq('track','PageView');</script>
@endif
@if (setting('analytics.google_ads'))
    @unless (setting('analytics.ga4'))<script {!! $gate ? 'type="text/plain" data-consent="analytics"' : 'async' !!} src="https://www.googletagmanager.com/gtag/js?id={{ setting('analytics.google_ads') }}"></script>@endunless
    <script {!! $gate ? 'type="text/plain" data-consent="analytics"' : '' !!}>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config',@json(setting('analytics.google_ads')));</script>
@endif
