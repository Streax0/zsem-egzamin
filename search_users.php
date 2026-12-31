<?php
require_once 'config/db.php';
require_once 'includes/session.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

startSecureSession();
requireLogin();

$userId = $_SESSION['user_id'];
$query = trim($_GET['query'] ?? '');

$results = [];
$myRole = $_SESSION['role'] ?? 'user';

if (!empty($query)) {
    consumeRateLimit($pdo, 'user_search_page', (string)$userId . '|' . clientIpAddress(), 80, 300);
    $escapedQuery = '%' . addcslashes($query, '%_\\') . '%';
    if (roleHasAdminAccess($myRole)) {
        $stmt = $pdo->prepare("SELECT id, username, role, is_verified, xp, last_activity, allow_friend_requests, avatar_path FROM users WHERE username LIKE ? AND id != ? ORDER BY last_activity DESC, xp DESC, username ASC LIMIT 6");
    } else {
        $stmt = $pdo->prepare("SELECT id, username, role, is_verified, xp, last_activity, allow_friend_requests, avatar_path FROM users WHERE username LIKE ? AND id != ? AND searchable = 1 AND profile_public = 1 ORDER BY last_activity DESC, xp DESC, username ASC LIMIT 6");
    }
    $stmt->execute([$escapedQuery, $userId]);
    $results = $stmt->fetchAll();
} else {
    if (roleHasAdminAccess($myRole)) {
        $stmt = $pdo->prepare("SELECT id, username, role, is_verified, xp, last_activity, allow_friend_requests, avatar_path FROM users WHERE id != ? ORDER BY last_activity DESC, xp DESC, username ASC LIMIT 6");
    } else {
        $stmt = $pdo->prepare("SELECT id, username, role, is_verified, xp, last_activity, allow_friend_requests, avatar_path FROM users WHERE id != ? AND searchable = 1 AND profile_public = 1 ORDER BY last_activity DESC, xp DESC, username ASC LIMIT 6");
    }
    $stmt->execute([$userId]);
    $results = $stmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <link rel="icon" href="<?php echo htmlspecialchars($base_url ?? ''); ?>zsemtech_profile.ico" type="image/x-icon">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Szukaj użytkowników - Platforma Testowa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" integrity="sha384-9ndCyUaIbzAi2FUVXJi0CjmCapSmO7SnpJef0486qhLnuZ2cdeRhO02iuK6FUUVM" crossorigin="anonymous" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" integrity="sha384-QuGBSgV5Im3DzL2z+8Ko9/hqNy/N0O7zwvXAtfd1MvPKWa/UbeLV65cfm4BV5Wgq" crossorigin="anonymous">
    <link href="assets/css/fonts.css" rel="stylesheet">
    <?php renderStylesheets(['assets/css/style.css', 'assets/css/dashboard-new.css']); ?>
    <?php if (function_exists('devtoolsPolicyMetaTag')): echo devtoolsPolicyMetaTag(); else: ?>
        <meta name="devtools-policy" content="<?php echo (!empty($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'dyrektor'], true)) ? 'allow' : 'deny'; ?>">
        <?php if (!empty($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'dyrektor'], true)): ?><script>window.__ZSEM_DEVTOOLS_ENABLED=true;</script><?php endif; ?>
    <?php endif; ?>
    <script src="assets/js/devtools-guard.js"></script>
<?php renderThemeHandler(); ?>

    <?php renderAppThemeStyles(['assets/css/account-layout.css']); ?>
</head>
<body>

    <div class="dashboard-layout">
        <?php include 'includes/sidebar.php'; ?>

        <div class="main-container">
            <?php include 'includes/topbar.php'; ?>

            <main role="main" class="content-body app-page page-people">
                <div class="container-fluid p-0">

                    <section class="user-search-hero mb-4 animate-in">
                        <span class="badge bg-white bg-opacity-25 rounded-pill mb-3">Społeczność</span>
                        <h2 class="app-page-title fw-900 mb-2"><?php echo $query !== '' ? 'Wyniki wyszukiwania' : 'Lista użytkowników'; ?></h2>
                        <p class="mb-0">
                            <?php echo $query !== '' ? 'Dla frazy: "' . htmlspecialchars($query) . '"' : 'Przeglądaj aktywne konta, statusy i relacje znajomych.'; ?>
                        </p>
                    </section>

                    <div class="dashboard-panel animate-in">
                        <?php if ($results): ?>
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
                                <h5 class="fw-800 mb-0">Znalezione konta</h5>
                                <span class="badge bg-primary rounded-pill px-3 py-2"><?php echo count($results); ?> osób</span>
                            </div>
                            <div class="user-search-grid">
                                <?php 
                                foreach ($results as $user): 
                                    $status = getFriendshipStatus($pdo, $userId, $user['id']);
                                    $roleBadge = getUserRoleBadge($user['role'] ?? 'user');
                                    $isOnline = isUserOnline($user['last_activity'] ?? null);
                                    $canAddUser = canSendFriendRequest($myRole, $user['role'] ?? 'user', isset($user['allow_friend_requests']) ? $user['allow_friend_requests'] == 1 : true);
                                    $avatarSrc = userAvatarSrc($user['avatar_path'] ?? '');
                                ?>
                                    <article class="user-result-card">
                                        <a href="user/profile.php?id=<?php echo (int)$user['id']; ?>" class="user-result-main">
                                            <?php if ($avatarSrc): ?>
                                                <img class="user-avatar-search" src="<?php echo htmlspecialchars($avatarSrc); ?>" alt="" loading="lazy" decoding="async">
                                            <?php else: ?>
                                                <div class="user-avatar-search" aria-hidden="true">
                                                    <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                                                </div>
                                            <?php endif; ?>
                                            <div class="min-w-0">
                                                <h6 class="mb-1 fw-800 text-truncate"><?php echo htmlspecialchars($user['username']); ?><?php echo getUserBadgeHtml($user['role'] ?? 'user', (int)($user['is_verified'] ?? 0)); ?></h6>
                                                <div class="user-status-row">
                                                    <span class="badge rounded-pill <?php echo $roleBadge['class']; ?>"><?php echo htmlspecialchars($roleBadge['label']); ?></span>
                                                    <span class="user-status-pill <?php echo $isOnline ? 'is-online' : ''; ?>">
                                                        <i class="bi <?php echo $isOnline ? 'bi-circle-fill' : 'bi-circle'; ?>"></i><?php echo $isOnline ? 'Online' : 'Offline'; ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </a>
                                        <div class="user-card-actions">
                                            <span class="user-status-pill">
                                                <i class="bi bi-lightning-charge"></i><?php echo number_format((int)($user['xp'] ?? 0)); ?> XP
                                            </span>
                                            <?php if ($status === 'none'): ?>
                                            <form action="actions/send_friend_request.php" method="POST" class="m-0">
                                                <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                                                <input type="hidden" name="friend_id" value="<?php echo (int)$user['id']; ?>">
                                                <button type="submit" class="btn btn-primary btn-sm rounded-pill px-3 fw-bold" <?php echo !$canAddUser ? 'disabled title="Nie można zaprosić tego użytkownika"' : 'title="Zaproś do znajomych"'; ?>>
                                                    <i class="bi <?php echo !$canAddUser ? 'bi-person-x-fill' : 'bi-person-plus-fill'; ?> me-1"></i><?php echo !$canAddUser ? 'Niedostępne' : 'Zaproś'; ?>
                                                </button>
                                            </form>
                                            <?php elseif ($status === 'friends'): ?>
                                                <a href="user/profile.php?id=<?php echo (int)$user['id']; ?>" class="btn btn-outline-success btn-sm rounded-pill px-3 fw-bold">
                                                    <i class="bi bi-check2-circle me-1"></i>Znajomy
                                                </a>
                                            <?php elseif ($status === 'sent'): ?>
                                                <span class="user-status-pill is-waiting">
                                                    <i class="bi bi-clock-history"></i>Wysłane
                                                </span>
                                            <?php elseif ($status === 'pending'): ?>
                                                <form action="user/social.php" method="POST" class="d-flex gap-2 m-0">
                                                    <input type="hidden" name="csrf_token" value="<?php echo generateCsrfToken(); ?>">
                                                    <input type="hidden" name="friend_id" value="<?php echo (int)$user['id']; ?>">
                                                    <button type="submit" name="action" value="accept" class="btn btn-success btn-sm rounded-pill px-3 fw-bold">
                                                        <i class="bi bi-check-lg me-1"></i>Akceptuj
                                                    </button>
                                                    <button type="submit" name="action" value="decline" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-bold">
                                                        <i class="bi bi-x-lg me-1"></i>Odrzuć
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            </div>
                            <?php if (count($results) >= 6): ?>
                            <div class="text-center mt-4" id="loadMoreContainer">
                                <button type="button" class="btn btn-outline-primary rounded-pill px-4 py-2 fw-semibold shadow-sm" id="loadMoreUsersBtn" data-offset="6" data-query="<?php echo htmlspecialchars($query); ?>">
                                    <i class="bi bi-arrow-clockwise me-1"></i>Załaduj więcej
                                </button>
                            </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="bi bi-search text-muted" style="font-size: 3rem;"></i>
                                <p class="mt-3 text-muted">Nie znaleziono użytkowników pasujących do zapytania.</p>
                                <a href="user/profile.php" class="btn btn-primary">Powrót do profilu</a>
                            </div>
                        <?php endif; ?>
                    </div>

                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" integrity="sha384-geWF76RCwLtnZ8qwWowPQNguL3RmwHVBC9FhGdlKrxdiJJigb/j/68SIy3Te4Bkz" crossorigin="anonymous"></script>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const btn = document.getElementById('loadMoreUsersBtn');
        const grid = document.querySelector('.user-search-grid');
        if (!btn || !grid) return;

        btn.addEventListener('click', async () => {
            const offset = parseInt(btn.dataset.offset || '6', 10);
            const query = btn.dataset.query || '';
            btn.disabled = true;
            const origHtml = btn.innerHTML;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status"></span>Ładowanie...';

            try {
                const res = await fetch(`ajax/load_more_users.php?offset=${offset}&query=${encodeURIComponent(query)}`);
                const data = await res.json();
                if (data.status === 'success' && data.html) {
                    grid.insertAdjacentHTML('beforeend', data.html);
                    btn.dataset.offset = data.next_offset;
                    if (!data.has_more) {
                        document.getElementById('loadMoreContainer')?.remove();
                    } else {
                        btn.disabled = false;
                        btn.innerHTML = origHtml;
                    }
                } else {
                    document.getElementById('loadMoreContainer')?.remove();
                }
            } catch (e) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        });
    });
    </script>
    <?php include 'includes/help_center.php'; ?>
</body>
</html>
