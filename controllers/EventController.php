<?php
/**
 * CalMate - EventController
 * Thin validation layer between the API endpoints and the Event model.
 */
require_once __DIR__ . '/../models/Event.php';

class EventController
{
    public Event $model;

    public function __construct()
    {
        $this->model = new Event();
    }

    public function validate(array $d): ?string
    {
        if (empty($d['title']) || strlen($d['title']) > 150) {
            return 'Title is required (max 150 characters).';
        }
        if (empty($d['event_date']) || !strtotime($d['event_date'])) {
            return 'A valid event date is required.';
        }
        if (!empty($d['start_time']) && !empty($d['end_time']) && $d['start_time'] > $d['end_time']) {
            return 'End time must be after start time.';
        }
        $validCategories = ['Study','Personal','Meeting','Birthday','Holiday','Office','Travel','Others'];
        if (!empty($d['category']) && !in_array($d['category'], $validCategories, true)) {
            return 'Invalid category.';
        }
        $validPriorities = ['High','Medium','Low'];
        if (!empty($d['priority']) && !in_array($d['priority'], $validPriorities, true)) {
            return 'Invalid priority.';
        }
        return null;
    }

    /** Static holidays merged into every calendar feed (read-only). */
    public static function holidays(string $year): array
    {
        $fixed = [
            "$year-01-01" => "New Year's Day",
            "$year-02-14" => "Valentine's Day",
            "$year-03-08" => "International Women's Day",
            "$year-04-22" => "Earth Day",
            "$year-05-01" => "Labour Day",
            "$year-10-02" => "Gandhi Jayanti",
            "$year-10-31" => "Halloween",
            "$year-12-25" => "Christmas Day",
            "$year-12-31" => "New Year's Eve",
        ];
        $out = [];
        foreach ($fixed as $date => $name) {
            $out[] = [
                'id'     => 'holiday-' . $date,
                'title'  => '🎉 ' . $name,
                'start'  => $date,
                'allDay' => true,
                'color'  => '#8e44ad',
                'extendedProps' => ['category' => 'Holiday', 'is_holiday' => true],
            ];
        }
        return $out;
    }
}
