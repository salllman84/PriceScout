function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function initMobileNavigation() {
    const toggleBtn = document.querySelector('[data-mobile-menu-toggle]');
    const panel = document.querySelector('[data-mobile-menu-panel]');
    if (!toggleBtn || !panel) {
        return;
    }

    toggleBtn.addEventListener('click', () => {
        const isHidden = panel.classList.toggle('hidden');
        toggleBtn.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
    });

    panel.querySelectorAll('[data-mobile-dept-toggle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const targetId = btn.getAttribute('data-mobile-dept-toggle');
            const submenu = targetId ? document.getElementById(targetId) : null;
            if (!submenu) {
                return;
            }
            const hidden = submenu.classList.toggle('hidden');
            btn.setAttribute('aria-expanded', hidden ? 'false' : 'true');
            const chevron = btn.querySelector('[data-chevron]');
            if (chevron) {
                chevron.classList.toggle('rotate-180', !hidden);
            }
        });
    });
}

function initAutocompleteForms() {
    const forms = document.querySelectorAll('[data-autocomplete-form]');

    forms.forEach((form) => {
        const input = form.querySelector('input[name="q"]');
        const dropdown = form.querySelector('[data-autocomplete-dropdown]');
        if (!input || !dropdown) {
            return;
        }

        let debounceTimer = null;
        let controller = null;
        let activeIndex = -1;
        let currentItems = [];

        const closeDropdown = () => {
            dropdown.classList.add('hidden');
            dropdown.innerHTML = '';
            activeIndex = -1;
            currentItems = [];
            input.setAttribute('aria-expanded', 'false');
        };

        const renderDropdown = (items, query) => {
            currentItems = items;
            activeIndex = -1;

            if (!items.length) {
                dropdown.innerHTML = `
                    <a href="/search?q=${encodeURIComponent(query)}" class="flex items-center justify-between px-4 py-3 text-xs sm:text-sm font-medium text-indigo-600 hover:bg-indigo-50 transition">
                        <span>Search all results for “${escapeHtml(query)}”</span>
                        <span aria-hidden="true">→</span>
                    </a>
                `;
                dropdown.classList.remove('hidden');
                input.setAttribute('aria-expanded', 'true');
                return;
            }

            const rowsHtml = items
                .map((item, idx) => {
                    const thumb = item.image_url
                        ? `<img src="${escapeHtml(item.image_url)}" alt="" class="w-10 h-10 object-contain rounded-lg bg-slate-50 border border-slate-100 p-1 shrink-0">`
                        : `<span class="w-10 h-10 rounded-lg bg-slate-100 text-slate-400 flex items-center justify-center shrink-0 text-xs font-semibold">IMG</span>`;

                    const badges = [
                        item.variant_key
                            ? `<span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 text-[10px] font-medium">${escapeHtml(item.variant_key)}</span>`
                            : '',
                        item.pta_label
                            ? `<span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10px] font-medium">${escapeHtml(item.pta_label)}</span>`
                            : '',
                    ]
                        .filter(Boolean)
                        .join(' ');

                    const storeWord = item.store_count === 1 ? 'store' : 'stores';

                    return `
                        <a
                            href="${escapeHtml(item.url)}"
                            data-suggest-index="${idx}"
                            role="option"
                            aria-selected="false"
                            class="flex items-center gap-3 px-3.5 py-2.5 hover:bg-slate-50 border-b border-slate-100 last:border-b-0 transition"
                        >
                            ${thumb}
                            <div class="min-w-0 flex-1">
                                <div class="text-xs sm:text-sm font-semibold text-slate-900 truncate">${escapeHtml(item.title)}</div>
                                <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[11px] text-slate-500">
                                    <span>${escapeHtml(item.department_label)}</span>
                                    <span>·</span>
                                    <span>${escapeHtml(item.store_count)} ${storeWord}</span>
                                    ${badges}
                                </div>
                            </div>
                            <div class="text-xs sm:text-sm font-bold text-emerald-700 tabular-nums shrink-0">${escapeHtml(item.formatted_price)}</div>
                        </a>
                    `;
                })
                .join('');

            const footerHtml = `
                <a
                    href="/search?q=${encodeURIComponent(query)}"
                    data-suggest-footer="true"
                    class="flex items-center justify-between px-4 py-2.5 bg-slate-50 text-xs font-semibold text-indigo-600 hover:bg-indigo-50 border-t border-slate-200/80 transition"
                >
                    <span>Search all results for “${escapeHtml(query)}”</span>
                    <span aria-hidden="true">→</span>
                </a>
            `;

            dropdown.innerHTML = rowsHtml + footerHtml;
            dropdown.classList.remove('hidden');
            input.setAttribute('aria-expanded', 'true');
        };

        const highlightIndex = (nextIndex) => {
            const optionEls = dropdown.querySelectorAll('[data-suggest-index]');
            optionEls.forEach((el) => {
                el.classList.remove('bg-indigo-50');
                el.setAttribute('aria-selected', 'false');
            });

            if (nextIndex < 0 || nextIndex >= optionEls.length) {
                activeIndex = -1;
                return;
            }

            activeIndex = nextIndex;
            const target = optionEls[activeIndex];
            target.classList.add('bg-indigo-50');
            target.setAttribute('aria-selected', 'true');
            target.scrollIntoView({ block: 'nearest' });
        };

        input.addEventListener('input', () => {
            const query = input.value.trim();

            if (debounceTimer) {
                clearTimeout(debounceTimer);
            }

            if (query.length < 2) {
                if (controller) {
                    controller.abort();
                }
                closeDropdown();
                return;
            }

            debounceTimer = setTimeout(async () => {
                if (controller) {
                    controller.abort();
                }
                controller = new AbortController();

                try {
                    const response = await fetch(`/api/suggest?q=${encodeURIComponent(query)}`, {
                        signal: controller.signal,
                        headers: { Accept: 'application/json' },
                    });
                    if (!response.ok) {
                        closeDropdown();
                        return;
                    }
                    const items = await response.json();
                    if (input.value.trim() === query) {
                        renderDropdown(Array.isArray(items) ? items : [], query);
                    }
                } catch (err) {
                    if (err && err.name !== 'AbortError') {
                        closeDropdown();
                    }
                }
            }, 180);
        });

        input.addEventListener('keydown', (e) => {
            if (dropdown.classList.contains('hidden')) {
                return;
            }

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (currentItems.length > 0) {
                    highlightIndex((activeIndex + 1) % currentItems.length);
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (currentItems.length > 0) {
                    const prev = activeIndex <= 0 ? currentItems.length - 1 : activeIndex - 1;
                    highlightIndex(prev);
                }
            } else if (e.key === 'Enter' && activeIndex >= 0 && currentItems[activeIndex]) {
                e.preventDefault();
                window.location.href = currentItems[activeIndex].url;
            } else if (e.key === 'Escape') {
                closeDropdown();
            }
        });

        document.addEventListener('click', (e) => {
            if (!form.contains(e.target)) {
                closeDropdown();
            }
        });
    });
}

function initReportModal() {
    const openBtn = document.querySelector('[data-report-open]');
    const modal = document.querySelector('[data-report-modal]');
    if (!openBtn || !modal) {
        return;
    }

    const closeModal = () => {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };

    const openModal = () => {
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    };

    openBtn.addEventListener('click', openModal);

    modal.querySelectorAll('[data-report-close]').forEach((btn) => {
        btn.addEventListener('click', closeModal);
    });

    modal.addEventListener('click', (e) => {
        if (e.target === modal) {
            closeModal();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initMobileNavigation();
    initAutocompleteForms();
    initReportModal();
});
