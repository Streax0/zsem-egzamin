// Dictionary and category controls are initialized only on their own pages.
if (document.getElementById('dictionaryData')) {
document.addEventListener('DOMContentLoaded', function() {
    // 1. Data Preparation
    const rawData = JSON.parse(document.getElementById('dictionaryData').textContent);
    let allTerms = [];

    rawData.forEach(group => {
        group.terms.forEach(term => {
            allTerms.push({
                qualification: group.qualification,
                term: term.term,
                searchTerm: term.term.toLocaleLowerCase('pl'),
                firstLetter: term.term.charAt(0).toLocaleUpperCase('pl'),
                definition: term.definition,
                example: term.example || '',
                link: term.link || ''
            });
        });
    });

    allTerms.sort((a, b) => a.term.localeCompare(b.term, 'pl'));

    // 2. State Variables
    let currentSearch = '';
    let currentQual = 'All';
    let currentLetter = 'All';
    let visibleLimit = 60;
    const pageSize = 60;
    let filterKey = null;
    let filteredCache = [];
    let searchTimer = null;

    // 3. DOM Elements
    const searchInput = document.getElementById('searchInput');
    const clearSearchBtn = document.getElementById('clearSearchBtn');
    const qualBtns = document.querySelectorAll('#qualFilters .filter-btn');
    const letterBtns = document.querySelectorAll('#azFilters .letter-btn');
    const resultsContainer = document.getElementById('dictResults');
    const noResultsMsg = document.getElementById('noResults');
    const resetBtnEmpty = document.getElementById('resetFiltersBtnEmpty');
    const stickyMenu = document.querySelector('.sticky-filters');
    const loadMoreWrap = document.getElementById('dictLoadMoreWrap');
    const loadMoreBtn = document.getElementById('dictLoadMore');
    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, ch => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
    }[ch]));
    const safeHttpUrl = (value) => {
        try {
            const url = new URL(String(value || ''), window.location.href);
            return ['http:', 'https:'].includes(url.protocol) ? url.href : '#';
        } catch (_) {
            return '#';
        }
    };

    let stickyScrolled = null;
    const updateStickyState = () => {
        const scrolled = window.scrollY > 20;
        if (scrolled === stickyScrolled) return;
        stickyScrolled = scrolled;
        stickyMenu?.classList.toggle('scrolled', scrolled);
    };
    window.addEventListener('scroll', updateStickyState, { passive: true });
    updateStickyState();

    const cardTemplates = new WeakMap();
    function cardMarkup(item, index) {
        let template = cardTemplates.get(item);
        if (!template) {
            const ytQuery = encodeURIComponent(item.term + ' informatyka');
            const ytLink = `https://www.youtube.com/results?search_query=${ytQuery}`;

            let exampleHtml = '';
            if (item.example !== '') {
                exampleHtml = `
                <div class="bg-light p-2 rounded small mb-3 border border-secondary border-opacity-25" style="background-color: var(--bg-color-hover) !important;">
                    <strong class="text-primary"><i class="bi bi-lightbulb-fill me-1"></i> Przykład:</strong> <br>
                    <span class="text-muted">${escapeHtml(item.example)}</span>
                </div>`;
            }

            let linkHtml = '';
            const safeLink = item.link ? safeHttpUrl(item.link) : "#";
            if (safeLink !== '#') {
                linkHtml = `
                <a href="${escapeHtml(safeLink)}" target="_blank" class="btn btn-sm btn-outline-primary flex-grow-1" rel="noopener">
                    <i class="bi bi-wikipedia"></i> Wikipedia
                </a>`;
            }

            const cardHtml = `
            <div class="col-md-6 col-xl-4 fade-in-js" style="animation-delay: __CARD_DELAY__s;">
                <div class="card h-100 border-0 shadow-sm dict-term-card p-3 d-flex flex-column" style="background-color: var(--bg-color);">
                    <span class="qual-badge">${escapeHtml(item.qualification)}</span>
                    <div class="card-body p-0 d-flex flex-column h-100">
                        <h5 class="term-title">${escapeHtml(item.term)}</h5>
                        <p class="text-muted small mb-3 flex-grow-1">
                            ${escapeHtml(item.definition)}
                        </p>

                        ${exampleHtml}

                        <div class="d-flex gap-2 mt-auto">
                            ${linkHtml}
                            <a href="${ytLink}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-danger flex-grow-1" title="Szukaj poradnika na YouTube">
                        <i class="bi bi-youtube"></i> YouTube
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            `;
            cardTemplates.set(item, cardHtml);
            template = cardHtml;
        }
        return template.replace('__CARD_DELAY__', String(Math.min(index * 0.02, 0.4)));
    }

    let renderedKey = null;
    let renderedCount = 0;
    const renderedGroups = new Map();

    // 4. Render Function
    function render() {
        clearTimeout(searchTimer);
        searchTimer = null;
        clearSearchBtn.style.display = currentSearch.length ? 'block' : 'none';

        const key = JSON.stringify([currentSearch, currentQual, currentLetter]);
        if (key !== filterKey) {
            filteredCache = allTerms.filter(item =>
                (!currentSearch || item.searchTerm.includes(currentSearch)) &&
                (currentQual === 'All' || item.qualification === currentQual) &&
                (currentLetter === 'All' || item.firstLetter === currentLetter)
            );
            filterKey = key;
        }
        const filteredTerms = filteredCache;

        if (renderedKey !== key || visibleLimit < renderedCount) {
            resultsContainer.replaceChildren();
            renderedGroups.clear();
            renderedCount = 0;
            renderedKey = key;
        }
        noResultsMsg.classList.toggle('d-none', filteredTerms.length > 0);
        loadMoreWrap.classList.toggle('d-none', filteredTerms.length <= visibleLimit);
        const end = Math.min(visibleLimit, filteredTerms.length);
        const additions = new Map();
        for (let i = renderedCount; i < end; i++) {
            const item = filteredTerms[i];
            const qual = String(item.qualification ?? '');
            if (!additions.has(qual)) additions.set(qual, []);
            additions.get(qual).push(cardMarkup(item, i + 1));
        }
        for (const [qual, cards] of additions) {
            let group = renderedGroups.get(qual);
            if (!group) {
                const header = document.createElement('div');
                header.className = 'qualification-header fade-in-js';
                header.innerHTML = '<i class="bi bi-tags-fill me-3 text-primary" aria-hidden="true"></i> ' + escapeHtml(qual);
                const row = document.createElement('div');
                row.className = 'row g-4 mb-5 qual-group-container';
                group = { header, row };
                const nextKey = [...renderedGroups.keys()].filter(name => name > qual).sort()[0];
                const nextHeader = nextKey === undefined ? null : renderedGroups.get(nextKey).header;
                const fragment = document.createDocumentFragment();
                fragment.append(header, row);
                resultsContainer.insertBefore(fragment, nextHeader);
                renderedGroups.set(qual, group);
            }
            group.row.insertAdjacentHTML('beforeend', cards.join(''));
        }
        renderedCount = end;
    }

    // 5. Event Listeners
    searchInput.addEventListener('input', function(e) {
        currentSearch = e.target.value.toLocaleLowerCase('pl').trim();
        visibleLimit = pageSize;
        clearTimeout(searchTimer);
        searchTimer = setTimeout(render, 120);
    });

    clearSearchBtn.addEventListener('click', function() {
        searchInput.value = '';
        currentSearch = '';
        visibleLimit = pageSize;
        render();
        searchInput.focus();
    });

    // Toggle behavior for Qualification filters
    qualBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const clickedQual = this.getAttribute('data-qual');

            // If clicking already active button (and it's not 'All'), deselect it
            if (this.classList.contains('active') && clickedQual !== 'All') {
                this.classList.remove('active');
                document.querySelector('#qualFilters .filter-btn[data-qual="All"]').classList.add('active');
                currentQual = 'All';
            } else {
                qualBtns.forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                currentQual = clickedQual;
            }
            visibleLimit = pageSize;
            render();
        });
    });

    // Toggle behavior for A-Z filters
    letterBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const clickedLetter = this.getAttribute('data-letter');

            // If clicking already active button (and it's not 'All'), deselect it
            if (this.classList.contains('active') && clickedLetter !== 'All') {
                this.classList.remove('active');
                document.querySelector('#azFilters .letter-btn[data-letter="All"]').classList.add('active');
                currentLetter = 'All';
            } else {
                letterBtns.forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                currentLetter = clickedLetter;
            }
            visibleLimit = pageSize;
            render();
        });
    });

    function resetAllFilters() {
        currentSearch = '';
        currentQual = 'All';
        currentLetter = 'All';
        visibleLimit = pageSize;

        searchInput.value = '';

        qualBtns.forEach(b => b.classList.remove('active'));
        document.querySelector('#qualFilters .filter-btn[data-qual="All"]').classList.add('active');

        letterBtns.forEach(b => b.classList.remove('active'));
        document.querySelector('#azFilters .letter-btn[data-letter="All"]').classList.add('active');

        render();
    }

    resetBtnEmpty.addEventListener('click', resetAllFilters);
    loadMoreBtn.addEventListener('click', function() {
        visibleLimit += pageSize;
        render();
    });

    // Initial render
    render();
});

}

    (() => {
        const search = document.getElementById('categorySearch');
        if (!search) return;
        const normalize = value => value.toLocaleLowerCase('pl').trim();
        const items = [...document.querySelectorAll('.category-item')].map(element => ({
            element, name: normalize(element.dataset.name || '')
        }));
        let previous = '';
        search.addEventListener('input', () => {
            const term = normalize(search.value);
            if (term === previous) return;
            previous = term;
            for (const { element, name } of items) {
                const display = name.includes(term) ? '' : 'none';
                if (element.style.display !== display) element.style.display = display;
            }
        });
    })();
    