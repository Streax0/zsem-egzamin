<?php
// Include required files
require_once 'config/db.php';
require_once 'includes/session.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

// Start secure session and require login
startSecureSession();
requireLogin(true);

// Get result_id from GET or session
$result_id = 0;
$guestResultId = '';
if (isGuestMode()) {
    $guestResultId = preg_replace('/[^a-f0-9]/', '', strtolower((string)($_GET['guest'] ?? ($_SESSION['last_guest_result_id'] ?? ''))));
} elseif (isset($_GET['id'])) {
    $result_id = (int)$_GET['id'];
} elseif (isset($_GET['result_id'])) {
    $result_id = (int)$_GET['result_id'];
} elseif (isset($_SESSION['last_result_id'])) {
    $result_id = (int)$_SESSION['last_result_id'];
}

if (!$guestResultId && $result_id <= 0) {
    header('Location: index.php');
    exit;
}

if ($guestResultId) {
    $guestResult = $_SESSION['guest_test_results'][$guestResultId] ?? null;
    if (!$guestResult) {
        header('Location: test.php?setup=1&new=1');
        exit;
    }
    $row = $guestResult['row'];
    $answers = $guestResult['answers'];
} else {
    // Fetch test result for this user (or allow admin/teacher to view any result)
    $user_id = (int)$_SESSION['user_id'];
    $userRole = (string)($_SESSION['role'] ?? 'user');
    $canViewAny = in_array($userRole, ['admin', 'dyrektor', 'teacher'], true);

    if ($canViewAny) {
        $stmt = $pdo->prepare("SELECT id, user_id, test_date, start_time, total_questions, correct_answers, score_percent, time_spent, mode, exclude_from_ranking FROM test_results WHERE id = :id");
        $stmt->execute(['id' => $result_id]);
    } else {
        $stmt = $pdo->prepare("SELECT id, user_id, test_date, start_time, total_questions, correct_answers, score_percent, time_spent, mode, exclude_from_ranking FROM test_results WHERE id = :id AND user_id = :user_id");
        $stmt->execute(['id' => $result_id, 'user_id' => $user_id]);
    }
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (!$row) {
    header('Location: index.php');
    exit;
}

$correctAnswers = (int)($row['correct_answers'] ?? 0);
$total_questions = (int)($row['total_questions'] ?? 40);
$score_percent = (float)($row['score_percent'] ?? 0);
$time_spent = (int)($row['time_spent'] ?? 0);
$mode = $row['mode'] ?? 'exam';
$test_date = $row['test_date'] ?? '';
$wrongAnswers = max(0, $total_questions - $correctAnswers);
$avgTime = $total_questions > 0 ? round($time_spent / $total_questions) : 0;
$performanceLabel = $score_percent >= 90 ? 'Bardzo mocny wynik' : ($score_percent >= 70 ? 'Dobry wynik' : ($score_percent >= 50 ? 'Zaliczone' : 'Do poprawy'));

if (!$guestResultId) {
    // Fetch all answers for this result with question details
    $answers_stmt = $pdo->prepare("
        SELECT ta.question_id, ta.user_answer, ta.correct_answer, ta.is_correct,
               q.question_text, q.category AS question_category, q.explanation
        FROM test_answers ta
        LEFT JOIN questions q ON ta.question_id = q.id
        WHERE ta.result_id = :result_id
        ORDER BY ta.id
    ");
    $answers_stmt->execute(['result_id' => $result_id]);
    $answers = $answers_stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Efficient lookup: Load only questions present in this test result
$neededQids = [];
foreach ($answers as $ans) {
    $qid = (int)($ans['question_id'] ?? 0);
    if ($qid > 0) {
        $neededQids[$qid] = $qid;
    }
}

$questions_map = [];
if (!empty($neededQids)) {
    try {
        $qPlaceholders = implode(',', array_fill(0, count($neededQids), '?'));
        $qStmt = $pdo->prepare("SELECT id, question_text, option_a, option_b, option_c, option_d, correct_answer, explanation, image_url, category FROM questions WHERE id IN ($qPlaceholders)");
        $qStmt->execute(array_values($neededQids));
        foreach ($qStmt->fetchAll(PDO::FETCH_ASSOC) as $qRow) {
            $questions_map[(int)$qRow['id']] = $qRow;
        }
    } catch (Throwable $e) {}

    // Fallback for non-DB storage if some questions weren't in MySQL
    if (count($questions_map) < count($neededQids) && function_exists('loadQuestions')) {
        foreach (loadQuestions($pdo) as $q) {
            $qid = (int)($q['id'] ?? 0);
            if (isset($neededQids[$qid])) {
                $questions_map[$qid] = $q;
            }
        }
    }
}

$answerQualifications = [];
$categoryStats = [];
foreach ($answers as &$answer) {
    $questionId = (int)($answer['question_id'] ?? 0);
    $qualification = trim((string)($answer['question_category'] ?? ''));
    if ($qualification === '' && isset($questions_map[$questionId]['category'])) {
        $qualification = trim((string)$questions_map[$questionId]['category']);
    }
    if ($qualification === 'EE.08') $qualification = 'INF.02';
    if ($qualification === 'EE.09') $qualification = 'INF.03';
    $answer['qualification_label'] = $qualification;

    $user_answer = strtoupper(trim((string)($answer['user_answer'] ?? '')));
    $correct_answer = strtoupper(trim((string)($answer['correct_answer'] ?? '')));
    $is_correct = ((int)($answer['is_correct'] ?? 0) === 1) || ($user_answer !== '-' && $correct_answer !== '' && $user_answer === $correct_answer);

    if ($qualification !== '') {
        $answerQualifications[$qualification] = true;
        if (!isset($categoryStats[$qualification])) {
            $categoryStats[$qualification] = ['total' => 0, 'correct' => 0];
        }
        $categoryStats[$qualification]['total']++;
        if ($is_correct) {
            $categoryStats[$qualification]['correct']++;
        }
    }
}
unset($answer);
$showAnswerQualifications = true;

// Mode labels
$modeLabels = [
    'exam' => ['name' => 'Test', 'color' => 'primary', 'icon' => 'bi-journal-check'],
    'practice' => ['name' => 'Ćwiczenia', 'color' => 'success', 'icon' => 'bi-pencil'],
    'single' => ['name' => 'Pojedyncze', 'color' => 'info', 'icon' => 'bi-question-circle'],
    'exam_simulator' => ['name' => 'Egzamin', 'color' => 'dark', 'icon' => 'bi-pc-display-horizontal']
];
$modeInfo = $modeLabels[$mode] ?? ['name' => ucfirst($mode), 'color' => 'secondary', 'icon' => 'bi-file-text'];

// Determine pass/fail
$passed = $score_percent >= 50;

$resultUser = [
    'nickname' => 'Gość',
    'firstName' => '—',
    'lastName' => '—',
    'fullName' => 'Gość',
    'className' => '—',
];
if (!$guestResultId && isset($_SESSION['user_id'])) {
    try {
        $userStmt = $pdo->prepare('SELECT username, first_name, last_name, class FROM users WHERE id = ? LIMIT 1');
        $userStmt->execute([(int)$_SESSION['user_id']]);
        $resultUserRow = $userStmt->fetch(PDO::FETCH_ASSOC);
        if ($resultUserRow) {
            $resultUser['nickname'] = trim((string)($resultUserRow['username'] ?? '')) ?: '—';
            $resultUser['firstName'] = trim((string)($resultUserRow['first_name'] ?? '')) ?: '—';
            $resultUser['lastName'] = trim((string)($resultUserRow['last_name'] ?? '')) ?: '—';
            $resultUser['fullName'] = userDisplayName($resultUserRow);
            $classLabel = trim((string)($resultUserRow['class'] ?? ''));
            $resultUser['className'] = $classLabel !== '' ? strtoupper($classLabel) : '—';
        }
    } catch (Exception $e) {
        // Keep guest fallback labels.
    }
}

$resultSubtitle = $passed
    ? "Świetny wynik! Rozwiązałeś arkusz z sukcesem, zdobywając $correctAnswers na $total_questions punktów."
    : "Tym razem się nie udało, ale każdy błąd to lekcja. Zdobyłeś $correctAnswers na $total_questions punktów.";

$shareCardData = [
    'passed' => $passed,
    'performanceLabel' => $performanceLabel,
    'subtitle' => $resultSubtitle,
    'modeName' => $modeInfo['name'],
    'isHarvest' => ($mode === 'exam' && (int)$total_questions === 40 && (int)$time_spent <= 2400),
    'passLabel' => $passed ? 'Zaliczony' : 'Niezaliczony',
    'scorePercent' => (int)round($score_percent),
    'correctAnswers' => $correctAnswers,
    'totalQuestions' => $total_questions,
    'timeSpent' => formatTime($time_spent),
    'testDate' => !empty($test_date) ? date('d.m.Y H:i', strtotime($test_date)) : '-',
    'nickname' => $resultUser['nickname'],
    'firstName' => $resultUser['firstName'] ?? '—',
    'lastName' => $resultUser['lastName'] ?? '—',
    'fullName' => $resultUser['fullName'],
    'className' => $resultUser['className'],
    'brand' => 'ZSEM TECH',
    'brandSub' => 'Platforma egzaminacyjna',
    'brandUrl' => 'zsem-egzamin.online',
];
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <link rel="icon" href="<?php echo htmlspecialchars($base_url ?? ''); ?>zsemtech_profile.ico" type="image/x-icon">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Wynik testu - System Testów</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" integrity="sha384-9ndCyUaIbzAi2FUVXJi0CjmCapSmO7SnpJef0486qhLnuZ2cdeRhO02iuK6FUUVM" crossorigin="anonymous" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" integrity="sha384-QuGBSgV5Im3DzL2z+8Ko9/hqNy/N0O7zwvXAtfd1MvPKWa/UbeLV65cfm4BV5Wgq" crossorigin="anonymous">
    <link href="assets/css/fonts.css" rel="stylesheet">
    <?php renderStylesheets(['assets/css/style.css', 'assets/css/dashboard-new.css']); ?>
    <link rel="stylesheet" href="assets/css/test.css">
    <?php if (function_exists('devtoolsPolicyMetaTag')): echo devtoolsPolicyMetaTag(); else: ?>
        <meta name="devtools-policy" content="<?php echo (!empty($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'dyrektor'], true)) ? 'allow' : 'deny'; ?>">
        <?php if (!empty($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'dyrektor'], true)): ?><script>window.__ZSEM_DEVTOOLS_ENABLED=true;</script><?php endif; ?>
    <?php endif; ?>
    <script src="assets/js/devtools-guard.js"></script>
<?php renderThemeHandler(); ?>

    <?php renderAppThemeStyles(['assets/css/learning-layout.css']); ?>
</head>
<body>

    <div class="dashboard-layout">
        <?php include 'includes/sidebar.php'; ?>

        <div class="main-container">
            <?php include 'includes/topbar.php'; ?>

            <main role="main" class="content-body app-page page-test-result page-result">
                <div class="container-fluid p-0">
                    <!-- Result Hero -->
                    <div class="result-hero mb-4 animate-in <?= $passed ? 'result-hero-passed' : 'result-hero-failed' ?>">
                        <div class="row align-items-center">
                            <div class="col-lg-8">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                                    <span class="badge" style="background-color: rgba(255,255,255,0.2); backdrop-filter: blur(10px);">
                                        <i class="bi <?php echo $modeInfo['icon']; ?> me-1"></i>
                                        Tryb: <?php echo htmlspecialchars($modeInfo['name']); ?>
                                    </span>
                                    <span class="badge" style="background-color: rgba(255,255,255,0.2); backdrop-filter: blur(10px);">
                                        <?php echo $passed ? '<i class="bi bi-check-circle-fill me-1"></i>Zaliczony' : '<i class="bi bi-x-circle-fill me-1"></i>Niezaliczony'; ?>
                                    </span>
                                </div>
                                <h1 class="app-page-title display-4 fw-800 mb-3">
                                    <?php echo htmlspecialchars($performanceLabel); ?>
                                </h1>
                                <p class="lead opacity-90 mb-4" style="font-weight: 500;">
                                    <?php echo $passed 
                                        ? "Świetny wynik! Rozwiązałeś arkusz z sukcesem, zdobywając $correctAnswers na $total_questions punktów."
                                        : "Tym razem się nie udało, ale każdy błąd to lekcja. Zdobyłeś $correctAnswers na $total_questions punktów."; ?>
                                </p>

                                <div class="d-flex flex-wrap gap-3">
                                    <div class="stat-pill">
                                        <i class="bi bi-stopwatch"></i>
                                        <div>
                                            <div class="small opacity-80" style="font-size: 0.7rem; text-transform: uppercase;">Czas trwania</div>
                                            <div class="fw-bold"><?php echo formatTime($time_spent); ?></div>
                                        </div>
                                    </div>
                                    <div class="stat-pill">
                                        <i class="bi bi-check2-all"></i>
                                        <div>
                                            <div class="small opacity-80" style="font-size: 0.7rem; text-transform: uppercase;">Poprawność</div>
                                            <div class="fw-bold"><?php echo $correctAnswers; ?> / <?php echo $total_questions; ?></div>
                                        </div>
                                    </div>
                                    <div class="stat-pill">
                                        <i class="bi bi-calendar-event"></i>
                                        <div>
                                            <div class="small opacity-80" style="font-size: 0.7rem; text-transform: uppercase;">Data wykonania</div>
                                            <div class="fw-bold"><?php echo !empty($test_date) ? date('d.m.Y H:i', strtotime($test_date)) : '-'; ?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-4 d-flex justify-content-center mt-5 mt-lg-0">
                                <div class="score-circle" role="meter" aria-valuenow="<?php echo round($score_percent); ?>" aria-valuemin="0" aria-valuemax="100" aria-label="Twój wynik procentowy" style="position: relative; background: transparent; border: none; box-shadow: none;">
                                    <svg viewBox="0 0 36 36" class="circular-chart" style="width: 100%; height: 100%;" aria-hidden="true">
                                        <path class="circle-bg"
                                            d="M18 2.0845
                                            a 15.9155 15.9155 0 0 1 0 31.831
                                            a 15.9155 15.9155 0 0 1 0 -31.831"
                                            style="fill: none; stroke: rgba(255, 255, 255, 0.2); stroke-width: 2.5;"
                                        />
                                        <path class="circle"
                                            stroke-dasharray="<?php echo round($score_percent); ?>, 100"
                                            d="M18 2.0845
                                            a 15.9155 15.9155 0 0 1 0 31.831
                                            a 15.9155 15.9155 0 0 1 0 -31.831"
                                            style="fill: none; stroke: #fff; stroke-width: 2.5; stroke-linecap: round; animation: progress 1.5s ease-out forwards;"
                                        />
                                    </svg>
                                    <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center; width: 100%;">
                                        <span class="score-value" style="font-size: 2.5rem; font-weight: 800; display: block; line-height: 1;"><?php echo round($score_percent); ?>%</span>
                                        <span class="score-label" style="font-size: 0.75rem; text-transform: uppercase; letter-spacing: 1px; opacity: 0.9; font-weight: 600;">Twój wynik</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if ($guestResultId): ?>
                    <!-- Guest Mode Callout -->
                    <div class="alert alert-warning border-0 rounded-4 shadow-sm p-3 mb-4 d-flex align-items-center justify-content-between flex-wrap gap-3 animate-in">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle bg-warning bg-opacity-25 text-warning p-2 fs-4 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                                <i class="bi bi-incognito"></i>
                            </div>
                            <div>
                                <div class="fw-bold">Rozwiązałeś test w trybie gościa</div>
                                <div class="small text-muted">Twój wynik nie jest zapisywany w rankingu ani statystykach profilu. Załóż darmowe konto, aby zbierać XP i odznaki.</div>
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            <a href="auth/register.php" class="btn btn-warning btn-sm rounded-pill px-4 fw-semibold text-dark">
                                <i class="bi bi-person-plus-fill me-1"></i>Załóż konto
                            </a>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Action buttons -->
                    <div class="result-actions mb-4 animate-in" style="animation-delay: 0.1s;">
                        <a href="test.php?setup=1" class="btn btn-primary">
                            <i class="bi bi-plus-circle me-2"></i>Nowy test
                        </a>
                        <a href="index.php" class="btn btn-outline-dark">
                            <i class="bi bi-grid-fill me-2"></i>Dashboard
                        </a>
                        <?php if ($guestResultId): ?>
                        <a href="auth/register.php" class="btn btn-outline-warning">
                            <i class="bi bi-person-plus me-2"></i>Zapisuj wyniki
                        </a>
                        <?php else: ?>
                        <a href="user/progress.php" class="btn btn-outline-dark">
                            <i class="bi bi-clock-history me-2"></i>Historia
                        </a>
                        <?php endif; ?>
                        <?php if (!$guestResultId && $wrongAnswers > 0): ?>
                        <button type="button" class="btn btn-outline-warning" id="addMistakesToSm2Btn" onclick="addMistakesToSm2(<?php echo (int)$result_id; ?>)">
                            <i class="bi bi-stack me-2"></i>Dodaj błędy do Fiszek (SM-2)
                        </button>
                        <?php endif; ?>
                        <button type="button" class="btn btn-outline-primary" id="saveResultImageBtn" data-bs-toggle="modal" data-bs-target="#resultShareModal">
                            <i class="bi bi-image me-2"></i>Udostępnij wynik
                        </button>
                    </div>

                    <div class="result-insights mb-4 animate-in" style="animation-delay: 0.15s;">
                        <div class="result-insight-card">
                            <div class="insight-icon icon-success"><i class="bi bi-check2-circle"></i></div>
                            <div class="insight-data">
                                <div class="insight-value text-success"><?php echo $correctAnswers; ?></div>
                                <div class="insight-label">Poprawne</div>
                            </div>
                        </div>
                        <div class="result-insight-card">
                            <div class="insight-icon icon-danger"><i class="bi bi-x-circle"></i></div>
                            <div class="insight-data">
                                <div class="insight-value text-danger"><?php echo $wrongAnswers; ?></div>
                                <div class="insight-label">Błędne</div>
                            </div>
                        </div>
                        <div class="result-insight-card">
                            <div class="insight-icon icon-info"><i class="bi bi-speedometer2"></i></div>
                            <div class="insight-data">
                                <div class="insight-value"><?php echo formatTime($avgTime); ?></div>
                                <div class="insight-label">Średnio / pytanie</div>
                            </div>
                        </div>
                        <div class="result-insight-card">
                            <div class="insight-icon icon-warning"><i class="bi bi-bullseye"></i></div>
                            <div class="insight-data">
                                <div class="insight-value"><?php echo round($score_percent, 1); ?>%</div>
                                <div class="insight-label">Skuteczność</div>
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($categoryStats)): ?>
                    <!-- Category Breakdown -->
                    <div class="dashboard-panel category-breakdown-panel mb-4 animate-in" style="animation-delay: 0.18s;">
                        <div class="panel-inner-core">
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <i class="bi bi-diagram-3 text-primary fs-4"></i>
                                <h5 class="panel-title mb-0">Wyniki według kwalifikacji</h5>
                            </div>
                            <div class="row g-3">
                                <?php foreach ($categoryStats as $cat => $stats): ?>
                                    <?php
                                    $catTotal = $stats['total'];
                                    $catCorrect = $stats['correct'];
                                    $catPercent = $catTotal > 0 ? round(($catCorrect / $catTotal) * 100) : 0;
                                    $barColor = $catPercent >= 70 ? 'bg-success' : ($catPercent >= 50 ? 'bg-warning' : 'bg-danger');
                                    ?>
                                    <div class="col-md-6">
                                        <div class="p-3 rounded" style="background: rgba(148,163,184,.05); border: 1px solid rgba(148,163,184,.1);">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <span class="fw-bold"><?php echo htmlspecialchars($cat); ?></span>
                                                <span class="fw-bold"><?php echo $catPercent; ?>% (<?php echo $catCorrect; ?>/<?php echo $catTotal; ?>)</span>
                                            </div>
                                            <div class="progress" style="height: 8px; border-radius: 4px; background-color: rgba(148,163,184,.2);">
                                                <div class="progress-bar <?php echo $barColor; ?>" role="progressbar" style="width: <?php echo $catPercent; ?>%" aria-valuenow="<?php echo $catPercent; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Detailed Answers -->
                    <?php if (!empty($answers)): ?>
                    <div class="dashboard-panel detailed-answers-panel animate-in" style="animation-delay: 0.2s;">
                        <div class="panel-inner-core">
                            <div class="panel-header mb-0">
                                <div class="d-flex align-items-center justify-content-between w-100 flex-wrap gap-2">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="bi bi-list-stars text-primary fs-4"></i>
                                        <h5 class="panel-title mb-0">Szczegółowa analiza odpowiedzi <span class="badge bg-primary bg-opacity-10 text-primary ms-1"><?php echo count($answers); ?></span></h5>
                                    </div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" id="btnToggleAllAnswers" onclick="toggleAllAnswers()">
                                            <i class="bi bi-arrows-expand me-1"></i>Rozwiń wszystkie
                                        </button>
                                        <div class="answer-filter-bar">
                                            <button type="button" class="btn btn-sm active" data-answer-filter="all">Wszystkie (<?php echo count($answers); ?>)</button>
                                            <button type="button" class="btn btn-sm" data-answer-filter="correct">Poprawne (<?php echo $correctAnswers; ?>)</button>
                                            <button type="button" class="btn btn-sm" data-answer-filter="wrong">Błędne (<?php echo $wrongAnswers; ?>)</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body p-0">
                                <div class="answers-list">
                                <?php foreach ($answers as $index => $answer): ?>
                                    <?php
                                    $user_answer = strtoupper(trim((string)($answer['user_answer'] ?? '')));
                                    $user_answer = $user_answer !== '' ? $user_answer : '-';
                                    $correct_answer = strtoupper(trim((string)($answer['correct_answer'] ?? '')));
                                    $is_correct = ((int)($answer['is_correct'] ?? 0) === 1) || ($user_answer !== '-' && $correct_answer !== '' && $user_answer === $correct_answer);

                                    $question_id = (int)($answer['question_id'] ?? 0);
                                    $question_source = $questions_map[$question_id] ?? [];
                                    $question_text = trim((string)($answer['question_text'] ?? ($question_source['question_text'] ?? '')));
                                    if ($question_text === '' && !empty($question_source['question'])) {
                                        $question_text = trim((string)$question_source['question']);
                                    }
                                    if ($question_text === '') {
                                        $question_text = 'Pytanie nr ' . ($index + 1);
                                    }

                                    $question_image = $question_source['image_url'] ?? ($question_source['image'] ?? '');

                                    $correct_answer_text = '';
                                    if ($correct_answer !== '') {
                                        $correct_answer_text = trim((string)($question_source['option_' . strtolower($correct_answer)] ?? ''));
                                    }
                                    $user_answer_text = '';
                                    if ($user_answer !== '-' && $user_answer !== '') {
                                        $user_answer_text = trim((string)($question_source['option_' . strtolower($user_answer)] ?? ''));
                                    }
                                    $answer_explanation = trim((string)($answer['explanation'] ?? ($question_source['explanation'] ?? '')));
                                    if ($answer_explanation === '') {
                                        $question_for_explanation = $question_source;
                                        $question_for_explanation['question_text'] = $question_text;
                                        $question_for_explanation['correct_answer'] = $correct_answer;
                                        $question_for_explanation['option_' . strtolower($correct_answer)] = $correct_answer_text;
                                        if ($user_answer !== '-' && $user_answer !== '') {
                                            $question_for_explanation['option_' . strtolower($user_answer)] = $user_answer_text;
                                        }
                                        $answer_explanation = buildQuestionExplanation($question_for_explanation, $user_answer, $is_correct);
                                    }
                                    $answer_explanation_main = $answer_explanation;
                                    $answer_distractors = '';
                                    $why_marker = 'Dlaczego nie reszta?';
                                    $why_pos = mb_strpos($answer_explanation, $why_marker, 0, 'UTF-8');
                                    if ($why_pos !== false) {
                                        $answer_explanation_main = trim(mb_substr($answer_explanation, 0, $why_pos, 'UTF-8'));
                                        $answer_distractors = trim(mb_substr($answer_explanation, $why_pos + mb_strlen($why_marker, 'UTF-8'), null, 'UTF-8'));
                                    }
                                    ?>
                                    <div class="answer-card" data-answer-state="<?php echo $is_correct ? 'correct' : 'wrong'; ?>" data-question-id="<?php echo $question_id; ?>" data-user-answer="<?php echo addslashes($user_answer); ?>" data-correct-answer="<?php echo addslashes($correct_answer); ?>">
                                        <div class="answer-card-header" data-answer-toggle role="button" tabindex="0" aria-expanded="false" onclick="toggleAnswerCard(this)">
                                            <div class="answer-card-num <?php echo $is_correct ? 'correct' : 'wrong'; ?>">
                                                <?php echo sprintf('%02d', $index + 1); ?>
                                            </div>
                                            <div class="answer-card-text">
                                                <div class="q-label fw-medium"><?php echo htmlspecialchars($question_text); ?></div>
                                                <?php if ($showAnswerQualifications && !empty($answer['qualification_label'])): ?>
                                                    <span class="qual-badge mt-1">
                                                        <?php echo htmlspecialchars($answer['qualification_label']); ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                            <div class="answer-card-badges">
                                                <span class="answer-badge <?php echo $is_correct ? 'user-correct' : 'user-wrong'; ?>" title="<?php echo $user_answer === '-' ? 'Brak odpowiedzi' : 'Twoja odpowiedź: ' . htmlspecialchars($user_answer); ?>">
                                                    <?php echo htmlspecialchars($user_answer === '-' ? '—' : $user_answer); ?>
                                                </span>
                                            </div>
                                            <i class="bi bi-chevron-down answer-card-chevron"></i>
                                        </div>
                                        <div class="answer-card-body" data-answer-analysis>
                                            <?php if (!empty($question_image)): ?>
                                                <div class="text-center my-3 p-2 bg-light dark-mode-bg rounded border">
                                                    <img src="<?php echo htmlspecialchars($question_image); ?>" class="img-fluid rounded" style="max-height: 280px;" alt="Ilustracja do pytania" loading="lazy">
                                                </div>
                                            <?php endif; ?>

                                            <!-- Opcje odpowiedzi A, B, C, D -->
                                            <div class="answer-options-list my-3 d-flex flex-column gap-2">
                                                <?php foreach (['A', 'B', 'C', 'D'] as $optKey): ?>
                                                    <?php
                                                    $optText = trim((string)($question_source['option_' . strtolower($optKey)] ?? ($question_source[strtolower($optKey)] ?? '')));
                                                    if ($optText === '') continue;
                                                    $isOptCorrect = ($optKey === $correct_answer);
                                                    $isOptUser = ($optKey === $user_answer);

                                                    $itemClass = 'border';
                                                    $badgeStyle = 'background: rgba(148, 163, 184, 0.15); color: inherit;';
                                                    if ($isOptCorrect) {
                                                        $itemClass .= ' border-success bg-success bg-opacity-10 text-success';
                                                        $badgeStyle = 'background: #10b981; color: #fff;';
                                                    } elseif ($isOptUser) {
                                                        $itemClass .= ' border-danger bg-danger bg-opacity-10 text-danger';
                                                        $badgeStyle = 'background: #ef4444; color: #fff;';
                                                    } else {
                                                        $itemClass .= ' bg-body-tertiary text-body border-opacity-25';
                                                    }
                                                    ?>
                                                    <div class="d-flex align-items-center gap-3 p-2.5 px-3 rounded-3 <?php echo $itemClass; ?>" style="font-size: .88rem; transition: all .2s ease;">
                                                        <span class="fw-bold px-2 py-0.5 rounded-pill d-inline-flex align-items-center justify-content-center" style="min-width: 28px; height: 28px; font-size: .8rem; <?php echo $badgeStyle; ?>">
                                                            <?php echo $optKey; ?>
                                                        </span>
                                                        <span class="flex-grow-1"><?php echo htmlspecialchars($optText); ?></span>
                                                        <?php if ($isOptCorrect): ?>
                                                            <span class="badge bg-success rounded-pill d-flex align-items-center gap-1"><i class="bi bi-check-lg"></i> Poprawna</span>
                                                        <?php elseif ($isOptUser): ?>
                                                            <span class="badge bg-danger rounded-pill d-flex align-items-center gap-1"><i class="bi bi-x-lg"></i> Twój wybór</span>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>

                                            <div class="answer-detail-row your-answer <?php echo $is_correct ? 'is-correct' : ''; ?>">
                                                <span><i class="bi bi-person-fill me-2"></i>Twoja odpowiedź</span>
                                                <span class="fw-bold <?php echo $is_correct ? 'text-success' : 'text-danger'; ?>">
                                                    <?php echo $user_answer === '-' ? 'Brak odpowiedzi' : htmlspecialchars($user_answer) . (!empty($user_answer_text) ? ' (' . htmlspecialchars($user_answer_text) . ')' : ''); ?>
                                                </span>
                                            </div>
                                            <div class="answer-detail-row correct-answer">
                                                <span><i class="bi bi-check-circle-fill me-2 text-success"></i>Poprawna odpowiedź</span>
                                                <span class="fw-bold text-success">
                                                    <?php echo htmlspecialchars($correct_answer) . (!empty($correct_answer_text) ? ' (' . htmlspecialchars($correct_answer_text) . ')' : ''); ?>
                                                </span>
                                            </div>

                                            <div class="answer-explanation mt-3">
                                                <div class="answer-explanation-label">
                                                    <i class="bi bi-info-circle-fill"></i>
                                                    Wyjaśnienie i uzasadnienie
                                                </div>
                                                <div><?php echo nl2br(htmlspecialchars($answer_explanation_main)); ?></div>
                                                <?php if ($answer_distractors !== ''): ?>
                                                    <button type="button" class="answer-card-view-btn mt-2" data-distractors-toggle aria-expanded="false" onclick="event.stopPropagation(); toggleAnswerDistractors(this)">
                                                        <i class="bi bi-list-check"></i> Dlaczego nie reszta?
                                                    </button>
                                                    <div class="answer-distractors d-none" data-distractors-panel>
                                                        <?php echo nl2br(htmlspecialchars($answer_distractors)); ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <button type="button" class="answer-card-view-btn mt-2" onclick="event.stopPropagation(); viewQuestion(<?php echo $question_id; ?>, '<?php echo addslashes($user_answer); ?>', '<?php echo addslashes($correct_answer); ?>')">
                                                <i class="bi bi-arrows-fullscreen me-1"></i> Otwórz w pełnym oknie dialogowym
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="dashboard-panel p-4 text-center my-4 rounded-4 shadow-sm border animate-in" style="animation-delay: 0.2s;">
                        <div class="p-3 d-inline-block rounded-circle bg-primary bg-opacity-10 text-primary mb-3">
                            <i class="bi bi-journal-text fs-2"></i>
                        </div>
                        <h4 class="h5 fw-bold text-body">Brak szczegółowych pytań dla tego wyniku</h4>
                        <p class="small text-muted mb-3" style="max-width: 480px; margin: 0 auto;">
                            Dla tego podejścia testowego nie zarejestrowano szczegółowych odpowiedzi (np. test zakończono przedwcześnie lub pochodzi z archiwalnej sesji).
                        </p>
                        <a href="test.php?setup=1" class="btn btn-primary btn-sm rounded-pill px-4">
                            <i class="bi bi-play-circle me-1"></i>Rozpocznij nowy test
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <!-- Share result preview modal -->
    <div class="modal fade result-share-modal" id="resultShareModal" tabindex="-1" aria-labelledby="resultShareModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content shadow-lg">
                <div class="modal-header">
                    <div class="modal-title-wrap">
                        <div class="modal-header-icon">
                            <i class="bi bi-mortarboard-fill"></i>
                        </div>
                        <div>
                            <h5 class="modal-title" id="resultShareModalLabel">Podgląd karty wyniku</h5>
                            <p class="modal-subtitle">ZSEM TECH · oficjalny certyfikat wygenerowany w czasie rzeczywistym</p>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zamknij"></button>
                </div>
                <div class="modal-body">
                    <div class="result-share-preview-wrap" id="resultSharePreviewWrap">
                        <canvas id="resultSharePreviewCanvas" aria-label="Podgląd karty wyniku"></canvas>
                    </div>
                </div>
                <div class="modal-footer d-flex justify-content-between flex-wrap align-items-center">
                    <span class="footer-hint">
                        <span class="footer-hint-dot"></span>
                        PNG Ultra HD (2400×1440) · Gotowe do zapisu lub publikacji
                    </span>
                    <div class="d-flex gap-2 flex-wrap">
                        <button type="button" class="btn btn-cancel-share" data-bs-dismiss="modal">Zamknij</button>
                        <button type="button" class="btn btn-download-share" id="downloadResultShareBtn">
                            <i class="bi bi-download me-2"></i>Pobierz zdjęcie
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Question Detail Modal -->
    <div class="modal fade" id="questionModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px; background-color: var(--panel-bg); color: var(--text-main);">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="modalQuestionTitle">Podgląd pytania</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div id="modalQuestionText" class="h4 fw-medium mb-4" style="line-height: 1.5;"></div>
                    <div id="modalQuestionMeta" class="mb-4 d-none"></div>
                    <div id="modalImageContainer" class="mb-4 text-center d-none">
                        <img id="modalQuestionImage" src="" class="img-fluid rounded shadow-sm" alt="Ilustracja do pytania" loading="lazy" decoding="async">
                    </div>
                    <div id="modalAnswersContainer" class="d-flex flex-column gap-3">
                        <!-- Options will be injected here -->
                    </div>
                    <div id="modalQuestionExplanation" class="answer-explanation d-none mt-3"></div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-primary rounded-pill px-4" data-bs-dismiss="modal">Zamknij</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script>
        <?php
        $resultQuestionsMap = [];
        if (!empty($answers)) {
            foreach ($answers as $a) {
                $qid = (int)($a['question_id'] ?? 0);
                if ($qid > 0 && isset($questions_map[$qid])) {
                    $resultQuestionsMap[$qid] = $questions_map[$qid];
                }
            }
        }
        ?>
        const questionsData = <?php echo json_encode($resultQuestionsMap, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?: '{}'; ?>;
        const showAnswerQualifications = <?php echo $showAnswerQualifications ? 'true' : 'false'; ?>;
        const questionModal = new bootstrap.Modal(document.getElementById('questionModal'));

        let allAnswersExpanded = false;
        function toggleAllAnswers() {
            allAnswersExpanded = !allAnswersExpanded;
            const cards = document.querySelectorAll('.answer-card');
            cards.forEach(card => {
                if (allAnswersExpanded) {
                    card.classList.add('open');
                    card.querySelector('[data-answer-toggle]')?.setAttribute('aria-expanded', 'true');
                } else {
                    card.classList.remove('open');
                    card.querySelector('[data-answer-toggle]')?.setAttribute('aria-expanded', 'false');
                    card.querySelectorAll('[data-distractors-panel]').forEach(panel => panel.classList.add('d-none'));
                    card.querySelectorAll('[data-distractors-toggle]').forEach(button => button.setAttribute('aria-expanded', 'false'));
                }
            });
            const btn = document.getElementById('btnToggleAllAnswers');
            if (btn) {
                btn.innerHTML = allAnswersExpanded 
                    ? '<i class="bi bi-arrows-collapse me-1"></i>Zwiń wszystkie'
                    : '<i class="bi bi-arrows-expand me-1"></i>Rozwiń wszystkie';
            }
        }

        function toggleAnswerCard(headerEl) {
            const card = headerEl.closest('.answer-card');
            const shouldOpen = !card.classList.contains('open');
            document.querySelectorAll('.answer-card.open').forEach(openCard => {
                if (openCard === card) return;
                openCard.classList.remove('open');
                openCard.querySelector('[data-answer-toggle]')?.setAttribute('aria-expanded', 'false');
                openCard.querySelectorAll('[data-distractors-panel]').forEach(panel => panel.classList.add('d-none'));
                openCard.querySelectorAll('[data-distractors-toggle]').forEach(button => button.setAttribute('aria-expanded', 'false'));
            });
            card.classList.toggle('open', shouldOpen);
            headerEl.setAttribute('aria-expanded', shouldOpen ? 'true' : 'false');
            if (!shouldOpen) {
                card.querySelectorAll('[data-distractors-panel]').forEach(panel => panel.classList.add('d-none'));
                card.querySelectorAll('[data-distractors-toggle]').forEach(button => button.setAttribute('aria-expanded', 'false'));
            }
        }

        function toggleAnswerDistractors(button) {
            const panel = button.closest('.answer-explanation')?.querySelector('[data-distractors-panel]');
            if (!panel) return;
            const willShow = panel.classList.contains('d-none');
            panel.classList.toggle('d-none', !willShow);
            button.setAttribute('aria-expanded', willShow ? 'true' : 'false');
        }

        document.querySelectorAll('[data-answer-toggle]').forEach(toggle => {
            toggle.addEventListener('keydown', event => {
                if (event.key !== 'Enter' && event.key !== ' ') return;
                event.preventDefault();
                toggleAnswerCard(toggle);
            });
        });

        document.addEventListener('shown.bs.collapse', event => {
            const card = event.target.closest('.answer-card');
            if (!card) return;
            document.querySelectorAll('.answer-card.open').forEach(openCard => {
                if (openCard !== card) openCard.classList.remove('open');
            });
            card.classList.add('open');
        });

        document.querySelectorAll('[data-answer-filter]').forEach(button => {
            button.addEventListener('click', () => {
                const filter = button.dataset.answerFilter;
                document.querySelectorAll('[data-answer-filter]').forEach(btn => btn.classList.remove('active'));
                button.classList.add('active');
                document.querySelectorAll('.answer-card').forEach(card => {
                    card.hidden = filter !== 'all' && card.dataset.answerState !== filter;
                });
            });
        });

        function viewQuestion(id, userAns, correctAns) {
            const q = questionsData[id];
            if (!q) return;

            document.getElementById('modalQuestionText').innerText = q.question_text;
            const meta = document.getElementById('modalQuestionMeta');
            if (showAnswerQualifications && q.category) {
                meta.innerHTML = '<span class="badge bg-primary bg-opacity-10 text-primary">Kwalifikacja: ' + String(q.category).replace(/[&<>"']/g, char => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[char])) + '</span>';
                meta.classList.remove('d-none');
            } else {
                meta.innerHTML = '';
                meta.classList.add('d-none');
            }

            const imgContainer = document.getElementById('modalImageContainer');
            const img = document.getElementById('modalQuestionImage');
            if (q.image_url) {
                img.src = q.image_url;
                img.alt = 'Ilustracja do pytania: ' + (q.question_text || 'pytanie testowe').slice(0, 90);
                imgContainer.classList.remove('d-none');
            } else {
                img.removeAttribute('src');
                img.alt = 'Ilustracja do pytania';
                imgContainer.classList.add('d-none');
            }

            const container = document.getElementById('modalAnswersContainer');
            container.innerHTML = '';

            const options = {
                'A': q.option_a || q.a,
                'B': q.option_b || q.b,
                'C': q.option_c || q.c,
                'D': q.option_d || q.d
            };

            for (const [key, text] of Object.entries(options)) {
                if (!text || text.trim() === '') continue;

                const div = document.createElement('div');
                div.className = 'd-flex align-items-center p-3 rounded border-2 mb-2';

                let borderColor = 'var(--border-color)';
                let bgColor = 'var(--bg-color)';
                let icon = '';

                if (key === correctAns) {
                    borderColor = '#10b981';
                    bgColor = 'rgba(16, 185, 129, 0.2)';
                    icon = '<i class="bi bi-check-circle-fill text-success ms-auto"></i>';
                } else if (key === userAns) {
                    borderColor = '#ef4444';
                    bgColor = 'rgba(239, 68, 68, 0.2)';
                    icon = '<i class="bi bi-x-circle-fill text-danger ms-auto"></i>';
                }

                div.style.borderColor = borderColor;
                div.style.backgroundColor = bgColor;
                div.style.color = 'var(--text-main)';

                const keyEl = document.createElement('div');
                keyEl.className = 'fw-bold me-3 text-center';
                keyEl.style.cssText = 'width: 30px; height: 30px; line-height: 26px; border: 2px solid currentColor; border-radius: 50%; flex-shrink: 0;';
                keyEl.textContent = key;

                const textEl = document.createElement('div');
                textEl.className = 'flex-grow-1';
                textEl.textContent = text;

                div.appendChild(keyEl);
                div.appendChild(textEl);
                if (icon) {
                    const iconWrap = document.createElement('span');
                    iconWrap.innerHTML = icon;
                    div.appendChild(iconWrap.firstElementChild);
                }
                container.appendChild(div);
            }

            const explanationBox = document.getElementById('modalQuestionExplanation');
            const correctText = options[correctAns] || '';
            const userText = options[userAns] || '';
            let explanation = String(q.explanation || '').trim();
            if (!explanation) {
                const correctLabel = correctText ? `${correctAns}. ${correctText}` : correctAns;
                const userLabel = userText ? `${userAns}. ${userText}` : userAns;
                explanation = [
                    'Wyjaśnienie:',
                    `• Poprawna odpowiedź: ${correctLabel}.`,
                    userAns === correctAns
                        ? 'Wybrano poprawną odpowiedź.'
                        : `Wybrano: ${userLabel}.`
                ].filter(Boolean).join('\n');
            }
            explanationBox.innerHTML = '<div class="answer-explanation-label"><i class="bi bi-info-circle-fill"></i>Wyjaśnienie</div>';
            const explanationText = document.createElement('div');
            explanationText.textContent = explanation;
            explanationText.style.whiteSpace = 'pre-line';
            explanationBox.appendChild(explanationText);
            explanationBox.classList.remove('d-none');

            questionModal.show();
        }

        function addMistakesToSm2(resultId) {
            const btn = document.getElementById('addMistakesToSm2Btn');
            if (!btn) return;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Zapisuję...';

            const csrfToken = <?php echo json_encode(generateCsrfToken()); ?>;
            const formData = new FormData();
            formData.append('result_id', resultId);
            formData.append('csrf_token', csrfToken);

            fetch('actions/add_mistakes_to_sm2.php', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-Token': csrfToken
                }
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    btn.className = 'btn btn-success';
                    btn.innerHTML = `<i class="bi bi-check-lg me-2"></i>Dodano (${data.added_count})`;
                    if (window.AppDialogs && typeof window.AppDialogs.toast === 'function') {
                        window.AppDialogs.toast(data.message, 'success');
                    }
                } else {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="bi bi-stack me-2"></i>Spróbuj ponownie';
                    if (window.AppDialogs && typeof window.AppDialogs.toast === 'function') {
                        window.AppDialogs.toast(data.error || 'Wystąpił błąd', 'danger');
                    }
                }
            })
            .catch(() => {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-stack me-2"></i>Błąd połączenia';
            });
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js" integrity="sha384-HAH79XdRvHr6axVGh4xQWVCp14kcd32bNk4Xu0sHDHtFQ42n6BAM8ykvB47dGz6D" crossorigin="anonymous"></script>
    <script>
    window.resultShareCardData = <?php echo json_encode($shareCardData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;

    // Confetti Effect for Passing Score
    <?php if ($passed): ?>
    document.addEventListener('DOMContentLoaded', () => {
        const duration = 3 * 1000;
        const animationEnd = Date.now() + duration;
        const defaults = { startVelocity: 30, spread: 360, ticks: 60, zIndex: 1000 };

        function randomInRange(min, max) {
            return Math.random() * (max - min) + min;
        }

        const interval = setInterval(function() {
            const timeLeft = animationEnd - Date.now();

            if (timeLeft <= 0) {
                return clearInterval(interval);
            }

            const particleCount = 50 * (timeLeft / duration);
            confetti(Object.assign({}, defaults, { particleCount, origin: { x: randomInRange(0.1, 0.3), y: Math.random() - 0.2 } }));
            confetti(Object.assign({}, defaults, { particleCount, origin: { x: randomInRange(0.7, 0.9), y: Math.random() - 0.2 } }));
        }, 250);
    });
    <?php endif; ?>
    </script>
    <script src="assets/js/result-share-card.js?v=<?php echo (int)@filemtime(__DIR__ . '/assets/js/result-share-card.js'); ?>"></script>
    <?php include 'includes/help_center.php'; ?>
</body>
</html>
