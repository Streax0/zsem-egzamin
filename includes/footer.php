<?php
if (!isset($base_url)) {
    $base_url = file_exists('config/db.php') ? '' : '../';
}
?>
<footer class="main-footer mt-auto pt-5 border-top" role="contentinfo">
    <div class="container-fluid px-4">
        <!-- Modern rotating call-to-action -->
        <?php if (empty($hide_footer_cta)): ?>
        <div class="footer-cta-card mb-4 animate-in" id="footerRotatingCta">
            <div class="row align-items-center g-4 p-4 p-md-5 position-relative" style="z-index: 1;">
                <div class="col-lg-8">
                    <span class="badge px-3 py-2 rounded-pill mb-3 fw-bold footer-cta-badge">Platforma Edukacyjna</span>
                    <h3 class="text-white fw-800 mb-2 footer-cta-title">Gotowy na kolejny sprawdzian?</h3>
                    <p class="text-white mb-0 fs-5 footer-cta-text">Rozwiąż test, sprawdź wynik i buduj portfolio umiejętności zawodowych.</p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="<?php echo $base_url; ?>exam/join.php" class="btn btn-light btn-lg rounded-pill px-5 fw-bold shadow-sm footer-cta-link">
                        <i class="bi bi-qr-code-scan me-2"></i><span>Dołącz teraz</span>
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Unified Footer Main Card -->
        <div class="footer-main-card p-4 p-md-5 animate-in">
            <div class="row g-4 footer-main-grid">
                <!-- Brand & Mission -->
                <div class="col-lg-4">
                    <div class="footer-brand-section">
                        <div class="footer-brand mb-3">
                            <div class="h4 fw-900 text-primary mb-1 d-flex align-items-center gap-2">
                                <i class="bi bi-mortarboard-fill"></i>
                                ZSEM <span class="text-main">Tech</span>
                            </div>
                            <div class="small fw-bold text-muted">Zespół Szkół Elektryczno-Mechanicznych</div>
                        </div>
                        <p class="text-muted mb-4 pe-lg-4">
                            Platforma Zespołu Szkół Elektryczno-Mechanicznych im. gen. Józefa Kustronia do nauki, sprawdzianów i przygotowania do kwalifikacji zawodowych.
                            Projekt działa edukacyjnie i non-profit w ramach społeczności szkolnej.
                        </p>
                        <div class="social-links d-flex gap-2 flex-wrap">
                            <a href="https://www.facebook.com/people/ZSEM-Tech/61556411931896/" target="_blank" rel="noopener noreferrer" class="footer-social-btn" aria-label="Facebook ZSEM Tech"><i class="bi bi-facebook"></i></a>
                            <a href="https://x.com/zsem_tech" target="_blank" rel="noopener noreferrer" class="footer-social-btn" aria-label="X ZSEM Tech"><i class="bi bi-twitter-x"></i></a>
                            <a href="https://www.instagram.com/zsem.tech" target="_blank" rel="noopener noreferrer" class="footer-social-btn" aria-label="Instagram ZSEM Tech"><i class="bi bi-instagram"></i></a>
                            <a href="https://www.tiktok.com/@zsem.tech" target="_blank" rel="noopener noreferrer" class="footer-social-btn" aria-label="TikTok ZSEM Tech"><i class="bi bi-tiktok"></i></a>
                            <a href="https://zsemtech.zsem.edu.pl" target="_blank" rel="noopener noreferrer" class="footer-social-btn" aria-label="Strona ZSEM Tech"><i class="bi bi-globe2"></i></a>
                            <a href="https://zsem.edu.pl/" target="_blank" rel="noopener noreferrer" class="footer-social-btn" aria-label="Strona szkoły ZSEM"><i class="bi bi-building"></i></a>
                        </div>
                    </div>
                </div>

                <!-- Quick Navigation -->
                <div class="col-6 col-md-3 col-lg-2 ms-lg-auto">
                    <div class="footer-nav-section">
                        <h6 class="footer-heading">Platforma</h6>
                        <ul class="list-unstyled footer-nav">
                            <li><a href="<?php echo $base_url; ?>index.php"><i class="bi bi-chevron-right small"></i> Dashboard</a></li>
                            <li><a href="<?php echo $base_url; ?>ranking.php"><i class="bi bi-chevron-right small"></i> Ranking</a></li>
                            <li><a href="<?php echo $base_url; ?>categories.php"><i class="bi bi-chevron-right small"></i> Kwalifikacje</a></li>
                            <li><a href="<?php echo $base_url; ?>practice.php"><i class="bi bi-chevron-right small"></i> Praktyka</a></li>
                            <li><a href="<?php echo $base_url; ?>courses.php"><i class="bi bi-chevron-right small"></i> Kursy</a></li>
                            <li><a href="<?php echo $base_url; ?>pages/careers.php"><i class="bi bi-chevron-right small"></i> Kariery</a></li>
                        </ul>
                    </div>
                </div>

                <!-- Community & Account -->
                <div class="col-6 col-md-3 col-lg-2">
                    <div class="footer-nav-section">
                        <h6 class="footer-heading">Konto</h6>
                        <ul class="list-unstyled footer-nav">
                            <li><a href="<?php echo $base_url; ?>user/profile.php"><i class="bi bi-chevron-right small"></i> Twój profil</a></li>
                            <li><a href="<?php echo $base_url; ?>user/social.php"><i class="bi bi-chevron-right small"></i> Znajomi</a></li>
                            <li><a href="<?php echo $base_url; ?>user/goals.php"><i class="bi bi-chevron-right small"></i> Misje</a></li>
                            <li><a href="<?php echo $base_url; ?>user/settings.php"><i class="bi bi-chevron-right small"></i> Ustawienia</a></li>
                        </ul>
                    </div>
                </div>

                <!-- Contact & Help -->
                <div class="col-md-6 col-lg-3">
                    <div class="footer-support-section">
                        <h6 class="footer-heading">Wsparcie</h6>
                        <div class="footer-contact-item mb-3">
                            <div class="icon-box"><i class="bi bi-envelope"></i></div>
                            <div class="content">
                                <span class="label">Email</span>
                                <a href="mailto:zsemtech@zsem.edu.pl" class="value">zsemtech@zsem.edu.pl</a>
                            </div>
                        </div>
                        <div class="footer-contact-item mb-4">
                            <div class="icon-box"><i class="bi bi-geo-alt"></i></div>
                            <div class="content">
                                <span class="label">Lokalizacja</span>
                                <span class="value">Nowy Sącz, ul. Limanowskiego 4</span>
                            </div>
                        </div>
                        <a href="<?php echo $base_url; ?>pages/contact.php" class="btn btn-primary rounded-pill w-100 fw-bold">
                            Centrum Pomocy
                        </a>
                    </div>
                </div>
            </div>

            <hr class="footer-divider my-4">

            <!-- Copyright & Legal -->
            <div class="footer-bottom">
                <div class="row align-items-center">
                    <div class="col-md-5 text-center text-md-start">
                        <p class="mb-0 text-muted small">
                            &copy; 2026 <strong>Zespół Szkół Elektryczno-Mechanicznych im. gen. Józefa Kustronia</strong>.
                            <br>Projekt platformy: <a href="<?php echo $base_url; ?>pages/author_damian.php" class="text-primary text-decoration-none fw-bold">Damian Podgórski</a> & <a href="<?php echo $base_url; ?>pages/author_michal.php" class="text-primary text-decoration-none fw-bold">Michał Michalik</a>
                        </p>
                    </div>
                    <div class="col-md-7 mt-3 mt-md-0 footer-bottom-links">
                        <ul class="list-inline mb-0 footer-legal-list small">
                            <li class="list-inline-item"><a href="<?php echo $base_url; ?>pages/privacy.php" class="text-muted text-decoration-none hover-primary">Prywatność</a></li>
                            <li class="list-inline-item"><a href="<?php echo $base_url; ?>pages/polityka-cookies.php" class="text-muted text-decoration-none hover-primary">Cookies</a></li>
                            <li class="list-inline-item"><a href="<?php echo $base_url; ?>pages/careers.php" class="text-muted text-decoration-none hover-primary">Kariery</a></li>
                            <li class="list-inline-item"><a href="<?php echo $base_url; ?>pages/terms.php" class="text-muted text-decoration-none hover-primary">Regulamin</a></li>
                            <li class="list-inline-item"><a href="<?php echo $base_url; ?>pages/zglos-naruszenie.php" class="text-muted text-decoration-none hover-primary">Zgłoś naruszenie</a></li>
                            <li class="list-inline-item"><a href="<?php echo $base_url; ?>pages/cooperation.php" class="text-muted text-decoration-none hover-primary">Współpraca</a></li>
                            <li class="list-inline-item"><a href="<?php echo $base_url; ?>pages/dostepnosc.php" class="text-muted text-decoration-none hover-primary">Dostępność</a></li>
                            <li class="list-inline-item"><a href="<?php echo $base_url; ?>pages/contact.php" class="text-muted text-decoration-none hover-primary">Kontakt</a></li>
                            <li class="list-inline-item"><button type="button" class="btn btn-link p-0 text-muted text-decoration-none hover-primary small align-baseline" data-cookie-settings>Ustawienia cookies</button></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</footer>

<?php if (!empty($_SESSION['user_id'])): ?>
<div id="sessionKeepaliveModal" class="session-keepalive-modal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="sessionKeepaliveTitle">
    <div class="session-keepalive-backdrop"></div>
    <div class="session-keepalive-panel">
        <h2 id="sessionKeepaliveTitle">Twoja sesja wygasa za chwilę</h2>
        <p id="sessionKeepaliveMessage">Twoja sesja wygaśnie za mniej niż 10 minut. Czy nadal jesteś aktywny?</p>
        <div class="session-keepalive-actions">
            <button id="sessionKeepaliveConfirm" type="button" class="btn btn-primary btn-lg">Tak, przedłuż</button>
            <button id="sessionKeepaliveClose" type="button" class="btn btn-outline-secondary btn-lg">Nie, dzięki</button>
        </div>
        <div id="sessionKeepaliveStatus" class="text-muted small mt-3"></div>
    </div>
</div>
<?php endif; ?>

<style>
.session-keepalive-modal {
    position: fixed;
    inset: 0;
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 1200;
}
.session-keepalive-modal.visible {
    display: flex;
}
.session-keepalive-backdrop {
    position: absolute;
    inset: 0;
    background: rgba(15, 23, 42, 0.72);
    backdrop-filter: blur(2px);
}
.session-keepalive-panel {
    position: relative;
    max-width: 520px;
    width: min(100%, 520px);
    background: #fff;
    border-radius: 24px;
    padding: 2rem;
    box-shadow: 0 24px 80px rgba(15, 23, 42, 0.24);
    z-index: 1;
}
.session-keepalive-panel h2 {
    margin-bottom: 0.75rem;
    font-size: 1.35rem;
}
.session-keepalive-panel p {
    margin-bottom: 1.5rem;
    color: #475569;
}
.session-keepalive-actions {
    display: flex;
    gap: 0.75rem;
    flex-wrap: wrap;
}
</style>



<script>
document.addEventListener('DOMContentLoaded', () => {
    const cta = document.getElementById('footerRotatingCta');
    if (!cta) return;
    const badge = cta.querySelector('.footer-cta-badge');
    const title = cta.querySelector('.footer-cta-title');
    const description = cta.querySelector('.footer-cta-text');
    const link = cta.querySelector('.footer-cta-link');
    const icon = link.querySelector('i');
    const label = link.querySelector('span');

    const base = <?php echo json_encode($base_url); ?>;
    const items = [
        { badge: 'Sprawdzian', title: 'Gotowy na kod od nauczyciela?', text: 'Dołącz do lobby, sprawdź status i rozpocznij bez ręcznego odświeżania.', href: base + 'exam/join.php', icon: 'bi-qr-code-scan', label: 'Dołącz teraz' },
        { badge: 'Nauka', title: 'Zrób krótki trening pytań', text: 'Wybierz kwalifikację, przećwicz materiał i obserwuj postęp.', href: base + 'categories.php', icon: 'bi-folder2-open', label: 'Kwalifikacje' },
        { badge: 'Zespół', title: 'Pomóż rozwijać ZSEM Tech', text: 'Szukamy osób od kodu, designu, testów i aktualizacji treści.', href: base + 'pages/careers.php', icon: 'bi-code-slash', label: 'Kariery' }
    ];
    let index = Math.floor(Math.random() * items.length);
    const setCta = () => {
        const item = items[index % items.length];
        badge.textContent = item.badge;
        title.textContent = item.title;
        description.textContent = item.text;
        link.href = item.href;
        icon.className = 'bi ' + item.icon + ' me-2';
        label.textContent = item.label;
        index++;
    };
    setCta();
    const reduceMotion = document.body?.classList.contains('reduce-motion')
        || window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
    if (reduceMotion || items.length < 2) return;

    let ctaTimer = null;
    const stopCtaTimer = () => {
        if (!ctaTimer) return;
        clearInterval(ctaTimer);
        ctaTimer = null;
    };
    const startCtaTimer = () => {
        if (ctaTimer || document.hidden) return;
        ctaTimer = setInterval(setCta, 7000);
    };
    startCtaTimer();
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stopCtaTimer();
        } else {
            startCtaTimer();
        }
    });
});
</script>

<?php if (empty($appApiClientLoaded)): $appApiClientLoaded = true; ?>
<script src="<?php echo htmlspecialchars(assetUrl('assets/js/api-client.js', rtrim($base_url, '/'))); ?>"></script>
<?php endif; ?>

<?php if (!empty($_SESSION['user_id'])): ?>
<script>
(function() {
    const base = <?php echo json_encode($base_url); ?>;
    const keepaliveToken = <?php echo json_encode(generateCsrfToken('session_keepalive')); ?>;
    const warningThreshold = 600; // 10 minutes
    const pollIntervalMs = 60000; // 1 minute

    function getElement(id) {
        return document.getElementById(id);
    }

    const modal = getElement('sessionKeepaliveModal');
    const message = getElement('sessionKeepaliveMessage');
    const statusLabel = getElement('sessionKeepaliveStatus');
    const confirmButton = getElement('sessionKeepaliveConfirm');
    const closeButton = getElement('sessionKeepaliveClose');

    if (!modal || !message || !confirmButton || !closeButton) {
        return;
    }

    let modalVisible = false;
    let lastRemaining = null;

    function setModalVisible(visible) {
        modalVisible = visible;
        modal.classList.toggle('visible', visible);
        modal.setAttribute('aria-hidden', visible ? 'false' : 'true');
        if (!visible) {
            statusLabel.textContent = '';
        }
    }

    function showModal(remainingSeconds) {
        if (modalVisible) {
            return;
        }
        lastRemaining = remainingSeconds;
        const minutes = Math.max(1, Math.ceil(remainingSeconds / 60));
        message.textContent = `Twoja sesja wygasa za około ${minutes} minut. Jesteś nadal aktywny? Kliknij „Tak, przedłuż”.`;
        statusLabel.textContent = '';
        setModalVisible(true);
    }

    function hideModal() {
        setModalVisible(false);
    }

    async function fetchSessionStatus() {
        try {
            const data = window.AppApi?.getJson
                ? await window.AppApi.getJson(base + 'ajax/session_status.php')
                : await fetch(base + 'ajax/session_status.php', {
                    method: 'GET',
                    cache: 'no-store',
                    headers: { 'Accept': 'application/json' }
                }).then(response => response.json());
            if (!data.success) {
                return;
            }
            const remaining = Number(data.remaining_seconds || 0);
            if (remaining > 0 && remaining <= warningThreshold) {
                showModal(remaining);
            }
            if (remaining <= 0) {
                statusLabel.textContent = 'Twoja sesja wygasła. Odśwież stronę, aby się ponownie zalogować.';
            }
        } catch (error) {
            console.error('Session status error:', error);
        }
    }

    async function extendSession() {
        confirmButton.disabled = true;
        statusLabel.textContent = 'Przedłużam sesję...';
        try {
            const formData = window.AppApi?.urlEncoded
                ? window.AppApi.urlEncoded({ csrf_token: keepaliveToken })
                : new URLSearchParams({ csrf_token: keepaliveToken });
            const data = window.AppApi?.postForm
                ? await window.AppApi.postForm(base + 'ajax/extend_session.php', formData)
                : await fetch(base + 'ajax/extend_session.php', {
                    method: 'POST',
                    cache: 'no-store',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-CSRF-Token': keepaliveToken,
                        'Accept': 'application/json'
                    },
                    body: formData.toString()
                }).then(response => response.json());
            if (data.success) {
                statusLabel.textContent = 'Sesja została przedłużona o kolejne 3 godziny.';
                setTimeout(hideModal, 1200);
                return;
            }
            statusLabel.textContent = data.error ? `Błąd: ${data.error}` : 'Nie udało się przedłużyć sesji.';
        } catch (error) {
            statusLabel.textContent = 'Błąd połączenia. Spróbuj ponownie.';
            console.error('Session extend error:', error);
        } finally {
            confirmButton.disabled = false;
        }
    }

    closeButton.addEventListener('click', hideModal);
    confirmButton.addEventListener('click', extendSession);
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape' && modalVisible) {
            hideModal();
        }
    });

    fetchSessionStatus();
    setInterval(fetchSessionStatus, pollIntervalMs);
})();
</script>
<?php endif; ?>

<script src="<?php echo htmlspecialchars(assetUrl('assets/js/app-dialogs.js', rtrim($base_url, '/'))); ?>" defer></script>
<script src="<?php echo htmlspecialchars(assetUrl('assets/js/performance-metrics.js', rtrim($base_url, '/'))); ?>" defer></script>
<script src="<?php echo htmlspecialchars(assetUrl('assets/js/offline-engine.js', rtrim($base_url, '/'))); ?>" defer></script>
<?php include __DIR__ . '/cookie_consent.php'; ?>
<?php include __DIR__ . '/help_center.php'; ?>

