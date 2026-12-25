<?php
declare(strict_types=1);

class CertificateController
{
    /**
     * Public Certificate Verification Endpoint (No Auth Required - For Campus/HRD)
     */
    public static function verify(PDO $pdo): void
    {
        $code = strtoupper(trim((string)($_GET['code'] ?? '')));
        if ($code === '') {
            Response::error('Masukkan nomor sertifikat yang ingin diverifikasi.', 422);
        }

        $stmt = $pdo->prepare(
            'SELECT c.certificate_code, c.verification_hash, c.role_name, c.shift_label,
                    c.hours_earned, c.issued_at,
                    u.id AS user_id, u.name AS volunteer_name, u.city AS volunteer_city,
                    e.id AS event_id, e.title AS event_title, e.category, e.area,
                    e.event_date, e.location,
                    o.name AS org_name, o.legal_number AS org_legal_number,
                    o.verification_status AS org_status, o.logo_color AS org_color
             FROM certificates c
             JOIN users u ON u.id = c.user_id
             JOIN events e ON e.id = c.event_id
             JOIN organizations o ON o.id = c.organization_id
             WHERE UPPER(c.certificate_code) = ?
             LIMIT 1'
        );
        $stmt->execute([$code]);
        $row = $stmt->fetch();

        if (!$row) {
            Response::json([
                'valid' => false,
                'message' => "Sertifikat dengan kode \"{$code}\" tidak ditemukan di sistem AksiKita.",
            ], 404);
        }

        $totalHoursStmt = $pdo->prepare('SELECT COALESCE(SUM(hours_earned), 0) FROM certificates WHERE user_id = ?');
        $totalHoursStmt->execute([(int)$row['user_id']]);
        $volunteerTotalHours = (int)$totalHoursStmt->fetchColumn();

        Response::json([
            'valid' => true,
            'certificate' => [
                'certificateCode' => $row['certificate_code'],
                'verificationHash' => $row['verification_hash'],
                'volunteerName' => $row['volunteer_name'],
                'volunteerCity' => $row['volunteer_city'],
                'volunteerTotalHours' => $volunteerTotalHours,
                'roleName' => $row['role_name'],
                'shiftLabel' => $row['shift_label'],
                'hoursEarned' => (int)$row['hours_earned'],
                'issuedAt' => $row['issued_at'],
                'eventTitle' => $row['event_title'],
                'eventCategory' => $row['category'],
                'eventArea' => $row['area'],
                'eventDate' => $row['event_date'],
                'eventLocation' => $row['location'],
                'organizationName' => $row['org_name'],
                'organizationLegalNumber' => $row['org_legal_number'],
                'organizationVerified' => $row['org_status'] === 'verified',
                'organizationColor' => $row['org_color'],
            ],
        ]);
    }

    public static function myCertificates(PDO $pdo): void
    {
        $user = Auth::requireUser($pdo);
        $stmt = $pdo->prepare(
            'SELECT c.certificate_code, c.verification_hash, c.role_name, c.shift_label,
                    c.hours_earned, c.issued_at,
                    e.title AS event_title, e.category, e.event_date, e.location,
                    o.name AS org_name, o.legal_number AS org_legal_number
             FROM certificates c
             JOIN events e ON e.id = c.event_id
             JOIN organizations o ON o.id = c.organization_id
             WHERE c.user_id = ?
             ORDER BY c.issued_at DESC'
        );
        $stmt->execute([(int)$user['id']]);
        $rows = $stmt->fetchAll();

        Response::json([
            'certificates' => array_map(static fn($r) => [
                'certificateCode' => $r['certificate_code'],
                'verificationHash' => $r['verification_hash'],
                'roleName' => $r['role_name'],
                'shiftLabel' => $r['shift_label'],
                'hoursEarned' => (int)$r['hours_earned'],
                'issuedAt' => $r['issued_at'],
                'eventTitle' => $r['event_title'],
                'category' => $r['category'],
                'eventDate' => $r['event_date'],
                'location' => $r['location'],
                'organizer' => $r['org_name'],
                'orgLegalNumber' => $r['org_legal_number'],
            ], $rows),
        ]);
    }
}
