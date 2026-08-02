<?php
/**
 * CalMate - Events API
 * GET    ?action=list&start=YYYY-MM-DD&end=YYYY-MM-DD[&search=&category=&priority=&status=]
 * GET    ?action=get&id=123
 * POST   action=create   (form fields)
 * POST   action=update   (form fields + id)
 * POST   action=move     (id, event_date, start_time, end_time)   -- drag/resize
 * POST   action=status   (id, status)
 * POST   action=flag     (id, column=is_favorite|is_pinned)
 * POST   action=delete   (id)
 * All mutating requests require a valid csrf_token.
 */
require_once __DIR__ . '/../middleware/auth_check.php';
require_once __DIR__ . '/../controllers/EventController.php';

header('Content-Type: application/json');
$userId = current_user_id();
$controller = new EventController();

$action = $_REQUEST['action'] ?? '';

// CSRF check for all state-changing requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_verify($_POST['csrf_token'] ?? null)) {
    json_response(['ok' => false, 'error' => 'Invalid or expired security token. Please refresh the page.'], 419);
}

switch ($action) {

    case 'list':
        $start = $_GET['start'] ?? date('Y-m-01');
        $end   = $_GET['end'] ?? date('Y-m-t');
        $filters = array_filter([
            'search'   => $_GET['search'] ?? null,
            'category' => $_GET['category'] ?? null,
            'priority' => $_GET['priority'] ?? null,
            'status'   => $_GET['status'] ?? null,
        ]);

        if (!empty($filters)) {
            $events = $controller->model->query($userId, $filters);
            $formatted = array_map(function ($ev) {
                return [
                    'id'     => (int)$ev['event_id'],
                    'title'  => $ev['title'],
                    'start'  => $ev['start_time'] ? $ev['event_date'] . ' ' . $ev['start_time'] : $ev['event_date'],
                    'end'    => $ev['end_time'] ? $ev['event_date'] . ' ' . $ev['end_time'] : null,
                    'allDay' => empty($ev['start_time']),
                    'color'  => $ev['color'],
                    'extendedProps' => $ev,
                ];
            }, $events);
        } else {
            $formatted = $controller->model->getRange($userId, $start, $end);
            $formatted = array_merge($formatted, EventController::holidays(date('Y', strtotime($start))));
        }

        json_response($formatted);
        break;

    case 'get':
        $id = (int)($_GET['id'] ?? 0);
        $event = $controller->model->find($id, $userId);
        if (!$event) {
            json_response(['ok' => false, 'error' => 'Event not found.'], 404);
        }
        json_response(['ok' => true, 'event' => $event]);
        break;

    case 'create':
        $error = $controller->validate($_POST);
        if ($error) {
            json_response(['ok' => false, 'error' => $error], 422);
        }
        $id = $controller->model->create($userId, $_POST);
        log_activity($userId, 'Created event "' . $_POST['title'] . '"');
        json_response(['ok' => true, 'id' => $id]);
        break;

    case 'update':
        $id = (int)($_POST['id'] ?? 0);
        $error = $controller->validate($_POST);
        if ($error) {
            json_response(['ok' => false, 'error' => $error], 422);
        }
        $controller->model->update($id, $userId, $_POST);
        log_activity($userId, 'Updated event "' . $_POST['title'] . '"');
        json_response(['ok' => true]);
        break;

    case 'move':
        $id = (int)($_POST['id'] ?? 0);
        $controller->model->updateDates(
            $id,
            $userId,
            $_POST['event_date'],
            $_POST['start_time'] ?? null,
            $_POST['end_time'] ?? null
        );
        json_response(['ok' => true]);
        break;

    case 'status':
        $id = (int)($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? 'Upcoming';
        $controller->model->updateStatus($id, $userId, $status);
        json_response(['ok' => true]);
        break;

    case 'flag':
        $id = (int)($_POST['id'] ?? 0);
        $column = $_POST['column'] ?? '';
        $controller->model->toggleFlag($id, $userId, $column);
        json_response(['ok' => true]);
        break;

    case 'delete':
        $id = (int)($_POST['id'] ?? 0);
        $controller->model->delete($id, $userId);
        log_activity($userId, 'Deleted an event');
        json_response(['ok' => true]);
        break;

    default:
        json_response(['ok' => false, 'error' => 'Unknown action.'], 400);
}
