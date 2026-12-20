/**
 * public/js/app.js - Logic tổng quát và tiện ích phía Client (Pure JavaScript)
 * Lưu ý: Các module chuyên biệt (Auth, Jobs, Applications, Meetings, Reviews, Messages)
 * được xử lý độc lập tại public/js/<module>/<module>.js
 */

// ============================================================================
// 1. TOAST NOTIFICATION ALIAS (Kế thừa từ dialog.js)
// ============================================================================
const Toast = window.Toast || {
    show(message, type = 'success', duration = 3500) {
        if (window.Toast && window.Toast.show) {
            return window.Toast.show(message, type, duration);
        }
    }
};

// ============================================================================
// 2. TIỆN ÍCH DÙNG CHUNG TOÀN ỨNG DỤNG
// ============================================================================
const AppCommon = {
    init() {
        // Tự ẩn các alert tĩnh cũ (nếu có)
        document.querySelectorAll('.alert').forEach(a => {
            setTimeout(() => {
                a.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
                a.style.opacity = '0';
                a.style.transform = 'translateY(-10px)';
                setTimeout(() => a.remove(), 400);
            }, 4000);
        });

        // Xử lý Dropdown người dùng và Dropdown icon Thông báo / Tin nhắn
        const allDropdownContainers = document.querySelectorAll('.user-dropdown-container, .header-icon-container');

        allDropdownContainers.forEach(container => {
            const trigger = container.querySelector('.user-dropdown-trigger, .header-icon-btn');
            if (!trigger) return;

            trigger.addEventListener('click', (e) => {
                e.stopPropagation();
                const isOpen = container.classList.contains('is-open');
                // Đóng tất cả các dropdown khác đang mở
                allDropdownContainers.forEach(c => {
                    if (c !== container) c.classList.remove('is-open');
                });
                if (!isOpen) {
                    container.classList.add('is-open');
                } else {
                    container.classList.remove('is-open');
                }
            });
        });

        // Đóng dropdown khi click ra ngoài
        document.addEventListener('click', (e) => {
            allDropdownContainers.forEach(container => {
                if (!container.contains(e.target)) {
                    container.classList.remove('is-open');
                }
            });
        });

        // Đóng dropdown khi nhấn phím ESC
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                allDropdownContainers.forEach(container => {
                    container.classList.remove('is-open');
                });
            }
        });

        // Xử lý nút Lưu việc làm toàn cục (.btn-save-job)
        document.addEventListener('click', async (e) => {
            const saveBtn = e.target.closest('.btn-save-job');
            if (!saveBtn) return;
            e.preventDefault();
            e.stopPropagation();

            const jobId = saveBtn.dataset.jobId || saveBtn.getAttribute('data-job-id');
            if (!jobId) return;

            saveBtn.disabled = true;
            const baseUrl = (window.APP_URL || '').replace(/\/+$/, '');
            const saveUrl = baseUrl + '/seeker/toggle-save/' + jobId;

            try {
                const res = await fetch(saveUrl, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });

                if (res.status === 401) {
                    window.location.href = baseUrl + '/auth/login';
                    return;
                }

                const data = await res.json();
                saveBtn.disabled = false;

                if (data.success === false) {
                    if (window.Toast && window.Toast.show) {
                        Toast.show(data.message || 'Không thể lưu việc làm!', 'warning');
                    } else {
                        alert(data.message);
                    }
                    return;
                }

                if (data.saved) {
                    saveBtn.classList.add('btn-primary');
                    saveBtn.classList.remove('btn-outline');
                    saveBtn.title = 'Bỏ lưu việc làm';
                    const spanText = saveBtn.querySelector('span');
                    if (spanText) spanText.textContent = 'Đã lưu';
                    if (window.Toast && window.Toast.show) {
                        Toast.show(data.message || 'Đã lưu việc làm vào danh sách quan tâm!', 'success');
                    }
                } else {
                    saveBtn.classList.remove('btn-primary');
                    saveBtn.classList.add('btn-outline');
                    saveBtn.title = 'Lưu việc làm';
                    const spanText = saveBtn.querySelector('span');
                    if (spanText) spanText.textContent = 'Lưu việc làm';
                    if (window.Toast && window.Toast.show) {
                        Toast.show(data.message || 'Đã bỏ lưu việc làm!', 'info');
                    }
                }
            } catch (err) {
                saveBtn.disabled = false;
                console.error('Error saving job:', err);
            }
        });
        // Tự động khởi tạo Header cố định trên đỉnh khi cuộn trang
        this.initStickyHeaders();
        // Tự động cố định dòng tiêu đề (thead) cho toàn bộ bảng trong ứng dụng
        this.initStickyTables();
    },

    // ============================================================================
    // 3. TỰ ĐỘNG THIẾT LẬP HEADER CỐ ĐỊNH CHO TẤT CẢ CÁC TRANG (STICKY PAGE HEADER)
    // ============================================================================
    initStickyHeaders() {
        const content = document.querySelector('.embedded-content-wrapper') || document.querySelector('.main-content') || document.body;
        if (!content) return;

        // Nếu trang đã có workspace-zone-header thì đã có bố cục 2 khu chuẩn, tuyệt đối KHÔNG thêm workspace-page-sticky-header
        const existingZoneHeader = document.querySelector('.workspace-zone-header');
        if (existingZoneHeader) {
            return;
        }

        if (document.querySelector('.workspace-page-sticky-header')) return;

        // Tìm thẻ h1 đầu tiên của trang
        const h1 = content.querySelector('h1');
        if (!h1) return;

        // Bỏ qua nếu h1 nằm trong modal, dialog, card con, hero banner hoặc form đăng nhập
        if (h1.closest('.modal, .dialog-box, .hero-slide, .hero-slider-section, .hero-slide-item, .hero-section, .about-page, .auth-card, .login-box, .card, .stat-card')) {
            return;
        }

        let headerEl = null;
        let parent = h1.parentElement;

        if (parent && parent !== content && parent !== document.body) {
            const grandParent = parent.parentElement;
            if (grandParent && grandParent !== content && grandParent !== document.body && !grandParent.classList.contains('card') && !grandParent.classList.contains('container') && !grandParent.classList.contains('embedded-content-wrapper')) {
                const gpStyle = window.getComputedStyle(grandParent);
                if (gpStyle.display === 'flex' || grandParent.querySelector('button, .btn, a.btn')) {
                    headerEl = grandParent;
                } else {
                    headerEl = parent;
                }
            } else {
                headerEl = parent;
            }
        } else {
            headerEl = parent;
        }

        if (headerEl && headerEl !== content && headerEl !== document.body && !headerEl.classList.contains('card')) {
            headerEl.classList.add('workspace-page-sticky-header');

            // Đảm bảo h1 và subtitle p được bọc gọn gàng trong title-box nếu headerEl dùng flex
            if (h1.parentElement === headerEl) {
                const titleBox = document.createElement('div');
                titleBox.className = 'workspace-header-title-box';
                headerEl.insertBefore(titleBox, h1);
                titleBox.appendChild(h1);
                const subtitleP = headerEl.querySelector('p');
                if (subtitleP && subtitleP.parentElement === headerEl) {
                    titleBox.appendChild(subtitleP);
                }
            }
        }
    },

    // ============================================================================
    // 4. TỰ ĐỘNG CỐ ĐỊNH TIÊU ĐỀ BẢNG (STICKY THEAD) TRÊN TOÀN BỘ ỨNG DỤNG
    // ============================================================================
    initStickyTables() {
        const self = this;
        let rafScheduled = false;
        let isSyncing = false;
        let lastTopOffset = null;

        const computeTopOffset = () => {
            let offset = 0;
            const stickyHeader = document.querySelector('.workspace-page-sticky-header, .workspace-zone-header');
            if (stickyHeader) {
                const cs = window.getComputedStyle(stickyHeader);
                if (cs.display !== 'none' && cs.visibility !== 'hidden') {
                    const rect = stickyHeader.getBoundingClientRect();
                    const topCss = parseFloat(cs.top) || 0;
                    if (rect.height > 0) {
                        offset = Math.max(0, Math.floor(topCss + rect.height) - 1);
                    }
                }
            } else {
                const navbar = document.querySelector('header.navbar');
                if (navbar) {
                    const cs = window.getComputedStyle(navbar);
                    if ((cs.position === 'sticky' || cs.position === 'fixed') && cs.display !== 'none') {
                        const rect = navbar.getBoundingClientRect();
                        if (rect.height > 0) {
                            offset = Math.max(0, Math.floor(rect.height) - 1);
                        }
                    }
                }
            }
            if (offset !== lastTopOffset) {
                lastTopOffset = offset;
                document.documentElement.style.setProperty('--sticky-table-top', offset + 'px');
            }
        };

        const syncAllTables = () => {
            if (isSyncing) return;
            isSyncing = true;
            try {
                computeTopOffset();

                const tables = document.querySelectorAll('table');
                tables.forEach(table => {
                    if (table.hasAttribute('data-no-sticky')) return;
                    const thead = table.querySelector('thead');
                    const ths = thead ? thead.querySelectorAll('th') : null;
                    if (!ths || ths.length === 0) return;

                    if (!table.classList.contains('sticky-thead-enabled')) {
                        table.classList.add('sticky-thead-enabled');
                    }

                    // Đảm bảo nền ô tiêu đề luôn đục (không trong suốt làm lộ chữ bên dưới khi cuộn)
                    ths.forEach(th => {
                        if (!th.dataset.stickyBgChecked) {
                            const bg = window.getComputedStyle(th).backgroundColor;
                            if (!bg || bg === 'transparent' || bg === 'rgba(0, 0, 0, 0)') {
                                th.style.backgroundColor = '#f8fafc';
                            }
                            th.dataset.stickyBgChecked = '1';
                        }
                    });

                    // Bảng nằm trong modal / hộp thoại cuộn riêng -> giữ nguyên container cuộn của modal
                    if (table.closest('.modal, [id*="Modal"], .staff-modal-body, .history-modal-body, .dialog-box')) {
                        table.classList.add('sticky-thead-local');
                        return;
                    }

                    // Kiểm tra wrapper .table-responsive: nếu không tràn ngang thì dùng overflow: clip
                    // để sticky bám theo khung nhìn trang; nếu tràn ngang thì dùng scrollbox cố định chiều cao
                    const wrapper = table.closest('.table-responsive');
                    if (wrapper && wrapper.offsetParent !== null) {
                        const needsXScroll = table.scrollWidth > (wrapper.clientWidth + 2);
                        if (needsXScroll) {
                            if (wrapper.classList.contains('sticky-table-clip')) wrapper.classList.remove('sticky-table-clip');
                            if (!wrapper.classList.contains('sticky-table-scrollbox')) wrapper.classList.add('sticky-table-scrollbox');
                        } else {
                            if (wrapper.classList.contains('sticky-table-scrollbox')) wrapper.classList.remove('sticky-table-scrollbox');
                            if (!wrapper.classList.contains('sticky-table-clip')) wrapper.classList.add('sticky-table-clip');
                        }
                    }

                    // Nếu bảng nằm trong container có thanh cuộn riêng (overflow-x hoặc overflow-y là auto/scroll)
                    // thì tiêu đề sticky phải bám top: 0px của container đó, KHÔNG đẩy xuống theo --sticky-table-top của trang ngoài
                    let hasLocalScrollAncestor = false;
                    let scrollCheck = table.parentElement;
                    while (scrollCheck && scrollCheck !== document.body && scrollCheck !== document.documentElement) {
                        const scs = window.getComputedStyle(scrollCheck);
                        if (
                            scs.overflowY === 'auto' || scs.overflowY === 'scroll' ||
                            scs.overflowX === 'auto' || scs.overflowX === 'scroll'
                        ) {
                            hasLocalScrollAncestor = true;
                            break;
                        }
                        scrollCheck = scrollCheck.parentElement;
                    }
                    table.classList.toggle('sticky-thead-local', hasLocalScrollAncestor);

                    // Gỡ bẫy overflow: hidden trên các thẻ cha (như .card) bằng overflow: clip (chỉ khi không có local scroll ancestor)
                    if (!hasLocalScrollAncestor) {
                        let el = (wrapper || table).parentElement;
                        while (el && el !== document.body && el !== document.documentElement) {
                            if (el.classList.contains('embedded-content-wrapper') || el.classList.contains('master-tab-panel-root') || el.tagName === 'MAIN') {
                                break;
                            }
                            if (!el.classList.contains('sticky-table-ancestor-clip')) {
                                const cs = window.getComputedStyle(el);
                                const hasVerticalScroll = (cs.overflowY === 'auto' || cs.overflowY === 'scroll') && cs.maxHeight !== 'none';
                                if (!hasVerticalScroll && (cs.overflow === 'hidden' || cs.overflowX === 'hidden' || cs.overflowY === 'hidden')) {
                                    el.classList.add('sticky-table-ancestor-clip');
                                }
                            }
                            el = el.parentElement;
                        }
                    }
                });
            } finally {
                isSyncing = false;
            }
        };

        const scheduleSync = () => {
            if (isSyncing || rafScheduled) return;
            rafScheduled = true;
            requestAnimationFrame(() => {
                rafScheduled = false;
                syncAllTables();
            });
        };

        // Chạy ngay và cập nhật khi resize / load xong font-ảnh / đổi tab động
        syncAllTables();
        window.addEventListener('resize', scheduleSync, { passive: true });
        window.addEventListener('load', scheduleSync);

        const stickyHeader = document.querySelector('.workspace-page-sticky-header, .workspace-zone-header, header.navbar');
        if (stickyHeader && typeof ResizeObserver !== 'undefined') {
            try {
                const ro = new ResizeObserver(scheduleSync);
                ro.observe(stickyHeader);
            } catch (e) {}
        }

        if (typeof MutationObserver !== 'undefined') {
            const mo = new MutationObserver(scheduleSync);
            mo.observe(document.body, {
                childList: true,
                subtree: true,
                attributes: true,
                attributeFilter: ['hidden', 'style', 'class']
            });
        }

        self.syncStickyTables = syncAllTables;
    }
};

document.addEventListener('DOMContentLoaded', () => {
    AppCommon.init();
});
