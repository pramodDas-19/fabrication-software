/**
 * Shared Smart Product Search, Dimension Normalization & Recent/Most-Used Helper
 * Handles:
 *  - Spacing-insensitive dimensions ("1x1x2" == "1 x 1 x 2" == "1×1×2")
 *  - Multi-keyword out-of-order matching ("mesh 3ft", "tata 0.47")
 *  - Relevance ranking (exact/prefix matches first)
 *  - Select2 matcher + sorter for grouped dropdowns
 */
(function (window) {
    const RECENT_KEY = 'omsai_recent_products_v1';

    function normalizeSearchText(str) {
        return String(str || '')
            .toLowerCase()
            .replace(/[×*]/g, 'x')
            .replace(/\s*x\s*/g, 'x')
            .replace(/(\d+)\s+(?=\d)/g, '$1')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function buildSearchHaystack(elOrText) {
        if (typeof elOrText === 'string') {
            return normalizeSearchText(elOrText);
        }
        const el = elOrText;
        if (!el) return '';
        const parts = [
            el.text || el.textContent || '',
            el.getAttribute ? (el.getAttribute('data-name') || '') : '',
            el.getAttribute ? (el.getAttribute('data-cat') || el.getAttribute('data-category') || '') : '',
            el.getAttribute ? (el.getAttribute('data-brand') || '') : '',
            el.getAttribute ? (el.getAttribute('data-size') || '') : '',
            el.getAttribute ? (el.getAttribute('data-loc') || '') : ''
        ];
        return normalizeSearchText(parts.join(' '));
    }

    function smartProductMatch(haystackOrEl, query) {
        const qNorm = normalizeSearchText(query);
        if (!qNorm) return true;
        const hay = buildSearchHaystack(haystackOrEl);
        if (!hay) return false;
        if (hay.indexOf(qNorm) !== -1) return true;
        const tokens = qNorm.split(' ').filter(Boolean);
        return tokens.every(function (t) {
            return hay.indexOf(t) !== -1;
        });
    }

    function scoreProductMatch(text, query) {
        const qNorm = normalizeSearchText(query);
        if (!qNorm) return 0;
        const tNorm = normalizeSearchText(text);
        if (tNorm.indexOf(qNorm) === 0) return 100;
        // Check dimension/word boundary match
        const idx = tNorm.indexOf(qNorm);
        if (idx > 0) {
            const prev = tNorm.charAt(idx - 1);
            if (prev === ' ' || prev === '-' || prev === '/') return 80;
            return 60;
        }
        return 30;
    }

    function smartProductMatcher(params, data) {
        const rawTerm = (params && params.term) ? String(params.term).trim() : '';
        // When search is empty, show everything including Recent & Most Used optgroup
        if (!rawTerm) {
            return data;
        }

        // Skip duplicate "Recent & Most Used" optgroup when actively typing so results aren't duplicated
        if (data.children && data.text && data.text.indexOf('Recent & Most Used') !== -1) {
            return null;
        }

        if (data.children && Array.isArray(data.children)) {
            const filteredChildren = [];
            for (let i = 0; i < data.children.length; i++) {
                const match = smartProductMatcher(params, data.children[i]);
                if (match !== null) {
                    filteredChildren.push(match);
                }
            }
            if (filteredChildren.length > 0) {
                const modified = Object.assign({}, data);
                modified.children = filteredChildren;
                return modified;
            }
            return null;
        }

        const el = data.element || null;
        const hay = el ? buildSearchHaystack(el) : normalizeSearchText(data.text || '');
        if (smartProductMatch(hay, rawTerm)) {
            return data;
        }
        return null;
    }

    function smartProductSorter(results) {
        const searchField = document.querySelector('.select2-container--open .select2-search__field');
        const q = searchField ? String(searchField.value || '').trim() : '';
        if (!q || !Array.isArray(results)) return results;

        // Sort children inside optgroups and flat options by relevance
        return results.map(function (item) {
            if (item.children && Array.isArray(item.children)) {
                const copy = Object.assign({}, item);
                copy.children = item.children.slice().sort(function (a, b) {
                    return scoreProductMatch(b.text, q) - scoreProductMatch(a.text, q);
                });
                return copy;
            }
            return item;
        });
    }

    function recordRecentProductPick(productId) {
        const pid = parseInt(productId, 10);
        if (!pid || pid <= 0) return;
        try {
            let list = JSON.parse(localStorage.getItem(RECENT_KEY) || '[]');
            if (!Array.isArray(list)) list = [];
            list = list.filter(function (id) { return parseInt(id, 10) !== pid; });
            list.unshift(pid);
            localStorage.setItem(RECENT_KEY, JSON.stringify(list.slice(0, 10)));
        } catch (e) {}
    }

    function getRecentProductPicks() {
        try {
            const list = JSON.parse(localStorage.getItem(RECENT_KEY) || '[]');
            return Array.isArray(list) ? list.map(function (id) { return parseInt(id, 10); }).filter(Boolean) : [];
        } catch (e) {
            return [];
        }
    }

    window.normalizeSearchText = normalizeSearchText;
    window.smartProductMatch = smartProductMatch;
    window.smartProductMatcher = smartProductMatcher;
    window.smartProductSorter = smartProductSorter;
    window.recordRecentProductPick = recordRecentProductPick;
    window.getRecentProductPicks = getRecentProductPicks;
})(window);
