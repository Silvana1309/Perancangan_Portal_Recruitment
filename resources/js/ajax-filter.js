const SEARCH_DELAY_MS = 350;

export function initAjaxFilters() {
    document.querySelectorAll('form[data-ajax-filter]').forEach(setUpFilter);
}

function setUpFilter(form) {
    const action = new URL(form.action, window.location.origin);
    let controller = null;
    let searchTimer = null;

    const filterUrl = () => {
        const params = new URLSearchParams();
        for (const [name, value] of new FormData(form)) {
            if (String(value).trim() !== '') params.append(name, value);
        }
        const url = new URL(action);
        url.search = params.toString();
        return url;
    };

    const setLoading = (loading) => {
        if (loading) form.setAttribute('aria-busy', 'true');
        else form.removeAttribute('aria-busy');
        document.querySelectorAll('[data-ajax-region]').forEach((region) => region.classList.toggle('is-loading', loading));
    };

    // Keep the fields in line with the URL (back/forward buttons, "Hapus filter" link).
    const syncForm = (url) => {
        const params = new URL(url).searchParams;
        form.querySelectorAll('select[name], input[name]').forEach((field) => {
            if (field.type !== 'hidden') field.value = params.get(field.name) ?? '';
        });
    };

    const load = async (url, { push = true, scroll = false } = {}) => {
        controller?.abort();
        controller = new AbortController();
        const current = controller;
        setLoading(true);

        try {
            const response = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' },
                credentials: 'same-origin',
                cache: 'no-store',
                signal: current.signal,
            });
            if (!response.ok || response.redirected) throw new Error(`HTTP ${response.status}`);

            const fresh = new DOMParser().parseFromString(await response.text(), 'text/html').querySelectorAll('[data-ajax-region]');
            if (fresh.length === 0) throw new Error('No result fragments in the response');
            fresh.forEach((fresh) => {
                document.querySelector(`[data-ajax-region="${fresh.dataset.ajaxRegion}"]`)?.replaceWith(fresh);
            });

            document.dispatchEvent(new CustomEvent('ajax-filter:updated'));
            if (push && url.toString() !== window.location.href) window.history.pushState({}, '', url);
            syncForm(url);
            if (scroll) form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } catch (error) {
            if (error.name === 'AbortError') return;
            window.location.assign(url); // e.g. session expired: fall back to a normal page load
        } finally {
            if (controller === current) setLoading(false);
        }
    };

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        clearTimeout(searchTimer);
        load(filterUrl());
    });

    form.addEventListener('change', (event) => {
        if (event.target.matches('select')) load(filterUrl());
    });

    form.addEventListener('input', (event) => {
        if (!event.target.matches('input[type="search"]')) return;
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => load(filterUrl()), SEARCH_DELAY_MS);
    });

    // Pagination and "Hapus filter" links inside the results load the same way.
    document.addEventListener('click', (event) => {
        const link = event.target.closest('[data-ajax-region] a[href]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

        const url = new URL(link.href, window.location.origin);
        if (url.origin !== action.origin || url.pathname !== action.pathname) return;

        event.preventDefault();
        load(url, { scroll: true });
    });

    window.addEventListener('popstate', () => {
        const url = new URL(window.location.href);
        if (url.pathname === action.pathname) load(url, { push: false });
    });
}
