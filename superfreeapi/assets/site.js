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
