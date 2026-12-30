<?php

declare(strict_types=1);

function admin_inbox_types(): array
{
    return [
        'messages' => [
            'label' => 'Contact messages',
            'filename' => 'contact-messages',
            'ensure' => 'ensure_contact_messages_table',
        ],
        'members' => [
            'label' => 'Member applications',
            'filename' => 'member-applications',
            'ensure' => 'ensure_member_applications_table',
        ],
        'careers' => [
            'label' => 'Career applications',
            'filename' => 'career-applications',
            'ensure' => 'ensure_career_applications_table',
        ],
    ];
}

function admin_inbox_parse_filters(): array
{
    $month = trim((string) ($_GET['month'] ?? ''));
    if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
        $month = '';
    }

    $validDay = static function (string $value): string {
        $value = trim($value);
        $dt = DateTime::createFromFormat('!Y-m-d', $value);
        return ($dt instanceof DateTime && $dt->format('Y-m-d') === $value) ? $value : '';
    };
    $from = $validDay((string) ($_GET['from'] ?? ''));
    $to = $validDay((string) ($_GET['to'] ?? ''));
    $q = trim((string) ($_GET['q'] ?? ''));

    $rangeStart = '';
    $rangeEnd = '';
    if ($month !== '') {
        $rangeStart = $month . '-01';
        $rangeEnd = date('Y-m-t', strtotime($rangeStart));
    }
    if ($from !== '') {
        $rangeStart = $rangeStart === '' ? $from : max($rangeStart, $from);
    }
    if ($to !== '') {
        $rangeEnd = $rangeEnd === '' ? $to : min($rangeEnd, $to);
    }

    $filterActive = $month !== '' || $from !== '' || $to !== '' || $q !== '';
    $rangeInvalid = $rangeStart !== '' && $rangeEnd !== '' && $rangeStart > $rangeEnd;

    return compact('month', 'from', 'to', 'q', 'rangeStart', 'rangeEnd', 'filterActive', 'rangeInvalid');
}

function admin_row_received_day(array $row): ?string
{
    $stamp = strtotime((string) ($row['created_at'] ?? ''));
    return $stamp === false ? null : date('Y-m-d', $stamp);
}

function admin_inbox_row_in_range(array $row, string $rangeStart, string $rangeEnd): bool
{
    $day = admin_row_received_day($row);
    if ($day === null) {
        return false;
    }
    if ($rangeStart !== '' && $day < $rangeStart) {
        return false;
    }
    if ($rangeEnd !== '' && $day > $rangeEnd) {
        return false;
    }
    return true;
}

function admin_inbox_matches_query(array $row, string $q, array $fields): bool
{
    if ($q === '') {
        return true;
    }
    $lower = static function (string $value): string {
        return function_exists('mb_strtolower') ? mb_strtolower($value) : strtolower($value);
    };
    $contains = static function (string $haystack, string $needle) use ($lower): bool {
        $haystack = $lower($haystack);
        $needle = $lower($needle);
        return function_exists('mb_strpos') ? mb_strpos($haystack, $needle) !== false : strpos($haystack, $needle) !== false;
    };
    foreach ($fields as $field) {
        $value = trim((string) ($row[$field] ?? ''));
        if ($value !== '' && $contains($value, $needle)) {
            return true;
        }
    }
    return false;
}

function admin_inbox_period_label(array $filters): string
{
    if ($filters['rangeInvalid'] ?? false) {
        return '';
    }
    $rangeStart = (string) ($filters['rangeStart'] ?? '');
    $rangeEnd = (string) ($filters['rangeEnd'] ?? '');
    if ($rangeStart !== '' && $rangeEnd !== '') {
        return format_date($rangeStart) . ' – ' . format_date($rangeEnd);
    }
    if ($rangeStart !== '') {
        return 'from ' . format_date($rangeStart);
    }
    if ($rangeEnd !== '') {
        return 'up to ' . format_date($rangeEnd);
    }
    return '';
}

function admin_inbox_fetch(string $type, ?array $filters = null): array
{
    $types = admin_inbox_types();
    if (!isset($types[$type])) {
        return [];
    }

    $meta = $types[$type];
    ($meta['ensure'])();

    $filters = $filters ?? admin_inbox_parse_filters();
    $rangeInvalid = (bool) ($filters['rangeInvalid'] ?? false);
    $q = (string) ($filters['q'] ?? '');
    $rangeStart = (string) ($filters['rangeStart'] ?? '');
    $rangeEnd = (string) ($filters['rangeEnd'] ?? '');
    $hasRange = $rangeStart !== '' || $rangeEnd !== '';

    if ($type === 'messages') {
        $all = db()->query('SELECT * FROM contact_messages WHERE deleted_at IS NULL ORDER BY created_at DESC')->fetchAll();
        $searchFields = ['name', 'email', 'phone', 'subject', 'message'];
    } elseif ($type === 'members') {
        $all = db()->query('SELECT * FROM member_applications WHERE deleted_at IS NULL ORDER BY created_at DESC')->fetchAll();
        $searchFields = ['name', 'email', 'phone', 'location', 'occupation', 'help_with'];
    } else {
        $all = db()->query('SELECT * FROM career_applications WHERE deleted_at IS NULL ORDER BY created_at DESC')->fetchAll();
        $searchFields = ['name', 'email', 'phone', 'location', 'job_profile', 'job_title'];
    }

    if ($rangeInvalid) {
        return [];
    }

    $rows = $all;
    if ($hasRange) {
        $rows = array_values(array_filter($rows, static function (array $row) use ($rangeStart, $rangeEnd): bool {
            return admin_inbox_row_in_range($row, $rangeStart, $rangeEnd);
        }));
    }
    if ($q !== '') {
        $rows = array_values(array_filter($rows, static function (array $row) use ($q, $searchFields): bool {
            return admin_inbox_matches_query($row, $q, $searchFields);
        }));
    }

    return $rows;
}

function admin_inbox_export_definition(string $type): array
{
    if ($type === 'messages') {
        return [
            'headers' => ['ID', 'Name', 'Email', 'Phone', 'Subject', 'Message', 'Received'],
            'map' => static function (array $row): array {
                return [
                    (string) $row['id'],
                    (string) $row['name'],
                    (string) $row['email'],
                    (string) ($row['phone'] ?? ''),
                    (string) ($row['subject'] ?: 'General query'),
                    (string) $row['message'],
                    format_date((string) $row['created_at']),
                ];
            },
        ];
    }

    if ($type === 'members') {
        return [
            'headers' => ['ID', 'Name', 'Email', 'Phone', 'Location', 'Date of birth', 'Occupation', 'How they wish to help', 'Received'],
            'map' => static function (array $row): array {
                return [
                    (string) $row['id'],
                    (string) $row['name'],
                    (string) $row['email'],
                    (string) $row['phone'],
                    (string) $row['location'],
                    format_date((string) $row['date_of_birth']),
                    (string) $row['occupation'],
                    (string) $row['help_with'],
                    format_date((string) $row['created_at']),
                ];
            },
        ];
    }

    return [
        'headers' => ['ID', 'Name', 'Email', 'Phone', 'Location', 'Position', 'Resume file', 'Received'],
        'map' => static function (array $row): array {
            $job = (string) ($row['job_title'] ?: career_position_label((string) ($row['job_profile'] ?? '')));
            return [
                (string) $row['id'],
                (string) $row['name'],
                (string) $row['email'],
                (string) $row['phone'],
                (string) ($row['location'] ?? ''),
                $job,
                (string) ($row['resume_file'] ?? ''),
                format_date((string) $row['created_at']),
            ];
        },
    ];
}

function admin_inbox_export_rows(string $type, array $filters): array
{
    $definition = admin_inbox_export_definition($type);
    $items = admin_inbox_fetch($type, $filters);
    $rows = [];
    $map = $definition['map'];
    foreach ($items as $item) {
        $rows[] = $map($item);
    }
    return [$definition['headers'], $rows];
}

function admin_inbox_export_query_string(string $type, array $filters): string
{
    $params = ['type' => $type];
    foreach (['month', 'from', 'to', 'q'] as $key) {
        $value = trim((string) ($filters[$key] ?? ''));
        if ($value !== '') {
            $params[$key] = $value;
        }
    }
    return http_build_query($params);
}

function admin_send_csv_export(array $headers, array $rows, string $filename): void
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    if ($out === false) {
        return;
    }
    fputcsv($out, $headers);
    foreach ($rows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
}

function admin_send_excel_export(array $headers, array $rows, string $title, string $filename): void
{
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
    echo "\xEF\xBB\xBF";
    echo '<html><head><meta charset="UTF-8"><title>' . e($title) . '</title></head><body>';
    echo '<table border="1"><thead><tr>';
    foreach ($headers as $header) {
        echo '<th>' . e($header) . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr>';
        foreach ($row as $cell) {
            echo '<td>' . e((string) $cell) . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></body></html>';
}

function admin_send_json_export(array $headers, array $rows, string $title): void
{
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'title' => $title,
        'headers' => $headers,
        'rows' => $rows,
    ], JSON_UNESCAPED_UNICODE);
}