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

function formatPkrCompact(amount) {
    const n = Number(amount) || 0;
    return `Rs. ${Math.round(n).toLocaleString('en-US')}`;
}

function initPriceHistoryCharts() {
    const widgets = document.querySelectorAll('[data-price-history-widget]');

    widgets.forEach((widget) => {
        let series30d = [];
        let series90d = [];

        try {
            series30d = JSON.parse(widget.getAttribute('data-series-30d') || '[]');
            series90d = JSON.parse(widget.getAttribute('data-series-90d') || '[]');
        } catch (_err) {
            return;
        }

        const stage = widget.querySelector('[data-chart-stage]');
        const canvas = widget.querySelector('[data-chart-canvas]');
        const tooltip = widget.querySelector('[data-chart-tooltip]');
        const buttons = widget.querySelectorAll('[data-chart-range]');
        if (!stage || !canvas || !tooltip) {
            return;
        }

        const renderRange = (rangeKey) => {
            const rawSeries = rangeKey === '90d' ? series90d : series30d;
            const points = Array.isArray(rawSeries) ? rawSeries : [];

            buttons.forEach((btn) => {
                const isActive = btn.getAttribute('data-chart-range') === rangeKey;
                btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                btn.className = isActive
                    ? 'px-3 py-1.5 rounded-lg text-xs font-semibold bg-indigo-600 text-white transition cursor-pointer'
                    : 'px-3 py-1.5 rounded-lg text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200 transition cursor-pointer';
            });

            tooltip.classList.add('hidden');

            if (points.length === 0) {
                canvas.innerHTML = '<div class="rounded-2xl border border-dashed border-slate-200 bg-slate-50 px-4 py-8 text-center text-xs sm:text-sm text-slate-500">Historical ledger initialized. New daily price snapshots will appear automatically on subsequent scrapes.</div>';
                return;
            }

            if (points.length === 1) {
                const pt = points[0];
                canvas.innerHTML = `
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 px-4 py-6 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs sm:text-sm">
                        <span class="font-medium text-slate-700">Baseline tracking started on <strong>${escapeHtml(pt.label)}</strong></span>
                        <span class="font-bold text-indigo-700 tabular-nums">${escapeHtml(formatPkrCompact(pt.price))}</span>
                    </div>
                `;
                return;
            }

            const width = 760;
            const height = 220;
            const padLeft = 72;
            const padRight = 24;
            const padTop = 20;
            const padBottom = 34;
            const plotW = width - padLeft - padRight;
            const plotH = height - padTop - padBottom;

            const prices = points.map((p) => Number(p.price) || 0);
            const rawMin = Math.min(...prices);
            const rawMax = Math.max(...prices);
            const span = rawMax - rawMin;
            const minVal = span > 0 ? Math.max(0, rawMin - span * 0.12) : Math.max(0, rawMin * 0.9);
            const maxVal = span > 0 ? rawMax + span * 0.12 : rawMax * 1.1 || 100;
            const valueRange = Math.max(1, maxVal - minVal);

            const coords = points.map((p, idx) => {
                const x = points.length === 1
                    ? padLeft + plotW / 2
                    : padLeft + (idx / (points.length - 1)) * plotW;
                const y = padTop + plotH - (((Number(p.price) || 0) - minVal) / valueRange) * plotH;
                return { x, y, point: p };
            });

            const linePoints = coords.map((c) => `${c.x.toFixed(1)},${c.y.toFixed(1)}`).join(' ');
            const areaPath = `M ${coords[0].x.toFixed(1)},${(padTop + plotH).toFixed(1)} `
                + coords.map((c) => `L ${c.x.toFixed(1)},${c.y.toFixed(1)}`).join(' ')
                + ` L ${coords[coords.length - 1].x.toFixed(1)},${(padTop + plotH).toFixed(1)} Z`;

            const gridSteps = [0, 0.5, 1];
            const gridLinesHtml = gridSteps
                .map((ratio) => {
                    const gy = padTop + plotH * ratio;
                    const tickVal = maxVal - (maxVal - minVal) * ratio;
                    return `
                        <line x1="${padLeft}" y1="${gy.toFixed(1)}" x2="${width - padRight}" y2="${gy.toFixed(1)}" stroke="#e2e8f0" stroke-dasharray="3 3" stroke-width="1" />
                        <text x="${padLeft - 8}" y="${(gy + 4).toFixed(1)}" text-anchor="end" fill="#64748b" font-size="10" font-family="ui-sans-serif, system-ui">${escapeHtml(formatPkrCompact(tickVal))}</text>
                    `;
                })
                .join('');

            const xLabelIndices = Array.from(new Set([0, Math.floor((points.length - 1) / 2), points.length - 1]));
            const xLabelsHtml = xLabelIndices
                .map((idx) => {
                    const c = coords[idx];
                    const anchor = idx === 0 ? 'start' : idx === points.length - 1 ? 'end' : 'middle';
                    return `<text x="${c.x.toFixed(1)}" y="${height - 8}" text-anchor="${anchor}" fill="#64748b" font-size="10" font-family="ui-sans-serif, system-ui">${escapeHtml(c.point.label)}</text>`;
                })
                .join('');

            const dotsHtml = coords
                .map((c, idx) => `
                    <circle
                        cx="${c.x.toFixed(1)}"
                        cy="${c.y.toFixed(1)}"
                        r="4.5"
                        fill="#4f46e5"
                        stroke="#ffffff"
                        stroke-width="2"
                        class="cursor-pointer transition-transform"
                        tabindex="0"
                        data-chart-dot="${idx}"
                        aria-label="${escapeHtml(c.point.label)}: ${escapeHtml(formatPkrCompact(c.point.price))}"
                    />
                `)
                .join('');

            const gradId = `ps-hist-grad-${Math.random().toString(36).slice(2, 8)}`;

            canvas.innerHTML = `
                <svg viewBox="0 0 ${width} ${height}" class="w-full h-56 select-none overflow-visible" role="img" aria-label="Lowest daily PKR price history chart">
                    <defs>
                        <linearGradient id="${gradId}" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#4f46e5" stop-opacity="0.22" />
                            <stop offset="100%" stop-color="#4f46e5" stop-opacity="0.01" />
                        </linearGradient>
                    </defs>
                    ${gridLinesHtml}
                    <path d="${areaPath}" fill="url(#${gradId})" />
                    <polyline fill="none" stroke="#4f46e5" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" points="${linePoints}" />
                    ${dotsHtml}
                    ${xLabelsHtml}
                </svg>
            `;

            const showTooltipFor = (idx) => {
                const c = coords[idx];
                const svgEl = canvas.querySelector('svg');
                if (!c || !svgEl) {
                    return;
                }
                const rect = svgEl.getBoundingClientRect();
                const stageRect = stage.getBoundingClientRect();
                const px = (c.x / width) * rect.width + (rect.left - stageRect.left);
                const py = (c.y / height) * rect.height + (rect.top - stageRect.top);

                tooltip.innerHTML = `<div class="font-semibold">${escapeHtml(c.point.label)}</div><div class="tabular-nums text-emerald-300 font-bold">${escapeHtml(formatPkrCompact(c.point.price))}</div>`;
                tooltip.style.left = `${Math.min(Math.max(8, px - 40), Math.max(8, stageRect.width - 130))}px`;
                tooltip.style.top = `${Math.max(0, py - 52)}px`;
                tooltip.classList.remove('hidden');
            };

            canvas.querySelectorAll('[data-chart-dot]').forEach((dot) => {
                const idx = Number(dot.getAttribute('data-chart-dot'));
                dot.addEventListener('mouseenter', () => showTooltipFor(idx));
                dot.addEventListener('focus', () => showTooltipFor(idx));
                dot.addEventListener('click', () => showTooltipFor(idx));
                dot.addEventListener('mouseleave', () => tooltip.classList.add('hidden'));
                dot.addEventListener('blur', () => tooltip.classList.add('hidden'));
            });
        };

        buttons.forEach((btn) => {
            btn.addEventListener('click', () => {
                renderRange(btn.getAttribute('data-chart-range') || '30d');
            });
        });

        renderRange('30d');
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initMobileNavigation();
    initAutocompleteForms();
    initReportModal();
    initPriceHistoryCharts();
    initCompareTray();
    initDirectOrderCalculator();
    initWholesaleBag();
    initCableImagePicker();
});

function initDirectOrderCalculator() {
    const form = document.querySelector('[data-direct-order-form]');
    if (!form) {
        return;
    }

    const rawConfig = form.getAttribute('data-direct-pricing');
    if (!rawConfig) {
        return;
    }

    let cfg;
    try {
        cfg = JSON.parse(rawConfig);
    } catch (_err) {
        return;
    }

    const qtyInput = form.querySelector('[data-direct-qty-input]');
    const sampleToggleInput = form.querySelector('[data-direct-sample-input]');
    const unitEl = document.querySelector('[data-direct-unit-price]');
    const tierEl = document.querySelector('[data-direct-tier-label]');
    const totalEl = document.querySelector('[data-direct-total-price]');
    const modeNoteEl = document.querySelector('[data-direct-mode-note]');
    const codOption = form.querySelector('option[value="cod"]');
    const codRadio = form.querySelector('input[name="payment_method"][value="cod"]');
    const paymentSelect = form.querySelector('select[name="payment_method"]');
    const codHintEl = form.querySelector('[data-direct-cod-hint]');
    const whatsappLink = document.querySelector('[data-direct-whatsapp-link]');
    const presetButtons = document.querySelectorAll('[data-direct-preset]');

    const formatPkr = (n) => 'Rs. ' + Number(Math.round(n)).toLocaleString('en-PK');

    const computeQuote = (qty, isSample) => evaluateCableQuote(cfg, qty, isSample);

    const refreshUi = () => {
        const isSample = sampleToggleInput ? sampleToggleInput.value === '1' : false;
        const quote = computeQuote(qtyInput ? qtyInput.value : cfg.minimum_allowed_qty, isSample);

        if (unitEl) {
            unitEl.textContent = quote.unitPrice > 0 ? formatPkr(quote.unitPrice) : '—';
        }
        if (tierEl) {
            tierEl.textContent = quote.tierLabel;
        }
        if (totalEl) {
            totalEl.textContent = quote.totalPrice > 0 ? formatPkr(quote.totalPrice) : '—';
        }
        if (modeNoteEl) {
            modeNoteEl.textContent = quote.error || (quote.orderType === 'wholesale' ? 'Wholesale Bulk Dispatch (Bank / 25% Advance)' : 'Cash on Delivery & Bank Transfer Available');
            modeNoteEl.className = quote.error
                ? 'text-xs font-semibold text-rose-600'
                : 'text-xs font-medium text-emerald-700';
        }

        const isWholesale = quote.orderType === 'wholesale';
        if (codOption) {
            codOption.disabled = isWholesale;
        }
        if (codRadio) {
            codRadio.disabled = isWholesale;
        }
        if (isWholesale && paymentSelect && paymentSelect.value === 'cod') {
            paymentSelect.value = 'bank_transfer';
        }
        if (codHintEl) {
            codHintEl.textContent = isWholesale
                ? 'COD is disabled for bulk wholesale cartons — select Bank Transfer or 25% Advance.'
                : 'COD, Bank Transfer, and 25% Advance are supported for single-unit & sample pack orders.';
        }

        presetButtons.forEach((btn) => {
            const btnSample = btn.getAttribute('data-direct-preset') === 'sample';
            const btnQty = parseInt(btn.getAttribute('data-direct-preset') || '0', 10);
            const active = (isSample && btnSample) || (!isSample && !btnSample && btnQty === quote.qty);
            btn.classList.toggle('bg-indigo-600', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('border-indigo-600', active);
            btn.classList.toggle('bg-white', !active);
            btn.classList.toggle('text-slate-700', !active);
        });

        if (whatsappLink) {
            const msg = `Assalam-o-Alaikum! I want to order SKU ${cfg.sku} (${cfg.title} | ${cfg.connector_pair} ${cfg.wattage}W) — Qty: ${quote.qty} pcs (${quote.tierLabel}), Est Total: ${formatPkr(quote.totalPrice)}.`;
            whatsappLink.setAttribute('href', `https://wa.me/${encodeURIComponent(cfg.whatsapp_number || '923000000000')}?text=${encodeURIComponent(msg)}`);
        }
    };

    presetButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const preset = btn.getAttribute('data-direct-preset');
            if (preset === 'sample') {
                if (sampleToggleInput) sampleToggleInput.value = '1';
                if (qtyInput && cfg.sample_pack_qty) qtyInput.value = String(cfg.sample_pack_qty);
            } else {
                if (sampleToggleInput) sampleToggleInput.value = '0';
                if (qtyInput) qtyInput.value = String(preset);
            }
            refreshUi();
        });
    });

    if (qtyInput) {
        qtyInput.addEventListener('input', () => {
            if (sampleToggleInput) sampleToggleInput.value = '0';
            refreshUi();
        });
    }

    let isSubmittingOrder = false;
    form.addEventListener('submit', (event) => {
        if (isSubmittingOrder) {
            event.preventDefault();
            return;
        }
        isSubmittingOrder = true;
        const submitBtn = form.querySelector('[data-direct-submit-btn]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-70', 'cursor-wait');
            submitBtn.textContent = 'Submitting Order...';
        }
    });

    refreshUi();
}

function initCableImagePicker() {
    const pickerRoot = document.querySelector('[data-cable-image-picker]');
    if (!pickerRoot) {
        return;
    }

    const selectEl = pickerRoot.querySelector('[data-cable-image-select]');
    const urlInput = pickerRoot.querySelector('[data-cable-image-input]');
    const previewImg = pickerRoot.querySelector('[data-cable-image-preview]');
    const connectorFrom = document.getElementById('dp-from');
    const connectorTo = document.getElementById('dp-to');

    if (!selectEl || !urlInput || !previewImg) {
        return;
    }

    let presets = {};
    try {
        presets = JSON.parse(pickerRoot.getAttribute('data-cable-presets') || '{}');
    } catch (_err) {
        presets = {};
    }

    const syncPreview = (src) => {
        const clean = (src || '').trim();
        if (clean !== '') {
            previewImg.setAttribute('src', clean);
            previewImg.classList.remove('hidden');
        } else {
            previewImg.classList.add('hidden');
        }
    };

    selectEl.addEventListener('change', () => {
        const val = selectEl.value;
        if (val && val !== 'custom') {
            urlInput.value = val;
            syncPreview(val);
        }
    });

    urlInput.addEventListener('input', () => {
        const current = urlInput.value.trim();
        const presetMatch = Array.from(selectEl.options).some((opt) => opt.value === current && opt.value !== 'custom');
        selectEl.value = presetMatch ? current : 'custom';
        syncPreview(current);
    });

    const syncFromConnectors = () => {
        if (!connectorFrom || !connectorTo) {
            return;
        }
        const pairKey = `${connectorFrom.value}->${connectorTo.value}`;
        const preset = presets[pairKey];
        const current = urlInput.value.trim();
        const isCurrentlyPresetOrEmpty = current === '' || Object.values(presets).some((p) => p.path === current);
        if (preset && isCurrentlyPresetOrEmpty) {
            urlInput.value = preset.path;
            selectEl.value = preset.path;
            syncPreview(preset.path);
        }
    };

    if (connectorFrom) connectorFrom.addEventListener('change', syncFromConnectors);
    if (connectorTo) connectorTo.addEventListener('change', syncFromConnectors);
}

function initCompareTray() {
    const STORAGE_KEY = 'pricescout_compare_tray';
    const MAX_ITEMS = 4;
    const trayEl = document.querySelector('[data-compare-tray]');
    const itemsWrap = document.querySelector('[data-compare-tray-items]');
    const countEl = document.querySelector('[data-compare-tray-count]');
    const goBtn = document.querySelector('[data-compare-tray-go]');
    const clearBtn = document.querySelector('[data-compare-tray-clear]');
    const toggles = document.querySelectorAll('[data-compare-toggle]');

    const readTray = () => {
        try {
            const raw = window.localStorage.getItem(STORAGE_KEY);
            const parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed) ? parsed.slice(0, MAX_ITEMS) : [];
        } catch (_err) {
            return [];
        }
    };

    const writeTray = (items) => {
        try {
            window.localStorage.setItem(STORAGE_KEY, JSON.stringify(items.slice(0, MAX_ITEMS)));
        } catch (_err) {
            // Storage disabled
        }
    };

    const renderTray = () => {
        const items = readTray();
        const activeSlugs = new Set(items.map((item) => item.slug));

        toggles.forEach((btn) => {
            const slug = btn.getAttribute('data-compare-slug');
            const selected = slug ? activeSlugs.has(slug) : false;
            btn.setAttribute('aria-pressed', selected ? 'true' : 'false');
            btn.textContent = selected ? '✓ Comparing' : '+ Compare';
            btn.className = selected
                ? 'inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-indigo-600 text-white hover:bg-indigo-700 transition cursor-pointer shrink-0'
                : 'inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold border border-slate-200 bg-white text-slate-700 hover:border-indigo-300 hover:text-indigo-700 transition cursor-pointer shrink-0';
        });

        if (!trayEl || !itemsWrap || !countEl || !goBtn) {
            return;
        }

        if (items.length === 0) {
            trayEl.classList.add('hidden');
            itemsWrap.innerHTML = '';
            return;
        }

        trayEl.classList.remove('hidden');
        countEl.textContent = `${items.length}/${MAX_ITEMS}`;

        itemsWrap.innerHTML = items
            .map((item) => {
                const thumb = item.image
                    ? `<img src="${escapeHtml(item.image)}" alt="" class="w-7 h-7 object-contain rounded bg-white border border-slate-200 p-0.5 shrink-0">`
                    : `<span class="w-7 h-7 rounded bg-slate-200 text-slate-500 flex items-center justify-center text-[10px] font-bold shrink-0">VS</span>`;
                return `
                    <div class="inline-flex items-center gap-1.5 pl-1.5 pr-2 py-1 rounded-lg bg-slate-800 text-white text-xs max-w-[170px]">
                        ${thumb}
                        <span class="truncate font-medium">${escapeHtml(item.title)}</span>
                        <button type="button" data-compare-remove="${escapeHtml(item.slug)}" aria-label="Remove from compare" class="ml-0.5 text-slate-300 hover:text-white cursor-pointer font-bold">×</button>
                    </div>
                `;
            })
            .join('');

        itemsWrap.querySelectorAll('[data-compare-remove]').forEach((rmBtn) => {
            rmBtn.addEventListener('click', () => {
                const targetSlug = rmBtn.getAttribute('data-compare-remove');
                writeTray(readTray().filter((i) => i.slug !== targetSlug));
                renderTray();
            });
        });

        if (items.length >= 2) {
            const href = items.length === 2
                ? `/compare/${encodeURIComponent(items[0].slug)}-vs-${encodeURIComponent(items[1].slug)}`
                : `/compare?products=${items.map((i) => encodeURIComponent(i.slug)).join(',')}`;
            goBtn.setAttribute('href', href);
            goBtn.classList.remove('opacity-50', 'pointer-events-none');
        } else {
            goBtn.setAttribute('href', '#');
            goBtn.classList.add('opacity-50', 'pointer-events-none');
        }
    };

    toggles.forEach((btn) => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
            const slug = btn.getAttribute('data-compare-slug');
            const title = btn.getAttribute('data-compare-title') || slug;
            const image = btn.getAttribute('data-compare-image') || '';
            if (!slug) {
                return;
            }

            let items = readTray();
            if (items.some((i) => i.slug === slug)) {
                items = items.filter((i) => i.slug !== slug);
            } else {
                if (items.length >= MAX_ITEMS) {
                    items.shift();
                }
                items.push({ slug, title, image });
            }

            writeTray(items);
            renderTray();
        });
    });

    if (clearBtn) {
        clearBtn.addEventListener('click', () => {
            writeTray([]);
            renderTray();
        });
    }

    renderTray();
}

function evaluateCableQuote(cfg, qty, isSample) {
    const tiers = Array.isArray(cfg.tiers) ? cfg.tiers.slice().sort((a, b) => b.min_qty - a.min_qty) : [];

    if (isSample && cfg.allow_sample_pack && cfg.sample_pack_price_pkr > 0) {
        const sQty = Number(cfg.sample_pack_qty || 5);
        const total = Number(cfg.sample_pack_price_pkr);
        return {
            valid: true,
            qty: sQty,
            unitPrice: Math.round(total / Math.max(1, sQty)),
            totalPrice: total,
            tierLabel: `Sample Pack (${sQty} pcs)`,
            orderType: 'sample_pack',
            error: '',
        };
    }

    const n = Math.max(1, parseInt(qty || cfg.minimum_allowed_qty || 1, 10) || 1);
    if (cfg.selling_mode === 'retail_only') {
        const unit = Number(cfg.retail_price_pkr || 0);
        return {
            valid: unit > 0,
            qty: n,
            unitPrice: unit,
            totalPrice: unit * n,
            tierLabel: 'Single-Unit Retail Price',
            orderType: 'retail',
            error: unit > 0 ? '' : 'Retail price unavailable',
        };
    }

    if (cfg.selling_mode === 'hybrid') {
        const moq = Number(cfg.min_order_qty || 100);
        const matchedTier = n >= moq ? tiers.find((t) => t.min_qty <= n) : null;
        if (matchedTier) {
            return {
                valid: true,
                qty: n,
                unitPrice: Number(matchedTier.unit_price_pkr),
                totalPrice: Number(matchedTier.unit_price_pkr) * n,
                tierLabel: matchedTier.pack_label || `Bulk ${matchedTier.min_qty}+ pcs`,
                orderType: 'wholesale',
                error: '',
            };
        }
        const retailUnit = Number(cfg.retail_price_pkr || 0);
        return {
            valid: retailUnit > 0,
            qty: n,
            unitPrice: retailUnit,
            totalPrice: retailUnit * n,
            tierLabel: 'Single-Unit Retail Price',
            orderType: 'retail',
            error: retailUnit > 0 ? '' : `Minimum bulk quantity is ${moq} pcs`,
        };
    }

    const moq = Number(cfg.min_order_qty || 100);
    if (n < moq) {
        const baseTier = tiers[tiers.length - 1];
        const fallbackUnit = baseTier ? Number(baseTier.unit_price_pkr) : 0;
        return {
            valid: false,
            qty: n,
            unitPrice: fallbackUnit,
            totalPrice: fallbackUnit * n,
            tierLabel: `Below MOQ (${moq} pcs min)`,
            orderType: 'wholesale',
            error: `Minimum bulk order is ${moq} pcs (or choose Sample Pack)`,
        };
    }

    const tier = tiers.find((t) => t.min_qty <= n);
    if (!tier) {
        return { valid: false, qty: n, unitPrice: 0, totalPrice: 0, tierLabel: 'No tier match', orderType: 'wholesale', error: 'Invalid quantity' };
    }

    return {
        valid: true,
        qty: n,
        unitPrice: Number(tier.unit_price_pkr),
        totalPrice: Number(tier.unit_price_pkr) * n,
        tierLabel: tier.pack_label || `Bulk ${tier.min_qty}+ pcs`,
        orderType: 'wholesale',
        error: '',
    };
}

function initWholesaleBag() {
    const STORAGE_KEY = 'pricescout_wholesale_bag';
    const MAX_SKUS = 10;

    if (window.location.pathname.startsWith('/wholesale/order-confirmed/') && document.referrer.includes('/wholesale/bag')) {
        try {
            window.localStorage.removeItem(STORAGE_KEY);
        } catch (_err) {
            // ignore
        }
    }

    const readBag = () => {
        try {
            const raw = window.localStorage.getItem(STORAGE_KEY);
            const parsed = raw ? JSON.parse(raw) : [];
            if (!Array.isArray(parsed)) return [];
            return parsed
                .filter((item) => item && typeof item.slug === 'string')
                .slice(0, MAX_SKUS)
                .map((item) => ({
                    slug: item.slug,
                    qty: Math.max(1, parseInt(item.qty || 1, 10) || 1),
                    is_sample_pack: Boolean(item.is_sample_pack),
                }));
        } catch (_err) {
            return [];
        }
    };

    const writeBag = (items) => {
        try {
            window.localStorage.setItem(STORAGE_KEY, JSON.stringify(items.slice(0, MAX_SKUS)));
        } catch (_err) {
            // ignore
        }
    };

    const syncBagCounters = () => {
        const items = readBag();
        document.querySelectorAll('[data-wholesale-bag-count]').forEach((el) => {
            el.textContent = String(items.length);
        });
        const bar = document.querySelector('[data-wholesale-bag-bar]');
        if (bar) {
            bar.classList.toggle('hidden', items.length === 0);
        }
    };

    const addOrUpdateBagItem = (slug, qty, isSamplePack) => {
        if (!slug) return;
        const items = readBag();
        const existingIdx = items.findIndex((i) => i.slug === slug);
        if (existingIdx >= 0) {
            items[existingIdx] = {
                slug,
                qty: isSamplePack ? items[existingIdx].qty : qty,
                is_sample_pack: Boolean(isSamplePack),
            };
        } else {
            if (items.length >= MAX_SKUS) {
                items.shift();
            }
            items.push({
                slug,
                qty: Math.max(1, parseInt(qty || 1, 10) || 1),
                is_sample_pack: Boolean(isSamplePack),
            });
        }
        writeBag(items);
        syncBagCounters();
    };

    document.querySelectorAll('[data-add-wholesale-bag]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const slug = btn.getAttribute('data-bag-slug');
            const defaultQty = parseInt(btn.getAttribute('data-bag-qty') || '100', 10) || 100;
            addOrUpdateBagItem(slug, defaultQty, false);
            const original = btn.textContent;
            btn.textContent = '✓ Added to Bag';
            btn.classList.add('bg-emerald-600', 'text-white', 'border-emerald-600');
            setTimeout(() => {
                btn.textContent = original;
                btn.classList.remove('bg-emerald-600', 'text-white', 'border-emerald-600');
            }, 1400);
        });
    });

    const addFromFormBtn = document.querySelector('[data-add-wholesale-bag-from-form]');
    if (addFromFormBtn) {
        addFromFormBtn.addEventListener('click', () => {
            const slug = addFromFormBtn.getAttribute('data-bag-slug');
            const qtyEl = document.querySelector('[data-direct-qty-input]');
            const sampleEl = document.querySelector('[data-direct-sample-input]');
            const qty = qtyEl ? (parseInt(qtyEl.value || '100', 10) || 100) : 100;
            const isSample = sampleEl ? sampleEl.value === '1' : false;
            addOrUpdateBagItem(slug, qty, isSample);
            const original = addFromFormBtn.textContent;
            addFromFormBtn.textContent = '✓ Added to Wholesale Bag — Open Bag →';
            setTimeout(() => {
                addFromFormBtn.textContent = original;
            }, 2200);
        });
    }

    syncBagCounters();

    const builder = document.querySelector('[data-bag-builder]');
    if (!builder) {
        return;
    }

    let catalog = [];
    try {
        catalog = JSON.parse(builder.getAttribute('data-bag-catalog') || '[]');
    } catch (_err) {
        catalog = [];
    }
    const bySlug = new Map(catalog.map((item) => [item.slug, item]));

    const itemsContainer = builder.querySelector('[data-bag-items-container]');
    const emptyBox = builder.querySelector('[data-bag-empty]');
    const lineCountEl = builder.querySelector('[data-bag-line-count]');
    const totalQtyEl = builder.querySelector('[data-bag-total-qty]');
    const totalPkrEl = builder.querySelector('[data-bag-total-pkr]');
    const orderTypeEl = builder.querySelector('[data-bag-order-type]');
    const modeNoteEl = builder.querySelector('[data-bag-mode-note]');
    const hiddenInputsEl = builder.querySelector('[data-bag-hidden-inputs]');
    const submitBtn = builder.querySelector('[data-bag-submit-btn]');
    const paymentSelect = builder.querySelector('[data-bag-payment-select]');
    const codOption = paymentSelect ? paymentSelect.querySelector('option[value="cod"]') : null;
    const codHintEl = builder.querySelector('[data-bag-cod-hint]');
    const waLink = builder.querySelector('[data-bag-whatsapp-link]');
    const addSelect = builder.querySelector('[data-bag-add-select]');
    const addBtn = builder.querySelector('[data-bag-add-btn]');
    const clearBtn = builder.querySelector('[data-bag-clear]');
    const bagForm = builder.querySelector('[data-bag-checkout-form]');
    const waDigits = builder.getAttribute('data-whatsapp-digits') || '923000000000';

    const formatPkr = (n) => 'Rs. ' + Number(Math.round(n)).toLocaleString('en-PK');

    const renderBagBuilder = () => {
        const currentBag = readBag().filter((row) => bySlug.has(row.slug));
        writeBag(currentBag);
        syncBagCounters();

        if (lineCountEl) lineCountEl.textContent = String(currentBag.length);
        if (emptyBox) emptyBox.classList.toggle('hidden', currentBag.length > 0);
        if (!itemsContainer || !hiddenInputsEl) return;

        if (currentBag.length === 0) {
            itemsContainer.innerHTML = '';
            hiddenInputsEl.innerHTML = '';
            if (totalQtyEl) totalQtyEl.textContent = '0 pcs';
            if (totalPkrEl) totalPkrEl.textContent = 'Rs. 0';
            if (orderTypeEl) orderTypeEl.textContent = '—';
            if (modeNoteEl) modeNoteEl.textContent = '';
            if (submitBtn) submitBtn.disabled = true;
            return;
        }

        let totalUnits = 0;
        let grandTotal = 0;
        let hasWholesale = false;
        let hasRetail = false;
        let allValid = true;
        const hiddenHtml = [];
        const waLines = [];

        itemsContainer.innerHTML = currentBag
            .map((entry, idx) => {
                const cfg = bySlug.get(entry.slug);
                const quote = evaluateCableQuote(cfg, entry.qty, entry.is_sample_pack);
                if (!quote.valid) allValid = false;
                if (quote.orderType === 'wholesale') hasWholesale = true;
                if (quote.orderType === 'retail') hasRetail = true;

                totalUnits += quote.qty;
                grandTotal += quote.totalPrice;

                hiddenHtml.push(
                    `<input type="hidden" name="items[${idx}][direct_product_id]" value="${cfg.id}">` +
                    `<input type="hidden" name="items[${idx}][quantity]" value="${quote.qty}">` +
                    `<input type="hidden" name="items[${idx}][is_sample_pack]" value="${entry.is_sample_pack ? '1' : '0'}">`
                );

                waLines.push(`${cfg.sku} (${quote.qty} pcs @ ${formatPkr(quote.unitPrice)} = ${formatPkr(quote.totalPrice)})`);

                const sampleToggleHtml = cfg.allow_sample_pack
                    ? `<label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-amber-800 cursor-pointer mt-1">
                           <input type="checkbox" data-bag-sample="${escapeHtml(cfg.slug)}" ${entry.is_sample_pack ? 'checked' : ''} class="rounded border-amber-300 text-amber-600">
                           <span>Sample Pack (${cfg.sample_pack_qty} pcs)</span>
                       </label>`
                    : '';

                return `
                    <div class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                        <div class="flex items-start gap-3 min-w-0 flex-1">
                            <img src="${escapeHtml(cfg.image_url)}" alt="${escapeHtml(cfg.title)}" class="w-16 h-12 rounded-xl border border-slate-200 bg-slate-50 object-contain p-1 shrink-0">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded bg-slate-900 text-white font-mono font-bold">${escapeHtml(cfg.sku)}</span>
                                    <span class="text-[11px] text-slate-500">${escapeHtml(cfg.connector_pair)} · ${cfg.wattage}W</span>
                                </div>
                                <div class="font-bold text-slate-900 mt-1">${escapeHtml(cfg.title)}</div>
                                <div class="text-[11px] text-indigo-700 font-semibold">${escapeHtml(quote.tierLabel)} (${formatPkr(quote.unitPrice)} / pc)</div>
                                ${quote.error ? `<div class="text-[11px] text-rose-600 font-semibold mt-0.5">${escapeHtml(quote.error)}</div>` : ''}
                                ${sampleToggleHtml}
                            </div>
                        </div>

                        <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0">
                            <div>
                                <label class="block text-[10px] uppercase font-semibold text-slate-500 mb-0.5">Qty</label>
                                <input
                                    type="number"
                                    min="1"
                                    max="50000"
                                    value="${quote.qty}"
                                    data-bag-qty-input="${escapeHtml(cfg.slug)}"
                                    ${entry.is_sample_pack ? 'disabled' : ''}
                                    class="h-9 w-24 px-2.5 rounded-xl border border-slate-200 bg-slate-50 font-bold text-slate-900 tabular-nums disabled:opacity-60"
                                >
                            </div>
                            <div class="text-right min-w-[90px]">
                                <div class="text-[10px] uppercase font-semibold text-slate-500">Subtotal</div>
                                <div class="text-sm font-extrabold text-emerald-700 tabular-nums">${formatPkr(quote.totalPrice)}</div>
                            </div>
                            <button
                                type="button"
                                data-bag-remove="${escapeHtml(cfg.slug)}"
                                aria-label="Remove ${escapeHtml(cfg.sku)}"
                                class="h-9 px-2.5 rounded-xl border border-slate-200 text-slate-500 hover:text-rose-700 hover:border-rose-200 font-bold cursor-pointer"
                            >
                                ×
                            </button>
                        </div>
                    </div>
                `;
            })
            .join('');

        hiddenInputsEl.innerHTML = hiddenHtml.join('');

        const combinedType = hasWholesale ? 'Wholesale Bulk' : (hasRetail ? 'Single-Unit Retail' : 'Sample Pack');
        if (totalQtyEl) totalQtyEl.textContent = `${totalUnits.toLocaleString('en-PK')} pcs`;
        if (totalPkrEl) totalPkrEl.textContent = formatPkr(grandTotal);
        if (orderTypeEl) orderTypeEl.textContent = combinedType;
        if (modeNoteEl) {
            modeNoteEl.textContent = !allValid
                ? 'One or more SKUs do not meet minimum order quantity.'
                : (hasWholesale ? 'Includes wholesale carton pricing — Bank Transfer or 25% Advance required.' : 'All items eligible for COD, Bank Transfer, or Advance Partial.');
            modeNoteEl.className = !allValid ? 'text-xs font-semibold text-rose-400' : 'text-xs text-emerald-300';
        }

        if (codOption) codOption.disabled = hasWholesale;
        if (hasWholesale && paymentSelect && paymentSelect.value === 'cod') {
            paymentSelect.value = 'bank_transfer';
        }
        if (codHintEl) {
            codHintEl.textContent = hasWholesale
                ? 'COD is disabled whenever any SKU in the bag qualifies for Wholesale Bulk pricing.'
                : 'COD, Bank Transfer, and 25% Advance are supported for your bag.';
        }
        if (submitBtn) submitBtn.disabled = !allValid;

        if (waLink) {
            const msg = `Assalam-o-Alaikum! Combined Wholesale Bag Order (${currentBag.length} SKUs):\n` +
                waLines.join('\n') +
                `\nTotal: ${formatPkr(grandTotal)} (${totalUnits} pcs)`;
            waLink.setAttribute('href', `https://wa.me/${encodeURIComponent(waDigits)}?text=${encodeURIComponent(msg)}`);
        }

        itemsContainer.querySelectorAll('[data-bag-qty-input]').forEach((inputEl) => {
            inputEl.addEventListener('change', () => {
                const slug = inputEl.getAttribute('data-bag-qty-input');
                const nextQty = Math.max(1, parseInt(inputEl.value || '1', 10) || 1);
                addOrUpdateBagItem(slug, nextQty, false);
                renderBagBuilder();
            });
        });

        itemsContainer.querySelectorAll('[data-bag-sample]').forEach((cb) => {
            cb.addEventListener('change', () => {
                const slug = cb.getAttribute('data-bag-sample');
                const cfg = bySlug.get(slug);
                const fallbackQty = cfg ? Number(cfg.minimum_allowed_qty || 100) : 100;
                addOrUpdateBagItem(slug, fallbackQty, cb.checked);
                renderBagBuilder();
            });
        });

        itemsContainer.querySelectorAll('[data-bag-remove]').forEach((rm) => {
            rm.addEventListener('click', () => {
                const slug = rm.getAttribute('data-bag-remove');
                writeBag(readBag().filter((i) => i.slug !== slug));
                renderBagBuilder();
            });
        });
    };

    if (addBtn && addSelect) {
        addBtn.addEventListener('click', () => {
            const slug = addSelect.value;
            if (!slug || !bySlug.has(slug)) return;
            const cfg = bySlug.get(slug);
            addOrUpdateBagItem(slug, Number(cfg.minimum_allowed_qty || 100), false);
            addSelect.value = '';
            renderBagBuilder();
        });
    }

    if (clearBtn) {
        clearBtn.addEventListener('click', () => {
            writeBag([]);
            renderBagBuilder();
        });
    }

    if (bagForm) {
        let bagSubmitting = false;
        bagForm.addEventListener('submit', (event) => {
            if (bagSubmitting) {
                event.preventDefault();
                return;
            }
            bagSubmitting = true;
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Submitting Bag Order...';
            }
        });
    }

    renderBagBuilder();
}
