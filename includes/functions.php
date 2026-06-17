<?php
function h(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function formatPrice(float $price): string {
    return number_format($price, 0, '.', ' ') . ' ₽';
}
function formatDateTime(string $dt): string {
    $ts = strtotime($dt);
    $days = ['воскресенье','понедельник','вторник','среда','четверг','пятница','суббота'];
    $months = ['','января','февраля','марта','апреля','мая','июня','июля','августа','сентября','октября','ноября','декабря'];
    return $days[date('w',$ts)] . ', ' . date('j',$ts) . ' ' . $months[(int)date('n',$ts)] . ' ' . date('Y',$ts) . ', ' . date('H:i',$ts);
}
function ticketsLeft(int $total, int $sold): int { return max(0, $total - $sold); }
function statusLabel(string $s): string {
    return match($s) { 'upcoming'=>'Скоро', 'cancelled'=>'Отменён', 'completed'=>'Завершён', default=>$s };
}
function statusBadgeClass(string $s): string {
    return match($s) { 'upcoming'=>'bg-success', 'cancelled'=>'bg-danger', 'completed'=>'bg-secondary', default=>'bg-secondary' };
}
