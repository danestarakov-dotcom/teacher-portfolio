<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';
session_name('USTAZ_PORTFOLIO_SESSION');
session_start();
get_db();
$loggedIn = !empty($_SESSION['teacher_id']);
?>
<!DOCTYPE html>
<html lang="kk">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ҰстазПортфолио — Мұғалімдердің ашық портфолио порталы</title>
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
        <?php if ($loggedIn): ?>
          <a href="dashboard.php" class="btn btn-primary">👤 Менің кабинетім</a>
        <?php else: ?>
          <a href="auth.php?mode=login" class="btn btn-outline">Кіру</a>
          <a href="auth.php?mode=register" class="btn btn-primary">+ Тіркелу және портфолио салу</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <section class="hero">
    <div class="container">
      <div class="hero-content">
        <h1>Мұғалімдердің жеке электронды портфолио порталы</h1>
        <p>
          Жетістіктеріңізді, сертификаттарыңызды, сабақ жоспарларыңыз бен ғылыми мақалаларыңызды бір жерге жинаңыз.
          Әріптестер, мектеп басшылығы және аттестаттау комиссиясы портфолиоңызды ашық сілтеме арқылы кез келген уақытта көре алады.
        </p>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
          <?php if ($loggedIn): ?>
            <a href="dashboard.php" class="btn btn-primary btn-lg" style="background:#14b8a6;">Портфолионы өңдеу →</a>
          <?php else: ?>
            <a href="auth.php?mode=register" class="btn btn-primary btn-lg" style="background:#14b8a6;">Тегін тіркелу →</a>
          <?php endif; ?>
          <a href="#directory" class="btn btn-lg" style="background:rgba(255,255,255,0.12);color:#fff;border-color:rgba(255,255,255,0.22);">Мұғалімдерді қарау ↓</a>
        </div>

        <div class="hero-stats">
          <div>
            <div id="statTeachers" class="hero-stat-num">0</div>
            <div class="hero-stat-lbl">Ашық мұғалім портфолиосы</div>
          </div>
          <div>
            <div id="statItems" class="hero-stat-num">0</div>
            <div class="hero-stat-lbl">Жүктелген жетістіктер мен материалдар</div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <main id="directory" class="container">
    <div class="filter-bar">
      <input type="text" id="searchInput" class="form-control" placeholder="Мұғалімнің аты-жөні, мектебі, қаласы немесе пәні...">
      <select id="subjectFilter" class="form-control">
        <option value="">Барлық пәндер</option>
      </select>
      <select id="categoryFilter" class="form-control">
        <option value="">Барлық санаттар</option>
        <?php foreach (TEACHER_CATEGORIES as $cat): ?>
          <option value="<?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?></option>
        <?php endforeach; ?>
      </select>
      <button type="button" id="btnResetFilters" class="btn btn-outline">Тазалау</button>
    </div>

    <div class="section-head">
      <h2 style="margin:0;font-size:22px;">Мұғалімдер портфолиолары</h2>
      <span id="resultCount" style="font-size:14px;color:var(--ink-muted);">Жүктелуде...</span>
    </div>

    <div id="teachersGrid" class="teachers-grid"></div>
  </main>

  <footer class="footer">
    <div class="container">
      © <?= date('Y') ?> <strong>ҰстазПортфолио</strong> — Мұғалімдердің ашық цифрлық портфолио платформасы
    </div>
  </footer>

  <script>
    const $ = (id) => document.getElementById(id);

    function esc(str) {
      return String(str ?? '')
        .replace(/&/g, '&amp;').replace(/</g, '&lt;')
        .replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function initials(name) {
      const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
      if (parts.length === 0) return 'Ұ';
      if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
      return (parts[0][0] + parts[1][0]).toUpperCase();
    }

    let subjectsPopulated = false;

    async function loadTeachers() {
      const params = new URLSearchParams({
        action: 'teachers',
        q: $('searchInput').value.trim(),
        subject: $('subjectFilter').value,
        category: $('categoryFilter').value,
      });

      const res = await fetch('api.php?' + params.toString());
      const data = await res.json();
      if (!data.ok) return;

      $('statTeachers').textContent = data.stats.teachers;
      $('statItems').textContent = data.stats.items;

      if (!subjectsPopulated) {
        const sel = $('subjectFilter');
        data.subjects.forEach((s) => {
          const opt = document.createElement('option');
          opt.value = s;
          opt.textContent = s;
          sel.appendChild(opt);
        });
        subjectsPopulated = true;
      }

      const list = data.teachers || [];
      $('resultCount').textContent = `Табылды: ${list.length} мұғалім`;

      const grid = $('teachersGrid');
      if (list.length === 0) {
        grid.innerHTML = `
          <div class="card" style="grid-column:1/-1;text-align:center;padding:42px 20px;">
            <div style="font-size:36px;margin-bottom:8px;">🔍</div>
            <h3 style="margin:0 0 6px;">Сұраныс бойынша портфолио табылмады</h3>
            <p style="color:var(--ink-muted);margin:0;">Іздеу сөзін өзгертіп көріңіз немесе жаңа мұғалім ретінде тіркеліңіз.</p>
          </div>
        `;
        return;
      }

      grid.innerHTML = list.map((t) => {
        const avatarHtml = t.avatar_path
          ? `<img src="${esc(t.avatar_path)}" alt="${esc(t.full_name)}" class="avatar">`
          : `<div class="avatar">${esc(initials(t.full_name))}</div>`;

        return `
          <article class="teacher-card">
            <div class="teacher-card-top">
              ${avatarHtml}
              <div style="min-width:0;">
                <h3 class="teacher-name">${esc(t.full_name)}</h3>
                <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:5px;">
                  ${t.subject ? `<span class="badge badge-teal">${esc(t.subject)}</span>` : ''}
                  ${t.category ? `<span class="badge badge-gold">${esc(t.category)}</span>` : ''}
                </div>
              </div>
            </div>

            ${t.school ? `<div class="teacher-meta">🏫 ${esc(t.school)}${t.city ? ', ' + esc(t.city) : ''}</div>` : (t.city ? `<div class="teacher-meta">📍 ${esc(t.city)}</div>` : '')}
            ${t.experience_years > 0 ? `<div class="teacher-meta">⏳ Еңбек өтілі: ${t.experience_years} жыл</div>` : ''}
            ${t.credo ? `<div class="teacher-credo">«${esc(t.credo)}»</div>` : ''}

            <div class="teacher-card-foot">
              <span style="font-size:13px;color:var(--ink-muted);">
                📁 ${t.items_count ?? 0} материал • 👁 ${t.views_count}
              </span>
              <a href="portfolio.php?slug=${encodeURIComponent(t.slug)}" class="btn btn-primary btn-sm">
                Портфолионы көру →
              </a>
            </div>
          </article>
        `;
      }).join('');
    }

    let debounceTimer = null;
    $('searchInput').addEventListener('input', () => {
      clearTimeout(debounceTimer);
      debounceTimer = setTimeout(loadTeachers, 220);
    });
    $('subjectFilter').addEventListener('change', loadTeachers);
    $('categoryFilter').addEventListener('change', loadTeachers);
    $('btnResetFilters').addEventListener('click', () => {
      $('searchInput').value = '';
      $('subjectFilter').value = '';
      $('categoryFilter').value = '';
      loadTeachers();
    });

    loadTeachers();
  </script>
</body>
</html>
