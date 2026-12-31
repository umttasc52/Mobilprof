/* SuperFreeAPI — Kullanıcı tarafı script dosyası (yönetimden bağımsız) */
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
      var urlInput = form.querySelector('[name="base_url"]');
      var chip = form.querySelector('input[name="provider_id"][type="radio"]:checked');
      var baseUrl = urlInput ? urlInput.value.trim()
        : ((chip && chip.getAttribute('data-base-url')) || form.getAttribute('data-fetch-base') || '');
      if (!baseUrl) { status.textContent = 'Önce bir sağlayıcı seçin.'; return; }
      body.set('base_url', baseUrl);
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
      if (e.key === 'Escape') { closeProfile(); closeDrawer(); closeRowMenus(); }
    });
  }

  // Kalan kota özeti (sunucudaki günlük sayım + upstream rate-limit başlıkları)
  var quotaPanel = document.getElementById('quota-panel');
  if (quotaPanel) {
    var qlist = quotaPanel.querySelector('[data-quota-list]');
    var qbase = quotaPanel.getAttribute('data-base') || '';
    fetch(qbase + '/providers/quota', { credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        qlist.innerHTML = '';
        var list = d.providers || [];
        if (!list.length) { qlist.innerHTML = '<p class="empty">Bağlı sağlayıcı yok.</p>'; return; }
        list.forEach(function (p) {
          var row = document.createElement('div'); row.className = 'list-row';
          var box = document.createElement('div');
          var title = document.createElement('span'); title.className = 'title';
          var dot = document.createElement('span');
          dot.className = 'dot' + (p.cooldown_active || p.enabled !== 1 ? ' dot-off' : '');
          title.appendChild(dot); title.appendChild(document.createTextNode(' ' + p.name));
          if (p.cooldown_active) {
            var badge = document.createElement('span'); badge.className = 'badge badge-red'; badge.textContent = 'Kota/Cooldown';
            title.appendChild(badge);
          }
          var sub = document.createElement('div'); sub.className = 'sub';
          var text;
          if (p.cooldown_active) {
            text = (p.cooldown_reason || 'Devre dışı').slice(0, 80) + ' · ' + (p.cooldown_until || '');
          } else if (p.upstream_remaining_requests !== null && p.upstream_remaining_requests !== undefined) {
            text = 'Upstream kalan: ' + p.upstream_remaining_requests + ' istek';
          } else if (p.remaining_est !== null && p.remaining_est !== undefined) {
            text = 'Kalan ~' + p.remaining_est + ' / ' + p.daily_limit + ' istek (bugün ' + p.today_requests + ' kullanıldı)';
          } else {
            text = 'Kota limiti bildirilmiyor · bugün ' + p.today_requests + ' istek';
          }
          if (p.avg_latency_ms !== null && p.avg_latency_ms !== undefined) {
            text += ' · ~' + (p.avg_latency_ms / 1000).toFixed(1) + ' sn';
          }
          sub.textContent = text;
          box.appendChild(title); box.appendChild(sub);
          if (p.daily_limit) {
            var pct = Math.min(100, Math.round((p.today_requests / Math.max(1, p.daily_limit)) * 100));
            var bar = document.createElement('div'); bar.className = 'quota-bar';
            var fill = document.createElement('div'); fill.className = 'quota-fill' + (pct >= 85 ? ' low' : '');
            fill.style.width = pct + '%'; bar.appendChild(fill); box.appendChild(bar);
          }
          row.appendChild(box); qlist.appendChild(row);
        });
      })
      .catch(function () { qlist.innerHTML = '<p class="empty">Kota bilgisi alınamadı.</p>'; });
  }

  // Satır işlem menüsü (3 nokta)
  function closeRowMenus() {
    document.querySelectorAll('[data-row-menu][aria-expanded="true"]').forEach(function (btn) {
      btn.setAttribute('aria-expanded', 'false');
      var menu = btn.parentElement.querySelector('[data-row-dropdown]');
      if (menu) menu.hidden = true;
    });
  }
  document.querySelectorAll('[data-row-menu]').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var wasOpen = btn.getAttribute('aria-expanded') === 'true';
      closeRowMenus();
      if (wasOpen) return;
      btn.setAttribute('aria-expanded', 'true');
      var menu = btn.parentElement.querySelector('[data-row-dropdown]');
      if (menu) {
        menu.hidden = false;
        menu.classList.remove('up');
        var panel = menu.closest('.panel');
        var limit = Math.min(window.innerHeight - 8, panel ? panel.getBoundingClientRect().bottom - 8 : window.innerHeight);
        if (menu.getBoundingClientRect().bottom > limit) menu.classList.add('up');
      }
    });
  });
  document.addEventListener('click', function (e) {
    if (!e.target.closest('.row-menu')) closeRowMenus();
  });

  // Görsel canlılık: hero üzerinde imleci takip eden ışık
  var motionHero = document.querySelector('.hero-art');
  if (motionHero) {
    motionHero.addEventListener('pointermove', function (e) {
      var r = motionHero.getBoundingClientRect();
      motionHero.style.setProperty('--mx', Math.round((e.clientX - r.left) / Math.max(1, r.width) * 100) + '%');
      motionHero.style.setProperty('--my', Math.round((e.clientY - r.top) / Math.max(1, r.height) * 100) + '%');
    });
  }
})();
