document.querySelectorAll('[data-question-search]').forEach((container) => {
    const input = container.querySelector('[data-question-search-input]');
    const results = container.querySelector('[data-question-search-results]');
    if (!input || !results) return;

    let timer;
    let request;
    const itemsPerPage = 4;

    const close = () => {
        results.hidden = true;
        input.setAttribute('aria-expanded', 'false');
    };

    const render = ({ items, current_page: currentPage, last_page: lastPage }) => {
        results.replaceChildren();

        if (!items.length) {
            close();
            return;
        }

        const grid = document.createElement('div');
        grid.className = 'grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-4';
        items.forEach((item, index) => {
            const link = document.createElement('a');
            link.href = item.url;
            link.className = 'block overflow-hidden rounded-lg border border-blue-200 bg-white text-left transition-colors hover:border-blue-300 hover:bg-blue-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-500';
            link.dataset.searchSuggestion = '';

            const heading = document.createElement('span');
            heading.className = 'block border-b border-blue-100 bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700';
            heading.textContent = `Gợi ý ${(currentPage - 1) * itemsPerPage + index + 1}`;
            link.appendChild(heading);

            const content = document.createElement('span');
            content.className = 'block px-3 py-2';
            const title = document.createElement('span');
            title.className = 'block text-sm font-semibold text-gray-900';
            title.textContent = item.title;
            content.appendChild(title);

            if (item.excerpt) {
                const excerpt = document.createElement('span');
                excerpt.className = 'mt-0.5 block text-xs text-gray-500';
                excerpt.textContent = item.excerpt;
                content.appendChild(excerpt);
            }

            link.appendChild(content);
            grid.appendChild(link);
        });
        results.appendChild(grid);

        if (lastPage > 1) {
            const pagination = document.createElement('nav');
            pagination.className = 'mt-2 flex items-center justify-center gap-1 border-t border-blue-100 pt-2';
            pagination.setAttribute('aria-label', 'Trang gợi ý tìm kiếm');

            const addPageButton = (label, page, current = false, ariaLabel = `Trang ${page}`) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = current
                    ? 'min-w-8 rounded-md bg-blue-100 px-2 py-1 text-sm font-bold text-blue-800'
                    : 'min-w-8 rounded-md px-2 py-1 text-sm font-semibold text-blue-700 hover:bg-blue-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-500';
                button.textContent = label;
                button.setAttribute('aria-label', ariaLabel);
                button.dataset.suggestionPage = String(page);
                if (current) {
                    button.disabled = true;
                    button.setAttribute('aria-current', 'page');
                } else {
                    button.addEventListener('click', () => loadPage(page));
                }
                pagination.appendChild(button);
            };

            if (currentPage > 1) addPageButton('<', currentPage - 1, false, 'Trang trước');
            const firstPage = Math.max(1, Math.min(currentPage - 1, lastPage - 2));
            const finalPage = Math.min(lastPage, firstPage + 2);
            for (let page = firstPage; page <= finalPage; page++) {
                addPageButton(String(page), page, page === currentPage);
            }
            if (currentPage < lastPage) addPageButton('>', currentPage + 1, false, 'Trang sau');
            results.appendChild(pagination);
        }

        results.hidden = false;
        input.setAttribute('aria-expanded', 'true');
    };

    const loadPage = async (page) => {
        const query = input.value.trim();
        if (!query) {
            close();
            return;
        }

        request?.abort();
        request = new AbortController();
        const url = new URL(input.dataset.suggestionsUrl, window.location.origin);
        url.searchParams.set('q', query);
        url.searchParams.set('page', String(page));

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                signal: request.signal,
            });
            if (!response.ok) throw new Error(`Tải gợi ý tìm kiếm thất bại (${response.status}).`);
            const data = await response.json();
            if (input.value.trim() !== query) return;
            render(data);
        } catch (error) {
            if (error.name !== 'AbortError') {
                console.error('Không thể tải gợi ý tìm kiếm.', error);
                close();
            }
        }
    };

    input.addEventListener('input', () => {
        clearTimeout(timer);
        request?.abort();

        const query = input.value.trim();
        if (!query) {
            close();
            return;
        }

        timer = setTimeout(() => loadPage(1), 250);
    });

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') close();
    });

    document.addEventListener('click', (event) => {
        if (!container.contains(event.target)) close();
    });
});
