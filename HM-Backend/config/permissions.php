<?php
$front = [
    'reservations.view',
    'reservations.create',
    'reservations.confirm',
    'reservations.cancel',
    'reservations.checkin',
    'reservations.checkout',
    'rooms.view'
];
$hk = ['housekeeping.view', 'housekeeping.work'];

return [
    'reception'            => $front,
    'housekeeper'          => array_merge($hk, ['rooms.view']),
    'housekeeping_manager' => array_merge($hk, ['housekeeping.inspect', 'rooms.view', 'rooms.update_status']),
    'branch_manager'       => array_merge($front, $hk, ['housekeeping.inspect', 'rooms.update_status', 'reports.view']),
    'group_gm'             => ['reservations.view', 'rooms.view', 'reports.view'],
];
