<?php
declare(strict_types=1);

namespace Models;

use DateTime;
use PDO;
use RuntimeException;

class ReservationModel
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function referenceExists(string $code): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM reservations WHERE reference_code = :code LIMIT 1');
        $stmt->execute([':code' => $code]);
        return (bool) $stmt->fetchColumn();
    }

    public function checkOverlap(array $data): array
    {
        $query = <<<SQL
            SELECT purpose, persons, start_time, end_time
            FROM reservations
            WHERE reservation_date = :reservation_date
              AND status NOT IN ('cancelled', 'rejected')
        SQL;

        $stmt = $this->db->prepare($query);
        $stmt->execute([':reservation_date' => $data['reservation_date']]);

        $rows = $stmt->fetchAll();
        if (!$rows) {
            return ['conflict' => false];
        }

        $timezone = new \DateTimeZone(TIMEZONE);
        $newStart = new DateTime("{$data['reservation_date']} {$data['start_time']}", $timezone);
        $newEnd = new DateTime("{$data['reservation_date']} {$data['end_time']}", $timezone);
        if ($newEnd <= $newStart) {
            $newEnd->modify('+1 day');
        }

        $totalPersons = (int) $data['persons'];

        foreach ($rows as $row) {
            $existingStart = new DateTime("{$data['reservation_date']} {$row['start_time']}", $timezone);
            $existingEnd = new DateTime("{$data['reservation_date']} {$row['end_time']}", $timezone);
            if ($existingEnd <= $existingStart) {
                $existingEnd->modify('+1 day');
            }

            $overlaps = $newStart < $existingEnd && $newEnd > $existingStart;
            if (!$overlaps) {
                continue;
            }

            if ($data['purpose'] === 'Function' || $row['purpose'] === 'Function') {
                return ['conflict' => true, 'reason' => 'Function bookings require an empty slot.'];
            }

            if ($row['purpose'] === 'Study') {
                $totalPersons += (int) $row['persons'];
            }
        }

        if ($totalPersons > MAX_PERSONS) {
            return ['conflict' => true, 'reason' => 'Combined study bookings exceed capacity.'];
        }

        return ['conflict' => false];
    }

    public function insertReservation(array $reservation): int
    {
        $sql = <<<SQL
            INSERT INTO reservations (
                reference_code,
                name,
                student_id,
                contact_email,
                phone,
                purpose,
                persons,
                reservation_date,
                start_time,
                end_time,
                hours,
                projector,
                speaker,
                base_cost,
                equipment_cost,
                minimum_fee_applied,
                total_cost,
                downpayment_amount,
                status,
                payment_status,
                payment_proof,
                notes
            ) VALUES (
                :reference_code,
                :name,
                :student_id,
                :contact_email,
                :phone,
                :purpose,
                :persons,
                :reservation_date,
                :start_time,
                :end_time,
                :hours,
                :projector,
                :speaker,
                :base_cost,
                :equipment_cost,
                :minimum_fee_applied,
                :total_cost,
                :downpayment_amount,
                :status,
                :payment_status,
                :payment_proof,
                :notes
            )
        SQL;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($reservation);
        return (int) $this->db->lastInsertId();
    }

    public function checkDuplicate(string $email, string $date, string $startTime): ?array
    {
        $sql = <<<SQL
            SELECT id FROM reservations
            WHERE contact_email = :email
              AND reservation_date = :reservation_date
              AND start_time = :start_time
              AND status NOT IN ('cancelled', 'rejected')
            LIMIT 1
        SQL;

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':email' => $email,
            ':reservation_date' => $date,
            ':start_time' => $startTime,
        ]);

        return $stmt->fetch() ?: null;
    }

    public function getReservationByReference(string $email, string $reference): ?array
    {
        $sql = <<<SQL
            SELECT * FROM reservations
            WHERE contact_email = :email
              AND reference_code = :reference
            LIMIT 1
        SQL;

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':email' => $email,
            ':reference' => $reference,
        ]);

        return $stmt->fetch() ?: null;
    }

    public function getReservationById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM reservations WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function updateStatus(int $id, string $status, ?string $reason = null): void
    {
        $sql = <<<SQL
            UPDATE reservations
            SET status = :status,
                cancel_reason = COALESCE(:reason, cancel_reason),
                cancelled_at = CASE WHEN :status = 'cancelled' THEN NOW() ELSE cancelled_at END
            WHERE id = :id
        SQL;

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':status' => $status,
            ':reason' => $reason,
            ':id' => $id,
        ]);
    }

    public function updatePaymentStatus(int $id, string $status, ?string $proof = null): void
    {
        $sql = <<<SQL
            UPDATE reservations
            SET payment_status = :status,
                payment_proof = COALESCE(:proof, payment_proof)
            WHERE id = :id
        SQL;

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':status' => $status,
            ':proof' => $proof,
            ':id' => $id,
        ]);
    }

    public function listReservations(array $filters = []): array
    {
        $conditions = [];
        $params = [];

        if (!empty($filters['date'])) {
            $conditions[] = 'reservation_date = :date';
            $params[':date'] = $filters['date'];
        }

        if (!empty($filters['purpose'])) {
            $conditions[] = 'purpose = :purpose';
            $params[':purpose'] = $filters['purpose'];
        }

        if (!empty($filters['status'])) {
            $conditions[] = 'status = :status';
            $params[':status'] = $filters['status'];
        }

        $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

        $sql = <<<SQL
            SELECT *
            FROM reservations
            $where
            ORDER BY reservation_date DESC, start_time DESC
        SQL;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function getDashboardStats(): array
    {
        $sql = <<<SQL
            SELECT
                COUNT(*) AS total_reservations,
                SUM(total_cost) AS total_income,
                DATE_FORMAT(CONCAT(reservation_date, ' ', start_time), '%H:00') AS hour_slot,
                reservation_date
            FROM reservations
            WHERE status = 'approved'
            GROUP BY reservation_date, hour_slot
        SQL;

        $stmt = $this->db->query($sql);
        $rows = $stmt->fetchAll();

        $income = 0;
        $hours = [];
        $days = [];

        foreach ($rows as $row) {
            $income += (float) $row['total_income'];
            $hours[$row['hour_slot']] = ($hours[$row['hour_slot']] ?? 0) + 1;
            $days[$row['reservation_date']] = ($days[$row['reservation_date']] ?? 0) + 1;
        }

        arsort($hours);
        arsort($days);

        return [
            'total_income' => $income,
            'peak_hours' => array_slice($hours, 0, 3, true),
            'most_booked_days' => array_slice($days, 0, 3, true),
        ];
    }
}

