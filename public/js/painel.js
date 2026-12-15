/*
 * Portal de Notícias - painel administrativo (sem bibliotecas)
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var csrf = ($('meta[name="csrf-token"]') || {}).content;

  // Menu lateral: no celular abre por cima e fecha no ✕, ao tocar fora, no Esc ou ao escolher uma tela;
  // no computador, o ☰ esconde e mostra o menu, e a escolha fica guardada neste navegador.
  var side = $('[data-side]');
  var mobile = function () { return window.matchMedia('(max-width: 860px)').matches; };
  var guardar = function (fechado) { try { localStorage.setItem('painel.menu', fechado ? 'fechado' : 'aberto'); } catch (e) {} };
  try { if (!mobile() && localStorage.getItem('painel.menu') === 'fechado') document.body.classList.add('side-hidden'); } catch (e) {}
  var fecharMenu = function () { if (side) side.classList.remove('open'); document.body.classList.remove('side-open'); };
  $$('[data-side-toggle]').forEach(function (b) {
    b.addEventListener('click', function () {
      if (mobile()) {
        var abrir = !side.classList.contains('open');
        side.classList.toggle('open', abrir);
        document.body.classList.toggle('side-open', abrir);
      } else {
        guardar(document.body.classList.toggle('side-hidden'));
      }
    });
  });
  $$('[data-side-close]').forEach(function (b) {
    b.addEventListener('click', function () { if (mobile()) { fecharMenu(); } else { document.body.classList.add('side-hidden'); guardar(true); } });
  });
  if (side) $$('a', side).forEach(function (a) { a.addEventListener('click', function () { if (mobile()) fecharMenu(); }); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') fecharMenu(); });
  $$('[data-dropdown]').forEach(function (d) {
    $('[data-dropdown-toggle]', d).addEventListener('click', function (e) { e.stopPropagation(); $('.dropdown', d).classList.toggle('open'); });
  });
  document.addEventListener('click', function () { $$('.dropdown.open').forEach(function (d) { d.classList.remove('open'); }); });

  // Alertas de sucesso somem sozinhos
  $$('[data-autohide]').forEach(function (a) { setTimeout(function () { a.style.transition = 'opacity .4s'; a.style.opacity = '0'; setTimeout(function () { a.remove(); }, 400); }, 5000); });

  // Confirmação antes de excluir
  document.addEventListener('submit', function (e) {
    var f = e.target;
    var msg = f.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) e.preventDefault();
  }, true);
  $$('[data-confirm-click]').forEach(function (b) {
    b.addEventListener('click', function (e) { if (!window.confirm(b.getAttribute('data-confirm-click'))) e.preventDefault(); });
  });

  // Operações demoradas (baixar atualização, instalar...): trava o botão e mostra o tempo, para não parecer travado
  $$('form[data-busy]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (e.defaultPrevented) return;
      var btn = form.querySelector('button[type="submit"], button:not([type])');
      if (!btn || btn.disabled) return;
      var label = btn.textContent, msg = form.getAttribute('data-busy') || 'Trabalhando...', t0 = Date.now();
      var tick = function () { var s = Math.floor((Date.now() - t0) / 1000); btn.textContent = msg + ' ' + Math.floor(s / 60) + ':' + ('0' + (s % 60)).slice(-2); };
      setTimeout(function () { btn.disabled = true; tick(); setInterval(tick, 1000); }, 0);
      var note = document.createElement('p'); note.className = 'help'; note.textContent = 'Não feche esta página. Se passar de 3 minutos, a conexão com o GitHub pode estar parada: a tela mostrará o motivo.';
      form.appendChild(note);
    });
  });

  // Selecionar todos (ações em lote)
  $$('[data-check-all]').forEach(function (all) {
    all.addEventListener('change', function () { $$('[data-check-item]').forEach(function (c) { c.checked = all.checked; }); });
  });
  $$('[data-bulk-form]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      $$('input[name="ids[]"]', form).forEach(function (i) { i.remove(); });
      var checked = $$('[data-check-item]:checked');
      if (!checked.length) { e.preventDefault(); window.alert('Marque pelo menos um item na lista.'); return; }
      checked.forEach(function (c) { var h = document.createElement('input'); h.type = 'hidden'; h.name = 'ids[]'; h.value = c.value; form.appendChild(h); });
    });
  });

  // Endereço (slug) a partir do título
  var slugify = function (s) {
    return s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 90);
  };
  $$('[data-slug-from]').forEach(function (slug) {
    var src = $(slug.getAttribute('data-slug-from'));
    if (!src) return;
    var touched = slug.value !== '';
    slug.addEventListener('input', function () { touched = slug.value !== ''; });
    src.addEventListener('input', function () { if (!touched) slug.placeholder = slugify(src.value); });
  });

  // Contadores de caracteres (título, SEO)
  $$('[data-count]').forEach(function (el) {
    var max = parseInt(el.getAttribute('data-count'), 10);
    var c = document.createElement('span'); c.className = 'counter';
    var label = el.closest('.field') ? $('label', el.closest('.field')) : null;
    if (label) label.appendChild(c);
    var upd = function () { c.textContent = el.value.length + '/' + max; c.classList.toggle('over', el.value.length > max); };
    el.addEventListener('input', upd); upd();
  });

  // Mostrar campos conforme uma escolha: data-show-when="nome-do-campo:valor1,valor2"
  var showWhen = function () {
    $$('[data-show-when]').forEach(function (el) {
      var parts = el.getAttribute('data-show-when').split(':');
      var scope = el.closest('form') || document;
      var input = $('[name="' + parts[0] + '"]:checked', scope) || $('select[name="' + parts[0] + '"]', scope) || $('[name="' + parts[0] + '"]', scope);
      var value = input ? input.value : '';
      if (input && (input.type === 'checkbox' || input.type === 'radio') && !input.checked) value = '';
      var hide = parts[1].split(',').indexOf(value) === -1;
      el.classList.toggle('hidden', hide);
      // campos escondidos não são enviados (evita dois campos com o mesmo nome)
      $$('input,select,textarea', el).forEach(function (i) { i.disabled = hide; });
    });
  };
  document.addEventListener('change', showWhen);
  showWhen();

  // Cor: campo de cor + texto sincronizados
  $$('[data-color]').forEach(function (row) {
    var pick = $('input[type=color]', row), txt = $('input[type=text]', row);
    pick.addEventListener('input', function () { txt.value = pick.value; });
    txt.addEventListener('input', function () { if (/^#[0-9a-f]{6}$/i.test(txt.value)) pick.value = txt.value; });
  });

  // Preenche o SMTP com os dados do provedor escolhido (Gmail, Outlook...)
  $$('[data-mail-preset]').forEach(function (sel) {
    sel.addEventListener('change', function () {
      var o = sel.options[sel.selectedIndex]; if (!o.value) return;
      var f = sel.closest('form');
      $('[name="mail[host]"]', f).value = o.getAttribute('data-host');
      $('[name="mail[port]"]', f).value = o.getAttribute('data-port');
      $('[name="mail[encryption]"]', f).value = o.getAttribute('data-enc');
    });
  });

  // Abrir/fechar painéis de edição (seções, itens de menu)
  $$('[data-toggle]').forEach(function (b) {
    b.addEventListener('click', function () { var t = $(b.getAttribute('data-toggle')); if (t) t.classList.toggle('hidden'); });
  });

  // Prévia da imagem escolhida
  $$('[data-preview]').forEach(function (input) {
    input.addEventListener('change', function () {
      var img = $(input.getAttribute('data-preview'));
      if (img && input.files && input.files[0]) { img.src = URL.createObjectURL(input.files[0]); img.classList.remove('hidden'); }
    });
  });

  // Copiar texto (link curto da matéria etc.)
  $$('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var v = b.getAttribute('data-copy');
      var ok = function () { var t = b.textContent; b.textContent = 'Copiado!'; setTimeout(function () { b.textContent = t; }, 1600); };
      if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(v).then(ok);
      else { window.prompt('Copie:', v); }
    });
  });

  // Listas arrastáveis (página inicial, menus, editorias): grava a nova ordem
  $$('[data-sortable]').forEach(function (list) {
    var url = list.getAttribute('data-sortable');
    var dragging = null;
    $$(':scope > li', list).forEach(function (li) {
      var handle = $('.handle', li);
      if (handle) {
        handle.addEventListener('mousedown', function () { li.draggable = true; });
        handle.addEventListener('touchstart', function () { li.draggable = true; }, { passive: true });
      }
      li.addEventListener('dragstart', function (e) { dragging = li; li.classList.add('dragging'); e.dataTransfer.effectAllowed = 'move'; try { e.dataTransfer.setData('text/plain', ''); } catch (x) {} });
      li.addEventListener('dragend', function () { li.classList.remove('dragging'); li.draggable = false; $$('.drag-over', list).forEach(function (x) { x.classList.remove('drag-over'); }); save(); });
      li.addEventListener('dragover', function (e) {
        if (!dragging || dragging === li || dragging.parentNode !== li.parentNode) return;
        e.preventDefault();
        var r = li.getBoundingClientRect();
        var after = (e.clientY - r.top) > r.height / 2;
        li.parentNode.insertBefore(dragging, after ? li.nextSibling : li);
      });
    });
    // botões subir/descer (acessível e funciona no celular)
    list.addEventListener('click', function (e) {
      var b = e.target.closest('[data-move]');
      if (!b) return;
      var li = b.closest('li');
      if (b.getAttribute('data-move') === 'up' && li.previousElementSibling) list.insertBefore(li, li.previousElementSibling);
      if (b.getAttribute('data-move') === 'down' && li.nextElementSibling) list.insertBefore(li.nextElementSibling, li);
      save();
    });
    var save = function () {
      var ids = $$(':scope > li', list).map(function (li) { return li.getAttribute('data-id'); });
      fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body: JSON.stringify({ ids: ids }) })
        .then(function (r) { if (!r.ok) throw new Error(); flash('Ordem salva.'); })
        .catch(function () { flash('Não foi possível salvar a ordem. Recarregue a página.', true); });
    };
  });

  var flash = function (msg, err) {
    var a = document.createElement('div');
    a.className = 'alert ' + (err ? 'err' : 'ok');
    a.textContent = msg;
    a.style.cssText = 'position:fixed;right:18px;bottom:18px;z-index:200;box-shadow:0 8px 24px rgba(0,0,0,.15)';
    document.body.appendChild(a);
    setTimeout(function () { a.remove(); }, 2500);
  };

  // Biblioteca de imagens em janela (capa da notícia e imagem no texto)
  var modal = $('[data-media-modal]');
  var pickCallback = null;
  var pickType = 'imagem';
  var openPicker = function (cb, type) {
    if (!modal) return;
    pickCallback = cb;
    pickType = type === 'video' ? 'video' : 'imagem';
    var title = $('strong', modal); if (title) title.textContent = pickType === 'video' ? 'Biblioteca de vídeos' : 'Biblioteca de imagens';
    var input = $('[data-media-upload]', modal); if (input) input.accept = pickType === 'video' ? 'video/mp4,video/webm,video/quicktime,.mp4,.webm,.mov,.m4v' : 'image/*,.heic,.heif';
    modal.hidden = false;
    loadMedia('');
  };
  var loadMedia = function (q) {
    var grid = $('[data-media-grid]', modal);
    grid.innerHTML = '<p class="muted">Carregando...</p>';
    fetch(modal.getAttribute('data-url') + '?json=1&tipo=' + pickType + '&q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.json(); })
      .then(function (items) {
        grid.innerHTML = '';
        if (!items.length) grid.innerHTML = '<p class="muted">' + (pickType === 'video' ? 'Nenhum vídeo ainda. Envie o primeiro.' : 'Nenhuma imagem ainda. Envie a primeira.') + '</p>';
        items.forEach(function (m) {
          var b = document.createElement('button'); b.type = 'button'; b.title = m.alt || '';
          if (m.thumb) { var img = document.createElement('img'); img.src = m.thumb; img.alt = ''; b.appendChild(img); }
          else { var sp = document.createElement('span'); sp.className = 'pick-video'; sp.textContent = '▶ ' + (m.path.split('/').pop()); b.appendChild(sp); }
          b.addEventListener('click', function () { modal.hidden = true; if (pickCallback) pickCallback(m); });
          grid.appendChild(b);
        });
      });
  };
  if (modal) {
    $('[data-media-close]', modal).addEventListener('click', function () { modal.hidden = true; });
    modal.addEventListener('click', function (e) { if (e.target === modal) modal.hidden = true; });
    var search = $('[data-media-search]', modal);
    var t = null;
    search.addEventListener('input', function () { clearTimeout(t); t = setTimeout(function () { loadMedia(search.value); }, 300); });
    $('[data-media-upload]', modal).addEventListener('change', function (e) {
      var files = e.target.files; if (!files.length) return;
      upload(files[0], function (m) { modal.hidden = true; if (pickCallback) pickCallback(m); });
      e.target.value = '';
    });
  }
  var upload = function (file, cb) {
    var fd = new FormData(); fd.append('files[]', file);
    flash(/^video\//.test(file.type) ? 'Enviando vídeo... pode levar alguns minutos.' : 'Enviando imagem...');
    fetch(modal.getAttribute('data-url'), { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body: fd })
      .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j.message || (j.errors ? Object.values(j.errors)[0][0] : 'Erro no envio')); return j; }); })
      .then(cb)
      .catch(function (err) { flash(err.message, true); });
  };

  // Capa da notícia escolhida na biblioteca
  $$('[data-pick-cover]').forEach(function (b) {
    b.addEventListener('click', function () {
      openPicker(function (m) {
        $('[name="cover_path"]').value = m.path;
        var img = $('#cover-preview'); img.src = m.url; img.classList.remove('hidden');
        var credit = $('[name="cover_credit"]'); if (credit && !credit.value && m.credit) credit.value = m.credit;
      });
    });
  });

  // ---------- editor de texto das notícias ----------
  $$('textarea[data-editor]').forEach(function (ta) {
    var wrap = document.createElement('div'); wrap.className = 'editor';
    var bar = document.createElement('div'); bar.className = 'editor-bar';
    var area = document.createElement('div'); area.className = 'editor-area'; area.contentEditable = 'true';
    area.setAttribute('data-placeholder', ta.getAttribute('placeholder') || 'Escreva o texto aqui...');
    var foot = document.createElement('div'); foot.className = 'editor-foot';
    ta.parentNode.insertBefore(wrap, ta);
    ta.classList.add('editor-source');
    wrap.appendChild(bar); wrap.appendChild(area); wrap.appendChild(ta); wrap.appendChild(foot);
    area.innerHTML = ta.value;
    try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (e) {}

    var exec = function (cmd, val) { area.focus(); document.execCommand(cmd, false, val || null); sync(); };
    var buttons = [
      ['P', 'Parágrafo', function () { exec('formatBlock', '<p>'); }],
      ['T2', 'Intertítulo', function () { exec('formatBlock', '<h2>'); }],
      ['T3', 'Subtítulo menor', function () { exec('formatBlock', '<h3>'); }],
      '|',
      ['<b>B</b>', 'Negrito (Ctrl+B)', function () { exec('bold'); }],
      ['<i>I</i>', 'Itálico (Ctrl+I)', function () { exec('italic'); }],
      ['<u>S</u>', 'Sublinhado', function () { exec('underline'); }],
      ['🔗', 'Link', function () {
        var url = window.prompt('Endereço do link (https://...):', 'https://');
        if (!url || url === 'https://') return;
        exec('createLink', url);
        if (window.confirm('Abrir o link em outra aba?')) {
          var sel = window.getSelection(); var a = sel && sel.anchorNode ? (sel.anchorNode.nodeType === 1 ? sel.anchorNode : sel.anchorNode.parentNode).closest('a') : null;
          if (a) { a.target = '_blank'; a.rel = 'noopener'; }
        }
        sync();
      }],
      ['✕🔗', 'Tirar link', function () { exec('unlink'); }],
      '|',
      ['<span style="border-bottom:3px solid #d93025;line-height:1">A</span>', 'Cor da letra do trecho selecionado (qualquer cor)', function (e) { abrirCores('letra', e.currentTarget); }],
      ['<span style="background:#ffd400;padding:0 4px;line-height:1">A</span>', 'Cor de fundo atrás do trecho selecionado (qualquer cor)', function (e) { abrirCores('fundo', e.currentTarget); }],
      '|',
      ['• Lista', 'Lista', function () { exec('insertUnorderedList'); }],
      ['1. Lista', 'Lista numerada', function () { exec('insertOrderedList'); }],
      ['❝', 'Citação', function () { exec('formatBlock', '<blockquote>'); }],
      ['―', 'Linha', function () { exec('insertHorizontalRule'); }],
      '|',
      ['🖼 Imagem', 'Imagem (biblioteca ou envio)', function () {
        var range = saveRange();
        openPicker(function (m) {
          restoreRange(range);
          var cap = window.prompt('Legenda da imagem (opcional, aparece embaixo da foto):', '') || '';
          var html = '<figure data-novo="1"' + (m.credit ? ' data-credito="' + String(m.credit).replace(/"/g, '&quot;').replace(/</g, '&lt;') + '"' : '') + '><img src="' + m.url + '" alt="' + (m.alt || '').replace(/"/g, '&quot;') + '">' + (cap ? '<figcaption>' + cap.replace(/</g, '&lt;') + '</figcaption>' : '') + '</figure><p><br></p>';
          exec('insertHTML', html);
          var nova = area.querySelector('figure[data-novo]');
          if (nova) { nova.removeAttribute('data-novo'); editarCredito(nova); }
        });
      }],
      ['🎬 Vídeo', 'Vídeo do computador (MP4, WebM ou MOV) tocando aqui no site', function () {
        var range = saveRange();
        openPicker(function (m) {
          restoreRange(range);
          var cap = window.prompt('Legenda do vídeo (opcional):', '') || '';
          var html = '<figure class="video-file"><video src="' + m.url + '"' + (m.poster ? ' poster="' + m.poster + '"' : '') + ' controls playsinline preload="metadata"></video>' + (cap ? '<figcaption>' + cap.replace(/</g, '&lt;') + '</figcaption>' : '') + '</figure><p><br></p>';
          exec('insertHTML', html);
        }, 'video');
      }],
      ['▶ Vídeo das redes', 'YouTube, Instagram, TikTok, Facebook, X, Vimeo, Spotify ou Google Maps', function () {
        var range = saveRange();
        socialDialog(function (o) {
          restoreRange(range);
          var attrs = ' data-embed-url="' + o.url.replace(/"/g, '&quot;') + '"';
          if (o.mode === 'link') attrs += ' data-embed-mode="link" data-embed-format="' + o.format + '"' + (o.thumb ? ' data-embed-thumb="' + o.thumb.replace(/"/g, '&quot;') + '"' : '');
          var label = o.mode === 'link' ? 'Vídeo que abre na rede social' : 'Vídeo tocando no site';
          exec('insertHTML', '<figure class="embed"' + attrs + ' contenteditable="false">' + (o.caption ? '<figcaption>' + o.caption.replace(/</g, '&lt;') + '</figcaption>' : '') + '</figure><p><br></p>');
          flash(label + ' inserido.');
        });
      }],
      ['Leia também', 'Link para outra matéria em destaque', function () {
        var url = window.prompt('Endereço da matéria relacionada:'); if (!url) return;
        var title = window.prompt('Título que vai aparecer:'); if (!title) return;
        exec('insertHTML', '<blockquote class="leia-tambem"><a href="' + url.replace(/"/g, '&quot;') + '">' + title.replace(/</g, '&lt;') + '</a></blockquote><p><br></p>');
      }],
      '|',
      ['↶', 'Desfazer', function () { exec('undo'); }],
      ['↷', 'Refazer', function () { exec('redo'); }],
      ['⌫ Formatação', 'Limpar formatação do trecho', function () { exec('removeFormat'); }],
      ['&lt;/&gt;', 'Ver e editar o HTML', function () {
        if (wrap.classList.contains('source')) { area.innerHTML = ta.value; wrap.classList.remove('source'); }
        else { sync(); wrap.classList.add('source'); }
      }]
    ];
    // cores do texto: letra e fundo (marca-texto), com cores prontas e seletor livre
    var PALETA = ['#000000', '#ffffff', '#ffd400', '#1a73e8', '#0b57d0', '#d93025', '#188038', '#f57c00', '#7b1fa2', '#5f6368'];
    var tirarCor = function (tipo, range) {
      var prop = tipo === 'fundo' ? 'background-color' : 'color';
      Array.prototype.slice.call(area.querySelectorAll('span[style]')).forEach(function (sp) {
        if (range && !range.intersectsNode(sp)) return;
        sp.style.removeProperty(prop);
        if (!sp.getAttribute('style')) { while (sp.firstChild) sp.parentNode.insertBefore(sp.firstChild, sp); sp.remove(); }
      });
      sync();
    };
    var abrirCores = function (tipo, ancora) {
      var antigo = bar.querySelector('.cor-pop');
      if (antigo) { var igual = antigo.getAttribute('data-tipo') === tipo; antigo.remove(); if (igual) return; }
      var range = saveRange();
      if (!range || range.collapsed) { window.alert('Primeiro selecione, no texto, a palavra ou o trecho que vai receber a cor.'); return; }
      var pop = document.createElement('div'); pop.className = 'cor-pop'; pop.setAttribute('data-tipo', tipo);
      bar.appendChild(pop);
      pop.style.left = Math.max(0, Math.min(ancora.offsetLeft - 6, bar.clientWidth - pop.offsetWidth - 4)) + 'px';
      pop.addEventListener('mousedown', function (e) { if (e.target.tagName !== 'INPUT') e.preventDefault(); });
      var aplicar = function (cor) {
        area.focus();
        var sel = window.getSelection(); sel.removeAllRanges(); sel.addRange(range);
        try { document.execCommand('styleWithCSS', false, true); } catch (er) {}
        if (!document.execCommand(tipo === 'fundo' ? 'hiliteColor' : 'foreColor', false, cor) && tipo === 'fundo') document.execCommand('backColor', false, cor);
        try { document.execCommand('styleWithCSS', false, false); } catch (er) {}
        pop.remove(); sync();
      };
      var titulo = document.createElement('div'); titulo.className = 'cor-tit'; titulo.textContent = tipo === 'fundo' ? 'Cor de fundo do trecho' : 'Cor da letra do trecho'; pop.appendChild(titulo);
      var grade = document.createElement('div'); grade.className = 'cor-grade';
      PALETA.forEach(function (c) {
        var b = document.createElement('button'); b.type = 'button'; b.className = 'cor-bola'; b.style.background = c; b.title = c; b.setAttribute('aria-label', 'Cor ' + c);
        b.addEventListener('click', function () { aplicar(c); }); grade.appendChild(b);
      });
      pop.appendChild(grade);
      var linha = document.createElement('label'); linha.className = 'cor-livre'; linha.appendChild(document.createTextNode('Outra cor: '));
      var inp = document.createElement('input'); inp.type = 'color'; inp.value = tipo === 'fundo' ? '#000000' : '#1a73e8';
      inp.addEventListener('change', function () { aplicar(inp.value); }); linha.appendChild(inp); pop.appendChild(linha);
      var tirar = document.createElement('button'); tirar.type = 'button'; tirar.className = 'cor-tirar'; tirar.textContent = 'Tirar a cor';
      tirar.addEventListener('click', function () { tirarCor(tipo, range); pop.remove(); }); pop.appendChild(tirar);
    };
    buttons.forEach(function (b) {
      if (b === '|') { var s = document.createElement('span'); s.className = 'sep'; bar.appendChild(s); return; }
      var btn = document.createElement('button'); btn.type = 'button'; btn.innerHTML = b[0]; btn.title = b[1];
      btn.addEventListener('mousedown', function (e) { e.preventDefault(); });
      btn.addEventListener('click', b[2]);
      bar.appendChild(btn);
    });

    // janela do "Vídeo das redes": link, tocar no site ou abrir na rede, formato e imagem
    var socialDialog = function (done) {
      var box = document.createElement('div'); box.className = 'modal'; box.setAttribute('role', 'dialog'); box.setAttribute('aria-modal', 'true');
      box.innerHTML = '<div class="modal-box" style="max-width:560px"><div class="modal-head"><strong>Vídeo das redes</strong><button type="button" class="modal-close" aria-label="Fechar">×</button></div>'
        + '<div class="modal-body"><div class="field"><label>Link do vídeo ou da publicação</label><input type="url" data-f="url" placeholder="https://www.instagram.com/reel/... · tiktok.com/... · youtu.be/..."></div>'
        + '<div class="field"><label>Ao clicar</label>'
        + '<label class="check"><input type="radio" name="sv-mode" value="link" checked> Abrir na rede social <small>Mostra só a imagem do vídeo com o botão de play; o clique leva ao Instagram, TikTok, YouTube ou Facebook.</small></label>'
        + '<label class="check"><input type="radio" name="sv-mode" value="site"> Tocar aqui no site <small>O vídeo ou a publicação aparece dentro da matéria.</small></label></div>'
        + '<div data-link-only><div class="field"><label>Formato</label><select data-f="format"><option value="auto">Automático (Reels, TikTok e Shorts ficam em pé)</option><option value="vertical">Em pé (9:16)</option><option value="horizontal">Deitado (16:9)</option></select></div>'
        + '<div class="field"><label>Imagem do vídeo</label><div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap"><img data-thumb-preview alt="" style="max-height:70px;border-radius:6px" hidden><button type="button" class="btn btn-sm btn-ghost" data-pick-thumb>Escolher imagem</button><button type="button" class="btn btn-sm btn-ghost" data-clear-thumb hidden>Tirar</button></div>'
        + '<small>YouTube e TikTok trazem a imagem sozinhos. Instagram e Facebook não liberam: escolha uma imagem (um print do vídeo) ou será usada a foto de capa da matéria.</small></div></div>'
        + '<div class="field"><label>Legenda (opcional)</label><input type="text" data-f="caption" maxlength="200"></div>'
        + '<div style="display:flex;gap:8px;justify-content:flex-end"><button type="button" class="btn btn-ghost" data-cancel>Cancelar</button><button type="button" class="btn" data-ok>Inserir vídeo</button></div></div></div>';
      document.body.appendChild(box);
      var thumb = '';
      var close = function () { box.remove(); };
      var f = function (k) { return $('[data-f="' + k + '"]', box); };
      var syncMode = function () { $('[data-link-only]', box).hidden = $('input[name="sv-mode"]:checked', box).value !== 'link'; };
      $$('input[name="sv-mode"]', box).forEach(function (r) { r.addEventListener('change', syncMode); });
      $('.modal-close', box).addEventListener('click', close);
      $('[data-cancel]', box).addEventListener('click', close);
      $('[data-pick-thumb]', box).addEventListener('click', function () {
        box.hidden = true;
        openPicker(function (m) { thumb = m.path; var p = $('[data-thumb-preview]', box); p.src = m.thumb || m.url; p.hidden = false; $('[data-clear-thumb]', box).hidden = false; box.hidden = false; });
        var back = function () { if (modal.hidden) { box.hidden = false; } else { setTimeout(back, 300); } }; setTimeout(back, 300);
      });
      $('[data-clear-thumb]', box).addEventListener('click', function () { thumb = ''; $('[data-thumb-preview]', box).hidden = true; this.hidden = true; });
      $('[data-ok]', box).addEventListener('click', function () {
        var url = f('url').value.trim();
        if (!/^https?:\/\//i.test(url)) { flash('Cole o link completo, começando com https://', true); f('url').focus(); return; }
        var mode = $('input[name="sv-mode"]:checked', box).value;
        close();
        done({ url: url, mode: mode, format: f('format').value, thumb: thumb, caption: f('caption').value.trim() });
      });
      syncMode();
      f('url').focus();
    };
    var saveRange = function () { var s = window.getSelection(); return s.rangeCount ? s.getRangeAt(0).cloneRange() : null; };
    var restoreRange = function (r) { if (!r) return; area.focus(); var s = window.getSelection(); s.removeAllRanges(); s.addRange(r); };
    var sync = function () {
      if (!wrap.classList.contains('source')) ta.value = area.innerHTML;
      var words = (area.innerText || '').trim().split(/\s+/).filter(Boolean).length;
      foot.innerHTML = '<span>' + words + ' palavras · cerca de ' + Math.max(1, Math.ceil(words / 200)) + ' min de leitura</span><span>Dica: cole o texto do Word ou do WhatsApp; a formatação extra é limpa ao salvar.</span>';
    };
    area.addEventListener('input', sync);
    ta.addEventListener('input', function () { if (wrap.classList.contains('source')) area.innerHTML = ta.value; });

    // Crédito (etiqueta em cima da foto): clicar numa foto do texto abre a janela para criar, editar ou tirar
    var posicoes = {}; var prontos = [];
    try { posicoes = JSON.parse(ta.getAttribute('data-credit-positions') || '{}'); prontos = JSON.parse(ta.getAttribute('data-credit-presets') || '[]'); } catch (e) {}
    // mostra no editor a cor escolhida (o estilo é só da tela do editor; o servidor remove style ao salvar)
    var aplicarCores = function (fig) {
      var f = fig.getAttribute('data-credito-fundo'), t = fig.getAttribute('data-credito-texto');
      if (f) fig.style.setProperty('--q-bg', f); else fig.style.removeProperty('--q-bg');
      if (t) fig.style.setProperty('--q-txt', t); else fig.style.removeProperty('--q-txt');
      var o = fig.getAttribute('data-credito-opac');
      if (o !== null && o !== '') fig.style.setProperty('--q-op', o + '%'); else fig.style.removeProperty('--q-op');
      var ot = fig.getAttribute('data-credito-opac-txt');
      if (ot !== null && ot !== '') fig.style.setProperty('--q-top', ot + '%'); else fig.style.removeProperty('--q-top');
      if (!fig.getAttribute('style')) fig.removeAttribute('style');
    };
    area.querySelectorAll('figure[data-credito-fundo],figure[data-credito-texto],figure[data-credito-opac],figure[data-credito-opac-txt]').forEach(aplicarCores);
    var editarCredito = function (fig) {
      var box = document.createElement('div'); box.className = 'modal'; box.setAttribute('role', 'dialog');
      var lista = 'creditos-prontos-' + Date.now();
      box.innerHTML = '<div class="modal-box" style="width:min(520px,100%)"><div class="modal-head"><strong>Crédito da foto</strong><button type="button" class="modal-close" data-x aria-label="Fechar">×</button></div>'
        + '<div class="modal-body"><div class="field"><label>Texto do crédito (aparece numa etiqueta em cima da foto)</label><input type="text" maxlength="150" data-texto list="' + lista + '" placeholder="Ex.: Reprodução, Divulgação, Foto: Globo"><datalist id="' + lista + '"></datalist><small>Escreva o que quiser ou escolha um crédito pronto.</small></div>'
        + '<div class="field"><label>Posição</label><select data-pos><option value="">Padrão do site</option></select></div>'
        + '<div class="field"><label class="check"><input type="checkbox" data-cores> Usar cores próprias nesta etiqueta</label><div style="display:flex;gap:14px;margin-top:6px;flex-wrap:wrap"><label style="margin:0">Cor da etiqueta <input type="color" data-fundo value="#000000"></label><label style="margin:0">Cor da letra <input type="color" data-texto value="#ffffff"></label></div><small>Sem marcar, vale a cor padrão do site.</small></div>'
        + '<div class="field"><label>Visibilidade da cor da etiqueta: <output data-opac-out>100</output>%</label><input type="range" min="0" max="100" step="5" value="100" data-opac><label style="margin-top:8px">Visibilidade da letra: <output data-opact-out>100</output>%</label><input type="range" min="0" max="100" step="5" value="100" data-opact><small>100% = cor cheia. Vale só para esta foto; o padrão do site fica em Configurações › Logo e ícone.</small></div>'
        + '<div style="display:flex;gap:8px;flex-wrap:wrap"><button type="button" class="btn" data-ok>Salvar crédito</button><button type="button" class="btn btn-ghost" data-tirar>Tirar crédito</button><button type="button" class="btn btn-ghost" data-x>Cancelar</button></div>'
        + '<hr style="margin:14px 0 10px"><div style="display:flex;gap:8px;flex-wrap:wrap"><button type="button" class="btn btn-ghost" data-retirar>Retirar da matéria</button><button type="button" class="btn btn-ghost" data-excluir style="color:#b00020">Excluir do sistema</button></div><small>Retirar só tira a foto deste texto; ela continua na biblioteca. Excluir apaga o arquivo da biblioteca.</small></div></div>';
      var dl = box.querySelector('datalist'); prontos.forEach(function (t) { var o = document.createElement('option'); o.value = t; dl.appendChild(o); });
      var sel = box.querySelector('[data-pos]'); Object.keys(posicoes).forEach(function (k) { var o = document.createElement('option'); o.value = k; o.textContent = posicoes[k]; sel.appendChild(o); });
      var inp = box.querySelector('[data-texto]');
      inp.value = fig.getAttribute('data-credito') || ''; sel.value = fig.getAttribute('data-credito-pos') || '';
      var cCores = box.querySelector('[data-cores]'), cFundo = box.querySelector('[data-fundo]'), cTexto = box.querySelector('[data-texto]');
      var f0 = fig.getAttribute('data-credito-fundo'), t0 = fig.getAttribute('data-credito-texto');
      var cOp = box.querySelector('[data-opac]'), oOp = box.querySelector('[data-opac-out]'), o0 = fig.getAttribute('data-credito-opac');
      var cOpT = box.querySelector('[data-opact]'), oOpT = box.querySelector('[data-opact-out]'), o1 = fig.getAttribute('data-credito-opac-txt');
      var dOp = (document.querySelector('textarea[data-editor]') || {}).getAttribute ? document.querySelector('textarea[data-editor]') : null;
      var pOp = o0 !== null && o0 !== '' ? o0 : (dOp && dOp.getAttribute('data-etiq-op')) || '100', pOpT = o1 !== null && o1 !== '' ? o1 : (dOp && dOp.getAttribute('data-etiq-top')) || '100';
      var tocouOp = o0 !== null && o0 !== '', tocouOpT = o1 !== null && o1 !== '';
      cCores.checked = !!(f0 || t0); if (f0) cFundo.value = f0; if (t0) cTexto.value = t0;
      cOp.value = pOp; oOp.textContent = pOp; cOpT.value = pOpT; oOpT.textContent = pOpT;
      cOp.addEventListener('input', function () { oOp.textContent = cOp.value; tocouOp = true; });
      cOpT.addEventListener('input', function () { oOpT.textContent = cOpT.value; tocouOpT = true; });
      var fechar = function () { box.remove(); area.focus(); sync(); };
      box.querySelectorAll('[data-x]').forEach(function (b) { b.addEventListener('click', fechar); });
      box.addEventListener('click', function (e) { if (e.target === box) fechar(); });
      box.querySelector('[data-tirar]').addEventListener('click', function () { ['data-credito', 'data-credito-pos', 'data-credito-fundo', 'data-credito-texto', 'data-credito-opac', 'data-credito-opac-txt'].forEach(function (a) { fig.removeAttribute(a); }); aplicarCores(fig); fechar(); });
      var tirarDoTexto = function () {
        var alvo = fig.closest('figure') || fig; var prox = alvo.nextElementSibling;
        alvo.remove();
        if (prox && prox.tagName === 'P' && !prox.textContent.trim() && prox.children.length <= 1 && !prox.querySelector('img')) prox.remove();
        fechar();
      };
      box.querySelector('[data-retirar]').addEventListener('click', tirarDoTexto);
      box.querySelector('[data-excluir]').addEventListener('click', function () {
        var im = fig.querySelector('img'); if (!im) return tirarDoTexto();
        if (!confirm('Excluir esta imagem do sistema? O arquivo some da biblioteca e de TODAS as matérias que usam ela. Para tirar só desta matéria, use "Retirar da matéria".')) return;
        var url = (document.querySelector('[data-media-modal]') || {}).getAttribute ? document.querySelector('[data-media-modal]').getAttribute('data-url') : '/painel/midia';
        fetch(url.replace(/\/$/, '') + '/excluir-por-url', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body: JSON.stringify({ src: im.getAttribute('src') }) })
          .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
          .then(function (r) { if (!r.ok) { alert((r.j && (r.j.erro || r.j.message)) || 'Não foi possível excluir.'); return; } tirarDoTexto(); })
          .catch(function () { alert('Sem conexão. Tente de novo.'); });
      });
      var salvar = function () {
        var t = inp.value.trim();
        if (t) { fig.setAttribute('data-credito', t); } else { fig.removeAttribute('data-credito'); }
        if (t && sel.value) { fig.setAttribute('data-credito-pos', sel.value); } else { fig.removeAttribute('data-credito-pos'); }
        if (t && cCores.checked) { fig.setAttribute('data-credito-fundo', cFundo.value); fig.setAttribute('data-credito-texto', cTexto.value); } else { fig.removeAttribute('data-credito-fundo'); fig.removeAttribute('data-credito-texto'); }
        if (t && tocouOp) fig.setAttribute('data-credito-opac', cOp.value); else fig.removeAttribute('data-credito-opac');
        if (t && tocouOpT) fig.setAttribute('data-credito-opac-txt', cOpT.value); else fig.removeAttribute('data-credito-opac-txt');
        aplicarCores(fig);
        fechar();
      };
      box.querySelector('[data-ok]').addEventListener('click', salvar);
      inp.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); salvar(); } if (e.key === 'Escape') fechar(); });
      document.body.appendChild(box); inp.focus(); inp.select();
    };
    area.addEventListener('click', function (e) {
      var img = e.target && e.target.tagName === 'IMG' ? e.target : null;
      if (!img) return;
      var fig = img.closest('figure');
      if (!fig || !area.contains(fig)) {
        fig = document.createElement('figure'); img.parentNode.insertBefore(fig, img); fig.appendChild(img);
      }
      if (fig.classList.contains('embed') || fig.classList.contains('video-file')) return;
      e.preventDefault();
      editarCredito(fig);
    });
    // colar como texto limpo (mantém parágrafos)
    area.addEventListener('paste', function (e) {
      var html = (e.clipboardData || window.clipboardData).getData('text/html');
      var text = (e.clipboardData || window.clipboardData).getData('text/plain');
      if (html) {
        // texto colado de Word, sites e WhatsApp traz fonte, tamanho e cores do original: fica só a estrutura
        e.preventDefault();
        var tmp = document.createElement('div'); tmp.innerHTML = html.replace(/<(script|style|meta|link|title)[\s\S]*?(<\/\1>|>)/gi, '');
        var ok = { P: 1, H2: 1, H3: 1, STRONG: 1, B: 1, EM: 1, I: 1, A: 1, UL: 1, OL: 1, LI: 1, BR: 1, BLOCKQUOTE: 1, FIGURE: 1, IMG: 1, FIGCAPTION: 1, U: 1 };
        var limpa = function (no) {
          Array.prototype.slice.call(no.childNodes).forEach(function (c) {
            if (c.nodeType !== 1) return;
            limpa(c);
            if (!ok[c.tagName]) { if (c.tagName === 'H1' || /^H[4-6]$/.test(c.tagName)) { var h = document.createElement('h3'); h.innerHTML = c.innerHTML; c.replaceWith(h); } else if (c.tagName === 'DIV') { var p = document.createElement('p'); p.innerHTML = c.innerHTML; c.replaceWith(p); } else { while (c.firstChild) c.parentNode.insertBefore(c.firstChild, c); c.remove(); } return; }
            Array.prototype.slice.call(c.attributes).forEach(function (a) { var keep = (c.tagName === 'A' && a.name === 'href') || (c.tagName === 'IMG' && (a.name === 'src' || a.name === 'alt')); if (!keep) c.removeAttribute(a.name); });
          });
        };
        limpa(tmp);
        document.execCommand('insertHTML', false, tmp.innerHTML);
        return;
      }
      e.preventDefault();
      var safe = text.replace(/&/g, '&amp;').replace(/</g, '&lt;').split(/\n{2,}|\r\n\r\n/).map(function (p) { return '<p>' + p.replace(/\n/g, '<br>') + '</p>'; }).join('');
      document.execCommand('insertHTML', false, safe);
    });
    // arrastar imagem para dentro do texto
    area.addEventListener('drop', function (e) {
      if (!e.dataTransfer || !e.dataTransfer.files.length || !/^(image|video)\//.test(e.dataTransfer.files[0].type)) return;
      e.preventDefault();
      upload(e.dataTransfer.files[0], function (m) {
        exec('insertHTML', m.type === 'video'
          ? '<figure class="video-file"><video src="' + m.url + '"' + (m.poster ? ' poster="' + m.poster + '"' : '') + ' controls playsinline preload="metadata"></video></figure><p><br></p>'
          : '<figure data-novo="1"' + (m.credit ? ' data-credito="' + String(m.credit).replace(/"/g, '&quot;').replace(/</g, '&lt;') + '"' : '') + '><img src="' + m.url + '" alt=""></figure><p><br></p>');
        var nova = area.querySelector('figure[data-novo]');
        if (nova) { nova.removeAttribute('data-novo'); editarCredito(nova); }
      });
    });
    var form = ta.closest('form');
    if (form) form.addEventListener('submit', function () { if (!wrap.classList.contains('source')) ta.value = area.innerHTML; });
    sync();

    // aviso ao sair sem salvar
    var dirty = false;
    area.addEventListener('input', function () { dirty = true; });
    if (form) {
      $$('input,textarea,select', form).forEach(function (i) { i.addEventListener('change', function () { dirty = true; }); });
      form.addEventListener('submit', function () { dirty = false; });
    }
    window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  });

  // ---------- pré-visualização ao vivo da matéria (Passo B) ----------
  // Abre a matéria como ela ficará no site (mesma view, mesmo tema) e
  // atualiza ~800 ms depois de parar de digitar, sem salvar nada.
  var liveBtn = $('[data-live-preview]');
  var liveModal = $('[data-live-preview-modal]');
  var liveFrame = liveModal ? $('[data-live-preview-frame]', liveModal) : null;
  var liveStatus = liveModal ? $('[data-live-preview-status]', liveModal) : null;
  var postForm = document.getElementById('post-form');
  var liveTimer = null;
  var liveSeq = 0;
  var liveUploading = false;
  var collectPreview = function () {
    var fd = new FormData(postForm);
    fd.delete('_method'); // o formulário de edição envia PUT; a prévia é POST
    var ta = $('textarea[data-editor]', postForm);
    if (ta) fd.set('body', ta.value);
    return fd;
  };
  var uploadCoverForPreview = function (file, done) {
    if (!modal) { liveUploading = false; return; }
    var fd = new FormData();
    fd.append('files[]', file);
    fetch(modal.getAttribute('data-url'), { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body: fd })
      .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j.message || 'Não foi possível enviar a capa.'); return j; }); })
      .then(done)
      .catch(function (err) { liveUploading = false; if (liveStatus) liveStatus.textContent = err.message; flash(err.message, true); });
  };
  var doLivePreview = function () {
    if (!postForm || !liveFrame || !liveBtn) return;
    var coverInput = $('input[type=file][name=cover]', postForm);
    var file = coverInput && coverInput.files && coverInput.files[0];
    // capa escolhida no computador e ainda não enviada: sobe para a
    // biblioteca primeiro, para aparecer na prévia com o caminho real
    if (file && !liveUploading) {
      liveUploading = true;
      if (liveStatus) liveStatus.textContent = 'Enviando a capa para pré-visualizar…';
      uploadCoverForPreview(file, function (m) {
        liveUploading = false;
        var hidden = $('input[name=cover_path]', postForm);
        if (hidden) hidden.value = m.path;
        var img = document.getElementById('cover-preview');
        if (img) { img.src = m.url; img.classList.remove('hidden'); }
        if (coverInput) coverInput.value = '';
        doLivePreview();
      });
      return;
    }
    var seq = ++liveSeq;
    if (liveStatus) liveStatus.textContent = 'Atualizando prévia…';
    fetch(liveBtn.getAttribute('data-url'), { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body: collectPreview(), credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) throw new Error('Não foi possível gerar a prévia (' + r.status + ').'); return r.text(); })
      .then(function (html) { if (seq !== liveSeq) return; liveFrame.srcdoc = html; if (liveStatus) liveStatus.textContent = 'Prévia atualizada. Nada foi salvo.'; })
      .catch(function (err) { if (liveStatus) liveStatus.textContent = err.message; });
  };
  var scheduleLivePreview = function () { clearTimeout(liveTimer); liveTimer = setTimeout(doLivePreview, 800); };
  if (liveBtn && liveModal && postForm) {
    liveBtn.addEventListener('click', function () { liveModal.hidden = false; doLivePreview(); });
    $('[data-live-preview-close]', liveModal).addEventListener('click', function () { liveModal.hidden = true; });
    liveModal.addEventListener('click', function (e) { if (e.target === liveModal) liveModal.hidden = true; });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') liveModal.hidden = true; });
    postForm.addEventListener('input', function () { if (!liveModal.hidden) scheduleLivePreview(); });
    postForm.addEventListener('change', function () { if (!liveModal.hidden) scheduleLivePreview(); });
  }

  // ---------- salvar rascunho e pré-visualizar (Passo A) ----------
  // O envio é normal (POST + redirect). Depois do redirect, se o salvamento
  // deu certo (alerta de sucesso na página), a prévia salva abre em nova aba.
  $$('[data-save-preview]').forEach(function (b) {
    b.addEventListener('click', function () { try { sessionStorage.setItem('portal-preview-after-save', '1'); } catch (e) {} });
  });
  try {
    if (sessionStorage.getItem('portal-preview-after-save') === '1') {
      sessionStorage.removeItem('portal-preview-after-save');
      var previewLink = document.querySelector('[data-preview-link]');
      if (document.querySelector('.alert.ok') && previewLink) window.open(previewLink.getAttribute('href'), '_blank');
    }
  } catch (e) {}
})();

/* Portal de Notícias · Backups e monitoramento */
(function () {
  var form = document.querySelector('[data-restore-form]');
  if (form) {
    document.querySelectorAll('[data-restore]').forEach(function (b) {
      b.addEventListener('click', function () {
        var type = b.getAttribute('data-type');
        form.action = b.getAttribute('data-restore');
        form.querySelector('[data-restore-label]').textContent = b.getAttribute('data-label');
        form.querySelector('[data-restore-warn-full]').hidden = !(type === 'completo' || type === 'banco');
        form.querySelector('[data-restore-warn-posts]').hidden = type !== 'materias';
        form.querySelector('[data-restore-key]').hidden = type !== 'completo';
        form.hidden = false;
        form.scrollIntoView({ behavior: 'smooth', block: 'center' });
        form.querySelector('input[name=password]').focus();
      });
    });
    form.querySelector('[data-restore-cancel]').addEventListener('click', function () { form.hidden = true; });
  }
  // monitoramento: atualiza os números a cada 30 segundos
  var live = document.querySelector('[data-monitor-live]');
  if (live) {
    setInterval(function () {
      fetch(live.getAttribute('data-monitor-live'), { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (d) {
          if (!d) return;
          Object.keys(d).forEach(function (k) {
            document.querySelectorAll('[data-m="' + k + '"]').forEach(function (el) {
              if (el.hasAttribute('data-bar')) { el.style.width = (d[k] || 0) + '%'; el.className = 'meter-fill' + (d[k] >= 90 ? ' bad' : d[k] >= 75 ? ' mid' : ''); }
              else el.textContent = d[k];
            });
          });
        }).catch(function () {});
    }, 30000);
  }
})();

// Telas com processamento em etapas (o painel não aceita scripts dentro da página, por segurança)
(function () {
  'use strict';
  var meta = document.querySelector('meta[name="csrf-token"]');
  var token = meta ? meta.content : '';

  // Adicionar em massa: um link por vez, com barra de progresso
  var go = document.getElementById('bulk-go');
  if (go) {
    var form = document.getElementById('bulk-form');
    var box = document.getElementById('bulk-progress');
    var statusEl = document.getElementById('bulk-status');
    var bar = document.getElementById('bulk-bar');
    var rows = document.getElementById('bulk-rows');
    var cell = function (tag, content) { var el = document.createElement(tag); el.append(content); return el; };
    var pill = function (ok) { var p = document.createElement('span'); p.className = 'pill ' + (ok ? 'pill-green' : 'pill-red'); p.textContent = ok ? 'ok' : 'não'; return p; };
    var addRow = function (row) {
      var tr = document.createElement('tr');
      tr.append(cell('td', pill(row.ok)));
      var text = document.createElement('td');
      if (row.edit_url) { var a = document.createElement('a'); a.href = row.edit_url; a.textContent = row.message; text.append(a); }
      else { text.append(document.createTextNode(row.message || 'Não gravada')); }
      var small = document.createElement('small'); small.className = 'muted'; small.textContent = ' ' + (row.url || '');
      text.append(document.createElement('br'), small);
      tr.append(text);
      rows.append(tr);
    };
    go.addEventListener('click', async function () {
      var found = (form.elements.urls.value.match(/https?:\/\/[^\s<>"']+/gi) || []).map(function (u) { return u.replace(/[.,;)]+$/, ''); });
      var links = Array.from(new Set(found));
      if (!links.length) { window.alert('Nenhum link encontrado. Cole um endereço por linha, começando com https://'); return; }
      if (!window.confirm('Adicionar ' + links.length + ' matéria(s) destes links? Cada link leva alguns segundos.')) return;
      go.disabled = true; box.hidden = false; rows.replaceChildren();
      var options = new FormData(form); options.delete('urls');
      var ok = 0;
      for (var i = 0; i < links.length; i++) {
        statusEl.textContent = 'Processando ' + (i + 1) + ' de ' + links.length + ': ' + links[i];
        bar.style.width = Math.round((i / links.length) * 100) + '%';
        var body = new FormData();
        options.forEach(function (v, k) { body.append(k, v); });
        body.append('url', links[i]);
        var row;
        try {
          var res = await fetch(go.dataset.endpoint, { method: 'POST', headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' }, body: body });
          row = await res.json();
          if (res.status === 419) row = { ok: false, message: 'A sessão expirou. Recarregue a página e tente de novo.' };
        } catch (e) {
          row = { ok: false, message: 'Sem resposta do servidor (internet ou tempo esgotado). Tente este link de novo depois.' };
        }
        row.url = row.url || links[i];
        if (row.ok) ok++;
        addRow(row);
      }
      bar.style.width = '100%';
      statusEl.textContent = 'Pronto: ' + ok + ' de ' + links.length + ' matéria(s) adicionada(s). Clique no título para editar cada uma.';
      go.disabled = false;
    });
  }

  // Fontes automáticas: "Buscar agora" em etapas de 5 matérias
  document.querySelectorAll('[data-step-run]').forEach(function (btn) {
    btn.addEventListener('click', async function () {
      var out = btn.parentElement.querySelector('[data-step-status]');
      var all = document.querySelectorAll('[data-step-run]');
      all.forEach(function (b) { b.disabled = true; });
      var total = 0, errors = [];
      try {
        for (var round = 1; round <= 40; round++) {
          out.textContent = 'Buscando… ' + total + ' nova(s) até agora';
          var res = await fetch(btn.dataset.stepRun, { method: 'POST', headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' } });
          if (!res.ok) throw new Error('O servidor respondeu com erro ' + res.status + '. Tente de novo em instantes.');
          var r = await res.json();
          total += r.created;
          errors = errors.concat(r.errors || []);
          if (r.pending <= 0 || r.created === 0) break;
        }
        out.textContent = total ? total + ' matéria(s) nova(s) trazida(s).' : 'Nenhuma matéria nova.';
        if (errors.length) out.textContent += ' ' + errors.length + ' aviso(s): ' + errors[0];
        setTimeout(function () { window.location.reload(); }, 1500);
      } catch (e) {
        out.textContent = e.message;
        all.forEach(function (b) { b.disabled = false; });
      }
    });
  });

  // Manual: imprimir e procurar
  document.querySelectorAll('[data-print]').forEach(function (b) { b.addEventListener('click', function () { window.print(); }); });
  var busca = document.getElementById('manual-busca');
  var corpo = document.getElementById('manual-corpo');
  if (busca && corpo) {
    busca.addEventListener('input', function () {
      var termo = busca.value.trim().toLowerCase();
      Array.prototype.forEach.call(corpo.children, function (el) { el.style.display = ''; });
      if (!termo) return;
      corpo.querySelectorAll('h2').forEach(function (h) {
        var grupo = [], texto = h.textContent.toLowerCase(), el = h.nextElementSibling;
        while (el && el.tagName !== 'H2') { grupo.push(el); texto += ' ' + el.textContent.toLowerCase(); el = el.nextElementSibling; }
        var casa = texto.indexOf(termo) !== -1;
        h.style.display = casa ? '' : 'none';
        grupo.forEach(function (g) { g.style.display = casa ? '' : 'none'; });
      });
    });
  }
})();

// Importar backup do banco (.sql): etapas de 20 matérias até terminar
(function () {
  'use strict';
  var box = document.getElementById('sql-import');
  if (!box) return;
  var meta = document.querySelector('meta[name="csrf-token"]');
  var btn = box.querySelector('[data-start]');
  var bar = box.querySelector('[data-bar]');
  var status = box.querySelector('[data-status]');
  var report = box.querySelector('[data-report]');
  var errors = box.querySelector('[data-errors]');
  var fmt = function (n) { return Number(n || 0).toLocaleString('pt-BR'); };
  if (!btn) return;
  if (/[?&]auto=1/.test(location.search)) setTimeout(function () { btn.click(); }, 600);
  btn.addEventListener('click', async function () {
    btn.disabled = true;
    btn.textContent = 'Importando… (pode deixar esta página aberta)';
    var falhas = 0;
    while (true) {
      var r;
      try {
        var res = await fetch(box.dataset.stepUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': meta ? meta.content : '', Accept: 'application/json' } });
        if (res.status === 419) { status.textContent = 'A sessão expirou. Recarregue a página e clique em Continuar.'; break; }
        if (!res.ok) throw new Error('erro ' + res.status);
        r = await res.json();
        falhas = 0;
      } catch (e) {
        if (++falhas >= 5) { status.textContent = 'O servidor parou de responder (' + e.message + '). Clique em Continuar para seguir de onde parou.'; btn.textContent = 'Continuar importação'; btn.disabled = false; return; }
        status.textContent = 'Sem resposta, tentando de novo...';
        await new Promise(function (ok) { setTimeout(ok, 3000); });
        continue;
      }
      if (r.busy) { status.textContent = 'Outra janela está importando este backup. Aguardando...'; await new Promise(function (ok) { setTimeout(ok, 4000); }); continue; }
      var pct = r.total ? Math.round(r.processed / r.total * 100) : 100;
      bar.style.width = (r.finished ? 100 : pct) + '%';
      status.textContent = !r.prepared ? 'Preparando...' : (r.finished ? 'Importação concluída.' : (r.prepared && r.processed === 0 ? 'Editorias, equipe, logos e banners prontos. Trazendo as matérias...' : fmt(r.processed) + ' de ' + fmt(r.total) + ' lidas (' + pct + '%)...'));
      report.textContent = 'Novas: ' + fmt(r.report.created) + ' · atualizadas: ' + fmt(r.report.updated) + ' · puladas: ' + fmt(r.report.skipped) + ' · fotos: ' + fmt(r.report.images);
      errors.replaceChildren();
      (r.report.errors || []).slice(-20).forEach(function (t) { var li = document.createElement('li'); li.textContent = t; errors.append(li); });
      if (r.finished) { btn.remove(); break; }
    }
  });
})();


/* Importar o site antigo de uma vez: anexa o .sql e o .zip, envia em partes e começa a importação. */
(function () {
  var boxes = document.querySelectorAll('[data-envio]');
  var run = document.querySelector('[data-envio-run]');
  if (!boxes.length || !run) return;
  var meta = document.querySelector('meta[name="csrf-token"]');
  var hdr = { 'X-CSRF-TOKEN': meta ? meta.content : '', Accept: 'application/json' };
  var form = run.closest('form');
  var msg = document.querySelector('[data-envio-msg]');
  var fmt = function (b) { return b >= 1073741824 ? (b / 1073741824).toFixed(2) + ' GB' : (b / 1048576).toFixed(1) + ' MB'; };
  var wait = function (ms) { return new Promise(function (ok) { setTimeout(ok, ms); }); };
  var field = function (name) { return document.querySelector('[name="' + name + '"]'); };

  async function enviar(box, file) {
    var bar = box.querySelector('[data-envio-bar]');
    var status = box.querySelector('[data-envio-status]');
    bar.style.display = 'block';
    var fd = new FormData();
    fd.append('name', file.name);
    fd.append('size', file.size);
    var res = await fetch(box.dataset.start, { method: 'POST', headers: hdr, body: fd, credentials: 'same-origin' });
    var info = await res.json().catch(function () { return {}; });
    if (!res.ok) throw new Error(info.message || ('erro ' + res.status));
    var offset = info.offset, falhas = 0, tam = Math.min(info.chunk, 4194304);
    while (offset < file.size) {
      var f = new FormData();
      f.append('offset', offset);
      f.append('chunk', file.slice(offset, offset + tam), 'parte');
      try {
        var r = await fetch(box.dataset.base + '/' + info.id, { method: 'POST', headers: hdr, body: f, credentials: 'same-origin' });
        if (r.status === 419) throw new Error('A sessão expirou. Recarregue a página e tente de novo.');
        if ([400, 403, 406, 408, 413, 500, 502, 503, 504].indexOf(r.status) !== -1 && tam > 262144) {
          // Nginx (client_max_body_size), firewall da hospedagem ou proxy recusando o tamanho: tenta com partes menores.
          tam = Math.max(262144, Math.floor(tam / 2));
          status.textContent = 'O servidor recusou a parte; tentando com partes menores (' + Math.round(tam / 1024) + ' KB)...';
          await wait(1000);
          continue;
        }
        if (r.status === 429) { status.textContent = 'O servidor pediu uma pausa; continuando já...'; await wait(1000 * (parseInt(r.headers.get('Retry-After'), 10) || 5)); continue; }
        var j = await r.json().catch(function () { return {}; });
        if (r.status === 409 && typeof j.offset === 'number') { offset = j.offset; continue; }
        if (!r.ok) throw new Error(j.message || ('erro ' + r.status));
        offset = j.offset;
        falhas = 0;
      } catch (e) {
        if (/sessão/.test(e.message) || ++falhas >= 8) throw e;
        status.textContent = 'Sem resposta, tentando de novo (' + falhas + ')...';
        await wait(3000 * falhas);
        continue;
      }
      bar.value = Math.floor(offset / file.size * 100);
      status.textContent = 'Enviando ' + file.name + ': ' + fmt(offset) + ' de ' + fmt(file.size) + ' (' + bar.value + '%)';
    }
    var done = await fetch(box.dataset.base + '/' + info.id + '/concluir', { method: 'POST', headers: hdr, credentials: 'same-origin' });
    var d = await done.json().catch(function () { return {}; });
    if (!done.ok) throw new Error(d.message || ('erro ' + done.status));
    bar.value = 100;
    status.textContent = 'Pronto: ' + d.name + ' (' + fmt(d.size) + ') está no servidor.';
    return d.path;
  }

  boxes.forEach(function (box) {
    var input = box.querySelector('[data-envio-file]');
    var status = box.querySelector('[data-envio-status]');
    input.addEventListener('change', function () {
      var ok = box.dataset.target === 'sql_path' ? /\.(sql|zip|gz)$/i : /\.zip$/i;
      if (input.files[0] && !ok.test(input.files[0].name)) {
        status.textContent = 'Este arquivo não serve aqui (' + input.files[0].name + '). ' + (box.dataset.target === 'sql_path' ? 'Escolha um .sql, .zip ou .gz.' : 'Escolha o .zip do site.');
        input.value = '';
        return;
      }
      if (input.files[0]) status.textContent = 'Escolhido: ' + input.files[0].name + ' (' + fmt(input.files[0].size) + '). Clique em Executar importação.';
    });
  });

  run.addEventListener('click', async function () {
    var sqlBox = boxes[0], siteBox = boxes[1];
    var sqlFile = sqlBox.querySelector('[data-envio-file]').files[0];
    var siteFile = siteBox ? siteBox.querySelector('[data-envio-file]').files[0] : null;
    if (!sqlFile && !siteFile && !field('sql_path').value) { msg.textContent = 'Escolha o backup do banco (.sql) ou o .zip do site antigo.'; return; }
    run.disabled = true;
    msg.textContent = 'Enviando os arquivos. Não feche esta página.';
    try {
      var mesmo = sqlFile && siteFile && sqlFile.name === siteFile.name && sqlFile.size === siteFile.size;
      if (sqlFile) field('sql_path').value = await enviar(sqlBox, sqlFile);
      if (siteFile) {
        var p = mesmo ? field('sql_path').value : await enviar(siteBox, siteFile);
        field('old_folder').value = p;
        if (!sqlFile && !field('sql_path').value) field('sql_path').value = p; // o .sql está dentro do .zip
      }
      msg.textContent = 'Arquivos enviados. Reconhecendo o banco e iniciando a importação...';
      field('auto').value = '1';
      form.submit();
    } catch (e) {
      msg.textContent = 'Parou: ' + e.message + ' Escolha os mesmos arquivos e clique em Executar para continuar.';
      run.disabled = false;
    }
  });
})();

// Editor da grade da rádio: adicionar e remover programas
(function () {
  var ed = document.querySelector('[data-grade-editor]');
  if (!ed) return;
  var rows = ed.querySelector('[data-grade-rows]'), tpl = ed.querySelector('[data-grade-template]');
  var next = rows.querySelectorAll('[data-grade-row]').length + 1000;
  ed.querySelector('[data-grade-add]').addEventListener('click', function () {
    var div = document.createElement('div');
    div.innerHTML = tpl.innerHTML.replace(/__I__/g, String(next++));
    while (div.firstElementChild) rows.appendChild(div.firstElementChild);
  });
  ed.addEventListener('click', function (e) {
    var del = e.target.closest('[data-grade-del]');
    if (del) { var row = del.closest('[data-grade-row]'); if (row) row.remove(); }
  });
})();

// Rádio própria: envio de várias músicas, uma por vez, lendo a duração no navegador
(function () {
  var box = document.querySelector('[data-radio-upload]');
  if (!box) return;
  var input = box.querySelector('[data-radio-files]'), list = box.querySelector('[data-radio-upload-list]');
  var token = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  var maxBytes = parseInt(box.getAttribute('data-max'), 10) || 0;
  var duration = function (file) {
    return new Promise(function (ok, fail) {
      var a = document.createElement('audio'), url = URL.createObjectURL(file);
      a.preload = 'metadata';
      a.onloadedmetadata = function () { var d = a.duration; URL.revokeObjectURL(url); isFinite(d) && d > 0 ? ok(d) : fail(); };
      a.onerror = function () { URL.revokeObjectURL(url); fail(); };
      a.src = url;
    });
  };
  var send = function (file, li) {
    // se o navegador não conseguir ler a duração, o servidor calcula
    return duration(file).catch(function () { return 0; }).then(function (d) {
      return new Promise(function (ok, fail) {
        var fd = new FormData(); fd.append('file', file); if (d) fd.append('duration', String(d)); fd.append('_token', token);
        var x = new XMLHttpRequest(); x.open('POST', box.getAttribute('data-url')); x.setRequestHeader('Accept', 'application/json');
        x.upload.onprogress = function (e) { if (e.lengthComputable) li.textContent = file.name + ' — enviando ' + Math.round(e.loaded / e.total * 100) + '%'; };
        x.onload = function () {
          if (x.status === 200) return ok();
          var m = 'erro ' + x.status; try { var j = JSON.parse(x.responseText); m = j.message || (j.errors && Object.values(j.errors)[0][0]) || m; } catch (e) {}
          fail(new Error(m));
        };
        x.onerror = function () { fail(new Error('falha de conexão')); };
        x.send(fd);
      });
    });
  };
  input.addEventListener('change', async function () {
    var files = Array.prototype.slice.call(input.files), done = 0;
    input.disabled = true;
    for (var i = 0; i < files.length; i++) {
      var li = document.createElement('li'); li.textContent = files[i].name + ' — aguardando'; list.appendChild(li);
      if (maxBytes && files[i].size > maxBytes) { li.textContent = files[i].name + ' — maior que o limite do servidor (' + Math.round(maxBytes / 1048576) + ' MB)'; continue; }
      try { await send(files[i], li); li.textContent = files[i].name + ' — enviada ✓'; done++; }
      catch (e) { li.textContent = files[i].name + ' — não enviada: ' + e.message; }
    }
    input.disabled = false; input.value = '';
    if (done) { var b = document.createElement('li'); b.innerHTML = '<b>' + done + ' música(s) enviada(s).</b> <a href="">Atualizar a lista</a>'; list.appendChild(b); }
  });
})();

/* Fotos repetidas nas matérias importadas (sem script na página: a segurança do site só aceita arquivos próprios) */
(function () {
  var box = document.getElementById('fotos-limpeza'); if (!box) return;
  var token = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  var h = { 'X-CSRF-TOKEN': token, Accept: 'application/json', 'Content-Type': 'application/json' };
  var st = box.querySelector('[data-status]'), bar = box.querySelector('[data-bar]'), bb = box.querySelector('[data-barbox]');
  var total = parseInt(box.dataset.total || '0', 10);
  var fmt = function (n) { return Number(n || 0).toLocaleString('pt-BR'); };
  async function post(url, body) {
    var r = await fetch(url, { method: 'POST', headers: h, body: JSON.stringify(body || {}) });
    var j = await r.json().catch(function () { return {}; });
    if (!r.ok) throw new Error(j.erro || ('erro ' + r.status));
    return j;
  }
  box.querySelectorAll('[data-modo]').forEach(function (b) {
    b.addEventListener('click', async function () {
      var modo = b.dataset.modo;
      if (modo === 'aplicar' && !box.querySelector('[data-backup]').checked) { st.textContent = 'Marque a caixa confirmando o backup.'; return; }
      if (modo === 'aplicar' && !confirm('Aplicar a limpeza agora? O texto original de cada matéria alterada fica guardado e dá para desfazer.')) return;
      box.querySelectorAll('button').forEach(function (x) { x.disabled = true; });
      bb.hidden = false; bar.style.width = '0';
      try {
        var ini = await post(box.dataset.iniciar, { modo: modo, confirmo_backup: modo === 'aplicar' });
        var falhas = 0, r;
        while (true) {
          try { r = await post(box.dataset.base + '/' + ini.rodada + '/passo'); falhas = 0; }
          catch (e) { if (++falhas >= 5) throw e; st.textContent = 'Sem resposta, tentando de novo...'; await new Promise(function (ok) { setTimeout(ok, 3000); }); continue; }
          bar.style.width = Math.min(100, Math.round(r.examinadas / Math.max(1, total) * 100)) + '%';
          st.textContent = fmt(r.examinadas) + ' matérias examinadas · ' + fmt(r.com_duplicacao) + ' com foto repetida · ' + fmt(r.fotos_removidas) + (modo === 'aplicar' ? ' foto(s) removida(s)' : ' foto(s) seriam removidas');
          if (r.fim) break;
        }
        st.textContent += ' — concluído. Recarregando...';
        setTimeout(function () { location.reload(); }, 1200);
      } catch (e) {
        st.textContent = 'Parou: ' + e.message + '. Pode rodar de novo (nada é aplicado pela metade sem registro).';
        box.querySelectorAll('button').forEach(function (x) { x.disabled = false; });
      }
    });
  });
  document.querySelectorAll('[data-desfazer]').forEach(function (b) {
    b.addEventListener('click', async function () {
      if (!confirm('Desfazer esta limpeza? Devolve o texto original só das matérias que não foram editadas depois.')) return;
      b.disabled = true;
      try { var r = await post(box.dataset.base + '/' + b.dataset.desfazer + '/desfazer'); st.textContent = r.restauradas + ' matéria(s) restaurada(s), ' + r.ignoradas + ' ignorada(s).'; setTimeout(function () { location.reload(); }, 1200); }
      catch (e) { st.textContent = e.message; b.disabled = false; }
    });
  });
})();


/* Barras de visibilidade (0 a 100%): mostram o número ao lado do nome */
document.addEventListener('input', function (e) {
  var r = e.target; if (!r || !r.matches || !r.matches('input[data-range]')) return;
  var o = r.closest('label,.field'); o = o && o.querySelector('[data-range-out]'); if (o) o.textContent = r.value;
});

/* Fonte e tamanho do texto da matéria também no editor */
(function () {
  var ta = document.querySelector('textarea[data-editor]'); if (!ta) return;
  var fs = {}; try { fs = JSON.parse(ta.getAttribute('data-fonts') || '{}'); } catch (e) {}
  var fSel = document.querySelector('[data-editor-font]'), sSel = document.querySelector('[data-editor-size]');
  var aplicar = function () {
    var area = document.querySelector('.editor-area'); if (!area) return;
    var k = (fSel && fSel.value) || ta.getAttribute('data-font-default') || '';
    var n = (sSel && sSel.value) || ta.getAttribute('data-size-default') || '';
    area.style.fontFamily = k && fs[k] ? fs[k] : '';
    area.style.fontSize = n && +n > 0 ? n + 'px' : '';
  };
  [fSel, sSel].forEach(function (el) { if (el) el.addEventListener('change', aplicar); });
  window.addEventListener('load', aplicar); setTimeout(aplicar, 400);
})();

/* 1.9.17: mostra qual aparelho a janela atual representa (celular, tablet ou computador) nos ajustes do logo */
(function () {
  var rot = document.querySelector('[data-aparelho-agora]');
  if (!rot) return;
  var caixas = document.querySelectorAll('[data-aparelho-box]');
  var atual = function () {
    var w = window.innerWidth;
    var k = w >= 1101 ? 'pc' : (w >= 769 ? 'tab' : 'cel');
    var nome = { pc: 'Computador', tab: 'Tablet', cel: 'Celular' }[k];
    rot.textContent = 'Esta janela tem ' + w + ' px, então o site aqui usa a regra de ' + nome + '. Se der zoom no navegador, a regra muda.';
    caixas.forEach(function (c) { c.classList.toggle('aparelho-atual', c.getAttribute('data-aparelho-box') === k); });
  };
  window.addEventListener('resize', atual); atual();
})();

/* 1.9.19: prévia do banner no padrão AdSense (mesma regra do servidor: AdSizes::maisParecido) */
(function () {
  var box = document.querySelector('[data-ad-prev]');
  if (!box) return;
  var lista = []; try { lista = JSON.parse(box.getAttribute('data-tamanhos') || '[]'); } catch (e) {}
  var ligado = box.getAttribute('data-ligado') === '1';
  var pegar = function (w, h) {
    var r = w / Math.max(1, h), melhor = null, dist = Infinity;
    lista.forEach(function (t) {
      var d = Math.abs(Math.log(r / (t.l / t.a)));
      if (d < dist - 1e-9 || (Math.abs(d - dist) < 1e-9 && t.l <= w)) { dist = d; melhor = t; }
    });
    return melhor;
  };
  var quadros = { pc: box.querySelector('.ad-prev-pc'), cel: box.querySelector('.ad-prev-cel') };
  var infos = { pc: box.querySelector('[data-prev-info="pc"]'), cel: box.querySelector('[data-prev-info="cel"]') };
  var mostrar = function (quem, src) {
    var tela = quadros[quem], info = infos[quem], img = tela && tela.querySelector('img');
    if (!img || !src) return;
    var teste = new Image();
    teste.onload = function () {
      var t = teste.naturalWidth && lista.length ? pegar(teste.naturalWidth, teste.naturalHeight) : null;
      img.src = src; img.hidden = false;
      img.style.maxWidth = ligado && t ? t.l + 'px' : '';
      var med = teste.naturalWidth + '×' + teste.naturalHeight;
      info.textContent = !t ? 'Imagem ' + med + '.'
        : (ligado ? 'Imagem ' + med + ' → aparece como ' + t.nome + ', com no máximo ' + t.l + ' px de largura.'
                  : 'Imagem ' + med + '. O limite do padrão AdSense está desligado em Configurações › Anúncios: o banner usa a largura toda.');
    };
    teste.src = src;
  };
  var atual = { pc: box.getAttribute('data-src'), cel: box.getAttribute('data-src-cel') };
  var redesenhar = function () { mostrar('pc', atual.pc); mostrar('cel', atual.cel || atual.pc); };
  var ler = function (campo, chave) {
    var inp = document.querySelector('input[type=file][name="' + campo + '"]');
    if (!inp) return;
    inp.addEventListener('change', function () {
      var f = inp.files && inp.files[0];
      if (!f) return;
      var fr = new FileReader();
      fr.onload = function () { atual[chave] = String(fr.result); redesenhar(); };
      fr.readAsDataURL(f);
    });
  };
  ler('image', 'pc'); ler('image_mobile', 'cel');
  redesenhar();
})();
