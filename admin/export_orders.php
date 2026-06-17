<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$currentUser = requireAdmin();
$db = getDB();

$filterConcert = (int)($_GET['concert_id'] ?? 0);
$where = $filterConcert ? 'WHERE o.concert_id = ' . $filterConcert : '';

$orders = $db->query("
    SELECT o.id, c.title AS concert_title, c.date_time,
           o.buyer_name, o.buyer_email, o.buyer_phone,
           o.tickets_count, o.total_price, o.status, o.created_at
    FROM orders o
    JOIN concerts c ON o.concert_id = c.id
    LEFT JOIN users u ON o.user_id = u.id
    $where
    ORDER BY o.created_at DESC
")->fetchAll();

$filename = 'orders_' . date('Y-m-d_H-i') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$out = fopen('php://output', 'w');

// BOM for correct UTF-8 in Excel
fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));

fputcsv($out, [
    '№ заказа',
    'Концерт',
    'Дата концерта',
    'Покупатель',
    'Email',
    'Телефон',
    'Кол-во билетов',
    'Сумма (руб.)',
    'Статус',
    'Дата заказа',
], ';');

foreach ($orders as $o) {
    fputcsv($out, [
        $o['id'],
        $o['concert_title'],
        date('d.m.Y H:i', strtotime($o['date_time'])),
        $o['buyer_name'],
        $o['buyer_email'],
        $o['buyer_phone'] ?? '',
        $o['tickets_count'],
        number_format((float)$o['total_price'], 2, '.', ''),
        $o['status'] === 'confirmed' ? 'Подтверждён' : 'Отменён',
        date('d.m.Y H:i', strtotime($o['created_at'])),
    ], ';');
}

fclose($out);
exit;
