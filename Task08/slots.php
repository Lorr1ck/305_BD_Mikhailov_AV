<?php
function freeSlots(string $service, string $master, string $car): array
{
    $minutes = query('SELECT s.duration_minutes FROM services s
        JOIN employee_services es ON es.service_id=s.id
        WHERE es.employee_id=? AND s.id=?',[$master,$service])->fetchColumn();
    if (!$minutes) return [];
    $now = date('Y-m-d H:i:s');
    $busy = query("SELECT starts_at,ends_at FROM appointments
        WHERE status<>'cancelled' AND ends_at>? AND (employee_id=? OR car_id=?)",
        [$now,$master,$car])->fetchAll();
    $shifts = query('SELECT w.starts_at,w.ends_at FROM work_schedule w
        JOIN employees e ON e.id=w.employee_id
        WHERE w.employee_id=? AND w.ends_at>? AND date(w.starts_at)>=e.hired_on
        AND (e.dismissed_on IS NULL OR date(w.ends_at)<=e.dismissed_on)
        ORDER BY w.starts_at',[$master,$now]);
    $slots = [];
    foreach ($shifts as $shift) {
        $limit = strtotime($shift['ends_at']);
        for ($t=strtotime($shift['starts_at']); $t+$minutes*60 <= $limit; $t+=15*60) {
            $start = date('Y-m-d H:i:s',$t);
            $end = date('Y-m-d H:i:s',$t+$minutes*60);
            if ($start <= $now) continue;
            foreach ($busy as $visit) {
                if ($start < $visit['ends_at'] && $end > $visit['starts_at']) continue 2;
            }
            $slots[$start] = $end;
        }
    }
    return $slots;
}
