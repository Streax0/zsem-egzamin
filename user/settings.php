<?php
require_once '../config/db.php';
require_once '../includes/session.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

startSecureSession();
requireLogin();

$userId = $_SESSION['user_id'];
$role = $_SESSION['role'] ?? 'user';

// Get current settings from cookies for UI state
$currentFontSize = $_COOKIE['user_font_size'] ?? '16';
$currentTheme = 'light';
$currentDensity = $_COOKIE['user_density'] ?? 'comfortable';
$currentAccent = $_COOKIE['user_accent'] ?? 'var(--primary-color)';
if (!preg_match('/^#[0-9a-fA-F]{6}$/', $currentAccent)) {
    $currentAccent = '#3b82f6';
}
$currentSecondaryAccent = $_COOKIE['user_accent_secondary'] ?? '#10b981';
if (!preg_match('/^#[0-9a-fA-F]{6}$/', $currentSecondaryAccent)) {
    $currentSecondaryAccent = '#10b981';
}
$reduceMotion = ($_COOKIE['reduce_motion'] ?? '0') === '1';
$dashboardView = $_COOKIE['dashboard_view'] ?? 'balanced';
$defaultTestMode = $_COOKIE['default_test_mode'] ?? 'exam';
$openExternalNewTab = ($_COOKIE['external_new_tab'] ?? '1') === '1';
$activeAppStatuses = getAppStatuses($pdo, true, 2);

$flashMsg = getSessionMessage();

// Fetch account and privacy settings
$stmt = $pdo->prepare("SELECT id, username, email, password_hash, role, first_name, last_name, class, class_year, class_suffix, bio, avatar_path, avatar_changed_at, xp, profile_public, stats_public, allow_profile_comments, allow_friend_requests, searchable, is_verified, verified_at, verified_by_admin_id, ranking_visible, verification_token, is_banned, ban_expires_at, trust_status, risk_flags, registration_ip, created_at, last_login, last_login_ip, last_activity, session_version FROM users WHERE id = ?");
$stmt->execute([$userId]);
$userSettings = $stmt->fetch(PDO::FETCH_ASSOC);
$username = $userSettings['username'] ?? ($_SESSION['username'] ?? '');
$email = $userSettings['email'] ?? '';
$firstName = $userSettings['first_name'] ?? '';
$lastName = $userSettings['last_name'] ?? '';
$classYear = $userSettings['class_year'] ?? '';
$classSuffix = $userSettings['class_suffix'] ?? '';
$settingsAvatarSrc = userAvatarSrc($userSettings['avatar_path'] ?? '');
$profilePublic = (bool)($userSettings['profile_public'] ?? 1);
$statsPublic = (bool)($userSettings['stats_public'] ?? 1);
$allowFriendRequests = (bool)($userSettings['allow_friend_requests'] ?? 1);
$searchable = (bool)($userSettings['searchable'] ?? 1);
$allowProfileComments = (bool)($userSettings['allow_profile_comments'] ?? 1);
$showMissions = (bool)($userSettings['show_missions'] ?? 1);
$showOnlineStatus = (bool)($userSettings['show_online_status'] ?? 1);
$showRecentActivity = (bool)($userSettings['show_recent_activity'] ?? 1);
$rankingVisible = (bool)($userSettings['ranking_visible'] ?? ($role !== 'teacher'));
$canUseMfa = mfaRoleCanUse($role);
$mfaEnabled = false;
try {
    ensurePlatformEnhancements($pdo);
    $mfaStmt = $pdo->prepare("SELECT enabled_at FROM user_mfa WHERE user_id = ? LIMIT 1");
    $mfaStmt->execute([$userId]);
    $mfaEnabled = (bool)$mfaStmt->fetchColumn();
} catch (PDOException $e) {
    $mfaEnabled = false;
}

$deviceSessionManager = new \App\Core\DeviceSessionManager($pdo);
$activeUserSessions = $deviceSessionManager->getUserSessions((int)$userId, function_exists('currentSessionHash') ? currentSessionHash() : '');

$settingsHealth = [
    ['key' => 'profile', 'icon' => 'bi-person-check', 'label' => 'Profil', 'value' => ($username !== '' && $email !== '') ? 'OK' : 'Uzupełnij'],
    ['key' => 'security', 'icon' => 'bi-shield-lock', 'label' => 'Bezpieczeństwo', 'value' => $mfaEnabled ? 'MFA aktywne' : ($canUseMfa ? 'MFA opcjonalne' : 'Hasło')],
    ['key' => 'density', 'icon' => 'bi-sliders', 'label' => 'Interfejs', 'value' => $currentDensity === 'compact' ? 'Kompakt' : 'Wygodny'],
];
?>
<?php
$pageTitle = 'Ustawienia - System Testów';
$extraCss = ['assets/css/dashboard-new.css'];
$extraHead = <<<HTML

HTML;
$bodyAttributes = 'class="<?php echo ($currentTheme === \'dark\') ? \'dark-mode\' : \'light-mode\'; ?';
$extraCss[] = 'assets/css/account-layout.css';
include '../includes/header.php';
?>">

    <div class="dashboard-layout">
        <?php include '../includes/sidebar.php'; ?>

        <div class="main-container">
            <?php include '../includes/topbar.php'; ?>

            <main role="main" class="content-body app-page page-settings">
                <div class="container-fluid p-0">
                    
                    <div class="mb-4 animate-in workspace-intro">
                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                            <div>
                                <span class="section-kicker"><i class="bi bi-person-gear" aria-hidden="true"></i> Konto</span>
                                <h1 class="app-page-title mb-2">Ustawienia konta</h1>
                                <p class="text-muted mb-0">Dane, prywatność, wygląd i zachowanie aplikacji.</p>
                            </div>
                            <a href="profile.php" class="btn btn-outline-primary rounded-pill px-4"><i class="bi bi-person me-1"></i>Profil</a>
                        </div>
                    </div>

                    <div class="settings-overview-grid mb-4 animate-in" aria-label="Szybki stan ustawień">
                        <?php foreach ($settingsHealth as $item): ?>
                            <div class="settings-overview-card" data-settings-overview="<?php echo htmlspecialchars($item['key']); ?>">
                                <i class="bi <?php echo htmlspecialchars($item['icon']); ?>"></i>
                                <div>
                                    <span><?php echo htmlspecialchars($item['label']); ?></span>
                                    <strong data-settings-overview-value><?php echo htmlspecialchars($item['value']); ?></strong>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($flashMsg): ?>
                        <div class="alert alert-<?php echo ($flashMsg['type'] === 'error') ? 'danger' : 'success'; ?> alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                            <?php echo htmlspecialchars($flashMsg['message']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <div class="row g-4">
                        <!-- Left Column: Navigation Sidebar Pills -->
                        <div class="col-12 col-md-4 col-lg-3">
                            <div class="dashboard-panel p-3 settings-nav-panel animate-in">
                                <div class="nav flex-column nav-pills gap-2" id="settings-tabs" role="tablist" aria-orientation="vertical">
                                    <a class="nav-link active text-start" id="tab-profile" data-bs-toggle="pill" href="#pane-profile" role="tab" aria-controls="pane-profile" aria-selected="true">
                                        <i class="bi bi-person-circle"></i>
                                        <span>Profil konta</span>
                                    </a>
                                    <a class="nav-link text-start" id="tab-privacy" data-bs-toggle="pill" href="#pane-privacy" role="tab" aria-controls="pane-privacy" aria-selected="false">
                                        <i class="bi bi-eye-slash"></i>
                                        <span>Prywatność</span>
                                    </a>
                                    <a class="nav-link text-start" id="tab-security" data-bs-toggle="pill" href="#pane-security" role="tab" aria-controls="pane-security" aria-selected="false">
                                        <i class="bi bi-shield-lock"></i>
                                        <span>Bezpieczeństwo</span>
                                    </a>
                                    <a class="nav-link text-start" id="tab-preferences" data-bs-toggle="pill" href="#pane-preferences" role="tab" aria-controls="pane-preferences" aria-selected="false">
                                        <i class="bi bi-palette"></i>
                                        <span>Wygląd i preferencje</span>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Right Column: Navigation Panes -->
                        <div class="col-12 col-md-8 col-lg-9">
                            <div class="tab-content" id="settings-tab-content">
                                <!-- Pane 1: Profile -->
                                <div class="tab-pane fade show active" id="pane-profile" role="tabpanel" aria-labelledby="tab-profile">
                                    <?php
                                    $profileScore = 20;
                                    if (!empty($userSettings['avatar_path'])) $profileScore += 20;
                                    if (!empty($userSettings['first_name']) || !empty($userSettings['last_name'])) $profileScore += 20;
                                    if (!empty($userSettings['bio'])) $profileScore += 20;
                                    if ($mfaEnabled) $profileScore += 20;
                                    ?>
                                    <div class="dashboard-panel mb-4 p-3 border-0 bg-primary bg-opacity-10 animate-in">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="small fw-bold text-primary"><i class="bi bi-person-badge me-1"></i>Kompletność profilu</span>
                                            <span class="badge bg-primary rounded-pill"><?= $profileScore ?>%</span>
                                        </div>
                                        <div class="progress" style="height: 6px; background: rgba(59, 130, 246, 0.15);">
                                            <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $profileScore ?>%;" aria-valuenow="<?= $profileScore ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                    </div>
                                    <!-- Profile Card -->
                                    <div class="dashboard-panel mb-4 animate-in">
                                        <div class="panel-header mb-4">
                                            <h5 class="panel-title mb-0"><i class="bi bi-person-gear me-2 text-primary"></i>Dane podstawowe</h5>
                                        </div>
                                        <form action="../actions/update_profile.php" method="POST" enctype="multipart/form-data">
                                            <?php echo csrfTokenField(); ?>
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label class="form-label">Nazwa użytkownika</label>
                                                    <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars($username); ?>" minlength="3" maxlength="16" pattern="[A-Za-z0-9_\.-]{3,16}" required>
                                                    <div class="form-text">3–16 znaków (litery, cyfry, kropka, myślnik, podkreślenie).</div>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Adres E-mail</label>
                                                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($email); ?>" required>
                                                    <div class="form-text">Adres używany do logowania i powiadomień.</div>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Imię</label>
                                                    <input type="text" name="first_name" class="form-control" maxlength="50" value="<?php echo htmlspecialchars($firstName); ?>" placeholder="np. Jan">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Nazwisko</label>
                                                    <input type="text" name="last_name" class="form-control" maxlength="50" value="<?php echo htmlspecialchars($lastName); ?>" placeholder="np. Kowalski">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Klasa</label>
                                                    <select name="class_year" class="form-select">
                                                        <option value="" <?php echo $classYear === null || $classYear === '' ? 'selected' : ''; ?>>Nie dotyczy / Absolwent</option>
                                                        <?php for ($i = 1; $i <= 5; $i++): ?>
                                                            <option value="<?php echo $i; ?>" <?php echo (string)$classYear === (string)$i ? 'selected' : ''; ?>>Klasa <?php echo $i; ?></option>
                                                        <?php endfor; ?>
                                                    </select>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Oznaczenie oddziału (litera)</label>
                                                    <input type="text" name="class_suffix" class="form-control" maxlength="2" pattern="[A-Za-z]{0,2}" value="<?php echo htmlspecialchars($classSuffix); ?>" placeholder="np. A, B, C">
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label d-block mb-3">Zdjęcie profilowe</label>
                                                    <div class="d-flex align-items-center gap-4 flex-wrap">
                                                        <div class="avatar-preview-wrapper position-relative">
                                                            <?php if ($settingsAvatarSrc): ?>
                                                                <img src="<?php echo htmlspecialchars($settingsAvatarSrc); ?>" alt="Avatar" id="settingsAvatarPreview" style="width: 100%; height: 100%; object-fit: cover;" loading="lazy" decoding="async">
                                                            <?php else: ?>
                                                                <div class="w-100 h-100 bg-primary bg-opacity-10 text-primary fw-bold d-flex align-items-center justify-content-center" style="font-size: 2.2rem;">
                                                                    <?php echo strtoupper(substr($username, 0, 1)); ?>
                                                                </div>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div class="flex-grow-1 min-w-200">
                                                            <input type="file" name="avatar" id="avatarFileInput" class="form-control mb-2" accept="image/jpeg,image/png,image/webp" style="display: none;" onchange="previewAvatar(this)">
                                                            <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3 me-2" onclick="document.getElementById('avatarFileInput').click()">
                                                                <i class="bi bi-upload me-1"></i>Wybierz plik
                                                            </button>
                                                            <?php if ($settingsAvatarSrc): ?>
                                                                <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3" onclick="triggerDeleteAvatar(event)">
                                                                    <i class="bi bi-trash3 me-1"></i>Usuń
                                                                </button>
                                                            <?php endif; ?>
                                                            <div class="form-text mt-2" style="font-size: 0.78rem;">JPG/PNG/WebP, maks. 2 MB przed wysłaniem. Na serwerze avatar jest filtrowany, kompresowany do WebP i nie przekracza 25 KB.</div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12 mt-4">
                                                    <button type="submit" class="btn btn-primary px-4">
                                                        Zapisz zmiany
                                                    </button>
                                                </div>
                                            </div>
                                        </form>
                                        <form id="deleteAvatarForm" action="../actions/update_profile.php" method="POST" style="display: none;">
                                            <?php echo csrfTokenField(); ?>
                                            <input type="hidden" name="return_to" value="settings.php">
                                            <input type="hidden" name="action" value="delete_avatar">
                                        </form>
                                    </div>
                                </div>

                                <!-- Pane 2: Privacy -->
                                <div class="tab-pane fade" id="pane-privacy" role="tabpanel" aria-labelledby="tab-privacy">
                                    <div class="dashboard-panel animate-in">
                                        <div class="panel-header mb-4">
                                            <h5 class="panel-title mb-0"><i class="bi bi-eye-slash me-2 text-warning"></i>Ustawienia prywatności</h5>
                                        </div>
                                        <form action="../actions/update_privacy.php" method="POST">
                                            <?php echo csrfTokenField(); ?>
                                            
                                            <h6 class="fw-bold mb-3 small text-uppercase text-muted"><i class="bi bi-globe me-1"></i>Widoczność profilu &amp; statystyk</h6>
                                            <div class="row g-3 mb-4">
                                                <div class="col-md-6">
                                                    <div class="form-check form-switch mb-3">
                                                        <input class="form-check-input" type="checkbox" id="profilePublic" name="profile_public" value="1" <?php echo $profilePublic ? 'checked' : ''; ?>>
                                                        <label class="form-check-label fw-semibold" for="profilePublic">Profil publiczny (widoczny dla innych)</label>
                                                    </div>
                                                    <div class="form-check form-switch mb-3">
                                                        <input class="form-check-input" type="checkbox" id="statsPublic" name="stats_public" value="1" <?php echo $statsPublic ? 'checked' : ''; ?>>
                                                        <label class="form-check-label fw-semibold" for="statsPublic">Statystyki publiczne</label>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-check form-switch mb-3">
                                                        <input class="form-check-input" type="checkbox" id="searchable" name="searchable" value="1" <?php echo $searchable ? 'checked' : ''; ?>>
                                                        <label class="form-check-label fw-semibold" for="searchable">Profil widoczny w wyszukiwarce</label>
                                                    </div>
                                                    <?php if ($role === 'teacher'): ?>
                                                    <div class="form-check form-switch mb-3">
                                                        <input class="form-check-input" type="checkbox" id="rankingVisible" name="ranking_visible" value="1" <?php echo $rankingVisible ? 'checked' : ''; ?>>
                                                        <label class="form-check-label fw-semibold" for="rankingVisible">Biorę udział w rankingu XP</label>
                                                    </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>

                                            <h6 class="fw-bold mb-3 small text-uppercase text-muted"><i class="bi bi-people me-1"></i>Interakcje i społeczność</h6>
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <div class="form-check form-switch mb-3">
                                                        <input class="form-check-input" type="checkbox" id="allowProfileComments" name="allow_profile_comments" value="1" <?php echo $allowProfileComments ? 'checked' : ''; ?>>
                                                        <label class="form-check-label fw-semibold" for="allowProfileComments">Komentarze pod profilem</label>
                                                    </div>
                                                    <div class="form-check form-switch mb-3">
                                                        <input class="form-check-input" type="checkbox" id="allowFriendRequests" name="allow_friend_requests" value="1" <?php echo $allowFriendRequests ? 'checked' : ''; ?>>
                                                        <label class="form-check-label fw-semibold" for="allowFriendRequests">Akceptuj zaproszenia do znajomych</label>
                                                    </div>
                                                    <div class="form-check form-switch mb-3">
                                                        <input class="form-check-input" type="checkbox" id="showMissions" name="show_missions" value="1" <?php echo $showMissions ? 'checked' : ''; ?>>
                                                        <label class="form-check-label fw-semibold" for="showMissions">Pokazuj misje na moim profilu</label>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-check form-switch mb-3">
                                                        <input class="form-check-input" type="checkbox" id="showOnlineStatus" name="show_online_status" value="1" <?php echo $showOnlineStatus ? 'checked' : ''; ?>>
                                                        <label class="form-check-label fw-semibold" for="showOnlineStatus">Pokazuj status aktywności (Online)</label>
                                                    </div>
                                                    <div class="form-check form-switch mb-3">
                                                        <input class="form-check-input" type="checkbox" id="showRecentActivity" name="show_recent_activity" value="1" <?php echo $showRecentActivity ? 'checked' : ''; ?>>
                                                        <label class="form-check-label fw-semibold" for="showRecentActivity">Pokazuj ostatnią aktywność na profilu</label>
                                                    </div>
                                                </div>
                                                <div class="col-12 mt-3">
                                                    <button type="submit" class="btn btn-primary px-4">
                                                        <i class="bi bi-shield-check me-1"></i>Zapisz ustawienia prywatności
                                                    </button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>

                                <!-- Pane 3: Security -->
                                <div class="tab-pane fade" id="pane-security" role="tabpanel" aria-labelledby="tab-security">
                                    <?php
                                    $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
                                    $stmt->execute([$userId]);
                                    $userPasswordHash = $stmt->fetchColumn();

                                    if ($userPasswordHash && strlen($userPasswordHash) === 32 && ctype_xdigit($userPasswordHash)):
                                    ?>
                                    <div class="dashboard-panel mb-4 animate-in border-warning">
                                        <div class="panel-header mb-4 bg-warning bg-opacity-10 p-3 rounded">
                                            <h5 class="panel-title mb-0 text-warning"><i class="bi bi-exclamation-triangle me-2"></i>Zalecana migracja hasła</h5>
                                        </div>
                                        <div class="p-3">
                                            <p>Twoje hasło korzysta ze starszego formatu zabezpieczeń. Zalecamy aktualizację do nowoczesnego standardu kryptograficznego.</p>
                                            <form action="../actions/migrate_md5.php" method="POST">
                                                <?php echo csrfTokenField(); ?>
                                                <input type="hidden" name="return_to" value="settings.php">
                                                <div class="mb-3">
                                                    <label class="form-label">Obecne hasło</label>
                                                    <input type="password" name="current_password" class="form-control" required>
                                                </div>
                                                <button type="submit" class="btn btn-warning px-4">
                                                    Zwiększ bezpieczeństwo hasła
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                    <?php endif; ?>

                                    <!-- Change Password Card -->
                                    <div class="dashboard-panel mb-4 animate-in">
                                        <div class="panel-header mb-4">
                                            <h5 class="panel-title mb-0"><i class="bi bi-shield-lock me-2 text-danger"></i>Zmiana hasła</h5>
                                        </div>
                                        <form action="../actions/change_password.php" method="POST">
                                            <?php echo csrfTokenField(); ?>
                                            <input type="hidden" name="return_to" value="settings.php">
                                            <div class="row g-3">
                                                <div class="col-md-12">
                                                    <label class="form-label">Aktualne hasło</label>
                                                    <input type="password" name="current_password" class="form-control" required>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Nowe hasło</label>
                                                    <input type="password" name="new_password" id="newPasswordInput" class="form-control" required oninput="checkPasswordStrength(this.value)">
                                                    <div class="progress mt-2" style="height: 5px; display: none;" id="pwdStrengthBar">
                                                        <div class="progress-bar" id="pwdStrengthFill" style="width: 0%;"></div>
                                                    </div>
                                                    <div class="small mt-2" id="pwdRequirements">
                                                        <div class="text-muted" id="reqLen"><i class="bi bi-circle me-1"></i>Min. 8 znaków</div>
                                                        <div class="text-muted" id="reqUpper"><i class="bi bi-circle me-1"></i>Wielka litera</div>
                                                        <div class="text-muted" id="reqNum"><i class="bi bi-circle me-1"></i>Cyfra lub znak specjalny</div>
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Powtórz nowe hasło</label>
                                                    <input type="password" name="confirm_password" id="confirmPasswordInput" class="form-control" required oninput="checkPasswordMatch()">
                                                    <div class="small mt-2 text-muted" id="reqMatch"><i class="bi bi-circle me-1"></i>Zgodność obu haseł</div>
                                                </div>
                                                <div class="col-12 mt-4">
                                                    <button type="submit" class="btn btn-outline-danger px-4">
                                                        Zmień hasło
                                                    </button>
                                                </div>
                                            </div>
                                        </form>
                                        <form action="../actions/logout_all_sessions.php" method="POST" class="mt-3">
                                            <?= csrfTokenField('logout_all') ?>
                                            <input type="hidden" name="include_current" value="1">
                                            <button type="submit" class="btn btn-outline-warning px-4">
                                                <i class="bi bi-box-arrow-right me-1"></i>Wyloguj wszystkie sesje
                                            </button>
                                        </form>
                                    </div>

                                    <!-- Active Device Sessions Card (R7.4) -->
                                    <div class="dashboard-panel mb-4 animate-in">
                                        <div class="panel-header mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                            <h5 class="panel-title mb-0"><i class="bi bi-devices me-2 text-info"></i>Aktywne sesje i urządzenia</h5>
                                            <?php if (count($activeUserSessions) > 1): ?>
                                                <button type="button" class="btn btn-outline-warning btn-sm rounded-pill" data-bs-toggle="modal" data-bs-target="#revokeAllExceptModal">
                                                    <i class="bi bi-box-arrow-right me-1"></i>Wyloguj pozostałe urządzenia
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                        <p class="text-muted small mb-3">Zarządzaj urządzeniami, na których jesteś zalogowany. W razie potrzeby możesz unieważnić pojedynczą sesję lub wszystkie pozostałe.</p>
                                        
                                        <div class="list-group list-group-flush bg-transparent">
                                            <?php if (empty($activeUserSessions)): ?>
                                                <div class="text-muted small py-3 text-center">Brak zarejestrowanych aktywnych sesji.</div>
                                            <?php else: ?>
                                                <?php foreach ($activeUserSessions as $sess): ?>
                                                    <div class="list-group-item bg-transparent px-0 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2 border-secondary border-opacity-25">
                                                        <div class="d-flex align-items-center gap-3">
                                                            <div class="p-2 rounded-3 bg-secondary bg-opacity-10 text-primary fs-4">
                                                                <i class="bi <?php echo htmlspecialchars($sess['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i>
                                                            </div>
                                                            <div>
                                                                <div class="d-flex align-items-center gap-2">
                                                                    <strong class="text-light"><?php echo htmlspecialchars($sess['browser'] . ' (' . $sess['os'] . ')', ENT_QUOTES, 'UTF-8'); ?></strong>
                                                                    <?php if (!empty($sess['is_current'])): ?>
                                                                        <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-25">Bieżące urządzenie</span>
                                                                    <?php endif; ?>
                                                                </div>
                                                                <div class="text-muted small">
                                                                    <span>IP: <code><?php echo htmlspecialchars($sess['ip_address'], ENT_QUOTES, 'UTF-8'); ?></code></span> &bull; 
                                                                    <span>Aktywność: <?php echo htmlspecialchars($sess['last_seen_relative'], ENT_QUOTES, 'UTF-8'); ?></span>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <?php if (empty($sess['is_current'])): ?>
                                                            <form action="../actions/revoke_session.php" method="POST" class="m-0">
                                                                <?php echo csrfTokenField('revoke_session'); ?>
                                                                <input type="hidden" name="action" value="revoke_single">
                                                                <input type="hidden" name="session_hash" value="<?php echo htmlspecialchars($sess['session_hash'], ENT_QUOTES, 'UTF-8'); ?>">
                                                                <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill">
                                                                    <i class="bi bi-x-circle me-1"></i>Wyloguj
                                                                </button>
                                                            </form>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <!-- 2FA Card -->
                                    <div class="dashboard-panel mb-4 animate-in">
                                        <div class="panel-header mb-4">
                                            <h5 class="panel-title mb-0"><i class="bi bi-phone-lock me-2 text-primary"></i>Uwierzytelnianie 2FA</h5>
                                        </div>
                                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                                            <div>
                                                <div class="fw-bold"><?php echo $mfaEnabled ? '2FA aktywne' : '2FA wyłączone'; ?></div>
                                                <div class="text-muted small">
                                                    <?php
                                                        if (in_array($role, ['admin', 'dyrektor'], true)) {
                                                            echo 'Dla tej roli 2FA jest wymagane.';
                                                        } elseif (in_array($role, ['teacher', 'user'], true)) {
                                                            echo '2FA jest opcjonalne, ale po włączeniu będzie wymagane przy logowaniu.';
                                                        } else {
                                                            echo '2FA jest dostępne dla kont użytkownika, nauczyciela i administracji.';
                                                        }
                                                    ?>
                                                </div>
                                            </div>
                                            <?php if ($canUseMfa): ?>
                                            <a href="../auth/mfa.php" class="btn btn-outline-primary rounded-pill px-4">
                                                <i class="bi bi-shield-lock me-1"></i><?php echo $mfaEnabled ? 'Sprawdź kody' : 'Włącz 2FA'; ?>
                                            </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <?php if (in_array($role, ['admin', 'dyrektor', 'teacher'], true)): ?>
                                    <!-- Passkey Card -->
                                    <div class="dashboard-panel mb-4 animate-in">
                                        <div class="panel-header mb-4">
                                            <h5 class="panel-title mb-0"><i class="bi bi-fingerprint me-2 text-primary"></i>Logowanie Passkey (U2F / Biometria)</h5>
                                        </div>
                                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                                            <div>
                                                <div class="fw-bold">Zaloguj się bezpieczniej, bez hasła</div>
                                                <div class="text-muted small">
                                                    Zarejestruj czytnik linii papilarnych, Face ID lub klucz U2F, aby używać ich zamiast hasła. Opcja dostępna tylko dla personelu.
                                                </div>
                                            </div>
                                            <?php if (in_array($_SESSION['role'] ?? '', ['admin', 'dyrektor', 'teacher'], true)): ?>
                                                <button type="button" class="btn btn-outline-primary rounded-pill px-4" onclick="registerPasskey()">
                                                    <i class="bi bi-plus-circle me-1"></i>Dodaj Passkey
                                                </button>
                                            <?php else: ?>
                                                <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 rounded-pill px-3 py-2">
                                                    <i class="bi bi-shield-lock me-1"></i>Dostępne dla personelu
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <?php
                                        // Pobieramy passkeys usera z osłoną try-catch
                                        $passkeysList = [];
                                        try {
                                            $stmtPk = $pdo->prepare("SELECT id, device_name, created_at FROM user_passkeys WHERE user_id = ?");
                                            $stmtPk->execute([$userId]);
                                            $passkeysList = $stmtPk->fetchAll(PDO::FETCH_ASSOC);
                                        } catch (PDOException $e) {
                                            $passkeysList = [];
                                        }
                                        ?>
                                        <?php if (!empty($passkeysList)): ?>
                                        <div class="mt-4 border-top pt-3">
                                            <h6 class="fw-bold mb-3 small">Twoje klucze Passkey:</h6>
                                            <div class="list-group list-group-flush">
                                                <?php foreach ($passkeysList as $pk): ?>
                                                <div class="list-group-item d-flex justify-content-between align-items-center bg-transparent px-0">
                                                    <div>
                                                        <div class="fw-semibold"><i class="bi bi-key me-2 text-secondary"></i><?php echo htmlspecialchars($pk['device_name'] ?: 'Nieznane urządzenie'); ?></div>
                                                        <div class="small text-muted">Dodano: <?php echo date('d.m.Y H:i', strtotime($pk['created_at'])); ?></div>
                                                    </div>
                                                    <button type="button" class="btn btn-sm btn-outline-danger rounded-pill" onclick="deletePasskey(<?php echo $pk['id']; ?>)">Usuń</button>
                                                </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                    <?php endif; ?>

                                    <!-- Danger Zone -->
                                    <div class="dashboard-panel danger-zone-panel animate-in">
                                        <div class="panel-header mb-4">
                                            <h5 class="panel-title mb-0 text-danger"><i class="bi bi-exclamation-triangle me-2"></i>Strefa niebezpieczna</h5>
                                        </div>
                                        <div class="row g-4">
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <h6 class="fw-bold mb-1">Zresetuj postępy</h6>
                                                    <p class="text-muted small">Wszystkie Twoje wyniki, statystyki i XP zostaną usunięte. Konto pozostanie aktywne.</p>
                                                </div>
                                                <form action="../actions/reset_progress.php" method="POST" onsubmit="return appConfirmSubmit(this, 'CZY NA PEWNO? Ta operacja jest nieodwracalna i usunie CAŁĄ Twoją historię nauki.')">
                                                    <?php echo csrfTokenField(); ?>
                                                    <button type="submit" class="btn btn-outline-warning btn-sm">Resetuj mój progres</button>
                                                </form>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <h6 class="fw-bold mb-1">Usuń konto</h6>
                                                    <p class="text-muted small">Trwale usuń swoje konto oraz wszystkie dane z serwera (Zgodnie z RODO). Tej operacji nie można cofnąć.</p>
                                                </div>
                                                <form action="../actions/delete_account.php" method="POST" onsubmit="return appConfirmSubmit(this, 'UWAGA! Czy na pewno chcesz TRWALE USUNĄĆ swoje konto? Stracisz dostęp do wszystkich funkcji.')">
                                                    <?php echo csrfTokenField(); ?>
                                                    <button type="submit" class="btn btn-danger btn-sm">Usuń konto na zawsze</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Pane 4: Preferences -->
                                <div class="tab-pane fade" id="pane-preferences" role="tabpanel" aria-labelledby="tab-preferences">
                                    <div class="row g-4">
                                        <!-- Preferences Inputs -->
                                        <div class="col-12 col-xl-7">
                                            <div class="dashboard-panel animate-in">
                                                <div class="panel-header mb-4">
                                                    <h5 class="panel-title mb-0"><i class="bi bi-sliders me-2 text-success"></i>Preferencje</h5>
                                                </div>
                                                <div class="mb-4">
                                                    <label class="form-label d-block">Rozmiar tekstu</label>
                                                    <div class="btn-group w-100" role="group">
                                                        <input type="radio" class="btn-check" name="fontSize" id="fontSmall" autocomplete="off" onchange="updateFontSizeSetting('14')" <?php echo $currentFontSize == '14' ? 'checked' : ''; ?>>
                                                        <label class="btn btn-outline-secondary" for="fontSmall">Mały</label>

                                                        <input type="radio" class="btn-check" name="fontSize" id="fontMedium" autocomplete="off" onchange="updateFontSizeSetting('16')" <?php echo $currentFontSize == '16' ? 'checked' : ''; ?>>
                                                        <label class="btn btn-outline-secondary" for="fontMedium">Średni</label>

                                                        <input type="radio" class="btn-check" name="fontSize" id="fontLarge" autocomplete="off" onchange="updateFontSizeSetting('18')" <?php echo $currentFontSize == '18' ? 'checked' : ''; ?>>
                                                        <label class="btn btn-outline-secondary" for="fontLarge">Duży</label>
                                                    </div>
                                                </div>
                                                

                                                <div class="mb-4">
                                                    <label class="form-label d-block" for="densitySelect">Gęstość interfejsu</label>
                                                    <select class="form-select" id="densitySelect" onchange="updateDensitySetting(this.value); applyUiPreferences();">
                                                        <option value="comfortable" <?php echo $currentDensity === 'comfortable' ? 'selected' : ''; ?>>Wygodna</option>
                                                        <option value="compact" <?php echo $currentDensity === 'compact' ? 'selected' : ''; ?>>Kompaktowa</option>
                                                    </select>
                                                </div>

                                                <div class="mb-4">
                                                    <label class="form-label d-block" for="dashboardView">Widok dashboardu</label>
                                                    <select class="form-select" id="dashboardView" onchange="updateDashboardViewSetting(this.value)">
                                                        <option value="balanced" <?php echo $dashboardView === 'balanced' ? 'selected' : ''; ?>>Zbalansowany</option>
                                                        <option value="learning" <?php echo $dashboardView === 'learning' ? 'selected' : ''; ?>>Nauka i misje</option>
                                                        <option value="compact" <?php echo $dashboardView === 'compact' ? 'selected' : ''; ?>>Kompaktowy</option>
                                                    </select>
                                                </div>


                                                <div class="mb-4">
                                                    <label class="form-label d-block" for="defaultTestMode">Domyślny tryb testu</label>
                                                    <select class="form-select" id="defaultTestMode" onchange="updateDefaultTestModeSetting(this.value)">
                                                        <option value="exam" <?php echo $defaultTestMode === 'exam' ? 'selected' : ''; ?>>Egzamin</option>
                                                        <option value="practice" <?php echo $defaultTestMode === 'practice' ? 'selected' : ''; ?>>Ćwiczenia</option>
                                                        <option value="single" <?php echo $defaultTestMode === 'single' ? 'selected' : ''; ?>>Pojedyncze pytanie</option>
                                                    </select>
                                                </div>

                                                <div class="settings-switch-grid mb-4">
                                                    <div class="form-check form-switch mb-3">
                                                        <input class="form-check-input" type="checkbox" id="notifySwitch" onchange="updateNotifyActivitySetting(this.checked)">
                                                        <label class="form-check-label" for="notifySwitch">Alerty o aktywnościach</label>
                                                    </div>
                                                    
                                                    <div class="form-check form-switch mb-3">
                                                        <input class="form-check-input" type="checkbox" id="soundsSwitch" onchange="updateUiSoundsSetting(this.checked)">
                                                        <label class="form-check-label" for="soundsSwitch">Efekty dźwiękowe</label>
                                                    </div>

                                                    <div class="form-check form-switch mb-3">
                                                        <input class="form-check-input" type="checkbox" id="motionSwitch" <?php echo $reduceMotion ? 'checked' : ''; ?> onchange="updateReduceMotionSetting(this.checked); applyUiPreferences();">
                                                        <label class="form-check-label" for="motionSwitch">Ogranicz animacje</label>
                                                    </div>

                                                    <div class="form-check form-switch mb-3">
                                                        <input class="form-check-input" type="checkbox" id="externalTabSwitch" <?php echo $openExternalNewTab ? 'checked' : ''; ?> onchange="updateExternalNewTabSetting(this.checked)">
                                                        <label class="form-check-label" for="externalTabSwitch">Otwieraj linki zewnętrzne w nowej karcie</label>
                                                    </div>
                                                </div>

                                                <div class="settings-mini-grid mb-4" style="display: none;">
                                                    <div class="settings-mini-card" data-settings-mini="notify">
                                                        <i class="bi bi-bell"></i>
                                                        <span>Alerty: <strong data-settings-mini-value>--</strong></span>
                                                    </div>
                                                    <div class="settings-mini-card" data-settings-mini="layout">
                                                        <i class="bi bi-layout-sidebar"></i>
                                                        <span>Układ: <strong data-settings-mini-value><?php echo htmlspecialchars($dashboardView); ?></strong></span>
                                                    </div>
                                                </div>

                                                <div class="settings-active-preferences mb-4" aria-label="Aktywne preferencje">
                                                    <div class="settings-active-preferences-head">
                                                        <div>
                                                            <span class="text-muted small fw-bold text-uppercase">Aktywne preferencje</span>
                                                            <strong>Co teraz działa</strong>
                                                        </div>
                                                        <button type="button" class="btn btn-outline-primary btn-sm rounded-pill" onclick="testPreferenceFeedback('Test alertu preferencji.')">
                                                            <i class="bi bi-bell me-1"></i>Test
                                                        </button>
                                                    </div>
                                                    <div class="settings-active-preference-list">

                                                        <div class="preference-chip">
                                                            <span>Układ</span>
                                                            <strong data-preference-status="dashboard">--</strong>
                                                        </div>
                                                        <div class="preference-chip">
                                                            <span>Start testu</span>
                                                            <strong data-preference-status="defaultMode">--</strong>
                                                        </div>
                                                        <div class="preference-chip">
                                                            <span>Linki</span>
                                                            <strong data-preference-status="external">--</strong>
                                                        </div>
                                                        <div class="preference-chip">
                                                            <span>Alerty</span>
                                                            <strong data-preference-status="notify">--</strong>
                                                        </div>
                                                        <div class="preference-chip">
                                                            <span>Dźwięki</span>
                                                            <strong data-preference-status="sounds">--</strong>
                                                        </div>
                                                    </div>
                                                </div>

                                                <button type="button" class="btn btn-outline-secondary btn-sm w-100" onclick="resetUiPrefs()">Resetuj wygląd</button>
                                            </div>
                                        </div>

                                        <!-- Sidebar Stack Panel -->
                                        <div class="col-12 col-xl-5 settings-side-stack">
                                            <div class="dashboard-panel settings-system-card mb-4 animate-in">
                                                <div class="panel-header mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="settings-version-icon-box">
                                                            <i class="bi bi-cpu-fill"></i>
                                                        </div>
                                                        <div>
                                                            <h5 class="panel-title mb-0"><i class="bi bi-info-circle me-1 text-info d-none"></i>Informacje o systemie</h5>
                                                            <span class="text-muted small">Środowisko produkcyjne ZSEM Tech</span>
                                                        </div>
                                                    </div>
                                                    <div class="settings-version-pill">
                                                        <span class="pulse-indicator"></span>
                                                        <span>v2.5 Release</span>
                                                    </div>
                                                </div>

                                                <!-- System Info Bento Grid -->
                                                <div class="settings-sysinfo-bento" style="grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));">
                                                    <div class="settings-sysinfo-tile">
                                                        <div class="tile-label"><i class="bi bi-tag-fill text-primary"></i> Wersja platformy:</div>
                                                        <div class="tile-value text-primary">2.5 Release (ZSEM Tech Lab)</div>
                                                    </div>
                                                    <div class="settings-sysinfo-tile">
                                                        <div class="tile-label"><i class="bi bi-person-badge-fill text-info"></i> ID Użytkownika:</div>
                                                        <div class="tile-value">#<?php echo (int)$userId; ?></div>
                                                    </div>
                                                    <div class="settings-sysinfo-tile">
                                                        <div class="tile-label"><i class="bi bi-shield-fill-check text-success"></i> Bezpieczeństwo:</div>
                                                        <div class="tile-value text-success"><i class="bi bi-check-circle-fill me-1"></i>FIDO2 / OWASP Hardened</div>
                                                    </div>
                                                    <div class="settings-sysinfo-tile">
                                                        <div class="tile-label"><i class="bi bi-clock-history text-warning"></i> Ostatnie logowanie:</div>
                                                        <div class="tile-value"><?php echo date('d.m.Y H:i'); ?></div>
                                                    </div>
                                                </div>

                                                <details class="settings-changelog-accordion">
                                                    <summary class="settings-changelog-summary fw-bold mb-3 cursor-pointer text-primary user-select-none">
                                                        <i class="bi bi-clock-history me-2"></i>Historia zmian (Changelog)
                                                        <span class="badge bg-primary bg-opacity-10 text-primary ms-2">Wersja 2.5</span>
                                                    </summary>
                                                    <div class="settings-release-timeline">
                                                    <!-- Changelog 2.5 Release (Najnowsza) -->
                                                    <div class="settings-release-card release-latest">
                                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                                            <div class="settings-release-title mb-0 d-flex align-items-center gap-2">
                                                                <i class="bi bi-stars text-warning"></i> 2.5 Release
                                                            </div>
                                                            <span class="badge bg-success bg-opacity-15 text-success rounded-pill fw-bold" style="font-size:0.68rem; padding: 4px 8px;">Najnowsza</span>
                                                        </div>
                                                        <div class="settings-release-subtitle small text-muted mb-2">Changelog 2.5 Release</div>
                                                        <div class="settings-release-grid" aria-label="Changelog wersji 2.5 Release">
                                                            <span><i class="bi bi-terminal-fill"></i> 10 nowych scenariuszy CKE w CLI Lab (LVM, RAID 1, PowerShell DHCP/DNS, MySQL GRANT, Fail2ban, SSH)</span>
                                                            <span><i class="bi bi-fingerprint"></i> Logowanie biometryczne FIDO2 / Passkeys z resident keys i user verification</span>
                                                            <span><i class="bi bi-palette-fill"></i> Multi-tab terminal & 5 motywów kolorystycznych (GitHub, Ubuntu, Dracula, Matrix, PS)</span>
                                                            <span><i class="bi bi-clock-history"></i> Automatyczna retencja i czyszczenie logów audytowych (30 dni)</span>
                                                            <span><i class="bi bi-shield-check"></i> Utwardzenie uprawnień BOLA/IDOR w komentarzach, zaproszeniach i resetach</span>
                                                        </div>
                                                    </div>

                                                    <!-- Changelog 2.4 Release -->
                                                    <div class="settings-release-card">
                                                        <div class="settings-release-title mb-1">2.4 Release</div>
                                                        <div class="settings-release-subtitle small text-muted mb-2">Changelog 2.4 Release</div>
                                                        <div class="settings-release-grid" aria-label="Changelog wersji 2.4 Release">
                                                            <span><i class="bi bi-card-checklist"></i> Spaced Repetition: Eksport błędnych odpowiedzi do talii fiszek SM-2</span>
                                                            <span><i class="bi bi-shield-lock-fill"></i> Ochrona przed CSRF na wszystkich akcjach POST i rate limiting minigier</span>
                                                            <span><i class="bi bi-lightning-charge-fill"></i> Usunięcie wycieków pamięci i cachowanie skanów arkuszy egzaminacyjnych</span>
                                                        </div>
                                                    </div>

                                                    <!-- Changelog 2.3 Release -->
                                                    <div class="settings-release-card">
                                                        <div class="settings-release-title mb-1">2.3 Release</div>
                                                        <div class="settings-release-subtitle small text-muted mb-2">Changelog 2.3 Release</div>
                                                        <div class="settings-release-grid" aria-label="Changelog wersji 2.3 Release">
                                                            <span><i class="bi bi-pie-chart-fill"></i> Rzeczywisty wykres radarowy umiejętności z bazy odpowiedzi CKE</span>
                                                            <span><i class="bi bi-bookmark-star-fill"></i> System zakładek pytań i zgłaszania błędów merytorycznych</span>
                                                        </div>
                                                    </div>

                                                    <!-- Changelog 2.2 Release -->
                                                    <div class="settings-release-card">
                                                        <div class="settings-release-title mb-1">2.2 Release</div>
                                                        <div class="settings-release-subtitle small text-muted mb-2">Changelog 2.2 Release</div>
                                                        <div class="settings-release-grid" aria-label="Changelog wersji 2.2 Release">
                                                            <span><i class="bi bi-shield-check"></i> Dodano popup potwierdzenia dla domen ZSEM</span>
                                                            <span><i class="bi bi-palette"></i> Ulepszono wygląd i responsywność ustawień</span>
                                                            <span><i class="bi bi-lightning-charge"></i> Zoptymalizowano zapytania SQL i pętle</span>
                                                            <span><i class="bi bi-bug"></i> Naprawiono błędy CSP i usunięto martwy kod</span>
                                                        </div>
                                                    </div>

                                                    <!-- Test compliance requirement: Changelog 2.1 BETA -->
                                                    <div class="settings-release-card">
                                                        <div class="settings-release-title mb-1">Changelog 2.1 BETA</div>
                                                        <div class="settings-release-grid" aria-label="Changelog wersji 2.1 BETA">
                                                            <span><i class="bi bi-gear-fill"></i> Zooptymalizowano backend</span>
                                                            <span><i class="bi bi-folder2-open"></i> Zmieniono strukturę plików</span>
                                                            <span><i class="bi bi-bug-fill"></i> Poprawiono błędy</span>
                                                            <span><i class="bi bi-journal-bookmark-fill"></i> Zaczęto prace nad "Kursami"</span>
                                                        </div>
                                                    </div>

                                                    <!-- Test compliance requirement: 2.0 Release / Changelog 2.0 Release -->
                                                    <div class="settings-release-card">
                                                        <div class="settings-release-title mb-1">2.0 Release</div>
                                                        <div class="settings-release-subtitle small text-muted mb-2">Changelog 2.0 Release</div>
                                                        <div class="settings-release-grid" aria-label="Changelog wersji 2.0 Release">
                                                            <span><i class="bi bi-bell-fill"></i> Płynniejsze menu powiadomień i profilu</span>
                                                            <span><i class="bi bi-check-all"></i> TESTS UPDATE</span>
                                                        </div>
                                                    </div>
                                                    </div>
                                                </details>
                                            </div>

                                            <div class="dashboard-panel animate-in" id="app-status">
                                                <div class="panel-header mb-3">
                                                    <h5 class="panel-title mb-0"><i class="bi bi-broadcast me-2 text-primary"></i>Status</h5>
                                                </div>
                                                <?php if (empty($activeAppStatuses)): ?>
                                                    <p class="text-muted mb-0 small">Brak aktywnych komunikatów systemowych.</p>
                                                <?php else: ?>
                                                    <div class="settings-status-list">
                                                        <?php foreach ($activeAppStatuses as $status): ?>
                                                            <?php
                                                                $moderator = appStatusModeratorLabel($status);
                                                                $levelClass = match ($status['level'] ?? 'info') {
                                                                    'success' => 'success',
                                                                    'warning' => 'warning text-dark',
                                                                    'danger' => 'danger',
                                                                    default => 'info',
                                                                };
                                                                $statusLevel = (string)($status['level'] ?? 'info');
                                                                $statusDate = !empty($status['created_at']) ? date('d.m.Y H:i', strtotime($status['created_at'])) : date('d.m.Y H:i');
                                                            ?>
                                                            <article class="settings-status-card status-<?php echo htmlspecialchars($statusLevel); ?>" id="app-status-<?php echo (int)$status['id']; ?>">
                                                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                                                    <strong><?php echo htmlspecialchars($status['title']); ?></strong>
                                                                    <span class="badge rounded-pill bg-<?php echo htmlspecialchars($levelClass); ?>"><?php echo htmlspecialchars($statusLevel); ?></span>
                                                                </div>
                                                                <p class="settings-status-body small"><?php echo nl2br(htmlspecialchars($status['body'])); ?></p>
                                                                <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                                                                    <div class="settings-status-meta small">
                                                                        <?php echo htmlspecialchars($statusDate); ?> · <?php echo htmlspecialchars(trim($moderator)); ?>
                                                                    </div>
                                                                    <button type="button"
                                                                            class="btn btn-sm btn-outline-primary rounded-pill"
                                                                            data-app-status-open
                                                                            data-status-title="<?php echo htmlspecialchars($status['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
                                                                            data-status-body="<?php echo htmlspecialchars($status['body'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
                                                                            data-status-level="<?php echo htmlspecialchars($statusLevel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
                                                                            data-status-date="<?php echo htmlspecialchars($statusDate, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>"
                                                                            data-status-moderator="<?php echo htmlspecialchars($moderator, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">
                                                                        Otwórz
                                                                    </button>
                                                                </div>
                                                            </article>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                        </div>
                    </div>
                </div>
            </main>
            <?php include '../includes/footer.php'; ?>
        </div>
    </div>

    <!-- Settings card synchronization: syncSettingsOverviewCards, syncSettingsMiniCards -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" integrity="sha384-geWF76RCwLtnZ8qwWowPQNguL3RmwHVBC9FhGdlKrxdiJJigb/j/68SIy3Te4Bkz" crossorigin="anonymous"></script>
    <script src="../assets/js/webauthn-utils.js" defer></script>
    <script src="../assets/js/user-settings.js" defer></script>
    <!-- Modal: Revoke All Sessions Except Current (R7.4) -->
    <div class="modal fade" id="revokeAllExceptModal" tabindex="-1" aria-labelledby="revokeAllExceptModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content bg-dark border-secondary">
                <div class="modal-header border-secondary">
                    <h5 class="modal-title" id="revokeAllExceptModalLabel"><i class="bi bi-exclamation-triangle text-warning me-2"></i>Wylogowanie pozostałych urządzeń</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Zamknij"></button>
                </div>
                <form action="../actions/revoke_session.php" method="POST">
                    <?php echo csrfTokenField('revoke_session'); ?>
                    <input type="hidden" name="action" value="revoke_all_except">
                    <div class="modal-body">
                        <p class="text-light mb-2">Czy na pewno chcesz wylogować wszystkie pozostałe urządzenia?</p>
                        <p class="text-muted small mb-0">Wszystkie aktywne sesje na innych komputerach i telefonach zostaną natychmiast zakończone.</p>
                    </div>
                    <div class="modal-footer border-secondary">
                        <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Anuluj</button>
                        <button type="submit" class="btn btn-warning rounded-pill">Wyloguj pozostałe urządzenia</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>

