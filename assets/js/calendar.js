/**
 * CalMate - calendar.js
 * Powers the FullCalendar view: rendering, create/edit/delete, drag & drop,
 * resize, search, filters, and the right-click context menu.
 */
(function () {
    'use strict';

    const calendarEl = document.getElementById('cmCalendar');
    if (!calendarEl || typeof FullCalendar === 'undefined') return;

    const eventModalEl = document.getElementById('eventModal');
    const eventModal = new bootstrap.Modal(eventModalEl);
    const eventForm = document.getElementById('eventForm');
    const deleteBtn = document.getElementById('deleteEventBtn');
    const contextMenu = document.getElementById('cmContextMenu');

    let activeFilters = { category: '', priority: '', status: '', search: '' };
    let contextEventId = null;

    // -------------------------------------------------------------
    // FullCalendar instance
    // -------------------------------------------------------------
    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek',
        },
        height: 'auto',
        editable: true,
        droppable: true,
        selectable: true,
        dayMaxEvents: 3,
        navLinks: true,

        events: function (info, success, failure) {
            const params = new URLSearchParams({
                action: 'list',
                start: info.startStr.slice(0, 10),
                end: info.endStr.slice(0, 10),
            });
            Object.entries(activeFilters).forEach(([k, v]) => { if (v) params.append(k, v); });

            fetch(CM.apiBase + 'events.php?' + params.toString())
                .then((r) => r.json())
                .then((data) => success(Array.isArray(data) ? data : []))
                .catch(() => failure());
        },

        // Click an empty date -> open "new event" modal pre-filled with that date
        dateClick: function (info) {
            openEventModal(null, info.dateStr);
        },

        // Single click on event -> quick view / edit
        eventClick: function (info) {
            if (info.event.extendedProps.is_holiday) return; // holidays are read-only
            openEventModal(info.event);
        },

        // Double click support (FullCalendar has no native dblclick, emulate it)
        eventDidMount: function (info) {
            if (info.event.extendedProps.is_holiday) {
                info.el.style.opacity = '0.75';
                info.el.style.cursor = 'default';
            }

            let clickTimer = null;
            info.el.addEventListener('click', function (e) {
                if (clickTimer) {
                    clearTimeout(clickTimer);
                    clickTimer = null;
                    openEventModal(info.event); // double click -> edit
                } else {
                    clickTimer = setTimeout(() => { clickTimer = null; }, 280);
                }
            });

            // Right-click context menu
            info.el.addEventListener('contextmenu', function (e) {
                if (info.event.extendedProps.is_holiday) return;
                e.preventDefault();
                contextEventId = info.event.id;
                showContextMenu(e.pageX, e.pageY);
            });
        },

        // Drag to a new date/time
        eventDrop: function (info) {
            persistMove(info.event, info.revert);
        },

        // Resize to change end time
        eventResize: function (info) {
            persistMove(info.event, info.revert);
        },
    });

    calendar.render();
    window.cmCalendarInstance = calendar;

    // -------------------------------------------------------------
    // Modal: open for create / edit
    // -------------------------------------------------------------
    function openEventModal(event, prefillDate) {
        eventForm.reset();
        document.getElementById('f_color').value = '#4361ee';

        if (event) {
            const p = event.extendedProps;
            document.getElementById('eventModalTitle').textContent = 'Edit Event';
            document.getElementById('eventAction').value = 'update';
            document.getElementById('eventId').value = event.id;
            document.getElementById('f_title').value = event.title;
            document.getElementById('f_description').value = p.description || '';
            document.getElementById('f_date').value = (p.occurrence_date || p.event_date || event.startStr.slice(0, 10));
            document.getElementById('f_start').value = p.start_time ? p.start_time.slice(0, 5) : '';
            document.getElementById('f_end').value = p.end_time ? p.end_time.slice(0, 5) : '';
            document.getElementById('f_category').value = p.category || 'Others';
            document.getElementById('f_priority').value = p.priority || 'Medium';
            document.getElementById('f_status').value = p.status || 'Upcoming';
            document.getElementById('f_location').value = p.location || '';
            document.getElementById('f_color').value = event.backgroundColor || p.color || '#4361ee';
            document.getElementById('f_repeat').value = p.repeat_type || 'None';
            document.getElementById('f_repeat_until').value = p.repeat_until || '';
            document.getElementById('f_reminder').value = p.reminder || 'None';
            document.getElementById('f_notes').value = p.notes || '';
            deleteBtn.classList.remove('d-none');
        } else {
            document.getElementById('eventModalTitle').textContent = 'New Event';
            document.getElementById('eventAction').value = 'create';
            document.getElementById('eventId').value = '';
            document.getElementById('f_date').value = prefillDate || new Date().toISOString().slice(0, 10);
            deleteBtn.classList.add('d-none');
        }
        eventModal.show();
    }

    document.getElementById('cmNewEventBtn')?.addEventListener('click', () => openEventModal(null, null));

    // -------------------------------------------------------------
    // Save (create / update)
    // -------------------------------------------------------------
    eventForm.addEventListener('submit', function (e) {
        e.preventDefault();
        const formData = new FormData(eventForm);

        fetch(CM.apiBase + 'events.php', { method: 'POST', body: formData })
            .then((r) => r.json())
            .then((data) => {
                if (data.ok) {
                    eventModal.hide();
                    calendar.refetchEvents();
                    toast('success', 'Event saved successfully.');
                } else {
                    toast('error', data.error || 'Could not save the event.');
                }
            })
            .catch(() => toast('error', 'Network error. Please try again.'));
    });

    // -------------------------------------------------------------
    // Delete
    // -------------------------------------------------------------
    deleteBtn.addEventListener('click', function () {
        const id = document.getElementById('eventId').value;
        if (!id) return;
        confirmAction('Delete this event?', 'This cannot be undone.').then((confirmed) => {
            if (!confirmed) return;
            postAction('delete', { id }).then((data) => {
                if (data.ok) {
                    eventModal.hide();
                    calendar.refetchEvents();
                    toast('success', 'Event deleted.');
                } else {
                    toast('error', data.error || 'Could not delete the event.');
                }
            });
        });
    });

    // -------------------------------------------------------------
    // Drag & drop / resize persistence
    // -------------------------------------------------------------
    function persistMove(event, revert) {
        const start = event.start;
        const end = event.end;
        postAction('move', {
            id: event.id,
            event_date: start.toISOString().slice(0, 10),
            start_time: event.allDay ? '' : start.toTimeString().slice(0, 5),
            end_time: event.allDay || !end ? '' : end.toTimeString().slice(0, 5),
        }).then((data) => {
            if (!data.ok) { revert(); toast('error', data.error || 'Could not move the event.'); }
            else { toast('success', 'Event updated.'); }
        }).catch(() => revert());
    }

    // -------------------------------------------------------------
    // Context menu (right click)
    // -------------------------------------------------------------
    function showContextMenu(x, y) {
        contextMenu.style.display = 'block';
        contextMenu.style.left = x + 'px';
        contextMenu.style.top = y + 'px';
    }
    document.addEventListener('click', () => { contextMenu.style.display = 'none'; });

    contextMenu.addEventListener('click', function (e) {
        const li = e.target.closest('li');
        if (!li || !contextEventId) return;
        const action = li.dataset.action;
        const id = contextEventId;

        if (action === 'edit') {
            const ev = calendar.getEventById(id);
            if (ev) openEventModal(ev);
        } else if (action === 'complete') {
            postAction('status', { id, status: 'Completed' }).then(() => { calendar.refetchEvents(); toast('success', 'Marked as completed.'); });
        } else if (action === 'cancel') {
            postAction('status', { id, status: 'Cancelled' }).then(() => { calendar.refetchEvents(); toast('success', 'Marked as cancelled.'); });
        } else if (action === 'favorite') {
            postAction('flag', { id, column: 'is_favorite' }).then(() => { calendar.refetchEvents(); toast('success', 'Favorite toggled.'); });
        } else if (action === 'pin') {
            postAction('flag', { id, column: 'is_pinned' }).then(() => { calendar.refetchEvents(); toast('success', 'Pin toggled.'); });
        } else if (action === 'delete') {
            confirmAction('Delete this event?', 'This cannot be undone.').then((confirmed) => {
                if (confirmed) postAction('delete', { id }).then(() => { calendar.refetchEvents(); toast('success', 'Event deleted.'); });
            });
        }
    });

    // -------------------------------------------------------------
    // Filters + search
    // -------------------------------------------------------------
    ['filterCategory', 'filterPriority', 'filterStatus'].forEach((id) => {
        document.getElementById(id)?.addEventListener('change', function () {
            const map = { filterCategory: 'category', filterPriority: 'priority', filterStatus: 'status' };
            activeFilters[map[id]] = this.value;
            calendar.refetchEvents();
        });
    });

    document.getElementById('clearFilters')?.addEventListener('click', function () {
        activeFilters = { category: '', priority: '', status: '', search: '' };
        document.getElementById('filterCategory').value = '';
        document.getElementById('filterPriority').value = '';
        document.getElementById('filterStatus').value = '';
        calendar.refetchEvents();
    });

    window.cmApplySearch = function (term) {
        activeFilters.search = term;
        calendar.refetchEvents();
    };

    // Support ?q= from global search redirect
    const params = new URLSearchParams(window.location.search);
    if (params.get('q')) {
        activeFilters.search = params.get('q');
        document.getElementById('cmGlobalSearch').value = params.get('q');
    }

    // -------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------
    function postAction(action, fields) {
        const formData = new FormData();
        formData.append('csrf_token', CM.csrfToken);
        formData.append('action', action);
        Object.entries(fields).forEach(([k, v]) => formData.append(k, v));
        return fetch(CM.apiBase + 'events.php', { method: 'POST', body: formData }).then((r) => r.json());
    }

    function toast(icon, title) {
        if (window.Swal) {
            Swal.fire({ toast: true, position: 'top-end', icon, title, showConfirmButton: false, timer: 3000 });
        }
    }

    function confirmAction(title, text) {
        if (window.Swal) {
            return Swal.fire({ title, text, icon: 'warning', showCancelButton: true, confirmButtonColor: '#e63946' })
                .then((r) => r.isConfirmed);
        }
        return Promise.resolve(window.confirm(title));
    }
})();
