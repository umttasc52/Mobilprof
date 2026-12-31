/* SuperFreeAPI — Yönetim paneli script dosyası (kullanıcı tarafından bağımsız) */
(function () {
  'use strict';

  // Model listesi filtresi
  document.querySelectorAll('[data-filter-target]').forEach(function (input) {
    input.addEventListener('input', function () {
      var target = document.querySelector(input.getAttribute('data-filter-target'));
      if (!target) return;
      var q = input.value.trim().toLocaleLowerCase('tr');
      target.querySelectorAll('[data-search]').forEach(function (row) {
        var hay = (row.getAttribute('data-search') || '').toLocaleLowerCase('tr');
        row.classList.toggle('hidden', q !== '' && hay.indexOf(q) === -1);
      });
      target.querySelectorAll('[data-provider-accordion]').forEach(function (acc) {
        if (q === '') { acc.open = false; return; }
        if (acc.querySelector('[data-search]:not(.hidden)')) acc.open = true;
      });
    });
  });

  // Silme onayı (window.confirm yerine sayfa içi)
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

  // Soldan açılır menü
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

  // Sağ üst profil açılır menüsü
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

  // CSS/JS önbelleğini yenile
  document.querySelectorAll('[data-refresh-assets]').forEach(function (refreshBtn) {
    refreshBtn.addEventListener('click', function () {
      var ts = String(Date.now());
      document.cookie = 'sf_assets_v=' + ts + '; path=/; max-age=31536000; SameSite=Lax';
      var url = new URL(location.href);
      url.searchParams.set('_cv', ts);
      location.replace(url.toString());
    });
  });

  // Görsel canlılık: admin art üzerinde imleci takip eden ışık
  var motionArt = document.querySelector('.admin-art');
  if (motionArt) {
    motionArt.addEventListener('pointermove', function (e) {
      var r = motionArt.getBoundingClientRect();
      motionArt.style.setProperty('--mx', Math.round((e.clientX - r.left) / Math.max(1, r.width) * 100) + '%');
      motionArt.style.setProperty('--my', Math.round((e.clientY - r.top) / Math.max(1, r.height) * 100) + '%');
    });
  }

  // KPI sayaç animasyonu (yumuşak artış)
  var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (!reduceMotion) {
    document.querySelectorAll('.kpi strong').forEach(function (el) {
      var target = parseInt((el.textContent || '').replace(/[^0-9]/g, ''), 10);
      if (isNaN(target) || target <= 0) return;
      var started = null;
      var dur = 650;
      function tick(ts) {
        if (started === null) started = ts;
        var p = Math.min(1, (ts - started) / dur);
        el.textContent = String(Math.round(target * (1 - Math.pow(1 - p, 3))));
        if (p < 1) window.requestAnimationFrame(tick);
      }
      el.textContent = '0';
      window.requestAnimationFrame(tick);
    });
  }
})();
