(() => {
    document.addEventListener('DOMContentLoaded', () => {
        initDoubleSubmitProtection();
        initMobileSidebar();
        initDismissibleAlerts();
        initPrintButtons();
        initStockOutPreview();
        initStockOpnamePreview();
    });

    function initDoubleSubmitProtection() {
        const forms = document.querySelectorAll('form[data-prevent-double-submit]');

        forms.forEach((form) => {
            let isSubmitting = false;

            form.addEventListener('submit', (event) => {
                if (isSubmitting) {
                    event.preventDefault();
                    return;
                }

                if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
                    return;
                }

                isSubmitting = true;
                const submitButtons = form.querySelectorAll('button[type="submit"], input[type="submit"]');

                submitButtons.forEach((button) => {
                    button.disabled = true;
                    button.setAttribute('aria-busy', 'true');
                    button.classList.add('opacity-75', 'cursor-not-allowed');

                    const labelEl = button.querySelector('[data-submit-label]');
                    if (labelEl) {
                        labelEl.textContent = button.dataset.loadingText || 'Menyimpan...';
                    }
                });
            });
        });
    }

    function initMobileSidebar() {
        const openBtn = document.querySelector('[data-sidebar-open]');
        const closeBtn = document.querySelector('[data-sidebar-close]');
        const drawer = document.querySelector('[data-sidebar-drawer]');
        const backdrop = document.querySelector('[data-sidebar-backdrop]');

        if (!openBtn || !drawer || !backdrop) {
            return;
        }

        const openDrawer = () => {
            drawer.classList.remove('-translate-x-full');
            backdrop.classList.remove('hidden');
            openBtn.setAttribute('aria-expanded', 'true');
            document.body.classList.add('overflow-hidden');
            closeBtn?.focus();
        };

        const closeDrawer = () => {
            drawer.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
            openBtn.setAttribute('aria-expanded', 'false');
            document.body.classList.remove('overflow-hidden');
            openBtn.focus();
        };

        openBtn.addEventListener('click', openDrawer);
        closeBtn?.addEventListener('click', closeDrawer);
        backdrop.addEventListener('click', closeDrawer);

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !drawer.classList.contains('-translate-x-full')) {
                closeDrawer();
            }
        });
    }

    function initDismissibleAlerts() {
        document.querySelectorAll('[data-dismiss-alert]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const container = btn.closest('[data-alert-box]');
                container?.remove();
            });
        });
    }

    function initPrintButtons() {
        document.querySelectorAll('[data-print-button]').forEach((btn) => {
            btn.addEventListener('click', () => {
                window.print();
            });
        });
    }

    function initStockOutPreview() {
        const select = document.querySelector('[data-stock-out-select]');
        const hint = document.querySelector('[data-stock-out-hint]');
        const qtyInput = document.querySelector('[data-stock-out-qty]');

        if (!select || !hint) {
            return;
        }

        const updateHint = () => {
            const option = select.options[select.selectedIndex];
            if (!option || !option.value) {
                hint.textContent = 'Pilih barang untuk melihat saldo tersedia saat ini.';
                hint.className = 'mt-1.5 text-xs text-slate-500';
                return;
            }

            const stock = Number.parseInt(option.dataset.stock || '0', 10);
            const unit = option.dataset.unit || '';
            const entered = qtyInput ? Number.parseInt(qtyInput.value || '0', 10) : 0;

            if (stock === 0) {
                hint.textContent = `Saldo tersedia: 0 ${unit} (Stok habis — tidak dapat dikeluarkan).`;
                hint.className = 'mt-1.5 text-xs font-medium text-red-700';
                return;
            }

            if (entered > stock) {
                hint.textContent = `Saldo tersedia: ${stock} ${unit}. Jumlah diminta (${entered} ${unit}) melebihi saldo!`;
                hint.className = 'mt-1.5 text-xs font-medium text-red-700';
                return;
            }

            hint.textContent = `Saldo tersedia saat ini: ${stock} ${unit}.`;
            hint.className = 'mt-1.5 text-xs font-medium text-teal-700';
        };

        select.addEventListener('change', updateHint);
        qtyInput?.addEventListener('input', updateHint);
        updateHint();
    }

    function initStockOpnamePreview() {
        const form = document.querySelector('[data-opname-form]');
        if (!form) {
            return;
        }

        const itemSelect = form.querySelector('[name="item_id"]');
        const dateInput = form.querySelector('[name="opname_date"]');
        const physicalInput = form.querySelector('[name="physical_stock"]');
        const systemText = form.querySelector('[data-opname-system]');
        const diffText = form.querySelector('[data-opname-diff]');
        const endpoint = form.dataset.systemStockUrl;

        if (!itemSelect || !dateInput || !physicalInput || !systemText || !diffText || !endpoint) {
            return;
        }

        let currentSystemStock = null;
        let currentUnit = '';

        const renderDiff = () => {
            if (currentSystemStock === null) {
                diffText.textContent = '—';
                diffText.className = 'text-sm font-semibold tabular-nums text-slate-600';
                return;
            }

            if (physicalInput.value === '') {
                diffText.textContent = 'Masukkan hasil hitung fisik';
                diffText.className = 'text-xs font-medium text-slate-500';
                return;
            }

            const physical = Number.parseInt(physicalInput.value, 10);
            if (Number.isNaN(physical)) {
                diffText.textContent = '—';
                return;
            }

            const diff = physical - currentSystemStock;
            if (diff === 0) {
                diffText.textContent = `0 ${currentUnit} (Cocok)`;
                diffText.className = 'text-sm font-semibold tabular-nums text-emerald-700';
            } else if (diff > 0) {
                diffText.textContent = `+${diff} ${currentUnit} (Opname Masuk)`;
                diffText.className = 'text-sm font-semibold tabular-nums text-blue-700';
            } else {
                diffText.textContent = `${diff} ${currentUnit} (Opname Keluar)`;
                diffText.className = 'text-sm font-semibold tabular-nums text-amber-700';
            }
        };

        const fetchSystemStock = async () => {
            const itemId = itemSelect.value;
            const dateVal = dateInput.value;

            if (!itemId || !dateVal) {
                currentSystemStock = null;
                currentUnit = '';
                systemText.textContent = 'Pilih barang dan tanggal';
                renderDiff();
                return;
            }

            systemText.textContent = 'Menghitung...';

            try {
                const url = `${endpoint}?item_id=${encodeURIComponent(itemId)}&date=${encodeURIComponent(dateVal)}`;
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                });

                if (!response.ok) {
                    throw new Error('Request failed');
                }

                const data = await response.json();
                currentSystemStock = Number.parseInt(data.system_stock, 10);
                currentUnit = data.unit || '';
                systemText.textContent = `${currentSystemStock} ${currentUnit}`;
                renderDiff();
            } catch {
                currentSystemStock = null;
                systemText.textContent = 'Gagal memuat saldo sistem';
                renderDiff();
            }
        };

        itemSelect.addEventListener('change', fetchSystemStock);
        dateInput.addEventListener('change', fetchSystemStock);
        physicalInput.addEventListener('input', renderDiff);

        if (itemSelect.value && dateInput.value) {
            fetchSystemStock();
        }
    }
})();
