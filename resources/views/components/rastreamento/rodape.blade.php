{{-- Fim do <body>, nesta ordem: 1) UTMs, 2) PageView por rota + ViewContent, 3) AddToCart --}}
@if (config('reviteiros.rastreamento') && ! request()->routeIs('password.reset'))
<script>
// Guardar UTMs/fbclid e repassar aos links de saída
(function () {
  if (window._osrevUtmInit) return;
  window._osrevUtmInit = true;
  var chaves = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'fbclid', 'gclid'];
  var qs = new URLSearchParams(window.location.search);
  chaves.forEach(function (k) {
    try { if (qs.get(k)) sessionStorage.setItem('osrev_' + k, qs.get(k)); } catch (err) {}
  });
  function ler(k) {
    try { return sessionStorage.getItem('osrev_' + k); } catch (err) { return null; }
  }
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[href*="pay.hotmart.com"], a[href*="/cadastro"], a[href*="/plugin/download"]');
    if (!a) return;
    try {
      var url = new URL(a.href);
      chaves.forEach(function (k) {
        var v = ler(k);
        if (v && !url.searchParams.get(k)) url.searchParams.set(k, v);
      });
      if (url.hostname.indexOf('hotmart.com') !== -1) {
        var origem = [ler('utm_source'), ler('utm_campaign'), ler('utm_content')].filter(Boolean).join('|');
        var fbclid = ler('fbclid');
        if (origem && !url.searchParams.get('src')) url.searchParams.set('src', origem);
        if ((fbclid || origem) && !url.searchParams.get('sck')) url.searchParams.set('sck', fbclid || origem);
        if (fbclid && !url.searchParams.get('xcod')) url.searchParams.set('xcod', fbclid);
      }
      a.href = url.toString();
    } catch (err) {}
  }, true);
})();
</script>
<script>
// PageView por rota + ViewContent (planos, biblioteca e detalhe)
(function () {
  if (window._osrevEventosInit) return;
  window._osrevEventosInit = true;

  // Rota sem o prefixo de idioma (/en, /es, /fr), sem a paginação do infinite scroll
  // (/page/3/, que troca a URL durante a rolagem) e sem a barra final
  function rota() {
    return window.location.pathname.toLowerCase()
      .replace(/^\/(en|es|fr)(?=\/|$)/, '')
      .replace(/\/page\/\d+\/?$/, '')
      .replace(/\/+$/, '') || '/';
  }

  var ultimaRota = rota();
  var planosVisto = false;
  var tentativas = 0;
  var obs = null;
  var timer = null;

  function limparObs() {
    if (obs) { obs.disconnect(); obs = null; }
    if (timer) { clearTimeout(timer); timer = null; }
  }

  function observarPlanos() {
    if (rota() !== '/') return;
    var secao = document.getElementById('planos');
    if (!secao) {
      if (tentativas < 10) { tentativas++; timer = setTimeout(observarPlanos, 400); }
      return;
    }
    if ('IntersectionObserver' in window) {
      limparObs();
      obs = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
          if (en.isIntersecting && !planosVisto) {
            planosVisto = true;
            if (typeof fbq === 'function') fbq('track', 'ViewContent', {
              content_ids: ['plano-basic', 'plano-premium'],
              content_name: 'Planos Plugin Os Reviteiros',
              content_type: 'product_group',
              value: 19.97,
              currency: 'BRL'
            });
            limparObs();
          }
        });
      }, { threshold: 0.3 });
      obs.observe(secao);
    }
  }

  function marcarRota(inicial) {
    var path = rota();
    if (!inicial && path === ultimaRota) return;
    if (!inicial && typeof fbq === 'function') fbq('track', 'PageView');
    ultimaRota = path;
    planosVisto = false;
    tentativas = 0;
    limparObs();

    var detalhe = path.match(/^\/acessar-familias-revit-bim\/(.+)$/);
    if (detalhe) {
      if (typeof fbq === 'function') fbq('track', 'ViewContent', {
        content_ids: [detalhe[1]],
        content_type: 'product',
        content_category: 'familia-revit'
      });
      return;
    }
    if (path === '/acessar-familias-revit-bim') {
      if (typeof fbq === 'function') fbq('track', 'ViewContent', {
        content_ids: ['biblioteca-familias-revit'],
        content_name: 'Biblioteca de Famílias Revit',
        content_type: 'product_group',
        content_category: 'familias-revit',
        value: 19.97,
        currency: 'BRL'
      });
      return;
    }
    if (path === '/') observarPlanos();
  }

  marcarRota(true);
  ['pushState', 'replaceState'].forEach(function (metodo) {
    var original = history[metodo];
    history[metodo] = function () {
      var r = original.apply(this, arguments);
      setTimeout(function () { marcarRota(false); }, 100);
      return r;
    };
  });
  window.addEventListener('popstate', function () {
    setTimeout(function () { marcarRota(false); }, 100);
  });
  // Voltar para a home pelo cache do navegador não recarrega a página: rearma o ViewContent dos planos
  window.addEventListener('pageshow', function (e) {
    if (!e.persisted) return;
    planosVisto = false;
    tentativas = 0;
    limparObs();
    observarPlanos();
  });
})();
</script>
<script>
// Clique Assinar Basic/Premium -> AddToCart
(function () {
  if (window._osrevAssinarInit) return;
  window._osrevAssinarInit = true;
  document.addEventListener('click', function (e) {
    var a = e.target.closest(
      'a[href*="/cadastro?plano=basic"], a[href*="off=mymo4dqq"], a[href*="pay.hotmart.com/S53506832T"],' +
      'a[href*="/cadastro?plano=premium"], a[href*="off=nvuh3a8x"], a[href*="pay.hotmart.com/C81594672J"]'
    );
    if (!a) return;
    var href = a.href || '';
    var isBasic = href.indexOf('plano=basic') !== -1 || href.indexOf('off=mymo4dqq') !== -1 || href.indexOf('S53506832T') !== -1;
    var dados = isBasic
      ? { content_ids: ['plano-basic'], content_name: 'Plugin Os Reviteiros Basic', content_type: 'product', value: 19.97, currency: 'BRL', num_items: 1 }
      : { content_ids: ['plano-premium'], content_name: 'Plugin Os Reviteiros Premium', content_type: 'product', value: 59.97, currency: 'BRL', num_items: 1 };
    if (typeof fbq === 'function') fbq('track', 'AddToCart', dados);
    var novaAba = a.target === '_blank' || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button !== 0;
    if (!novaAba && href) {
      e.preventDefault();
      setTimeout(function () { window.location.href = a.href; }, 200);
    }
  }, true);
})();
</script>
@endif
