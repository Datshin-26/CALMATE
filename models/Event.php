<?php
/**
 * CalMate - Event model
 */
class Event
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    public function find(int $id, int $userId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM events WHERE event_id = :id AND user_id = :uid');
        $stmt->execute(['id' => $id, 'uid' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(int $userId, array $d): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO events
                (user_id, title, description, event_date, start_time, end_time, category, priority,
                 location, color, repeat_type, repeat_until, reminder, status, notes)
             VALUES
                (:user_id, :title, :description, :event_date, :start_time, :end_time, :category, :priority,
                 :location, :color, :repeat_type, :repeat_until, :reminder, :status, :notes)'
        );
        $stmt->execute([
            'user_id'      => $userId,
            'title'        => $d['title'],
            'description'  => $d['description'] ?? null,
            'event_date'   => $d['event_date'],
            'start_time'   => $d['start_time'] ?: null,
            'end_time'     => $d['end_time'] ?: null,
            'category'     => $d['category'] ?? 'Others',
            'priority'     => $d['priority'] ?? 'Medium',
            'location'     => $d['location'] ?? null,
            'color'        => $d['color'] ?? '#4361ee',
            'repeat_type'  => $d['repeat_type'] ?? 'None',
            'repeat_until' => $d['repeat_until'] ?: null,
            'reminder'     => $d['reminder'] ?? 'None',
            'status'       => $d['status'] ?? 'Upcoming',
            'notes'        => $d['notes'] ?? null,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, int $userId, array $d): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE events SET
                title = :title, description = :description, event_date = :event_date,
                start_time = :start_time, end_time = :end_time, category = :category,
                priority = :priority, location = :location, color = :color,
                repeat_type = :repeat_type, repeat_until = :repeat_until, reminder = :reminder,
                status = :status, notes = :notes
             WHERE event_id = :id AND user_id = :uid'
        );
        return $stmt->execute([
            'title'        => $d['title'],
            'description'  => $d['description'] ?? null,
            'event_date'   => $d['event_date'],
            'start_time'   => $d['start_time'] ?: null,
            'end_time'     => $d['end_time'] ?: null,
            'category'     => $d['category'] ?? 'Others',
            'priority'     => $d['priority'] ?? 'Medium',
            'location'     => $d['location'] ?? null,
            'color'        => $d['color'] ?? '#4361ee',
            'repeat_type'  => $d['repeat_type'] ?? 'None',
            'repeat_until' => $d['repeat_until'] ?: null,
            'reminder'     => $d['reminder'] ?? 'None',
            'status'       => $d['status'] ?? 'Upcoming',
            'notes'        => $d['notes'] ?? null,
            'id'           => $id,
            'uid'          => $userId,
        ]);
    }

    /** Used for drag/drop & resize in FullCalendar */
    public function updateDates(int $id, int $userId, string $date, ?string $start, ?string $end): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE events SET event_date = :d, start_time = :s, end_time = :e
             WHERE event_id = :id AND user_id = :uid'
        );
        return $stmt->execute(['d' => $date, 's' => $start, 'e' => $end, 'id' => $id, 'uid' => $userId]);
    }

    public function updateStatus(int $id, int $userId, string $status): bool
    {
        $stmt = $this->db->prepare('UPDATE events SET status = :s WHERE event_id = :id AND user_id = :uid');
        return $stmt->execute(['s' => $status, 'id' => $id, 'uid' => $userId]);
    }

    public function toggleFlag(int $id, int $userId, string $column): bool
    {
        if (!in_array($column, ['is_favorite', 'is_pinned'], true)) {
            return false;
        }
        $sql = "UPDATE events SET $column = NOT $column WHERE event_id = :id AND user_id = :uid";
        return $this->db->prepare($sql)->execute(['id' => $id, 'uid' => $userId]);
    }

    public function delete(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM events WHERE event_id = :id AND user_id = :uid');
        return $stmt->execute(['id' => $id, 'uid' => $userId]);
    }

    /**
     * Base events (non-expanded) for a user, with optional search/filter.
     */
    public function query(int $userId, array $filters = []): array
    {
        $sql = 'SELECT * FROM events WHERE user_id = :uid';
        $params = ['uid' => $userId];

        if (!empty($filters['search'])) {
            $sql .= ' AND (title LIKE :s OR location LIKE :s OR category LIKE :s)';
            $params['s'] = '%' . $filters['search'] . '%';
        }
        if (!empty($filters['category'])) {
            $sql .= ' AND category = :category';
            $params['category'] = $filters['category'];
        }
        if (!empty($filters['priority'])) {
            $sql .= ' AND priority = :priority';
            $params['priority'] = $filters['priority'];
        }
        if (!empty($filters['status'])) {
            $sql .= ' AND status = :status';
            $params['status'] = $filters['status'];
        }
        if (!empty($filters['date_from'])) {
            $sql .= ' AND event_date >= :date_from';
            $params['date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $sql .= ' AND event_date <= :date_to';
            $params['date_to'] = $filters['date_to'];
        }

        $sql .= ' ORDER BY event_date ASC, start_time ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Returns events expanded across a date range, including virtual
     * occurrences generated from repeat_type (Daily/Weekly/Monthly/Yearly).
     * This powers the FullCalendar feed.
     */
    public function getRange(int $userId, string $from, string $to): array
    {
        $base = $this->query($userId);
        $out = [];
        $fromTs = strtotime($from);
        $toTs = strtotime($to);

        foreach ($base as $ev) {
            $out = array_merge($out, $this->expandOccurrences($ev, $fromTs, $toTs));
        }
        return $out;
    }

    private function expandOccurrences(array $ev, int $fromTs, int $toTs): array
    {
        $occurrences = [];
        $eventTs = strtotime($ev['event_date']);
        $repeatUntilTs = $ev['repeat_until'] ? strtotime($ev['repeat_until']) : strtotime('+1 year', $eventTs);
        $repeatUntilTs = min($repeatUntilTs, strtotime('+1 year', $toTs));

        if ($ev['repeat_type'] === 'None') {
            if ($eventTs >= $fromTs && $eventTs <= $toTs) {
                $occurrences[] = $this->toOccurrence($ev, $ev['event_date']);
            }
            return $occurrences;
        }

        $cursor = $eventTs;
        $maxIterations = 500; // safety guard
        $i = 0;
        while ($cursor <= $toTs && $cursor <= $repeatUntilTs && $i < $maxIterations) {
            if ($cursor >= $fromTs) {
                $occurrences[] = $this->toOccurrence($ev, date('Y-m-d', $cursor));
            }
            switch ($ev['repeat_type']) {
                case 'Daily':   $cursor = strtotime('+1 day', $cursor); break;
                case 'Weekly':  $cursor = strtotime('+1 week', $cursor); break;
                case 'Monthly': $cursor = strtotime('+1 month', $cursor); break;
                case 'Yearly':  $cursor = strtotime('+1 year', $cursor); break;
                default: break 2;
            }
            $i++;
        }
        return $occurrences;
    }

    private function toOccurrence(array $ev, string $date): array
    {
        return [
            'id'          => (int)$ev['event_id'],
            'title'       => $ev['title'],
            'start'       => $ev['start_time'] ? "$date {$ev['start_time']}" : $date,
            'end'         => $ev['end_time'] ? "$date {$ev['end_time']}" : null,
            'allDay'      => empty($ev['start_time']),
            'color'       => $ev['color'],
            'extendedProps' => [
                'description' => $ev['description'],
                'category'    => $ev['category'],
                'priority'    => $ev['priority'],
                'location'    => $ev['location'],
                'status'      => $ev['status'],
                'repeat_type' => $ev['repeat_type'],
                'reminder'    => $ev['reminder'],
                'notes'       => $ev['notes'],
                'is_favorite' => (bool)$ev['is_favorite'],
                'is_pinned'   => (bool)$ev['is_pinned'],
                'occurrence_date' => $date,
            ],
        ];
    }

    // -------------------------------------------------------------
    // Dashboard stats
    // -------------------------------------------------------------
    public function dashboardStats(int $userId): array
    {
        $today = date('Y-m-d');
        $monthStart = date('Y-m-01');
        $monthEnd = date('Y-m-t');
        $weekStart = date('Y-m-d', strtotime('monday this week'));
        $weekEnd = date('Y-m-d', strtotime('sunday this week'));

        $count = function (string $where, array $params = []) use ($userId) {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM events WHERE user_id = :uid $where");
            $stmt->execute(array_merge(['uid' => $userId], $params));
            return (int)$stmt->fetchColumn();
        };

        return [
            'today'        => $count('AND event_date = :d', ['d' => $today]),
            'upcoming'     => $count("AND status = 'Upcoming' AND event_date >= :d", ['d' => $today]),
            'completed'    => $count("AND status = 'Completed'"),
            'cancelled'    => $count("AND status = 'Cancelled'"),
            'missed'       => $count("AND status = 'Upcoming' AND event_date < :d", ['d' => $today]),
            'total'        => $count(''),
            'this_month'   => $count('AND event_date BETWEEN :s AND :e', ['s' => $monthStart, 'e' => $monthEnd]),
            'this_week'    => $count('AND event_date BETWEEN :s AND :e', ['s' => $weekStart, 'e' => $weekEnd]),
            'high_priority'=> $count("AND priority = 'High' AND status = 'Upcoming'"),
        ];
    }

    public function todaysEvents(int $userId): array
    {
        return $this->query($userId, ['date_from' => date('Y-m-d'), 'date_to' => date('Y-m-d')]);
    }

    public function upcomingEvents(int $userId, int $limit = 5): array
    {
        $stmt = $this->db->prepare(
            "SELECT * FROM events WHERE user_id = :uid AND status = 'Upcoming' AND event_date >= CURDATE()
             ORDER BY event_date ASC, start_time ASC LIMIT :lim"
        );
        $stmt->bindValue('uid', $userId, PDO::PARAM_INT);
        $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function dueReminders(int $userId): array
    {
        // Events with a reminder set, not yet sent, whose reminder time has arrived
        $sql = "SELECT * FROM events
                WHERE user_id = :uid AND reminder != 'None' AND reminder_sent = 0
                  AND status = 'Upcoming' AND start_time IS NOT NULL
                  AND TIMESTAMPDIFF(MINUTE, NOW(), TIMESTAMP(event_date, start_time)) BETWEEN 0 AND CAST(reminder AS UNSIGNED)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['uid' => $userId]);
        return $stmt->fetchAll();
    }

    public function markReminderSent(int $id): void
    {
        $this->db->prepare('UPDATE events SET reminder_sent = 1 WHERE event_id = :id')->execute(['id' => $id]);
    }

    // Admin-wide stats
    public function totalCount(): int
    {
        return (int)$this->db->query('SELECT COUNT(*) FROM events')->fetchColumn();
    }

    public function allForAdmin(): array
    {
        return $this->db->query(
            'SELECT e.*, u.name AS owner_name FROM events e JOIN users u ON u.user_id = e.user_id ORDER BY e.event_date DESC'
        )->fetchAll();
    }

    public function adminDelete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM events WHERE event_id = :id');
        return $stmt->execute(['id' => $id]);
    }
}
