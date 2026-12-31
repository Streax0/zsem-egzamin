<?php
require_once '../config/db.php';
require_once '../includes/session.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

startSecureSession();
requireLogin(true);

$isGuest = isGuestMode();
$userId = $isGuest ? null : (int)$_SESSION['user_id'];
$sessionId = (int)($_GET['session'] ?? 0);

// Get session and participant info
$stmt = $pdo->prepare("
    SELECT es.id, es.exam_id, es.access_code, es.status, es.started_at, es.paused_at, es.paused_seconds, es.finished_at, es.expires_at, es.created_at, e.title, e.description, e.question_count, e.max_participants, e.total_time,
           e.anti_cheat_enabled, e.lobby_enabled, u.username as teacher_name
    FROM exam_sessions es
    JOIN exams e ON es.exam_id = e.id
    JOIN users u ON e.teacher_id = u.id
    WHERE es.id = ?
");
$stmt->execute([$sessionId]);
$session = $stmt->fetch();

if (!$session) {
    setSessionMessage('error', 'Sesja nie istnieje.');
    redirect('../index.php');
}

// Get my participation
if ($isGuest) {
    $stmt = $pdo->prepare("SELECT id, session_id, user_id, first_name, last_name, class, status, current_question, correct_answers, total_answered, score_percent, time_spent, violation_count, started_at, finished_at, joined_at, last_activity FROM exam_participants WHERE session_id = ? AND id = ? AND user_id IS NULL AND status != 'removed'");
    $stmt->execute([$sessionId, guestExamParticipantId($sessionId)]);
} else {
    $stmt = $pdo->prepare("SELECT id, session_id, user_id, first_name, last_name, class, status, current_question, correct_answers, total_answered, score_percent, time_spent, violation_count, started_at, finished_at, joined_at, last_activity FROM exam_participants WHERE session_id = ? AND user_id = ? AND status != 'removed'");
    $stmt->execute([$sessionId, $userId]);
}
$participant = $stmt->fetch();

if (!$participant) {
    redirect('join.php');
}

// If exam started, redirect to take page
if ($session['status'] === 'in_progress' && $participant['status'] === 'taking_exam') {
    redirect('take.php?session=' . $sessionId);
}

// If exam finished
if ($session['status'] === 'finished') {
    redirect('finished.php?session=' . $sessionId);
}

// Get all participants
$stmt = $pdo->prepare("SELECT first_name, last_name, class, status FROM exam_participants WHERE session_id = ? AND status != 'removed' ORDER BY joined_at");
$stmt->execute([$sessionId]);
$participants = $stmt->fetchAll();

// Get current UI preferences from cookies for server-side theme rendering
$currentTheme = 'light';
$currentFontSize = $_COOKIE['user_font_size'] ?? '16';
$currentDensity = $_COOKIE['user_density'] ?? 'comfortable';
$currentAccent = $_COOKIE['user_accent'] ?? '#3b82f6';
if (!preg_match('/^#[0-9a-fA-F]{6}$/', $currentAccent)) {
    $currentAccent = '#3b82f6';
}
$reduceMotion = ($_COOKIE['reduce_motion'] ?? '0') === '1';
$dashboardView = $_COOKIE['dashboard_view'] ?? 'balanced';

$bodyClasses = [];
$bodyClasses[] = ($currentTheme === 'dark') ? 'dark-mode' : 'light-mode';
if ($currentDensity === 'compact') {
    $bodyClasses[] = 'ui-compact';
}
if ($reduceMotion) {
    $bodyClasses[] = 'reduce-motion';
}
$bodyClasses[] = 'dashboard-view-' . (in_array($dashboardView, ['balanced', 'learning', 'compact']) ? $dashboardView : 'balanced');
$bodyClassStr = implode(' ', $bodyClasses);
?>
<!DOCTYPE html>
<html lang="pl" style="color-scheme: <?php echo $currentTheme === 'dark' ? 'dark' : 'light'; ?>; font-size: <?php echo htmlspecialchars($currentFontSize); ?>px; --primary-color: <?php echo htmlspecialchars($currentAccent); ?>; --kolor-glowy: <?php echo htmlspecialchars($currentAccent); ?>;">
<head>
    <link rel="icon" href="<?php echo htmlspecialchars($base_url ?? '../'); ?>zsemtech_profile.ico" type="image/x-icon">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Lobby – <?= htmlspecialchars($session['title']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" integrity="sha384-9ndCyUaIbzAi2FUVXJi0CjmCapSmO7SnpJef0486qhLnuZ2cdeRhO02iuK6FUUVM" crossorigin="anonymous" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" integrity="sha384-QuGBSgV5Im3DzL2z+8Ko9/hqNy/N0O7zwvXAtfd1MvPKWa/UbeLV65cfm4BV5Wgq" crossorigin="anonymous">
    <link href="../assets/css/fonts.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo htmlspecialchars(assetUrl('assets/css/style.css', '..')); ?>">
    <link rel="stylesheet" href="<?php echo htmlspecialchars(assetUrl('assets/css/dashboard-new.css', '..')); ?>">
<?php renderThemeHandler(rtrim($base_url ?? (file_exists('config/db.php') ? '' : '../'), '/')); ?>
    <script src="<?php echo htmlspecialchars(assetUrl('assets/js/utils.js', '..')); ?>"></script>

    <?php renderAppThemeStyles(['assets/css/learning-layout.css'], '..'); ?>
</head>
<body class="<?php echo htmlspecialchars($bodyClassStr); ?>">

    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>

        <div class="main-container">
            <?php include '../includes/topbar.php'; ?>

            <main role="main" class="content-body app-page page-exam-lobby page-lobby">
                <div class="container-fluid p-0">
                    <div class="lobby-shell">
                        <section class="lobby-hero animate-in">
                            <div>
                                <div class="lobby-pulse mb-4">
                                    <div class="bg-white bg-opacity-25 rounded-4 d-inline-flex align-items-center justify-content-center" style="width:92px;height:92px;">
                                        <i class="bi bi-hourglass-split display-4 text-white"></i>
                                    </div>
                                </div>

                                <span class="waiting-ribbon mb-3"><i class="bi bi-broadcast-pin"></i>Lobby aktywne</span>
                                <h1 class="app-page-title fw-bold mb-2"><?= htmlspecialchars($session['title']) ?></h1>
                                <p class="mb-1 opacity-75">Nauczyciel: <strong><?= htmlspecialchars($session['teacher_name']) ?></strong></p>

                                <?php if ($session['description']): ?>
                                    <div class="alert bg-white bg-opacity-10 border-0 text-white mt-4">
                                        <i class="bi bi-info-circle me-1"></i><?= nl2br(htmlspecialchars($session['description'])) ?>
                                    </div>
                                <?php endif; ?>

                                <div class="lobby-stat-grid">
                                    <div class="lobby-stat-card">
                                        <div class="fw-bold h3 mb-0"><?= $session['question_count'] ?></div>
                                        <div class="small opacity-75">Pytań</div>
                                    </div>
                                    <div class="lobby-stat-card">
                                        <div class="fw-bold h3 mb-0" id="participantCount"><?= count($participants) ?></div>
                                        <div class="small opacity-75">Uczestników</div>
                                    </div>
                                    <div class="lobby-stat-card">
                                        <div class="fw-bold h3 mb-0"><?= $session['total_time'] ? $session['total_time'].'min' : '∞' ?></div>
                                        <div class="small opacity-75">Czas</div>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4">
                                <?php if ($session['anti_cheat_enabled']): ?>
                                    <div class="alert bg-warning bg-opacity-25 border-0 text-white small">
                                        <i class="bi bi-shield-lock-fill me-1"></i> <strong>Uwaga:</strong> Ten sprawdzian posiada zabezpieczenia anty-oszustw. 
                                        Nie przełączaj kart i nie opuszczaj pełnego ekranu.
                                    </div>
                                <?php endif; ?>

                                <div class="waiting-ribbon">
                                    <i class="bi bi-clock"></i>
                                    <strong>Oczekiwanie na rozpoczęcie przez nauczyciela...</strong>
                                </div>
                            </div>
                        </section>

                        <aside class="dashboard-panel lobby-side-card animate-in">
                            <div class="panel-header mb-3">
                                <h5 class="panel-title mb-0"><i class="bi bi-people me-2 text-primary"></i>Uczestnicy</h5>
                                <span class="badge text-bg-primary rounded-pill" id="participantCountAlt"><?= count($participants) ?></span>
                            </div>
                            <div class="vstack gap-2" id="participantsGrid">
                                        <?php foreach ($participants as $p): ?>
                                        <div class="participant-chip">
                                            <span class="participant-avatar"><?= htmlspecialchars(strtoupper(substr($p['first_name'], 0, 1))) ?></span>
                                            <div class="min-w-0">
                                                <div class="fw-bold"><?= htmlspecialchars(trim($p['first_name'] . ' ' . (!empty($p['last_name']) ? mb_substr($p['last_name'], 0, 1) . '.' : ''))) ?></div>
                                                <div class="small text-muted"><span class="participant-dot me-1"></span><?= htmlspecialchars($p['class']) ?></div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                            </div>
                        </aside>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script>
    let isTransitioning = false;
    function checkStatus() {
        if (isTransitioning) return;
        fetch('../ajax/exam_status.php?session=<?= $sessionId ?>')
            .then(r => {
                if (r.status === 403) {
                    isTransitioning = true;
                    if (window.appNotice) {
                        window.appNotice('Zostałeś wykluczony ze sprawdzianu przez nauczyciela.', 'danger');
                    }
                    setTimeout(() => { window.location.href = 'join.php'; }, 2000);
                    return null;
                }
                return r.json();
            })
            .then(data => {
                if (!data) return;
                if (data.error === 'forbidden') {
                    isTransitioning = true;
                    if (window.appNotice) {
                        window.appNotice('Zostałeś wykluczony ze sprawdzianu przez nauczyciela.', 'danger');
                    }
                    setTimeout(() => { window.location.href = 'join.php'; }, 2000);
                    return;
                }
                if (data.status === 'in_progress') {
                    isTransitioning = true;
                    window.location.href = 'take.php?session=<?= $sessionId ?>';
                } else if (data.status === 'finished' || data.status === 'expired') {
                    isTransitioning = true;
                    window.location.href = '../index.php';
                } else {
                    // Update participant count
                    if (data.participant_count !== undefined) {
                        const count1 = document.getElementById('participantCount');
                        const count2 = document.getElementById('participantCountAlt');
                        if (count1) count1.textContent = data.participant_count;
                        if (count2) count2.textContent = data.participant_count;
                    }

                    // Update participant list
                    if (data.participants) {
                        const grid = document.getElementById('participantsGrid');
                        if (grid) {
                            let html = '';
                            data.participants.forEach(p => {
                                const firstName = escapeHtml(p.first_name);
                                const lastNameInit = p.last_name ? escapeHtml(p.last_name.substring(0, 1)) + '.' : '';
                                const participantClass = escapeHtml(p.class);
                                const displayName = [firstName, lastNameInit].filter(Boolean).join(' ');
                                html += `
                                    <div class="participant-chip animate-in">
                                        <span class="participant-avatar">${firstName.substring(0, 1).toUpperCase()}</span>
                                        <div class="min-w-0">
                                            <div class="fw-bold">${displayName}</div>
                                            <div class="small text-muted"><span class="participant-dot me-1"></span>${participantClass}</div>
                                        </div>
                                    </div>
                                `;
                            });
                            grid.innerHTML = html;
                        }
                    }
                }
            })
            .catch(() => {});
    }
    setInterval(checkStatus, 1800);
    </script>
    <?php include '../includes/help_center.php'; ?>
</body>
</html>
