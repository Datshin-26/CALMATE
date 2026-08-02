/**
 * CalMate - dashboard.js
 * Mini calendar widget, quick-add event form, and periodic stat refresh.
 */
(function () {
    'use strict';

    // -------------------------------------------------------------
    // Mini calendar (read-only, links through to the full calendar)
    // -------------------------------------------------------------
    const miniEl = document.getElementById('cmMiniCalendar');
    if (miniEl && typeof FullCalendar !== 'undefined') {
        const mini = new FullCalendar.Calendar(miniEl, {
            initialView: 'dayGridMonth',
            headerToolbar: { left: 'prev', center: 'title', right: 'next' },
            height: 340,
            dayMaxEvents: 1,
            events: function (info, success, failure) {
                const params = new URLSearchParams({
                    action: 'list',
                    start: info.startStr.slice(0, 10),
                    end: info.endStr.slice(0, 10),
                });
                fetch(CM.apiBase + 'events.php?' + params.toString())
                    .then((r) => r.json())
                    .then((data) => success(Array.isArray(data) ? data : []))
                    .catch(() => failure());
            },
            dateClick: function (info) {
                window.location.href = 'calendar.php?date=' + info.dateStr;
            },
            eventClick: function () {
                window.location.href = 'calendar.php';
            },
        });
        mini.render();
    }

    // -------------------------------------------------------------
    // Quick Add form
    // -------------------------------------------------------------
    const quickAddForm = document.getElementById('quickAddForm');
    if (quickAddForm) {
        quickAddForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const formData = new FormData(quickAddForm);

            fetch(CM.apiBase + 'events.php', { method: 'POST', body: formData })
                .then((r) => r.json())
                .then((data) => {
                    if (data.ok) {
                        const modalEl = document.getElementById('quickAddModal');
                        bootstrap.Modal.getOrCreateInstance(modalEl).hide();
                        if (window.Swal) {
                            Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Event added!', showConfirmButton: false, timer: 2500 });
                        }
                        refreshStats();
                        quickAddForm.reset();
                        setTimeout(() => window.location.reload(), 900);
                    } else if (window.Swal) {
                        Swal.fire({ icon: 'error', title: 'Could not add event', text: data.error || 'Please check the form and try again.' });
                    }
                })
                .catch(() => {
                    if (window.Swal) Swal.fire({ icon: 'error', title: 'Network error', text: 'Please try again.' });
                });
        });
    }

    // -------------------------------------------------------------
    // Live stat card refresh (every 2 minutes, keeps counts current)
    // -------------------------------------------------------------
    function refreshStats() {
        fetch(CM.apiBase + 'dashboard_stats.php')
            .then((r) => r.json())
            .then((data) => {
                if (!data.ok) return;
                Object.entries(data.stats).forEach(([key, value]) => {
                    const el = document.querySelector('[data-stat="' + key + '"]');
                    if (el) el.textContent = value;
                });
            })
            .catch(() => {});
    }

    if (document.getElementById('cmStatsGrid')) {
        setInterval(refreshStats, 120000);
    }
})();
