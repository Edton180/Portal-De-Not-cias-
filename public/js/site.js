/*
 * Portal de Notícias - comportamento do site público (sem bibliotecas)
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var store = {
    get: function (k) { try { return localStorage.getItem(k); } catch (e) { return null; } },
    set: function (k, v) { try { localStorage.setItem(k, v); } catch (e) {} }
  };

  // Menu do celular e submenus
  var toggle = $('[data-menu-toggle]');
  var menu = $('[data-menu]');
  if (toggle && menu) {
    toggle.addEventListener('click', function () {
      var open = menu.classList.toggle('open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }
  $$('[data-sub-toggle]').forEach(function (b) {
    b.addEventListener('click', function (e) { e.preventDefault(); b.parentNode.classList.toggle('open'); });
  });

  // Lupa do topo: abre e fecha o campo de busca (Esc fecha)
  var lupa = $('[data-search-toggle]');
  var painelBusca = $('[data-search-panel]');
  if (lupa && painelBusca) {
    var abrirBusca = function (abrir) {
      painelBusca.hidden = !abrir;
      lupa.setAttribute('aria-expanded', abrir ? 'true' : 'false');
      if (abrir) { var campo = $('input', painelBusca); if (campo) { campo.focus(); campo.select(); } }
    };
    lupa.addEventListener('click', function (e) {
      var campoTopo = $('.hsearch-input');
      // computador/tablet: o campo está visível; sem texto, a lupa só leva o cursor para ele
      if (campoTopo && campoTopo.offsetParent !== null) {
        if (!campoTopo.value.trim()) { e.preventDefault(); campoTopo.focus(); }
        return;
      }
      // celular: a lupa abre o campo de busca em tela cheia
      e.preventDefault();
      abrirBusca(painelBusca.hidden);
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !painelBusca.hidden) { abrirBusca(false); lupa.focus(); } });
  }

  // Faixa "Urgente": passa uma manchete por vez
  $$('[data-ticker]').forEach(function (t) {
    var items = $$('a', t);
    if (items.length < 2) return;
    var i = 0;
    setInterval(function () {
      items[i].classList.remove('on');
      i = (i + 1) % items.length;
      items[i].classList.add('on');
    }, 5000);
  });

  // Carrossel de notícias e vídeos (setas)
  $$('[data-carousel]').forEach(function (c) {
    var track = $('[data-car-track]', c);
    var step = function () { return track.clientWidth * 0.8; };
    var prev = $('[data-car-prev]', c), next = $('[data-car-next]', c);
    if (prev) prev.addEventListener('click', function () { track.scrollBy({ left: -step(), behavior: 'smooth' }); });
    if (next) next.addEventListener('click', function () { track.scrollBy({ left: step(), behavior: 'smooth' }); });
  });

  // Carrossel de anúncios: passa sozinho, sem limite de banners
  $$('[data-ad-carousel]').forEach(function (c) {
    var slides = $$('.ad-slide', c);
    var dots = $$('.ad-dots button', c);
    if (slides.length < 2) return;
    var i = 0, timer = null, wait = (parseInt(c.getAttribute('data-interval'), 10) || 6) * 1000;
    c.setAttribute('data-ready', '1');
    var show = function (n) {
      slides[i].classList.remove('on'); if (dots[i]) dots[i].classList.remove('on');
      i = (n + slides.length) % slides.length;
      slides[i].classList.add('on'); if (dots[i]) dots[i].classList.add('on');
    };
    var start = function () { stop(); timer = setInterval(function () { show(i + 1); }, wait); };
    var stop = function () { if (timer) clearInterval(timer); };
    slides[0].classList.add('on');
    dots.forEach(function (d, n) { d.addEventListener('click', function () { show(n); start(); }); });
    c.addEventListener('mouseenter', stop);
    c.addEventListener('mouseleave', start);
    start();
  });

  // Faixa fixa do celular com botão de fechar
  var sticky = $('[data-mobile-sticky]');
  if (sticky && $('.ad', sticky)) {
    var close = document.createElement('button');
    close.type = 'button';
    close.className = 'mobile-sticky-close';
    close.setAttribute('aria-label', 'Fechar anúncio');
    close.textContent = '×';
    close.addEventListener('click', function () { sticky.classList.add('closed'); });
    sticky.appendChild(close);
  }

  // Janela de anúncio: no máximo uma vez a cada X horas por leitor
  var popup = $('[data-ad-popup]');
  if (popup) {
    var hours = parseInt(popup.getAttribute('data-hours'), 10) || 12;
    var last = parseInt(store.get('ad_popup_at') || '0', 10);
    if (Date.now() - last > hours * 3600 * 1000) {
      setTimeout(function () { popup.hidden = false; store.set('ad_popup_at', String(Date.now())); }, 2500);
    }
    var hide = function () { popup.hidden = true; };
    $('[data-ad-popup-close]', popup).addEventListener('click', hide);
    popup.addEventListener('click', function (e) { if (e.target === popup) hide(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') hide(); });
  }

  // Consentimento de cookies (LGPD): só depois do "Aceitar" rodam análise e anúncios marcados
  var activate = function (kind) {
    $$('script[type="text/plain"][data-consent="' + kind + '"]').forEach(function (old) {
      var s = document.createElement('script');
      Array.prototype.slice.call(old.attributes).forEach(function (a) {
        if (a.name !== 'type' && a.name !== 'data-consent') s.setAttribute(a.name, a.value);
      });
      if (!old.src) s.text = old.text;
      old.parentNode.replaceChild(s, old);
    });
  };
  var bar = $('[data-cookie-bar]');
  var choice = store.get('cookie_consent');
  // o consentimento vence depois do prazo definido no painel (Privacidade)
  var days = bar ? parseInt(bar.getAttribute('data-days'), 10) || 180 : 180;
  var at = parseInt(store.get('cookie_consent_at') || '0', 10);
  if (choice && at && Date.now() - at > days * 86400000) choice = null;
  if (choice === 'all') { activate('analytics'); activate('ads'); }
  if (!bar) { activate('analytics'); activate('ads'); }
  if (bar && !choice) bar.hidden = false;
  $$('[data-cookie]').forEach(function (b) {
    b.addEventListener('click', function () {
      var v = b.getAttribute('data-cookie');
      store.set('cookie_consent', v);
      store.set('cookie_consent_at', String(Date.now()));
      bar.hidden = true;
      if (v === 'all') { activate('analytics'); activate('ads'); }
    });
  });
  $$('[data-cookie-settings]').forEach(function (a) {
    a.addEventListener('click', function (e) { e.preventDefault(); if (bar) bar.hidden = false; });
  });

  // Compartilhar: copiar link e compartilhamento nativo do celular
  $$('[data-share]').forEach(function (box) {
    var ok = $('[data-copy-ok]', box);
    var copyBtn = $('[data-copy]', box);
    if (copyBtn) {
      copyBtn.addEventListener('click', function () {
        var link = copyBtn.getAttribute('data-copy');
        var done = function () { if (ok) { ok.hidden = false; setTimeout(function () { ok.hidden = true; }, 2500); } };
        if (navigator.clipboard && window.isSecureContext) {
          navigator.clipboard.writeText(link).then(done, function () { window.prompt('Copie o link:', link); });
        } else {
          var t = document.createElement('textarea');
          t.value = link; t.style.position = 'fixed'; t.style.opacity = '0';
          document.body.appendChild(t); t.select();
          try { document.execCommand('copy'); done(); } catch (e) { window.prompt('Copie o link:', link); }
          document.body.removeChild(t);
        }
      });
    }
    var nat = $('[data-native-share]', box);
    if (nat && navigator.share) {
      nat.hidden = false;
      nat.addEventListener('click', function () {
        navigator.share({ title: box.getAttribute('data-title'), url: box.getAttribute('data-url') }).catch(function () {});
      });
    }
  });

  // Responder comentário
  var replyField = $('[data-reply-to]');
  var note = $('[data-reply-note]');
  $$('[data-reply]').forEach(function (b) {
    b.addEventListener('click', function () {
      replyField.value = b.getAttribute('data-reply');
      $('strong', note).textContent = b.getAttribute('data-reply-name');
      note.hidden = false;
      $('.comment-form textarea').focus();
    });
  });
  var cancel = $('[data-reply-cancel]');
  if (cancel) cancel.addEventListener('click', function () { replyField.value = ''; note.hidden = true; });

  // Cobertura ao vivo: busca novas atualizações a cada 30 segundos
  var live = $('[data-live]');
  if (live && window.fetch) {
    var list = $('[data-live-list]', live);
    var poll = function () {
      fetch(live.getAttribute('data-endpoint') + '?depois=' + live.getAttribute('data-last'), { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (data) {
          if (!data || !data.html) return;
          var empty = $('[data-live-empty]', list); if (empty) empty.remove();
          var tmp = document.createElement('div'); tmp.innerHTML = data.html;
          $$('.live-item', tmp).reverse().forEach(function (el) { el.classList.add('is-new'); list.insertBefore(el, list.firstChild); });
          live.setAttribute('data-last', data.last);
        }).catch(function () {});
    };
    setInterval(poll, 30000);
  }

  // Barra de progresso de leitura na matéria
  var article = $('[data-reading-progress]');
  if (article) {
    var bar2 = document.createElement('div');
    bar2.className = 'reading-progress';
    document.body.appendChild(bar2);
    var upd = function () {
      var r = article.getBoundingClientRect();
      var total = article.offsetHeight - window.innerHeight;
      var p = total > 0 ? Math.min(100, Math.max(0, (-r.top / total) * 100)) : 0;
      bar2.style.width = p + '%';
    };
    window.addEventListener('scroll', upd, { passive: true });
    upd();
  }
  // Rádio online: um único áudio por página; todos os players (barra, flutuante, bloco) ficam sincronizados.
  var radios = $$('[data-radio]');
  if (radios.length) {
    var audio = null;
    var KEY = 'portal-radio';
    var setState = function (state, msg) {
      radios.forEach(function (r) {
        r.setAttribute('data-state', state);
        var st = $('[data-radio-status]', r); if (st) st.textContent = msg || '';
        var b = $('[data-radio-toggle]', r); if (b) b.setAttribute('aria-pressed', state === 'playing' ? 'true' : 'false');
      });
      document.documentElement.classList.toggle('radio-on', state === 'playing');
    };
    var auto = radios[0].getAttribute('data-mode') === 'autodj';
    // programa ao vivo do YouTube: toca só o áudio, com o vídeo escondido (o volume é o do aparelho)
    var yt = radios[0].getAttribute('data-live-yt'), ytFrame = null;
    var stopYt = function () { if (ytFrame && ytFrame.parentNode) ytFrame.parentNode.removeChild(ytFrame); ytFrame = null; };
    var playYt = function () {
      stopYt();
      ytFrame = document.createElement('iframe');
      ytFrame.src = yt;
      ytFrame.title = 'Áudio ao vivo';
      ytFrame.setAttribute('allow', 'autoplay; encrypted-media');
      ytFrame.style.cssText = 'position:fixed;left:0;bottom:0;width:2px;height:2px;border:0;opacity:.01;pointer-events:none';
      document.body.appendChild(ytFrame);
      setState('playing', '');
    };
    var nowUrl = radios[0].getAttribute('data-now-url');
    var curTrack = null;
    var bind = function (a) {
      a.addEventListener('playing', function () { setState('playing', ''); });
      a.addEventListener('waiting', function () { setState('loading', 'Carregando...'); });
      a.addEventListener('pause', function () { if (a === audio && !(auto && a.ended)) setState('idle', ''); });
      a.addEventListener('error', function () { if (a !== audio) return; setState('error', 'Não foi possível tocar agora. Toque para tentar de novo.'); try { sessionStorage.removeItem(KEY); } catch (e) {} });
      if (auto) a.addEventListener('ended', function () { if (a === audio) syncAuto(); });
    };
    var make = function () {
      if (audio) return audio;
      audio = new Audio();
      audio.preload = 'none';
      if (!auto) audio.src = radios[0].getAttribute('data-stream');
      bind(audio);
      return audio;
    };
    // Rádio própria (AutoDJ): pergunta ao portal qual faixa está no ar e em que segundo, e toca daquele ponto
    var startTrack = function (t) {
      var a = make();
      curTrack = t.id;
      var go = function () { try { if (t.offset > 0 && isFinite(a.duration) && t.offset < a.duration - 1) a.currentTime = t.offset; } catch (e) {} };
      a.addEventListener('loadedmetadata', go, { once: true });
      a.src = t.url;
      var p = a.play();
      if (p && p.catch) p.catch(function (e) {
        if (e && e.name === 'NotAllowedError') setState('idle', 'Toque em ouvir para começar.');
        else setState('error', 'Não foi possível tocar agora. Toque para tentar de novo.');
      });
    };
    var syncAuto = function () {
      if (!window.fetch) return;
      fetch(nowUrl, { credentials: 'same-origin', cache: 'no-store' }).then(function (r) { return r.ok ? r.json() : null; }).then(function (d) {
        if (d) applyNow(d);
        if (d && d.track) startTrack(d.track); else setState('error', 'A rádio está sem músicas no momento.');
      }).catch(function () { setState('error', 'Sem conexão. Toque para tentar de novo.'); });
    };
    var play = function () {
      setState('loading', 'Carregando...');
      try { sessionStorage.setItem(KEY, '1'); } catch (e) {}
      if (yt) { playYt(); return; }
      if (auto) { make(); syncAuto(); return; }
      var a = make();
      var p = a.play();
      if (p && p.catch) p.catch(function (e) {
        if (e && e.name === 'NotAllowedError') setState('idle', 'Toque em ouvir para começar.');
        else setState('error', 'Não foi possível tocar agora. Toque para tentar de novo.');
      });
      try { sessionStorage.setItem(KEY, '1'); } catch (e) {}
    };
    var stop = function () {
      if (yt) { stopYt(); try { sessionStorage.removeItem(KEY); } catch (e) {} setState('idle', ''); return; }
      if (!audio) return;
      audio.pause();
      // para de baixar o áudio ao vivo, para não gastar internet à toa
      audio.removeAttribute('src'); audio.load(); audio = null; curTrack = null;
      try { sessionStorage.removeItem(KEY); } catch (e) {}
      setState('idle', '');
    };
    radios.forEach(function (r) {
      var btn = $('[data-radio-toggle]', r);
      if (btn) btn.addEventListener('click', function () {
        if (yt ? ytFrame : (audio && !audio.paused)) stop();
        else { if (audio) { audio.removeAttribute('src'); audio = null; } play(); }
      });
      var vol = $('[data-radio-vol]', r);
      if (vol) vol.addEventListener('input', function () { if (!yt) make().volume = parseFloat(vol.value); radios.forEach(function (o) { var v = $('[data-radio-vol]', o); if (v && v !== vol) v.value = vol.value; }); });
      var fab = $('[data-radio-fab]', r), panel = $('[data-radio-panel]', r);
      if (fab && panel) fab.addEventListener('click', function () {
        var open = panel.hidden; panel.hidden = !open; fab.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
      var pop = $('[data-radio-popup]', r);
      if (pop) pop.addEventListener('click', function (e) {
        e.preventDefault();
        var w = window.open(pop.href, 'portal-radio', 'width=420,height=260,menubar=no,toolbar=no,location=no,status=no');
        if (w) { stop(); w.focus(); } else { window.location.href = pop.href; }
      });
    });
    // "Tocando agora": consulta o portal a cada 20 s (só com a aba aberta) e atualiza todos os players
    var applyNow = function (d) {
      if (!d) return;
      var song = d.song ? ((d.song.artist ? d.song.artist + ' — ' : '') + d.song.title) : (d.program || '');
      radios.forEach(function (r) {
        var n = $('[data-radio-now]', r); if (n && song) n.textContent = song;
        var p = $('[data-radio-program]', r);
        if (p) { p.textContent = ''; if (d.program) { p.appendChild(document.createTextNode('No ar: ')); var b = document.createElement('b'); b.textContent = d.program; p.appendChild(b); if (d.host) p.appendChild(document.createTextNode(' com ' + d.host)); } }
        var nx = $('[data-radio-next]', r); if (nx) nx.textContent = d.next ? 'A seguir: ' + d.next.name + ' · ' + d.next.when : '';
        var art = $('[data-radio-art]', r);
        if (art) {
          var fb = art.getAttribute('data-fallback');
          var src = d.song && d.song.art ? d.song.art : fb;
          if (src) { art.src = src; art.hidden = false; } else { art.hidden = true; }
        }
      });
      if ('mediaSession' in navigator && window.MediaMetadata) {
        var first = radios[0], logo = first.getAttribute('data-logo');
        var art2 = d.song && d.song.art ? d.song.art : logo;
        navigator.mediaSession.metadata = new window.MediaMetadata({
          title: d.song ? d.song.title : (d.program || first.getAttribute('data-name')),
          artist: d.song && d.song.artist ? d.song.artist : first.getAttribute('data-name'),
          album: first.getAttribute('data-name'),
          artwork: art2 ? [{ src: art2 }] : []
        });
      }
    };
    var pollNow = function () {
      if (!nowUrl || document.hidden || !window.fetch) return;
      fetch(nowUrl, { credentials: 'same-origin' }).then(function (r) { return r.ok ? r.json() : null; }).then(function (d) {
        applyNow(d);
        // programa novo com outra lista de músicas: troca a faixa na hora
        if (auto && d && d.track && audio && !audio.paused && curTrack !== null && d.track.id !== curTrack) startTrack(d.track);
      }).catch(function () {});
    };
    pollNow();
    setInterval(pollNow, 20000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) pollNow(); });
    if ('mediaSession' in navigator) {
      navigator.mediaSession.setActionHandler('play', function () { play(); });
      navigator.mediaSession.setActionHandler('pause', function () { stop(); });
    }
    // Timer para desligar sozinha
    var sleepTimer = null;
    $$('[data-radio-sleep]').forEach(function (sel) {
      sel.addEventListener('change', function () {
        clearTimeout(sleepTimer);
        var min = parseInt(sel.value, 10) || 0;
        radios.forEach(function (r) { var o = $('[data-radio-sleep]', r); if (o && o !== sel) o.value = sel.value; });
        if (min > 0) sleepTimer = setTimeout(function () { stop(); sel.value = '0'; }, min * 60000);
      });
    });
    // Compartilhar
    $$('[data-radio-share]').forEach(function (b) {
      b.addEventListener('click', function () {
        var data = { title: b.getAttribute('data-title'), url: b.getAttribute('data-url') };
        if (navigator.share) { navigator.share(data).catch(function () {}); return; }
        if (navigator.clipboard) { navigator.clipboard.writeText(data.url).then(function () { var t = b.textContent; b.textContent = 'Link copiado!'; setTimeout(function () { b.textContent = t; }, 2000); }); }
        else window.prompt('Copie o link da rádio:', data.url);
      });
    });
    // se o leitor estava ouvindo na página anterior, tenta continuar (o navegador pode exigir um toque)
    try { if (sessionStorage.getItem(KEY) === '1') play(); } catch (e) {}
  }

  // Grade de programação: abas por dia da semana
  $$('[data-grade]').forEach(function (g) {
    var tabs = $$('[data-grade-tab]', g), days = $$('[data-grade-day]', g);
    tabs.forEach(function (t) {
      t.addEventListener('click', function () {
        tabs.forEach(function (o) { o.setAttribute('aria-selected', o === t ? 'true' : 'false'); });
        days.forEach(function (d) { d.hidden = d.getAttribute('data-grade-day') !== t.getAttribute('data-grade-tab'); });
      });
    });
  });

  // TV ao vivo em HLS (.m3u8): Safari toca direto; os demais carregam a biblioteca hls.js só quando preciso
  $$('video[data-hls]').forEach(function (v) {
    var src = v.getAttribute('data-hls');
    if (v.canPlayType('application/vnd.apple.mpegurl')) { v.src = src; return; }
    var s2 = document.createElement('script');
    s2.src = 'https://cdn.jsdelivr.net/npm/hls.js@1/dist/hls.min.js';
    s2.onload = function () {
      if (window.Hls && window.Hls.isSupported()) { var h = new window.Hls(); h.loadSource(src); h.attachMedia(v); }
    };
    document.head.appendChild(s2);
  });
})();
