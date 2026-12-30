(function () {
  'use strict';

  // Copy buttons
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-copy]');
    if (!btn) return;
    var target = document.querySelector(btn.getAttribute('data-copy'));
    if (!target) return;
    var text = target.value !== undefined ? target.value : target.textContent;
    var done = function () {
      var old = btn.textContent;
      btn.textContent = 'Kopyalandı ✓';
      setTimeout(function () { btn.textContent = old; }, 1600);
    };
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(done).catch(function () { fallbackCopy(text, done); });
    } else {
      fallbackCopy(text, done);
    }
  });

  function fallbackCopy(text, done) {
    var ta = document.createElement('textarea');
    ta.value = text;
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    try { document.execCommand('copy'); done(); } catch (err) {}
    document.body.removeChild(ta);
  }

  // Custom provider: fetch /v1/models, mark free ones, select models to save
  function syncModelIds(form) {
    var hidden = form.querySelector('[data-model-ids]');
    if (!hidden) return;
    var checked = Array.prototype.slice.call(form.querySelectorAll('[data-model-picker] input[type=checkbox]:checked'))
      .map(function (c) { return c.value; });
    hidden.value = checked.join(',');
    var manual = form.querySelector('input[name="model_id"]');
    if (manual && checked.length) manual.value = checked[0];
  }
  function renderModelPicker(form, models, selectedSet, autoFree) {
    var picker = form.querySelector('[data-model-picker]');
    if (!picker) return;
    picker.innerHTML = '';
    var bar = document.createElement('div');
    bar.className = 'model-picker-bar';
    bar.innerHTML = '<button type="button" class="btn btn-xs" data-mp-free>Sadece ücretsizler</button>' +
      '<button type="button" class="btn btn-xs" data-mp-all>Tümü</button>' +
      '<button type="button" class="btn btn-xs" data-mp-none>Temizle</button>';
    picker.appendChild(bar);
    var list = document.createElement('div');
    list.className = 'model-picker-list';
    models.forEach(function (m) {
      var row = document.createElement('label');
      row.className = 'model-row';
      var cb = document.createElement('input');
      cb.type = 'checkbox';
      cb.value = m.id;
      cb.checked = selectedSet.has(m.id) || (autoFree && !!m.free);
      var id = document.createElement('span');
      id.className = 'model-id';
      id.textContent = m.id;
      var badge = document.createElement('span');
      badge.className = 'badge' + (m.free ? ' badge-lime' : '');
      badge.textContent = m.free ? 'FREE' : 'ücret?';
      badge.title = m.reason || '';
      row.appendChild(cb); row.appendChild(id); row.appendChild(badge);
      list.appendChild(row);
    });
    picker.appendChild(list);
    picker.hidden = false;
    syncModelIds(form);
  }
  document.querySelectorAll('[data-custom-form]').forEach(function (form) {
    var current = form.getAttribute('data-current-models');
    if (current) {
      try {
        var initial = JSON.parse(current);
        if (Array.isArray(initial) && initial.length) {
          renderModelPicker(form, initial, new Set(), false);
        }
      } catch (e) {}
    }
    var picker = form.querySelector('[data-model-picker]');
    if (picker) {
      picker.addEventListener('change', function (e) {
        if (e.target && e.target.type === 'checkbox') syncModelIds(form);
      });
      picker.addEventListener('click', function (e) {
        var t = e.target;
        if (!t || !t.hasAttribute('data-mp-free') && !t.hasAttribute('data-mp-all') && !t.hasAttribute('data-mp-none')) return;
        e.preventDefault();
        var mode = t.hasAttribute('data-mp-free') ? 'free' : (t.hasAttribute('data-mp-all') ? 'all' : 'none');
        picker.querySelectorAll('.model-row').forEach(function (row) {
          var cb = row.querySelector('input[type=checkbox]');
          var badge = row.querySelector('.badge');
          cb.checked = mode === 'all' || (mode === 'free' && badge && badge.textContent === 'FREE');
        });
        syncModelIds(form);
      });
    }
    var fetchBtn = form.querySelector('[data-fetch-models]');
    if (!fetchBtn) return;
    fetchBtn.addEventListener('click', async function () {
      var status = form.querySelector('[data-fetch-status]');
      var base = (form.getAttribute('action') || '').replace(/\/providers$/, '');
      var csrfInput = form.querySelector('input[name="csrf"]');
      var body = new URLSearchParams();
      body.set('csrf', csrfInput ? csrfInput.value : '');
      body.set('base_url', (form.querySelector('[name="base_url"]') || {}).value || '');
      body.set('api_key', (form.querySelector('[name="api_key"]') || {}).value || '');
      var pid = form.querySelector('input[name="provider_id"]');
      if (pid) body.set('provider_id', pid.value);
      var selected = new Set(Array.prototype.slice.call(
        form.querySelectorAll('[data-model-picker] input[type=checkbox]:checked')).map(function (c) { return c.value; }));
      status.textContent = 'Modeller çekiliyor…';
      fetchBtn.disabled = true;
      try {
        var res = await fetch(base + '/providers/fetch-models', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: body.toString()
        });
        var data = await res.json();
        if (!data.ok) { status.textContent = data.error || 'Modeller çekilemedi.'; return; }
        renderModelPicker(form, data.models, selected, selected.size === 0);
        status.textContent = data.models.length + ' model bulundu · ' + data.free_count + ' ücretsiz';
      } catch (err) {
        status.textContent = 'Bağlantı hatası: ' + String(err);
      } finally {
        fetchBtn.disabled = false;
      }
    });
  });

  // Custom provider chip picker (site-styled, no native widget)
  document.querySelectorAll('[data-provider-picker]').forEach(function (picker) {
    picker.addEventListener('change', function () {
      picker.querySelectorAll('.provider-chip').forEach(function (chip) {
        var input = chip.querySelector('input');
        chip.classList.toggle('active', !!(input && input.checked));
      });
    });
  });

  // Simple client-side model/provider filter
  document.querySelectorAll('[data-filter-target]').forEach(function (input) {
    input.addEventListener('input', function () {
      var target = document.querySelector(input.getAttribute('data-filter-target'));
      if (!target) return;
      var q = input.value.trim().toLocaleLowerCase('tr');
      target.querySelectorAll('[data-search]').forEach(function (row) {
        var hay = (row.getAttribute('data-search') || '').toLocaleLowerCase('tr');
        row.classList.toggle('hidden', q !== '' && hay.indexOf(q) === -1);
      });
    });
  });

  // In-page confirmation for destructive buttons (no window.confirm)
  document.querySelectorAll('[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (form.dataset.confirmed === '1') return;
      e.preventDefault();
      var box = document.createElement('div');
      box.className = 'notice';
      box.style.marginTop = '10px';
      box.textContent = form.getAttribute('data-confirm') + ' Onaylamak için tekrar tıklayın.';
      form.appendChild(box);
      form.dataset.confirmed = '1';
      setTimeout(function () { form.dataset.confirmed = '0'; if (box.parentNode) box.parentNode.removeChild(box); }, 4000);
    });
  });

  // Left drawer navigation
  var sidebar = document.getElementById('site-menu');
  var backdrop = document.querySelector('[data-drawer-backdrop]');
  function closeDrawer() {
    if (sidebar) sidebar.classList.remove('open');
    if (backdrop) backdrop.hidden = true;
  }
  function openDrawer() {
    if (sidebar) sidebar.classList.add('open');
    if (backdrop) backdrop.hidden = false;
  }
  var drawerOpen = document.querySelector('[data-drawer-open]');
  if (drawerOpen) drawerOpen.addEventListener('click', openDrawer);
  var drawerClose = document.querySelector('[data-drawer-close]');
  if (drawerClose) drawerClose.addEventListener('click', closeDrawer);
  if (backdrop) backdrop.addEventListener('click', closeDrawer);
  if (sidebar) {
    sidebar.addEventListener('click', function (e) {
      if (e.target.closest('a')) closeDrawer();
    });
  }

  // Profile dropdown in top-right
  var profileBtn = document.querySelector('[data-profile-toggle]');
  var profileMenu = document.querySelector('[data-profile-menu]');
  function closeProfile() {
    if (!profileMenu) return;
    profileMenu.hidden = true;
    if (profileBtn) profileBtn.setAttribute('aria-expanded', 'false');
  }
  if (profileBtn && profileMenu) {
    profileBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      var open = profileMenu.hidden;
      profileMenu.hidden = !open;
      profileBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    document.addEventListener('click', function (e) {
      if (!profileMenu.hidden && !e.target.closest('.profile-wrap')) closeProfile();
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { closeProfile(); closeDrawer(); }
    });
  }

  // Force-refresh CSS/JS and bypass cached HTML
  document.querySelectorAll('[data-refresh-assets]').forEach(function (refreshBtn) {
    refreshBtn.addEventListener('click', function () {
      var ts = String(Date.now());
      document.cookie = 'sf_assets_v=' + ts + '; path=/; max-age=31536000; SameSite=Lax';
      var url = new URL(location.href);
      url.searchParams.set('_cv', ts);
      location.replace(url.toString());
    });
  });

  // Playground: JSON and SSE streaming
  var form = document.getElementById('playground-form');
  if (form) {
    form.addEventListener('submit', async function (e) {
      e.preventDefault();
      var out = document.getElementById('playground-output');
      var status = document.getElementById('playground-status');
      var runBtn = document.getElementById('playground-run');
      var key = document.getElementById('pg-key').value.trim();
      var model = document.getElementById('pg-model').value;
      var message = document.getElementById('pg-message').value;
      var stream = document.getElementById('pg-stream').checked;
      var base = form.getAttribute('data-base') || '';
      out.textContent = '';
      status.textContent = 'Gönderiliyor…';
      runBtn.disabled = true;
      try {
        var res = await fetch(base + '/v1/chat/completions', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'Authorization': 'Bearer ' + key },
          body: JSON.stringify({
            model: model,
            stream: stream,
            messages: [{ role: 'user', content: message }]
          })
        });
        status.textContent = 'HTTP ' + res.status + ' · superfreeapi';
        if (!res.ok) {
          out.textContent = await res.text();
          return;
        }
        if (!stream) {
          var data = await res.json();
          var text = data.choices && data.choices[0] && data.choices[0].message ? data.choices[0].message.content : JSON.stringify(data, null, 2);
          out.textContent = text;
          return;
        }
        if (!res.body) { out.textContent = 'Streaming bu tarayıcıda desteklenmiyor.'; return; }
        var reader = res.body.getReader();
        var decoder = new TextDecoder();
        var buffer = '';
        while (true) {
          var chunk = await reader.read();
          if (chunk.done) break;
          buffer += decoder.decode(chunk.value, { stream: true });
          var parts = buffer.split('\n\n');
          buffer = parts.pop() || '';
          for (var i = 0; i < parts.length; i++) {
            var line = parts[i].trim();
            if (line.indexOf('data: ') !== 0) continue;
            var payload = line.slice(6);
            if (payload === '[DONE]') continue;
            try {
              var obj = JSON.parse(payload);
              if (obj.error) { out.textContent += '\n[Hata] ' + obj.error.message; continue; }
              var delta = obj.choices && obj.choices[0] && obj.choices[0].delta ? obj.choices[0].delta.content : '';
              if (delta) out.textContent += delta;
            } catch (parseErr) {}
          }
        }
      } catch (err) {
        status.textContent = 'Bağlantı hatası';
        out.textContent = String(err);
      } finally {
        runBtn.disabled = false;
      }
    });
  }
})();
