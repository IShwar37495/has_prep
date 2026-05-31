const PAGE_ID = 'ajax-page-content';
const PROJECT_HEADER_ID = 'project-header';
const PROJECT_PAGE_ID = 'project-page';

const primaryActive =
    'inline-flex items-center px-1 pt-1 border-b-2 border-indigo-400 text-sm font-medium leading-5 text-gray-900 focus:outline-none focus:border-indigo-700 transition duration-150 ease-in-out';
const primaryInactive =
    'inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-sm font-medium leading-5 text-gray-500 hover:text-gray-700 hover:border-gray-300 focus:outline-none focus:text-gray-700 focus:border-gray-300 transition duration-150 ease-in-out';
const responsiveActive =
    'block w-full ps-3 pe-4 py-2 border-l-4 border-indigo-400 text-start text-base font-medium text-indigo-700 bg-indigo-50 focus:outline-none focus:text-indigo-800 focus:bg-indigo-100 focus:border-indigo-700 transition duration-150 ease-in-out';
const responsiveInactive =
    'block w-full ps-3 pe-4 py-2 border-l-4 border-transparent text-start text-base font-medium text-gray-600 hover:text-gray-800 hover:bg-gray-50 hover:border-gray-300 focus:outline-none focus:text-gray-800 focus:bg-gray-50 focus:border-gray-300 transition duration-150 ease-in-out';

let activeController = null;
const prefetchCache = new Map();

const progressBar = () => document.getElementById('top-progress-bar');
let progressHideTimeout = null;

function isSameOrigin(url) {
    try {
        return new URL(url, location.href).origin === location.origin;
    } catch {
        return false;
    }
}

function getPath(url) {
    try {
        const target = new URL(url, location.href);
        return target.pathname + target.search;
    } catch {
        return url;
    }
}

function getScope(link) {
    const explicit = link.getAttribute('data-ajax-scope');
    if (explicit) {
        return explicit;
    }
    if (link.closest(`#${PROJECT_PAGE_ID}, #${PROJECT_HEADER_ID}`)) {
        return 'project';
    }
    if (document.getElementById(PROJECT_PAGE_ID) && link.pathname.includes('/projects/')) {
        return 'project';
    }
    return 'global';
}

function showProgressBar() {
    const bar = progressBar();
    if (!bar) return;
    clearTimeout(progressHideTimeout);
    bar.classList.add('is-active');
}

function hideProgressBar() {
    const bar = progressBar();
    if (!bar) return;
    bar.classList.remove('is-active');
    bar.classList.add('is-complete');
    progressHideTimeout = setTimeout(() => {
        bar.classList.remove('is-complete');
    }, 200);
}

function executeScripts(container) {
    container.querySelectorAll('script').forEach((oldScript) => {
        const script = document.createElement('script');
        if (oldScript.src) {
            script.src = oldScript.src;
        } else {
            script.textContent = oldScript.textContent;
        }
        document.head.appendChild(script).remove();
        oldScript.remove();
    });
}

function updateNavActive(url) {
    const path = getPath(url);
    document.querySelectorAll('[data-nav-link]').forEach((link) => {
        const linkPath = getPath(link.href);
        if (linkPath === path) {
            link.className = link.hasAttribute('data-responsive') ? responsiveActive : primaryActive;
        } else {
            link.className = link.hasAttribute('data-responsive') ? responsiveInactive : primaryInactive;
        }
    });
}

function fadeSwap(target, newNode, onDone) {
    if (!target || !newNode) {
        onDone?.();
        return;
    }
    target.classList.add('is-swapping');
    requestAnimationFrame(() => {
        target.replaceWith(newNode);
        newNode.classList.add('is-swapping');
        requestAnimationFrame(() => {
            newNode.classList.remove('is-swapping');
            onDone?.();
        });
    });
}

function parseHtml(html) {
    return new DOMParser().parseFromString(html, 'text/html');
}

async function fetchPage(url, scope) {
    const cacheKey = `${scope}:${url}`;
    if (prefetchCache.has(cacheKey)) {
        const cached = prefetchCache.get(cacheKey);
        prefetchCache.delete(cacheKey);
        return cached;
    }

    if (activeController) {
        activeController.abort();
    }
    activeController = new AbortController();

    const response = await fetch(url, {
        signal: activeController.signal,
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-Ajax-Fragment': '1',
            'X-Ajax-Scope': scope,
            Accept: 'text/html',
        },
    });

    if (!response.ok) {
        throw new Error(`Fetch failed: ${response.status}`);
    }

    return response.text();
}

function replaceGlobalContent(html, url, replaceState) {
    const doc = parseHtml(html);
    const newPage = doc.getElementById(PAGE_ID);
    const currentPage = document.getElementById(PAGE_ID);

    if (!newPage || !currentPage) {
        window.location.href = url;
        return;
    }

    fadeSwap(currentPage, document.importNode(newPage, true), () => {
        const mounted = document.getElementById(PAGE_ID);
        executeScripts(mounted);

        const newTitle = doc.querySelector('title');
        if (newTitle) {
            document.title = newTitle.textContent;
        }

        updateNavActive(url);
        const state = { ajaxNav: true, scope: 'global' };
        if (replaceState) {
            history.replaceState(state, '', url);
        } else {
            history.pushState(state, '', url);
        }
    });
}

function replaceProjectContent(html, url, replaceState) {
    const doc = parseHtml(html);
    const newHeader = doc.getElementById(PROJECT_HEADER_ID);
    const newPage = doc.getElementById(PROJECT_PAGE_ID);
    const currentHeader = document.getElementById(PROJECT_HEADER_ID);
    const currentPage = document.getElementById(PROJECT_PAGE_ID);

    if (!newHeader || !newPage || !currentPage) {
        window.location.href = url;
        return;
    }

    if (currentHeader) {
        currentHeader.replaceWith(document.importNode(newHeader, true));
    }

    const mountedPage = document.getElementById(PROJECT_PAGE_ID);
    fadeSwap(mountedPage, document.importNode(newPage, true), () => {
        executeScripts(document.getElementById(PROJECT_PAGE_ID));

        const state = { ajaxNav: true, scope: 'project' };
        if (replaceState) {
            history.replaceState(state, '', url);
        } else {
            history.pushState(state, '', url);
        }
    });
}

async function navigate(url, scope, replaceState = false) {
    if (!isSameOrigin(url)) {
        window.location.href = url;
        return;
    }

    showProgressBar();

    try {
        const html = await fetchPage(url, scope);
        if (scope === 'project') {
            replaceProjectContent(html, url, replaceState);
        } else {
            replaceGlobalContent(html, url, replaceState);
        }
    } catch (error) {
        if (error.name !== 'AbortError') {
            console.error(error);
            window.location.href = url;
        }
    } finally {
        hideProgressBar();
        activeController = null;
    }
}

function prefetch(url, scope) {
    if (!isSameOrigin(url)) return;
    const cacheKey = `${scope}:${url}`;
    if (prefetchCache.has(cacheKey)) return;

    fetch(url, {
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-Ajax-Fragment': '1',
            'X-Ajax-Scope': scope,
            Accept: 'text/html',
        },
    })
        .then((r) => (r.ok ? r.text() : null))
        .then((html) => {
            if (html) prefetchCache.set(cacheKey, html);
        })
        .catch(() => {});
}

function initNavigation() {
    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[data-ajax]');
        if (!link) return;
        if (event.defaultPrevented || event.button !== 0) return;
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        if (link.target === '_blank') return;

        event.preventDefault();
        navigate(link.href, getScope(link));
    });

    document.addEventListener(
        'mouseenter',
        (event) => {
            const link = event.target.closest?.('a[data-ajax]');
            if (!link) return;
            prefetch(link.href, getScope(link));
        },
        true
    );

    window.addEventListener('popstate', (event) => {
        if (!event.state?.ajaxNav) return;
        navigate(location.href, event.state.scope || 'global', true);
    });

    history.replaceState(
        { ajaxNav: true, scope: document.getElementById(PROJECT_PAGE_ID) ? 'project' : 'global' },
        '',
        location.href
    );
}

initNavigation();

export { navigate, getScope };
