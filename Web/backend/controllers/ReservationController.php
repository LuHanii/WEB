<?php
declare(strict_types=1);

namespace Controllers;

use DateInterval;
use DateTime;
use Models\ReservationModel;
use PDO;
use RuntimeException;

class ReservationController
{
    private ReservationModel $model;

    public function __construct(PDO $db)
    {
        $this->model = new ReservationModel($db);
    }

    public function calculateCost(array $input): array
    {
        $hours = (int) $input['duration'];
        if ($hours < 1 || $hours > 12) {
            throw new RuntimeException('Duration must be between 1 and 12 hours.');
        }
        $baseCost = HOURLY_RATE * $hours;

        $equipmentCost = 0;
        if (!empty($input['projector'])) {
            $equipmentCost += PROJECTOR_RATE * $hours;
        }
        if (!empty($input['speaker'])) {
            $equipmentCost += SPEAKER_RATE * $hours;
        }

        $minimumFeeApplied = false;
        $minimumAdjustment = 0;
        if ($hours < MINIMUM_HOURS) {
            $minimumFeeApplied = true;
            $minimumAdjustment = max(0, MINIMUM_FEE - $baseCost);
        }

        $total = $baseCost + $equipmentCost + $minimumAdjustment;
        $downpayment = $total * DOWNPAYMENT_RATE;

        return [
            'base_cost' => $baseCost,
            'equipment_cost' => $equipmentCost,
            'minimum_fee_applied' => $minimumFeeApplied,
            'minimum_fee_adjustment' => $minimumAdjustment,
            'total_cost' => $total,
            'downpayment_amount' => $downpayment,
        ];
    }

    public function createReservation(array $input): array
    {
        $timezone = new \DateTimeZone(TIMEZONE);
        $reservationDate = new DateTime($input['reservation_date'], $timezone);
        $today = new DateTime('today', $timezone);
        if ($reservationDate < $today) {
            throw new RuntimeException('Reservation date must be today or in the future.');
        }
        $startTime = DateTime::createFromFormat('g:i A', $input['start_time'], $timezone);
        if (!$startTime) {
            throw new RuntimeException('Invalid start time format.');
        }
        $hours = (int) $input['duration'];
        $endTime = clone $startTime;
        $endTime->add(new DateInterval(sprintf('PT%dH', $hours)));

        $startTimeFormatted = $startTime->format('H:i:s');
        $endTimeFormatted = $endTime->format('H:i:s');

        $operatingStart = (clone $reservationDate)->setTime(OPERATING_OPEN_HOUR, 0);
        $operatingEnd = (clone $operatingStart)->modify('+12 hours'); // until 1 AM next day

        $startCheck = new DateTime($reservationDate->format('Y-m-d') . ' ' . $startTimeFormatted, $timezone);
        $endCheck = new DateTime($reservationDate->format('Y-m-d') . ' ' . $endTimeFormatted, $timezone);
        if ($endCheck <= $startCheck) {
            $endCheck->modify('+1 day');
        }

        if ($startCheck < $operatingStart || $endCheck > $operatingEnd) {
            throw new RuntimeException('Requested time is outside operating hours (1:00 PM – 1:00 AM).');
        }

        $cost = $this->calculateCost($input);

        $overlap = $this->model->checkOverlap([
            'reservation_date' => $reservationDate->format('Y-m-d'),
            'start_time' => $startTimeFormatted,
            'end_time' => $endTimeFormatted,
            'purpose' => $input['purpose'],
            'persons' => (int) $input['persons'],
        ]);

        if ($overlap['conflict'] ?? false) {
            throw new RuntimeException($overlap['reason'] ?? 'Selected slot conflicts with an existing reservation.');
        }

        $duplicate = $this->model->checkDuplicate($input['email'], $reservationDate->format('Y-m-d'), $startTimeFormatted);
        if ($duplicate) {
            throw new RuntimeException('You already have a pending reservation for this slot.');
        }

        do {
            $reference = generateReferenceCode();
        } while ($this->model->referenceExists($reference));

        $data = [
            'reference_code' => $reference,
            'name' => $input['full_name'],
            'student_id' => $input['student_id'],
            'contact_email' => $input['email'],
            'phone' => $input['phone'],
            'purpose' => $input['purpose'],
            'persons' => (int) $input['persons'],
            'reservation_date' => $reservationDate->format('Y-m-d'),
            'start_time' => $startTimeFormatted,
            'end_time' => $endTimeFormatted,
            'hours' => $hours,
            'projector' => !empty($input['projector']) ? 1 : 0,
            'speaker' => !empty($input['speaker']) ? 1 : 0,
            'base_cost' => $cost['base_cost'],
            'equipment_cost' => $cost['equipment_cost'],
            'minimum_fee_applied' => $cost['minimum_fee_applied'] ? 1 : 0,
            'total_cost' => $cost['total_cost'],
            'downpayment_amount' => $cost['downpayment_amount'],
            'status' => 'pending',
            'payment_status' => 'unpaid',
            'payment_proof' => null,
            'notes' => $input['message'] ?? null,
        ];

        $id = $this->model->insertReservation($data);

        return [
            'id' => $id,
            'reference_code' => $reference,
            'reservation_date' => $reservationDate->format('Y-m-d'),
            'start_time' => $startTimeFormatted,
            'downpayment_amount' => $cost['downpayment_amount'],
            'message' => 'Reservation submitted. Status: Pending Admin Approval.',
        ];
    }

    public function getReservationStatus(string $email, string $reference): ?array
    {
        return $this->model->getReservationByReference($email, $reference);
    }

    public function getReservationById(int $id): ?array
    {
        return $this->model->getReservationById($id);
    }

    public function listReservations(array $filters = []): array
    {
        return $this->model->listReservations($filters);
    }

    public function updateStatus(int $id, string $status, ?string $reason = null): void
    {
        $this->model->updateStatus($id, $status, $reason);
    }

    public function updatePayment(int $id, string $status, ?string $proof = null): void
    {
        $this->model->updatePaymentStatus($id, $status, $proof);
    }

    public function getReports(): array
    {
        return $this->model->getDashboardStats();
    }
}

