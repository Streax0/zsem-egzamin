<?php
require_once 'config/db.php';
require_once 'includes/session.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

startSecureSession();
requireLogin();

// Load dictionary data with Engine CacheManager
$dictionaryFile = __DIR__ . '/data/dictionary.json';
$cache = \App\Core\Engine::getInstance()->getCache();
$dictionaryData = $cache ? $cache->remember('data_dictionary_json', 3600, function() use ($dictionaryFile) {
    if (file_exists($dictionaryFile)) {
        $json = file_get_contents($dictionaryFile);
        return json_decode($json, true) ?? [];
    }
    return [];
}) : (file_exists($dictionaryFile) ? json_decode(file_get_contents($dictionaryFile), true) ?? [] : []);

// Get unique qualifications
$qualifications = [];
foreach ($dictionaryData as $group) {
    if (!in_array($group['qualification'], $qualifications)) {
        $qualifications[] = $group['qualification'];
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <link rel="icon" href="<?php echo htmlspecialchars($base_url ?? ''); ?>zsemtech_profile.ico" type="image/x-icon">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="Słownik najważniejszych pojęć informatycznych, sieciowych i systemowych dla kwalifikacji INF.02 i EE.08. Definicje, protokoły i terminologia egzaminacyjna.">
    <meta name="keywords" content="słownik inf 02, pojęcia informatyczne, terminologia inf.02, sieci komputerowe pojęcia, zsem tech słownik">
    <meta property="og:locale" content="pl_PL">
    <meta property="og:site_name" content="ZSEM Tech">
    <meta property="og:type" content="website">
    <meta property="og:title" content="Słownik pojęć IT – Kwalifikacje INF.02 i EE.08">
    <meta property="og:description" content="Słownik najważniejszych pojęć informatycznych, sieciowych i systemowych dla kwalifikacji INF.02 i EE.08.">
    <meta property="og:image" content="https://zsem-egzamin.online/zsemtech_profile.ico">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="canonical" href="/dictionary.php">
    <title>Słownik pojęć – System Edukacyjny INF.02</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" integrity="sha384-9ndCyUaIbzAi2FUVXJi0CjmCapSmO7SnpJef0486qhLnuZ2cdeRhO02iuK6FUUVM" crossorigin="anonymous" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" integrity="sha384-QuGBSgV5Im3DzL2z+8Ko9/hqNy/N0O7zwvXAtfd1MvPKWa/UbeLV65cfm4BV5Wgq" crossorigin="anonymous" rel="stylesheet">
    <link href="assets/css/fonts.css" rel="stylesheet">
    <?php renderStylesheets(['assets/css/style.css', 'assets/css/dashboard-new.css']); ?>
    <?php if (function_exists('devtoolsPolicyMetaTag')): echo devtoolsPolicyMetaTag(); else: ?>
        <meta name="devtools-policy" content="<?php echo (!empty($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'dyrektor'], true)) ? 'allow' : 'deny'; ?>">
        <?php if (!empty($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'dyrektor'], true)): ?><script>window.__ZSEM_DEVTOOLS_ENABLED=true;</script><?php endif; ?>
    <?php endif; ?>
    <script src="<?php echo htmlspecialchars(assetUrl('assets/js/devtools-guard.js')); ?>"></script>
<?php renderThemeHandler(); ?>

    <?php renderAppThemeStyles(['assets/css/learning-layout.css']); ?>
</head>
<body>

    <div class="dashboard-layout">
        <?php include 'includes/sidebar.php'; ?>

        <div class="main-container">
            <?php include 'includes/topbar.php'; ?>

            <main role="main" class="content-body position-relative app-page page-dictionary">
                <div class="container-fluid px-0">

                    <section class="dictionary-intro" aria-labelledby="dictionaryTitle">
                        <div>
                            <span class="section-kicker"><i class="bi bi-book" aria-hidden="true"></i> Baza wiedzy</span>
                            <h1 class="app-page-title mb-2" id="dictionaryTitle">Słownik pojęć</h1>
                            <p class="text-muted mb-0">Zrozum najważniejsze terminy techniczne i znajdź materiały wideo.</p>
                        </div>
                    <div class="dict-quality-note">
                        <div class="fw-bold"><i class="bi bi-lightbulb text-primary me-2"></i>Jak korzystać ze słownika</div>
                        <div class="small text-muted">Wyszukaj hasło, zawęź wyniki do kwalifikacji lub przejdź do powtórek na fiszkach.</div>
                        <a href="flashcards.php" class="btn btn-sm btn-primary rounded-pill mt-3"><i class="bi bi-card-text me-1"></i>Tryb fiszek</a>
                    </div>

                    </section>

                    <!-- Sticky Filters Section -->
                    <div class="sticky-filters animate-in" style="animation-delay: 0.1s;">

                        <div class="search-row-container">
                            <!-- Search Row -->
                            <div class="d-flex gap-2 align-items-center">
                                <div class="search-wrapper flex-grow-1">
                                    <i class="bi bi-search search-icon-left fs-5"></i>
                                    <input type="text" id="searchInput" class="form-control bg-white border-0" placeholder="Zacznij pisać, aby przefiltrować pojęcia..." aria-label="Wyszukaj pojęcie w słowniku">
                                    <button type="button" class="clear-search" id="clearSearchBtn" title="Wyczyść"><i class="bi bi-x-lg fs-5"></i></button>
                                </div>
                                <button class="btn btn-primary filter-toggle-btn px-3 px-md-4 d-flex align-items-center gap-2" type="button" data-bs-toggle="collapse" data-bs-target="#filterPanel" aria-expanded="false" aria-controls="filterPanel">
                                    <i class="bi bi-sliders"></i> <span class="d-none d-md-inline">Filtry</span>
                                </button>
                            </div>
                        </div>

                        <!-- Collapsible Filter Panel -->
                        <div class="collapse" id="filterPanel">
                            <div class="card card-body filter-panel-card mt-3">
                                <div class="row g-4">
                                    <div class="col-12 col-xl-auto flex-xl-grow-1">
                                        <h6 class="text-muted fw-bold small mb-3 text-uppercase"><i class="bi bi-tags me-1"></i> Kwalifikacje</h6>
                                        <div class="d-flex flex-wrap gap-2" id="qualFilters">
                                            <button class="filter-btn active" data-qual="All">Wszystkie</button>
                                            <?php foreach ($qualifications as $qual): ?>
                                                <button class="filter-btn" data-qual="<?= htmlspecialchars($qual) ?>"><?= htmlspecialchars($qual) ?></button>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <div class="col-12 col-xl-auto">
                                        <h6 class="text-muted fw-bold small mb-3 text-uppercase"><i class="bi bi-sort-alpha-down me-1"></i> Alfabet</h6>
                                        <div class="d-flex flex-wrap gap-1" id="azFilters" style="max-width: 600px;">
                                            <button class="letter-btn active" data-letter="All" style="width: auto; padding: 0 12px;">A-Z</button>
                                            <?php 
                                            $alphabet = range('A', 'Z');
                                            foreach ($alphabet as $letter): 
                                            ?>
                                                <button class="letter-btn" data-letter="<?= $letter ?>"><?= $letter ?></button>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>

                    <!-- Results Container -->
                    <div id="noResults" class="text-center py-5 d-none">
                        <i class="bi bi-search text-muted" style="font-size: 3rem;"></i>
                        <h5 class="mt-3 text-muted">Brak pojęć spełniających podane kryteria</h5>
                        <p class="text-muted small">Spróbuj zmienić słowo kluczowe lub zresetuj wybrane filtry.</p>
                        <button class="btn btn-primary rounded-pill mt-2 px-4" id="resetFiltersBtnEmpty"><i class="bi bi-arrow-counterclockwise me-2"></i>Resetuj filtry</button>
                    </div>

                    <div id="dictResults" class="pb-5">
                        <!-- Categories and Cards will be injected here via JavaScript -->
                    </div>
                    <div class="text-center mb-5 d-none" id="dictLoadMoreWrap">
                        <button type="button" class="btn btn-primary rounded-pill px-4 py-2 fw-bold" id="dictLoadMore">
                            <i class="bi bi-plus-circle me-2"></i>Załaduj więcej pojęć
                        </button>
                    </div>

                </div>
            </main>
            <?php include 'includes/footer.php'; ?>
        </div>
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" integrity="sha384-geWF76RCwLtnZ8qwWowPQNguL3RmwHVBC9FhGdlKrxdiJJigb/j/68SIy3Te4Bkz" crossorigin="anonymous"></script>
<script type="application/json" id="dictionaryData"><?= json_encode($dictionaryData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script src="<?php echo htmlspecialchars(assetUrl('assets/js/learning-ui.js')); ?>" defer></script>
</body>
</html>
