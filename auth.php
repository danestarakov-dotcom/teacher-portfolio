<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';
session_name('USTAZ_PORTFOLIO_SESSION');
session_start();
get_db();
if (!empty($_SESSION['teacher_id'])) {
    header('Location: dashboard.php');
    exit;
}
$mode = ($_GET['mode'] ?? 'register') === 'login' ? 'login' : 'register';
?>
<!DOCTYPE html>
<html lang="kk">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Кіру / Тіркелу — ҰстазПортфолио</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <header class="navbar">
    <div class="navbar-inner">
      <a href="index.php" class="brand">
        <span class="brand-mark">🎓</span>
        <span>ҰстазПортфолио</span>
      </a>
      <a href="index.php" class="btn btn-outline btn-sm">← Мұғалімдер каталогы</a>
    </div>
  </header>

  <main class="auth-wrap">
    <div class="card">
      <div class="auth-tabs">
        <button type="button" id="tabRegister" class="auth-tab <?= $mode === 'register' ? 'active' : '' ?>">Тіркелу</button>
        <button type="button" id="tabLogin" class="auth-tab <?= $mode === 'login' ? 'active' : '' ?>">Кіру</button>
      </div>

      <div id="authError" class="alert alert-error hidden"></div>

      <!-- REGISTER FORM -->
      <form id="registerForm" class="<?= $mode === 'register' ? '' : 'hidden' ?>">
        <h2 style="margin:0 0 6px;font-size:21px;">Жаңа мұғалім тіркелуі</h2>
        <p style="margin:0 0 18px;font-size:14px;color:var(--ink-muted);">
          Тіркелген соң жеке портфолиоңыз бірден ашық каталогта жарияланады және материалдар жүктей аласыз.
        </p>

        <div class="form-group">
          <label class="form-label" for="regName">Аты-жөніңіз *</label>
          <input type="text" id="regName" class="form-control" placeholder="Мысалы: Асқар Берікұлы Сәбитов" required minlength="3">
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="regEmail">Email *</label>
            <input type="email" id="regEmail" class="form-control" placeholder="ustaz@mail.kz" required>
          </div>
          <div class="form-group">
            <label class="form-label" for="regPass">Құпия сөз * (кемінде 6 таңба)</label>
            <input type="password" id="regPass" class="form-control" placeholder="••••••••" required minlength="6">
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="regSubject">Пәніңіз *</label>
            <input type="text" id="regSubject" class="form-control" placeholder="Мысалы: Информатика" required>
          </div>
          <div class="form-group">
            <label class="form-label" for="regCategory">Біліктілік санаты</label>
            <select id="regCategory" class="form-control">
              <?php foreach (TEACHER_CATEGORIES as $cat): ?>
                <option value="<?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label class="form-label" for="regSchool">Мектеп / Оқу орны</label>
            <input type="text" id="regSchool" class="form-control" placeholder="Мысалы: №12 орта мектеп">
          </div>
          <div class="form-group">
            <label class="form-label" for="regCity">Қала / Облыс</label>
            <input type="text" id="regCity" class="form-control" placeholder="Мысалы: Алматы">
          </div>
        </div>

        <button type="submit" id="btnRegister" class="btn btn-primary btn-lg btn-block">Тіркелу және кабинетке кіру →</button>
      </form>

      <!-- LOGIN FORM -->
      <form id="loginForm" class="<?= $mode === 'login' ? '' : 'hidden' ?>">
        <h2 style="margin:0 0 6px;font-size:21px;">Жеке кабинетке кіру</h2>
        <p style="margin:0 0 18px;font-size:14px;color:var(--ink-muted);">
          Портфолиоңызды толықтыру және басқару үшін Email мен құпия сөзіңізді енгізіңіз.
        </p>

        <div class="form-group">
          <label class="form-label" for="logEmail">Email</label>
          <input type="email" id="logEmail" class="form-control" placeholder="ustaz@mail.kz" required>
        </div>
        <div class="form-group">
          <label class="form-label" for="logPass">Құпия сөз</label>
          <input type="password" id="logPass" class="form-control" placeholder="••••••••" required>
        </div>

        <button type="submit" id="btnLogin" class="btn btn-primary btn-lg btn-block">Кіру</button>

        <div class="alert alert-info" style="margin-top:16px;margin-bottom:0;font-size:13px;">
          <strong>Демо-аккаунт (тексеру үшін):</strong> <code>aigul@example.kz</code> / <code>ustaz123</code>
        </div>
      </form>
    </div>
  </main>

  <script>
    const $ = (id) => document.getElementById(id);

    function setMode(m) {
      $('authError').classList.add('hidden');
      const isReg = m === 'register';
      $('tabRegister').classList.toggle('active', isReg);
      $('tabLogin').classList.toggle('active', !isReg);
      $('registerForm').classList.toggle('hidden', !isReg);
      $('loginForm').classList.toggle('hidden', isReg);
    }

    $('tabRegister').addEventListener('click', () => setMode('register'));
    $('tabLogin').addEventListener('click', () => setMode('login'));

    function showErr(msg) {
      $('authError').textContent = msg;
      $('authError').classList.remove('hidden');
    }

    $('registerForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      $('authError').classList.add('hidden');
      const btn = $('btnRegister');
      btn.disabled = true;
      btn.textContent = 'Тіркелуде...';
      try {
        const res = await fetch('api.php?action=register', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            full_name: $('regName').value.trim(),
            email: $('regEmail').value.trim(),
            password: $('regPass').value,
            subject: $('regSubject').value.trim(),
            category: $('regCategory').value,
            school: $('regSchool').value.trim(),
            city: $('regCity').value.trim(),
          }),
        });
        const data = await res.json();
        if (!data.ok) {
          showErr(data.error || 'Тіркелу кезінде қате шықты.');
          return;
        }
        window.location.href = 'dashboard.php';
      } catch {
        showErr('Сервермен байланыс үзілді.');
      } finally {
        btn.disabled = false;
        btn.textContent = 'Тіркелу және кабинетке кіру →';
      }
    });

    $('loginForm').addEventListener('submit', async (e) => {
      e.preventDefault();
      $('authError').classList.add('hidden');
      const btn = $('btnLogin');
      btn.disabled = true;
      btn.textContent = 'Кіруде...';
      try {
        const res = await fetch('api.php?action=login', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            email: $('logEmail').value.trim(),
            password: $('logPass').value,
          }),
        });
        const data = await res.json();
        if (!data.ok) {
          showErr(data.error || 'Кіру мүмкін болмады.');
          return;
        }
        window.location.href = 'dashboard.php';
      } catch {
        showErr('Сервермен байланыс үзілді.');
      } finally {
        btn.disabled = false;
        btn.textContent = 'Кіру';
      }
    });
  </script>
</body>
</html>
