<?php
require_once 'config/db.php';
require_once 'includes/session.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

startSecureSession();
requireLogin();

$userId = $_SESSION['user_id'];
$catStats = getCategoryStats($pdo, $userId);
ksort($catStats); // Sort by category name

// Quick stats for header
$totalQuestions = array_sum(array_column($catStats, 'total'));
$totalMastered = array_sum(array_column($catStats, 'mastered'));
$overallPercent = $totalQuestions > 0 ? round(($totalMastered / $totalQuestions) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <link rel="icon" href="<?php echo htmlspecialchars($base_url ?? ''); ?>zsemtech_profile.ico" type="image/x-icon">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="Kategorie pytań egzaminacyjnych CKE dla kwalifikacji INF.02, EE.08, E.12. Sieci, systemy operacyjne, urządzenia peryferyjne, diagnostyka i naprawa.">
    <meta name="keywords" content="kategorie pytań inf.02, pytania cke kategorie, sieci inf 02, systemy operacyjne inf 02, zsem tech">
    <meta property="og:locale" content="pl_PL">
    <meta property="og:site_name" content="ZSEM Tech">
    <meta property="og:type" content="website">
    <meta property="og:title" content="Kategorie pytań egzaminacyjnych – ZSEM Tech">
    <meta property="og:description" content="Kategorie pytań egzaminacyjnych CKE dla kwalifikacji INF.02, EE.08, E.12. Sprawdź opanowanie materiału.">
    <meta property="og:image" content="https://zsem-egzamin.online/zsemtech_profile.ico">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="canonical" href="/categories.php">
    <title>Kategorie pytań – ZSEM Tech</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" integrity="sha384-9ndCyUaIbzAi2FUVXJi0CjmCapSmO7SnpJef0486qhLnuZ2cdeRhO02iuK6FUUVM" crossorigin="anonymous" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" integrity="sha384-QuGBSgV5Im3DzL2z+8Ko9/hqNy/N0O7zwvXAtfd1MvPKWa/UbeLV65cfm4BV5Wgq" crossorigin="anonymous">
    <link href="<?php echo assetUrl('assets/css/fonts.css'); ?>" rel="stylesheet">
    <?php renderStylesheets(['assets/css/style.css', 'assets/css/dashboard-new.css']); ?>
    <?php if (function_exists('devtoolsPolicyMetaTag')): echo devtoolsPolicyMetaTag(); else: ?>
        <meta name="devtools-policy" content="<?php echo (!empty($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'dyrektor'], true)) ? 'allow' : 'deny'; ?>">
        <?php if (!empty($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'dyrektor'], true)): ?><script>window.__ZSEM_DEVTOOLS_ENABLED=true;</script><?php endif; ?>
    <?php endif; ?>
    <script src="<?php echo assetUrl('assets/js/devtools-guard.js'); ?>"></script>
<?php renderThemeHandler(); ?>

    <?php renderAppThemeStyles([]); ?>
</head>
<body>

    <div class="dashboard-layout">
        <?php include 'includes/sidebar.php'; ?>

        <div class="main-container">
            <?php include 'includes/topbar.php'; ?>

            <main role="main" class="content-body app-page page-catalog">
                <div class="container-fluid p-0">

                    <section class="catalog-intro" aria-labelledby="catalogTitle">
                        <div class="catalog-intro-copy">
                            <span class="section-kicker"><i class="bi bi-folder2-open" aria-hidden="true"></i> Strefa nauki</span>
                            <h1 class="app-page-title mb-2" id="catalogTitle">Kategorie pytań</h1>
                            <p class="text-muted mb-0">Wybierz kategorię, aby rozpocząć ukierunkowany trening i opanować konkretny materiał.</p>
                        </div>
                        <div class="catalog-progress">
                            <div class="catalog-progress-head">
                                <h2>Twój ogólny postęp</h2>
                                <strong><?= $overallPercent ?>%</strong>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $overallPercent ?>%" aria-valuenow="<?= $overallPercent ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                            <p class="text-muted mb-0">Opanowane pytania <strong><?= $totalMastered ?></strong> z <strong><?= $totalQuestions ?></strong></p>
                        </div>
                    </section>
                    <div class="catalog-toolbar">
                        <h2>Przegląd kategorii</h2>
                        <div class="search-container">
                            <i class="bi bi-search" aria-hidden="true"></i>
                            <input type="search" id="categorySearch" class="form-control" placeholder="Szukaj kategorii..." aria-label="Szukaj kategorii">
                        </div>
                    </div>

                    <!-- Categories Grid -->
                    <div class="row g-4" id="categoriesGrid">
                        <?php if (empty($catStats)): ?>
                            <div class="col-12">
                                <div class="dashboard-panel text-center py-5">
                                    <i class="bi bi-folder-x display-1 text-muted opacity-25 mb-3 d-block"></i>
                                    <h4 class="text-muted">Brak kategorii</h4>
                                    <p class="text-muted">Nie znaleziono żadnych pytań w bazie danych.</p>
                                </div>
                            </div>
                        <?php else: ?>
                            <?php 
                            foreach ($catStats as $name => $s): 
                                $percent = $s['total'] > 0 ? round(($s['mastered'] / $s['total']) * 100) : 0;
                            ?>
                                <div class="col-md-6 col-lg-4 category-item" data-name="<?= strtolower($name) ?>">
                                    <div class="dashboard-panel h-100 category-card animate-in">
                                        <div class="category-icon">
                                            <i class="bi bi-folder2-open"></i>
                                        </div>
                                        <h4 class="fw-bold mb-1"><?= htmlspecialchars($name) ?></h4>
                                        <div class="d-flex justify-content-between mb-3">
                                            <span class="text-muted small"><?= $s['total'] ?> pytań</span>
                                            <span class="fw-bold small"><?= $percent ?>%</span>
                                        </div>

                                        <div class="progress mb-4" style="height: 6px;">
                                            <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $percent ?>%"></div>
                                        </div>

                                        <div class="mt-auto">
                                            <a href="qualification.php?code=<?= urlencode($name) ?>" class="btn btn-primary w-100 rounded-pill py-2 fw-bold">
                                                <i class="bi bi-box-arrow-up-right me-1"></i>Zobacz kwalifikację
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            <?php 
                            endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <section class="category-info-strip mt-4" aria-label="Informacje o kategoriach">
                        <div class="category-info-box"><strong><i class="bi bi-info-circle me-2" aria-hidden="true"></i>Opis kwalifikacji</strong><div class="small text-muted mt-1">Każdy kafelek prowadzi do strony z zakresem, stanowiskami, technologiami i ścieżkami kariery.</div></div>
                        <div class="category-info-box"><strong><i class="bi bi-tools me-2" aria-hidden="true"></i>Praktyka</strong><div class="small text-muted mt-1">Zakładka Praktyka wyjaśnia arkusze, punktację i przebieg egzaminu zawodowego.</div></div>
                        <div class="category-info-box"><strong><i class="bi bi-graph-up me-2" aria-hidden="true"></i>Statystyki</strong><div class="small text-muted mt-1">Procent liczy opanowane pytania względem całej bazy danej kwalifikacji.</div></div>
                    </section>

                </div>
            </main>
            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="<?php echo htmlspecialchars(assetUrl('assets/js/learning-ui.js')); ?>" defer></script>
</body>
</html>
