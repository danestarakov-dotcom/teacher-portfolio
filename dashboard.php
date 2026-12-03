<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';
session_name('USTAZ_PORTFOLIO_SESSION');
session_start();
get_db();
if (empty($_SESSION['teacher_id'])) {
    header('Location: auth.php?mode=login');
    exit;
}
?>
<!DOCTYPE html>
<html lang="kk">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Жеке кабинет — ҰстазПортфолио</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <header class="navbar">
    <div class="navbar-inner">
      <a href="index.php" class="brand">
        <span class="brand-mark">🎓</span>
        <span>ҰстазПортфолио</span>
      </a>
      <div class="nav-actions">
        <a href="index.php" class="btn btn-outline btn-sm">Каталог</a>
        <a id="navPublicLink" href="#" target="_blank" class="btn btn-primary btn-sm">Ашық портфолиом ↗</a>
        <button type="button" id="btnLogout" class="btn btn-danger btn-sm">Шығу</button>
      </div>
    </div>
  </header>

  <main class="container" style="padding-bottom:48px;">
    <section class="dash-banner">
      <div style="display:flex;gap:16px;align-items:center;flex-wrap:wrap;">
        <div id="dashAvatar"></div>
        <div>
          <h1 id="dashName" style="margin:0 0 4px;font-size:23px;">Жүктелуде...</h1>
          <div id="dashSub" style="color:#cbd5e1;font-size:14.5px;"></div>
          <div style="margin-top:6px;display:flex;gap:8px;flex-wrap:wrap;">
            <span id="dashVisBadge" class="badge badge-green">● Ашық жарияланған</span>
            <span id="dashViewsBadge" class="badge" style="background:rgba(255,255,255,0.14);color:#fff;">👁 0 қаралым</span>
          </div>
        </div>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <button type="button" id="btnCopyMyUrl" class="btn btn-sm" style="background:rgba(255,255,255,0.15);color:#fff;">📋 Сілтемені көшіру</button>
        <button type="button" id="btnAddItemTop" class="btn btn-sm" style="background:#14b8a6;color:#fff;">+ Материал қосу</button>
      </div>
    </section>

    <nav class="dash-tabs">
      <button type="button" class="dash-tab active" data-tab="items">📁 Портфолио материалдары (<span id="itemsCountBadge">0</span>)</button>
      <button type="button" class="dash-tab" data-tab="profile">👤 Жеке профильді өңдеу</button>
      <button type="button" class="dash-tab" data-tab="share">🔗 Бөлісу және Қауіпсіздік</button>
    </nav>

    <!-- TAB 1: PORTFOLIO ITEMS -->
    <section id="tab-items">
      <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:14px;flex-wrap:wrap;">
        <h2 style="margin:0;font-size:19px;">Менің жүктеген материалдарым</h2>
        <button type="button" id="btnOpenAddModal" class="btn btn-primary btn-sm">+ Жаңа жетістік / сертификат қосу</button>
      </div>
      <div id="dashItemsList" class="items-list"></div>
    </section>

    <!-- TAB 2: PROFILE EDITOR -->
    <section id="tab-profile" class="hidden">
      <div class="card">
        <h2 style="margin:0 0 16px;font-size:19px;">Мұғалім профилі</h2>
        <div id="profileMsg" class="alert hidden"></div>

        <!-- Avatar Upload -->
        <div style="display:flex;align-items:center;gap:16px;flex-wrap:wrap;padding-bottom:18px;margin-bottom:18px;border-bottom:1px solid var(--border);">
          <div id="editAvatarPreview"></div>
          <div>
            <div style="font-weight:700;margin-bottom:6px;">Профиль фотосуреті</div>
            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
              <input type="file" id="avatarFile" accept=".jpg,.jpeg,.png,.webp" style="font-size:13.5px;">
              <button type="button" id="btnUploadAvatar" class="btn btn-outline btn-sm">Фото жүктеу</button>
            </div>
            <small style="color:var(--ink-muted);display:block;margin-top:4px;">JPG, PNG немесе WEBP, макс. 5 МБ</small>
          </div>
        </div>

        <form id="profileForm">
          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="pFullName">Аты-жөні *</label>
              <input type="text" id="pFullName" class="form-control" required>
            </div>
            <div class="form-group">
              <label class="form-label" for="pSubject">Пәні *</label>
              <input type="text" id="pSubject" class="form-control" required>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="pCategory">Біліктілік санаты</label>
              <select id="pCategory" class="form-control">
                <?php foreach (TEACHER_CATEGORIES as $cat): ?>
                  <option value="<?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label" for="pExp">Еңбек өтілі (жыл)</label>
              <input type="number" id="pExp" class="form-control" min="0" max="70" value="0">
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="pSchool">Мектебі / Оқу орны</label>
              <input type="text" id="pSchool" class="form-control">
            </div>
            <div class="form-group">
              <label class="form-label" for="pCity">Қала / Облыс</label>
              <input type="text" id="pCity" class="form-control">
            </div>
          </div>

          <div class="form-group">
            <label class="form-label" for="pEducation">Білімі (ЖОО, мамандығы, бітірген жылы)</label>
            <input type="text" id="pEducation" class="form-control" placeholder="Мысалы: Әл-Фараби атындағы ҚазҰУ, Информатика (2018 ж.)">
          </div>

          <div class="form-group">
            <label class="form-label" for="pCredo">Педагогикалық кредо (ұстаным)</label>
            <input type="text" id="pCredo" class="form-control" placeholder="Қысқаша ұстанымыңыз...">
          </div>

          <div class="form-group">
            <label class="form-label" for="pBio">Өзім туралы (қысқаша өмірбаян және тәжірибе)</label>
            <textarea id="pBio" class="form-control" rows="4"></textarea>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label class="form-label" for="pPhone">Телефон (қалауыңызша)</label>
              <input type="text" id="pPhone" class="form-control" placeholder="+7 7XX XXX XX XX">
            </div>
            <div class="form-group">
              <label class="form-label" for="pTelegram">Telegram (қалауыңызша)</label>
              <input type="text" id="pTelegram" class="form-control" placeholder="@username">
            </div>
          </div>

          <div class="switch-row" style="margin-bottom:18px;">
            <div>
              <strong>Портфолионы басқа адамдарға ашық көрсету</strong>
              <div style="font-size:13px;color:var(--ink-muted);">Қосулы тұрса, кез келген адам каталогтан немесе сілтеме арқылы көре алады.</div>
            </div>
            <input type="checkbox" id="pIsPublic" checked>
          </div>

          <button type="submit" class="btn btn-primary btn-lg">Профильді сақтау</button>
        </form>
      </div>
    </section>

    <!-- TAB 3: SHARE & SECURITY -->
    <section id="tab-share" class="hidden">
      <div class="form-row">
        <div class="card" style="text-align:center;">
          <h2 style="margin:0 0 8px;font-size:19px;">Портфолиомен бөлісу (QR код)</h2>
          <p style="margin:0 0 16px;font-size:14px;color:var(--ink-muted);">
            Бұл QR кодты түйіндемеңізге немесе аттестаттау папкаңызға қоюға болады.
          </p>
          <div id="dashQrWrap" class="qr-box-inner"></div>
          <div id="dashPublicUrlText" style="font-size:13.5px;word-break:break-all;background:var(--primary-soft);color:var(--primary-dark);padding:10px;border-radius:10px;font-weight:700;margin-bottom:12px;"></div>
          <div style="display:flex;gap:8px;justify-content:center;flex-wrap:wrap;">
            <button type="button" id="btnShareCopy2" class="btn btn-primary btn-sm">📋 Сілтемені көшіру</button>
            <button type="button" id="btnDownloadQr" class="btn btn-outline btn-sm">⬇ QR PNG жүктеу</button>
          </div>
        </div>

        <div class="card">
          <h2 style="margin:0 0 14px;font-size:19px;">Құпия сөзді өзгерту</h2>
          <div id="passMsg" class="alert hidden"></div>
          <form id="passForm">
            <div class="form-group">
              <label class="form-label" for="curPass">Ағымдағы құпия сөз</label>
              <input type="password" id="curPass" class="form-control" required>
            </div>
            <div class="form-group">
              <label class="form-label" for="newPass">Жаңа құпия сөз (кемінде 6 таңба)</label>
              <input type="password" id="newPass" class="form-control" required minlength="6">
            </div>
            <button type="submit" class="btn btn-outline">Құпия сөзді жаңарту</button>
          </form>
        </div>
      </div>
    </section>
  </main>

  <!-- ADD / EDIT PORTFOLIO ITEM MODAL -->
  <div id="itemModal" class="modal-backdrop hidden">
    <div class="modal-card">
      <div class="modal-head">
        <h3 id="itemModalTitle" style="margin:0;font-size:18px;">Жаңа материал қосу</h3>
        <button type="button" id="btnCloseItemModal" class="btn btn-outline btn-sm">✕ Жабу</button>
      </div>
      <div id="itemModalErr" class="alert alert-error hidden"></div>
      <form id="itemForm">
        <input type="hidden" id="itemId" value="0">
        <div class="form-group">
          <label class="form-label" for="itemType">Бөлімі *</label>
          <select id="itemType" class="form-control">
            <?php foreach (PORTFOLIO_CATEGORIES as $k => $lbl): ?>
              <option value="<?= htmlspecialchars($k, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($lbl, ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label" for="itemTitle">Тақырыбы *</label>
          <input type="text" id="itemTitle" class="form-control" placeholder="Мысалы: Республикалық байқау — І орын дипломы" required>
        </div>
        <div class="form-group">
          <label class="form-label" for="itemDate">Күні немесе жылы</label>
          <input type="text" id="itemDate" class="form-control" placeholder="Мысалы: 2026-03 немесе 2026 ж.">
        </div>
        <div class="form-group">
          <label class="form-label" for="itemDesc">Толық сипаттамасы</label>
          <textarea id="itemDesc" class="form-control" placeholder="Марапат, курс немесе әдістемелік материал туралы қысқаша мәлімет..."></textarea>
        </div>
        <div class="form-group">
          <label class="form-label" for="itemFile">Файл тіркеу (сурет, сертификат, PDF, Word, PowerPoint)</label>
          <input type="file" id="itemFile" class="form-control" accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.ppt,.pptx">
          <small id="currentFileNote" style="color:var(--ink-muted);display:block;margin-top:5px;">Макс. 10 МБ (міндетті емес)</small>
        </div>
        <div style="display:flex;gap:10px;justify-content:flex-end;">
          <button type="button" id="btnCancelItem" class="btn btn-outline">Болдырмау</button>
          <button type="submit" id="btnSaveItem" class="btn btn-primary">Сақтау</button>
        </div>
      </form>
    </div>
  </div>

  <canvas id="qrCanvas" class="hidden"></canvas>

  <script src="assets/qrcode.js"></script>
  <script>
    const $ = (id) => document.getElementById(id);
    const CAT_ICONS = { achievement: '🏆', certificate: '📜', method: '📚', student: '🎓', article: '📰' };

    let state = { teacher: null, items: [], categories: {}, publicUrl: '' };

    function esc(str) {
      return String(str ?? '')
        .replace(/&/g, '&amp;').replace(/</g, '&lt;')
        .replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function initials(name) {
      const p = String(name || '').trim().split(/\s+/).filter(Boolean);
      if (!p.length) return 'Ұ';
      return p.length === 1 ? p[0].slice(0, 2).toUpperCase() : (p[0][0] + p[1][0]).toUpperCase();
    }

    function avatarHtml(t, cls = 'avatar') {
      return t.avatar_path
        ? `<img src="${esc(t.avatar_path)}" alt="${esc(t.full_name)}" class="${cls}">`
        : `<div class="${cls}">${esc(initials(t.full_name))}</div>`;
    }

    function switchTab(tab) {
      document.querySelectorAll('.dash-tab').forEach((b) => b.classList.toggle('active', b.dataset.tab === tab));
      ['items', 'profile', 'share'].forEach((n) => $('tab-' + n).classList.toggle('hidden', n !== tab));
    }
    document.querySelectorAll('.dash-tab').forEach((b) => b.addEventListener('click', () => switchTab(b.dataset.tab)));

    async function loadMe() {
      const res = await fetch('api.php?action=me');
      const data = await res.json();
      if (!data.authenticated) {
        window.location.href = 'auth.php?mode=login';
        return;
      }

      state.teacher = data.teacher;
      state.items = data.items || [];
      state.categories = data.categories || {};
      const t = data.teacher;

      const relUrl = `portfolio.php?slug=${encodeURIComponent(t.slug)}`;
      const origin = window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1'
        ? `${window.location.protocol}//${data.lan_ip}${window.location.port ? ':' + window.location.port : ''}`
        : window.location.origin;
      const basePath = window.location.pathname.replace(/[^/]*$/, '');
      state.publicUrl = origin + basePath + relUrl;

      $('navPublicLink').href = relUrl;
      $('dashAvatar').innerHTML = avatarHtml(t, 'avatar');
      $('editAvatarPreview').innerHTML = avatarHtml(t, 'avatar');
      $('dashName').textContent = t.full_name;
      $('dashSub').textContent = [t.subject, t.category, t.school, t.city].filter(Boolean).join(' • ');
      $('dashVisBadge').textContent = t.is_public ? '● Ашық жарияланған' : '● Жабық (тек сіз көресіз)';
      $('dashVisBadge').className = 'badge ' + (t.is_public ? 'badge-green' : 'badge-red');
      $('dashViewsBadge').textContent = `👁 ${t.views_count} қаралым`;
      $('itemsCountBadge').textContent = state.items.length;

      // Populate profile form
      $('pFullName').value = t.full_name || '';
      $('pSubject').value = t.subject || '';
      $('pCategory').value = t.category || 'Педагог';
      $('pExp').value = t.experience_years || 0;
      $('pSchool').value = t.school || '';
      $('pCity').value = t.city || '';
      $('pEducation').value = t.education || '';
      $('pCredo').value = t.credo || '';
      $('pBio').value = t.bio || '';
      $('pPhone').value = t.phone || '';
      $('pTelegram').value = t.telegram || '';
      $('pIsPublic').checked = !!t.is_public;

      // QR
      $('dashQrWrap').innerHTML = OfflineQR.toSVG(state.publicUrl, { quiet: 4 });
      $('dashPublicUrlText').textContent = state.publicUrl;

      renderDashItems();
    }

    function renderDashItems() {
      const wrap = $('dashItemsList');
      if (state.items.length === 0) {
        wrap.innerHTML = `
          <div class="card" style="text-align:center;padding:42px 20px;">
            <div style="font-size:38px;margin-bottom:8px;">📂</div>
            <h3 style="margin:0 0 6px;">Портфолиоңыз әзірге бос</h3>
            <p style="color:var(--ink-muted);margin:0 0 16px;">Сертификаттарыңызды, жетістіктеріңізді немесе сабақ жоспарларыңызды жүктеңіз.</p>
            <button type="button" class="btn btn-primary" onclick="openAddItemModal()">+ Алғашқы материалды қосу</button>
          </div>
        `;
        return;
      }

      wrap.innerHTML = state.items.map((it) => {
        const icon = CAT_ICONS[it.item_type] || '📌';
        const catLbl = state.categories[it.item_type] || it.item_type;
        const isImg = /\.(jpg|jpeg|png|webp|gif)$/i.test(it.file_path || '');
        const media = it.file_path
          ? (isImg
              ? `<div class="p-item-media"><img src="${esc(it.file_path)}" class="p-thumb" style="max-height:180px;"></div>`
              : `<div class="p-item-media"><a href="${esc(it.file_path)}" target="_blank" class="file-chip">📎 ${esc(it.file_name || 'Файлды ашу')} ↗</a></div>`)
          : '';
        return `
          <article class="p-item">
            <div class="p-item-head">
              <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                <span class="badge badge-teal">${icon} ${esc(catLbl)}</span>
                ${it.item_date ? `<span style="font-size:13px;color:var(--ink-muted);font-weight:600;">📅 ${esc(it.item_date)}</span>` : ''}
              </div>
              <div style="display:flex;gap:6px;">
                <button type="button" class="btn btn-outline btn-sm" onclick="openEditItem(${it.id})">Өңдеу</button>
                <button type="button" class="btn btn-ghost btn-sm" style="color:var(--danger);" onclick="deleteItem(${it.id})">Өшіру</button>
              </div>
            </div>
            <h3>${esc(it.title)}</h3>
            ${it.description ? `<p>${esc(it.description)}</p>` : ''}
            ${media}
          </article>
        `;
      }).join('');
    }

    // Item Modal
    window.openAddItemModal = function () {
      $('itemModalTitle').textContent = 'Жаңа материал қосу';
      $('itemId').value = '0';
      $('itemType').value = 'achievement';
      $('itemTitle').value = '';
      $('itemDate').value = new Date().toISOString().slice(0, 7);
      $('itemDesc').value = '';
      $('itemFile').value = '';
      $('currentFileNote').textContent = 'Макс. 10 МБ (JPG, PNG, PDF, DOCX, PPTX)';
      $('itemModalErr').classList.add('hidden');
      $('itemModal').classList.remove('hidden');
    };

    window.openEditItem = function (id) {
      const it = state.items.find((x) => Number(x.id) === Number(id));
      if (!it) return;
      $('itemModalTitle').textContent = 'Материалды өңдеу';
      $('itemId').value = it.id;
      $('itemType').value = it.item_type;
      $('itemTitle').value = it.title;
      $('itemDate').value = it.item_date || '';
      $('itemDesc').value = it.description || '';
      $('itemFile').value = '';
      $('currentFileNote').textContent = it.file_name
        ? `Қазіргі файл: ${it.file_name} (жаңа файл таңдасаңыз ауыстырылады)`
        : 'Макс. 10 МБ (міндетті емес)';
      $('itemModalErr').classList.add('hidden');
      $('itemModal').classList.remove('hidden');
    };

    $('btnAddItemTop').addEventListener('click', openAddItemModal);
    $('btnOpenAddModal').addEventListener('click', openAddItemModal);
    $('btnCloseItemModal').addEventListener('click', () => $('itemModal').classList.add('hidden'));
    $('btnCancelItem').addEventListener('click', () => $('itemModal').classList.add('hidden'));

    $('itemForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      $('itemModalErr').classList.add('hidden');
      const btn = $('btnSaveItem');
      btn.disabled = true;
      btn.textContent = 'Сақталуда...';

      const fd = new FormData();
      fd.append('id', $('itemId').value);
      fd.append('item_type', $('itemType').value);
      fd.append('title', $('itemTitle').value.trim());
      fd.append('item_date', $('itemDate').value.trim());
      fd.append('description', $('itemDesc').value.trim());
      if ($('itemFile').files[0]) {
        fd.append('file', $('itemFile').files[0]);
      }

      try {
        const res = await fetch('api.php?action=save_item', { method: 'POST', body: fd });
        const data = await res.json();
        if (!data.ok) {
          $('itemModalErr').textContent = data.error || 'Қате шықты.';
          $('itemModalErr').classList.remove('hidden');
          return;
        }
        $('itemModal').classList.add('hidden');
        await loadMe();
      } catch {
        $('itemModalErr').textContent = 'Сервермен байланыс үзілді.';
        $('itemModalErr').classList.remove('hidden');
      } finally {
        btn.disabled = false;
        btn.textContent = 'Сақтау';
      }
    });

    window.deleteItem = async function (id) {
      if (!confirm('Осы портфолио материалын өшіруді растайсыз ба?')) return;
      await fetch('api.php?action=delete_item', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id }),
      });
      await loadMe();
    };

    // Avatar Upload
    $('btnUploadAvatar').addEventListener('click', async () => {
      const f = $('avatarFile').files[0];
      if (!f) { alert('Алдымен фотосурет таңдаңыз.'); return; }
      const fd = new FormData();
      fd.append('avatar', f);
      const res = await fetch('api.php?action=upload_avatar', { method: 'POST', body: fd });
      const data = await res.json();
      const msg = $('profileMsg');
      msg.textContent = data.ok ? 'Профиль фотосуреті жаңартылды!' : (data.error || 'Қате.');
      msg.className = 'alert ' + (data.ok ? 'alert-success' : 'alert-error');
      if (data.ok) {
        $('avatarFile').value = '';
        await loadMe();
      }
    });

    // Profile Update
    $('profileForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const res = await fetch('api.php?action=update_profile', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          full_name: $('pFullName').value.trim(),
          subject: $('pSubject').value.trim(),
          category: $('pCategory').value,
          experience_years: Number($('pExp').value || 0),
          school: $('pSchool').value.trim(),
          city: $('pCity').value.trim(),
          education: $('pEducation').value.trim(),
          credo: $('pCredo').value.trim(),
          bio: $('pBio').value.trim(),
          phone: $('pPhone').value.trim(),
          telegram: $('pTelegram').value.trim(),
          is_public: $('pIsPublic').checked,
        }),
      });
      const data = await res.json();
      const msg = $('profileMsg');
      msg.textContent = data.ok ? 'Профиль деректері сәтті сақталды!' : (data.error || 'Қате.');
      msg.className = 'alert ' + (data.ok ? 'alert-success' : 'alert-error');
      if (data.ok) await loadMe();
    });

    // Password change
    $('passForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      const res = await fetch('api.php?action=change_password', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          current_password: $('curPass').value,
          new_password: $('newPass').value,
        }),
      });
      const data = await res.json();
      const msg = $('passMsg');
      msg.textContent = data.ok ? 'Құпия сөз сәтті жаңартылды!' : (data.error || 'Қате.');
      msg.className = 'alert ' + (data.ok ? 'alert-success' : 'alert-error');
      if (data.ok) { $('curPass').value = ''; $('newPass').value = ''; }
    });

    // Copy & QR Download
    async function copyMyUrl(btn) {
      try {
        await navigator.clipboard.writeText(state.publicUrl);
        const orig = btn.textContent;
        btn.textContent = '✓ Көшірілді';
        setTimeout(() => { btn.textContent = orig; }, 1600);
      } catch {
        prompt('Сілтемені көшіріңіз:', state.publicUrl);
      }
    }
    $('btnCopyMyUrl').addEventListener('click', (e) => copyMyUrl(e.currentTarget));
    $('btnShareCopy2').addEventListener('click', (e) => copyMyUrl(e.currentTarget));

    $('btnDownloadQr').addEventListener('click', () => {
      const c = $('qrCanvas');
      OfflineQR.drawCanvas(c, state.publicUrl, 600);
      const a = document.createElement('a');
      a.download = `portfolio-${state.teacher?.slug || 'qr'}.png`;
      a.href = c.toDataURL('image/png');
      a.click();
    });

    $('btnLogout').addEventListener('click', async () => {
      await fetch('api.php?action=logout');
      window.location.href = 'index.php';
    });

    loadMe();
  </script>
</body>
</html>
