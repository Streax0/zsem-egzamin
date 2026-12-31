(function () {
    const config = window.zsemFlashcards || {};
    const dictCards = Array.isArray(config.cards) ? config.cards : [];
    const progressKey = 'zsem.flashcards.progress.v2';
    const wrongKey = 'zsem.flashcards.wrong.v2';

    const elements = new Map();
    const byId = (id) => {
        const cached = elements.get(id);
        if (cached?.isConnected) return cached;
        const element = document.getElementById(id);
        if (element) elements.set(id, element);
        else elements.delete(id);
        return element;
    };
    const cardBox = byId('flashcardCard');
    if (!cardBox) return;
    const qualificationButtons = [...document.querySelectorAll('[data-flashcard-qual-card]')];
    const difficultyButtons = [...document.querySelectorAll('[data-flashcard-difficulty]')];
    const studyButtons = [...document.querySelectorAll('[data-flashcard-study]')];
    const cardInner = cardBox.querySelector('.flashcard-card-inner');
    const loadMoreButton = document.querySelector('[data-flashcard-load-more]');
    let enterTimer = null;

    const safeJson = (value, fallback) => {
        try {
            const parsed = JSON.parse(value || '');
            if (Array.isArray(fallback)) return Array.isArray(parsed) ? parsed : fallback;
            return parsed && typeof parsed === 'object' && !Array.isArray(parsed) ? parsed : fallback;
        } catch (_) {
            return fallback;
        }
    };

    const normalizeCard = (card) => ({
        qualification: String(card?.qualification || ''),
        front: String(card?.front || ''),
        back: String(card?.back || ''),
        source: String(card?.source || 'Baza'),
        difficulty: ['easy', 'medium', 'hard'].includes(String(card?.difficulty || ''))
            ? String(card.difficulty)
            : 'medium',
        wiki: String(card?.wiki || ''),
        youtube: String(card?.youtube || '')
    });

    const normalizedCards = dictCards.map(normalizeCard).filter((card) => card.front && card.back);
    const searchableText = new WeakMap(normalizedCards.map((card) => [
        card, `${card.front} ${card.back}`.toLocaleLowerCase('pl')
    ]));

    let progress = safeJson(localStorage.getItem(progressKey), {});
    let wrong = safeJson(localStorage.getItem(wrongKey), { expires: 0, ids: [] });
    let pool = [];
    let index = 0;
    let flipped = false;
    let visibleListCount = 12;
    let difficultyFilter = 'all';
    let studyMode = 'all';
    let searchTimer = null;

    const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (ch) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    }[ch]));

    const htmlLines = (value) => esc(value).replace(/\n/g, '<br>');

    const safeHttpUrl = (value) => {
        try {
            const url = new URL(String(value || ''), window.location.href);
            return ['http:', 'https:'].includes(url.protocol) ? url.href : '#';
        } catch (_) {
            return '#';
        }
    };

    const cardIds = new WeakMap(normalizedCards.map((card) => [card, card.qualification + ':' + card.front]));
    const cardId = (card) => cardIds.get(card);

    const syncWrong = () => {
        if (!wrong || !Array.isArray(wrong.ids) || Number(wrong.expires || 0) <= Date.now()) {
            wrong = { expires: Date.now() + 3 * 3600000, ids: [] };
            localStorage.setItem(wrongKey, JSON.stringify(wrong));
        }
    };

    let statsCache = null;
    const getStats = () => {
        const now = Date.now();
        if (statsCache && now < statsCache.expires) return statsCache;
        let mastered = 0;
        let dueCount = 0;
        let expires = Infinity;
        const totals = new Map();
        const done = new Map();
        for (const card of normalizedCards) {
            const qual = card.qualification || 'Inne';
            const state = progress[cardId(card)];
            const dueAt = Number(state?.due || 0);
            totals.set(qual, (totals.get(qual) || 0) + 1);
            if (state?.level === 'easy' && Number(state.reps || 0) >= 2) mastered++;
            if (!state || dueAt <= now) dueCount++;
            if (state?.level && dueAt > now) {
                done.set(qual, (done.get(qual) || 0) + 1);
                expires = Math.min(expires, dueAt);
            } else if (dueAt > now) {
                expires = Math.min(expires, dueAt);
            }
        }
        const html = [...totals.keys()].sort((a, b) => a.localeCompare(b, 'pl')).slice(0, 5).map((qual) => {
            const count = totals.get(qual);
            const completed = done.get(qual) || 0;
            const pct = Math.round(completed / count * 100);
            return '<div class="flashcard-progress-row mb-2"><div class="d-flex justify-content-between small fw-bold mb-1"><span>' + esc(qual) + '</span><span>' + completed + '/' + count + ' (' + pct + '%)</span></div><div class="flashcard-progress-track"><div class="flashcard-progress-fill" style="width:' + pct + '%"></div></div></div>';
        }).join('');
        statsCache = { mastered, dueCount, html, expires };
        return statsCache;
    };
    function qualificationProgress() { return getStats().html; }
    window.qualificationProgress = qualificationProgress;

    const progressTarget = document.querySelector('[data-flashcard-progress]');
    let lastProgressHtml = null;
    function updateProgress() {
        if (!progressTarget) return;
        const stats = getStats();
        const html = stats.html || '<div class="small text-muted">Brak postępu dla kwalifikacji.</div>';
        if (html !== lastProgressHtml) {
            progressTarget.innerHTML = html;
            lastProgressHtml = html;
        }
        const masteredEl = byId('statMasteredCount');
        const dueEl = byId('statDueCount');
        if (masteredEl && masteredEl.textContent !== String(stats.mastered)) masteredEl.textContent = stats.mastered;
        if (dueEl && dueEl.textContent !== String(stats.dueCount)) dueEl.textContent = stats.dueCount;
    }

    function syncQualificationCards() {
        const selected = byId('flashcardQual')?.value || 'all';
        qualificationButtons.forEach((button) => {
            button.classList.toggle('active', button.dataset.flashcardQualCard === selected);
        });
    }

    let renderedPool = null;
    let renderedLimit = 0;
    let selectedListIndex = -1;
    const listElement = byId('flashcardList');
    function syncListSelection() {
        if (!listElement || selectedListIndex === index) return;
        const previous = listElement.children[selectedListIndex];
        const current = listElement.children[index];
        previous?.classList.remove('border-primary', 'bg-primary', 'bg-opacity-10');
        if (current?.hasAttribute('data-flashcard-list-index')) {
            current.classList.add('border-primary', 'bg-primary', 'bg-opacity-10');
        }
        selectedListIndex = index;
    }
    function renderList() {
        const list = listElement;
        const loadMore = loadMoreButton;
        const count = byId('flashcardListCount');
        if (!list || !loadMore) return;
        if (renderedPool === pool && renderedLimit === visibleListCount) {
            syncListSelection();
            return;
        }
        renderedPool = pool;
        renderedLimit = visibleListCount;
        selectedListIndex = index;

        const visible = pool.slice(0, visibleListCount);
        list.innerHTML = visible.length
            ? visible.map((card, idx) => `<button type="button" data-flashcard-list-index="${idx}" class="${idx === index ? 'border-primary bg-primary bg-opacity-10' : ''}"><strong>${esc(card.front)}</strong><span>${esc(card.qualification || 'Inne')} | ${esc(card.source)} | ${esc(card.difficulty)}</span></button>`).join('')
            : '<div class="small text-muted p-3 text-center">Brak fiszek dla wybranych filtrów.</div>';
        loadMore.hidden = visibleListCount >= pool.length;
        if (count) count.textContent = `${Math.min(visibleListCount, pool.length)} / ${pool.length} fiszek`;
    }

    let autoplayInterval = null;
    let autoplayActive = false;

    function stopAutoplay() {
        if (!autoplayActive) return;
        autoplayActive = false;
        const playBtn = byId('flashcardPlay');
        if (playBtn) {
            playBtn.innerHTML = '<i class="bi bi-play-fill"></i>';
            playBtn.classList.remove('active');
        }
        if (autoplayInterval) {
            clearInterval(autoplayInterval);
            autoplayInterval = null;
        }
    }

    function startAutoplay() {
        if (autoplayActive) return;
        autoplayActive = true;
        const playBtn = byId('flashcardPlay');
        if (playBtn) {
            playBtn.innerHTML = '<i class="bi bi-pause-fill"></i>';
            playBtn.classList.add('active');
        }
        autoplayInterval = setInterval(() => {
            if (pool.length === 0) return;
            if (!flipped) {
                flipped = true;
                render();
            } else {
                index = (index + 1) % pool.length;
                flipped = false;
                render();
            }
        }, 3000);
    }

    function speakText(text) {
        if (!window.speechSynthesis) return;
        window.speechSynthesis.cancel();
        const cleanText = text.replace(/<[^>]*>/g, '');
        const utterance = new SpeechSynthesisUtterance(cleanText);
        utterance.lang = 'pl-PL';
        utterance.rate = 0.95;
        window.speechSynthesis.speak(utterance);
    }

    let lastCard = null;
    let lastIndex = -1;
    let lastPoolLength = -1;
    function render() {
        syncListSelection();
        const card = pool[index];
        const frontText = byId('flashcardFrontText');
        const backText = byId('flashcardBackText');
        const qualFront = byId('flashcardQualFront');
        const qualBack = byId('flashcardQualBack');

        if (!card) {
            lastCard = null;
            lastIndex = -1;
            cardBox.classList.remove('is-flipped');
            if (frontText) frontText.innerHTML = 'Brak fiszek';
            if (backText) backText.innerHTML = 'Zmień filtry lub wybierz inny zestaw.';
            if (cardInner) cardInner.style.display = 'none';

            const counter = byId('flashcardCounter');
            if (counter) counter.textContent = '0 / 0';
            const bar = byId('flashcardProgressBar');
            if (bar) bar.style.width = '0%';
            return;
        }

        if (cardInner) cardInner.style.display = '';

        cardBox.classList.toggle('is-flipped', flipped);
        cardBox.classList.remove('is-leaving-left', 'is-leaving-right', 'is-swipe-left', 'is-swipe-right');
        if (lastCard === card && lastIndex === index && lastPoolLength === pool.length) return;
        lastCard = card;
        lastIndex = index;
        lastPoolLength = pool.length;
        clearTimeout(enterTimer);
        cardBox.classList.add('is-entering');
        enterTimer = setTimeout(() => {
            cardBox.classList.remove('is-entering');
            enterTimer = null;
        }, 250);

        if (frontText) frontText.innerHTML = esc(card.front);
        if (backText) backText.innerHTML = htmlLines(card.back);

        if (qualFront) qualFront.textContent = card.qualification || 'Inne';
        if (qualBack) qualBack.textContent = card.qualification || 'Inne';

        const meta = byId('flashcardMeta');
        if (meta) {
            meta.innerHTML = `Fiszka <strong>${index + 1}</strong> z <strong>${pool.length}</strong><br>Źródło: <code>${esc(card.source)}</code> | Trudność: <code>${esc(card.difficulty)}</code>`;
        }

        const counter = byId('flashcardCounter');
        if (counter) counter.textContent = `${index + 1} / ${pool.length}`;

        const bar = byId('flashcardProgressBar');
        if (bar) {
            const pct = pool.length > 0 ? ((index + 1) / pool.length) * 100 : 0;
            bar.style.width = `${pct}%`;
        }

        const wiki = byId('flashcardWiki');
        const youtube = byId('flashcardYoutube');
        if (wiki) {
            wiki.href = safeHttpUrl(card.wiki);
            wiki.style.display = card.wiki ? '' : 'none';
        }
        if (youtube) {
            youtube.href = safeHttpUrl(card.youtube);
            youtube.style.display = card.youtube ? '' : 'none';
        }
    }

    function rebuild(resetList = true) {
        clearTimeout(searchTimer);
        searchTimer = null;
        const set = byId('flashcardSet')?.value || 'all';
        const qual = byId('flashcardQual')?.value || 'all';
        const search = (byId('flashcardSearch')?.value || '').trim().toLocaleLowerCase('pl');
        syncWrong();

        const wrongIds = set === 'wrong' ? new Set(wrong.ids) : null;
        const now = Date.now();
        pool = normalizedCards.filter((card) => {
            const id = cardId(card);
            const setOk = set === 'all'
                || (set === 'questions' && (card.source === 'Baza pytan' || card.source === 'Baza pytań'))
                || (set === 'dictionary' && (card.source === 'Slownik' || card.source === 'Słownik'))
                || (set === 'wrong' && wrongIds.has(id))
                || (set === 'due' && (progress[id]?.due || 0) <= now);

            return setOk
                && (qual === 'all' || card.qualification === qual)
                && (difficultyFilter === 'all' || card.difficulty === difficultyFilter)
                && (!search || searchableText.get(card).includes(search));
        });

        if (studyMode === 'mixed') {
            pool = [...pool];
            for (let i = pool.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [pool[i], pool[j]] = [pool[j], pool[i]];
            }
        }

        index = 0;
        flipped = false;
        if (resetList) visibleListCount = 12;
        updateProgress();
        syncQualificationCards();
        renderList();
        render();
    }

    function rate(level, direction = '') {
        stopAutoplay();
        const card = pool[index];
        if (!card) return;
        syncWrong();

        const id = cardId(card);
        let state = progress[id] || { reps: 0, efactor: 2.5, interval: 0, due: 0 };

        if (state.reps === undefined) {
            state.reps = 0;
            state.efactor = 2.5;
            state.interval = 0;
        }

        let quality = 3;
        if (level === 'hard') quality = 1;
        if (level === 'easy') quality = 5;

        if (quality >= 3) {
            if (state.reps === 0) {
                state.interval = 1;
            } else if (state.reps === 1) {
                state.interval = 6;
            } else {
                state.interval = Math.round(state.interval * state.efactor);
            }
            state.reps += 1;
        } else {
            state.reps = 0;
            state.interval = 1;
        }

        state.efactor = state.efactor + (0.1 - (5 - quality) * (0.08 + (5 - quality) * 0.02));
        if (state.efactor < 1.3) state.efactor = 1.3;

        state.due = Date.now() + state.interval * 86400000;
        state.level = level;

        progress[id] = state;
        statsCache = null;
        localStorage.setItem(progressKey, JSON.stringify(progress));

        if (level === 'hard') {
            if (!wrong.ids.includes(id)) wrong.ids.push(id);
        } else {
            wrong.ids = wrong.ids.filter((item) => item !== id);
        }
        wrong.expires = Date.now() + 3 * 3600000;
        localStorage.setItem(wrongKey, JSON.stringify(wrong));

        updateProgress();

        cardBox.classList.add(direction === 'left' || level === 'hard' ? 'is-leaving-left' : 'is-leaving-right');
        setTimeout(() => {
            index = (index + 1) % Math.max(1, pool.length);
            flipped = false;
            render();
            cardBox.style.transition = '';
            cardBox.style.transform = '';
        }, 250);
    }

    // Event Listeners
    cardBox.addEventListener('click', (event) => {
        if (swipeHandled && event.detail !== 0) { swipeHandled = false; return; }
        if (event.target.closest('.btn-tts')) return;
        stopAutoplay();
        flipped = !flipped;
        render();
    });

    cardBox.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            stopAutoplay();
            flipped = !flipped;
            render();
        }
    });

    byId('flashcardPrev')?.addEventListener('click', () => {
        stopAutoplay();
        if (pool.length === 0) return;
        index = (index - 1 + pool.length) % pool.length;
        flipped = false;
        render();
    });

    byId('flashcardNext')?.addEventListener('click', () => {
        stopAutoplay();
        if (pool.length === 0) return;
        index = (index + 1) % pool.length;
        flipped = false;
        render();
    });

    byId('flashcardPlay')?.addEventListener('click', () => {
        if (autoplayActive) {
            stopAutoplay();
        } else {
            startAutoplay();
        }
    });

    const studyShell = byId('flashcardStudyShell');
    byId('flashcardFullscreen')?.addEventListener('click', () => {
        if (!document.fullscreenElement) {
            studyShell?.requestFullscreen().catch((err) => {
                console.error('Fullscreen error:', err);
            });
        } else {
            document.exitFullscreen();
        }
    });

    document.addEventListener('fullscreenchange', () => {
        const fsBtn = byId('flashcardFullscreen');
        if (!fsBtn) return;
        if (document.fullscreenElement) {
            fsBtn.innerHTML = '<i class="bi bi-fullscreen-exit"></i>';
            fsBtn.classList.add('active');
        } else {
            fsBtn.innerHTML = '<i class="bi bi-arrows-fullscreen"></i>';
            fsBtn.classList.remove('active');
        }
    });

    byId('flashcardTtsFront')?.addEventListener('click', (event) => {
        event.stopPropagation();
        const card = pool[index];
        if (card) speakText(card.front);
    });

    byId('flashcardTtsBack')?.addEventListener('click', (event) => {
        event.stopPropagation();
        const card = pool[index];
        if (card) speakText(card.back);
    });

    document.addEventListener('keydown', (event) => {
        if (['INPUT', 'TEXTAREA', 'SELECT'].includes(event.target.tagName)) return;
        if (event.key === '1') {
            event.preventDefault();
            rate('hard', 'left');
        }
        if (event.key === '2') {
            event.preventDefault();
            rate('medium', 'right');
        }
        if (event.key === '3') {
            event.preventDefault();
            rate('easy', 'right');
        }
        if (event.key === 'f' || event.key === 'F') {
            event.preventDefault();
            byId('flashcardFullscreen')?.click();
        }
        if (event.key === 'ArrowLeft') {
            event.preventDefault();
            rate('hard', 'left');
        }
        if (event.key === 'ArrowRight') {
            event.preventDefault();
            rate('easy', 'right');
        }
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            rate('medium', 'right');
        }
        if (event.key === 'ArrowUp' || event.key === ' ') {
            event.preventDefault();
            stopAutoplay();
            flipped = !flipped;
            render();
        }
    });

    document.querySelectorAll('[data-rate]').forEach((button) => {
        button.addEventListener('click', () => rate(button.dataset.rate || 'medium'));
    });

    byId('flashcardSet')?.addEventListener('change', () => rebuild());
    byId('flashcardQual')?.addEventListener('change', () => rebuild());
    byId('flashcardSearch')?.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => rebuild(), 120);
    });

    qualificationButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const qualVal = button.dataset.flashcardQualCard || 'all';
            const qualSelect = byId('flashcardQual');
            if (qualSelect) qualSelect.value = qualVal;
            rebuild();
        });
    });

    difficultyButtons.forEach((button) => {
        button.addEventListener('click', () => {
            difficultyFilter = button.dataset.flashcardDifficulty || 'all';
            difficultyButtons.forEach((item) => item.classList.toggle('active', item === button));
            rebuild();
        });
    });

    studyButtons.forEach((button) => {
        button.addEventListener('click', () => {
            studyMode = button.dataset.flashcardStudy || 'all';
            studyButtons.forEach((item) => item.classList.toggle('active', item === button));
            const set = byId('flashcardSet');
            if (set) set.value = studyMode === 'wrong' ? 'wrong' : 'all';
            rebuild();
        });
    });

    byId('flashcardList')?.addEventListener('click', (event) => {
        const item = event.target.closest('[data-flashcard-list-index]');
        if (!item) return;
        stopAutoplay();
        index = Number(item.dataset.flashcardListIndex) || 0;
        flipped = false;
        render();
    });

    loadMoreButton?.addEventListener('click', () => {
        visibleListCount += 12;
        renderList();
    });

    // Touch & Pointer Swipe
    let startX = 0;
    let startY = 0;
    let swipeHandled = false;
    let active = false;
    cardBox.addEventListener('pointerdown', (event) => {
        if (event.target.closest('.btn-tts') || !event.isPrimary || event.button !== 0) return;
        swipeHandled = false;
        active = true;
        startX = event.clientX;
        startY = event.clientY;
        cardBox.setPointerCapture(event.pointerId);
        cardBox.style.transition = 'none';
    });
    cardBox.addEventListener('pointermove', (event) => {
        if (!active) return;
        const dx = event.clientX - startX;
        const rotate = dx * 0.05;
        cardBox.style.transform = `translateX(${dx}px) rotate(${rotate}deg)`;
        cardBox.classList.toggle('is-swipe-right', dx > 45);
        cardBox.classList.toggle('is-swipe-left', dx < -45);
    });
    cardBox.addEventListener('pointerup', (event) => {
        if (!active) return;
        active = false;
        const dx = event.clientX - startX;
        cardBox.classList.remove('is-swipe-left', 'is-swipe-right');
        const dy = event.clientY - startY;
        const threshold = event.pointerType === 'touch' ? 45 : 90;
        if (Math.abs(dx) > threshold && Math.abs(dx) > Math.abs(dy)) {
            swipeHandled = true;
            rate(dx > 0 ? 'easy' : 'hard', dx > 0 ? 'right' : 'left');
        } else {
            cardBox.style.transition = 'transform 0.3s ease';
            cardBox.style.transform = '';
        }
    });
    cardBox.addEventListener('pointercancel', () => {
        active = false;
        cardBox.classList.remove('is-swipe-left', 'is-swipe-right');
        cardBox.style.transition = 'transform 0.3s ease';
        cardBox.style.transform = '';
    });

    rebuild();
}());
