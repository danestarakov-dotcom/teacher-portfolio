<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

session_name('USTAZ_PORTFOLIO_SESSION');
session_start();

$pdo = get_db();
$action = $_GET['action'] ?? '';

function json_out(array $data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function read_json_body(): array {
    $raw = file_get_contents('php://input');
    if (!$raw) return [];
    $dec = json_decode($raw, true);
    return is_array($dec) ? $dec : [];
}

function require_teacher(): int {
    $id = (int)($_SESSION['teacher_id'] ?? 0);
    if ($id <= 0) {
        json_out(['ok' => false, 'error' => 'Жүйеге кіру қажет.'], 401);
    }
    return $id;
}

function public_teacher_dto(array $row): array {
    return [
        'id'               => (int)$row['id'],
        'slug'             => $row['slug'],
        'full_name'        => $row['full_name'],
        'subject'          => $row['subject'],
        'category'         => $row['category'],
        'school'           => $row['school'],
        'city'             => $row['city'],
        'experience_years' => (int)$row['experience_years'],
        'education'        => $row['education'],
        'credo'            => $row['credo'],
        'bio'              => $row['bio'],
        'phone'            => $row['phone'],
        'telegram'         => $row['telegram'],
        'email'            => $row['email'],
        'avatar_path'      => $row['avatar_path'],
        'is_public'        => (int)$row['is_public'] === 1,
        'views_count'      => (int)$row['views_count'],
        'items_count'      => isset($row['items_count']) ? (int)$row['items_count'] : null,
        'created_at'       => $row['created_at'],
    ];
}

try {
    switch ($action) {
        // ---------- PUBLIC ENDPOINTS ----------

        case 'teachers': {
            $q = trim((string)($_GET['q'] ?? ''));
            $subject = trim((string)($_GET['subject'] ?? ''));
            $category = trim((string)($_GET['category'] ?? ''));

            $sql = '
                SELECT t.*, (SELECT COUNT(*) FROM portfolio_items pi WHERE pi.teacher_id = t.id) AS items_count
                FROM teachers t
                WHERE t.is_public = 1
            ';
            $params = [];
            if ($q !== '') {
                $sql .= ' AND (LOWER(t.full_name) LIKE LOWER(:q) OR LOWER(t.subject) LIKE LOWER(:q) OR LOWER(t.school) LIKE LOWER(:q) OR LOWER(t.city) LIKE LOWER(:q))';
                $params[':q'] = '%' . $q . '%';
            }
            if ($subject !== '') {
                $sql .= ' AND t.subject = :subj';
                $params[':subj'] = $subject;
            }
            if ($category !== '') {
                $sql .= ' AND t.category = :cat';
                $params[':cat'] = $category;
            }
            $sql .= ' ORDER BY t.id DESC';

            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll();

            $subjects = $pdo->query('SELECT DISTINCT subject FROM teachers WHERE is_public = 1 AND subject != "" ORDER BY subject ASC')->fetchAll(PDO::FETCH_COLUMN);
            $totalTeachers = (int)$pdo->query('SELECT COUNT(*) FROM teachers WHERE is_public = 1')->fetchColumn();
            $totalItems = (int)$pdo->query('SELECT COUNT(*) FROM portfolio_items pi JOIN teachers t ON t.id = pi.teacher_id WHERE t.is_public = 1')->fetchColumn();

            json_out([
                'ok'       => true,
                'teachers' => array_map('public_teacher_dto', $rows),
                'subjects' => $subjects,
                'stats'    => [
                    'teachers' => $totalTeachers,
                    'items'    => $totalItems,
                ],
            ]);
        }

        case 'portfolio': {
            $slug = trim((string)($_GET['slug'] ?? ''));
            $id = (int)($_GET['id'] ?? 0);

            if ($slug !== '') {
                $stmt = $pdo->prepare('SELECT * FROM teachers WHERE slug = :s LIMIT 1');
                $stmt->execute([':s' => $slug]);
            } elseif ($id > 0) {
                $stmt = $pdo->prepare('SELECT * FROM teachers WHERE id = :id LIMIT 1');
                $stmt->execute([':id' => $id]);
            } else {
                json_out(['ok' => false, 'error' => 'Мұғалім көрсетілмеген.'], 400);
            }

            $teacher = $stmt->fetch();
            $viewerId = (int)($_SESSION['teacher_id'] ?? 0);
            if (!$teacher || ((int)$teacher['is_public'] !== 1 && (int)$teacher['id'] !== $viewerId)) {
                json_out(['ok' => false, 'error' => 'Портфолио табылмады немесе жабық.'], 404);
            }

            // Increment views for external visitors
            if ($viewerId !== (int)$teacher['id']) {
                $pdo->prepare('UPDATE teachers SET views_count = views_count + 1 WHERE id = :id')
                    ->execute([':id' => $teacher['id']]);
                $teacher['views_count'] = (int)$teacher['views_count'] + 1;
            }

            $itemsStmt = $pdo->prepare('SELECT * FROM portfolio_items WHERE teacher_id = :tid ORDER BY item_date DESC, id DESC');
            $itemsStmt->execute([':tid' => $teacher['id']]);
            $items = $itemsStmt->fetchAll();

            json_out([
                'ok'         => true,
                'teacher'    => public_teacher_dto($teacher),
                'items'      => $items,
                'categories' => PORTFOLIO_CATEGORIES,
                'is_owner'   => ($viewerId === (int)$teacher['id']),
            ]);
        }

        // ---------- AUTH ENDPOINTS ----------

        case 'register': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                json_out(['ok' => false, 'error' => 'POST сұранысы қажет.'], 405);
            }
            $b = read_json_body();
            $fullName = trim((string)($b['full_name'] ?? ''));
            $email    = mb_strtolower(trim((string)($b['email'] ?? '')), 'UTF-8');
            $password = (string)($b['password'] ?? '');
            $subject  = trim((string)($b['subject'] ?? ''));
            $category = trim((string)($b['category'] ?? 'Педагог'));
            $school   = trim((string)($b['school'] ?? ''));
            $city     = trim((string)($b['city'] ?? ''));

            if (mb_strlen($fullName) < 3) {
                json_out(['ok' => false, 'error' => 'Аты-жөніңізді толық жазыңыз (кемінде 3 таңба).'], 400);
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                json_out(['ok' => false, 'error' => 'Жарамды Email мекенжайын енгізіңіз.'], 400);
            }
            if (mb_strlen($password) < 6) {
                json_out(['ok' => false, 'error' => 'Құпия сөз кемінде 6 таңбадан тұруы керек.'], 400);
            }
            if ($subject === '') {
                json_out(['ok' => false, 'error' => 'Сабақ беретін пәніңізді көрсетіңіз.'], 400);
            }
            if (!in_array($category, TEACHER_CATEGORIES, true)) {
                $category = 'Педагог';
            }

            $chk = $pdo->prepare('SELECT id FROM teachers WHERE email = :e LIMIT 1');
            $chk->execute([':e' => $email]);
            if ($chk->fetch()) {
                json_out(['ok' => false, 'error' => 'Бұл Email бұрын тіркелген. Кіру бөлімін қолданыңыз.'], 409);
            }

            $slug = make_slug($pdo, $fullName);
            $stmt = $pdo->prepare('
                INSERT INTO teachers (slug, email, password_hash, full_name, subject, category, school, city, is_public, created_at)
                VALUES (:slug, :email, :hash, :name, :subj, :cat, :school, :city, 1, :created)
            ');
            $stmt->execute([
                ':slug'    => $slug,
                ':email'   => $email,
                ':hash'    => password_hash($password, PASSWORD_DEFAULT),
                ':name'    => $fullName,
                ':subj'    => $subject,
                ':cat'     => $category,
                ':school'  => $school,
                ':city'    => $city,
                ':created' => date('Y-m-d H:i:s'),
            ]);

            $newId = (int)$pdo->lastInsertId();
            session_regenerate_id(true);
            $_SESSION['teacher_id'] = $newId;

            json_out(['ok' => true, 'id' => $newId, 'slug' => $slug]);
        }

        case 'login': {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                json_out(['ok' => false, 'error' => 'POST сұранысы қажет.'], 405);
            }
            $b = read_json_body();
            $email = mb_strtolower(trim((string)($b['email'] ?? '')), 'UTF-8');
            $password = (string)($b['password'] ?? '');

            $stmt = $pdo->prepare('SELECT * FROM teachers WHERE email = :e LIMIT 1');
            $stmt->execute([':e' => $email]);
            $teacher = $stmt->fetch();

            if (!$teacher || !password_verify($password, $teacher['password_hash'])) {
                json_out(['ok' => false, 'error' => 'Email немесе құпия сөз қате.'], 401);
            }

            session_regenerate_id(true);
            $_SESSION['teacher_id'] = (int)$teacher['id'];

            json_out(['ok' => true, 'slug' => $teacher['slug']]);
        }

        case 'logout': {
            $_SESSION = [];
            session_destroy();
            json_out(['ok' => true]);
        }

        case 'me': {
            $tid = (int)($_SESSION['teacher_id'] ?? 0);
            if ($tid <= 0) {
                json_out(['ok' => true, 'authenticated' => false]);
            }
            $stmt = $pdo->prepare('SELECT * FROM teachers WHERE id = :id');
            $stmt->execute([':id' => $tid]);
            $teacher = $stmt->fetch();
            if (!$teacher) {
                json_out(['ok' => true, 'authenticated' => false]);
            }
            $itemsStmt = $pdo->prepare('SELECT * FROM portfolio_items WHERE teacher_id = :tid ORDER BY item_date DESC, id DESC');
            $itemsStmt->execute([':tid' => $tid]);

            json_out([
                'ok'            => true,
                'authenticated' => true,
                'teacher'       => public_teacher_dto($teacher),
                'items'         => $itemsStmt->fetchAll(),
                'categories'    => PORTFOLIO_CATEGORIES,
                'lan_ip'        => detect_lan_ip(),
            ]);
        }

        // ---------- TEACHER CABINET PROTECTED ENDPOINTS ----------

        case 'update_profile': {
            $tid = require_teacher();
            $b = read_json_body();

            $fullName = trim((string)($b['full_name'] ?? ''));
            $subject  = trim((string)($b['subject'] ?? ''));
            $category = trim((string)($b['category'] ?? 'Педагог'));
            $school   = trim((string)($b['school'] ?? ''));
            $city     = trim((string)($b['city'] ?? ''));
            $exp      = max(0, min(70, (int)($b['experience_years'] ?? 0)));
            $edu      = trim((string)($b['education'] ?? ''));
            $credo    = trim((string)($b['credo'] ?? ''));
            $bio      = trim((string)($b['bio'] ?? ''));
            $phone    = trim((string)($b['phone'] ?? ''));
            $telegram = trim((string)($b['telegram'] ?? ''));
            $isPublic = !empty($b['is_public']) ? 1 : 0;

            if (mb_strlen($fullName) < 3) {
                json_out(['ok' => false, 'error' => 'Аты-жөніңіз кемінде 3 таңба болуы керек.'], 400);
            }
            if (!in_array($category, TEACHER_CATEGORIES, true)) {
                $category = 'Педагог';
            }

            $stmt = $pdo->prepare('
                UPDATE teachers
                SET full_name = :name, subject = :subj, category = :cat, school = :school, city = :city,
                    experience_years = :exp, education = :edu, credo = :credo, bio = :bio,
                    phone = :phone, telegram = :tg, is_public = :pub
                WHERE id = :id
            ');
            $stmt->execute([
                ':name' => $fullName, ':subj' => $subject, ':cat' => $category,
                ':school' => $school, ':city' => $city, ':exp' => $exp,
                ':edu' => $edu, ':credo' => $credo, ':bio' => $bio,
                ':phone' => $phone, ':tg' => $telegram, ':pub' => $isPublic, ':id' => $tid,
            ]);

            json_out(['ok' => true]);
        }

        case 'upload_avatar': {
            $tid = require_teacher();
            if (empty($_FILES['avatar'])) {
                json_out(['ok' => false, 'error' => 'Фотосурет таңдалмаған.'], 400);
            }

            $cur = $pdo->prepare('SELECT avatar_path FROM teachers WHERE id = :id');
            $cur->execute([':id' => $tid]);
            $oldPath = (string)$cur->fetchColumn();

            $saved = save_uploaded_file($_FILES['avatar'], ['jpg', 'jpeg', 'png', 'webp'], 5242880);
            $pdo->prepare('UPDATE teachers SET avatar_path = :p WHERE id = :id')
                ->execute([':p' => $saved['path'], ':id' => $tid]);

            if ($oldPath !== '') {
                delete_local_upload($oldPath);
            }

            json_out(['ok' => true, 'avatar_path' => $saved['path']]);
        }

        case 'save_item': {
            $tid = require_teacher();
            $id    = (int)($_POST['id'] ?? 0);
            $type  = trim((string)($_POST['item_type'] ?? 'achievement'));
            $title = trim((string)($_POST['title'] ?? ''));
            $desc  = trim((string)($_POST['description'] ?? ''));
            $date  = trim((string)($_POST['item_date'] ?? ''));

            if (!array_key_exists($type, PORTFOLIO_CATEGORIES)) {
                $type = 'achievement';
            }
            if (mb_strlen($title) < 2) {
                json_out(['ok' => false, 'error' => 'Материал тақырыбын жазыңыз.'], 400);
            }

            $fileInfo = null;
            if (!empty($_FILES['file']) && ($_FILES['file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $fileInfo = save_uploaded_file(
                    $_FILES['file'],
                    ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx', 'ppt', 'pptx'],
                    10485760
                );
            }

            if ($id > 0) {
                $chk = $pdo->prepare('SELECT * FROM portfolio_items WHERE id = :id AND teacher_id = :tid');
                $chk->execute([':id' => $id, ':tid' => $tid]);
                $existing = $chk->fetch();
                if (!$existing) {
                    json_out(['ok' => false, 'error' => 'Материал табылмады.'], 404);
                }

                $filePath = $existing['file_path'];
                $fileName = $existing['file_name'];
                $fileMime = $existing['file_mime'];

                if ($fileInfo !== null) {
                    if ($filePath !== '') {
                        delete_local_upload($filePath);
                    }
                    $filePath = $fileInfo['path'];
                    $fileName = $fileInfo['name'];
                    $fileMime = $fileInfo['mime'];
                }

                $upd = $pdo->prepare('
                    UPDATE portfolio_items
                    SET item_type = :type, title = :title, description = :desc, item_date = :dt,
                        file_path = :fp, file_name = :fn, file_mime = :fm
                    WHERE id = :id AND teacher_id = :tid
                ');
                $upd->execute([
                    ':type' => $type, ':title' => $title, ':desc' => $desc, ':dt' => $date,
                    ':fp' => $filePath, ':fn' => $fileName, ':fm' => $fileMime,
                    ':id' => $id, ':tid' => $tid,
                ]);
                json_out(['ok' => true, 'id' => $id]);
            }

            $ins = $pdo->prepare('
                INSERT INTO portfolio_items (teacher_id, item_type, title, description, item_date, file_path, file_name, file_mime, created_at)
                VALUES (:tid, :type, :title, :desc, :dt, :fp, :fn, :fm, :created)
            ');
            $ins->execute([
                ':tid'     => $tid,
                ':type'    => $type,
                ':title'   => $title,
                ':desc'    => $desc,
                ':dt'      => $date,
                ':fp'      => $fileInfo['path'] ?? '',
                ':fn'      => $fileInfo['name'] ?? '',
                ':fm'      => $fileInfo['mime'] ?? '',
                ':created' => date('Y-m-d H:i:s'),
            ]);
            json_out(['ok' => true, 'id' => (int)$pdo->lastInsertId()]);
        }

        case 'delete_item': {
            $tid = require_teacher();
            $b = read_json_body();
            $id = (int)($b['id'] ?? 0);

            $chk = $pdo->prepare('SELECT file_path FROM portfolio_items WHERE id = :id AND teacher_id = :tid');
            $chk->execute([':id' => $id, ':tid' => $tid]);
            $row = $chk->fetch();
            if (!$row) {
                json_out(['ok' => false, 'error' => 'Материал табылмады.'], 404);
            }

            if (!empty($row['file_path'])) {
                delete_local_upload($row['file_path']);
            }
            $pdo->prepare('DELETE FROM portfolio_items WHERE id = :id AND teacher_id = :tid')
                ->execute([':id' => $id, ':tid' => $tid]);
            json_out(['ok' => true]);
        }

        case 'change_password': {
            $tid = require_teacher();
            $b = read_json_body();
            $cur = (string)($b['current_password'] ?? '');
            $next = (string)($b['new_password'] ?? '');

            if (mb_strlen($next) < 6) {
                json_out(['ok' => false, 'error' => 'Жаңа құпия сөз кемінде 6 таңба болуы керек.'], 400);
            }
            $stmt = $pdo->prepare('SELECT password_hash FROM teachers WHERE id = :id');
            $stmt->execute([':id' => $tid]);
            $hash = (string)$stmt->fetchColumn();
            if (!password_verify($cur, $hash)) {
                json_out(['ok' => false, 'error' => 'Ағымдағы құпия сөз қате.'], 400);
            }
            $pdo->prepare('UPDATE teachers SET password_hash = :h WHERE id = :id')
                ->execute([':h' => password_hash($next, PASSWORD_DEFAULT), ':id' => $tid]);
            json_out(['ok' => true]);
        }

        default:
            json_out(['ok' => false, 'error' => 'Белгісіз сұраныс.'], 404);
    }
} catch (Throwable $e) {
    json_out(['ok' => false, 'error' => $e->getMessage()], 500);
}
