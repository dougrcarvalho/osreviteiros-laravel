{{-- Topo do <head>: GTM (Google Ads, Conversion Linker e GA4) e Meta Pixel. Fora de /redefinir-senha, cuja URL leva token e e-mail. --}}
@if (config('reviteiros.rastreamento') && ! request()->routeIs('password.reset'))
<!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','GTM-NTKWMB77');</script>
<!-- End Google Tag Manager -->
<!-- Meta Pixel Pixel Revit 04 2026 -->
<script>
!function(f,b,e,v,n,t,s)
{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};
if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];
s.parentNode.insertBefore(t,s)}(window, document,'script',
'https://connect.facebook.net/en_US/fbevents.js');
// O PageView das trocas de rota é do script do rodapé; sem isto o pixel dispara um segundo sozinho
fbq.disablePushState = true;
fbq('init', '3438734486275449');
fbq('track', 'PageView');
</script>
<noscript><img height="1" width="1" style="display:none"
src="https://www.facebook.com/tr?id=3438734486275449&ev=PageView&noscript=1"
/></noscript>
<!-- Fim Meta Pixel -->
@endif
