<?php
if (!isset($base_url)) {
    $base_url = file_exists('config/db.php') ? '' : '../';
}
?>
<div class="cookie-consent" id="cookieConsent" hidden role="dialog" aria-modal="false" aria-labelledby="cookieConsentTitle" aria-describedby="cookieConsentDesc">
    <div class="cookie-consent__content">
        <div class="cookie-consent__main">
            <strong id="cookieConsentTitle">Ustawienia cookies</strong>
            <p id="cookieConsentDesc">
                Niezbędne cookies utrzymują logowanie i bezpieczeństwo. Opcjonalne cookies zapisują preferencje interfejsu.
                Nie uruchamiamy analityki ani marketingu przed zgodą.
                Szczegóły: <a href="<?php echo $base_url; ?>pages/polityka-cookies.php">Polityka cookies</a>.
            </p>

            <div class="cookie-consent__details" id="cookieConsentDetails" hidden>
                <fieldset>
                    <legend class="visually-hidden">Kategorie cookies</legend>
                    <label class="cookie-consent__option">
                        <input type="checkbox" checked disabled>
                        <span><strong>Niezbędne</strong><small>Sesja, CSRF, bezpieczeństwo. Zawsze aktywne.</small></span>
                    </label>
                    <label class="cookie-consent__option">
                        <input type="checkbox" id="cookieCategoryPreferences">
                        <span><strong>Preferencje</strong><small>Motyw, rozmiar tekstu, układ dashboardu.</small></span>
                    </label>
                    <label class="cookie-consent__option">
                        <input type="checkbox" id="cookieCategoryAnalytics">
                        <span><strong>Analityczne</strong><small>Obecnie brak aktywnych skryptów analitycznych.</small></span>
                    </label>
                    <label class="cookie-consent__option">
                        <input type="checkbox" id="cookieCategoryMarketing">
                        <span><strong>Marketingowe</strong><small>Obecnie brak aktywnych pikseli marketingowych.</small></span>
                    </label>
                </fieldset>
                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" id="cookieSaveCustom">Zapisz wybór</button>
            </div>
        </div>
        <div class="cookie-consent__actions" aria-label="Decyzja cookies">
            <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" id="cookieAcceptAll">Akceptuj wszystkie</button>
            <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" id="cookieRejectAll">Odrzuć wszystkie</button>
            <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" id="cookieCustomize">Dostosuj</button>
        </div>
    </div>
</div>

<style>
.cookie-consent[hidden], .cookie-consent__details[hidden] { display: none !important; }
.cookie-consent {
    position: fixed;
    inset: auto 16px max(16px, env(safe-area-inset-bottom)) 16px;
    z-index: 1080;
    display: flex;
    justify-content: center;
    pointer-events: none;
    color: #24211d;
    font-family: "DM Sans", system-ui, sans-serif;
}
.cookie-consent__content {
    width: min(900px, 100%);
    max-height: min(85vh, 700px);
    overflow: auto;
    display: grid;
    grid-template-columns: minmax(0, 1fr) 205px;
    gap: 24px;
    align-items: start;
    padding: clamp(18px, 3vw, 28px);
    border: 1px solid #d8d0c3;
    border-radius: 20px;
    background: #fcf9f3;
    box-shadow: 0 16px 48px rgba(36, 33, 29, .2);
    pointer-events: auto;
}
.cookie-consent__main strong { display: block; color: #24211d; font-size: 1.2rem; margin-bottom: 8px; }
.cookie-consent__main p { margin: 0; color: #60594f; font-size: .95rem; line-height: 1.55; }
.cookie-consent__main p a { color: #a93f26; text-decoration: underline; text-underline-offset: 3px; }
.cookie-consent__actions { display: grid; gap: 8px; }
.cookie-consent__actions .btn, #cookieSaveCustom {
    min-height: 42px;
    border: 1px solid #c9c0b2;
    border-radius: 999px;
    padding: 8px 14px;
    background: transparent;
    color: #39342e;
    font-weight: 600;
    transition: background-color .16s ease, border-color .16s ease;
}
.cookie-consent__actions #cookieAcceptAll, #cookieSaveCustom {
    background: #a93f26;
    border-color: #a93f26;
    color: #fffaf3;
}
.cookie-consent__actions .btn:hover, #cookieSaveCustom:hover { background: #e9e1d3; color: #24211d; border-color: #ad9f8c; }
.cookie-consent__actions #cookieAcceptAll:hover, #cookieSaveCustom:hover { background: #80321f; color: #fffaf3; border-color: #80321f; }
.cookie-consent :is(a, button, input):focus-visible { outline: 2px solid #a93f26; outline-offset: 3px; }
.cookie-consent__details { margin-top: 16px; padding-top: 16px; border-top: 1px solid #d8d0c3; }
.cookie-consent__option {
    display: grid;
    grid-template-columns: auto minmax(0, 1fr);
    gap: 10px;
    align-items: start;
    margin-bottom: 8px;
    padding: 10px;
    border: 1px solid #d8d0c3;
    border-radius: 10px;
    background: #f5f0e6;
}
.cookie-consent__option strong { display: block; font-size: .95rem; color: #24211d; }
.cookie-consent__option small { display: block; color: #60594f; font-size: .85rem; }
.cookie-consent__option input { margin-top: 3px; accent-color: #a93f26; }
#cookieSaveCustom { margin-top: 8px; }
@media (max-width: 640px) {
    .cookie-consent { inset-inline: 8px; bottom: max(8px, env(safe-area-inset-bottom)); }
    .cookie-consent__content { grid-template-columns: minmax(0, 1fr); gap: 14px; padding: 16px; border-radius: 16px; }
    .cookie-consent__actions { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .cookie-consent__actions #cookieCustomize { grid-column: 1 / -1; }
}
@media (prefers-reduced-motion: reduce) {
    .cookie-consent__actions .btn, #cookieSaveCustom { transition: none; }
}
</style>

<script>
(function () {
    const banner = document.getElementById('cookieConsent');
    if (!banner) return;

    const version = '2026-05-17';
    const maxAge = 60 * 60 * 24 * 183;
    const secure = location.protocol === 'https:' ? '; Secure' : '';
    const details = document.getElementById('cookieConsentDetails');
    const preferences = document.getElementById('cookieCategoryPreferences');
    const analytics = document.getElementById('cookieCategoryAnalytics');
    const marketing = document.getElementById('cookieCategoryMarketing');

    const getLocal = (name) => {
        try {
            return window.localStorage.getItem(name) || '';
        } catch (error) {
            return '';
        }
    };
    const setLocal = (name, value) => {
        try {
            window.localStorage.setItem(name, value);
        } catch (error) {
            // ignore storage errors in privacy-locked browsers
        }
    };
    const deleteLocal = (name) => {
        try {
            window.localStorage.removeItem(name);
        } catch (error) {
            // ignore storage errors in privacy-locked browsers
        }
    };
    const getCookie = (name) => {
        const prefix = name + '=';
        const cookieValue = document.cookie.split('; ').find(row => row.startsWith(prefix))?.slice(prefix.length);
        return cookieValue || getLocal(name) || '';
    };
    const setCookie = (name, value) => {
        document.cookie = name + '=' + encodeURIComponent(value) + '; Max-Age=' + maxAge + '; Path=/; SameSite=Lax' + secure;
        setLocal(name, value);
    };
    const deleteOptionalPreferenceCookies = () => {
        ['user_theme', 'user_font_size', 'user_density', 'user_accent', 'reduce_motion', 'dashboard_view', 'default_test_mode', 'external_new_tab', 'hide_help_center'].forEach((name) => {
            document.cookie = name + '=; Max-Age=0; Path=/; SameSite=Lax' + secure;
            deleteLocal(name);
        });
    };
    const parseConsent = () => {
        try {
            const raw = getCookie('cookie_consent_v2');
            return raw ? JSON.parse(decodeURIComponent(raw)) : null;
        } catch (error) {
            return null;
        }
    };
    const saveConsent = (categories, source) => {
        const value = {
            version,
            timestamp: new Date().toISOString(),
            source,
            categories: {
                necessary: true,
                preferences: true, // Treated as necessary for layout/styling
                analytics: !!categories.analytics,
                marketing: !!categories.marketing
            }
        };
        setCookie('cookie_consent_v2', JSON.stringify(value));
        setCookie('cookie_consent', 'accepted');
        banner.hidden = true;
        window.dispatchEvent(new CustomEvent('cookie-consent-updated', { detail: value }));
    };
    const showSettings = () => {
        const current = parseConsent();
        if (current?.categories) {
            preferences.checked = !!current.categories.preferences;
            analytics.checked = !!current.categories.analytics;
            marketing.checked = !!current.categories.marketing;
        }
        details.hidden = false;
        banner.hidden = false;
        preferences.focus();
    };

    document.getElementById('cookieRejectAll')?.addEventListener('click', () => saveConsent({ preferences: false, analytics: false, marketing: false }, 'reject_all'));
    document.getElementById('cookieAcceptAll')?.addEventListener('click', () => saveConsent({ preferences: true, analytics: true, marketing: true }, 'accept_all'));
    document.getElementById('cookieCustomize')?.addEventListener('click', showSettings);
    document.getElementById('cookieSaveCustom')?.addEventListener('click', () => saveConsent({
        preferences: preferences.checked,
        analytics: analytics.checked,
        marketing: marketing.checked
    }, 'custom'));

    window.addEventListener('open-cookie-settings', showSettings);
    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-cookie-settings]');
        if (!trigger) return;
        event.preventDefault();
        showSettings();
    });

    const current = parseConsent();
    if (!current || current.version !== version || !current.categories) {
        banner.hidden = false;
    }
})();
</script>
