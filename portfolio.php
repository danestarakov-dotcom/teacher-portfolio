<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';
session_name('USTAZ_PORTFOLIO_SESSION');
session_start();
get_db();
$loggedIn = !empty($_SESSION['teacher_id']);
$slug = trim((string)($_GET['slug'] ?? ''));
$id = (int)($_GET['id'] ?? 0);
?>
<!DOCTYPE html>
<html lang="kk">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Мұғалім портфолиосы — ҰстазПортфолио</title>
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
        <a href="index.php" class="btn btn-outline btn-sm">← Барлық мұғалімдер</a>
        <?php if ($loggedIn): ?>
          <a href="dashboard.php" class="btn btn-primary btn-sm">👤 Менің кабинетім</a>
        <?php else: ?>
          <a href="auth.php?mode=register" class="btn btn-primary btn-sm">+ Өз портфолиоңды жаса</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <div id="notFoundView" class="container hidden" style="padding:60px 18px;text-align:center;">
    <div class="card" style="max-width:520px;margin:0 auto;">
      <div style="font-size:44px;margin-bottom:10px;">📄</div>
      <h2 style="margin:0 0 8px;">Портфолио табылмады</h2>
      <p id="notFoundText" style="color:var(--ink-muted);margin:0 0 20px;">Бұл мұғалімнің портфолиосы жоқ немесе жеке режимде жабық тұр.</p>
      <a href="index.php" class="btn btn-primary">Басты бетке оралу</a>
    </div>
  </div>

  <div id="portfolioView" class="hidden">
    <section class="profile-banner">
      <div class="container">
        <div class="profile-header-grid">
          <div id="avatarHolder"></div>
          <div class="profile-info">
            <div id="profileBadges" class="profile-badges"></div>
            <h1 id="profileName"></h1>
            <div id="profileSchool" class="profile-sub"></div>
            <div id="profileCredo" style="font-style:italic;color:#99f6e4;margin-top:8px;font-size:15.5px;"></div>

            <div class="profile-actions">
              <button type="button" id="btnShareLink" class="btn btn-sm" style="background:rgba(255,255,255,0.16);color:#fff;">🔗 Сілтемені көшіру</button>
              <button type="button" id="btnShowQr" class="btn btn-sm" style="background:rgba(255,255,255,0.16);color:#fff;">📱 QR код</button>
              <a id="btnEditOwn" href="dashboard.php" class="btn btn-sm hidden" style="background:#14b8a6;color:#fff;">✏ Портфолионы өңдеу</a>
            </div>
          </div>
        </div>
      </div>
    </section>

    <main class="container">
      <div class="portfolio-layout">
        <!-- Sidebar -->
        <aside>
          <div class="card sidebar-block">
            <h3 style="margin:0 0 10px;font-size:16.5px;">Мұғалім туралы</h3>
            <p id="profileBio" style="margin:0 0 14px;font-size:14px;color:var(--ink-muted);white-space:pre-line;"></p>
            <ul id="profileInfoList" class="info-list"></ul>
          </div>

          <div id="contactCard" class="card sidebar-block hidden">
            <h3 style="margin:0 0 10px;font-size:16.5px;">Байланыс</h3>
            <ul id="contactList" class="info-list"></ul>
          </div>
        </aside>

        <!-- Main Portfolio Items -->
        <section>
          <div id="catPills" class="cat-pills"></div>
          <div id="itemsList" class="items-list"></div>
        </section>
      </div>
    </main>
  </div>

  <!-- QR Modal -->
  <div id="qrModal" class="modal-backdrop hidden">
    <div class="modal-card" style="max-width:400px;text-align:center;">
      <div class="modal-head">
        <h3 style="margin:0;font-size:17px;">Портфолио QR коды</h3>
        <button type="button" id="btnCloseQr" class="btn btn-outline btn-sm">✕</button>
      </div>
      <div id="qrWrap" class="qr-box-inner"></div>
      <div id="qrUrlText" style="font-size:13px;word-break:break-all;color:var(--ink-muted);margin-bottom:14px;"></div>
      <button type="button" id="btnCopyFromQr" class="btn btn-primary btn-block btn-sm">📋 Сілтемені көшіру</button>
    </div>
  </div>

  <!-- Image Lightbox -->
  <div id="lightboxModal" class="modal-backdrop hidden">
    <img id="lightboxImg" src="" alt="Сурет" class="lightbox-img">
  </div>

  <footer class="footer">
    <div class="container">
      © <?= date('Y') ?> <strong>ҰстазПортфолио</strong>
    </div>
  </footer>

  <script src="assets/qrcode.js"></script>
  <script>
    const SLUG = <?= json_encode($slug, JSON_UNESCAPED_UNICODE) ?>;
    const TEACHER_ID = <?= $id ?>;
    const $ = (id) => document.getElementById(id);

    const CAT_ICONS = {
      achievement: '🏆',
      certificate: '📜',
      method: '📚',
      student: '🎓',
      article: '📰',
    };

    let state = { teacher: null, items: [], categories: {}, activeCat: 'all' };

    function esc(str) {
      return String(str ?? '')
        .replace(/&/g, '&amp;').replace(/</g, '&lt;')
        .replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function initials(name) {
      const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
      if (parts.length === 0) return 'Ұ';
      return parts.length === 1 ? parts[0].slice(0, 2).toUpperCase() : (parts[0][0] + parts[1][0]).toUpperCase();
    }

    function isImagePath(path, mime) {
      if (mime && mime.startsWith('image/')) return true;
      return /\.(jpg|jpeg|png|webp|gif)$/i.test(path || '');
    }

    async function loadPortfolio() {
      const qs = SLUG ? `slug=${encodeURIComponent(SLUG)}` : `id=${TEACHER_ID}`;
      const res = await fetch('api.php?action=portfolio&' + qs);
      const data = await res.json();

      if (!data.ok) {
        $('notFoundText').textContent = data.error || 'Портфолио табылмады.';
        $('notFoundView').classList.remove('hidden');
        return;
      }

      state.teacher = data.teacher;
      state.items = data.items || [];
      state.categories = data.categories || {};
      const t = data.teacher;

      document.title = `${t.full_name} — Портфолио`;
      $('portfolioView').classList.remove('hidden');

      $('avatarHolder').innerHTML = t.avatar_path
        ? `<img src="${esc(t.avatar_path)}" alt="${esc(t.full_name)}" class="avatar avatar-lg">`
        : `<div class="avatar avatar-lg">${esc(initials(t.full_name))}</div>`;

      $('profileBadges').innerHTML = `
        ${t.subject ? `<span class="badge badge-teal">${esc(t.subject)}</span>` : ''}
        ${t.category ? `<span class="badge badge-gold">${esc(t.category)}</span>` : ''}
        <span class="badge" style="background:rgba(255,255,255,0.14);color:#fff;">👁 ${t.views_count} қаралым</span>
      `;
      $('profileName').textContent = t.full_name;
      $('profileSchool').textContent = [t.school, t.city].filter(Boolean).join(' • ');
      $('profileCredo').textContent = t.credo ? `«${t.credo}»` : '';

      if (data.is_owner) {
        $('btnEditOwn').classList.remove('hidden');
      }

      $('profileBio').textContent = t.bio || 'Қысқаша өмірбаян әлі толтырылмаған.';

      const infoRows = [];
      if (t.subject) infoRows.push(['Пәні', t.subject]);
      if (t.category) infoRows.push(['Біліктілік санаты', t.category]);
      if (t.experience_years > 0) infoRows.push(['Еңбек өтілі', `${t.experience_years} жыл`]);
      if (t.education) infoRows.push(['Білімі', t.education]);
      if (t.school) infoRows.push(['Жұмыс орны', t.school]);
      if (t.city) infoRows.push(['Қала / Облыс', t.city]);

      $('profileInfoList').innerHTML = infoRows.map(([k, v]) => `
        <li><span class="info-key">${esc(k)}</span>${esc(v)}</li>
      `).join('');

      const contacts = [];
      if (t.email) contacts.push(['Email', t.email]);
      if (t.phone) contacts.push(['Телефон', t.phone]);
      if (t.telegram) contacts.push(['Telegram', t.telegram]);
      if (contacts.length > 0) {
        $('contactCard').classList.remove('hidden');
        $('contactList').innerHTML = contacts.map(([k, v]) => `
          <li><span class="info-key">${esc(k)}</span>${esc(v)}</li>
        `).join('');
      }

      renderCategoryPills();
      renderItems();
    }

    function renderCategoryPills() {
      const counts = { all: state.items.length };
      state.items.forEach((it) => {
        counts[it.item_type] = (counts[it.item_type] || 0) + 1;
      });

      const pills = [['all', `Барлығы (${counts.all})`]];
      Object.entries(state.categories).forEach(([key, label]) => {
        if (counts[key]) {
          pills.push([key, `${CAT_ICONS[key] || '📌'} ${label} (${counts[key]})`]);
        }
      });

      const wrap = $('catPills');
      wrap.innerHTML = pills.map(([k, lbl]) => `
        <button type="button" class="cat-pill ${state.activeCat === k ? 'active' : ''}" data-cat="${k}">${esc(lbl)}</button>
      `).join('');

      wrap.querySelectorAll('.cat-pill').forEach((btn) => {
        btn.addEventListener('click', () => {
          state.activeCat = btn.dataset.cat;
          renderCategoryPills();
          renderItems();
        });
      });
    }

    function renderItems() {
      const list = state.activeCat === 'all'
        ? state.items
        : state.items.filter((x) => x.item_type === state.activeCat);

      const wrap = $('itemsList');
      if (list.length === 0) {
        wrap.innerHTML = `
          <div class="card" style="text-align:center;padding:38px 20px;color:var(--ink-muted);">
            Бұл бөлімге материалдар әлі жүктелмеген.
          </div>
        `;
        return;
      }

      wrap.innerHTML = list.map((it) => {
        const catName = state.categories[it.item_type] || it.item_type;
        const icon = CAT_ICONS[it.item_type] || '📌';
        let mediaHtml = '';
        if (it.file_path) {
          if (isImagePath(it.file_path, it.file_mime)) {
            mediaHtml = `
              <div class="p-item-media">
                <img src="${esc(it.file_path)}" alt="${esc(it.title)}" class="p-thumb" onclick="openLightbox('${esc(it.file_path)}')">
              </div>
            `;
          } else {
            mediaHtml = `
              <div class="p-item-media">
                <a href="${esc(it.file_path)}" target="_blank" class="file-chip">
                  📎 ${esc(it.file_name || 'Құжатты ашу / жүктеу')} ↗
                </a>
              </div>
            `;
          }
        }
        return `
          <article class="p-item">
            <div class="p-item-head">
              <span class="badge badge-teal">${icon} ${esc(catName)}</span>
              ${it.item_date ? `<span style="font-size:13px;color:var(--ink-muted);font-weight:600;">📅 ${esc(it.item_date)}</span>` : ''}
            </div>
            <h3>${esc(it.title)}</h3>
            ${it.description ? `<p>${esc(it.description)}</p>` : ''}
            ${mediaHtml}
          </article>
        `;
      }).join('');
    }

    window.openLightbox = function (src) {
      $('lightboxImg').src = src;
      $('lightboxModal').classList.remove('hidden');
    };
    $('lightboxModal').addEventListener('click', () => $('lightboxModal').classList.add('hidden'));

    async function copyPortfolioUrl(btn) {
      const url = window.location.href;
      try {
        await navigator.clipboard.writeText(url);
        const orig = btn.textContent;
        btn.textContent = '✓ Сілтеме көшірілді';
        setTimeout(() => { btn.textContent = orig; }, 1600);
      } catch {
        prompt('Сілтемені көшіріңіз:', url);
      }
    }

    $('btnShareLink').addEventListener('click', (e) => copyPortfolioUrl(e.currentTarget));
    $('btnCopyFromQr').addEventListener('click', (e) => copyPortfolioUrl(e.currentTarget));

    $('btnShowQr').addEventListener('click', () => {
      const url = window.location.href;
      $('qrWrap').innerHTML = OfflineQR.toSVG(url, { quiet: 4 });
      $('qrUrlText').textContent = url;
      $('qrModal').classList.remove('hidden');
    });
    $('btnCloseQr').addEventListener('click', () => $('qrModal').classList.add('hidden'));
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        $('qrModal').classList.add('hidden');
        $('lightboxModal').classList.add('hidden');
      }
    });

    loadPortfolio();
  </script>
</body>
</html>
