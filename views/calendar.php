<?php
require_once __DIR__ . '/../middleware/auth_check.php';

$pageTitle = 'Calendar';
$assetBase = '../';
$extraScripts = ['assets/js/calendar.js'];
include __DIR__ . '/partials/header.php';
?>
<div class="cm-app">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>

    <div class="cm-main">
        <?php include __DIR__ . '/partials/navbar.php'; ?>

        <main class="cm-content">
            <div class="cm-page-header">
                <div>
                    <h2>Calendar</h2>
                    <p class="text-muted">Drag, drop, resize, and manage all your events.</p>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <button class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#importModal"><i class="fa-solid fa-file-import"></i> Import CSV</button>
                    <a href="../api/export_csv.php" class="btn btn-outline-secondary"><i class="fa-solid fa-file-export"></i> Export CSV</a>
                    <button class="btn btn-primary" id="cmNewEventBtn"><i class="fa-solid fa-plus"></i> New Event</button>
                </div>
            </div>

            <!-- Filters -->
            <div class="cm-filter-bar">
                <select id="filterCategory" class="form-select form-select-sm">
                    <option value="">All Categories</option>
                    <option>Study</option><option>Personal</option><option>Meeting</option>
                    <option>Birthday</option><option>Holiday</option><option>Office</option>
                    <option>Travel</option><option>Others</option>
                </select>
                <select id="filterPriority" class="form-select form-select-sm">
                    <option value="">All Priorities</option>
                    <option>High</option><option>Medium</option><option>Low</option>
                </select>
                <select id="filterStatus" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <option>Upcoming</option><option>Completed</option><option>Cancelled</option>
                </select>
                <button class="btn btn-sm btn-outline-secondary" id="clearFilters"><i class="fa-solid fa-rotate-left"></i> Reset</button>
            </div>

            <div class="cm-card">
                <div id="cmCalendar"></div>
            </div>
        </main>
    </div>
</div>

<!-- Event Modal (create/edit) -->
<div class="modal fade" id="eventModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="eventModalTitle">New Event</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="eventForm">
        <div class="modal-body">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <input type="hidden" name="action" value="create" id="eventAction">
            <input type="hidden" name="id" id="eventId">

            <div class="mb-2">
                <label class="form-label">Title *</label>
                <input type="text" class="form-control" name="title" id="f_title" required maxlength="150">
            </div>
            <div class="mb-2">
                <label class="form-label">Description</label>
                <textarea class="form-control" name="description" id="f_description" rows="2"></textarea>
            </div>
            <div class="row">
                <div class="col-md-4 mb-2">
                    <label class="form-label">Date *</label>
                    <input type="date" class="form-control" name="event_date" id="f_date" required>
                </div>
                <div class="col-md-4 mb-2">
                    <label class="form-label">Start Time</label>
                    <input type="time" class="form-control" name="start_time" id="f_start">
                </div>
                <div class="col-md-4 mb-2">
                    <label class="form-label">End Time</label>
                    <input type="time" class="form-control" name="end_time" id="f_end">
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-2">
                    <label class="form-label">Category</label>
                    <select class="form-select" name="category" id="f_category">
                        <option>Study</option><option>Personal</option><option>Meeting</option>
                        <option>Birthday</option><option>Holiday</option><option>Office</option>
                        <option>Travel</option><option>Others</option>
                    </select>
                </div>
                <div class="col-md-4 mb-2">
                    <label class="form-label">Priority</label>
                    <select class="form-select" name="priority" id="f_priority">
                        <option>Low</option><option selected>Medium</option><option>High</option>
                    </select>
                </div>
                <div class="col-md-4 mb-2">
                    <label class="form-label">Status</label>
                    <select class="form-select" name="status" id="f_status">
                        <option>Upcoming</option><option>Completed</option><option>Cancelled</option>
                    </select>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-2">
                    <label class="form-label">Location</label>
                    <input type="text" class="form-control" name="location" id="f_location" maxlength="255">
                </div>
                <div class="col-md-6 mb-2">
                    <label class="form-label">Color</label>
                    <input type="color" class="form-control form-control-color" name="color" id="f_color" value="#4361ee">
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-2">
                    <label class="form-label">Repeat</label>
                    <select class="form-select" name="repeat_type" id="f_repeat">
                        <option>None</option><option>Daily</option><option>Weekly</option>
                        <option>Monthly</option><option>Yearly</option>
                    </select>
                </div>
                <div class="col-md-4 mb-2">
                    <label class="form-label">Repeat Until</label>
                    <input type="date" class="form-control" name="repeat_until" id="f_repeat_until">
                </div>
                <div class="col-md-4 mb-2">
                    <label class="form-label">Reminder</label>
                    <select class="form-select" name="reminder" id="f_reminder">
                        <option value="None">None</option>
                        <option value="10">10 Minutes</option>
                        <option value="30">30 Minutes</option>
                        <option value="60">1 Hour</option>
                        <option value="360">6 Hours</option>
                        <option value="1440">1 Day</option>
                    </select>
                </div>
            </div>
            <div class="mb-2">
                <label class="form-label">Notes</label>
                <textarea class="form-control" name="notes" id="f_notes" rows="2"></textarea>
            </div>
        </div>
        <div class="modal-footer justify-content-between">
            <button type="button" class="btn btn-outline-danger d-none" id="deleteEventBtn"><i class="fa-solid fa-trash"></i> Delete</button>
            <div>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Event</button>
            </div>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- CSV Import Modal -->
<div class="modal fade" id="importModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Import Events from CSV</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form action="../api/import_csv.php" method="POST" enctype="multipart/form-data">
        <div class="modal-body">
            <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
            <p class="text-muted small">Expected columns: Title, Description, Date, Start Time, End Time, Category, Priority, Location, Status, Repeat, Notes</p>
            <input type="file" class="form-control" name="csv_file" accept=".csv" required>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Import</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Right-click context menu -->
<ul id="cmContextMenu" class="cm-context-menu">
    <li data-action="edit"><i class="fa-solid fa-pen"></i> Edit</li>
    <li data-action="complete"><i class="fa-solid fa-check"></i> Mark Completed</li>
    <li data-action="cancel"><i class="fa-solid fa-ban"></i> Mark Cancelled</li>
    <li data-action="favorite"><i class="fa-solid fa-star"></i> Toggle Favorite</li>
    <li data-action="pin"><i class="fa-solid fa-thumbtack"></i> Toggle Pin</li>
    <li data-action="delete" class="text-danger"><i class="fa-solid fa-trash"></i> Delete</li>
</ul>

<link href="https://cdnjs.cloudflare.com/ajax/libs/fullcalendar/6.1.11/index.global.min.css" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/fullcalendar/6.1.11/index.global.min.js"></script>
<?php include __DIR__ . '/partials/footer.php'; ?>
