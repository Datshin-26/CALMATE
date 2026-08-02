/**
 * CalMate - app.js
 * Shared behaviour across every page: theme toggle, sidebar, dropdowns,
 * password visibility, and reminder/notification polling.
 */
(function () {
    'use strict';

    // -------------------------------------------------------------
    // Dark / Light mode toggle
    // -------------------------------------------------------------
    const themeToggle = document.getElementById('cmThemeToggle');
    const htmlEl = document.documentElement;

    function applyThemeIcon() {
        if (!themeToggle) return;
        const isDark = htmlEl.getAttribute('data-theme') === 'dark';
        themeToggle.innerHTML = isDark ? '<i class="fa-solid fa-sun"></i>' : '<i class="fa-solid fa-moon"></i>';
    }
    applyThemeIcon();

    if (themeToggle) {
        themeToggle.addEventListener('click', function () {
            const current = htmlEl.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
            const next = current === 'dark' ? 'light' : 'dark';
            htmlEl.setAttribute('data-theme', next);
            applyThemeIcon();

            // Persist to the server so it's remembered next visit
            const form = new FormData();
            form.append('csrf_token', CM.csrfToken);
            form.append('theme', next);
            fetch(CM.apiBase.replace('api/', 'views/settings.php'), { method: 'POST', body: form }).catch(() => {});
        });
    }

    // -------------------------------------------------------------
    // Sidebar toggle (mobile)
    // -------------------------------------------------------------
    const burger = document.getElementById('cmBurger');
    const sidebar = document.getElementById('cmSidebar');
    if (burger && sidebar) {
        burger.addEventListener('click', () => sidebar.classList.toggle('open'));
        document.addEventListener('click', (e) => {
            if (sidebar.classList.contains('open') && !sidebar.contains(e.target) && e.target !== burger && !burger.contains(e.target)) {
                sidebar.classList.remove('open');
            }
        });
    }

    // -------------------------------------------------------------
    // Generic dropdown menus (notifications, profile)
    // -------------------------------------------------------------
    function setupDropdown(btnId, menuId) {
        const btn = document.getElementById(btnId);
        const menu = document.getElementById(menuId);
        if (!btn || !menu) return;
        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            document.querySelectorAll('.cm-dropdown-menu.show').forEach((m) => { if (m !== menu) m.classList.remove('show'); });
            menu.classList.toggle('show');
        });
        document.addEventListener('click', (e) => {
            if (!menu.contains(e.target) && e.target !== btn) menu.classList.remove('show');
        });
    }
    setupDropdown('cmNotifBtn', 'cmNotifMenu');
    setupDropdown('cmProfileBtn', 'cmProfileMenu');

    // -------------------------------------------------------------
    // Password show/hide toggles
    // -------------------------------------------------------------
    document.querySelectorAll('.cm-toggle-password').forEach((icon) => {
        icon.addEventListener('click', function () {
            const target = document.getElementById(this.dataset.target);
            if (!target) return;
            const show = target.type === 'password';
            target.type = show ? 'text' : 'password';
            this.classList.toggle('fa-eye');
            this.classList.toggle('fa-eye-slash');
        });
    });

    // -------------------------------------------------------------
    // Global search (calendar/dashboard both link into calendar.php)
    // -------------------------------------------------------------
    const globalSearch = document.getElementById('cmGlobalSearch');
    if (globalSearch) {
        globalSearch.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && this.value.trim() !== '') {
                const onCalendarPage = window.location.pathname.includes('calendar.php');
                if (onCalendarPage && typeof window.cmApplySearch === 'function') {
                    window.cmApplySearch(this.value.trim());
                } else {
                    const base = window.location.pathname.includes('/admin/') ? '../calendar.php' : 'calendar.php';
                    window.location.href = base + '?q=' + encodeURIComponent(this.value.trim());
                }
            }
        });
    }

    // -------------------------------------------------------------
    // Reminder / notification polling (every 60s)
    // -------------------------------------------------------------
    function renderNotifications(list, unread) {
        const badge = document.getElementById('cmNotifBadge');
        const container = document.getElementById('cmNotifList');
        if (badge) {
            if (unread > 0) { badge.style.display = 'flex'; badge.textContent = unread > 9 ? '9+' : unread; }
            else { badge.style.display = 'none'; }
        }
        if (!container) return;
        if (!list || list.length === 0) {
            container.innerHTML = '<div class="cm-empty-mini">No notifications yet.</div>';
            return;
        }
        container.innerHTML = list.map((n) => `
            <div class="cm-notif-item">
                <div>${escapeHtml(n.message)}</div>
                <small>${new Date(n.created_at).toLocaleString()}</small>
            </div>
        `).join('');
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function pollReminders() {
        if (!CM.apiBase) return;
        fetch(CM.apiBase + 'notifications.php?action=due')
            .then((r) => r.json())
            .then((data) => {
                if (data.ok && data.reminders && data.reminders.length > 0) {
                    data.reminders.forEach((r) => {
                        if (window.Swal) {
                            Swal.fire({ toast: true, position: 'top-end', icon: 'info', title: r.message, showConfirmButton: false, timer: 6000 });
                        }
                    });
                    refreshNotificationList();
                }
            })
            .catch(() => {});
    }

    function refreshNotificationList() {
        fetch(CM.apiBase + 'notifications.php?action=list')
            .then((r) => r.json())
            .then((data) => { if (data.ok) renderNotifications(data.notifications, data.unread); })
            .catch(() => {});
    }

    if (document.getElementById('cmNotifBtn')) {
        refreshNotificationList();
        pollReminders();
        setInterval(pollReminders, 60000);
        setInterval(refreshNotificationList, 60000);
    }
})();
