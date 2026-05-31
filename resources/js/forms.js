function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"'`]/g, (s) =>
        ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;', '`': '&#96;' })[s]
    );
}

function setButtonBusy(button, busy, busyLabel = 'Working…') {
    if (!button) return;
    if (busy) {
        button.disabled = true;
        button.dataset.ajaxOrig = button.textContent;
        button.textContent = busyLabel;
        button.classList.add('opacity-70');
    } else {
        button.disabled = false;
        if (button.dataset.ajaxOrig) {
            button.textContent = button.dataset.ajaxOrig;
            delete button.dataset.ajaxOrig;
        }
        button.classList.remove('opacity-70');
    }
}

function showInlineError(form, id, messages) {
    document.getElementById(id)?.remove();
    const div = document.createElement('div');
    div.id = id;
    div.className = 'mt-2 text-sm text-red-600';
    div.textContent = Array.isArray(messages) ? messages.join('\n') : String(messages);
    form.insertAdjacentElement('afterend', div);
}

function initAjaxDeletes() {
    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!form?.classList?.contains('ajax-delete')) return;

        event.preventDefault();

        const confirmMessage =
            form.dataset.confirm || 'Are you sure you want to remove this?';
        if (!window.confirm(confirmMessage)) return;

        const token = csrfToken();
        const methodInput = form.querySelector('input[name="_method"]');
        const method = methodInput ? methodInput.value.toUpperCase() : 'POST';
        const submitBtn = form.querySelector('button[type="submit"]') || form.querySelector('button');

        setButtonBusy(submitBtn, true, 'Removing…');

        try {
            const resp = await fetch(form.action, {
                method: method === 'POST' ? 'POST' : method,
                headers: {
                    'X-CSRF-TOKEN': token,
                    'X-Requested-With': 'XMLHttpRequest',
                    Accept: 'application/json',
                },
                body: new URLSearchParams(new FormData(form)),
            });

            if (resp.ok) {
                form.closest('li')?.remove();
                form.closest('article')?.remove();
                return;
            }

            if (resp.status === 403) {
                alert('You are not allowed to do that.');
            } else {
                alert('Could not complete the action. Please try again.');
            }
        } catch {
            alert('Network error. Please try again.');
        } finally {
            setButtonBusy(submitBtn, false);
        }
    });
}

async function handleCreateProjectSubmit(event) {
        const form = event.target;
        if (form.id !== 'create-project-form') return;

        event.preventDefault();
        const submitBtn = form.querySelector('button[type="submit"]') || form.querySelector('button');
        document.getElementById('create-project-error')?.remove();
        setButtonBusy(submitBtn, true, 'Creating…');

        try {
            const resp = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new FormData(form),
            });

            const ct = resp.headers.get('content-type') || '';

            if (resp.ok && ct.includes('application/json')) {
                const json = await resp.json();
                const grid = document.querySelector('[data-projects-grid]');
                if (grid) {
                    const article = document.createElement('article');
                    article.className =
                        'bg-white shadow-sm rounded-lg border border-gray-100 p-5 ajax-fade-in';
                    article.innerHTML = `
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <h3 class="text-lg font-semibold text-gray-900">${escapeHtml(json.name)}</h3>
                                ${json.description ? `<p class="mt-1 text-sm text-gray-600 line-clamp-2">${escapeHtml(json.description)}</p>` : ''}
                                <p class="mt-3 text-xs font-medium text-gray-500">0 saved items</p>
                            </div>
                        </div>
                        <div class="mt-5 flex items-center justify-between gap-3">
                            <a href="${json.show_url}" data-ajax class="inline-flex items-center rounded-md bg-amber-500 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-600">Open</a>
                            <form class="ajax-delete" method="POST" action="${json.destroy_url}" data-confirm="Delete this project and everything inside it?">
                                <input type="hidden" name="_token" value="${csrfToken()}">
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit" class="text-sm font-medium text-red-600 hover:text-red-700">Delete</button>
                            </form>
                        </div>`;
                    grid.prepend(article);
                }
                form.reset();
            } else if (resp.status === 422) {
                const json = await resp.json().catch(() => null);
                showInlineError(
                    form,
                    'create-project-error',
                    json?.errors?.name ?? ['Please check the form and try again.']
                );
            } else if (resp.status === 419) {
                showInlineError(form, 'create-project-error', 'Session expired. Refresh the page.');
            } else if (!resp.ok) {
                showInlineError(form, 'create-project-error', 'Could not create the project.');
            } else {
                window.location.href = resp.url || window.location.href;
            }
        } catch {
            showInlineError(form, 'create-project-error', 'Network error. Please try again.');
        } finally {
            setButtonBusy(submitBtn, false);
        }
}

async function handleCreateFolderSubmit(event) {
        const form = event.target;
        if (form.id !== 'create-folder-form') return;

        event.preventDefault();
        const submitBtn = form.querySelector('button[type="submit"]') || form.querySelector('button');
        document.getElementById('create-folder-error')?.remove();
        setButtonBusy(submitBtn, true, 'Creating…');

        try {
            const resp = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new FormData(form),
            });

            const ct = resp.headers.get('content-type') || '';

            if (resp.ok && ct.includes('application/json')) {
                const json = await resp.json();
                const list = document.getElementById('project-items-list');
                if (list && json?.id) {
                    const li = document.createElement('li');
                    li.className = 'p-5 ajax-fade-in';
                    li.innerHTML = `
                        <div class="flex items-start justify-between gap-4">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-3">
                                    <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-md bg-amber-100 text-amber-700">F</span>
                                    <div class="min-w-0">
                                        <a href="${json.folder_url}" data-ajax data-ajax-scope="project" class="font-semibold text-gray-900 hover:text-amber-700">${escapeHtml(json.name)}</a>
                                        <p class="text-sm text-gray-500">Folder</p>
                                    </div>
                                </div>
                            </div>
                            <div class="flex shrink-0 items-center gap-3">
                                <form class="ajax-delete" method="POST" action="/projects/${json.project_id}/items/${json.id}" data-confirm="Remove this item?">
                                    <input type="hidden" name="_token" value="${csrfToken()}">
                                    <input type="hidden" name="_method" value="DELETE">
                                    <button type="submit" class="text-sm font-medium text-red-600 hover:text-red-700">Remove</button>
                                </form>
                            </div>
                        </div>`;
                    list.prepend(li);
                    form.reset();
                } else {
                    window.location.reload();
                }
            } else if (resp.status === 422) {
                const json = await resp.json().catch(() => null);
                showInlineError(
                    form,
                    'create-folder-error',
                    json?.errors?.name ?? ['Please enter a valid folder name.']
                );
            } else if (resp.status === 403) {
                showInlineError(form, 'create-folder-error', 'You cannot add folders here.');
            } else if (resp.status === 419) {
                showInlineError(form, 'create-folder-error', 'Session expired. Refresh the page.');
            } else if (!resp.ok) {
                showInlineError(form, 'create-folder-error', 'Could not create the folder.');
            } else {
                window.location.href = resp.url || window.location.href;
            }
        } catch {
            showInlineError(form, 'create-folder-error', 'Network error. Please try again.');
        } finally {
            setButtonBusy(submitBtn, false);
        }
}

function initForms() {
    initAjaxDeletes();
    document.addEventListener('submit', (event) => {
        handleCreateProjectSubmit(event);
        handleCreateFolderSubmit(event);
    });
}

initForms();

export { initForms, escapeHtml };
