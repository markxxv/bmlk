export function normalizeSearch(value) {
    return String(value ?? '').normalize('NFKD').replace(/\p{M}/gu, '')
        .toLowerCase().replace(/ß/g, 'ss').replace(/œ/g, 'oe').replace(/æ/g, 'ae')
        .replace(/[^\p{L}\p{N}]+/gu, ' ').trim().replace(/\s+/g, ' ');
}

// Optimal string alignment: adjacent transpositions count as one typo.
function distance(a, b) {
    let previousPrevious = null;
    let previous = Array.from({ length: b.length + 1 }, (_, i) => i);

    for (let i = 1; i <= a.length; i++) {
        const row = [i];
        for (let j = 1; j <= b.length; j++) {
            row[j] = Math.min(row[j - 1] + 1, previous[j] + 1,
                previous[j - 1] + Number(a[i - 1] !== b[j - 1]));
            if (i > 1 && j > 1 && a[i - 1] === b[j - 2] && a[i - 2] === b[j - 1]) {
                row[j] = Math.min(row[j], previousPrevious[j - 2] + 1);
            }
        }
        previousPrevious = previous;
        previous = row;
    }
    return previous[b.length];
}

function words(values) {
    return [...new Set(values.flatMap(value => normalizeSearch(value).split(' ')).filter(Boolean))];
}

export function buildSearchIndex(products) {
    return products.map(product => {
        const primary = [...new Set((product.primary || []).map(normalizeSearch).filter(Boolean))];
        return {
            product,
            primary,
            groups: [
                [words(primary), 3],
                [words(product.categories || []), 2],
                [words(product.description || []), 1],
            ],
        };
    });
}

function tokenScore(term, token) {
    if (token === term) return 12;
    if (token.startsWith(term)) return 9;
    if (term.length >= 3 && token.includes(term)) return 6;
    if (term.length < 4 || /\d/.test(term) || /\d/.test(token)) return 0;

    const allowed = term.length >= 7 ? 2 : 1;
    if (Math.abs(term.length - token.length) > allowed) return 0;
    const edits = distance(term, token);
    return edits <= allowed ? 5 - edits : 0;
}

export function searchProducts(index, value) {
    const query = normalizeSearch(String(value ?? '').slice(0, 80));
    if (query.length < 2) return [];
    const terms = query.split(' ').slice(0, 6);
    const compact = query.replace(/ /g, '');
    const scores = new Map();

    function score(term, token) {
        const key = term + '\0' + token;
        if (!scores.has(key)) scores.set(key, tokenScore(term, token));
        return scores.get(key);
    }

    return index.map((entry, order) => {
        let rank = 0;
        for (const name of entry.primary) {
            const joined = name.replace(/ /g, '');
            if (name === query || joined === compact) rank = Math.max(rank, 150);
            else if (name.startsWith(query) || (compact.length >= 3 && joined.startsWith(compact))) rank = Math.max(rank, 90);
            else if (name.includes(query) || (compact.length >= 4 && joined.includes(compact))) rank = Math.max(rank, 60);
        }

        let allTerms = 0;
        for (const term of terms) {
            let best = 0;
            for (const [tokens, weight] of entry.groups) {
                for (const token of tokens) best = Math.max(best, score(term, token) * weight);
            }
            if (!best) { allTerms = 0; break; }
            allTerms += best;
        }
        return { product: entry.product, rank: Math.max(rank, allTerms), order };
    }).filter(row => row.rank > 0)
        .sort((a, b) => b.rank - a.rank || a.order - b.order)
        .map(row => row.product);
}

export function registerSiteSearch(Alpine) {
    Alpine.data('siteSearch', (config) => {
        let index = [];
        let loadedAt = 0;
        let pending = null;
        let previousFocus = null;
        let ownsScrollLock = false;

        return {
            query: '',
            loading: false,
            failed: false,
            results: [],
            visible: 6,

            async open() {
                if (this.$refs.dialog.open) return;
                previousFocus = document.activeElement;
                ownsScrollLock = !document.body.classList.contains('overflow-hidden');
                if (ownsScrollLock) document.body.classList.add('overflow-hidden');
                this.$refs.dialog.showModal();
                this.$nextTick(() => this.$refs.input.focus());
                await this.load();
            },

            close() {
                if (this.$refs.dialog.open) this.$refs.dialog.close();
            },

            onClose() {
                if (ownsScrollLock) document.body.classList.remove('overflow-hidden');
                ownsScrollLock = false;
                previousFocus?.focus?.();
            },

            async load(force = false) {
                if (pending) return pending;
                if (!force && loadedAt && Date.now() - loadedAt < 120000) {
                    this.search();
                    return;
                }

                this.loading = true;
                this.failed = false;
                pending = (async () => {
                    const controller = new AbortController();
                    const timeout = setTimeout(() => controller.abort(), 10000);
                    try {
                        const response = await fetch(config.endpoint, {
                            credentials: 'omit',
                            headers: { Accept: 'application/json' },
                            signal: controller.signal,
                        });
                        if (!response.ok) throw new Error('Catalogue unavailable');
                        const data = await response.json();
                        if (!Array.isArray(data.products)) throw new Error('Invalid catalogue');
                        index = buildSearchIndex(data.products.filter(product => product.urls?.[config.locale]));
                        loadedAt = Date.now();
                        this.search();
                    } catch {
                        this.failed = true;
                    } finally {
                        clearTimeout(timeout);
                        this.loading = false;
                        pending = null;
                    }
                })();
                return pending;
            },

            search() {
                this.visible = window.matchMedia('(min-width: 1024px)').matches ? 4 : 6;
                this.results = searchProducts(index, this.query);
                if (this.$refs.results) this.$refs.results.scrollTop = 0;
            },

            clear() {
                this.query = '';
                this.search();
                this.$refs.input.focus();
            },

            get hasQuery() { return normalizeSearch(this.query).length >= 2; },
            name(product) { return product.names[config.locale] || ''; },
            category(product) { return product.categoryNames?.[config.locale] || ''; },
            url(product) { return product.urls[config.locale]; },
            price(product) {
                const format = value => new Intl.NumberFormat(config.locale, { maximumFractionDigits: 2 }).format(value);
                if (product.price != null) return format(product.price) + ' €';
                if (product.priceMin != null && product.priceMax != null) return format(product.priceMin) + '–' + format(product.priceMax) + ' €';
                if (product.priceMin != null) return config.fromPrice.replace(':price', format(product.priceMin));
                return '';
            },
        };
    });
}
