/**
 * Fondogh Online Menu - Standalone PWA Dashboard JavaScript
 * Emerald Teal SaaS Desktop + Mobile Shell, Pagination, Quick Price Modal & KDS
 */

(function () {
    'use strict';

    // Helper: Escape HTML to prevent DOM-based XSS
    function escapeHtml(unsafe) {
        if (unsafe === null || unsafe === undefined) return '';
        return String(unsafe)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    // Helper: format prices with thousands separators and strip decimal zeros
    function formatThousand(val) {
        if (val === null || val === undefined || val === '') return '';
        var str = String(val).split('.')[0].replace(/[^0-9]/g, '');
        if (!str) return '';
        var n = parseInt(str, 10);
        return isNaN(n) ? '' : n.toLocaleString('en-US');
    }

    // 0. Theme Manager (Works on both Login & Dashboard Screens)
    function applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        var metaTheme = document.querySelector('meta[name="theme-color"]');
        if (metaTheme) {
            metaTheme.setAttribute('content', theme === 'dark' ? '#0b1118' : '#0d9488');
        }

        var sunIcons = document.querySelectorAll('.theme-icon.sun');
        var moonIcons = document.querySelectorAll('.theme-icon.moon');
        if (theme === 'dark') {
            sunIcons.forEach(function (el) { el.style.display = 'none'; });
            moonIcons.forEach(function (el) { el.style.display = 'inline-block'; });
        } else {
            sunIcons.forEach(function (el) { el.style.display = 'inline-block'; });
            moonIcons.forEach(function (el) { el.style.display = 'none'; });
        }
    }

    function togglePortalTheme() {
        var current = document.documentElement.getAttribute('data-theme') || 'light';
        var next = (current === 'dark') ? 'light' : 'dark';
        applyTheme(next);
        try {
            localStorage.setItem('rmm_portal_theme', next);
        } catch (e) {}
        if (typeof window.rmmShowToast === 'function') {
            window.rmmShowToast('تم به حالت ' + (next === 'dark' ? 'تیره (Dark)' : 'روشن (Light)') + ' تغییر یافت.', 'info');
        }
    }

    function initTheme() {
        var themeToggleBtn = document.getElementById('rmm-theme-toggle-btn') || document.getElementById('rmm-login-theme-btn');
        var savedTheme = null;
        try {
            savedTheme = localStorage.getItem('rmm_portal_theme');
        } catch (e) {}
        if (!savedTheme) {
            savedTheme = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
        }
        applyTheme(savedTheme);

        if (themeToggleBtn) {
            themeToggleBtn.addEventListener('click', togglePortalTheme);
        }
    }

    initTheme();

    if (!window.rmmPortalConfig) return;

    var config = window.rmmPortalConfig;
    var state = {
        branchId: config.active_branch_id || 0,
        branches: config.branches || [],
        audioEnabled: !!config.enable_sound,
        lastKnownOrderIds: [],
        products: [],
        filteredProducts: [],
        categories: [],
        activeCategory: 'all',
        searchQuery: '',
        currentPage: 1,
        pageSize: 10,
        orders: [],
        activeTab: config.default_tab || 'menu',
        selectedCategoryId: null,
        pendingDeleteCatId: null,
        connectionOnline: navigator.onLine !== false
    };

    // Invalidate stale responses whenever the active branch changes.
    var branchRequestVersions = { orders: 0, products: 0, stats: 0, details: 0, categories: 0 };
    var ordersRequestsInFlight = {};

    // DOM Elements
    var clockEl = document.getElementById('rmm-live-clock');
    var branchSelect = document.getElementById('rmm-portal-branch-select');
    var audioBtn = document.getElementById('rmm-audio-toggle-btn');
    var tabContents = document.querySelectorAll('.rmm-tab-content');
    var portalNav = document.getElementById('rmm-portal-nav');
    var navCapsule = document.getElementById('rmm-nav-capsule');
    var navSlidingPill = document.getElementById('rmm-nav-sliding-pill');
    var mobileNavLayoutTimer = null;

    function updateMobileNavIndicator() {
        if (!navCapsule || !navSlidingPill) return;
        var activeTab = navCapsule.querySelector('.rmm-tab-btn.active');
        if (!activeTab) {
            navSlidingPill.style.opacity = '0';
            return;
        }

        var parentRect = navCapsule.getBoundingClientRect();
        var activeRect = activeTab.getBoundingClientRect();
        var offsetX = activeRect.left - parentRect.left;

        navSlidingPill.style.width = activeRect.width + 'px';
        navSlidingPill.style.transform = 'translateX(' + offsetX + 'px)';
        navSlidingPill.style.opacity = (portalNav && portalNav.classList.contains('is-menu-active')) ? '0' : '1';
    }

    function scheduleMobileNavIndicator() {
        if (!navCapsule || !navSlidingPill) return;
        window.requestAnimationFrame(function () {
            window.requestAnimationFrame(updateMobileNavIndicator);
        });
        if (mobileNavLayoutTimer) window.clearTimeout(mobileNavLayoutTimer);
        mobileNavLayoutTimer = window.setTimeout(updateMobileNavIndicator, 380);
    }

    function syncMobileNavActiveState(tab) {
        document.querySelectorAll('.rmm-side-btn[data-tab], .rmm-portal-nav .rmm-tab-btn[data-tab]').forEach(function (btn) {
            btn.classList.toggle('active', btn.getAttribute('data-tab') === tab);
        });
        if (portalNav) portalNav.classList.toggle('is-menu-active', tab === 'menu');
        scheduleMobileNavIndicator();
    }

    if (portalNav) {
        portalNav.addEventListener('transitionend', function (event) {
            if (event.target.closest('.rmm-nav-capsule')) scheduleMobileNavIndicator();
        });
    }
    window.addEventListener('resize', scheduleMobileNavIndicator);
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(scheduleMobileNavIndicator);
    }


    var ordersGrid = document.getElementById('rmm-orders-grid');
    var pendingBadge = document.getElementById('rmm-pending-badge');
    var mobilePendingBadge = document.getElementById('rmm-mobile-pending-badge');
    var headerPendingBadge = document.getElementById('rmm-header-pending-badge');

    var productsBody = document.getElementById('rmm-products-body');
    var searchInput = document.getElementById('rmm-menu-search-input');
    var clearSearchBtn = document.getElementById('rmm-clear-search-btn');
    var categoryChipsWrap = document.getElementById('rmm-category-chips');
    var categorySelectFilter = document.getElementById('rmm-category-select-filter');
    var pageSizeSelect = document.getElementById('rmm-page-size-select');
    var paginationButtonsEl = document.getElementById('rmm-pagination-buttons');
    var paginationInfoEl = document.getElementById('rmm-pagination-info');
    var tablePaginationEl = document.getElementById('rmm-table-pagination');

    var printFrame = document.getElementById('rmm-receipt-print-frame');
    var toggleBranchBtn = document.getElementById('rmm-toggle-branch-btn');
    var toastContainer = document.getElementById('rmm-toast-container');

    // Stats Elements
    var statTotalFoods = document.getElementById('rmm-stat-total-foods');
    var statInstockFoods = document.getElementById('rmm-stat-instock-foods');
    var statOutofstockFoods = document.getElementById('rmm-stat-outofstock-foods');
    var statTotalOrders = document.getElementById('rmm-stat-total-orders');
    var statPendingOrders = document.getElementById('rmm-stat-pending-orders');
    var statTotalSales = document.getElementById('rmm-stat-total-sales');
    var statSalesCurrency = document.getElementById('rmm-stat-sales-currency');
    var allCountBadge = document.getElementById('rmm-all-count');

    // Resolve branchId immediately
    if (!state.branchId && branchSelect && branchSelect.value) {
        state.branchId = parseInt(branchSelect.value, 10);
    }
    if (!state.branchId && state.branches && state.branches.length) {
        state.branchId = state.branches[0].id;
    }

    // 1. Toast Notification Helper
    function showToast(message, type) {
        type = type || 'success';
        if (!toastContainer) {
            toastContainer = document.createElement('div');
            toastContainer.id = 'rmm-toast-container';
            toastContainer.className = 'rmm-toast-container';
            document.body.appendChild(toastContainer);
        }

        var icons = {
            success: '✅',
            error: '❌',
            info: '✨'
        };

        var toast = document.createElement('div');
        toast.className = 'rmm-toast ' + type;
        toast.innerHTML = '<span>' + (icons[type] || '🔔') + '</span><span>' + escapeHtml(message) + '</span>';
        toastContainer.appendChild(toast);

        setTimeout(function () {
            toast.classList.add('fade-out');
            setTimeout(function () {
                if (toast.parentNode) toast.parentNode.removeChild(toast);
            }, 280);
        }, 3200);
    }
    window.rmmShowToast = showToast;

    // 2. Real-time Clock
    function updateClock() {
        if (!clockEl) return;
        var now = new Date();
        clockEl.textContent = now.toLocaleTimeString('fa-IR');
    }
    setInterval(updateClock, 1000);
    updateClock();

    // 3. Audio Chime (Web Audio API)
    var audioCtx = null;
    function playChime() {
        if (!state.audioEnabled) return;
        try {
            if (!audioCtx) {
                audioCtx = new (window.AudioContext || window.webkitAudioContext)();
            }
            if (audioCtx.state === 'suspended') {
                audioCtx.resume();
            }

            var osc1 = audioCtx.createOscillator();
            var osc2 = audioCtx.createOscillator();
            var gain = audioCtx.createGain();

            osc1.type = 'sine';
            osc1.frequency.setValueAtTime(587.33, audioCtx.currentTime);
            osc1.frequency.exponentialRampToValueAtTime(880, audioCtx.currentTime + 0.3);

            osc2.type = 'triangle';
            osc2.frequency.setValueAtTime(440, audioCtx.currentTime);

            gain.gain.setValueAtTime(0.2, audioCtx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.8);

            osc1.connect(gain);
            osc2.connect(gain);
            gain.connect(audioCtx.destination);

            osc1.start();
            osc2.start();
            osc1.stop(audioCtx.currentTime + 0.8);
            osc2.stop(audioCtx.currentTime + 0.8);
        } catch (e) {
            console.warn('Audio chime notice:', e);
        }
    }

    function toggleAudioAlert() {
        state.audioEnabled = !state.audioEnabled;
        if (audioBtn) {
            audioBtn.classList.toggle('active', state.audioEnabled);
        }
        if (state.audioEnabled) {
            playChime();
            showToast('صدای زنگ سفارش فعال شد.', 'info');
        } else {
            showToast('صدای زنگ سفارش غیرفعال شد.', 'info');
        }
    }

    if (audioBtn) {
        audioBtn.addEventListener('click', toggleAudioAlert);
    }

    // 4. Unified Tab Navigation (Desktop Sidebar + Mobile Bottom Nav + Mobile Drawer)
    function switchTab(tab) {
        if (!tab) return;
        if (tab === 'categories' && !config.can_manage_category_order) return;
        if (tab === 'food-order' && !config.can_manage_categories) return;
        var target = document.getElementById('tab-' + tab);
        if (!target) return;

        state.activeTab = tab;

        syncMobileNavActiveState(tab);

        tabContents.forEach(function (c) {
            c.classList.remove('active');
        });
        target.classList.add('active');

        if (tab === 'menu' && config.can_view_catalog) {
            fetchProducts();
        } else if (tab === 'orders') {
            fetchOrders();
        } else if (tab === 'categories' && config.can_manage_category_order) {
            renderCategoryList();
            if (config.can_manage_categories) syncDefaultCategoryInspector();
            fetchCategories();
        } else if (tab === 'food-order' && config.can_manage_categories) {
            fetchCategories().then(function (categories) {
                if (foodPriorityCategorySelect && !foodPriorityCategorySelect.value && categories && categories.length) {
                    foodPriorityCategorySelect.value = String(categories[0].id);
                }
                fetchFoodPriorityProducts();
            });
        }
    }

    document.addEventListener('click', function (e) {
        var tabTrigger = e.target.closest('.rmm-side-btn[data-tab], .rmm-portal-nav .rmm-tab-btn[data-tab], .rmm-drawer-item[data-tab], .rmm-btn-manage-cats[data-tab], #tab-food-order [data-tab]');
        if (tabTrigger) {
            e.preventDefault();
            var tab = tabTrigger.getAttribute('data-tab');
            switchTab(tab);
            closeMobileDrawer();
        }
    });

    // Mobile Drawer Handlers
    var mobileMenuBtn = document.getElementById('rmm-mobile-menu-btn');
    var mobileDrawerBackdrop = document.getElementById('rmm-mobile-drawer-backdrop');
    var closeDrawerBtn = document.getElementById('rmm-close-drawer-btn');
    var drawerThemeBtn = document.getElementById('rmm-drawer-theme-btn');
    var drawerAudioBtn = document.getElementById('rmm-drawer-audio-btn');

    function openMobileDrawer() {
        if (mobileDrawerBackdrop) mobileDrawerBackdrop.style.display = 'flex';
    }

    function closeMobileDrawer() {
        if (mobileDrawerBackdrop) mobileDrawerBackdrop.style.display = 'none';
    }

    if (mobileMenuBtn) mobileMenuBtn.addEventListener('click', openMobileDrawer);
    if (closeDrawerBtn) closeDrawerBtn.addEventListener('click', closeMobileDrawer);
    if (mobileDrawerBackdrop) {
        mobileDrawerBackdrop.addEventListener('click', function (e) {
            if (e.target === mobileDrawerBackdrop) closeMobileDrawer();
        });
    }
    if (drawerThemeBtn) {
        drawerThemeBtn.addEventListener('click', function () {
            togglePortalTheme();
            closeMobileDrawer();
        });
    }
    if (drawerAudioBtn) {
        drawerAudioBtn.addEventListener('click', function () {
            toggleAudioAlert();
            closeMobileDrawer();
        });
    }

    // 5. Branch Selection
    if (branchSelect) {
        branchSelect.addEventListener('change', function () {
            state.branchId = parseInt(this.value, 10) || 0;
            state.currentPage = 1;
            state.lastKnownOrderIds = [];
            state.orders = [];
            branchRequestVersions.orders++;
            branchRequestVersions.products++;
            branchRequestVersions.stats++;
            branchRequestVersions.details++;
            branchRequestVersions.categories++;
            state.activeCategory = 'all';
            fetchCategories();
            showToast('در حال جابجایی به شعبه جدید...', 'info');
            refreshDashboardData();
        });
    }

    // Show connection feedback only when the connection state changes.
    function setConnectionState(isOnline) {
        if (state.connectionOnline === isOnline) return;
        state.connectionOnline = isOnline;
        showToast(
            isOnline ? 'ارتباط با سرور برقرار شد.' : 'ارتباط با سرور قطع شده است؛ تلاش مجدد پس از اتصال.',
            isOnline ? 'success' : 'error'
        );
    }

    // 6. Generic REST API Client
    function apiRequest(endpoint, method, data) {
        method = method || 'GET';
        var url = config.rest_url + endpoint;
        var headers = {
            'X-WP-Nonce': config.nonce
        };

        var options = {
            method: method,
            headers: headers
        };

        if (method === 'GET' && data) {
            var params = new URLSearchParams(data).toString();
            url += '?' + params;
        } else if (data) {
            headers['Content-Type'] = 'application/json';
            options.body = JSON.stringify(data);
        }

        return fetch(url, options)
            .then(function (res) {
                setConnectionState(true);
                return res.json().catch(function (err) {
                    console.error('Invalid API response:', endpoint, err);
                    showToast('پاسخ نامعتبر از سرور دریافت شد.', 'error');
                    return null;
                });
            })
            .catch(function (err) {
                console.error('API Error:', endpoint, err);
                setConnectionState(false);
                return null;
            });
    }

    // 7. Kitchen Orders Display System (KDS)
    function fetchOrders() {
        var requestedBranchId = state.branchId;
        if (!requestedBranchId || document.hidden || navigator.onLine === false) return;
        var requestKey = String(requestedBranchId);
        if (ordersRequestsInFlight[requestKey]) return;
        ordersRequestsInFlight[requestKey] = true;
        var requestVersion = ++branchRequestVersions.orders;

        apiRequest('live-orders', 'GET', { branch_id: requestedBranchId })
            .then(function (res) {
                if (requestVersion !== branchRequestVersions.orders || requestedBranchId !== state.branchId) return;
                if (res && res.success && res.orders) {
                    state.orders = res.orders;
                    processNewOrdersNotification(res.orders);
                    renderOrders(res.orders);
                }
            })
            .finally(function () {
                delete ordersRequestsInFlight[requestKey];
                if (requestedBranchId === state.branchId && requestVersion !== branchRequestVersions.orders) {
                    fetchOrders();
                }
            });
    }

    function updateBadgeCount(el, count) {
        if (!el) return;
        if (count > 0) {
            el.textContent = count;
            el.style.display = 'inline-block';
        } else {
            el.style.display = 'none';
        }
    }

    function processNewOrdersNotification(orders) {
        var processing = orders.filter(function (o) { return o.status === 'processing'; });
        var count = processing.length;

        updateBadgeCount(pendingBadge, count);
        updateBadgeCount(mobilePendingBadge, count);
        updateBadgeCount(headerPendingBadge, count);

        var currentIds = processing.map(function (o) { return o.id; });
        var hasNew = currentIds.some(function (id) {
            return state.lastKnownOrderIds.indexOf(id) === -1;
        });

        if (hasNew && state.lastKnownOrderIds.length > 0) {
            playChime();
            showToast('🛎️ سفارش جدیدی در آشپزخانه ثبت شد!', 'success');
        }

        state.lastKnownOrderIds = currentIds;
    }

    function renderOrders(orders) {
        if (!ordersGrid) return;

        if (!orders.length) {
            ordersGrid.innerHTML = '<div class="rmm-loading-state" style="grid-column: 1/-1; text-align:center; padding:40px; color:var(--rmm-text-muted); font-size:14px;">هیچ سفارشی در این وضعیت موجود نیست.</div>';
            return;
        }

        var html = '';
        orders.forEach(function (order) {
            var typeBadge = (order.order_type === 'dine_in')
                ? '<span class="rmm-order-type-badge rmm-type-dine_in">🍽️ میز ' + escapeHtml(order.table_number || '-') + '</span>'
                : (order.order_type === 'counter_pickup')
                    ? '<span class="rmm-order-type-badge rmm-type-counter_pickup">🏪 دریافت از کانتر</span>'
                    : '<span class="rmm-order-type-badge rmm-type-delivery">🛵 بیرون‌بر</span>';

            var itemsHtml = '';
            order.items.forEach(function (it) {
                var metaHtml = '';
                if (it.meta && it.meta.length) {
                    var safeMeta = it.meta.map(function (m) { return escapeHtml(m); });
                    metaHtml = '<div class="rmm-item-mods">' + safeMeta.join(' | ') + '</div>';
                }
                itemsHtml += '<li class="rmm-card-item"><div><strong>' + escapeHtml(it.quantity) + 'x</strong> ' + escapeHtml(it.name) + metaHtml + '</div><span>' + Number(it.total).toLocaleString('fa-IR') + '</span></li>';
            });

            var nextStatusBtn = (order.status === 'processing')
                ? '<button type="button" class="rmm-btn-status-toggle" onclick="window.rmmUpdateOrderStatus(' + order.id + ', \'completed\')">✅ تحویل شد</button>'
                : '<span style="font-size:12px; color:var(--rmm-success); font-weight:700;">✔ انجام شده</span>';

            html += '<div class="rmm-order-card ' + escapeHtml(order.status) + '">' +
                '<div class="rmm-card-header">' +
                '<div><div class="rmm-order-id">سفارش #' + escapeHtml(order.id) + '</div><div style="font-size:12px; color:var(--rmm-text-muted); margin-top:2px;">' + escapeHtml(order.created_at) + ' | ' + escapeHtml(order.customer_name) + '</div></div>' +
                '<div>' + typeBadge + '</div>' +
                '</div>' +
                '<ul class="rmm-card-items">' + itemsHtml + '</ul>' +
                (order.notes ? '<div style="font-size:12px; background:var(--rmm-warning-bg); color:var(--rmm-warning); padding:6px 10px; border-radius:8px; margin-bottom:10px;">📝 ' + escapeHtml(order.notes) + '</div>' : '') +
                '<div class="rmm-card-footer">' +
                '<div style="font-weight:800; font-size:13.5px; color:var(--rmm-text);">مجموع: ' + Number(order.total).toLocaleString('fa-IR') + ' ' + escapeHtml(order.currency) + '</div>' +
                '<div style="display:flex; gap:8px;">' +
                '<button type="button" class="rmm-btn-print-receipt" onclick="window.rmmPrintReceipt(' + order.id + ')">🖨️ فیش</button>' +
                nextStatusBtn +
                '</div>' +
                '</div>' +
                '</div>';
        });

        ordersGrid.innerHTML = html;
    }

    window.rmmUpdateOrderStatus = function (orderId, newStatus) {
        apiRequest('update-order-status', 'POST', { order_id: orderId, status: newStatus })
            .then(function (res) {
                if (res && res.success) {
                    showToast('وضعیت سفارش #' + orderId + ' به‌روز شد.', 'success');
                    fetchOrders();
                    if (config.can_view_catalog) fetchStats();
                }
            });
    };

    var orderFilters = document.querySelectorAll('.rmm-order-filter');
    orderFilters.forEach(function (btn) {
        btn.addEventListener('click', function () {
            orderFilters.forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');
            var f = btn.getAttribute('data-filter');
            if (f === 'all') {
                renderOrders(state.orders);
            } else {
                renderOrders(state.orders.filter(function (o) { return o.status === f; }));
            }
        });
    });

    // 8. Thermal Receipt 80mm Print
    window.rmmPrintReceipt = function (orderId) {
        apiRequest('order-receipt', 'GET', { order_id: orderId })
            .then(function (data) {
                if (!data || !printFrame) return;

                var itemsRows = '';
                data.items.forEach(function (it) {
                    var safeMods = (it.modifiers && it.modifiers.length)
                        ? '<div class="item-mods">' + it.modifiers.map(escapeHtml).join(', ') + '</div>'
                        : '';
                    itemsRows += '<tr>' +
                        '<td>' + escapeHtml(it.name) + safeMods + '</td>' +
                        '<td style="text-align:center;">' + escapeHtml(it.qty) + '</td>' +
                        '<td style="text-align:left;">' + Number(it.total).toLocaleString('fa-IR') + '</td>' +
                        '</tr>';
                });

                var tableBanner = data.table_number ? '<div class="table-banner">میز شماره ' + escapeHtml(data.table_number) + '</div>' : '';

                var receiptHtml = '<div class="receipt-header">' +
                    '<h2 class="restaurant-title">' + escapeHtml(data.restaurant) + '</h2>' +
                    '<div class="branch-info">' + escapeHtml(data.branch_name || '') + (data.branch_phone ? ' - ' + escapeHtml(data.branch_phone) : '') + '</div>' +
                    '</div>' +
                    tableBanner +
                    '<div class="meta-line"><span>شماره فاکتور: #' + escapeHtml(data.order_id) + '</span><span>' + escapeHtml(data.date) + '</span></div>' +
                    '<div class="meta-line"><span>مشتری: ' + escapeHtml(data.customer_name) + '</span><span>' + escapeHtml(data.phone || '') + '</span></div>' +
                    '<table class="items-table">' +
                    '<thead><tr><th>غذا</th><th style="text-align:center;">تعداد</th><th style="text-align:left;">قیمت</th></tr></thead>' +
                    '<tbody>' + itemsRows + '</tbody>' +
                    '</table>' +
                    '<div class="receipt-total">' +
                    '<div class="total-row"><span>مبلغ کل:</span><span>' + Number(data.total).toLocaleString('fa-IR') + ' ' + escapeHtml(data.currency) + '</span></div>' +
                    '</div>' +
                    (data.notes ? '<div class="notes-box">یادداشت: ' + escapeHtml(data.notes) + '</div>' : '') +
                    '<div class="receipt-footer">با تشکر از انتخاب شما | بازگشت مجدد شما افتخار ماست</div>';

                var doc = printFrame.contentDocument || printFrame.contentWindow.document;
                doc.open();
                doc.write('<html><head><meta charset="UTF-8"><style>' +
                    '@page { size: 80mm auto; margin: 0; }' +
                    'body { width: 78mm; margin: 0 auto; padding: 6px; font-family: Tahoma, Arial, sans-serif; font-size: 11px; direction: rtl; }' +
                    '.receipt-header { text-align: center; border-bottom: 1px dashed #000; padding-bottom: 6px; margin-bottom: 6px; }' +
                    '.restaurant-title { font-size: 15px; font-weight: bold; margin: 0 0 2px; }' +
                    '.branch-info { font-size: 10px; }' +
                    '.table-banner { background: #000; color: #fff; font-size: 14px; font-weight: bold; padding: 4px; margin: 6px 0; text-align: center; }' +
                    '.meta-line { display: flex; justify-content: space-between; font-size: 10px; margin-bottom: 3px; }' +
                    '.items-table { width: 100%; border-collapse: collapse; margin: 6px 0; border-top: 1px dashed #000; border-bottom: 1px dashed #000; }' +
                    '.items-table th, .items-table td { padding: 3px 0; font-size: 10px; }' +
                    '.item-mods { font-size: 9px; color: #444; padding-right: 6px; }' +
                    '.total-row { display: flex; justify-content: space-between; font-size: 13px; font-weight: bold; margin-top: 4px; }' +
                    '.notes-box { border: 1px solid #000; padding: 3px; margin-top: 6px; font-size: 10px; }' +
                    '.receipt-footer { text-align: center; font-size: 9px; margin-top: 8px; border-top: 1px dashed #000; padding-top: 4px; }' +
                    '</style></head><body>' + receiptHtml + '</body></html>');
                doc.close();

                setTimeout(function () {
                    printFrame.contentWindow.focus();
                    printFrame.contentWindow.print();
                }, 300);
            });
    };

    // 9. Products & Inventory Management (with Pagination & Quick Price Edit)
    function fetchProducts() {
        if (!config.can_view_catalog) return;
        var requestedBranchId = state.branchId;
        var requestVersion = ++branchRequestVersions.products;
        apiRequest('products', 'GET', { branch_id: requestedBranchId })
            .then(function (res) {
                if (requestVersion !== branchRequestVersions.products || requestedBranchId !== state.branchId) return;
                if (res && res.success && res.products) {
                    state.products = res.products;
                    updateMenuStats();
                    renderCategoryChips();
                    filterAndRenderProducts();
                } else if (productsBody) {
                    productsBody.innerHTML = '<tr><td colspan="8" style="padding:36px; text-align:center; color:var(--rmm-text-muted);">هیچ محصولی در ووکامرس یافت نشد.</td></tr>';
                    if (tablePaginationEl) tablePaginationEl.style.display = 'none';
                }
            });
    }

    function updateMenuStats() {
        var total = state.products.length;
        var inStock = state.products.filter(function (p) { return p.is_available; }).length;
        var outOfStock = total - inStock;

        if (statTotalFoods) statTotalFoods.textContent = total.toLocaleString('fa-IR');
        if (statInstockFoods) statInstockFoods.textContent = inStock.toLocaleString('fa-IR');
        if (statOutofstockFoods) statOutofstockFoods.textContent = outOfStock.toLocaleString('fa-IR');
        if (allCountBadge) allCountBadge.textContent = total;
    }

    function renderCategoryChips() {
        if (categoryChipsWrap) {
            var html = '<button type="button" class="rmm-cat-chip ' + (state.activeCategory === 'all' ? 'active' : '') + '" data-cat="all">' +
                '<span>همه غذاها</span>' +
                '<span class="rmm-chip-count">' + state.products.length + '</span>' +
                '</button>';

            state.categories.forEach(function (cat) {
                var count = state.products.filter(function (p) {
                    return (p.category_id && p.category_id == cat.id) ||
                           (p.categories && p.categories.indexOf(cat.name) !== -1);
                }).length;

                var isActive = (state.activeCategory == cat.id) ? 'active' : '';
                html += '<button type="button" class="rmm-cat-chip ' + isActive + '" data-cat="' + escapeHtml(cat.id) + '">' +
                    '<span>' + escapeHtml(cat.name) + '</span>' +
                    '<span class="rmm-chip-count">' + escapeHtml(count) + '</span>' +
                    '</button>';
            });

            categoryChipsWrap.innerHTML = html;

            categoryChipsWrap.querySelectorAll('.rmm-cat-chip').forEach(function (chip) {
                chip.addEventListener('click', function () {
                    state.activeCategory = chip.getAttribute('data-cat');
                    state.currentPage = 1;
                    syncCategoryFilterUI();
                    filterAndRenderProducts();
                });
            });
        }

        if (categorySelectFilter) {
            var selHtml = '<option value="all">همه دسته‌بندی‌ها</option>';
            state.categories.forEach(function (cat) {
                selHtml += '<option value="' + escapeHtml(cat.id) + '">' + escapeHtml(cat.name) + '</option>';
            });
            categorySelectFilter.innerHTML = selHtml;
            categorySelectFilter.value = String(state.activeCategory);
        }
    }

    function syncCategoryFilterUI() {
        if (categoryChipsWrap) {
            categoryChipsWrap.querySelectorAll('.rmm-cat-chip').forEach(function (c) {
                c.classList.toggle('active', c.getAttribute('data-cat') == String(state.activeCategory));
            });
        }
        if (categorySelectFilter) {
            categorySelectFilter.value = String(state.activeCategory);
        }
    }

    if (categorySelectFilter) {
        categorySelectFilter.addEventListener('change', function () {
            state.activeCategory = this.value;
            state.currentPage = 1;
            syncCategoryFilterUI();
            filterAndRenderProducts();
        });
    }

    function filterAndRenderProducts() {
        var filtered = state.products.filter(function (p) {
            var matchesCategory = true;
            if (state.activeCategory !== 'all') {
                var catId = parseInt(state.activeCategory, 10);
                var catName = '';
                var foundCat = state.categories.find(function (c) { return c.id == catId; });
                if (foundCat) catName = foundCat.name;

                matchesCategory = (p.category_id == catId) || (catName && p.categories && p.categories.indexOf(catName) !== -1);
            }

            var matchesSearch = true;
            if (state.searchQuery) {
                var q = state.searchQuery.toLowerCase();
                var nameMatch = p.name && p.name.toLowerCase().indexOf(q) !== -1;
                var nameEnMatch = p.name_en && p.name_en.toLowerCase().indexOf(q) !== -1;
                var ingMatch = p.ingredients && p.ingredients.toLowerCase().indexOf(q) !== -1;
                matchesSearch = nameMatch || nameEnMatch || ingMatch;
            }

            return matchesCategory && matchesSearch;
        });

        state.filteredProducts = filtered;
        renderProducts(filtered);
    }

    function renderProducts(products) {
        if (!productsBody) return;
        if (!products.length) {
            productsBody.innerHTML = '<tr><td colspan="8" style="text-align:center; padding:42px; color:var(--rmm-text-muted); font-size:13.5px;">هیچ غذایی با این مشخصات یافت نشد.</td></tr>';
            if (tablePaginationEl) tablePaginationEl.style.display = 'none';
            return;
        }

        var pageSize = parseInt(state.pageSize, 10) || 10;
        var total = products.length;
        var totalPages = Math.max(1, Math.ceil(total / pageSize));
        if (state.currentPage > totalPages) state.currentPage = totalPages;
        if (state.currentPage < 1) state.currentPage = 1;

        var startIdx = (state.currentPage - 1) * pageSize;
        var endIdx = Math.min(startIdx + pageSize, total);
        var pageItems = products.slice(startIdx, endIdx);

        var badgeMap = {
            'chef': '⭐ سرآشپز',
            'spicy': '🌶️ تند',
            'vegan': '🌱 گیاهی',
            'popular': '🔥 پرفروش',
            'new': '✨ جدید',
            'custom': '🎨 ویژه'
        };

        var html = '';
        pageItems.forEach(function (p, i) {
            var rowNumber = startIdx + i + 1;
            var checked = p.is_available ? 'checked' : '';
            var cats = (p.categories && p.categories.length) ? p.categories.join('، ') : '-';
            var badgeLabel = (p.badge_text) ? p.badge_text : (badgeMap[p.badge] || (p.badge !== 'none' && p.badge !== 'custom' ? p.badge : ''));
            var badgeIcon = (p.badge_custom_icon) ? p.badge_custom_icon : '';
            var badgeImg = (p.badge_image) ? '<img src="' + escapeHtml(p.badge_image) + '" style="width:13px;height:13px;object-fit:contain;border-radius:3px;">' : '';
            var badgeHtml = (badgeLabel || badgeImg || (p.badge && p.badge !== 'none')) ? '<span class="rmm-card-badge-pill">' + badgeImg + (badgeIcon ? escapeHtml(badgeIcon) + ' ' : '') + escapeHtml(badgeLabel) + '</span>' : '';

            var regFormatted = formatThousand(p.regular_price || 0) || '0';
            var saleFormatted = p.sale_price ? formatThousand(p.sale_price) : '';
            var displayMobilePrice = saleFormatted ? saleFormatted : regFormatted;

            var stockPillHtml = p.is_available
                ? '<span class="rmm-stock-pill is-in">📦 موجود</span>'
                : '<span class="rmm-stock-pill is-out">✕ ناموجود</span>';

            var statusPillHtml = '<span class="rmm-status-text-pill ' + (p.is_available ? 'is-in' : 'is-out') + '" data-toggle-id="' + p.id + '">' + (p.is_available ? 'فعال' : 'غیرفعال') + '</span>';

            var actionsHtml = '';
            if (config.can_manage_menu) {
                var canEditFood = (p.can_edit !== false);
                if (canEditFood) {
                    actionsHtml +=
                        '<button type="button" class="rmm-table-btn btn-edit" title="ویرایش کامل غذا" onclick="window.rmmEditFood(' + p.id + ')">' +
                        '  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>' +
                        '</button>' +
                        '<button type="button" class="rmm-table-btn btn-delete" title="حذف" onclick="window.rmmDeleteFood(' + p.id + ')">' +
                        '  <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>' +
                        '</button>';
                }
                actionsHtml +=
                    '<button type="button" class="rmm-table-btn btn-more" title="گزینه‌های بیشتر" data-more-id="' + p.id + '">' +
                    '  <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="5" r="1.8"></circle><circle cx="12" cy="12" r="1.8"></circle><circle cx="12" cy="19" r="1.8"></circle></svg>' +
                    '</button>' +
                    '<div class="rmm-row-dropdown" id="rmm-dropdown-' + p.id + '">' +
                    '  <button type="button" class="rmm-row-dropdown-item" onclick="window.rmmOpenQuickPrice(' + p.id + ')">💰 ویرایش سریع قیمت</button>' +
                    (canEditFood ? '  <button type="button" class="rmm-row-dropdown-item" onclick="window.rmmEditFood(' + p.id + ')">✏️ ویرایش کامل غذا</button>' : '') +
                    '  <button type="button" class="rmm-row-dropdown-item" onclick="window.rmmQuickToggleStock(' + p.id + ')">🔄 تغییر وضعیت موجودی</button>' +
                    (canEditFood ? '  <button type="button" class="rmm-row-dropdown-item danger" onclick="window.rmmDeleteFood(' + p.id + ')">🗑️ انتقال به زباله‌دان</button>' : '') +
                    '</div>';
            }

            html += '<tr class="rmm-food-row-card">' +
                '<td class="rmm-cell-thumb">' +
                '  <div class="rmm-thumb-cell-inner">' +
                '    <span class="rmm-row-drag-dots" aria-hidden="true">⋮⋮</span>' +
                '    <img src="' + escapeHtml(p.image) + '" class="rmm-food-thumb" alt="" loading="lazy">' +
                '  </div>' +
                '</td>' +
                '<td class="rmm-cell-info">' +
                '  <div class="rmm-row-title-wrap">' +
                '    <div class="rmm-row-title"><span class="rmm-row-index">' + rowNumber.toLocaleString('fa-IR') + '.</span> <span>' + escapeHtml(p.name) + '</span>' + badgeHtml + '</div>' +
                (p.name_en ? '    <div class="rmm-row-title-en">' + escapeHtml(p.name_en) + '</div>' : '') +
                '  </div>' +
                '</td>' +
                '<td class="rmm-cell-cat"><span class="rmm-cat-badge">' + escapeHtml(cats) + '</span></td>' +
                '<td class="rmm-cell-reg-price">' +
                '  <button type="button" class="rmm-price-display-btn" onclick="window.rmmOpenQuickPrice(' + p.id + ')" title="کلیک برای ویرایش سریع قیمت">' +
                '    <span>' + escapeHtml(displayMobilePrice) + '</span>' +
                '    <span class="rmm-mobile-only" style="font-size:11px; font-weight:600; opacity:0.8;">تومان</span>' +
                '    <span class="rmm-price-edit-hint">✏️</span>' +
                '  </button>' +
                '</td>' +
                '<td class="rmm-cell-sale-price">' +
                (saleFormatted
                    ? '<button type="button" class="rmm-price-display-btn rmm-sale-price-val" onclick="window.rmmOpenQuickPrice(' + p.id + ')">' + escapeHtml(saleFormatted) + '</button>'
                    : '<button type="button" class="rmm-price-display-btn rmm-sale-dash" onclick="window.rmmOpenQuickPrice(' + p.id + ')">-</button>') +
                '</td>' +
                '<td class="rmm-cell-stock">' + stockPillHtml + '</td>' +
                '<td class="rmm-cell-status">' +
                '  <div class="rmm-status-cell-wrap">' +
                '    <label class="rmm-switch" title="' + (p.is_available ? 'موجود در این شعبه' : 'ناموجود') + '">' +
                '      <input type="checkbox" class="rmm-stock-toggle" data-id="' + p.id + '" ' + checked + '>' +
                '      <span class="rmm-slider"></span>' +
                '    </label>' +
                statusPillHtml +
                '  </div>' +
                '</td>' +
                '<td class="rmm-cell-actions">' +
                '  <div class="rmm-action-btn-group">' + actionsHtml + '</div>' +
                '</td>' +
                '</tr>';
        });

        productsBody.innerHTML = html;
        renderPagination(total, totalPages, startIdx + 1, endIdx);
        bindProductRowListeners();
    }

    function renderPagination(total, totalPages, fromNum, toNum) {
        if (!tablePaginationEl) return;
        tablePaginationEl.style.display = 'flex';

        if (paginationInfoEl) {
            paginationInfoEl.textContent = 'نمایش ' + fromNum.toLocaleString('fa-IR') + ' تا ' + toNum.toLocaleString('fa-IR') + ' از ' + total.toLocaleString('fa-IR') + ' غذا';
        }

        if (!paginationButtonsEl) return;
        if (totalPages <= 1) {
            paginationButtonsEl.innerHTML = '';
            return;
        }

        var btnHtml = '<button type="button" class="rmm-page-btn" data-page="' + (state.currentPage - 1) + '" ' + (state.currentPage <= 1 ? 'disabled' : '') + '>&lsaquo;</button>';

        var startP = Math.max(1, state.currentPage - 2);
        var endP = Math.min(totalPages, startP + 4);
        if (endP - startP < 4) startP = Math.max(1, endP - 4);

        for (var p = startP; p <= endP; p++) {
            btnHtml += '<button type="button" class="rmm-page-btn ' + (p === state.currentPage ? 'active' : '') + '" data-page="' + p + '">' + p.toLocaleString('fa-IR') + '</button>';
        }

        btnHtml += '<button type="button" class="rmm-page-btn" data-page="' + (state.currentPage + 1) + '" ' + (state.currentPage >= totalPages ? 'disabled' : '') + '>&rsaquo;</button>';
        paginationButtonsEl.innerHTML = btnHtml;

        paginationButtonsEl.querySelectorAll('.rmm-page-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (this.disabled) return;
                state.currentPage = parseInt(this.getAttribute('data-page'), 10) || 1;
                renderProducts(state.filteredProducts);
            });
        });
    }

    if (pageSizeSelect) {
        pageSizeSelect.addEventListener('change', function () {
            state.pageSize = parseInt(this.value, 10) || 10;
            state.currentPage = 1;
            renderProducts(state.filteredProducts);
        });
    }

    function performStockToggle(pId, newAvailable) {
        var status = newAvailable ? 'instock' : 'outofstock';
        var food = state.products.find(function (f) { return f.id == pId; });
        if (food) food.is_available = newAvailable;
        updateMenuStats();
        renderProducts(state.filteredProducts);

        apiRequest('toggle-stock', 'POST', {
            product_id: pId,
            branch_id: state.branchId,
            status: status
        }).then(function (res) {
            if (res && res.success) {
                showToast('وضعیت موجودی غذا به‌روزرسانی شد.', 'success');
            } else {
                showToast('خطا در به‌روزرسانی موجودی', 'error');
                fetchProducts();
            }
        });
    }

    window.rmmQuickToggleStock = function (pId) {
        closeAllRowDropdowns();
        var food = state.products.find(function (f) { return f.id == pId; });
        if (!food) return;
        performStockToggle(pId, !food.is_available);
    };

    function closeAllRowDropdowns() {
        document.querySelectorAll('.rmm-row-dropdown.is-open').forEach(function (dd) {
            dd.classList.remove('is-open');
        });
    }

    function bindProductRowListeners() {
        document.querySelectorAll('.rmm-stock-toggle').forEach(function (toggle) {
            toggle.addEventListener('change', function () {
                var pId = this.getAttribute('data-id');
                performStockToggle(pId, this.checked);
            });
        });

        // Mobile status pill click also toggles stock
        document.querySelectorAll('.rmm-status-text-pill[data-toggle-id]').forEach(function (pill) {
            pill.addEventListener('click', function () {
                if (window.innerWidth > 959) return;
                var pId = this.getAttribute('data-toggle-id');
                window.rmmQuickToggleStock(pId);
            });
        });

        document.querySelectorAll('.rmm-table-btn.btn-more[data-more-id]').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.stopPropagation();
                var pid = this.getAttribute('data-more-id');
                var dd = document.getElementById('rmm-dropdown-' + pid);
                var wasOpen = dd && dd.classList.contains('is-open');
                closeAllRowDropdowns();
                if (dd && !wasOpen) {
                    dd.classList.add('is-open');
                }
            });
        });
    }

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.rmm-action-btn-group')) {
            closeAllRowDropdowns();
        }
    });

    // Quick Price Modal
    var quickPriceModal = document.getElementById('rmm-quick-price-modal');
    var quickPriceForm = document.getElementById('rmm-quick-price-form');
    var closeQuickPriceBtn = document.getElementById('rmm-close-quick-price-btn');
    var cancelQuickPriceBtn = document.getElementById('rmm-cancel-quick-price-btn');

    window.rmmOpenQuickPrice = function (productId) {
        closeAllRowDropdowns();
        if (!config.can_manage_menu || !quickPriceModal) return;
        var food = state.products.find(function (p) { return p.id == productId; });
        if (!food) return;

        document.getElementById('rmm-qp-product-id').value = food.id;
        document.getElementById('rmm-quick-price-food-name').textContent = food.name;
        document.getElementById('rmm-qp-regular').value = formatThousand(food.regular_price || 0);
        document.getElementById('rmm-qp-sale').value = food.sale_price ? formatThousand(food.sale_price) : '';

        quickPriceModal.style.display = 'flex';
        setTimeout(function () {
            document.getElementById('rmm-qp-regular').focus();
        }, 50);
    };

    function closeQuickPriceModal() {
        if (quickPriceModal) quickPriceModal.style.display = 'none';
    }

    if (closeQuickPriceBtn) closeQuickPriceBtn.addEventListener('click', closeQuickPriceModal);
    if (cancelQuickPriceBtn) cancelQuickPriceBtn.addEventListener('click', closeQuickPriceModal);
    if (quickPriceModal) {
        quickPriceModal.addEventListener('click', function (e) {
            if (e.target === quickPriceModal) closeQuickPriceModal();
        });
    }

    if (quickPriceForm) {
        quickPriceForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var productId = parseInt(document.getElementById('rmm-qp-product-id').value, 10) || 0;
            var regRaw = document.getElementById('rmm-qp-regular').value.replace(/,/g, '').trim();
            var saleRaw = document.getElementById('rmm-qp-sale').value.replace(/,/g, '').trim();
            var regPrice = parseFloat(regRaw) || 0;
            var salePrice = (saleRaw && parseFloat(saleRaw) > 0 && parseFloat(saleRaw) < regPrice) ? parseFloat(saleRaw) : null;

            var saveBtn = document.getElementById('rmm-save-quick-price-btn');
            if (saveBtn) saveBtn.disabled = true;

            apiRequest('update-price', 'POST', {
                product_id: productId,
                branch_id: state.branchId,
                regular_price: regPrice,
                sale_price: salePrice
            }).then(function (res) {
                if (res && res.success) {
                    var food = state.products.find(function (p) { return p.id == productId; });
                    if (food) {
                        food.regular_price = regPrice;
                        food.sale_price = salePrice || '';
                    }
                    renderProducts(state.filteredProducts);
                    closeQuickPriceModal();
                    showToast('قیمت غذا با موفقیت برای این شعبه ثبت شد.', 'success');
                } else {
                    showToast((res && res.message) ? res.message : 'خطا در ثبت قیمت', 'error');
                }
            }).finally(function () {
                if (saveBtn) saveBtn.disabled = false;
            });
        });
    }

    // Search input handler
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            state.searchQuery = this.value.trim();
            state.currentPage = 1;
            if (clearSearchBtn) {
                clearSearchBtn.style.display = state.searchQuery ? 'block' : 'none';
            }
            filterAndRenderProducts();
        });
    }

    if (clearSearchBtn) {
        clearSearchBtn.addEventListener('click', function () {
            searchInput.value = '';
            state.searchQuery = '';
            state.currentPage = 1;
            clearSearchBtn.style.display = 'none';
            filterAndRenderProducts();
            searchInput.focus();
        });
    }

    // 10. QR Code Generator
    var genQrBtn = document.getElementById('rmm-generate-qr-btn');
    var printQrBtn = document.getElementById('rmm-print-qr-btn');
    var qrTableNum = document.getElementById('rmm-qr-table-num');
    var qrPreviewArea = document.getElementById('rmm-qr-preview-area');

    function renderQRPreview(tableNo) {
        if (!qrPreviewArea) return;
        var targetUrl = window.location.origin + '/?branch=' + state.branchId + '&table=' + tableNo;
        var qrImgUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=' + encodeURIComponent(targetUrl);

        qrPreviewArea.innerHTML = '<div style="border:2px dashed var(--rmm-primary); border-radius:16px; padding:24px; text-align:center; max-width:280px; background:var(--rmm-bg-tertiary); box-shadow:var(--rmm-glass-shadow);">' +
            '<h3 style="margin-bottom:12px; font-weight:800; color:var(--rmm-text);">میز شماره ' + tableNo + '</h3>' +
            '<img src="' + qrImgUrl + '" style="width:200px; height:200px; display:block; margin:0 auto 12px; border-radius:8px;" alt="">' +
            '<p style="font-size:12px; color:var(--rmm-text-muted);">اسکن برای سفارش آنلاین مستقیم</p>' +
            '</div>';
    }

    if (genQrBtn && qrTableNum) {
        genQrBtn.addEventListener('click', function () {
            var t = parseInt(qrTableNum.value, 10) || 1;
            renderQRPreview(t);
            showToast('QR کد میز ' + t + ' تولید شد.', 'info');
        });
    }

    if (printQrBtn && qrTableNum) {
        printQrBtn.addEventListener('click', function () {
            var t = parseInt(qrTableNum.value, 10) || 1;
            var targetUrl = window.location.origin + '/?branch=' + state.branchId + '&table=' + t;
            var qrImgUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' + encodeURIComponent(targetUrl);

            var w = window.open('', '_blank');
            if (!w) return;
            w.document.write('<html><head><title>میز ' + t + '</title><style>body { text-align:center; font-family:tahoma; padding:40px; } .card { border:2px dashed #000; padding:30px; display:inline-block; border-radius:12px; }</style></head><body>' +
                '<div class="card">' +
                '<h2>میز شماره ' + t + '</h2>' +
                '<img src="' + qrImgUrl + '" style="width:250px; height:250px; margin:15px 0;">' +
                '<h3>اسکن کنید و آنلاین سفارش دهید</h3>' +
                '</div>' +
                '</body></html>');
            w.document.close();
            setTimeout(function () { w.print(); }, 400);
        });
    }

    // 11. Fetch Stats & Branch Shift
    function fetchStats() {
        if (!config.can_view_catalog) return;
        var requestedBranchId = state.branchId;
        var requestVersion = ++branchRequestVersions.stats;
        apiRequest('stats', 'GET', { branch_id: requestedBranchId })
            .then(function (res) {
                if (requestVersion !== branchRequestVersions.stats || requestedBranchId !== state.branchId) return;
                if (!res || !res.success) return;

                if (statTotalOrders) {
                    statTotalOrders.textContent = Number(res.total_orders || 0).toLocaleString('fa-IR');
                }
                if (statPendingOrders) {
                    statPendingOrders.textContent = Number(res.pending_orders || 0).toLocaleString('fa-IR');
                }
                if (statTotalSales) {
                    var salesNum = Math.round(Number(res.total_sales || 0));
                    statTotalSales.textContent = salesNum.toLocaleString('fa-IR');
                }
                if (statSalesCurrency && res.currency) {
                    statSalesCurrency.textContent = res.currency;
                }

                if (toggleBranchBtn) {
                    if (res.branch_is_open) {
                        toggleBranchBtn.className = 'rmm-btn-status open';
                        toggleBranchBtn.textContent = '🟢 شعبه باز است (کلیک برای بستن)';
                    } else {
                        toggleBranchBtn.className = 'rmm-btn-status closed';
                        toggleBranchBtn.textContent = '🔴 شعبه بسته است (کلیک برای باز کردن)';
                    }
                }
            });
    }

    if (toggleBranchBtn) {
        toggleBranchBtn.addEventListener('click', function () {
            var isOpen = toggleBranchBtn.classList.contains('open');
            var newStatus = isOpen ? '0' : '1';

            apiRequest('toggle-branch', 'POST', {
                branch_id: state.branchId,
                is_open: newStatus
            }).then(function (res) {
                if (res && res.success) {
                    if (res.is_open) {
                        toggleBranchBtn.className = 'rmm-btn-status open';
                        toggleBranchBtn.textContent = '🟢 شعبه باز است (کلیک برای بستن)';
                        showToast('شعبه برای ثبت سفارش آنلاین باز شد.', 'success');
                    } else {
                        toggleBranchBtn.className = 'rmm-btn-status closed';
                        toggleBranchBtn.textContent = '🔴 شعبه بسته است (کلیک برای باز کردن)';
                        showToast('شعبه بسته شد (سفارش جدید غیرفعال شد).', 'info');
                    }
                }
            });
        });
    }

    // 12. Food CRUD (Add / Edit / Delete Food)
    var foodModal = document.getElementById('rmm-food-edit-modal');
    var addFoodBtn = document.getElementById('rmm-add-food-btn');
    var closeFoodModalBtn = document.getElementById('rmm-close-food-modal-btn');
    var cancelFoodBtn = document.getElementById('rmm-cancel-food-btn');
    var foodForm = document.getElementById('rmm-food-form');
    var categorySelect = document.getElementById('rmm-food-form-category');

    function fetchCategories() {
        if (!config.can_view_catalog) return Promise.resolve([]);
        var requestedBranchId = state.branchId;
        var requestVersion = ++branchRequestVersions.categories;
        return apiRequest('categories', 'GET', { branch_id: requestedBranchId }).then(function (res) {
            if (requestVersion !== branchRequestVersions.categories || requestedBranchId !== state.branchId) return [];
            if (res && res.success && res.categories) {
                state.categories = res.categories;

                if (categorySelect) {
                    var html = '<option value="0">-- بدون دسته‌بندی --</option>';
                    res.categories.forEach(function (cat) {
                        html += '<option value="' + escapeHtml(cat.id) + '">' + escapeHtml(cat.name) + '</option>';
                    });
                    categorySelect.innerHTML = html;
                }

                if (foodPriorityCategorySelect) {
                    var selectedPriorityCategory = foodPriorityCategorySelect.value;
                    var priorityOptions = '<option value="">-- انتخاب دسته‌بندی --</option>';
                    res.categories.forEach(function (cat) {
                        priorityOptions += '<option value="' + escapeHtml(cat.id) + '">' + escapeHtml(cat.name) + '</option>';
                    });
                    foodPriorityCategorySelect.innerHTML = priorityOptions;
                    if (selectedPriorityCategory && res.categories.some(function (cat) { return String(cat.id) === String(selectedPriorityCategory); })) {
                        foodPriorityCategorySelect.value = selectedPriorityCategory;
                    }
                }

                renderCategoryChips();
                if (state.activeTab === 'categories') {
                    renderCategoryList();
                    syncDefaultCategoryInspector();
                }
                return res.categories;
            }
            return [];
        });
    }

    function openFoodModal(product) {
        if (!foodModal) return;
        // Category options load asynchronously; apply the product's category only
        // after the select has been populated, otherwise the value is lost.
        fetchCategories().then(function () {
            if (categorySelect) {
                categorySelect.value = product && product.category_id
                    ? String(product.category_id)
                    : '0';
            }
        });

        var titleEl = document.getElementById('rmm-food-modal-title');
        var idEl = document.getElementById('rmm-food-form-id');
        var nameEl = document.getElementById('rmm-food-form-name');
        var descEl = document.getElementById('rmm-food-form-desc');
        var priceEl = document.getElementById('rmm-food-form-price');
        var salePriceEl = document.getElementById('rmm-food-form-sale-price');
        var caloriesEl = document.getElementById('rmm-food-form-calories');
        var prepTimeEl = document.getElementById('rmm-food-form-prep-time');
        var ingredientsEl = document.getElementById('rmm-food-form-ingredients');
        var badgeEl = document.getElementById('rmm-food-form-badge');
        var badgeTextEl = document.getElementById('rmm-food-form-badge-text');
        var badgeIconEl = document.getElementById('rmm-food-form-badge-icon');
        var badgeImageEl = document.getElementById('rmm-food-form-badge-image');
        var badgeExtraBox = document.getElementById('rmm-badge-extra-settings');
        var badgePreviewBox = document.getElementById('rmm-badge-img-preview');
        var badgeImgTag = document.getElementById('rmm-badge-img-tag');

        if (product) {
            titleEl.textContent = 'ویرایش غذا: ' + product.name;
            idEl.value = product.id;
            nameEl.value = product.name || '';
            if (descEl) descEl.value = product.description || '';
            priceEl.value = formatThousand(product.regular_price || 0);
            salePriceEl.value = formatThousand(product.sale_price || '');
            caloriesEl.value = product.calories || '';
            prepTimeEl.value = product.prep_time || '';
            ingredientsEl.value = product.ingredients || '';
            badgeEl.value = product.badge || 'none';

            if (badgeTextEl) badgeTextEl.value = product.badge_text || '';
            if (badgeIconEl) badgeIconEl.value = product.badge_custom_icon || '';
            if (badgeImageEl) badgeImageEl.value = product.badge_image || '';
            if (badgeExtraBox) badgeExtraBox.style.display = (badgeEl.value !== 'none') ? 'block' : 'none';
            if (badgeImageEl && badgeImageEl.value && badgePreviewBox && badgeImgTag) {
                badgeImgTag.src = badgeImageEl.value;
                badgePreviewBox.style.display = 'inline-flex';
            } else if (badgePreviewBox) {
                badgePreviewBox.style.display = 'none';
            }

            var prodBranches = Array.isArray(product.branches) ? product.branches.map(function (b) { return parseInt(b, 10); }) : [];
            document.querySelectorAll('.rmm-branch-checkbox').forEach(function (cb) {
                if (prodBranches.length > 0) {
                    cb.checked = prodBranches.indexOf(parseInt(cb.value, 10)) !== -1;
                } else {
                    cb.checked = true;
                }
            });

            document.querySelectorAll('.rmm-trans-name-input').forEach(function (inp) {
                var lang = inp.getAttribute('data-lang');
                var descInp = document.querySelector('.rmm-trans-desc-input[data-lang="' + lang + '"]');
                var ingInp = document.querySelector('.rmm-trans-ingredients-input[data-lang="' + lang + '"]');
                var trans = (product.translations && product.translations[lang]) ? product.translations[lang] : null;
                if (trans) {
                    inp.value = trans.name || '';
                    if (descInp) descInp.value = trans.desc || '';
                    if (ingInp) ingInp.value = trans.ingredients || '';
                } else if (lang === 'en') {
                    inp.value = product.name_en || '';
                    if (descInp) descInp.value = '';
                    if (ingInp) ingInp.value = '';
                } else {
                    inp.value = '';
                    if (descInp) descInp.value = '';
                    if (ingInp) ingInp.value = '';
                }
            });

            state.currentMainImage = (product.image_id && product.image) ? { id: product.image_id, url: product.image } : { id: 0, url: '' };
            state.currentGallery = (product.gallery && Array.isArray(product.gallery)) ? product.gallery.map(function (g) { return { id: g.id, url: g.url }; }) : [];
            renderMainImageUI();
            renderGalleryUI();
        } else {
            titleEl.textContent = 'افزودن غذای جدید به منو';
            idEl.value = 0;
            nameEl.value = '';
            if (descEl) descEl.value = '';
            priceEl.value = '';
            salePriceEl.value = '';
            caloriesEl.value = '';
            prepTimeEl.value = '';
            ingredientsEl.value = '';
            badgeEl.value = 'none';

            if (badgeTextEl) badgeTextEl.value = '';
            if (badgeIconEl) badgeIconEl.value = '';
            if (badgeImageEl) badgeImageEl.value = '';
            if (badgeExtraBox) badgeExtraBox.style.display = 'none';
            if (badgePreviewBox) badgePreviewBox.style.display = 'none';

            document.querySelectorAll('.rmm-branch-checkbox').forEach(function (cb) {
                cb.checked = true;
            });

            document.querySelectorAll('.rmm-trans-name-input, .rmm-trans-desc-input, .rmm-trans-ingredients-input').forEach(function (inp) {
                inp.value = '';
            });

            state.currentMainImage = { id: 0, url: '' };
            state.currentGallery = [];
            renderMainImageUI();
            renderGalleryUI();
        }

        foodModal.style.display = 'flex';
        nameEl.focus();
    }

    // --- Image & Gallery Upload UI Handlers --- //
    state.currentMainImage = { id: 0, url: '' };
    state.currentGallery = [];

    function renderMainImageUI() {
        var promptEl = document.getElementById('rmm-main-upload-prompt');
        var wrapEl = document.getElementById('rmm-main-preview-wrap');
        var imgEl = document.getElementById('rmm-main-image-preview');
        var idInp = document.getElementById('rmm-food-form-image-id');

        if (state.currentMainImage && state.currentMainImage.url) {
            if (imgEl) imgEl.src = state.currentMainImage.url;
            if (wrapEl) wrapEl.style.display = 'block';
            if (promptEl) promptEl.style.display = 'none';
            if (idInp) idInp.value = state.currentMainImage.id;
        } else {
            if (imgEl) imgEl.src = '';
            if (wrapEl) wrapEl.style.display = 'none';
            if (promptEl) {
                promptEl.style.display = 'flex';
                promptEl.innerHTML = '<span class="upload-icon">📷</span>' +
                    '<span class="upload-text">برای انتخاب تصویر اصلی کلیک کنید یا عکس را بکشید اینجا</span>' +
                    '<span class="upload-subtext">فرمت‌های مجاز: JPG, PNG, WEBP (حداکثر ۵ مگابایت)</span>';
            }
            if (idInp) idInp.value = 0;
        }
    }

    function renderGalleryUI() {
        var stripEl = document.getElementById('rmm-gallery-grid-strip');
        if (!stripEl) return;

        if (!state.currentGallery || !state.currentGallery.length) {
            stripEl.innerHTML = '<div class="rmm-gallery-empty-hint">عکسی در آلبوم ثبت نشده است. این تصاویر در پاپ‌آپ به عنوان اسلایدر نمایش داده می‌شوند.</div>';
            return;
        }

        var html = '';
        state.currentGallery.forEach(function (item, idx) {
            html += '<div class="rmm-gallery-thumb-card" data-idx="' + idx + '">' +
                '<img src="' + escapeHtml(item.url) + '" class="rmm-gallery-thumb-img" alt="عکس آلبوم">' +
                '<button type="button" class="rmm-gallery-del-btn" data-idx="' + idx + '" title="حذف از آلبوم">&times;</button>' +
                '<span class="rmm-gallery-badge-order">' + (idx + 1) + '</span>' +
                '</div>';
        });

        stripEl.innerHTML = html;
    }

    function uploadImageFile(file) {
        var formData = new FormData();
        formData.append('file', file);

        return fetch(config.rest_url + 'upload-image', {
            method: 'POST',
            headers: {
                'X-WP-Nonce': config.nonce
            },
            body: formData
        }).then(function (res) {
            return res.json();
        }).catch(function (err) {
            console.error('Image upload failed:', err);
            return { success: false, message: 'خطا در ارتباط با سرور' };
        });
    }

    var mainFileInput = document.getElementById('rmm-main-image-file');
    var mainDropArea = document.getElementById('rmm-main-image-drop');
    var changeMainBtn = document.getElementById('rmm-btn-change-main-img');
    var removeMainBtn = document.getElementById('rmm-btn-remove-main-img');

    if (mainDropArea) {
        mainDropArea.addEventListener('click', function (e) {
            if (e.target && (e.target.closest('#rmm-btn-remove-main-img') || e.target.closest('#rmm-btn-change-main-img'))) {
                return;
            }
            if (!state.currentMainImage || !state.currentMainImage.url) {
                if (mainFileInput) mainFileInput.click();
            }
        });

        mainDropArea.addEventListener('dragover', function (e) {
            e.preventDefault();
            mainDropArea.classList.add('drag-active');
        });

        mainDropArea.addEventListener('dragleave', function (e) {
            e.preventDefault();
            mainDropArea.classList.remove('drag-active');
        });

        mainDropArea.addEventListener('drop', function (e) {
            e.preventDefault();
            mainDropArea.classList.remove('drag-active');
            if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length) {
                handleMainFileUpload(e.dataTransfer.files[0]);
            }
        });
    }

    if (changeMainBtn) {
        changeMainBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (mainFileInput) mainFileInput.click();
        });
    }

    if (removeMainBtn) {
        removeMainBtn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            state.currentMainImage = { id: 0, url: '' };
            renderMainImageUI();
            showToast('تصویر اصلی حذف شد.', 'info');
        });
    }

    if (mainFileInput) {
        mainFileInput.addEventListener('change', function () {
            if (this.files && this.files.length) {
                handleMainFileUpload(this.files[0]);
                this.value = '';
            }
        });
    }

    function handleMainFileUpload(file) {
        var promptEl = document.getElementById('rmm-main-upload-prompt');
        if (promptEl) {
            promptEl.style.display = 'flex';
            promptEl.innerHTML = '<span class="upload-icon">⏳</span><span class="upload-text">در حال بارگذاری و ذخیره در رسانه وردپرس...</span>';
        }
        var wrapEl = document.getElementById('rmm-main-preview-wrap');
        if (wrapEl) wrapEl.style.display = 'none';

        uploadImageFile(file).then(function (res) {
            if (res && res.success && res.id) {
                state.currentMainImage = { id: res.id, url: res.url };
                renderMainImageUI();
                showToast('تصویر اصلی غذا با موفقیت بارگذاری شد.', 'success');
            } else {
                renderMainImageUI();
                showToast((res && res.message) ? res.message : 'خطا در بارگذاری تصویر', 'error');
            }
        });
    }

    var addGalleryBtn = document.getElementById('rmm-btn-add-gallery');
    var galleryFileInput = document.getElementById('rmm-gallery-image-file');

    if (addGalleryBtn && galleryFileInput) {
        addGalleryBtn.addEventListener('click', function (e) {
            e.preventDefault();
            galleryFileInput.click();
        });

        galleryFileInput.addEventListener('change', function () {
            if (!this.files || !this.files.length) return;
            var files = Array.from(this.files);
            this.value = '';

            showToast('در حال بارگذاری ' + files.length + ' تصویر در آلبوم...', 'info');

            Promise.all(files.map(uploadImageFile)).then(function (results) {
                var addedCount = 0;
                results.forEach(function (res) {
                    if (res && res.success && res.id) {
                        state.currentGallery.push({ id: res.id, url: res.url });
                        addedCount++;
                    }
                });

                renderGalleryUI();
                if (addedCount > 0) {
                    showToast(addedCount + ' تصویر جدید به آلبوم اسلایدر اضافه شد.', 'success');
                }
            });
        });
    }

    document.addEventListener('click', function (e) {
        if (e.target && e.target.classList.contains('rmm-gallery-del-btn')) {
            e.preventDefault();
            e.stopPropagation();
            var idx = parseInt(e.target.getAttribute('data-idx'), 10);
            if (!isNaN(idx) && idx >= 0 && idx < state.currentGallery.length) {
                state.currentGallery.splice(idx, 1);
                renderGalleryUI();
                showToast('عکس از آلبوم حذف شد.', 'info');
            }
        }
    });

    function closeFoodModal() {
        if (foodModal) foodModal.style.display = 'none';
    }

    if (addFoodBtn) {
        addFoodBtn.addEventListener('click', function () {
            openFoodModal(null);
        });
    }

    if (closeFoodModalBtn) closeFoodModalBtn.addEventListener('click', closeFoodModal);
    if (cancelFoodBtn) cancelFoodBtn.addEventListener('click', closeFoodModal);
    if (foodModal) {
        foodModal.addEventListener('click', function (e) {
            if (e.target === foodModal) closeFoodModal();
        });
    }

    window.rmmEditFood = function (productId) {
        closeAllRowDropdowns();
        var found = state.products.find(function (p) { return p.id == productId; });
        if (found) {
            openFoodModal(found);
        }
    };

    // Badge Customization Event Listeners
    var badgeSelectEl = document.getElementById('rmm-food-form-badge');
    var badgeExtraBox = document.getElementById('rmm-badge-extra-settings');
    var badgeUploadBtn = document.getElementById('rmm-badge-upload-btn');
    var badgeFileInput = document.getElementById('rmm-badge-file-input');
    var badgeImageEl = document.getElementById('rmm-food-form-badge-image');
    var badgePreviewBox = document.getElementById('rmm-badge-img-preview');
    var badgeImgTag = document.getElementById('rmm-badge-img-tag');
    var badgeImgRemove = document.getElementById('rmm-badge-img-remove');

    if (badgeSelectEl && badgeExtraBox) {
        badgeSelectEl.addEventListener('change', function () {
            badgeExtraBox.style.display = (this.value !== 'none') ? 'block' : 'none';
        });
    }

    if (badgeUploadBtn && badgeFileInput) {
        badgeUploadBtn.addEventListener('click', function (e) {
            e.preventDefault();
            badgeFileInput.click();
        });

        badgeFileInput.addEventListener('change', function () {
            if (!this.files || !this.files.length) return;
            var file = this.files[0];
            badgeUploadBtn.disabled = true;
            badgeUploadBtn.textContent = '⏳...';

            uploadImageFile(file).then(function (res) {
                badgeUploadBtn.disabled = false;
                badgeUploadBtn.textContent = '📷 آپلود';
                if (res && res.success && res.url) {
                    if (badgeImageEl) badgeImageEl.value = res.url;
                    if (badgeImgTag) badgeImgTag.src = res.url;
                    if (badgePreviewBox) badgePreviewBox.style.display = 'inline-flex';
                    showToast('تصویر نشان با موفقیت بارگذاری شد.', 'success');
                } else {
                    showToast((res && res.message) ? res.message : 'خطا در بارگذاری تصویر نشان', 'error');
                }
            });
        });
    }

    if (badgeImgRemove && badgeImageEl && badgePreviewBox) {
        badgeImgRemove.addEventListener('click', function (e) {
            e.preventDefault();
            badgeImageEl.value = '';
            if (badgeImgTag) badgeImgTag.src = '';
            badgePreviewBox.style.display = 'none';
        });
    }

    if (badgeImageEl) {
        badgeImageEl.addEventListener('input', function () {
            var val = this.value.trim();
            if (val && badgePreviewBox && badgeImgTag) {
                badgeImgTag.src = val;
                badgePreviewBox.style.display = 'inline-flex';
            } else if (badgePreviewBox) {
                badgePreviewBox.style.display = 'none';
            }
        });
    }

    window.rmmDeleteFood = function (productId) {
        closeAllRowDropdowns();
        if (!confirm('آیا از حذف این غذا مطمئن هستید؟ این غذا به سطل زباله منتقل می‌شود.')) return;
        apiRequest('delete-product', 'POST', { product_id: productId }).then(function (res) {
            if (res && res.success) {
                showToast(res.message, 'success');
                fetchProducts();
            } else {
                showToast((res && res.message) ? res.message : 'خطا در حذف غذا', 'error');
            }
        });
    };

    // 13. AI Auto-Translate Button in Food Modal
    var aiTranslateBtn = document.getElementById('rmm-ai-translate-btn');
    if (aiTranslateBtn) {
        aiTranslateBtn.addEventListener('click', function () {
            var nameFa = document.getElementById('rmm-food-form-name').value.trim();
            var descFa = document.getElementById('rmm-food-form-desc') ? document.getElementById('rmm-food-form-desc').value.trim() : '';
            var ingFa = document.getElementById('rmm-food-form-ingredients').value.trim();

            if (!nameFa && !descFa && !ingFa) {
                showToast('لطفاً ابتدا نام، توضیحات یا ترکیبات را به فارسی وارد کنید.', 'error');
                return;
            }

            var btnText = document.getElementById('rmm-ai-btn-text');
            var origText = btnText ? btnText.textContent : 'ترجمه خودکار هوشمند';
            if (btnText) btnText.textContent = 'در حال ترجمه با هوش مصنوعی...';
            aiTranslateBtn.disabled = true;

            var langRows = document.querySelectorAll('.rmm-lang-trans-row');
            var promises = [];

            langRows.forEach(function (row) {
                var langCode = row.getAttribute('data-lang');
                var nameInput = row.querySelector('.rmm-trans-name-input');
                var descInput = row.querySelector('.rmm-trans-desc-input');
                var ingInput = row.querySelector('.rmm-trans-ingredients-input');

                var p = apiRequest('ai-translate', 'POST', {
                    texts: { name: nameFa, desc: descFa, ingredients: ingFa },
                    target_lang: langCode
                }).then(function (res) {
                    if (res && res.success && res.translated) {
                        if (nameInput && res.translated.name && (langCode === 'fa' || res.translated.name !== nameFa)) {
                            nameInput.value = res.translated.name;
                        }
                        if (descInput && res.translated.desc && (langCode === 'fa' || res.translated.desc !== descFa)) {
                            descInput.value = res.translated.desc;
                        }
                        if (ingInput && res.translated.ingredients && (langCode === 'fa' || res.translated.ingredients !== ingFa)) {
                            ingInput.value = res.translated.ingredients;
                        }
                        return true;
                    } else if (res && !res.success) {
                        throw new Error(res.message || 'خطا در ترجمه');
                    }
                    return false;
                });

                promises.push(p);
            });

            Promise.allSettled(promises).then(function (results) {
                aiTranslateBtn.disabled = false;
                var succeeded = results.filter(function (r) { return r.status === 'fulfilled' && r.value === true; }).length;
                var failed = results.filter(function (r) { return r.status === 'rejected'; });

                if (succeeded > 0 && failed.length === 0) {
                    if (btnText) btnText.textContent = '✨ ترجمه انجام شد!';
                    showToast('ترجمه‌ها به صورت هوشمند تکمیل شدند.', 'success');
                } else if (succeeded > 0 && failed.length > 0) {
                    if (btnText) btnText.textContent = '⚠️ ترجمه ناقص';
                    showToast('برخی زبان‌ها با خطا مواجه شدند، اما باقی ترجمه شدند.', 'info');
                } else {
                    if (btnText) btnText.textContent = '❌ خطا در ترجمه';
                    var errMsg = (failed[0] && failed[0].reason && failed[0].reason.message) ? failed[0].reason.message : 'خطا در برقراری ارتباط با سرویس هوش مصنوعی.';
                    showToast(errMsg, 'error');
                }

                setTimeout(function () {
                    if (btnText) btnText.textContent = origText;
                }, 3000);
            });
        });
    }

    // 14. Save Food Form Submission
    if (foodForm) {
        foodForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var submitBtn = document.getElementById('rmm-save-food-btn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span>⏳</span> <span>در حال ذخیره...</span>';

            var branchesChecked = [];
            document.querySelectorAll('.rmm-branch-checkbox:checked').forEach(function (cb) {
                branchesChecked.push(cb.value);
            });

            var translations = {};
            document.querySelectorAll('.rmm-trans-name-input').forEach(function (inp) {
                var lang = inp.getAttribute('data-lang');
                var descInp = document.querySelector('.rmm-trans-desc-input[data-lang="' + lang + '"]');
                var ingInp = document.querySelector('.rmm-trans-ingredients-input[data-lang="' + lang + '"]');
                translations[lang] = {
                    name: inp.value.trim(),
                    desc: descInp ? descInp.value.trim() : '',
                    ingredients: ingInp ? ingInp.value.trim() : ''
                };
            });

            var payload = {
                id: parseInt(document.getElementById('rmm-food-form-id').value, 10) || 0,
                name: document.getElementById('rmm-food-form-name').value.trim(),
                description: document.getElementById('rmm-food-form-desc') ? document.getElementById('rmm-food-form-desc').value.trim() : '',
                name_en: (translations['en'] && translations['en'].name) ? translations['en'].name : '',
                image_id: (state.currentMainImage && state.currentMainImage.id) ? parseInt(state.currentMainImage.id, 10) : 0,
                gallery_ids: (state.currentGallery && Array.isArray(state.currentGallery)) ? state.currentGallery.map(function (item) { return item.id; }) : [],
                category_id: parseInt(categorySelect ? categorySelect.value : 0, 10),
                regular_price: parseFloat(document.getElementById('rmm-food-form-price').value.replace(/,/g, '').trim()) || 0,
                sale_price: document.getElementById('rmm-food-form-sale-price').value.replace(/,/g, '').trim() ? parseFloat(document.getElementById('rmm-food-form-sale-price').value.replace(/,/g, '').trim()) : null,
                calories: document.getElementById('rmm-food-form-calories').value,
                prep_time: parseInt(document.getElementById('rmm-food-form-prep-time').value, 10) || 0,
                ingredients: document.getElementById('rmm-food-form-ingredients').value,
                badge: document.getElementById('rmm-food-form-badge').value,
                badge_text: (document.getElementById('rmm-food-form-badge-text') ? document.getElementById('rmm-food-form-badge-text').value.trim() : ''),
                badge_custom_icon: (document.getElementById('rmm-food-form-badge-icon') ? document.getElementById('rmm-food-form-badge-icon').value.trim() : ''),
                badge_image: (document.getElementById('rmm-food-form-badge-image') ? document.getElementById('rmm-food-form-badge-image').value.trim() : ''),
                branches: branchesChecked,
                translations: translations
            };

            apiRequest('save-product', 'POST', payload).then(function (res) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<span>💾</span> <span>ذخیره غذا در منو</span>';
                if (res && res.success) {
                    showToast(res.message, 'success');
                    closeFoodModal();
                    fetchProducts();
                } else {
                    showToast((res && res.message) ? res.message : 'خطا در ذخیره غذا', 'error');
                }
            });
        });
    }

    // 15. Category Management & AI Translation (Tab Split-View + Mobile Bottom Sheet)
    var catEditorWrap = document.getElementById('rmm-category-editor-wrap');
    var closeCatEditModalBtn = document.getElementById('rmm-close-cat-edit-modal-btn');
    var cancelCatBtn = document.getElementById('rmm-cancel-cat-btn');
    var createNewCatBtn = document.getElementById('rmm-create-new-cat-btn');
    var saveCatOrderBtn = document.getElementById('rmm-save-cat-order-btn');
    var catListContainer = document.getElementById('rmm-category-list-container');
    var catsTotalPill = document.getElementById('rmm-cats-total-pill');
    var catForm = document.getElementById('rmm-category-form');
    var catAiTranslateBtn = document.getElementById('rmm-cat-ai-translate-btn');

    // Category-specific food ordering
    var foodPriorityCategorySelect = document.getElementById('rmm-food-priority-category');
    var foodPriorityList = document.getElementById('rmm-food-priority-list');
    var foodPriorityCount = document.getElementById('rmm-food-priority-count');
    var saveFoodPriorityBtn = document.getElementById('rmm-save-food-priority-btn');
    var foodPriorityProducts = [];

    function renderFoodPriorityProducts() {
        if (!foodPriorityList) return;
        if (foodPriorityCount) {
            foodPriorityCount.textContent = foodPriorityProducts.length.toLocaleString('fa-IR') + ' غذا';
        }
        if (!foodPriorityProducts.length) {
            foodPriorityList.innerHTML = '<div class="rmm-loading-state">در این دسته هنوز غذایی ثبت نشده است.</div>';
            if (saveFoodPriorityBtn) saveFoodPriorityBtn.disabled = true;
            return;
        }

        var html = '';
        foodPriorityProducts.forEach(function (food, index) {
            html += '<div class="rmm-food-priority-item" data-id="' + escapeHtml(food.id) + '">' +
                '<div class="rmm-food-priority-controls">' +
                    '<button type="button" class="rmm-btn-order-move rmm-food-priority-up" data-id="' + escapeHtml(food.id) + '" title="انتقال به بالا" ' + (index === 0 ? 'disabled' : '') + '>▲</button>' +
                    '<span class="rmm-food-priority-number">' + (index + 1).toLocaleString('fa-IR') + '</span>' +
                    '<button type="button" class="rmm-btn-order-move rmm-food-priority-down" data-id="' + escapeHtml(food.id) + '" title="انتقال به پایین" ' + (index === foodPriorityProducts.length - 1 ? 'disabled' : '') + '>▼</button>' +
                '</div>' +
                '<div class="rmm-food-priority-info">' +
                    '<img class="rmm-food-priority-thumb" src="' + escapeHtml(food.image || '') + '" alt="" loading="lazy">' +
                    '<span class="rmm-food-priority-name">' + escapeHtml(food.name) + '</span>' +
                '</div>' +
                '<span class="rmm-food-priority-rank">اولویت ' + (index + 1).toLocaleString('fa-IR') + '</span>' +
            '</div>';
        });
        foodPriorityList.innerHTML = html;
        if (saveFoodPriorityBtn) saveFoodPriorityBtn.disabled = false;
    }

    function fetchFoodPriorityProducts() {
        if (!foodPriorityCategorySelect || !foodPriorityList) return;
        var categoryId = parseInt(foodPriorityCategorySelect.value, 10) || 0;
        if (!categoryId) {
            foodPriorityProducts = [];
            renderFoodPriorityProducts();
            foodPriorityList.innerHTML = '<div class="rmm-loading-state">برای مشاهده غذاها، یک دسته‌بندی انتخاب کنید.</div>';
            return;
        }

        foodPriorityList.innerHTML = '<div class="rmm-loading-state">در حال بارگذاری غذاهای دسته...</div>';
        if (saveFoodPriorityBtn) saveFoodPriorityBtn.disabled = true;
        apiRequest('category-foods', 'GET', { category_id: categoryId }).then(function (res) {
            if (parseInt(foodPriorityCategorySelect.value, 10) !== categoryId) return;
            if (res && res.success && Array.isArray(res.products)) {
                foodPriorityProducts = res.products;
                renderFoodPriorityProducts();
            } else {
                foodPriorityProducts = [];
                foodPriorityList.innerHTML = '<div class="rmm-loading-state">دریافت فهرست غذاها با خطا مواجه شد.</div>';
            }
        });
    }

    function moveFoodPriorityProduct(productId, direction) {
        var index = foodPriorityProducts.findIndex(function (food) { return String(food.id) === String(productId); });
        var nextIndex = index + direction;
        if (index < 0 || nextIndex < 0 || nextIndex >= foodPriorityProducts.length) return;
        var moved = foodPriorityProducts.splice(index, 1)[0];
        foodPriorityProducts.splice(nextIndex, 0, moved);
        renderFoodPriorityProducts();
    }

    if (foodPriorityCategorySelect) {
        foodPriorityCategorySelect.addEventListener('change', fetchFoodPriorityProducts);
    }
    if (foodPriorityList) {
        foodPriorityList.addEventListener('click', function (event) {
            var up = event.target.closest('.rmm-food-priority-up[data-id]');
            var down = event.target.closest('.rmm-food-priority-down[data-id]');
            if (up) moveFoodPriorityProduct(up.getAttribute('data-id'), -1);
            if (down) moveFoodPriorityProduct(down.getAttribute('data-id'), 1);
        });
    }
    if (saveFoodPriorityBtn) {
        saveFoodPriorityBtn.addEventListener('click', function () {
            var categoryId = parseInt(foodPriorityCategorySelect ? foodPriorityCategorySelect.value : 0, 10) || 0;
            if (!categoryId || !foodPriorityProducts.length) return;
            saveFoodPriorityBtn.disabled = true;
            apiRequest('reorder-foods', 'POST', {
                category_id: categoryId,
                product_ids: foodPriorityProducts.map(function (food) { return food.id; })
            }).then(function (res) {
                if (res && res.success) {
                    showToast(res.message || 'اولویت غذاهای این دسته ذخیره شد.', 'success');
                    if (Array.isArray(res.products)) {
                        foodPriorityProducts = res.products;
                        renderFoodPriorityProducts();
                    }
                } else {
                    showToast((res && res.message) ? res.message : 'ذخیره اولویت غذاها با خطا مواجه شد.', 'error');
                    fetchFoodPriorityProducts();
                }
            }).finally(function () {
                if (saveFoodPriorityBtn) saveFoodPriorityBtn.disabled = false;
            });
        });
    }

    var catImageDropzone = document.getElementById('rmm-cat-image-dropzone');
    var catImageFileInput = document.getElementById('rmm-cat-image-file-input');
    var catDropzoneEmpty = document.getElementById('rmm-cat-dropzone-empty');
    var catDropzonePreview = document.getElementById('rmm-cat-dropzone-preview');
    var catPreviewImg = document.getElementById('rmm-cat-preview-img');
    var catRemoveImgBtn = document.getElementById('rmm-cat-remove-img-btn');
    var catThumbIdInput = document.getElementById('rmm-cat-form-thumb-id');

    function closeCategoryMobileEditor() {
        if (catEditorWrap) {
            catEditorWrap.classList.remove('is-mobile-open');
        }
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && catEditorWrap && catEditorWrap.classList.contains('is-mobile-open')) {
            closeCategoryMobileEditor();
        }
    });

    function syncDefaultCategoryInspector() {
        if (!config.can_manage_categories || !catForm) return;
        if (state.selectedCategoryId === 0) return;

        var selected = null;
        if (state.selectedCategoryId) {
            selected = state.categories.find(function (c) { return c.id == state.selectedCategoryId; }) || null;
        }
        if (!selected && state.categories.length) {
            selected = state.categories[0];
        }
        populateCategoryEditor(selected, false);
    }

    function renderCategoryList() {
        if (!catListContainer) return;
        var total = state.categories ? state.categories.length : 0;
        if (catsTotalPill) {
            catsTotalPill.textContent = total.toLocaleString('fa-IR') + ' دسته';
        }

        if (!state.categories || !state.categories.length) {
            catListContainer.innerHTML = '<div class="rmm-cat-empty-state">هنوز هیچ دسته‌بندی ایجاد نشده است. از دکمه «افزودن دسته‌بندی جدید» یا فرم کناری استفاده کنید.</div>';
            return;
        }

        var html = '';
        state.categories.forEach(function (cat, index) {
            var thumbSrc = cat.thumbnail_url || 'data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' viewBox=\'0 0 24 24\' fill=\'%23cbd5e1\'%3E%3Cpath d=\'M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5V5h14v14zm-5-7l-3 3.72L9 13l-3 4h12l-4-5z\'/%3E%3C/svg%3E';
            var isFirst = (index === 0);
            var isLast = (index === total - 1);
            var isSelected = (state.selectedCategoryId == cat.id);
            var isConfirmingDelete = (state.pendingDeleteCatId == cat.id);

            var actionsHtml = '<span class="rmm-cat-item-count">' + escapeHtml(cat.count || 0) + ' غذا</span>';
            if (config.can_manage_categories && isConfirmingDelete) {
                actionsHtml += '<span class="rmm-cat-inline-confirm">' +
                    '<span class="rmm-cat-confirm-label">حذف شود؟</span>' +
                    '<button type="button" class="rmm-btn-cat-action confirm-yes rmm-confirm-delete-cat-btn" data-id="' + escapeHtml(cat.id) + '">بله</button>' +
                    '<button type="button" class="rmm-btn-cat-action rmm-cancel-delete-cat-btn" data-id="' + escapeHtml(cat.id) + '">لغو</button>' +
                    '</span>';
            } else if (config.can_manage_categories) {
                actionsHtml += '<button type="button" class="rmm-btn-cat-action edit rmm-edit-cat-btn" data-id="' + escapeHtml(cat.id) + '">✏️ ویرایش</button>' +
                    '<button type="button" class="rmm-btn-cat-action delete rmm-delete-cat-btn" data-id="' + escapeHtml(cat.id) + '">🗑️ حذف</button>';
            }

            html += '<div class="rmm-cat-item-card' + (isSelected ? ' is-selected' : '') + '" data-id="' + escapeHtml(cat.id) + '" data-index="' + index + '">' +
                '<div class="rmm-cat-order-col">' +
                '<button type="button" class="rmm-btn-order-move rmm-btn-order-up" data-id="' + escapeHtml(cat.id) + '" title="انتقال به بالا" ' + (isFirst ? 'disabled' : '') + '>▲</button>' +
                '<span class="rmm-cat-order-num">#' + (index + 1) + '</span>' +
                '<button type="button" class="rmm-btn-order-move rmm-btn-order-down" data-id="' + escapeHtml(cat.id) + '" title="انتقال به پایین" ' + (isLast ? 'disabled' : '') + '>▼</button>' +
                '</div>' +
                '<div class="rmm-cat-item-info">' +
                '<img src="' + escapeHtml(thumbSrc) + '" class="rmm-cat-item-thumb" alt="' + escapeHtml(cat.name) + '">' +
                '<div class="rmm-cat-item-details">' +
                '<h4>' + escapeHtml(cat.name) + ' <span class="rmm-cat-priority-pill">اولویت ' + (index + 1) + '</span></h4>' +
                (cat.description ? '<p>' + escapeHtml(cat.description) + '</p>' : '') +
                '</div>' +
                '</div>' +
                '<div class="rmm-cat-item-actions">' + actionsHtml + '</div>' +
                '</div>';
        });

        catListContainer.innerHTML = html;
    }

    function saveCategoryOrder(isManualClick, customMsg) {
        if (!config.can_manage_category_order || !state.categories || !state.categories.length) return;
        var catIds = state.categories.map(function (c) { return c.id; });
        var requestedBranchId = state.branchId;

        if (saveCatOrderBtn) saveCatOrderBtn.disabled = true;

        apiRequest('reorder-categories', 'POST', {
            branch_id: requestedBranchId,
            category_ids: catIds
        }).then(function (res) {
            if (requestedBranchId !== state.branchId) return;
            if (res && res.success) {
                showToast(customMsg || res.message || 'ترتیب اولویت دسته‌بندی‌ها با موفقیت ذخیره شد.', 'success');
                if (res.categories && res.categories.length) {
                    state.categories = res.categories;
                    renderCategoryChips();
                    renderCategoryList();
                }
            } else {
                showToast((res && res.message) ? res.message : 'خطا در ذخیره‌سازی اولویت دسته‌بندی‌ها!', 'error');
            }
        }).finally(function () {
            if (saveCatOrderBtn) saveCatOrderBtn.disabled = false;
        });
    }

    if (saveCatOrderBtn) {
        saveCatOrderBtn.addEventListener('click', function () {
            saveCategoryOrder(true);
        });
    }

    function populateCategoryEditor(cat, openMobileSheet) {
        if (!config.can_manage_categories || !catForm) return;
        var idEl = document.getElementById('rmm-cat-form-id');
        var nameEl = document.getElementById('rmm-cat-form-name');
        var descEl = document.getElementById('rmm-cat-form-desc');
        var titleEl = document.getElementById('rmm-cat-edit-modal-title');
        var orderEl = document.getElementById('rmm-cat-form-order');

        if (cat) {
            state.selectedCategoryId = cat.id;
            titleEl.textContent = 'ویرایش دسته‌بندی: ' + cat.name;
            idEl.value = cat.id;
            nameEl.value = cat.name;
            descEl.value = cat.description || '';
            if (orderEl) {
                orderEl.value = cat.priority || cat.order || '';
                orderEl.dataset.initialOrder = String(orderEl.value);
            }
            catThumbIdInput.value = cat.thumbnail_id || 0;

            if (cat.thumbnail_url) {
                catPreviewImg.src = cat.thumbnail_url;
                catDropzoneEmpty.style.display = 'none';
                catDropzonePreview.style.display = 'block';
            } else {
                catPreviewImg.src = '';
                catDropzoneEmpty.style.display = 'flex';
                catDropzonePreview.style.display = 'none';
            }

            var trans = cat.translations || {};
            document.querySelectorAll('.rmm-cat-trans-name').forEach(function (inp) {
                var lang = inp.getAttribute('data-lang');
                inp.value = (trans[lang] && trans[lang].name) ? trans[lang].name : '';
            });
            document.querySelectorAll('.rmm-cat-trans-desc').forEach(function (inp) {
                var lang = inp.getAttribute('data-lang');
                inp.value = (trans[lang] && trans[lang].desc) ? trans[lang].desc : '';
            });
        } else {
            state.selectedCategoryId = 0;
            titleEl.textContent = 'تعریف دسته‌بندی جدید';
            idEl.value = 0;
            nameEl.value = '';
            descEl.value = '';
            if (orderEl) {
                orderEl.value = (state.categories ? state.categories.length + 1 : 1);
                orderEl.dataset.initialOrder = String(orderEl.value);
            }
            catThumbIdInput.value = 0;
            catPreviewImg.src = '';
            catDropzoneEmpty.style.display = 'flex';
            catDropzonePreview.style.display = 'none';

            document.querySelectorAll('.rmm-cat-trans-name, .rmm-cat-trans-desc').forEach(function (inp) {
                inp.value = '';
            });
        }

        renderCategoryList();

        if (openMobileSheet && catEditorWrap) {
            if (window.innerWidth <= 959) {
                catEditorWrap.classList.add('is-mobile-open');
            }
            if (nameEl) {
                setTimeout(function () { nameEl.focus(); }, 60);
            }
        }
    }

    if (createNewCatBtn) {
        createNewCatBtn.addEventListener('click', function () {
            populateCategoryEditor(null, true);
        });
    }
    if (closeCatEditModalBtn) closeCatEditModalBtn.addEventListener('click', closeCategoryMobileEditor);
    if (cancelCatBtn) {
        cancelCatBtn.addEventListener('click', function () {
            if (window.innerWidth <= 959) {
                closeCategoryMobileEditor();
            } else {
                populateCategoryEditor(null, false);
            }
        });
    }
    if (catEditorWrap) {
        catEditorWrap.addEventListener('click', function (e) {
            if (e.target === this) closeCategoryMobileEditor();
        });
    }

    document.addEventListener('click', function (e) {
        var upBtn = e.target.closest('.rmm-btn-order-up');
        if (upBtn) {
            var catId = parseInt(upBtn.getAttribute('data-id'), 10);
            var idx = state.categories.findIndex(function (c) { return c.id === catId; });
            if (idx > 0) {
                var item = state.categories.splice(idx, 1)[0];
                state.categories.splice(idx - 1, 0, item);
                renderCategoryList();
                renderCategoryChips();
                saveCategoryOrder(false, 'اولویت «' + item.name + '» افزایش یافت و ذخیره شد.');
            }
            return;
        }

        var downBtn = e.target.closest('.rmm-btn-order-down');
        if (downBtn) {
            var catIdDown = parseInt(downBtn.getAttribute('data-id'), 10);
            var idxDown = state.categories.findIndex(function (c) { return c.id === catIdDown; });
            if (idxDown !== -1 && idxDown < state.categories.length - 1) {
                var itemDown = state.categories.splice(idxDown, 1)[0];
                state.categories.splice(idxDown + 1, 0, itemDown);
                renderCategoryList();
                renderCategoryChips();
                saveCategoryOrder(false, 'اولویت «' + itemDown.name + '» کاهش یافت و ذخیره شد.');
            }
            return;
        }

        var editBtn = e.target.closest('.rmm-edit-cat-btn');
        if (editBtn) {
            state.pendingDeleteCatId = null;
            var editCatId = parseInt(editBtn.getAttribute('data-id'), 10);
            var found = state.categories.find(function (c) { return c.id == editCatId; });
            if (found) populateCategoryEditor(found, true);
            return;
        }

        var delBtn = e.target.closest('.rmm-delete-cat-btn');
        if (delBtn) {
            state.pendingDeleteCatId = parseInt(delBtn.getAttribute('data-id'), 10);
            renderCategoryList();
            return;
        }

        var cancelDelBtn = e.target.closest('.rmm-cancel-delete-cat-btn');
        if (cancelDelBtn) {
            state.pendingDeleteCatId = null;
            renderCategoryList();
            return;
        }

        var confirmDelBtn = e.target.closest('.rmm-confirm-delete-cat-btn');
        if (confirmDelBtn) {
            var delCatId = parseInt(confirmDelBtn.getAttribute('data-id'), 10);
            state.pendingDeleteCatId = null;
            apiRequest('delete-category', 'POST', { id: delCatId }).then(function (res) {
                if (res && res.success) {
                    if (state.selectedCategoryId == delCatId) {
                        state.selectedCategoryId = null;
                    }
                    showToast('دسته‌بندی با موفقیت حذف شد.', 'success');
                    fetchCategories();
                    fetchProducts();
                } else {
                    showToast('خطا در حذف دسته‌بندی!', 'error');
                }
            });
        }
    });

    // Category Image Dropzone handlers
    var catChangeImgBtn = document.getElementById('rmm-cat-change-img-btn');
    if (catChangeImgBtn && catImageFileInput) {
        catChangeImgBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            catImageFileInput.click();
        });
    }
    if (catImageDropzone && catImageFileInput) {
        catImageDropzone.addEventListener('click', function (e) {
            if (e.target.closest('#rmm-cat-remove-img-btn') || e.target.closest('#rmm-cat-change-img-btn')) return;
            catImageFileInput.click();
        });

        catImageDropzone.addEventListener('dragover', function (e) {
            e.preventDefault();
            catImageDropzone.classList.add('dragover');
        });

        catImageDropzone.addEventListener('dragleave', function () {
            catImageDropzone.classList.remove('dragover');
        });

        catImageDropzone.addEventListener('drop', function (e) {
            e.preventDefault();
            catImageDropzone.classList.remove('dragover');
            if (e.dataTransfer.files && e.dataTransfer.files.length) {
                uploadCategoryImage(e.dataTransfer.files[0]);
            }
        });

        catImageFileInput.addEventListener('change', function () {
            if (this.files && this.files.length) {
                var file = this.files[0];
                this.value = '';
                uploadCategoryImage(file);
            }
        });
    }

    if (catRemoveImgBtn) {
        catRemoveImgBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            catThumbIdInput.value = 0;
            catPreviewImg.src = '';
            catDropzonePreview.style.display = 'none';
            catDropzoneEmpty.style.display = 'flex';
            catImageFileInput.value = '';
        });
    }

    function uploadCategoryImage(file) {
        if (!file.type.match('image.*')) {
            showToast('لطفاً یک فایل تصویری انتخاب نمایید.', 'error');
            return;
        }

        catDropzoneEmpty.innerHTML = '<span class="dropzone-icon">⏳</span><p class="dropzone-text">در حال فشرده‌سازی و تبدیل به WebP...</p>';

        var formData = new FormData();
        formData.append('file', file);

        fetch(config.rest_url + 'upload-image', {
            method: 'POST',
            headers: { 'X-WP-Nonce': config.nonce },
            body: formData
        }).then(function (res) {
            return res.json();
        }).then(function (data) {
            if (data && data.success && data.id) {
                catThumbIdInput.value = data.id;
                catPreviewImg.src = data.url || data.full_url;
                catDropzoneEmpty.style.display = 'none';
                catDropzonePreview.style.display = 'block';
                showToast('تصویر دسته‌بندی با فرمت بهینه WebP ذخیره شد! 🚀', 'success');
            } else {
                showToast((data && data.message) ? data.message : 'خطا در آپلود تصویر!', 'error');
            }
        }).catch(function (err) {
            showToast('خطا در ارتباط با سرور: ' + (err.message || 'خطای شبکه'), 'error');
        }).finally(function () {
            catDropzoneEmpty.innerHTML = '<span class="dropzone-icon">🖼️</span><p class="dropzone-text"><strong>کلیک کنید</strong> یا تصویر دسته‌بندی را به اینجا بکشید</p><span class="dropzone-upload-btn">📷 انتخاب و آپلود تصویر دسته</span><span class="dropzone-hint">فرمت‌های JPG، PNG یا WebP - با فشرده‌سازی خودکار</span>';
        });
    }

    // AI Smart Translation for Category
    if (catAiTranslateBtn) {
        catAiTranslateBtn.addEventListener('click', function () {
            var name = document.getElementById('rmm-cat-form-name').value.trim();
            var desc = document.getElementById('rmm-cat-form-desc').value.trim();

            if (!name) {
                showToast('لطفاً ابتدا نام دسته‌بندی را وارد نمایید.', 'error');
                return;
            }

            var textPayload = { name: name };
            if (desc) textPayload.desc = desc;

            var sparkle = catAiTranslateBtn.querySelector('.ai-sparkle');
            var loader = catAiTranslateBtn.querySelector('.ai-btn-loader');
            if (sparkle) sparkle.style.display = 'none';
            if (loader) loader.style.display = 'inline-block';
            catAiTranslateBtn.disabled = true;

            var transLangs = config.trans_langs || [];
            var promises = transLangs.map(function (targetLang) {
                return apiRequest('ai-translate', 'POST', {
                    target_lang: targetLang,
                    texts: textPayload
                }).then(function (res) {
                    if (res && res.success && res.translated) {
                        var nameInput = document.querySelector('.rmm-cat-trans-name[data-lang="' + targetLang + '"]');
                        var descInput = document.querySelector('.rmm-cat-trans-desc[data-lang="' + targetLang + '"]');
                        if (nameInput && res.translated.name && (targetLang === 'fa' || res.translated.name !== textPayload.name)) {
                            nameInput.value = res.translated.name;
                        }
                        if (descInput && res.translated.desc && (targetLang === 'fa' || res.translated.desc !== textPayload.desc)) {
                            descInput.value = res.translated.desc;
                        }
                        return true;
                    } else if (res && !res.success) {
                        throw new Error(res.message || 'خطا در ترجمه دسته');
                    }
                    return false;
                });
            });

            Promise.allSettled(promises).then(function (results) {
                var succeeded = results.filter(function (r) { return r.status === 'fulfilled' && r.value === true; }).length;
                var failed = results.filter(function (r) { return r.status === 'rejected'; });

                if (succeeded > 0 && failed.length === 0) {
                    showToast('ترجمه هوشمند دسته با موفقیت انجام شد! ✨', 'success');
                } else if (succeeded > 0 && failed.length > 0) {
                    showToast('برخی از ترجمه‌های دسته با خطا مواجه شدند.', 'info');
                } else {
                    var errMsg = (failed[0] && failed[0].reason && failed[0].reason.message) ? failed[0].reason.message : 'خطا در برقراری ارتباط با سرویس هوش مصنوعی.';
                    showToast(errMsg, 'error');
                }
            }).finally(function () {
                if (sparkle) sparkle.style.display = 'inline-block';
                if (loader) loader.style.display = 'none';
                catAiTranslateBtn.disabled = false;
            });
        });
    }

    if (catForm) {
        catForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var id = parseInt(document.getElementById('rmm-cat-form-id').value, 10) || 0;
            var name = document.getElementById('rmm-cat-form-name').value.trim();
            var desc = document.getElementById('rmm-cat-form-desc').value.trim();
            var thumbId = parseInt(catThumbIdInput.value, 10) || 0;
            var orderInputEl = document.getElementById('rmm-cat-form-order');
            var catOrderVal = orderInputEl ? parseInt(orderInputEl.value, 10) : 0;
            var initialOrderVal = orderInputEl && orderInputEl.dataset.initialOrder !== undefined
                ? parseInt(orderInputEl.dataset.initialOrder, 10)
                : catOrderVal;
            var categoryOrderChanged = !isNaN(catOrderVal) && catOrderVal > 0 && catOrderVal !== initialOrderVal;

            var translations = {};
            document.querySelectorAll('.rmm-cat-trans-name').forEach(function (inp) {
                var lang = inp.getAttribute('data-lang');
                if (!translations[lang]) translations[lang] = {};
                translations[lang].name = inp.value.trim();
            });
            document.querySelectorAll('.rmm-cat-trans-desc').forEach(function (inp) {
                var lang = inp.getAttribute('data-lang');
                if (!translations[lang]) translations[lang] = {};
                translations[lang].desc = inp.value.trim();
            });

            var saveBtn = document.getElementById('rmm-save-cat-btn');
            if (saveBtn) saveBtn.disabled = true;

            apiRequest('save-category', 'POST', {
                id: id,
                name: name,
                description: desc,
                thumbnail_id: thumbId,
                translations: translations,
                branch_id: state.branchId,
                order: catOrderVal,
                order_changed: categoryOrderChanged
            }).then(function (res) {
                if (res && res.success) {
                    if (res.category && res.category.id) {
                        state.selectedCategoryId = res.category.id;
                    }
                    showToast(res.message || 'دسته‌بندی با موفقیت ذخیره شد.', 'success');
                    closeCategoryMobileEditor();
                    fetchCategories();
                    fetchProducts();
                } else {
                    showToast((res && res.message) ? res.message : 'خطا در ذخیره‌سازی دسته‌بندی!', 'error');
                }
            }).finally(function () {
                if (saveBtn) saveBtn.disabled = false;
            });
        });
    }

    // 16. Branch Management (View, Edit, Create)
    var branchModal = document.getElementById('rmm-branch-modal');
    var branchForm = document.getElementById('rmm-branch-form');
    var editCurrentBranchBtn = document.getElementById('rmm-edit-current-branch-btn');
    var createNewBranchBtn = document.getElementById('rmm-create-new-branch-btn');
    var closeBranchModalBtn = document.getElementById('rmm-close-branch-modal-btn');
    var cancelBranchBtn = document.getElementById('rmm-cancel-branch-btn');

    var currentBranchData = null;
    var branchPageSelect = document.getElementById('rmm-branch-form-page');
    var branchPageLink = document.getElementById('rmm-branch-page-link');
    var branchCopyPageLink = document.getElementById('rmm-branch-copy-page-link');
    var branchAiTranslateBtn = document.getElementById('rmm-branch-ai-translate-btn');

    function updateBranchPageLink() {
        if (!branchPageSelect || !branchPageLink || !branchCopyPageLink) return;
        var option = branchPageSelect.options[branchPageSelect.selectedIndex];
        var url = option && option.getAttribute('data-url') ? option.getAttribute('data-url') : '';
        if (url) {
            branchPageLink.href = url;
            branchPageLink.style.display = 'inline';
            branchCopyPageLink.style.display = 'inline-block';
            branchCopyPageLink.setAttribute('data-url', url);
        } else {
            branchPageLink.style.display = 'none';
            branchCopyPageLink.style.display = 'none';
            branchCopyPageLink.removeAttribute('data-url');
        }
    }

    if (branchPageSelect) {
        branchPageSelect.addEventListener('change', updateBranchPageLink);
    }

    if (branchCopyPageLink) {
        branchCopyPageLink.addEventListener('click', function () {
            var url = branchCopyPageLink.getAttribute('data-url') || '';
            if (!url) return;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(function () {
                    showToast('لینک صفحه شعبه کپی شد.', 'success');
                }).catch(function () {
                    showToast('کپی لینک انجام نشد؛ لینک را از نوار آدرس کپی کن.', 'error');
                });
            } else {
                var helper = document.createElement('textarea');
                helper.value = url;
                helper.style.position = 'fixed';
                helper.style.opacity = '0';
                document.body.appendChild(helper);
                helper.select();
                try {
                    document.execCommand('copy');
                    showToast('لینک صفحه شعبه کپی شد.', 'success');
                } catch (e) {
                    showToast('کپی لینک انجام نشد؛ لینک را دستی کپی کن.', 'error');
                }
                helper.remove();
            }
        });
    }

    function setBranchTranslations(translations) {
        translations = translations || {};
        document.querySelectorAll('.rmm-branch-translation-row').forEach(function (row) {
            var lang = row.getAttribute('data-lang');
            var values = translations[lang] || {};
            ['name', 'address', 'hours', 'branch_style', 'short_description'].forEach(function (field) {
                var input = row.querySelector('.rmm-branch-trans-' + field);
                if (input) input.value = values[field] || '';
            });
        });
    }

    function collectBranchTranslations() {
        var translations = {};
        document.querySelectorAll('.rmm-branch-translation-row').forEach(function (row) {
            var lang = row.getAttribute('data-lang');
            translations[lang] = {};
            ['name', 'address', 'hours', 'branch_style', 'short_description'].forEach(function (field) {
                var input = row.querySelector('.rmm-branch-trans-' + field);
                translations[lang][field] = input ? input.value.trim() : '';
            });
        });
        return translations;
    }

    if (branchAiTranslateBtn) {
        branchAiTranslateBtn.addEventListener('click', function () {
            var source = {
                name: document.getElementById('rmm-branch-form-name').value.trim(),
                address: document.getElementById('rmm-branch-form-address').value.trim(),
                hours: document.getElementById('rmm-branch-form-hours').value.trim(),
                branch_style: document.getElementById('rmm-branch-form-branch-style').value.trim(),
                short_description: document.getElementById('rmm-branch-form-short-description').value.trim()
            };
            if (!source.name && !source.address && !source.hours && !source.branch_style && !source.short_description) {
                showToast('ابتدا اطلاعات فارسی شعبه را وارد کن.', 'error');
                return;
            }

            branchAiTranslateBtn.disabled = true;
            var originalLabel = branchAiTranslateBtn.textContent;
            branchAiTranslateBtn.textContent = 'در حال ترجمه...';
            var rows = Array.prototype.slice.call(document.querySelectorAll('.rmm-branch-translation-row'));
            var jobs = rows.map(function (row) {
                var lang = row.getAttribute('data-lang');
                return apiRequest('branch-ai-translate', 'POST', {
                    texts: source,
                    target_lang: lang
                }).then(function (res) {
                    if (!res || !res.success || !res.translated) {
                        throw new Error((res && res.message) || 'ترجمه انجام نشد.');
                    }
                    ['name', 'address', 'hours', 'branch_style', 'short_description'].forEach(function (field) {
                        var input = row.querySelector('.rmm-branch-trans-' + field);
                        if (input && res.translated[field]) input.value = res.translated[field];
                    });
                    return true;
                });
            });

            Promise.allSettled(jobs).then(function (results) {
                var failed = results.filter(function (result) { return result.status === 'rejected'; });
                var succeeded = results.length - failed.length;
                if (failed.length === 0) {
                    showToast('ترجمه زبان‌های فعال انجام شد. برای ثبت نهایی، اطلاعات شعبه را ذخیره کن.', 'success');
                } else if (succeeded > 0) {
                    showToast('ترجمه بخشی از زبان‌ها انجام شد؛ موارد ناموفق را دستی تکمیل کن.', 'info');
                } else {
                    showToast(failed[0].reason && failed[0].reason.message ? failed[0].reason.message : 'ترجمه انجام نشد.', 'error');
                }
            }).finally(function () {
                branchAiTranslateBtn.disabled = false;
                branchAiTranslateBtn.textContent = originalLabel;
            });
        });
    }

    if (state.branches && state.branches.length) {
        var preFound = state.branches.find(function (b) { return b.id == state.branchId; }) || state.branches[0];
        if (preFound) {
            currentBranchData = preFound;
            state.branchId = preFound.id;
            updateBranchViewUI(preFound);
        }
    }

    function fetchCurrentBranchDetails() {
        if (!config.can_view_catalog) return;
        if (!state.branchId && branchSelect && branchSelect.value) {
            state.branchId = parseInt(branchSelect.value, 10) || 0;
        }
        var requestedBranchId = state.branchId;
        var requestVersion = ++branchRequestVersions.details;
        apiRequest('branches', 'GET').then(function (res) {
            if (requestVersion !== branchRequestVersions.details || requestedBranchId !== state.branchId) return;
            if (res && res.success && res.branches && res.branches.length) {
                state.branches = res.branches;
                var found = res.branches.find(function (b) { return b.id == requestedBranchId; });
                if (found) {
                    currentBranchData = found;
                    updateBranchViewUI(found);
                }
            }
        });
    }

    function updateBranchViewUI(branch) {
        var nameEl = document.getElementById('rmm-view-branch-name');
        var phoneEl = document.getElementById('rmm-view-branch-phone');
        var hoursEl = document.getElementById('rmm-view-branch-hours');
        var addressEl = document.getElementById('rmm-view-branch-address');

        if (nameEl) nameEl.textContent = branch.name || '-';
        if (phoneEl) phoneEl.textContent = branch.phone || '-';
        if (hoursEl) hoursEl.textContent = branch.hours || '-';
        if (addressEl) addressEl.textContent = branch.address || 'آدرسی ثبت نشده است.';
    }

    function openBranchModal(branch) {
        if (!branchModal) return;
        var idEl = document.getElementById('rmm-branch-form-id');
        var nameEl = document.getElementById('rmm-branch-form-name');
        var phoneEl = document.getElementById('rmm-branch-form-phone');
        var hoursEl = document.getElementById('rmm-branch-form-hours');
        var styleEl = document.getElementById('rmm-branch-form-branch-style');
        var shortDescriptionEl = document.getElementById('rmm-branch-form-short-description');
        var addrEl = document.getElementById('rmm-branch-form-address');
        var modeEl = document.getElementById('rmm-branch-form-mode');
        var openEl = document.getElementById('rmm-branch-form-open');
        var titleEl = document.getElementById('rmm-branch-modal-title');

        if (branch) {
            titleEl.textContent = 'ویرایش شعبه: ' + branch.name;
            idEl.value = branch.id;
            nameEl.value = branch.name;
            phoneEl.value = branch.phone || '';
            hoursEl.value = branch.hours || '';
            styleEl.value = branch.branch_style || '';
            shortDescriptionEl.value = branch.short_description || '';
            addrEl.value = branch.address || '';
            modeEl.value = branch.mode || 'global';
            openEl.checked = branch.is_open;
            if (branchPageSelect) branchPageSelect.value = String(branch.page_id || 0);
            setBranchTranslations(branch.translations || {});
        } else {
            titleEl.textContent = 'معرفی و ثبت شعبه جدید';
            idEl.value = 0;
            nameEl.value = '';
            phoneEl.value = '';
            hoursEl.value = '';
            styleEl.value = '';
            shortDescriptionEl.value = '';
            addrEl.value = '';
            modeEl.value = 'global';
            openEl.checked = true;
            if (branchPageSelect) branchPageSelect.value = '0';
            setBranchTranslations({});
        }

        updateBranchPageLink();
        branchModal.style.display = 'flex';
    }

    if (editCurrentBranchBtn) {
        editCurrentBranchBtn.addEventListener('click', function () {
            var branchToEdit = currentBranchData;
            if (!branchToEdit && state.branches && state.branches.length) {
                branchToEdit = state.branches.find(function (b) { return b.id == state.branchId; }) || state.branches[0];
            }
            if (!branchToEdit && config.branches && config.branches.length) {
                branchToEdit = config.branches.find(function (b) { return b.id == state.branchId; }) || config.branches[0];
            }

            if (branchToEdit) {
                currentBranchData = branchToEdit;
                openBranchModal(branchToEdit);
            } else {
                openBranchModal(null);
            }
        });
    }

    if (createNewBranchBtn) createNewBranchBtn.addEventListener('click', function () { openBranchModal(null); });
    if (closeBranchModalBtn) closeBranchModalBtn.addEventListener('click', function () { if (branchModal) branchModal.style.display = 'none'; });
    if (cancelBranchBtn) cancelBranchBtn.addEventListener('click', function () { if (branchModal) branchModal.style.display = 'none'; });
    if (branchModal) branchModal.addEventListener('click', function (e) { if (e.target === this) branchModal.style.display = 'none'; });

    if (branchForm) {
        branchForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var id = parseInt(document.getElementById('rmm-branch-form-id').value, 10) || 0;
            var name = document.getElementById('rmm-branch-form-name').value.trim();
            var phone = document.getElementById('rmm-branch-form-phone').value.trim();
            var hours = document.getElementById('rmm-branch-form-hours').value.trim();
            var branchStyle = document.getElementById('rmm-branch-form-branch-style').value.trim();
            var shortDescription = document.getElementById('rmm-branch-form-short-description').value.trim();
            var address = document.getElementById('rmm-branch-form-address').value.trim();
            var mode = document.getElementById('rmm-branch-form-mode').value;
            var isOpen = document.getElementById('rmm-branch-form-open').checked ? 1 : 0;
            var pageId = branchPageSelect ? (parseInt(branchPageSelect.value, 10) || 0) : 0;
            var translations = collectBranchTranslations();

            var saveBtn = document.getElementById('rmm-save-branch-btn');
            if (saveBtn) saveBtn.disabled = true;

            apiRequest('save-branch', 'POST', {
                id: id,
                name: name,
                phone: phone,
                hours: hours,
                branch_style: branchStyle,
                short_description: shortDescription,
                address: address,
                mode: mode,
                is_open: isOpen,
                page_id: pageId,
                translations: translations
            }).then(function (res) {
                if (res && res.success) {
                    showToast(res.message || 'اطلاعات شعبه با موفقیت ذخیره شد.', 'success');
                    branchModal.style.display = 'none';

                    if (id === 0 && res.branch && branchSelect) {
                        var opt = document.createElement('option');
                        opt.value = res.branch.id;
                        opt.textContent = res.branch.name;
                        branchSelect.appendChild(opt);
                        branchSelect.value = res.branch.id;
                        state.branchId = res.branch.id;
                    }

                    fetchCurrentBranchDetails();
                    fetchStats();
                    fetchProducts();
                } else {
                    showToast((res && res.message) ? res.message : 'خطا در ذخیره شعبه!', 'error');
                }
            }).finally(function () {
                if (saveBtn) saveBtn.disabled = false;
            });
        });
    }

    // Close modals/drawer/dropdowns on ESC
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' || e.keyCode === 27) {
            closeFoodModal();
            closeQuickPriceModal();
            closeMobileDrawer();
            closeAllRowDropdowns();
            closeCategoryMobileEditor();
            if (branchModal) branchModal.style.display = 'none';
        }
    });

    // Live formatting with thousands separators for price inputs
    document.addEventListener('input', function (e) {
        if (e.target && (e.target.classList.contains('rmm-price-input') || e.target.classList.contains('rmm-thousand-sep'))) {
            var input = e.target;
            var cursor = input.selectionStart;
            var prevLen = input.value.length;
            var raw = input.value.replace(/[^0-9]/g, '');
            if (!raw) {
                input.value = '';
                return;
            }
            var num = parseInt(raw, 10);
            var formatted = isNaN(num) ? '' : num.toLocaleString('en-US');
            input.value = formatted;
            var diff = formatted.length - prevLen;
            if (cursor !== null) {
                var newPos = Math.max(0, cursor + diff);
                input.setSelectionRange(newPos, newPos);
            }
        }
    });

    // Refresh only the data relevant to the active dashboard view.
    function refreshDashboardData() {
        if (document.hidden || navigator.onLine === false) return;
        fetchOrders();
        if (config.can_view_catalog) {
            fetchStats();
            fetchCurrentBranchDetails();
            if (state.activeTab === 'menu') fetchProducts();
        }
    }

    window.addEventListener('offline', function () { setConnectionState(false); });
    window.addEventListener('online', function () {
        setConnectionState(true);
        refreshDashboardData();
    });
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) refreshDashboardData();
    });

    syncMobileNavActiveState(state.activeTab);
    scheduleMobileNavIndicator();

    // Initial Load (Role-aware)
    fetchOrders();
    if (config.can_view_catalog) {
        fetchCategories();
        fetchStats();
        fetchCurrentBranchDetails();
        if (state.activeTab === 'menu') fetchProducts();
    }
    setInterval(refreshDashboardData, 10000);
    if (navigator.onLine === false) setConnectionState(false);

})();
