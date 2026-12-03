<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Almaty');

const DATA_DIR   = __DIR__ . DIRECTORY_SEPARATOR . 'data';
const UPLOAD_DIR = __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
const DB_PATH    = DATA_DIR . DIRECTORY_SEPARATOR . 'portfolio.sqlite';

const PORTFOLIO_CATEGORIES = [
    'achievement' => 'Жетістіктер мен марапаттар',
    'certificate' => 'Сертификаттар мен курстар',
    'method'      => 'Әдістемелік материалдар',
    'student'     => 'Оқушылар жетістігі',
    'article'     => 'Мақалалар мен баяндамалар',
];

const TEACHER_CATEGORIES = [
    'Педагог-шебер',
    'Педагог-зерттеуші',
    'Педагог-сарапшы',
    'Педагог-модератор',
    'Педагог',
];

function get_db(): PDO {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    if (!is_dir(DATA_DIR)) {
        mkdir(DATA_DIR, 0777, true);
    }
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0777, true);
    }

    $pdo = new PDO('sqlite:' . DB_PATH, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT            => 5,
    ]);
    $pdo->exec('PRAGMA journal_mode = WAL;');
    $pdo->exec('PRAGMA foreign_keys = ON;');

    init_schema($pdo);
    return $pdo;
}

function init_schema(PDO $pdo): void {
    $pdo->exec('
        CREATE TABLE IF NOT EXISTS teachers (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            slug TEXT UNIQUE NOT NULL,
            email TEXT UNIQUE NOT NULL,
            password_hash TEXT NOT NULL,
            full_name TEXT NOT NULL,
            subject TEXT NOT NULL DEFAULT "",
            category TEXT NOT NULL DEFAULT "Педагог",
            school TEXT NOT NULL DEFAULT "",
            city TEXT NOT NULL DEFAULT "",
            experience_years INTEGER NOT NULL DEFAULT 0,
            education TEXT NOT NULL DEFAULT "",
            credo TEXT NOT NULL DEFAULT "",
            bio TEXT NOT NULL DEFAULT "",
            phone TEXT NOT NULL DEFAULT "",
            telegram TEXT NOT NULL DEFAULT "",
            avatar_path TEXT NOT NULL DEFAULT "",
            is_public INTEGER NOT NULL DEFAULT 1,
            views_count INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS portfolio_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            teacher_id INTEGER NOT NULL,
            item_type TEXT NOT NULL DEFAULT "achievement",
            title TEXT NOT NULL,
            description TEXT NOT NULL DEFAULT "",
            item_date TEXT NOT NULL DEFAULT "",
            file_path TEXT NOT NULL DEFAULT "",
            file_name TEXT NOT NULL DEFAULT "",
            file_mime TEXT NOT NULL DEFAULT "",
            created_at TEXT NOT NULL,
            FOREIGN KEY (teacher_id) REFERENCES teachers(id) ON DELETE CASCADE
        );
    ');

    $count = (int)$pdo->query('SELECT COUNT(*) FROM teachers')->fetchColumn();
    if ($count === 0) {
        seed_demo_teachers($pdo);
    }
}

function make_slug(PDO $pdo, string $name): string {
    $map = [
        'а'=>'a','ә'=>'a','б'=>'b','в'=>'v','г'=>'g','ғ'=>'g','д'=>'d','е'=>'e','ё'=>'e',
        'ж'=>'zh','з'=>'z','и'=>'i','й'=>'y','к'=>'k','қ'=>'q','л'=>'l','м'=>'m','н'=>'n',
        'ң'=>'n','о'=>'o','ө'=>'o','п'=>'p','р'=>'r','с'=>'s','т'=>'t','у'=>'u','ұ'=>'u',
        'ү'=>'u','ф'=>'f','х'=>'h','һ'=>'h','ц'=>'ts','ч'=>'ch','ш'=>'sh','щ'=>'sh',
        'ъ'=>'','ы'=>'y','і'=>'i','ь'=>'','э'=>'e','ю'=>'yu','я'=>'ya',
    ];
    $lower = mb_strtolower(trim($name), 'UTF-8');
    $trans = strtr($lower, $map);
    $slug = preg_replace('/[^a-z0-9]+/', '-', $trans) ?? '';
    $slug = trim($slug, '-');
    if ($slug === '') {
        $slug = 'ustaz';
    }

    $base = $slug;
    $n = 1;
    $check = $pdo->prepare('SELECT id FROM teachers WHERE slug = :s LIMIT 1');
    while (true) {
        $check->execute([':s' => $slug]);
        if (!$check->fetch()) {
            return $slug;
        }
        $n++;
        $slug = $base . '-' . $n;
    }
}

function seed_demo_teachers(PDO $pdo): void {
    $now = date('Y-m-d H:i:s');

    $tStmt = $pdo->prepare('
        INSERT INTO teachers (
            slug, email, password_hash, full_name, subject, category, school, city,
            experience_years, education, credo, bio, phone, telegram, avatar_path, is_public, views_count, created_at
        ) VALUES (
            :slug, :email, :hash, :name, :subj, :cat, :school, :city,
            :exp, :edu, :credo, :bio, :phone, :tg, "", 1, :views, :created
        )
    ');

    $iStmt = $pdo->prepare('
        INSERT INTO portfolio_items (
            teacher_id, item_type, title, description, item_date, file_path, file_name, file_mime, created_at
        ) VALUES (
            :tid, :type, :title, :desc, :dt, "", "", "", :created
        )
    ');

    // Demo Teacher 1
    $tStmt->execute([
        ':slug'    => 'aigul-serikkyzy',
        ':email'   => 'aigul@example.kz',
        ':hash'    => password_hash('ustaz123', PASSWORD_DEFAULT),
        ':name'    => 'Айгүл Серікқызы Нұрпейісова',
        ':subj'    => 'Информатика',
        ':cat'     => 'Педагог-зерттеуші',
        ':school'  => '№45 мектеп-гимназиясы',
        ':city'    => 'Астана',
        ':exp'     => 11,
        ':edu'     => 'Л.Н. Гумилев атындағы ЕҰУ, «Информатика» мамандығы (2015 ж.)',
        ':credo'   => 'Цифрлық дәуірде әр оқушыны ойлануға және жаңа нәрсе жасауға шабыттандыру.',
        ':bio'     => 'Информатика пәнінен 11 жылдық еңбек өтілі бар педагог-зерттеуші. Python бағдарламалау, веб-әзірлеу және деректер базасы (SQL, PHP) бағыттары бойынша авторлық элективті курстар жүргізеді.',
        ':phone'   => '+7 701 000 11 22',
        ':tg'      => '@aigul_it_teacher',
        ':views'   => 128,
        ':created' => $now,
    ]);
    $t1 = (int)$pdo->lastInsertId();

    $t1Items = [
        ['achievement', '«Үздік информатика пәні мұғалімі» қалалық байқауы — І орын', 'Астана қаласы білім басқармасының I дәрежелі дипломы. Авторлық интерактивті сабақ платформасы ұсынылды.', '2025-11'],
        ['certificate', '«Өрлеу» БАҰО — Заманауи веб-технологиялар және ЖИ құралдары (72 сағат)', 'Педагогтердің цифрлық құзыреттілігін арттыру курсынан сәтті өткені туралы сертификат.', '2025-08'],
        ['method', '10-сыныпқа арналған «SQL және PHP формалары» практикум жинағы', 'Оқушыларға деректер базасымен жұмыс істеуді үйрететін 12 зертханалық жұмыс пен QR-тест жинағы.', '2026-02'],
        ['student', 'Республикалық информатика олимпиадасы — 2 жүлдегер', '11-сынып оқушылары Д. Ерланов (II орын) және А. Қасымова (III орын) дайындалды.', '2026-03'],
    ];
    foreach ($t1Items as $it) {
        $iStmt->execute([
            ':tid' => $t1, ':type' => $it[0], ':title' => $it[1], ':desc' => $it[2], ':dt' => $it[3], ':created' => $now,
        ]);
    }

    // Demo Teacher 2
    $tStmt->execute([
        ':slug'    => 'daulet-armanuly',
        ':email'   => 'daulet@example.kz',
        ':hash'    => password_hash('ustaz123', PASSWORD_DEFAULT),
        ':name'    => 'Дәулет Арманұлы Төлеуов',
        ':subj'    => 'Математика',
        ':cat'     => 'Педагог-шебер',
        ':school'  => 'Дарынды балаларға арналған №9 лицей',
        ':city'    => 'Алматы',
        ':exp'     => 15,
        ':edu'     => 'Әл-Фараби атындағы ҚазҰУ, «Математика» магистрі (2011 ж.)',
        ':credo'   => 'Математика — ақыл-ойдың тәртібі мен сұлулығы.',
        ':bio'     => 'Олимпиадалық математика және ҰБТ-ға даярлау бағытындағы тәжірибелі педагог-шебер. 20-дан астам республикалық және халықаралық олимпиада жүлдегерлерінің жетекшісі.',
        ':phone'   => '+7 707 000 33 44',
        ':tg'      => '@daulet_math',
        ':views'   => 214,
        ':created' => $now,
    ]);
    $t2 = (int)$pdo->lastInsertId();

    $t2Items = [
        ['achievement', 'ҚР Оқу-ағарту министрлігінің «Құрмет грамотасы»', 'Білім беру саласындағы ерекше еңбегі мен дарынды оқушыларды тәрбиелегені үшін марапатталды.', '2025-10'],
        ['article', '«Олимпиадалық есептерді шешудегі инвариант әдісі» ғылыми мақаласы', '«Математика және физика» республикалық ғылыми-әдістемелік журналында жарияланды.', '2025-05'],
        ['method', '9–11 сыныптарға арналған тригонометрия және теңсіздіктер бойынша авторлық бағдарлама', 'Мектептің әдістемелік кеңесінде бекітіліп, қалалық деңгейде таратылды.', '2026-01'],
    ];
    foreach ($t2Items as $it) {
        $iStmt->execute([
            ':tid' => $t2, ':type' => $it[0], ':title' => $it[1], ':desc' => $it[2], ':dt' => $it[3], ':created' => $now,
        ]);
    }
}

function save_uploaded_file(array $file, array $allowedExts, int $maxBytes = 10485760): array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Файлды жүктеу кезінде қате шықты.');
    }
    if (($file['size'] ?? 0) > $maxBytes) {
        throw new RuntimeException('Файл өлшемі тым үлкен (макс. ' . round($maxBytes / 1048576) . ' МБ).');
    }

    $origName = basename((string)($file['name'] ?? 'file'));
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) {
        throw new RuntimeException('Рұқсат етілмеген файл түрі. Рұқсат етілгендер: ' . implode(', ', $allowedExts));
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string)$finfo->file($file['tmp_name']);

    $safeName = date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    $destPath = UPLOAD_DIR . DIRECTORY_SEPARATOR . $safeName;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        throw new RuntimeException('Файлды сақтау мүмкін болмады.');
    }

    return [
        'path' => 'uploads/' . $safeName,
        'name' => $origName,
        'mime' => $mime,
    ];
}

function delete_local_upload(string $relPath): void {
    if ($relPath === '' || !str_starts_with($relPath, 'uploads/')) {
        return;
    }
    $full = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relPath);
    if (is_file($full)) {
        @unlink($full);
    }
}

function detect_lan_ip(): string {
    $host = gethostname();
    if ($host !== false) {
        $ips = @gethostbynamel($host);
        if (is_array($ips)) {
            foreach ($ips as $ip) {
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
                    && $ip !== '127.0.0.1'
                    && !str_starts_with($ip, '169.254.')) {
                    return $ip;
                }
            }
        }
    }
    $httpHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return explode(':', $httpHost)[0] ?: 'localhost';
}
