<?php
require_once 'includes/session.php';
require_once 'includes/functions.php';
startSecureSession();

$loggedIn = !empty($_SESSION['user_id']);

$pageTitle = 'ZSEM Tech – darmowa platforma do egzaminów zawodowych IT';
$extraCss = ['assets/css/landing.css'];
$extraHead = '
    <meta name="description" content="ZSEM Tech to darmowa platforma do nauki do egzaminów IT: ponad 5000 pytań ćwiczeniowych, fiszki, sprawdziany klasowe, pojedynki 1 na 1 i moduły nauki dla kwalifikacji INF.02, INF.03, INF.04, INF.07 i INF.08.">
    <meta property="og:title" content="ZSEM Tech – przygotuj się do egzaminów IT">
    <meta property="og:description" content="Ponad 5000 pytań, natychmiastowe wyjaśnienia i narzędzia do śledzenia postępów. Darmowe dla każdego ucznia.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://zsem-egzamin.online/">
    <meta property="og:locale" content="pl_PL">
    <meta name="twitter:title" content="ZSEM Tech – przygotuj się do egzaminów IT">
    <meta name="twitter:description" content="Ponad 5000 pytań, natychmiastowe wyjaśnienia i narzędzia do śledzenia postępów. Darmowe dla każdego ucznia.">
    <link rel="canonical" href="https://zsem-egzamin.online/">
    <link rel="preload" as="image" href="assets/images/landing/hero-1152.webp" media="(min-width: 721px)" fetchpriority="high">
    <link rel="preload" as="image" href="assets/images/landing/hero-768.webp" media="(max-width: 720px)" fetchpriority="high">
    <script>document.documentElement.classList.add("js");</script>
';
include 'includes/header.php';
?>
<div class="progress" aria-hidden="true"></div>
<a class="skip-link" href="#main-content">Przejdź do treści</a>
<a class="back-to-top" href="#top" aria-label="Wróć na górę">↑</a>

<header>
    <div class="wrap nav">
        <a class="brand" href="#top" aria-label="ZSEM Tech – na górę">
            <span class="brand-logo" role="img" aria-label="ZSEM Tech"></span>
        </a>
        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="menu">Menu</button>
        <nav class="nav-links" id="menu" aria-label="Nawigacja główna">
            <a href="#qualifications">Kwalifikacje</a>
            <a href="#features">Jak się uczyć</a>
            <a href="#start">Konta</a>
            <a href="#team">Zespół</a>
            <a href="#faq">FAQ</a>
            <?php if ($loggedIn): ?>
            <a class="btn" href="index.php">Mój panel</a>
            <?php else: ?>
            <a class="btn" href="auth/login.php">Zaloguj się</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main id="main-content">
    <section class="hero" id="top">
        <div class="wrap hero-grid">
            <div>
                <h1 class="rise" data-d="0ms">Przygotuj się do<br><em>egzaminów IT.</em></h1>
                <p class="lede rise" data-d="120ms">Ćwicz kwalifikacje informatyczne na tysiącach pytań, czytaj wyjaśnienia od razu i śledź swoje postępy. <em>Darmowe dla każdego ucznia.</em></p>
                <div class="actions rise" data-d="220ms">
                    <a class="btn" href="#qualifications">Przeglądaj kwalifikacje</a>
                    <?php if ($loggedIn): ?>
                    <a class="text-link" href="index.php">Przejdź do panelu</a>
                    <?php else: ?>
                    <a class="text-link" href="exam/join.php">Dołącz do sprawdzianu</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <section id="qualifications">
        <div class="wrap">
            <div class="section-head reveal">
                <h2>Poznaj <em>kwalifikacje</em></h2>
                <p>Ponad 5 000 pytań ćwiczeniowych. Wybierz kwalifikację i zacznij powtarzać.</p>
            </div>
            <div class="qual-grid reveal">
                <article class="qual-card">
                    <p class="qual-code">INF.02</p>
                    <h3>Systemy i sieci komputerowe</h3>
                    <p>Podzespoły komputerów, systemy operacyjne, administracja sieciami, diagnostyka i konfiguracja urządzeń.</p>
                    <p class="topics">Linux, Windows Server, sieci, IPv4 / IPv6</p>
                    <a class="text-link" href="categories.php?code=INF.02">Ćwicz INF.02 <span aria-hidden="true">→</span></a>
                </article>
                <article class="qual-card">
                    <p class="qual-code">INF.03</p>
                    <h3>Tworzenie stron i baz danych</h3>
                    <p>Tworzenie stron internetowych, HTML, CSS, JavaScript, PHP, SQL, projektowanie baz danych i bezpieczeństwo.</p>
                    <p class="topics">JavaScript, PHP i MySQL, HTML / CSS, bazy danych</p>
                    <a class="text-link" href="categories.php?code=INF.03">Ćwicz INF.03 <span aria-hidden="true">→</span></a>
                </article>
                <article class="qual-card">
                    <p class="qual-code">INF.04</p>
                    <h3>Programowanie aplikacji</h3>
                    <p>Programowanie obiektowe, algorytmy, struktury danych, tworzenie aplikacji desktopowych i mobilnych oraz testowanie.</p>
                    <p class="topics">C++ / C#, Java / Python, OOP, testowanie</p>
                    <a class="text-link" href="categories.php?code=INF.04">Ćwicz INF.04 <span aria-hidden="true">→</span></a>
                </article>
                <article class="qual-card">
                    <p class="qual-code">INF.07</p>
                    <h3>Teleinformatyka</h3>
                    <p>Instalacja i konserwacja szerokopasmowych sieci dostępowych, urządzenia transmisyjne, okablowanie strukturalne i centrale abonenckie.</p>
                    <p class="topics">Światłowody, sieci dostępowe, VoIP, pomiary</p>
                    <a class="text-link" href="categories.php?code=INF.07">Ćwicz INF.07 <span aria-hidden="true">→</span></a>
                </article>
                <article class="qual-card">
                    <p class="qual-code">INF.08</p>
                    <h3>Cyberbezpieczeństwo</h3>
                    <p>Ochrona systemów, audyty bezpieczeństwa, zapory sieciowe, bezpieczeństwo chmury i monitorowanie zdarzeń.</p>
                    <p class="topics">Bezpieczeństwo, firewalle, SIEM, szyfrowanie</p>
                    <a class="text-link" href="categories.php?code=INF.08">Ćwicz INF.08 <span aria-hidden="true">→</span></a>
                </article>
            </div>
            <div class="archive reveal">
                <div>
                    <h3>Poprzednie kwalifikacje</h3>
                    <p>Archiwum pytań EE.08 i EE.09: montaż i eksploatacja komputerów, programowanie aplikacji oraz bazy danych.</p>
                </div>
                <a class="text-link" href="categories.php?code=EE.08">Otwórz archiwum <span aria-hidden="true">→</span></a>
            </div>
        </div>
    </section>

    <section class="features tint tint-sand" id="features">
        <div class="wrap">
            <div class="section-head reveal">
                <h2>Sposoby <em>nauki</em></h2>
                <p>Sześć narzędzi do ćwiczeń, zapamiętywania, rywalizacji i pracy w klasie.</p>
            </div>
            <div class="feature-list">
                <article class="feature reveal" data-d="0ms">
                    <h3>Praktyka</h3>
                    <p>Odpowiadaj na pytania i od razu widzisz wyjaśnienia. Wracaj do błędnych odpowiedzi i trudnych tematów.</p>
                    <a class="text-link" href="practice.php">Ćwicz <span aria-hidden="true">→</span></a>
                </article>
                <article class="feature reveal" data-d="60ms">
                    <h3>Fiszki i słownik</h3>
                    <p>Powtarzaj pojęcia techniczne, porty sieciowe, kody HTTP, polecenia Linuxa i składnię SQL.</p>
                    <a class="text-link" href="flashcards.php">Fiszki <span aria-hidden="true">→</span></a>
                    <a class="text-link" href="dictionary.php">Słownik IT <span aria-hidden="true">→</span></a>
                </article>
                <article class="feature reveal" data-d="0ms">
                    <h3>Pojedynki 1 na 1</h3>
                    <p>Zaproś innego ucznia do quizu na czas. Odpowiadacie na te same pytania, porównujecie wyniki i zdobywacie XP.</p>
                    <a class="text-link" href="duels/lobby.php">Zacznij pojedynek <span aria-hidden="true">→</span></a>
                </article>
                <article class="feature reveal" data-d="60ms">
                    <h3>Sprawdziany klasowe</h3>
                    <p>Dołącz do sprawdzianu kodem PIN od nauczyciela. Wyniki są liczone automatycznie, a nauczyciel widzi podgląd na żywo.</p>
                    <a class="text-link" href="exam/join.php">Dołącz do sprawdzianu <span aria-hidden="true">→</span></a>
                </article>
                <article class="feature reveal" data-d="0ms">
                    <h3>Dla nauczycieli</h3>
                    <p>Twórz sprawdziany klasowe, śledź odpowiedzi uczniów i generuj arkusze egzaminacyjne do druku z kluczem odpowiedzi.</p>
                    <a class="text-link" href="auth/register.php">Konto nauczyciela <span aria-hidden="true">→</span></a>
                </article>
                <article class="feature reveal" data-d="60ms">
                    <h3>Moduły nauki</h3>
                    <p>Przechodź lekcje po kolei, a postępy zapisują się po ukończeniu każdego tematu.</p>
                    <a class="text-link" href="courses.php">Kursy i moduły <span aria-hidden="true">→</span></a>
                </article>
            </div>
        </div>
    </section>

    <section id="start">
        <div class="wrap">
            <div class="section-head reveal">
                <h2>Korzystaj <em>bez konta.</em></h2>
                <p>Zacznij ćwiczyć od razu albo załóż konto, aby zapisywać wyniki.</p>
            </div>
            <div class="access-grid">
                <article class="access-card guest reveal" data-d="0ms">
                    <h3>Gość</h3>
                    <div class="price"><strong>Za darmo</strong><span>Bez rejestracji</span></div>
                    <ul>
                        <li>Dostęp do pytań kwalifikacji</li>
                        <li>Dołączanie do sprawdzianów</li>
                        <li>Postępy nie są zapisywane</li>
                    </ul>
                    <?php if ($loggedIn): ?>
                    <a class="tile-btn" href="index.php">Otwórz panel</a>
                    <?php else: ?>
                    <form method="POST" action="actions/start_guest.php" class="m-0">
                        <?php echo csrfTokenField('guest_start'); ?>
                        <input type="hidden" name="target" value="test">
                        <button type="submit" class="tile-btn">Zacznij jako gość</button>
                    </form>
                    <?php endif; ?>
                </article>
                <article class="access-card student reveal" data-d="100ms">
                    <span class="recommended-badge">Polecane</span>
                    <h3>Konto ucznia</h3>
                    <div class="price"><strong>Za darmo</strong><span>Dla każdego ucznia</span></div>
                    <ul>
                        <li>Zapisana historia ćwiczeń</li>
                        <li>Statystyki wyników i postępów</li>
                        <li>XP, odznaki i rankingi</li>
                        <li>Codzienne wyzwania i pojedynki 1 na 1</li>
                        <li>Kamienie milowe nauki</li>
                    </ul>
                    <?php if ($loggedIn): ?>
                    <a class="tile-btn" href="index.php">Przejdź do panelu</a>
                    <?php else: ?>
                    <a class="tile-btn" href="auth/register.php">Załóż konto ucznia</a>
                    <?php endif; ?>
                </article>
                <article class="access-card teacher reveal" data-d="200ms">
                    <h3>Konto nauczyciela</h3>
                    <div class="price"><strong>Klasowe</strong><span>Dla nauczycieli</span></div>
                    <ul>
                        <li>Twórz własne sprawdziany</li>
                        <li>Śledź aktywność klasy</li>
                        <li>Przeglądaj wyniki uczniów</li>
                        <li>Generuj arkusze do druku</li>
                    </ul>
                    <?php if ($loggedIn): ?>
                    <a class="tile-btn" href="index.php">Przejdź do panelu</a>
                    <?php else: ?>
                    <a class="tile-btn" href="auth/register.php">Załóż konto nauczyciela</a>
                    <?php endif; ?>
                </article>
            </div>
        </div>
    </section>

    <section id="who">
        <div class="wrap">
            <div class="section-head reveal">
                <h2>Dla kogo <em>to jest</em></h2>
                <p>ZSEM Tech wspiera uczniów przygotowujących się do egzaminów zawodowych IT oraz nauczycieli, którzy ich uczą.</p>
            </div>
            <div class="audience-grid">
                <article class="audience reveal" data-d="0ms">
                    <h3>Uczniowie</h3>
                    <p>Ćwicz tematami, czytaj wyjaśnienie po każdej odpowiedzi i wracaj do błędnych pytań, aż je zapamiętasz.</p>
                    <a class="text-link" href="practice.php">Zacznij ćwiczyć <span aria-hidden="true">→</span></a>
                </article>
                <article class="audience reveal" data-d="120ms">
                    <h3>Nauczyciele</h3>
                    <p>Prowadź sprawdziany klasowe z sześcioznakowym PIN-em, śledź odpowiedzi na żywo i drukuj arkusze grup A i B z kluczem odpowiedzi.</p>
                    <a class="text-link" href="exam/join.php">Sprawdziany klasowe <span aria-hidden="true">→</span></a>
                </article>
            </div>
        </div>
    </section>

    <section class="why tint tint-sage" id="why">
        <div class="wrap">
            <div class="why-grid">
                <div>
                    <p class="why-lede split">Dobra nauka do egzaminu nie powinna zależeć od <em>szczęścia</em> ani od jednego <em>podręcznika</em>.</p>
                    <p class="why-body reveal" data-d="100ms">Przygotowania do egzaminów często rozrzucone są po starych arkuszach, plikach i notatkach. Sami jesteśmy uczniami i stworzyliśmy ZSEM Tech, aby zebrać je w jednym darmowym, dobrze uporządkowanym miejscu.</p>
                    <p class="why-body reveal" data-d="180ms">Wszystko jest darmowe, a platforma działa tak, jak naprawdę wygląda nauka: krótkie sesje, natychmiastowa informacja zwrotna i jasny plan, czego uczyć się dalej.</p>
                </div>
                <div class="why-photos reveal" data-d="180ms" aria-label="Zdjęcia uczniów i sprzętu">
                    <div class="why-photo placeholder top">
                        <picture>
                            <source type="image/webp" srcset="assets/images/landing/team-480.webp 480w, assets/images/landing/team-960.webp 960w" sizes="(max-width: 620px) 58vw, 220px">
                            <img src="assets/images/landing/team-480.webp" alt="Uczniowie pracujący razem przy komputerach w pracowni" width="960" height="640" loading="lazy" decoding="async">
                        </picture>
                    </div>
                    <div class="why-photo main">
                        <picture>
                            <source type="image/webp" srcset="assets/images/landing/classroom-480.webp 480w, assets/images/landing/classroom-960.webp 960w, assets/images/landing/classroom-1440.webp 1440w" sizes="(max-width: 620px) 78vw, (max-width: 900px) 60vw, 420px">
                            <img src="assets/images/landing/classroom-960.webp" alt="Uczniowie pracujący razem przy komputerach w klasie" width="1440" height="960" loading="lazy" decoding="async">
                        </picture>
                    </div>
                    <div class="why-photo placeholder bottom">
                        <picture>
                            <source type="image/webp" srcset="assets/images/landing/hardware-480.webp 480w, assets/images/landing/hardware-960.webp 960w, assets/images/landing/hardware-1440.webp 1440w" sizes="(max-width: 620px) 58vw, 220px">
                            <img src="assets/images/landing/hardware-480.webp" alt="Podzespoły komputerowe na szkolnej ławce" width="1440" height="960" loading="lazy" decoding="async">
                        </picture>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="community tint tint-butter" id="community">
        <div class="wrap">
            <div class="section-head reveal">
                <h2>Tworzone przez uczniów,<br><em>dla uczniów.</em></h2>
                <p>Baza pytań rośnie dzięki treściom tworzonym i zgłaszanym przez uczniów, co czyni przygotowania do egzaminów bardziej wspólnymi i dostępnymi.</p>
            </div>
            <div class="audience-grid">
                <article class="audience reveal" data-d="0ms">
                    <h3>Kto może zgłaszać pytania?</h3>
                    <p>Uczniowie i nauczyciele z kontem ZSEM Tech mogą zgłaszać pytania do weryfikacji. Zgłaszane treści powinny być poprawne, jasno sformułowane i zgodne z kwalifikacją IT.</p>
                    <a class="text-link" href="pages/cooperation.php">Współpraca <span aria-hidden="true">→</span></a>
                </article>
                <article class="audience reveal" data-d="120ms">
                    <h3>Zauważyłeś błąd?</h3>
                    <p>Każdy może zgłosić pytanie, odpowiedź lub wyjaśnienie, które wydaje się błędne. Zgłoszenia są weryfikowane, aby baza była przydatna i wiarygodna dla wszystkich.</p>
                    <a class="text-link" href="pages/zglos-naruszenie.php">Zgłoś błąd <span aria-hidden="true">→</span></a>
                </article>
            </div>
        </div>
    </section>

    <section class="team-section tint tint-team" id="team">
        <div class="wrap">
            <div class="section-head reveal">
                <h2>Ludzie <em>za projektem</em></h2>
                <p>Zespół uczniów budujący przejrzyste i przystępne narzędzia do nauki.</p>
            </div>
            <div class="team-grid">
                <article class="person reveal" data-d="0ms">
                    <div class="photo">
                        <span class="initials" aria-hidden="true">DP</span>
                    </div>
                    <div>
                        <h3>Damian Podgórski</h3>
                        <p class="person-role">Główny programista</p>
                        <p>Architektura systemu i rozwój. Wiceprzewodniczący ZSEM Tech.</p>
                        <a class="text-link linkedin-link" href="https://www.linkedin.com/in/damian-podg%C3%B3rski-5b615b3b7/" target="_blank" rel="noopener noreferrer">LinkedIn</a>
                    </div>
                </article>
                <article class="person reveal" data-d="120ms">
                    <div class="photo">
                        <span class="initials" aria-hidden="true">MM</span>
                    </div>
                    <div>
                        <h3>Michał Michalik</h3>
                        <p class="person-role">Lider projektu</p>
                        <p>Koordynacja projektu i rozwój. Przewodniczący ZSEM Tech.</p>
                        <a class="text-link linkedin-link" href="https://www.linkedin.com/in/micha%C5%82-michalik-927a95311/" target="_blank" rel="noopener noreferrer">LinkedIn</a>
                    </div>
                </article>
                <article class="person reveal" data-d="240ms">
                    <div class="photo">
                        <span class="initials" aria-hidden="true">RC</span>
                    </div>
                    <div>
                        <h3>Rafał Ciastoń</h3>
                        <p class="person-role">Opiekun projektu</p>
                        <p>Wsparcie w koordynacji i kierowaniu rozwojem projektu.</p>
                        <a class="text-link linkedin-link" href="https://www.linkedin.com/in/rafa%C5%82-ciasto%C5%84-262272275/" target="_blank" rel="noopener noreferrer">LinkedIn</a>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section id="voices">
        <div class="wrap">
            <div class="section-head reveal">
                <h2>Co mówią <em>użytkownicy</em></h2>
                <p>Opinie uczniów i nauczycieli o ZSEM Tech.</p>
            </div>
            <button class="carousel-control" type="button" aria-label="Zatrzymaj przesuwanie opinii">Zatrzymaj przesuwanie</button>
            <div class="quote-grid">
                <figure class="quote reveal" data-d="0ms">
                    <blockquote>„Zero reklam, tryb gościa od ręki i od razu widzisz, co zrobiłeś źle. Obowiązkowa pozycja przed egzaminem.”</blockquote>
                    <figcaption>
                        <span class="avatar" aria-hidden="true">M</span>
                        <div><b>Mateusz</b><span>uczeń 3 klasy technikum informatycznego</span></div>
                    </figcaption>
                </figure>
                <figure class="quote reveal" data-d="100ms">
                    <blockquote>„Zamiast męczyć nudne PDF-y, robię szybkie quizy w autobusie.”</blockquote>
                    <figcaption>
                        <span class="avatar" aria-hidden="true">K</span>
                        <div><b>Kacper</b><span>uczeń 4 klasy technikum informatycznego</span></div>
                    </figcaption>
                </figure>
                <figure class="quote reveal" data-d="200ms">
                    <blockquote>„Zrobione przez uczniów, którzy wiedzą, co naprawdę działa w klasie. Oszczędza mi godziny sprawdzania i trzyma klasę zaangażowaną.”</blockquote>
                    <figcaption>
                        <span class="avatar" aria-hidden="true">T</span>
                        <div><b>Tomasz</b><span>nauczyciel informatyki</span></div>
                    </figcaption>
                </figure>
                <figure class="quote reveal" data-d="0ms">
                    <blockquote>„Wreszcie nie musiałem zakładać kolejnego konta. Klikam i działam.”</blockquote>
                    <figcaption>
                        <span class="avatar" aria-hidden="true">M</span>
                        <div><b>Michał</b><span>student 2. roku informatyki</span></div>
                    </figcaption>
                </figure>
                <figure class="quote reveal" data-d="100ms">
                    <blockquote>„Wciągnęło mnie bicie własnego wyniku. O niebo lepsze niż wpatrywanie się w slajdy z wykładu.”</blockquote>
                    <figcaption>
                        <span class="avatar" aria-hidden="true">D</span>
                        <div><b>Dawid</b><span>student 1. roku informatyki</span></div>
                    </figcaption>
                </figure>
                <figure class="quote reveal" data-d="200ms">
                    <blockquote>„Bez paywalli, bez wyskakujących okienek, nie zacina się na starym laptopie. Rzadka perełka wśród studenckich projektów.”</blockquote>
                    <figcaption>
                        <span class="avatar" aria-hidden="true">K</span>
                        <div><b>Kuba</b><span>student inżynierii oprogramowania</span></div>
                    </figcaption>
                </figure>
                <figure class="quote reveal" data-d="0ms">
                    <blockquote>„Nie prosi o e-mail, nie spamuje powiadomieniami, po prostu pozwala się uczyć. Dlaczego każda strona tak nie wygląda?”</blockquote>
                    <figcaption>
                        <span class="avatar" aria-hidden="true">N</span>
                        <div><b>Natalia</b><span>studentka 1. roku data science</span></div>
                    </figcaption>
                </figure>
                <figure class="quote reveal" data-d="100ms">
                    <blockquote>„Wreszcie strona do nauki, która nie wygląda na próbę wyciągnięcia pieniędzy. Konkretnie i na temat.”</blockquote>
                    <figcaption>
                        <span class="avatar" aria-hidden="true">I</span>
                        <div><b>Igor</b><span>maturzysta (informatyka)</span></div>
                    </figcaption>
                </figure>
                <figure class="quote reveal" data-d="200ms">
                    <blockquote>„Szczerze? Lepsze niż oficjalne materiały od naszego wykładowcy.”</blockquote>
                    <figcaption>
                        <span class="avatar" aria-hidden="true">K</span>
                        <div><b>Karolina</b><span>studentka 2. roku data science</span></div>
                    </figcaption>
                </figure>
            </div>
        </div>
    </section>

    <section class="faq" id="faq">
        <div class="wrap faq-grid">
            <h2 class="reveal">Często zadawane <em>pytania</em></h2>
            <div class="reveal" data-d="120ms">
                <details open><summary>Czy ZSEM Tech jest darmowe?</summary><p>Tak. Wszyscy uczniowie mogą korzystać z platformy bezpłatnie.</p></details>
                <details><summary>Dla kogo jest ZSEM Tech?</summary><p>Dla uczniów przygotowujących się do kwalifikacji IT i programowania oraz nauczycieli prowadzących sprawdziany klasowe.</p></details>
                <details><summary>Czy potrzebuję konta?</summary><p>Nie. Możesz korzystać z trybu gościa bez rejestracji. Konto jest potrzebne, aby zapisywać wyniki i postępy.</p></details>
                <details><summary>Jak dołączyć do sprawdzianu klasowego?</summary><p>Wejdź na stronę <a href="exam/join.php">Dołącz do sprawdzianu</a> i wpisz sześcioznakowy kod PIN od nauczyciela.</p></details>
                <details><summary>Jak działają pojedynki 1 na 1?</summary><p>Zaproś innego ucznia do pojedynku. Oboje odpowiadacie na te same pytania w ograniczonym czasie, a wyniki wyłaniają zwycięzcę.</p></details>
                <details><summary>Co zrobić, gdy w pytaniu jest błąd?</summary><p>Zgłoś to przez <a href="pages/zglos-naruszenie.php">formularz zgłoszenia</a>. Każde zgłoszenie jest sprawdzane.</p></details>
            </div>
        </div>
    </section>

    <section class="cta tint tint-butter">
        <div class="wrap cta-inner reveal">
            <h2>Zacznij od <em>jednego pytania.</em></h2>
            <p>Darmowe dla każdego ucznia. Bez rejestracji, żeby zacząć.</p>
            <div class="actions">
                <a class="btn" href="#qualifications">Przeglądaj kwalifikacje</a>
                <?php if ($loggedIn): ?>
                <a class="text-link" href="index.php">Przejdź do panelu <span aria-hidden="true">→</span></a>
                <?php else: ?>
                <a class="text-link" href="auth/register.php">Załóż konto <span aria-hidden="true">→</span></a>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>

<footer aria-label="Stopka">
    <div class="wrap">
        <div class="footer-grid">
            <div class="footer-brand">
                <a class="brand" href="#top" aria-label="ZSEM Tech – na górę">
                    <span class="brand-logo" role="img" aria-label="ZSEM Tech"></span>
                </a>
                <p>Nowoczesna platforma do nauki do egzaminów IT i programowania. Projekt non-profit uczniów ZSEM w Nowym Sączu.</p>
                <div class="socials">
                    <a href="https://www.facebook.com/people/ZSEM-Tech/61556411931896/" target="_blank" rel="noopener noreferrer" aria-label="Facebook">Fb</a>
                    <a href="https://x.com/zsem_tech" target="_blank" rel="noopener noreferrer" aria-label="X">X</a>
                    <a href="https://www.instagram.com/zsem.tech" target="_blank" rel="noopener noreferrer" aria-label="Instagram">Ig</a>
                    <a href="https://www.tiktok.com/@zsem.tech" target="_blank" rel="noopener noreferrer" aria-label="TikTok">Tt</a>
                    <a href="https://zsemtech.zsem.edu.pl/" target="_blank" rel="noopener noreferrer" aria-label="Strona szkoły">Www</a>
                </div>
                <figure class="mini-map">
                    <iframe title="Mapa: Bolesława Limanowskiego 4, Nowy Sącz" loading="lazy" src="https://www.openstreetmap.org/export/embed?bbox=20.701619088649753%2C49.609107465407995%2C20.70515960454941%2C49.61066474976207&amp;layer=mapnik"></iframe>
                    <figcaption>
                        <span>Bolesława Limanowskiego 4, Nowy Sącz</span>
                        <a href="https://www.openstreetmap.org/search?query=Boles%C5%82awa%20Limanowskiego%204%2C%20Nowy%20S%C4%85cz" target="_blank" rel="noopener">Otwórz mapę →</a>
                    </figcaption>
                </figure>
            </div>

            <nav class="footer-col" aria-label="Platforma">
                <h4>Platforma</h4>
                <a href="categories.php">Kwalifikacje</a>
                <a href="practice.php">Inteligentna praktyka</a>
                <a href="test.php">Symulator egzaminu</a>
                <a href="flashcards.php">Fiszki</a>
                <a href="dictionary.php">Słownik IT</a>
                <a href="ranking.php">Ranking uczniów</a>
                <a href="courses.php">Kursy i certyfikaty</a>
            </nav>

            <section class="project-partners" aria-label="Kontakt">
                <div class="contact-block" aria-labelledby="contact-title">
                    <h4 id="contact-title">Kontakt</h4>
                    <address>
                        <span>ul. Limanowskiego 4, 33-300 Nowy Sącz</span>
                        <a href="mailto:zsemtech@zsem.edu.pl">zsemtech@zsem.edu.pl</a>
                        <a href="tel:+48184437115">+48 18 443 71 15</a>
                    </address>
                </div>
            </section>

            <nav class="footer-col" aria-label="Dostęp i narzędzia">
                <h4>Dostęp i narzędzia</h4>
                <a href="exam/join.php">Dołącz do sprawdzianu</a>
                <?php if ($loggedIn): ?>
                <a href="index.php">Mój panel</a>
                <?php else: ?>
                <a href="auth/login.php">Zaloguj się</a>
                <?php endif; ?>
                <a href="auth/register.php">Załóż konto ucznia</a>
                <a href="verify_certificate.php">Weryfikacja certyfikatu</a>
                <a href="pages/careers.php">Kariera</a>
                <a href="pages/author_damian.php">Damian Podgórski</a>
                <a href="pages/author_michal.php">Michał Michalik</a>
            </nav>

            <nav class="footer-col" aria-label="Informacje i prawo">
                <h4>Informacje i prawo</h4>
                <a href="pages/privacy.php">Polityka prywatności</a>
                <a href="pages/polityka-cookies.php">Polityka cookies</a>
                <a href="pages/polityka-cookies.php" data-cookie-settings>Ustawienia cookies</a>
                <a href="pages/terms.php">Regulamin</a>
                <a href="pages/dostepnosc.php">Deklaracja dostępności</a>
                <a href="pages/zglos-naruszenie.php">Zgłoś naruszenie</a>
                <a href="pages/contact.php">Kontakt z administracją</a>
            </nav>
        </div>
        <div class="footer-bottom">
            <span>© 2024–2026 ZSEM Tech. Wszelkie prawa zastrzeżone.</span>
            <span class="made-in-polish"><span class="made-word">Made in Poland</span><span class="made-heart white" aria-hidden="true">🤍</span><span class="made-heart" aria-hidden="true">❤️</span></span>
        </div>
    </div>
</footer>

<?php include __DIR__ . '/includes/cookie_consent.php'; ?>

<script src="assets/js/landing.js" defer></script>
</body>
</html>
