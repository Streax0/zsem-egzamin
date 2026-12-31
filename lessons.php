<?php
require_once 'config/db.php';
require_once 'includes/session.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

startSecureSession();
requireLogin();
ensurePlatformEnhancements($pdo);

// Prevent caching of this page to force latest JavaScript/CSS to load
if (!headers_sent()) {
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("Cache-Control: post-check=0, pre-check=0", false);
    header("Pragma: no-cache");
    header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");
}

$userId = (int)($_SESSION['user_id'] ?? 0);
$role = $_SESSION['role'] ?? 'user';
$canCreateLesson = in_array($role, ['teacher', 'admin', 'dyrektor'], true);
$qualifications = ['general' => 'Ogólne', 'INF.02' => 'INF.02', 'INF.03' => 'INF.03', 'INF.04' => 'INF.04', 'INF.07' => 'INF.07', 'INF.08' => 'INF.08'];
$types = ['lesson' => 'Lekcja', 'homework' => 'Zadanie domowe'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCsrfToken($_POST['csrf_token'] ?? '', 'lessons')) {
        setSessionMessage('error', 'Nieprawidłowy token CSRF.');
        redirect('lessons.php');
    }
    $action = $_POST['action'] ?? 'create';
    if ($action === 'archive' && $canCreateLesson) {
        $lessonId = (int)($_POST['lesson_id'] ?? 0);
        $stmt = $pdo->prepare("UPDATE lessons SET status = 'archived' WHERE id = ? AND teacher_id = ?");
        $stmt->execute([$lessonId, $userId]);
        setSessionMessage('success', 'Lekcja została zarchiwizowana.');
        redirect('lessons.php');
    }
    if ($action === 'toggle_pdf_download' && $canCreateLesson) {
        $lessonId = (int)($_POST['lesson_id'] ?? 0);
        $stmt = $pdo->prepare("SELECT teacher_id FROM lessons WHERE id = ? LIMIT 1");
        $stmt->execute([$lessonId]);
        $lessonTeacherId = (int)$stmt->fetchColumn();

        $isAdmin = in_array($role, ['admin', 'dyrektor'], true);
        if ($lessonTeacherId > 0 && ($lessonTeacherId === $userId || $isAdmin)) {
            $jsonPath = __DIR__ . '/pdf/lesson_' . $lessonId . '.json';
            $meta = readJsonMetadata($jsonPath);

            $currentAllowed = (int)($meta['pdf_download_allowed'] ?? 0);
            $newAllowed = $currentAllowed === 1 ? 0 : 1;
            $meta['pdf_download_allowed'] = $newAllowed;

            writeJsonMetadata($jsonPath, $meta);

            $lessonHasPdfColumns = dbColumnExists($pdo, 'lessons', 'pdf_path')
                && dbColumnExists($pdo, 'lessons', 'pdf_filename')
                && dbColumnExists($pdo, 'lessons', 'pdf_download_allowed');
            if ($lessonHasPdfColumns) {
                try {
                    $updateStmt = $pdo->prepare('UPDATE lessons SET pdf_download_allowed = ? WHERE id = ?');
                    $updateStmt->execute([$newAllowed, $lessonId]);
                } catch (Throwable $e) {
                    error_log('Failed to toggle PDF download in DB: ' . $e->getMessage());
                }
            }
            setSessionMessage('success', 'Ustawienia pobierania PDF zostały zaktualizowane.');
        } else {
            setSessionMessage('error', 'Brak uprawnień do edycji tej lekcji.');
        }
        redirect('lessons.php');
    }
    if ($action === 'create' && $canCreateLesson) {
        $title = trim((string)($_POST['title'] ?? ''));
        $body = trim((string)($_POST['body'] ?? ''));
        $qualification = $_POST['qualification'] ?? 'general';
        $lessonType = $_POST['lesson_type'] ?? 'lesson';
        $dueRaw = trim((string)($_POST['due_at'] ?? ''));
        $pdfDownloadAllowed = isset($_POST['pdf_download_allowed']) ? 1 : 0;
        $pdfFile = $_FILES['pdf_file'] ?? null;
        $errors = [];
        if ($title === '' || mb_strlen($title, 'UTF-8') > 160) $errors[] = 'Tytuł jest wymagany i może mieć maksymalnie 160 znaków.';
        if ($body === '' || countWordsUtf8($body) > 1000) $errors[] = 'Treść lekcji jest wymagana i może mieć maksymalnie 1000 słów.';
        if (!array_key_exists($qualification, $qualifications)) $qualification = 'general';
        if (!array_key_exists($lessonType, $types)) $lessonType = 'lesson';
        if (containsProfanity($title) || containsProfanity($body)) $errors[] = 'Treść zawiera niedozwolone słowa.';
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM lessons WHERE teacher_id = ? AND status = 'published'");
        $countStmt->execute([$userId]);
        if ((int)$countStmt->fetchColumn() >= 50) $errors[] = 'Limit aktywnych lekcji dla nauczyciela wynosi 50.';
        $dueAt = null;
        if ($dueRaw !== '') {
            $ts = strtotime($dueRaw);
            if ($ts === false) $errors[] = 'Nieprawidłowy termin zadania.';
            else $dueAt = date('Y-m-d H:i:s', $ts);
        }        // Normalize multiple or single PDF upload (max 3 files, max 10 MB each, magic bytes %PDF-)
        $uploadedPdfList = [];
        if (!empty($_FILES['pdf_files']) && is_array($_FILES['pdf_files']['name'])) {
            $fCount = count($_FILES['pdf_files']['name']);
            for ($i = 0; $i < $fCount; $i++) {
                if (($_FILES['pdf_files']['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $uploadedPdfList[] = [
                    'name' => $_FILES['pdf_files']['name'][$i],
                    'type' => $_FILES['pdf_files']['type'][$i] ?? '',
                    'tmp_name' => $_FILES['pdf_files']['tmp_name'][$i],
                    'error' => $_FILES['pdf_files']['error'][$i],
                    'size' => $_FILES['pdf_files']['size'][$i],
                ];
            }
        } elseif (!empty($_FILES['pdf_file']) && ($_FILES['pdf_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $uploadedPdfList[] = $_FILES['pdf_file'];
        }

        if (count($uploadedPdfList) > 3) {
            $errors[] = 'Możesz dodać maksymalnie 3 pliki PDF do jednej lekcji.';
        }

        foreach ($uploadedPdfList as $pIdx => $fItem) {
            $itemNum = $pIdx + 1;
            $origName = trim((string)$fItem['name']);
            $tmpName = $fItem['tmp_name'];
            $errCode = $fItem['error'] ?? UPLOAD_ERR_OK;
            $fSize = (int)($fItem['size'] ?? 0);

            if ($errCode !== UPLOAD_ERR_OK) {
                $errors[] = "Błąd przesyłania pliku PDF #{$itemNum} ({$origName}).";
                continue;
            }
            if (!is_uploaded_file($tmpName)) {
                $errors[] = "Nieprawidłowy plik PDF #{$itemNum}.";
                continue;
            }
            if ($fSize > 10 * 1024 * 1024) {
                $errors[] = "Plik PDF #{$itemNum} ({$origName}) przekracza dopuszczalny limit 10 MB.";
                continue;
            }
            $ext = getUploadedFileExtension($origName);
            if ($ext !== 'pdf') {
                $errors[] = "Plik #{$itemNum} ({$origName}) musi posiadać rozszerzenie .pdf.";
                continue;
            }

            // MIME type check
            $mimeType = '';
            if (function_exists('finfo_open')) {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mimeType = finfo_file($finfo, $tmpName);
                finfo_close($finfo);
            }
            if ($mimeType !== '' && $mimeType !== 'application/pdf') {
                $errors[] = "Plik #{$itemNum} ({$origName}) ma nieprawidłowy typ MIME ({$mimeType}). Wymagany application/pdf.";
                continue;
            }

            // Magic bytes verification: %PDF- (0x25 0x50 0x44 0x46 0x2D)
            $fh = @fopen($tmpName, 'rb');
            $magic = $fh ? fread($fh, 5) : '';
            if ($fh) fclose($fh);
            if ($magic !== '%PDF-') {
                $errors[] = "Plik #{$itemNum} ({$origName}) nie jest prawidłowym dokumentem PDF (nieprawidłowe nagłówki magic bytes).";
                continue;
            }

            // Malicious script content detection in header
            $contentHead = @file_get_contents($tmpName, false, null, 0, 8192);
            if ($contentHead !== false && preg_match('/<\?(php|=|%)|<script|<iframe/i', $contentHead)) {
                $errors[] = "Plik #{$itemNum} ({$origName}) zawiera niedozwoloną zawartość skryptową.";
                continue;
            }
        }
        $pdfFile = !empty($uploadedPdfList) ? $uploadedPdfList[0] : null;
        $lessonHasPdfColumns = dbColumnExists($pdo, 'lessons', 'pdf_path')
            && dbColumnExists($pdo, 'lessons', 'pdf_filename')
            && dbColumnExists($pdo, 'lessons', 'pdf_download_allowed');

        if (empty($errors)) {
            // Always insert using standard columns to guarantee database compatibility
            $stmt = $pdo->prepare("INSERT INTO lessons (teacher_id, title, body, qualification, lesson_type, due_at) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$userId, $title, $body, $qualification, $lessonType, $dueAt]);
            $lessonId = (int)$pdo->lastInsertId();

            if (!empty($uploadedPdfList)) {
                $uploadDir = __DIR__ . '/pdf';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $savedFilesMeta = [];
                $firstSavedFilename = '';
                foreach ($uploadedPdfList as $pIdx => $fItem) {
                    $itemIndex = $pIdx + 1;
                    $origFilename = trim((string)$fItem['name']);
                    $destFilename = ($itemIndex === 1) ? 'lesson_' . $lessonId . '.pdf' : 'lesson_' . $lessonId . '_' . $itemIndex . '.pdf';
                    $destFullPath = $uploadDir . '/' . $destFilename;

                    if (move_uploaded_file($fItem['tmp_name'], $destFullPath)) {
                        if ($itemIndex === 1) {
                            $firstSavedFilename = $origFilename;
                            if (count($uploadedPdfList) > 1) {
                                @copy($destFullPath, $uploadDir . '/lesson_' . $lessonId . '_1.pdf');
                            }
                        }
                        $savedFilesMeta[] = [
                            'index' => $itemIndex,
                            'filename' => $origFilename,
                            'path' => 'pdf/' . $destFilename,
                            'size' => (int)$fItem['size']
                        ];
                    }
                }

                if (!empty($savedFilesMeta)) {
                    $metaDestination = $uploadDir . '/lesson_' . $lessonId . '.json';
                    $meta = [
                        'pdf_filename' => $firstSavedFilename,
                        'pdf_download_allowed' => $pdfDownloadAllowed,
                        'files' => $savedFilesMeta
                    ];
                    writeJsonMetadata($metaDestination, $meta);

                    if ($lessonHasPdfColumns) {
                        try {
                            $updateStmt = $pdo->prepare('UPDATE lessons SET pdf_path = ?, pdf_filename = ?, pdf_download_allowed = ? WHERE id = ?');
                            $updateStmt->execute(['pdf/lesson_' . $lessonId . '.pdf', $firstSavedFilename, $pdfDownloadAllowed, $lessonId]);
                        } catch (Throwable $e) {
                            error_log('Failed to update PDF columns in DB: ' . $e->getMessage());
                        }
                    }
                }
            }

            setSessionMessage('success', 'Lekcja została opublikowana.');
        } else {
            setSessionMessage('error', implode(' ', $errors));
        }
        redirect('lessons.php');
    }
}

$query = trim((string)($_GET['q'] ?? ''));
$filterQual = $_GET['qualification'] ?? '';
$filterType = $_GET['type'] ?? '';
$where = ["l.status = 'published'"];
$params = [];
if ($query !== '') {
    $where[] = "(l.title LIKE ? OR l.body LIKE ? OR u.username LIKE ?)";
    $escapedQuery = '%' . addcslashes($query, '%_\\') . '%';
    $params[] = $escapedQuery;
    $params[] = $escapedQuery;
    $params[] = $escapedQuery;
}
if (array_key_exists($filterQual, $qualifications) && $filterQual !== '') {
    $where[] = "l.qualification = ?";
    $params[] = $filterQual;
}
if (array_key_exists($filterType, $types)) {
    $where[] = "l.lesson_type = ?";
    $params[] = $filterType;
}
$sql = "
    SELECT l.id, l.teacher_id, l.title, l.body, l.pdf_path, l.pdf_filename, l.pdf_download_allowed, l.qualification, l.lesson_type, l.status, l.due_at, l.created_at, l.updated_at, u.username, u.first_name, u.last_name
    FROM lessons l
    JOIN users u ON u.id = l.teacher_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY l.created_at DESC, l.id DESC
    LIMIT 300
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$lessons = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Load PDF fields from file system metadata as primary/fallback source
foreach ($lessons as $k => $lesson) {
    $dbPdfPath = isset($lesson['pdf_path']) ? $lesson['pdf_path'] : null;
    $dbPdfFilename = isset($lesson['pdf_filename']) ? $lesson['pdf_filename'] : null;
    $dbPdfDownloadAllowed = isset($lesson['pdf_download_allowed']) ? (int)$lesson['pdf_download_allowed'] : 0;

    $fsPdfPath = 'pdf/lesson_' . (int)$lesson['id'] . '.pdf';
    $fsJsonPath = 'pdf/lesson_' . (int)$lesson['id'] . '.json';

    if (file_exists(__DIR__ . '/' . $fsPdfPath)) {
        $lessons[$k]['pdf_path'] = $fsPdfPath;
        if (file_exists(__DIR__ . '/' . $fsJsonPath)) {
            $meta = readJsonMetadata(__DIR__ . '/' . $fsJsonPath);
            $lessons[$k]['pdf_filename'] = $meta['pdf_filename'] ?? 'dokument.pdf';
            $lessons[$k]['pdf_download_allowed'] = (int)($meta['pdf_download_allowed'] ?? 0);
            $lessons[$k]['pdf_files'] = $meta['files'] ?? [];
        } else {
            $lessons[$k]['pdf_filename'] = $dbPdfFilename ?: 'dokument.pdf';
            $lessons[$k]['pdf_download_allowed'] = $dbPdfDownloadAllowed;
            $lessons[$k]['pdf_files'] = [];
        }
    } else {
        $lessons[$k]['pdf_path'] = $dbPdfPath;
        $lessons[$k]['pdf_filename'] = $dbPdfFilename ?: 'dokument.pdf';
        $lessons[$k]['pdf_download_allowed'] = $dbPdfDownloadAllowed;
        $lessons[$k]['pdf_files'] = [];
    }
}

$homeworkCount = count(array_filter($lessons, static fn($lesson) => ($lesson['lesson_type'] ?? '') === 'homework'));
$visibleQualifications = count(array_unique(array_filter(array_column($lessons, 'qualification'))));
$flash = getSessionMessage();
// Runtime detection exposed to DOM for safe debugging (no server logs)
$runtimeLessonHasPdfColumns = dbColumnExists($pdo, 'lessons', 'pdf_path')
    && dbColumnExists($pdo, 'lessons', 'pdf_filename')
    && dbColumnExists($pdo, 'lessons', 'pdf_download_allowed');
?>
<!doctype html>
<html lang="pl">
<head>
    <link rel="icon" href="<?php echo htmlspecialchars($base_url ?? ''); ?>zsemtech_profile.ico" type="image/x-icon">
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, maximum-scale=5, user-scalable=yes">
    <title>Lekcje - ZSEM Tech</title>
    <!-- PDF viewer v5: ostrzejsze renderowanie canvas na urządzeniach mobilnych -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" integrity="sha384-QuGBSgV5Im3DzL2z+8Ko9/hqNy/N0O7zwvXAtfd1MvPKWa/UbeLV65cfm4BV5Wgq" crossorigin="anonymous">
    <link href="assets/css/fonts.css" rel="stylesheet">
    <?php renderStylesheets(['assets/css/style.css', 'assets/css/dashboard-new.css']); ?>
    <?php if (function_exists('devtoolsPolicyMetaTag')): echo devtoolsPolicyMetaTag(); else: ?>
        <meta name="devtools-policy" content="<?php echo (!empty($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'dyrektor'], true)) ? 'allow' : 'deny'; ?>">
        <?php if (!empty($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'dyrektor'], true)): ?><script>window.__ZSEM_DEVTOOLS_ENABLED=true;</script><?php endif; ?>
    <?php endif; ?>
    <script src="assets/js/devtools-guard.js"></script>
<?php renderThemeHandler(); ?>

    <?php renderAppThemeStyles(['assets/css/learning-layout.css']); ?>
</head>
<body data-lesson-pdf-columns="<?php echo $runtimeLessonHasPdfColumns ? '1' : '0'; ?>">
<div class="dashboard-layout">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-container">
        <?php include 'includes/topbar.php'; ?>
        <main class="content-body app-page page-lessons">
            <div class="container-fluid p-0 lessons-shell">
                <?php if ($flash): ?>
                    <div class="alert alert-<?php echo ($flash['type'] ?? '') === 'error' ? 'danger' : 'success'; ?>"><?php echo htmlspecialchars($flash['message'] ?? ''); ?></div>
                <?php endif; ?>

                <section class="lesson-intro" aria-labelledby="lessonsTitle">
                    <div class="lesson-intro-copy">
                        <span class="section-kicker"><i class="bi bi-easel2" aria-hidden="true"></i> Strefa nauki</span>
                        <h1 class="app-page-title mb-2" id="lessonsTitle">Lekcje</h1>
                        <p class="text-muted mb-0">Materiały i zadania domowe publikowane przez prowadzących.</p>
                    </div>
                    <div class="lesson-summary-grid">
                    <div class="lesson-summary-card">
                        <div class="text-muted small fw-bold">Widoczne materiały</div>
                        <div class="h3 fw-900 mb-0"><?php echo number_format(count($lessons)); ?></div>
                    </div>
                    <div class="lesson-summary-card">
                        <div class="text-muted small fw-bold">Zadania domowe</div>
                        <div class="h3 fw-900 mb-0"><?php echo number_format($homeworkCount); ?></div>
                    </div>
                    <div class="lesson-summary-card">
                        <div class="text-muted small fw-bold">Kwalifikacje w filtrze</div>
                        <div class="h3 fw-900 mb-0"><?php echo number_format($visibleQualifications); ?></div>
                    </div>
                    </div>
                </section>

                <?php if ($canCreateLesson): ?>
                <div class="mb-3 text-end">
                    <button class="btn btn-primary rounded-pill px-4" type="button" data-lesson-create-toggle aria-expanded="false" aria-controls="lessonCreatePanel">
                        <i class="bi bi-plus-lg me-1"></i>Dodaj lekcję
                    </button>
                </div>
                <section class="dashboard-panel mb-4 d-none" id="lessonCreatePanel">
                    <form method="POST" enctype="multipart/form-data" class="row g-3">
                        <?php echo csrfTokenField('lessons'); ?>
                        <input type="hidden" name="action" value="create">
                        <div class="col-lg-5">
                            <label class="form-label fw-bold">Tytuł</label>
                            <input name="title" class="form-control" maxlength="160" required>
                        </div>
                        <div class="col-lg-2">
                            <label class="form-label fw-bold">Typ</label>
                            <select name="lesson_type" class="form-select">
                                <?php foreach ($types as $value => $label): ?><option value="<?php echo htmlspecialchars($value); ?>"><?php echo htmlspecialchars($label); ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-lg-2">
                            <label class="form-label fw-bold">Kwalifikacja</label>
                            <select name="qualification" class="form-select">
                                <?php foreach ($qualifications as $value => $label): ?><option value="<?php echo htmlspecialchars($value); ?>"><?php echo htmlspecialchars($label); ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-lg-3">
                            <label class="form-label fw-bold">Termin zadania</label>
                            <input name="due_at" type="datetime-local" class="form-control">
                        </div>                        <div class="col-lg-6">
                            <label class="form-label fw-bold">Załączniki PDF (Maksymalnie 3 pliki)</label>
                            <input type="file" name="pdf_files[]" accept="application/pdf" multiple class="form-control" id="lessonPdfFiles">
                            <div class="form-text">Opcjonalnie dodaj do 3 plików PDF (każdy do 10 MB).</div>
                        </div>
                        <div class="col-lg-6 d-flex align-items-center">
                            <div class="form-check mt-3 mt-lg-0">
                                <input class="form-check-input" type="checkbox" name="pdf_download_allowed" id="pdfDownloadAllowed">
                                <label class="form-check-label" for="pdfDownloadAllowed">Pozwól uczniom pobrać PDF</label>
                            </div>
                        </div>                        <div class="col-12">
                            <label class="form-label fw-bold">Treść</label>
                            <textarea name="body" class="form-control lesson-body-input" maxlength="9000" required></textarea>
                            <div class="form-text">Maksymalnie 1000 słów. Limit aktywnych lekcji na prowadzącego: 50.</div>
                        </div>
                        <div class="col-12 text-end">
                            <button class="btn btn-primary rounded-pill px-4" type="submit"><i class="bi bi-send me-1"></i>Opublikuj</button>
                        </div>
                    </form>
                </section>
                <?php endif; ?>

                <section class="dashboard-panel lesson-filters mb-4">
                    <form method="GET" class="row g-3 align-items-end">
                        <div class="col-lg-6">
                            <label class="form-label fw-bold">Szukaj</label>
                            <input type="search" name="q" class="form-control" value="<?php echo htmlspecialchars($query); ?>" placeholder="Tytuł, treść albo autor">
                        </div>
                        <div class="col-lg-3">
                            <label class="form-label fw-bold">Kwalifikacja</label>
                            <select name="qualification" class="form-select">
                                <option value="">Wszystkie</option>
                                <?php foreach ($qualifications as $value => $label): ?><option value="<?php echo htmlspecialchars($value); ?>" <?php echo $filterQual === $value ? 'selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-lg-2">
                            <label class="form-label fw-bold">Typ</label>
                            <select name="type" class="form-select">
                                <option value="">Wszystkie</option>
                                <?php foreach ($types as $value => $label): ?><option value="<?php echo htmlspecialchars($value); ?>" <?php echo $filterType === $value ? 'selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-lg-1 d-grid"><button class="btn btn-primary" type="submit" title="Szukaj"><i class="bi bi-search"></i></button></div>
                        <?php if ($query !== '' || $filterQual !== '' || $filterType !== ''): ?>
                            <div class="col-12"><a class="btn btn-sm btn-light border rounded-pill" href="lessons.php"><i class="bi bi-x-lg me-1"></i>Wyczyść filtry</a></div>
                        <?php endif; ?>
                    </form>
                </section>

                <div class="vstack gap-3" id="lessonsList">
                    <?php foreach ($lessons as $idx => $lesson): ?>
                        <?php $teacher = ['username' => $lesson['username'], 'first_name' => $lesson['first_name'], 'last_name' => $lesson['last_name']]; ?>
                        <article class="lesson-row <?php echo $idx >= 50 ? 'd-none lesson-extra' : ''; ?>" data-lesson-row>
                            <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-2">
                                <div>
                                    <span class="badge bg-primary bg-opacity-10 text-primary border rounded-pill"><?php echo htmlspecialchars($qualifications[$lesson['qualification']] ?? $lesson['qualification']); ?></span>
                                    <span class="badge <?php echo $lesson['lesson_type'] === 'homework' ? 'bg-warning text-dark' : 'bg-success'; ?> rounded-pill"><?php echo htmlspecialchars($types[$lesson['lesson_type']] ?? 'Lekcja'); ?></span>
                                    <h3 class="h5 fw-bold mt-2 mb-1"><?php echo htmlspecialchars($lesson['title']); ?></h3>
                                    <div class="small text-muted">Autor: <?php echo htmlspecialchars(userDisplayName($teacher)); ?> | <?php echo date('d.m.Y H:i', strtotime($lesson['created_at'])); ?></div>
                                </div>
                                <?php if (!empty($lesson['due_at'])): ?>
                                    <span class="badge bg-light text-dark border rounded-pill">Termin: <?php echo date('d.m.Y H:i', strtotime($lesson['due_at'])); ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="lesson-body"><?php echo htmlspecialchars($lesson['body']); ?></div>                            <?php if (!empty($lesson['pdf_path'])): ?>
                                <div class="d-flex flex-wrap gap-2 mt-3 align-items-center">
                                    <?php if (!empty($lesson['pdf_files']) && count($lesson['pdf_files']) > 1): ?>
                                        <?php foreach ($lesson['pdf_files'] as $fIdx => $pFile): ?>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-outline-primary rounded-start-pill" type="button" onclick="openLessonPdf(<?php echo (int)$lesson['id']; ?>, <?php echo (int)$lesson['pdf_download_allowed']; ?>, <?php echo (int)$pFile['index']; ?>)">
                                                    <i class="bi bi-file-earmark-pdf me-1"></i><?php echo htmlspecialchars($pFile['filename']); ?>
                                                </button>
                                                <?php if ((int)$lesson['pdf_download_allowed'] === 1): ?>
                                                    <a href="lesson_pdf.php?lesson_id=<?php echo (int)$lesson['id']; ?>&file_index=<?php echo (int)$pFile['index']; ?>&download=1" class="btn btn-outline-success rounded-end-pill" title="Pobierz <?php echo htmlspecialchars($pFile['filename']); ?>">
                                                        <i class="bi bi-download"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <button class="btn btn-sm btn-outline-primary rounded-pill" type="button" onclick="openLessonPdf(<?php echo (int)$lesson['id']; ?>, <?php echo (int)$lesson['pdf_download_allowed']; ?>, 1)">
                                            <i class="bi bi-file-earmark-pdf me-1"></i>Otwórz PDF
                                        </button>
                                        <?php if ((int)$lesson['pdf_download_allowed'] === 1): ?>
                                            <a href="lesson_pdf.php?lesson_id=<?php echo (int)$lesson['id']; ?>&download=1" class="btn btn-sm btn-outline-success rounded-pill">
                                                <i class="bi bi-download me-1"></i>Pobierz PDF
                                            </a>
                                        <?php else: ?>
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary rounded-pill d-flex align-items-center">Pobieranie wyłączone</span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <?php if ($canCreateLesson && ((int)$lesson['teacher_id'] === $userId || in_array($role, ['admin', 'dyrektor'], true))): ?>
                                        <form method="POST" class="d-inline ms-auto">
                                            <?php echo csrfTokenField('lessons'); ?>
                                            <input type="hidden" name="action" value="toggle_pdf_download">
                                            <input type="hidden" name="lesson_id" value="<?php echo (int)$lesson['id']; ?>">
                                            <button type="submit" class="btn btn-sm <?php echo (int)$lesson['pdf_download_allowed'] === 1 ? 'btn-outline-warning' : 'btn-outline-success'; ?> rounded-pill">
                                                <i class="bi <?php echo (int)$lesson['pdf_download_allowed'] === 1 ? 'bi-lock' : 'bi-unlock'; ?> me-1"></i>
                                                <?php echo (int)$lesson['pdf_download_allowed'] === 1 ? 'Zablokuj pobieranie' : 'Zezwól na pobieranie'; ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>                            <button class="btn btn-sm btn-light border rounded-pill mt-3" type="button" data-expand-lesson>
                                <i class="bi bi-arrows-expand me-1"></i>Pokaż całość
                            </button>
                            <?php if ($canCreateLesson && (int)$lesson['teacher_id'] === $userId): ?>
                                <form method="POST" class="mt-3" onsubmit="return confirmArchiveLesson(this);">
                                    <?php echo csrfTokenField('lessons'); ?>
                                    <input type="hidden" name="action" value="archive">
                                    <input type="hidden" name="lesson_id" value="<?php echo (int)$lesson['id']; ?>">
                                    <button class="btn btn-sm btn-outline-secondary rounded-pill" type="submit"><i class="bi bi-archive me-1"></i>Archiwizuj</button>
                                </form>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                    <?php if (empty($lessons)): ?>
                        <div class="dashboard-panel text-center text-muted py-5">Brak lekcji dla wybranych filtrów.</div>
                    <?php endif; ?>
                </div>
                <?php if (count($lessons) > 50): ?>
                    <div class="text-center mt-4">
                        <button class="btn btn-outline-primary rounded-pill px-4" id="loadMoreLessons" type="button" data-visible="50">
                            <i class="bi bi-chevron-down me-1"></i>Załaduj więcej
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </main>
        <?php include 'includes/footer.php'; ?>
    </div>
</div>
<div class="modal fade" id="pdfViewerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-fullscreen modal-dialog-scrollable modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-file-earmark-pdf text-danger me-2"></i><span class="pdf-title-text">Podgląd PDF</span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zamknij"></button>
            </div>
            <div class="modal-body">
                <div class="pdf-controls">
                    <div class="btn-group" role="group" aria-label="Zoom PDF">
                        <button type="button" class="btn" id="pdfFitPage" title="Dopasuj całą stronę">□</button>
                        <button type="button" class="btn" id="pdfFitWidth" title="Dopasuj do szerokości">↔</button>
                        <button type="button" class="btn" id="pdfFitHeight" title="Dopasuj do wysokości">↕</button>
                        <button type="button" class="btn" id="pdfZoomOut" title="Zmniejsz">−</button>
                        <button type="button" class="btn" id="pdfZoomReset" title="Resetuj zoom">100%</button>
                        <button type="button" class="btn" id="pdfZoomIn" title="Zwiększ">+</button>
                        <button type="button" class="btn" id="pdfToggleCompact" title="Widok kompaktowy">≡</button>
                        <button type="button" class="btn" id="pdfFullScreen" title="Pełny ekran">⛶</button>
                    </div>
                    <span id="pdfViewerStatus" class="text-muted small"></span>
                </div>
                <div id="pdfViewerPages" class="pdf-viewer-pages" oncontextmenu="return false;"></div>
            </div>
            <div class="modal-footer border-0">
                <a href="#" class="btn btn-outline-success d-none" id="pdfViewerDownload" target="_blank" rel="noopener"><i class="bi bi-download me-1"></i>Pobierz PDF</a>
                <button type="button" class="btn btn-secondary rounded-pill px-4" data-bs-dismiss="modal">Zamknij</button>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="lessonArchiveModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-archive text-secondary me-2"></i>Archiwizować lekcję?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zamknij"></button>
            </div>
            <div class="modal-body pt-0 text-muted">Lekcja zniknie z listy widocznej dla uczniów. Nie usuwa to wpisu z bazy.</div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Wróć</button>
                <button type="button" class="btn btn-secondary rounded-pill px-4" id="lessonArchiveSubmit">Archiwizuj</button>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/pdfjs-dist@3.11.174/build/pdf.min.js" integrity="sha384-/1qUCSGwTur9vjf/z9lmu/eCUYbpOTgSjmpbMQZ1/CtX2v/WcAIKqRv+U1DUCG6e" crossorigin="anonymous"></script>
<?php renderThemeHandler(); ?>
<script>
pdfjsLib.GlobalWorkerOptions.workerSrc = 'assets/vendor/pdfjs/pdf.worker.min.js';

let pendingLessonArchiveForm = null;

function confirmArchiveLesson(form) {
    pendingLessonArchiveForm = form;
    const modalEl = document.getElementById('lessonArchiveModal');

    if (modalEl && window.bootstrap) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
        return false;
    }

    form.submit();
    return false;
}

document.getElementById('lessonArchiveSubmit')?.addEventListener('click', function () {
    if (pendingLessonArchiveForm) {
        pendingLessonArchiveForm.submit();
    }
});

document.getElementById('loadMoreLessons')?.addEventListener('click', function () {
    const rows = Array.from(document.querySelectorAll('[data-lesson-row]'));
    const next = Math.min(rows.length, (Number(this.dataset.visible) || 50) + 25);

    rows.forEach((row, index) => row.classList.toggle('d-none', index >= next));
    this.dataset.visible = String(next);

    if (next >= rows.length) {
        this.remove();
    }
});

document.querySelector('[data-lesson-create-toggle]')?.addEventListener('click', function () {
    const panel = document.getElementById('lessonCreatePanel');
    if (!panel) return;
    const expanded = panel.classList.toggle('d-none') === false;
    this.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    this.innerHTML = expanded
        ? '<i class="bi bi-dash-lg me-1"></i>Ukryj formularz'
        : '<i class="bi bi-plus-lg me-1"></i>Dodaj lekcję';
});

document.querySelectorAll('[data-expand-lesson]').forEach((button) => {
    button.addEventListener('click', () => {
        const row = button.closest('.lesson-row');
        const expanded = row?.classList.toggle('is-expanded');

        button.innerHTML = expanded
            ? '<i class="bi bi-arrows-collapse me-1"></i>Zwiń'
            : '<i class="bi bi-arrows-expand me-1"></i>Pokaż całość';
    });
});

window.lessonPdfViewer = window.lessonPdfViewer || {
    pdf: null,
    pages: [],
    scale: 1,
    lessonId: null,
    allowDownload: false,
    fitMode: 'width',
    renderToken: 0,
    renderTimer: null,
    isRendering: false,
    lastRenderedScale: 0
};

const pdfViewerModalEl = document.getElementById('pdfViewerModal');
const pdfPagesEl = document.getElementById('pdfViewerPages');
const pdfStatusEl = document.getElementById('pdfViewerStatus');
const pdfDownloadEl = document.getElementById('pdfViewerDownload');

function setPdfStatus(text) {
    if (pdfStatusEl) {
        pdfStatusEl.textContent = text || '';
    }
}

function getPdfPlural(count) {
    if (count === 1) {
        return 'strona';
    }

    if (count > 1 && count < 5) {
        return 'strony';
    }

    return 'stron';
}

function updatePdfControlsState() {
    const fitPage = document.getElementById('pdfFitPage');
    const fitWidth = document.getElementById('pdfFitWidth');
    const fitHeight = document.getElementById('pdfFitHeight');
    const pages = document.getElementById('pdfViewerPages');

    fitPage?.classList.toggle('is-active', lessonPdfViewer.fitMode === 'page');
    fitWidth?.classList.toggle('is-active', lessonPdfViewer.fitMode === 'width');
    fitHeight?.classList.toggle('is-active', lessonPdfViewer.fitMode === 'height');
    pages?.classList.toggle('pdf-fit-page', lessonPdfViewer.fitMode === 'page');
    pages?.classList.toggle('pdf-fit-width', lessonPdfViewer.fitMode === 'width');
}

function showPdfLoading(message = 'Ładowanie PDF...') {
    if (!pdfPagesEl) {
        return;
    }

    pdfPagesEl.innerHTML = `
        <div class="pdf-loading">
            <div class="spinner-border text-primary mb-3" role="status">
                <span class="visually-hidden">Ładowanie...</span>
            </div>
            <div class="fw-bold">${message}</div>
            <div class="small text-muted mt-1">Za chwilę dokument otworzy się w ostrym trybie mobilnym. Na telefonie możesz przesuwać stronę poziomo.</div>
        </div>
    `;
}

function showPdfError(message) {
    if (!pdfPagesEl) {
        return;
    }

    pdfPagesEl.innerHTML = `
        <div class="pdf-error">
            <i class="bi bi-exclamation-triangle text-danger fs-2 d-block mb-2"></i>
            <div class="fw-bold text-danger">Nie udało się wyświetlić PDF</div>
            <div class="small text-muted mt-2">${String(message || 'Wystąpił nieznany błąd.').replace(/[<>&"]/g, (char) => ({
                '<': '&lt;',
                '>': '&gt;',
                '&': '&amp;',
                '"': '&quot;'
            }[char]))}</div>
        </div>
    `;
}

function waitForNextFrame() {
    return new Promise((resolve) => requestAnimationFrame(() => requestAnimationFrame(resolve)));
}


function formatPdfViewerStatus(pageCount) {
    const zoom = `${(window.lessonPdfViewer.scale * 100).toFixed(0)}%`;
    const smallScreen = window.innerWidth <= 430;
    if (smallScreen) {
        return `${pageCount} str. • ${zoom}`;
    }
    return `${pageCount} strona${pageCount !== 1 ? 'y' : ''} • Zoom: ${zoom}`;
}

async function openLessonPdf(lessonId, allowDownload, fileIndex = 1) {
    lessonPdfViewer.renderToken++;
    lessonPdfViewer.pdf = null;
    lessonPdfViewer.pages = [];
    lessonPdfViewer.lessonId = Number(lessonId);
    lessonPdfViewer.fileIndex = Number(fileIndex) || 1;
    lessonPdfViewer.allowDownload = Boolean(Number(allowDownload));
    lessonPdfViewer.scale = 1;
    lessonPdfViewer.fitMode = getInitialPdfFitMode();

    if (pdfPagesEl) {
        pdfPagesEl.classList.remove('pdf-compact');
        showPdfLoading();
    }

    setPdfStatus('Ładowanie PDF...');

    if (pdfDownloadEl) {
        pdfDownloadEl.classList.toggle('d-none', !lessonPdfViewer.allowDownload);
        pdfDownloadEl.href = lessonPdfViewer.allowDownload
            ? `lesson_pdf.php?lesson_id=${encodeURIComponent(lessonId)}&file_index=${encodeURIComponent(lessonPdfViewer.fileIndex)}&download=1`
            : '#';
    }

    if (pdfViewerModalEl && window.bootstrap) {
        bootstrap.Modal.getOrCreateInstance(pdfViewerModalEl, {
            backdrop: true,
            keyboard: true,
            focus: true
        }).show();
    }

    try {
        await waitForNextFrame();
        await loadLessonPdf(lessonId, lessonPdfViewer.fileIndex);
        await waitForNextFrame();
        setPdfFit(getInitialPdfFitMode());
    } catch (error) {
        showPdfError(error.message);
        setPdfStatus('');
    }
}

async function loadLessonPdf(lessonId, fileIndex = 1) {
    const response = await fetch(`lesson_pdf.php?lesson_id=${encodeURIComponent(lessonId)}&file_index=${encodeURIComponent(fileIndex)}`, {
        credentials: 'same-origin',
        cache: 'no-store',
        headers: {
            'Accept': 'application/pdf,application/octet-stream;q=0.9,*/*;q=0.8'
        }
    });

    if (!response.ok) {
        throw new Error('Nie udało się pobrać pliku PDF. Status HTTP: ' + response.status + '.');
    }

    const contentType = response.headers.get('content-type') || '';

    if (contentType.includes('text/html') || response.url.includes('login.php')) {
        throw new Error('Serwer zwrócił HTML zamiast PDF. Najczęściej oznacza to wygaśniętą sesję albo brak dostępu do pliku.');
    }

    const arrayBuffer = await response.arrayBuffer();

    if (!arrayBuffer || arrayBuffer.byteLength < 4) {
        throw new Error('Plik PDF jest pusty albo uszkodzony.');
    }

    const pdf = await pdfjsLib.getDocument({ data: arrayBuffer }).promise;

    lessonPdfViewer.pdf = pdf;
    lessonPdfViewer.pages = [];

    for (let pageNum = 1; pageNum <= pdf.numPages; pageNum++) {
        const page = await pdf.getPage(pageNum);
        lessonPdfViewer.pages.push(page);
    }

    if (!pdfPagesEl) {
        return;
    }

    pdfPagesEl.innerHTML = '';
    setPdfStatus(`${pdf.numPages} ${getPdfPlural(pdf.numPages)} • Dopasowywanie...`);
}

function getInitialPdfFitMode() {
    // Domyślnie pokazujemy PDF jak normalny czytnik: duży dokument na szerokość.
    // Przycisk □ dalej pozwala wymusić widok całej strony, gdy komuś jest potrzebny.
    return 'width';
}

function clampNumber(value, min, max) {
    return Math.max(min, Math.min(max, value));
}

function computeFitScale(mode) {
    const pages = lessonPdfViewer.pages;

    if (!pages || pages.length === 0) {
        return lessonPdfViewer.scale || 1;
    }

    const pagesContainer = document.getElementById('pdfViewerPages');

    if (!pagesContainer) {
        return lessonPdfViewer.scale || 1;
    }

    const pageAt1 = pages[0].getViewport({ scale: 1 });
    const containerStyles = window.getComputedStyle(pagesContainer);
    const paddingX = parseFloat(containerStyles.paddingLeft || '0') + parseFloat(containerStyles.paddingRight || '0');
    const paddingY = parseFloat(containerStyles.paddingTop || '0') + parseFloat(containerStyles.paddingBottom || '0');
    const isMobile = window.matchMedia('(max-width: 768px)').matches;
    const isSmallPhone = window.matchMedia('(max-width: 390px)').matches;
    const isLandscapeCompact = window.matchMedia('(max-height: 560px) and (orientation: landscape)').matches;
    const isWideDesktop = window.matchMedia('(min-width: 1800px)').matches;

    const sideComfort = isSmallPhone ? 2 : (isMobile ? 6 : 24);
    const verticalComfort = isLandscapeCompact ? 6 : (isMobile ? 20 : 34);

    const availableWidth = Math.max(180, pagesContainer.clientWidth - paddingX - sideComfort);
    const availableHeight = Math.max(160, pagesContainer.clientHeight - paddingY - verticalComfort);

    const widthScale = availableWidth / pageAt1.width;
    const heightScale = availableHeight / pageAt1.height;

    if (mode === 'height') {
        return clampNumber(heightScale, 0.20, isMobile ? 3.5 : 4);
    }

    if (mode === 'page') {
        return clampNumber(Math.min(widthScale, heightScale), 0.20, isMobile ? 3.5 : 4);
    }

    if (mode === 'width') {
        if (isMobile) {
            // V7: bez ucinania po bokach.
            // Dopasowujemy CSS canvas dokładnie do widocznej szerokości kontenera,
            // a jakość poprawiamy wyższą rozdzielczością bitmapy w computePdfRenderOutputScale().
            const mobileWidthScale = widthScale;
            const mobileMaxScale = isLandscapeCompact ? 1.05 : 1.12;

            return clampNumber(mobileWidthScale, 0.35, mobileMaxScale);
        }

        let maxComfortableWidthScale = 1.16;

        if (isWideDesktop) {
            maxComfortableWidthScale = 1.28;
        }

        if (isLandscapeCompact) {
            maxComfortableWidthScale = 1.05;
        }

        return clampNumber(Math.min(widthScale, maxComfortableWidthScale), 0.20, 4);
    }

    return lessonPdfViewer.scale || 1;
}

function setPdfFit(mode) {
    const nextMode = ['page', 'width', 'height'].includes(mode) ? mode : 'page';
    lessonPdfViewer.fitMode = nextMode;
    updatePdfControlsState();

    const newScale = computeFitScale(nextMode);
    setPdfZoom(newScale, true);
}

function setPdfZoom(newScale, keepFitMode = false) {
    if (!Number.isFinite(newScale)) {
        return;
    }

    if (!keepFitMode) {
        lessonPdfViewer.fitMode = 'none';
        updatePdfControlsState();
    }

    const isMobile = window.matchMedia('(max-width: 768px)').matches;
    lessonPdfViewer.scale = clampNumber(newScale, 0.22, isMobile ? 6 : 4);
    schedulePdfRender(40);
}

function schedulePdfRender(delay = 0) {
    clearTimeout(lessonPdfViewer.renderTimer);

    lessonPdfViewer.renderTimer = setTimeout(() => {
        renderPdfPages();
    }, delay);
}

function computePdfRenderOutputScale(viewport) {
    const dpr = Math.max(1, window.devicePixelRatio || 1);
    const isMobile = window.matchMedia('(max-width: 768px)').matches;
    const isTinyPhone = window.matchMedia('(max-width: 390px)').matches;

    // Renderujemy canvas w większej bitmapie niż jego rozmiar CSS.
    // Na mobile to robi największą różnicę, bo przeglądarka wyświetla dużo małych liter i screenów.
    let qualityBoost = 1;

    if (isMobile) {
        if (lessonPdfViewer.fitMode === 'width') {
            // Po powrocie do trybu bez ucinania CSS-canvas jest mniejszy,
            // więc renderujemy agresywniejszą bitmapę HD. To poprawia ostrość bez robienia poziomego cięcia.
            qualityBoost = 1.75;
        } else if (lessonPdfViewer.scale < 0.9) {
            qualityBoost = 1.55;
        } else {
            qualityBoost = 1.35;
        }
    }

    let outputScale = dpr * qualityBoost;

    if (isMobile && outputScale < 3.2) {
        outputScale = 3.2;
    }

    outputScale = Math.min(outputScale, isMobile ? 5.25 : 2.5);

    const maxCanvasPixels = isMobile ? (isTinyPhone ? 18_000_000 : 24_000_000) : 12_000_000;
    const estimatedPixels = viewport.width * viewport.height * outputScale * outputScale;

    if (estimatedPixels > maxCanvasPixels) {
        outputScale *= Math.sqrt(maxCanvasPixels / estimatedPixels);
    }

    return Math.max(1, outputScale);
}

async function renderPdfPages() {
    const container = document.getElementById('pdfViewerPages');
    const pdf = lessonPdfViewer.pdf;

    if (!container || !pdf || !lessonPdfViewer.pages.length) {
        return;
    }

    const renderToken = ++lessonPdfViewer.renderToken;
    lessonPdfViewer.isRendering = true;
    lessonPdfViewer.lastRenderedScale = lessonPdfViewer.scale;

    container.innerHTML = '';

    const pageCount = lessonPdfViewer.pages.length;
    setPdfStatus(`${pageCount} ${getPdfPlural(pageCount)} • Renderowanie...`);

    for (let index = 0; index < pageCount; index++) {
        if (renderToken !== lessonPdfViewer.renderToken) {
            return;
        }

        await new Promise((resolve) => setTimeout(resolve, 0));

        const page = lessonPdfViewer.pages[index];
        const viewport = page.getViewport({ scale: lessonPdfViewer.scale });
        const outputScale = computePdfRenderOutputScale(viewport);
        const canvas = document.createElement('canvas');
        const context = canvas.getContext('2d', { alpha: false, desynchronized: true });

        canvas.width = Math.ceil(viewport.width * outputScale);
        canvas.height = Math.ceil(viewport.height * outputScale);
        canvas.style.width = `${viewport.width}px`;
        canvas.style.height = `${viewport.height}px`;
        canvas.dataset.renderScale = outputScale.toFixed(2);
        canvas.setAttribute('aria-label', `Strona ${index + 1} z ${pageCount}`);

        if (context) {
            context.imageSmoothingEnabled = true;
            context.imageSmoothingQuality = 'high';
        }

        const pageWrapper = document.createElement('div');
        pageWrapper.className = 'page-wrapper';

        const title = document.createElement('div');
        title.className = 'page-number';
        title.textContent = `Strona ${index + 1} z ${pageCount}`;

        pageWrapper.append(title, canvas);
        container.append(pageWrapper);

        if (!context) {
            throw new Error('Przeglądarka nie udostępniła kontekstu renderowania PDF.');
        }

        const renderContext = {
            canvasContext: context,
            viewport,
            transform: outputScale !== 1 ? [outputScale, 0, 0, outputScale, 0, 0] : null
        };

        try {
            await page.render(renderContext).promise;
        } catch (error) {
            if (renderToken === lessonPdfViewer.renderToken) {
                throw error;
            }

            return;
        }

        setPdfStatus(`${pageCount} ${getPdfPlural(pageCount)} • Renderowanie HD: ${index + 1}/${pageCount} • Zoom: ${(lessonPdfViewer.scale * 100).toFixed(0)}%`);
    }

    if (renderToken !== lessonPdfViewer.renderToken) {
        return;
    }

    lessonPdfViewer.isRendering = false;

    if (container && window.matchMedia('(max-width: 768px)').matches && lessonPdfViewer.fitMode === 'width') {
        container.scrollLeft = 0;
    }

    const zoomText = `${pageCount} ${getPdfPlural(pageCount)} • Zoom: ${(lessonPdfViewer.scale * 100).toFixed(0)}%`;
    setPdfStatus(zoomText);
}

document.getElementById('pdfFitPage')?.addEventListener('click', () => setPdfFit('page'));
document.getElementById('pdfFitWidth')?.addEventListener('click', () => setPdfFit('width'));
document.getElementById('pdfFitHeight')?.addEventListener('click', () => setPdfFit('height'));

document.getElementById('pdfZoomOut')?.addEventListener('click', () => {
    setPdfZoom(lessonPdfViewer.scale - 0.15);
});

document.getElementById('pdfZoomIn')?.addEventListener('click', () => {
    setPdfZoom(lessonPdfViewer.scale + 0.15);
});

document.getElementById('pdfZoomReset')?.addEventListener('click', () => {
    setPdfZoom(1);
});

document.getElementById('pdfToggleCompact')?.addEventListener('click', () => {
    const pages = document.getElementById('pdfViewerPages');

    if (!pages) {
        return;
    }

    pages.classList.toggle('pdf-compact');

    if (lessonPdfViewer.fitMode !== 'none') {
        window.setTimeout(() => setPdfFit(lessonPdfViewer.fitMode), 60);
    }
});

document.getElementById('pdfFullScreen')?.addEventListener('click', async () => {
    const target = document.getElementById('pdfViewerModal')?.querySelector('.modal-content');

    if (!target) {
        return;
    }

    try {
        if (!document.fullscreenElement) {
            await target.requestFullscreen?.();
        } else {
            await document.exitFullscreen?.();
        }
    } catch (error) {
        console.warn('Fullscreen request failed:', error);
    }
});

let pdfResizeTimer = null;

function handlePdfViewportChange() {
    clearTimeout(pdfResizeTimer);

    pdfResizeTimer = setTimeout(() => {
        if (!lessonPdfViewer.pdf || lessonPdfViewer.fitMode === 'none') {
            return;
        }

        setPdfFit(lessonPdfViewer.fitMode);
    }, 180);
}

window.addEventListener('resize', handlePdfViewportChange, { passive: true });
window.addEventListener('orientationchange', () => window.setTimeout(handlePdfViewportChange, 260), { passive: true });

pdfViewerModalEl?.addEventListener('shown.bs.modal', () => {
    if (lessonPdfViewer.pdf && lessonPdfViewer.fitMode !== 'none') {
        window.setTimeout(() => setPdfFit(lessonPdfViewer.fitMode), 80);
    }
});

pdfViewerModalEl?.addEventListener('hidden.bs.modal', () => {
    lessonPdfViewer.renderToken++;
    lessonPdfViewer.pdf = null;
    lessonPdfViewer.pages = [];
    lessonPdfViewer.scale = 1;
    lessonPdfViewer.fitMode = getInitialPdfFitMode();
    lessonPdfViewer.isRendering = false;
    clearTimeout(lessonPdfViewer.renderTimer);
    clearTimeout(pdfResizeTimer);

    if (pdfPagesEl) {
        pdfPagesEl.innerHTML = '';
        pdfPagesEl.classList.remove('pdf-compact');
    }

    setPdfStatus('');
    updatePdfControlsState();

    if (document.fullscreenElement) {
        document.exitFullscreen?.().catch(() => {});
    }
});

document.addEventListener('keydown', (event) => {
    const modalIsOpen = pdfViewerModalEl?.classList.contains('show');

    if (!modalIsOpen || !lessonPdfViewer.pdf) {
        return;
    }

    if (event.key === '+' || event.key === '=') {
        event.preventDefault();
        setPdfZoom(lessonPdfViewer.scale + 0.15);
    }

    if (event.key === '-') {
        event.preventDefault();
        setPdfZoom(lessonPdfViewer.scale - 0.15);
    }

    if (event.key === '0') {
        event.preventDefault();
        setPdfZoom(1);
    }

    if (event.key.toLowerCase() === 'w') {
        event.preventDefault();
        setPdfFit('width');
    }

    if (event.key.toLowerCase() === 'h') {
        event.preventDefault();
        setPdfFit('height');
    }
});

updatePdfControlsState();
</script>
</body>
</html>
