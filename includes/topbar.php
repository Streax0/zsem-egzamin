<?php
if (isset($pdo) && isset($_SESSION['user_id']) && function_exists('updateUserActivity')) {
    updateUserActivity($pdo, $_SESSION['user_id']);
}
$current_page = basename($_SERVER['PHP_SELF'], ".php");
// Determine base path by looking for a root-level file
$base_url = file_exists('config/db.php') ? '' : '../';
$isGuestTopbar = function_exists('isGuestMode') && isGuestMode();
$isFullyLoggedOut = !isset($_SESSION['user_id']) && !$isGuestTopbar;
$pageBlockAdminNotice = $_SESSION['feature_block_notice'] ?? null;
unset($_SESSION['feature_block_notice']);
$sandboxElementAdminNotice = $_SESSION['sandbox_element_block_notice'] ?? null;
unset($_SESSION['sandbox_element_block_notice']);
?>
<?php if (function_exists('renderThemeHandler')): ?>
<?php renderThemeHandler(rtrim($base_url, '/')); ?>
<?php else: ?>
<script src="<?php echo htmlspecialchars($base_url); ?>assets/js/theme-handler.js?v=<?php echo (int)@filemtime(__DIR__ . '/../assets/js/theme-handler.js'); ?>"></script>
<?php endif; ?>
<?php if (!$isGuestTopbar && isset($_SESSION['user_id'])): $appApiClientLoaded = true; ?>
<script src="<?php echo htmlspecialchars($base_url); ?>assets/js/api-client.js?v=<?php echo (int)@filemtime(__DIR__ . '/../assets/js/api-client.js'); ?>"></script>
<?php endif; ?>
<header class="top-header" role="banner">
    <a class="app-brand" href="<?php echo htmlspecialchars($base_url); ?>index.php" aria-label="ZSEM Tech — pulpit">
        <span class="app-brand-mark" aria-hidden="true"></span>
    </a>
    <button type="button" class="app-menu-toggle" id="sidebarToggle" aria-label="Otwórz menu" aria-controls="appNavigation" aria-expanded="false">
        <i class="bi bi-list" aria-hidden="true"></i><span>Menu</span>
    </button>
    <nav class="app-top-nav" aria-label="Szybka nawigacja">
        <?php
        $topSection = match ($current_page) {
            'course_view', 'course_learn' => 'courses',
            'result' => 'test',
            default => $current_page,
        };
        $showTopSection = !str_contains($_SERVER['PHP_SELF'], '/admin/') && !str_contains($_SERVER['PHP_SELF'], '/teacher/');
        foreach (['index.php' => 'Pulpit', 'courses.php' => 'Kursy', 'test.php?setup=1&new=1' => 'Testy'] as $path => $label): ?>
            <a href="<?php echo htmlspecialchars($base_url . $path); ?>" <?php echo $showTopSection && $topSection === basename(strtok($path, '?'), '.php') ? 'aria-current="' . ($current_page === $topSection ? 'page' : 'true') . '"' : ''; ?>><?php echo htmlspecialchars($label); ?></a>
        <?php endforeach; ?>
    </nav>
    
    <?php
    $pageLabels = [
        'index' => 'Pulpit', 'courses' => 'Kursy', 'course_view' => 'Kurs',
        'course_learn' => 'Nauka', 'categories' => 'Kategorie', 'lessons' => 'Lekcje',
        'test' => 'Testy', 'practice' => 'Praktyka', 'flashcards' => 'Fiszki',
        'dictionary' => 'Słownik', 'ranking' => 'Ranking', 'profile' => 'Profil',
        'progress' => 'Postęp', 'settings' => 'Ustawienia', 'history' => 'Historia',
        'goals' => 'Cele', 'notifications' => 'Powiadomienia', 'social' => 'Społeczność',
        'result' => 'Wyniki', 'qualification' => 'Kwalifikacja', 'lobby' => 'Lobby',
        'join' => 'Dołącz do sprawdzianu', 'take' => 'Rozwiązywanie',
        'search_users' => 'Użytkownicy'
    ];
    $pageContext = $pageLabels[$current_page] ?? 'ZSEM Tech';
    if ($current_page === 'index' && str_contains($_SERVER['PHP_SELF'], '/teacher/')) $pageContext = 'Panel nauczyciela';
    if ($current_page === 'index' && str_contains($_SERVER['PHP_SELF'], '/admin/')) $pageContext = 'Panel administratora';
    ?>
    <div class="topbar-context" aria-label="Bieżący widok">
        <span>Przestrzeń nauki</span><i class="bi bi-chevron-right" aria-hidden="true"></i>
        <strong><?php echo htmlspecialchars($pageContext); ?></strong>
    </div>

    <?php
    $unreadCount = 0;
    $notifications = [];
    $mfaPromptNotification = null;
    $topbarUser = [
        'role' => $isFullyLoggedOut ? 'guest' : ($isGuestTopbar ? 'guest' : ($_SESSION['role'] ?? 'user')),
        'username' => $isFullyLoggedOut ? 'Niezalogowany' : ($isGuestTopbar ? 'Gosc' : ($_SESSION['username'] ?? '')),
        'first_name' => '',
        'last_name' => '',
        'is_verified' => 0,
        'xp' => 0,
        'avatar_path' => '',
    ];
    if (!$isGuestTopbar && isset($pdo) && isset($_SESSION['user_id']) && function_exists('getUnreadNotificationsCount') && function_exists('getNotifications')) {
        if (function_exists('syncAppStatusNotificationsForUser')) {
            syncAppStatusNotificationsForUser($pdo, (int)$_SESSION['user_id']);
        }
        $unreadCount = getUnreadNotificationsCount($pdo, $_SESSION['user_id']);
        $notifications = getNotifications($pdo, $_SESSION['user_id'], 5);
        try {
            $stmtTopbarUser = $pdo->prepare("SELECT username, first_name, last_name, role, is_verified, xp, avatar_path FROM users WHERE id = ? LIMIT 1");
            $stmtTopbarUser->execute([$_SESSION['user_id']]);
            $rowTopbarUser = $stmtTopbarUser->fetch(PDO::FETCH_ASSOC);
            if ($rowTopbarUser) {
                $topbarUser = array_merge($topbarUser, $rowTopbarUser);
            }
        } catch (Exception $e) {
            // Keep session fallback.
        }
        if (function_exists('getPendingOptionalMfaPrompt')) {
            $mfaPromptNotification = getPendingOptionalMfaPrompt(
                $pdo,
                (int)$_SESSION['user_id'],
                (string)($topbarUser['role'] ?? $_SESSION['role'] ?? 'user')
            );
        }
    }
    $decisionNotification = null;
    foreach ($notifications as $candidateNotification) {
        if (empty($candidateNotification['is_read']) && in_array($candidateNotification['type'] ?? '', ['teacher_application_approved', 'teacher_application_rejected'], true)) {
            $decisionNotification = $candidateNotification;
            break;
        }
    }
    ?>
    <div class="topbar-actions ms-auto d-flex align-items-center">
    <a href="https://zsemtech.zsem.edu.pl" target="_blank" rel="noopener noreferrer" class="topbar-icon" title="ZSEM Tech" aria-label="ZSEM Tech">
        <i class="bi bi-laptop"></i>
    </a>
    <a href="https://zsem.edu.pl" target="_blank" rel="noopener noreferrer" class="topbar-icon" title="Strona szkoły" aria-label="Strona szkoły">
        <i class="bi bi-mortarboard"></i>
    </a>
    <div class="dropdown" id="notificationsDropdownRoot"
         data-feed-url="<?php echo htmlspecialchars($base_url . 'ajax/notifications_feed.php'); ?>"
         data-respond-url="<?php echo htmlspecialchars($base_url . 'ajax/duel_respond.php'); ?>"
         data-base-url="<?php echo htmlspecialchars($base_url); ?>"
         data-csrf="<?php echo htmlspecialchars(generateCsrfToken('notifications')); ?>">
        <button type="button" class="topbar-icon" id="notificationDropdown" data-bs-toggle="dropdown" aria-controls="notificationDropdownMenu" aria-expanded="false" aria-label="Pokaż powiadomienia">
            <i class="bi bi-bell" aria-hidden="true"></i>
            <span class="notification-badge<?php echo $unreadCount > 0 ? '' : ' d-none'; ?>" id="notificationBadge" aria-live="polite">
                <?php echo $unreadCount > 9 ? '9+' : $unreadCount; ?>
            </span>
        </button>
        <div class="dropdown-menu dropdown-menu-end topbar-dropdown notification-dropdown" id="notificationDropdownMenu" aria-labelledby="notificationDropdown">
            <div class="notification-dropdown-header">
                <div>
                    <h6 class="mb-0 fw-bold">Powiadomienia</h6>
                    <span class="notification-dropdown-sub">Ostatnia aktywność</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <form action="<?php echo $base_url; ?>actions/mark_read.php" method="POST" class="m-0<?php echo $unreadCount > 0 ? '' : ' d-none'; ?>" id="notificationMarkReadForm">
                        <?php echo csrfTokenField('notifications'); ?>
                        <button type="submit" class="notification-action" title="Oznacz wszystkie jako przeczytane" aria-label="Oznacz wszystkie jako przeczytane">
                            <i class="bi bi-check2-all" aria-hidden="true"></i>
                        </button>
                    </form>
                    <form action="<?php echo $base_url; ?>actions/delete_notification.php" method="POST" class="m-0<?php echo !empty($notifications) ? '' : ' d-none'; ?>" id="notificationClearAllForm" onsubmit="return appConfirmSubmit(this, 'Usunąć wszystkie powiadomienia?')">
                        <?php echo csrfTokenField('notifications'); ?>
                        <input type="hidden" name="delete_all" value="1">
                        <button type="submit" class="notification-action notification-action-delete" title="Usuń wszystkie powiadomienia" aria-label="Usuń wszystkie powiadomienia">
                            <i class="bi bi-trash3" aria-hidden="true"></i>
                        </button>
                    </form>
                </div>
            </div>
            <div class="notification-list" id="notificationList" data-poll-interval="12000">
                <?php if (!$isGuestTopbar && !empty($_SESSION['user_id'])): ?>
                    <?php echo renderNotificationsDropdownListHtml($pdo, (int)$_SESSION['user_id'], $notifications, $base_url); ?>
                <?php else: ?>
                    <div class="p-4 text-center text-muted notification-empty-state">
                        <p class="small mb-0">Zaloguj się, aby zobaczyć powiadomienia.</p>
                    </div>
                <?php endif; ?>
            </div>
            <div class="notification-dropdown-footer">
                <a href="<?php echo $base_url; ?>user/notifications.php" class="notification-see-all">Wszystkie powiadomienia <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            </div>
        </div>
    </div>
    
    <div class="dropdown">
        <button type="button" class="user-profile-info dropdown-toggle" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu użytkownika">
            <span class="user-profile-text d-none d-sm-block">
                <span class="user-profile-name"><?php echo htmlspecialchars(function_exists('userDisplayName') ? userDisplayName($topbarUser) : ($_SESSION['username'] ?? 'admin')); ?><?php echo function_exists('getUserBadgeHtml') ? getUserBadgeHtml($topbarUser['role'] ?? ($_SESSION['role'] ?? 'user'), (int)($topbarUser['is_verified'] ?? 0)) : ''; ?></span>
                <span class="user-profile-role">
                    <?php 
                    $role = $topbarUser['role'] ?? ($_SESSION['role'] ?? 'user');
                    switch($role) {
                        case 'admin': echo 'Administrator'; break;
                        case 'dyrektor': echo 'Dyrektor'; break;
                        case 'teacher': echo 'Nauczyciel'; break;
                        case 'guest': echo 'Gość'; break;
                        default:
                            if (function_exists('getRankInfoByXp')) {
                                try {
                                    $rankTop = getRankInfoByXp((int)($topbarUser['xp'] ?? 0));
                                    echo htmlspecialchars($rankTop['name']);
                                } catch (Exception $e) {
                                    echo 'Uczeń';
                                }
                            } else {
                                echo 'Uczeń';
                            }
                            break;
                    }
                    ?>
                </span>
            </span>
            <span class="user-avatar-small">
                <?php
                $topbarAvatar = (string)($topbarUser['avatar_path'] ?? '');
                if ($topbarAvatar !== '' && preg_match('~^uploads/avatars/[a-zA-Z0-9_.-]+\.webp$~', $topbarAvatar)):
                ?>
                    <img src="<?php echo $base_url . htmlspecialchars($topbarAvatar); ?>" alt="" class="user-avatar-img" loading="eager" fetchpriority="high" decoding="async">
                <?php else: ?>
                    <?php echo strtoupper(substr(function_exists('userDisplayName') ? userDisplayName($topbarUser) : ($_SESSION['username'] ?? 'A'), 0, 1)); ?>
                <?php endif; ?>
            </span>
            <i class="bi bi-chevron-down user-profile-chevron d-none d-sm-inline" aria-hidden="true"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end topbar-dropdown user-profile-dropdown" aria-labelledby="userDropdown">
            <?php if ($isFullyLoggedOut || $isGuestTopbar): ?>
            <li><a class="dropdown-item" href="<?php echo $base_url; ?>test.php?setup=1&new=1"><i class="bi bi-journal-text"></i>Test jako gość</a></li>
            <li><a class="dropdown-item" href="<?php echo $base_url; ?>auth/login.php"><i class="bi bi-box-arrow-in-right"></i>Zaloguj</a></li>
            <li><a class="dropdown-item" href="<?php echo $base_url; ?>auth/register.php"><i class="bi bi-person-plus"></i>Załóż konto</a></li>
            <?php else: ?>
            <li><a class="dropdown-item" href="<?php echo $base_url; ?>user/profile.php"><i class="bi bi-person"></i>Mój profil</a></li>
            <li><a class="dropdown-item" href="<?php echo $base_url; ?>user/settings.php"><i class="bi bi-gear"></i>Ustawienia</a></li>
            <li><a class="dropdown-item" href="<?php echo $base_url; ?>user/progress.php"><i class="bi bi-graph-up"></i>Statystyki</a></li>
            <?php endif; ?>
            <?php if (!$isFullyLoggedOut): ?>
            <li><hr class="dropdown-divider"></li>
            <li>
                <form action="<?php echo $base_url; ?>actions/logout.php" method="POST" class="m-0">
                    <?php echo csrfTokenField('logout'); ?>
                    <button type="submit" class="dropdown-item text-danger">
                        <i class="bi <?php echo $isGuestTopbar ? 'bi-door-open' : 'bi-box-arrow-right'; ?>"></i><?php echo $isGuestTopbar ? 'Wyjdź' : 'Wyloguj się'; ?>
                    </button>
                </form>
            </li>
            <?php endif; ?>
        </ul>
    </div>
    </div>
</header>

<?php if (is_array($mfaPromptNotification) && !in_array(basename($_SERVER['PHP_SELF'] ?? ''), ['host_exam.php', 'exam_details.php', 'take.php', 'lobby.php'], true)): ?>
<style>
.mfa-choice-dialog {
    width: min(92vw, 520px);
    padding: 0;
    border: 0;
    border-radius: 24px;
    color: #0f172a;
    background: #fff;
    box-shadow: 0 28px 80px rgba(15, 23, 42, .28);
}
.mfa-choice-dialog::backdrop { background: rgba(15, 23, 42, .62); backdrop-filter: blur(5px); }
.mfa-choice-dialog-card { padding: 2rem; text-align: center; }
.mfa-choice-dialog-icon {
    width: 72px;
    height: 72px;
    margin: 0 auto 1rem;
    border-radius: 22px;
    display: grid;
    place-items: center;
    color: #1d4ed8;
    background: #dbeafe;
    font-size: 2rem;
}
.mfa-choice-dialog-actions { display: grid; grid-template-columns: 1fr 1fr; gap: .75rem; margin-top: 1.5rem; }
body.dark-mode .mfa-choice-dialog { color: #e5e7eb; background: #1e293b; }
body.dark-mode .mfa-choice-dialog .text-muted { color: #cbd5e1 !important; }
@media (max-width: 575.98px) {
    .mfa-choice-dialog-card { padding: 1.5rem; }
    .mfa-choice-dialog-actions { grid-template-columns: 1fr; }
}
</style>
<dialog class="mfa-choice-dialog" id="optionalMfaPrompt" aria-labelledby="optionalMfaPromptTitle" aria-describedby="optionalMfaPromptText">
    <div class="mfa-choice-dialog-card">
        <div class="mfa-choice-dialog-icon"><i class="bi bi-shield-lock" aria-hidden="true"></i></div>
        <h2 class="h4 fw-bold mb-2" id="optionalMfaPromptTitle">Włączyć uwierzytelnianie 2FA?</h2>
        <p class="text-muted mb-0" id="optionalMfaPromptText">2FA dodatkowo chroni konto nauczyciela lub dyrektora. Po wybraniu „Ustaw teraz” zeskanujesz kod QR i aktywujesz zabezpieczenie kodem z aplikacji.</p>
        <form action="<?php echo htmlspecialchars($base_url); ?>actions/respond_mfa_prompt.php" method="POST" class="mfa-choice-dialog-actions">
            <?php echo csrfTokenField('mfa_prompt'); ?>
            <input type="hidden" name="notification_id" value="<?php echo (int)$mfaPromptNotification['id']; ?>">
            <button type="submit" class="btn btn-light border rounded-pill" name="decision" value="decline">Nie, dziękuję</button>
            <button type="submit" class="btn btn-primary rounded-pill" name="decision" value="accept"><i class="bi bi-phone-lock me-1"></i>Tak, ustaw teraz</button>
        </form>
        <div class="small text-muted mt-3">Po odmowie 2FA pozostanie wyłączone. Nadal możesz włączyć je ręcznie w Ustawieniach → Bezpieczeństwo.</div>
    </div>
</dialog>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const dialog = document.getElementById('optionalMfaPrompt');
    if (!dialog) return;
    dialog.addEventListener('cancel', (event) => event.preventDefault());
    if (typeof dialog.showModal === 'function') {
        dialog.showModal();
    } else {
        dialog.setAttribute('open', '');
    }
});
</script>
<?php endif; ?>

<?php
$guestRestrictedNotice = $_SESSION['guest_restricted_notice'] ?? null;
unset($_SESSION['guest_restricted_notice']);
if ($isGuestTopbar || $isFullyLoggedOut || $guestRestrictedNotice || isset($_GET['guest_prompt'])):
?>
<style>
/* ===== Guest Restricted Modal Animations & Glassmorphism ===== */
.guest-restricted-dialog {
    width: min(92vw, 460px);
    padding: 0;
    border: 0;
    border-radius: 28px;
    background: #ffffff;
    box-shadow: 0 30px 90px rgba(15, 23, 42, 0.35), 0 0 0 1px rgba(15, 23, 42, 0.06);
    overflow: hidden;
    position: fixed;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%) scale(0.85);
    opacity: 0;
    transition: opacity 0.35s cubic-bezier(0.16, 1, 0.3, 1), transform 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
    margin: 0;
}
.guest-restricted-dialog[open] {
    opacity: 1;
    transform: translate(-50%, -50%) scale(1);
}
.guest-restricted-dialog::backdrop {
    background: rgba(15, 23, 42, 0.68);
    backdrop-filter: blur(12px) saturate(180%);
    -webkit-backdrop-filter: blur(12px) saturate(180%);
    opacity: 0;
    transition: opacity 0.3s ease;
}
.guest-restricted-dialog[open]::backdrop {
    opacity: 1;
}
.guest-dialog-card {
    position: relative;
    padding: 2.25rem 2rem 1.85rem;
    text-align: center;
    background: radial-gradient(circle at top, rgba(245, 158, 11, 0.1) 0%, transparent 65%);
}
.guest-dialog-glow {
    position: absolute;
    top: -40px;
    left: 50%;
    transform: translateX(-50%);
    width: 220px;
    height: 220px;
    background: radial-gradient(circle, rgba(245, 158, 11, 0.3) 0%, rgba(245, 158, 11, 0) 70%);
    filter: blur(35px);
    pointer-events: none;
}
.guest-dialog-icon-wrap {
    position: relative;
    width: 76px;
    height: 76px;
    margin: 0 auto 1.15rem;
    display: flex;
    align-items: center;
    justify-content: center;
}
.guest-dialog-icon-ring {
    position: absolute;
    inset: -6px;
    border-radius: 26px;
    border: 2px dashed rgba(245, 158, 11, 0.45);
    animation: guestIconSpin 22s linear infinite;
}
@keyframes guestIconSpin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}
.guest-dialog-icon {
    width: 68px;
    height: 68px;
    border-radius: 22px;
    background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.9rem;
    box-shadow: 0 12px 28px rgba(245, 158, 11, 0.45);
    animation: guestIconFloat 3s ease-in-out infinite alternate;
}
@keyframes guestIconFloat {
    0% { transform: translateY(0) scale(1); }
    100% { transform: translateY(-4px) scale(1.04); }
}
.guest-benefit-pill {
    background: rgba(15, 23, 42, 0.03);
    border: 1px solid rgba(15, 23, 42, 0.06);
    border-radius: 14px;
    padding: 0.55rem 0.85rem;
    display: flex;
    align-items: center;
    gap: 0.65rem;
    font-size: 0.82rem;
    text-align: left;
    transition: transform 0.2s ease, background 0.2s ease;
}
.guest-benefit-pill:hover {
    transform: translateY(-2px);
    background: rgba(15, 23, 42, 0.06);
}
.guest-btn-primary {
    background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%) !important;
    color: #ffffff !important;
    font-weight: 700 !important;
    border: 0 !important;
    border-radius: 999px !important;
    padding: 0.75rem 1.5rem !important;
    box-shadow: 0 10px 25px rgba(245, 158, 11, 0.35) !important;
    transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1) !important;
}
.guest-btn-primary:hover {
    transform: translateY(-2px) scale(1.02) !important;
    box-shadow: 0 14px 35px rgba(245, 158, 11, 0.5) !important;
    color: #ffffff !important;
}
.guest-btn-secondary {
    background: rgba(15, 23, 42, 0.04) !important;
    color: #0f172a !important;
    font-weight: 600 !important;
    border: 1px solid rgba(15, 23, 42, 0.1) !important;
    border-radius: 999px !important;
    padding: 0.7rem 1.5rem !important;
    transition: all 0.25s ease !important;
}
.guest-btn-secondary:hover {
    background: rgba(15, 23, 42, 0.08) !important;
    transform: translateY(-1px) !important;
}
.guest-dialog-close {
    position: absolute;
    top: 1rem;
    right: 1rem;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    border: 0;
    background: rgba(15, 23, 42, 0.05);
    color: #64748b;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s ease;
    z-index: 2;
}
.guest-dialog-close:hover {
    background: rgba(15, 23, 42, 0.1);
    color: #0f172a;
    transform: rotate(90deg);
}

/* ===== Dark Mode ===== */
body.dark-mode .guest-restricted-dialog {
    background: #0f172a;
    border: 1px solid rgba(255, 255, 255, 0.1);
    box-shadow: 0 30px 90px rgba(0, 0, 0, 0.75), 0 0 0 1px rgba(255, 255, 255, 0.08);
}
body.dark-mode .guest-dialog-card {
    background: radial-gradient(circle at top, rgba(245, 158, 11, 0.14) 0%, transparent 65%);
}
body.dark-mode .guest-benefit-pill {
    background: rgba(255, 255, 255, 0.04);
    border-color: rgba(255, 255, 255, 0.08);
    color: #e2e8f0;
}
body.dark-mode .guest-btn-secondary {
    background: rgba(255, 255, 255, 0.06) !important;
    color: #f8fafc !important;
    border-color: rgba(255, 255, 255, 0.12) !important;
}
body.dark-mode .guest-btn-secondary:hover {
    background: rgba(255, 255, 255, 0.1) !important;
}
body.dark-mode .guest-dialog-close {
    background: rgba(255, 255, 255, 0.06);
    color: #94a3b8;
}
body.dark-mode .guest-dialog-close:hover {
    background: rgba(255, 255, 255, 0.12);
    color: #ffffff;
}
</style>

<dialog class="guest-restricted-dialog" id="guestRestrictedModal" aria-labelledby="guestRestrictedTitle" aria-describedby="guestRestrictedText">
    <button type="button" class="guest-dialog-close" onclick="closeGuestModal()" aria-label="Zamknij popup">
        <i class="bi bi-x-lg"></i>
    </button>
    <div class="guest-dialog-card">
        <div class="guest-dialog-glow"></div>
        
        <div class="guest-dialog-icon-wrap">
            <div class="guest-dialog-icon-ring"></div>
            <div class="guest-dialog-icon">
                <i class="bi bi-lock-fill" aria-hidden="true"></i>
            </div>
        </div>

        <div class="badge bg-warning bg-opacity-25 text-warning px-3 py-1 rounded-pill fw-bold text-uppercase small mb-2" style="letter-spacing: 0.05em; font-size: 0.72rem;">
            <i class="bi bi-stars me-1"></i>Strefa Zalogowanego
        </div>

        <h2 class="h4 fw-800 mb-2" id="guestRestrictedTitle" style="color: var(--text-main, #0f172a);">
            <?php echo htmlspecialchars((string)($guestRestrictedNotice['title'] ?? 'Dostęp tylko dla zalogowanych')); ?>
        </h2>
        
        <p class="text-muted mb-3" id="guestRestrictedText" style="font-size: 0.88rem; line-height: 1.55;">
            <?php echo htmlspecialchars((string)($guestRestrictedNotice['message'] ?? 'Ta kategoria i zaawansowane sekcje platformy są dostępne wyłącznie dla zalogowanych uczniów. Załóż darmowe konto w 30 sekund i zyskaj pełen dostęp!')); ?>
        </p>

        <!-- Benefits grid -->
        <div class="d-flex flex-column gap-2 mb-3">
            <div class="guest-benefit-pill">
                <div class="rounded-circle bg-warning bg-opacity-20 text-warning p-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; font-size: 0.85rem;">
                    <i class="bi bi-trophy-fill"></i>
                </div>
                <div>
                    <div class="fw-bold" style="line-height: 1.2;">Szkolny Ranking & Punkty XP</div>
                    <div class="text-muted" style="font-size: 0.72rem;">Zbieraj punkty za każdy test i zdobywaj odznaki</div>
                </div>
            </div>
            <div class="guest-benefit-pill">
                <div class="rounded-circle bg-info bg-opacity-20 text-info p-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; font-size: 0.85rem;">
                    <i class="bi bi-swords"></i>
                </div>
                <div>
                    <div class="fw-bold" style="line-height: 1.2;">Pojedynki 1 na 1 z klasą</div>
                    <div class="text-muted" style="font-size: 0.72rem;">Rzucaj wyzwania znajomym na pytania CKE</div>
                </div>
            </div>
            <div class="guest-benefit-pill">
                <div class="rounded-circle bg-success bg-opacity-20 text-success p-1 d-flex align-items-center justify-content-center" style="width: 28px; height: 28px; font-size: 0.85rem;">
                    <i class="bi bi-graph-up-arrow"></i>
                </div>
                <div>
                    <div class="fw-bold" style="line-height: 1.2;">Trwały zapis postępów</div>
                    <div class="text-muted" style="font-size: 0.72rem;">Historia odpowiedzi, statystyki i analiza błędów</div>
                </div>
            </div>
        </div>

        <div class="d-flex flex-column gap-2">
            <a href="<?php echo htmlspecialchars($base_url); ?>auth/register.php" class="btn guest-btn-primary d-flex align-items-center justify-content-center gap-2">
                <i class="bi bi-person-plus-fill"></i>
                <span>Załóż darmowe konto</span>
            </a>
            <a href="<?php echo htmlspecialchars($base_url); ?>auth/login.php" class="btn guest-btn-secondary d-flex align-items-center justify-content-center gap-2">
                <i class="bi bi-box-arrow-in-right"></i>
                <span>Zaloguj się</span>
            </a>
            <button type="button" class="btn btn-link text-muted text-decoration-none py-1 small mt-1" onclick="closeGuestModal()">
                Kontynuuj jako gość
            </button>
        </div>
    </div>
</dialog>

<script>
window.closeGuestModal = function() {
    const modal = document.getElementById('guestRestrictedModal');
    if (!modal) return;
    if (typeof modal.close === 'function') {
        modal.close();
    } else {
        modal.removeAttribute('open');
    }
};

window.showGuestRestrictedPrompt = function(title, message) {
    const modal = document.getElementById('guestRestrictedModal');
    if (!modal) return;
    if (title) {
        const titleEl = document.getElementById('guestRestrictedTitle');
        if (titleEl) titleEl.textContent = title;
    }
    if (message) {
        const textEl = document.getElementById('guestRestrictedText');
        if (textEl) textEl.textContent = message;
    }
    if (typeof modal.showModal === 'function') {
        modal.showModal();
    } else {
        modal.setAttribute('open', '');
    }
};

document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('guestRestrictedModal');
    if (modal) {
        // Close on backdrop click
        modal.addEventListener('click', function(e) {
            const rect = modal.getBoundingClientRect();
            const isInDialog = (rect.top <= e.clientY && e.clientY <= rect.top + rect.height
                && rect.left <= e.clientX && e.clientX <= rect.left + rect.width);
            if (!isInDialog) {
                closeGuestModal();
            }
        });
    }

    <?php if ($guestRestrictedNotice || isset($_GET['guest_prompt'])): ?>
    window.showGuestRestrictedPrompt();
    <?php endif; ?>

    document.querySelectorAll('[data-guest-restricted]').forEach(el => {
        el.addEventListener('click', function(e) {
            e.preventDefault();
            const featureName = this.getAttribute('data-guest-feature') || 'Ta sekcja';
            window.showGuestRestrictedPrompt(
                'Dostęp tylko dla zalogowanych',
                featureName + ' jest dostępna wyłącznie dla zarejestrowanych uczniów. Załóż darmowe konto w 30 sekund lub zaloguj się, aby uzyskać pełny dostęp!'
            );
        });
    });
});
</script>
<?php endif; ?>

<?php if (is_array($pageBlockAdminNotice)): ?>
<div class="container-fluid px-4 pt-3 feature-block-notice">
    <div class="alert alert-warning border-0 shadow-sm mb-0" role="status">
        <div class="d-flex gap-2 align-items-start">
            <i class="bi bi-lock-fill mt-1"></i>
            <div>
                <strong>Kategoria jest obecnie wyłączona dla wybranych ról.</strong>
                <div class="small">
                    <?php echo htmlspecialchars((string)($pageBlockAdminNotice['category_label'] ?? 'Kategoria')); ?>
                    · <?php echo htmlspecialchars((string)($pageBlockAdminNotice['moderator_label'] ?? 'Administrator')); ?>
                    · <?php echo htmlspecialchars((string)($pageBlockAdminNotice['disabled_date'] ?? date('d.m.Y H:i'))); ?>
                    <?php $noticeRoles = $pageBlockAdminNotice['target_role_labels'] ?? []; ?>
                    <?php if (is_array($noticeRoles) && $noticeRoles): ?>
                        · role: <?php echo htmlspecialchars(implode(', ', array_map('strval', $noticeRoles))); ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (is_array($sandboxElementAdminNotice)): ?>
<div class="container-fluid px-4 pt-3 sandbox-element-block-notice">
    <div class="alert alert-info border-0 shadow-sm mb-0" role="status">
        <div class="d-flex gap-2 align-items-start">
            <i class="bi bi-unlock-fill mt-1"></i>
            <div>
                <strong>Element sandboxa jest wyłączony dla wybranych ról, ale masz dostęp administracyjny.</strong>
                <div class="small">
                    <?php echo htmlspecialchars((string)($sandboxElementAdminNotice['element_label'] ?? 'Element sandboxa')); ?>
                    · <?php echo htmlspecialchars((string)($sandboxElementAdminNotice['moderator_label'] ?? 'Administrator')); ?>
                    · <?php echo htmlspecialchars((string)($sandboxElementAdminNotice['disabled_date'] ?? date('d.m.Y H:i'))); ?>
                    <?php $sandboxNoticeRoles = $sandboxElementAdminNotice['target_role_labels'] ?? []; ?>
                    <?php if (is_array($sandboxNoticeRoles) && $sandboxNoticeRoles): ?>
                        · role: <?php echo htmlspecialchars(implode(', ', array_map('strval', $sandboxNoticeRoles))); ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php
$isTeacherAreaTopbar = !$isGuestTopbar
    && isset($_SESSION['user_id'])
    && in_array($_SESSION['role'] ?? '', ['teacher', 'admin', 'dyrektor'], true)
    && strpos(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''), '/teacher/') !== false;
if ($isTeacherAreaTopbar):
$teacherOpsCurrent = basename(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''));
$teacherOpsLinks = [
    ['href' => 'teacher/index.php', 'icon' => 'bi-speedometer2', 'label' => 'Panel', 'files' => ['index.php']],
    ['href' => 'teacher/create_exam.php', 'icon' => 'bi-plus-circle', 'label' => 'Online', 'files' => ['create_exam.php', 'edit_exam.php', 'host_exam.php', 'exam_details.php', 'view_participant_result.php', 'clone_exam.php']],
    ['href' => 'teacher/pdf_generator.php', 'icon' => 'bi-file-earmark-text', 'label' => 'Generator', 'files' => ['pdf_generator.php', 'txt_generator.php', 'import_txt.php']],
    ['href' => 'teacher/custom_exams.php', 'icon' => 'bi-collection', 'label' => 'Baza własna', 'files' => ['custom_exams.php', 'custom_exam.php', 'custom_exam_edit.php']],
    ['href' => 'teacher/requests.php', 'icon' => 'bi-inbox', 'label' => 'Zgłoszenia', 'files' => ['requests.php']],
];
?>
<nav class="teacher-ops-strip" aria-label="Narzędzia sprawdzianów nauczyciela" data-teacher-ops-strip="1">
    <?php foreach ($teacherOpsLinks as $link): ?>
        <?php $isCurrentTeacherOp = in_array($teacherOpsCurrent, $link['files'], true); ?>
        <a href="<?php echo htmlspecialchars($base_url . $link['href']); ?>" class="<?php echo $isCurrentTeacherOp ? 'active teacher-ops-strip-current' : ''; ?>" <?php echo $isCurrentTeacherOp ? 'aria-current="page"' : ''; ?>>
            <i class="bi <?php echo htmlspecialchars($link['icon']); ?>"></i><?php echo htmlspecialchars($link['label']); ?>
        </a>
    <?php endforeach; ?>
</nav>
<?php endif; ?>

<div class="modal fade app-status-modal" id="appStatusModal" tabindex="-1" aria-labelledby="appStatusModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <div>
                    <span class="badge rounded-pill text-bg-info mb-2" id="appStatusModalLevel">Status</span>
                    <h5 class="modal-title fw-900" id="appStatusModalLabel">Status</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zamknij"></button>
            </div>
            <div class="modal-body pt-3">
                <p class="app-status-modal-body mb-3" id="appStatusModalBody"></p>
                <div class="app-status-modal-meta small text-muted" id="appStatusModalMeta"></div>
            </div>
        </div>
    </div>
</div>

<?php if ($decisionNotification): ?>
<?php
    $decisionApproved = ($decisionNotification['type'] ?? '') === 'teacher_application_approved';
    $decisionMessage = (string)($decisionNotification['message'] ?? '');
    if (function_exists('mb_check_encoding') && !mb_check_encoding($decisionMessage, 'UTF-8')) {
        $convertedDecisionMessage = @mb_convert_encoding($decisionMessage, 'UTF-8', 'Windows-1250');
        if ($convertedDecisionMessage !== false) {
            $decisionMessage = $convertedDecisionMessage;
        }
    }
    $decisionMessage = str_replace(["\r", "\0"], ["\n", ''], $decisionMessage);
    $decisionDateText = '';
    $decisionAdminText = '';
    $decisionNoteText = '';
    foreach (preg_split('/\n+/', $decisionMessage) ?: [] as $decisionLine) {
        $decisionLine = trim($decisionLine);
        if ($decisionLine === '') continue;
        if ($decisionDateText === '' && preg_match('/\d{2}\.\d{2}\.\d{4}\s+\d{2}:\d{2}/', $decisionLine, $dateMatch)) {
            $decisionDateText = $dateMatch[0];
        }
        if (stripos($decisionLine, 'Notatka:') !== false) {
            $decisionNoteText = trim(substr($decisionLine, strpos($decisionLine, ':') + 1));
            continue;
        }
        if (strpos($decisionLine, ':') !== false) {
            [$decisionKey, $decisionValue] = array_map('trim', explode(':', $decisionLine, 2));
            $decisionKeyLower = function_exists('mb_strtolower') ? mb_strtolower($decisionKey, 'UTF-8') : strtolower($decisionKey);
            if (
                $decisionAdminText === ''
                && $decisionValue !== ''
                && (
                    strpos($decisionKeyLower, 'podj') !== false
                    || preg_match('/^[lł]$/iu', $decisionKey)
                    || (stripos($decisionValue, 'administrator') !== false && stripos($decisionKeyLower, 'data') === false)
                )
            ) {
                $decisionAdminText = $decisionValue;
            }
        }
    }
    if ($decisionDateText === '' && !empty($decisionNotification['created_at'])) {
        $decisionTimestamp = strtotime((string)$decisionNotification['created_at']);
        if ($decisionTimestamp) {
            $decisionDateText = date('d.m.Y H:i', $decisionTimestamp);
        }
    }
    if ($decisionAdminText !== '' && isset($pdo)) {
        $adminUsernameCandidate = trim(preg_replace('/\s*\([^)]*\)\s*$/u', '', $decisionAdminText));
        $adminUsernameCandidate = ltrim($adminUsernameCandidate, '@');
        if ($adminUsernameCandidate !== '') {
            try {
                $adminLookupStmt = $pdo->prepare("SELECT username, first_name, last_name, role FROM users WHERE username = ? LIMIT 1");
                $adminLookupStmt->execute([$adminUsernameCandidate]);
                $adminLookup = $adminLookupStmt->fetch(PDO::FETCH_ASSOC);
                if ($adminLookup) {
                    $adminLookupName = function_exists('userDisplayName') ? userDisplayName($adminLookup) : ($adminLookup['username'] ?? $decisionAdminText);
                    $adminLookupHandle = function_exists('userHandle') ? userHandle($adminLookup) : '';
                    $adminLookupRole = function_exists('getUserRoleBadge') ? getUserRoleBadge($adminLookup['role'] ?? 'admin')['label'] : 'Administrator';
                    $decisionAdminText = $adminLookupName;
                    if ($adminLookupHandle !== '' && $adminLookupName !== ($adminLookup['username'] ?? '')) {
                        $decisionAdminText .= ' ' . $adminLookupHandle;
                    }
                    $decisionAdminText .= ' (' . $adminLookupRole . ')';
                }
            } catch (Exception $e) {
                // Keep parsed label.
            }
        }
    }
    if ($decisionAdminText === '') $decisionAdminText = 'Administrator';
    if ($decisionDateText === '') $decisionDateText = date('d.m.Y H:i');
    $decisionNotificationId = (int)($decisionNotification['id'] ?? 0);
    $decisionEsc = fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<style>
.role-decision-layer {
    position: fixed;
    inset: 0;
    z-index: 1090;
    display: grid;
    place-items: center;
    padding: 1rem;
    background: rgba(248, 250, 252, 0.42);
    backdrop-filter: blur(2px);
    opacity: 0;
    pointer-events: none;
    transition: opacity .16s ease;
}
.role-decision-layer.is-visible {
    opacity: 1;
    pointer-events: auto;
}
.role-decision-card {
    width: min(540px, 100%);
    border: 1px solid rgba(15, 23, 42, .1);
    border-radius: 20px;
    background: #fff;
    color: #0f172a;
    box-shadow: 0 24px 70px rgba(15, 23, 42, .22);
    padding: 1.25rem;
}
.role-decision-top {
    display: flex;
    gap: .9rem;
    align-items: flex-start;
}
.role-decision-icon {
    width: 46px;
    height: 46px;
    display: grid;
    place-items: center;
    border-radius: 14px;
    flex: 0 0 auto;
    font-size: 1.4rem;
}
.role-decision-card.is-approved .role-decision-icon {
    background: #dcfce7;
    color: #15803d;
}
.role-decision-card.is-rejected .role-decision-icon {
    background: #fee2e2;
    color: #b91c1c;
}
.role-decision-close {
    margin-left: auto;
    border: 0;
    background: transparent;
    color: #64748b;
    font-size: 1.35rem;
    line-height: 1;
    padding: .25rem;
}
.role-decision-close:hover {
    color: #0f172a;
}
.role-decision-title {
    margin: 0;
    font-size: 1.25rem;
    font-weight: 800;
}
.role-decision-copy {
    margin: .25rem 0 0;
    color: #475569;
}
.role-decision-details {
    display: grid;
    gap: .7rem;
    margin: 1rem 0 1.1rem;
}
.role-decision-detail {
    border: 1px solid rgba(15, 23, 42, .08);
    border-radius: 14px;
    background: #f8fafc;
    padding: .75rem .85rem;
}
.role-decision-detail dt {
    margin-bottom: .2rem;
    color: #64748b;
    font-size: .78rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .04em;
}
.role-decision-detail dd {
    margin: 0;
    color: #0f172a;
    font-weight: 700;
}
.role-decision-actions {
    display: flex;
    justify-content: flex-end;
    gap: .6rem;
    flex-wrap: wrap;
}
.role-decision-actions .btn {
    border-radius: 999px;
    padding-inline: 1.15rem;
    font-weight: 700;
}
body.dark-mode .role-decision-layer {
    background: rgba(15, 23, 42, .24);
}
body.dark-mode .role-decision-card {
    background: #111827;
    color: #f8fafc;
    border-color: rgba(148, 163, 184, .25);
}
body.dark-mode .role-decision-copy,
body.dark-mode .role-decision-close {
    color: #cbd5e1;
}
body.dark-mode .role-decision-detail {
    background: rgba(15, 23, 42, .6);
    border-color: rgba(148, 163, 184, .18);
}
body.dark-mode .role-decision-detail dt {
    color: #94a3b8;
}
body.dark-mode .role-decision-detail dd,
body.dark-mode .role-decision-close:hover {
    color: #fff;
}
</style>
<div
    class="role-decision-layer"
    id="roleDecisionLayer"
    aria-hidden="true"
    data-read-url="<?php echo $decisionEsc($base_url . 'actions/mark_read.php'); ?>"
    data-csrf="<?php echo $decisionEsc(generateCsrfToken('notifications')); ?>"
    data-notification-id="<?php echo $decisionNotificationId; ?>"
    data-storage-key="role-decision-read-<?php echo $decisionNotificationId; ?>"
>
    <section class="role-decision-card <?php echo $decisionApproved ? 'is-approved' : 'is-rejected'; ?>" role="dialog" aria-modal="true" aria-labelledby="roleDecisionTitle">
        <div class="role-decision-top">
            <div class="role-decision-icon" aria-hidden="true">
                <i class="bi <?php echo $decisionApproved ? 'bi-check2' : 'bi-x-lg'; ?>"></i>
            </div>
            <div>
                <h2 class="role-decision-title" id="roleDecisionTitle">
                    <?php echo $decisionApproved ? 'Aplikacja zaakceptowana' : 'Aplikacja odrzucona'; ?>
                </h2>
                <p class="role-decision-copy">
                    Twoja prośba o rolę nauczyciela została <?php echo $decisionApproved ? 'zaakceptowana' : 'odrzucona'; ?>.
                </p>
            </div>
            <button type="button" class="role-decision-close" data-role-decision-close aria-label="Zamknij">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>
        <dl class="role-decision-details">
            <div class="role-decision-detail">
                <dt>Data decyzji</dt>
                <dd><?php echo $decisionEsc($decisionDateText); ?></dd>
            </div>
            <div class="role-decision-detail">
                <dt>Decyzję podjął</dt>
                <dd><?php echo $decisionEsc($decisionAdminText); ?></dd>
            </div>
            <?php if ($decisionNoteText !== ''): ?>
            <div class="role-decision-detail">
                <dt>Notatka</dt>
                <dd><?php echo $decisionEsc($decisionNoteText); ?></dd>
            </div>
            <?php endif; ?>
        </dl>
        <div class="role-decision-actions">
            <a href="<?php echo $base_url; ?>user/notifications.php" class="btn btn-outline-primary" data-role-decision-go>Powiadomienia</a>
            <button type="button" class="btn btn-primary" data-role-decision-close>OK</button>
        </div>
    </section>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const layer = document.getElementById('roleDecisionLayer');
    if (!layer) return;
    const storageKey = layer.dataset.storageKey || '';
    if (storageKey && window.sessionStorage && sessionStorage.getItem(storageKey) === '1') return;
    layer.classList.add('is-visible');
    layer.setAttribute('aria-hidden', 'false');

    let acknowledged = false;
    const acknowledge = function(targetUrl) {
        if (acknowledged) {
            if (targetUrl) window.location.href = targetUrl;
            return;
        }
        acknowledged = true;
        if (storageKey && window.sessionStorage) sessionStorage.setItem(storageKey, '1');
        layer.classList.remove('is-visible');
        layer.setAttribute('aria-hidden', 'true');

        const body = new URLSearchParams();
        body.set('csrf_token', layer.dataset.csrf || '');
        body.set('notification_id', layer.dataset.notificationId || '0');

        const readUrl = layer.dataset.readUrl || 'actions/mark_read.php';
        const markReadRequest = window.AppApi
            ? window.AppApi.postForm(readUrl, body, { timeout: 8000 })
            : fetch(readUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: body.toString()
            });

        markReadRequest.catch(function() {}).finally(function() {
            if (targetUrl) window.location.href = targetUrl;
        });
    };

    layer.querySelectorAll('[data-role-decision-close]').forEach(function(button) {
        button.addEventListener('click', function() { acknowledge(''); });
    });
    layer.querySelectorAll('[data-role-decision-go]').forEach(function(link) {
        link.addEventListener('click', function(event) {
            event.preventDefault();
            acknowledge(link.href);
        });
    });
});
</script>
<?php endif; ?>

<!-- Sidebar Overlay for Mobile -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<button type="button" class="app-back-to-top" id="appBackToTop" aria-label="Przewiń na początek strony" hidden>
    <i class="bi bi-arrow-up" aria-hidden="true"></i><span>Do góry</span>
</button>

<?php if (!$isGuestTopbar && isset($_SESSION['user_id'])): ?>
<script src="<?php echo htmlspecialchars($base_url); ?>assets/js/notifications-poll.js?v=<?php echo (int)@filemtime(__DIR__ . '/../assets/js/notifications-poll.js'); ?>"></script>
<?php endif; ?>
<script src="<?php echo htmlspecialchars($base_url); ?>assets/js/app-navigation.js?v=<?php echo (int)@filemtime(__DIR__ . '/../assets/js/app-navigation.js'); ?>" defer></script>
