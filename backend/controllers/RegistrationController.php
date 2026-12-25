<?php
declare(strict_types=1);

class RegistrationController
{
    /**
     * Concurrency-Safe Event Role Registration using InnoDB Row-Level Locking (FOR UPDATE)
     */
    public static function registerEvent(PDO $pdo, array $body): void
    {
        $user = Auth::requireRoles($pdo, ['volunteer']);
        $userId = (int)$user['id'];
        $eventId = (int)($body['eventId'] ?? 0);
        $eventRoleId = (int)($body['eventRoleId'] ?? 0);
        $note = trim((string)($body['note'] ?? ''));

        if ($eventId <= 0 || $eventRoleId <= 0) {
            Response::error('Pilih kegiatan dan peran/shift terlebih dahulu.', 422);
        }

        $pdo->beginTransaction();
        try {
            // Lock event status
            $evStmt = $pdo->prepare('SELECT id, title, status FROM events WHERE id = ? FOR UPDATE');
            $evStmt->execute([$eventId]);
            $event = $evStmt->fetch();
            if (!$event || $event['status'] !== 'published') {
                $pdo->rollBack();
                Response::error('Kegiatan tidak tersedia untuk pendaftaran.', 409);
            }

            // Prevent duplicate active registration for same user + event (allow re-register if previously rejected)
            $dupStmt = $pdo->prepare('SELECT id, status FROM registrations WHERE user_id = ? AND event_id = ? FOR UPDATE');
            $dupStmt->execute([$userId, $eventId]);
            $existing = $dupStmt->fetch();
            if ($existing && $existing['status'] !== 'rejected') {
                $pdo->rollBack();
                Response::error('Anda sudah terdaftar pada kegiatan ini.', 409);
            }

            // Concurrency-safe lock on specific role/shift row
            $roleStmt = $pdo->prepare(
                'SELECT id, role_name, shift_label, quota, filled_count
                 FROM event_roles
                 WHERE id = ? AND event_id = ?
                 FOR UPDATE'
            );
            $roleStmt->execute([$eventRoleId, $eventId]);
            $role = $roleStmt->fetch();

            if (!$role) {
                $pdo->rollBack();
                Response::error('Peran/shift tidak ditemukan pada kegiatan ini.', 404);
            }

            if ((int)$role['filled_count'] >= (int)$role['quota']) {
                $pdo->rollBack();
                Response::error("Kuota untuk peran \"{$role['role_name']}\" sudah penuh.", 409);
            }

            $pdo->prepare('UPDATE event_roles SET filled_count = filled_count + 1 WHERE id = ?')
                ->execute([$eventRoleId]);

            if ($existing && $existing['status'] === 'rejected') {
                $updReg = $pdo->prepare(
                    'UPDATE registrations
                     SET event_role_id = ?, note = ?, status = "approved", check_in_at = NULL, verified_by = NULL, verified_at = NULL, hours_earned = 0, created_at = NOW()
                     WHERE id = ?'
                );
                $updReg->execute([$eventRoleId, $note, (int)$existing['id']]);
                $regId = (int)$existing['id'];
            } else {
                $ins = $pdo->prepare(
                    'INSERT INTO registrations (user_id, event_id, event_role_id, note, status)
                     VALUES (?, ?, ?, ?, "approved")'
                );
                $ins->execute([$userId, $eventId, $eventRoleId, $note]);
                $regId = (int)$pdo->lastInsertId();
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        Database::logActivity(
            $pdo,
            $userId,
            'registration.created',
            'registration',
            $regId,
            "{$user['name']} mendaftar sebagai {$role['role_name']} di \"{$event['title']}\""
        );

        Response::json([
            'ok' => true,
            'user' => Auth::fetchUserProfile($pdo, $userId),
            'events' => EventController::fetchPublishedEvents($pdo, $userId),
        ], 201);
    }

    public static function unregisterEvent(PDO $pdo, array $body): void
    {
        $user = Auth::requireRoles($pdo, ['volunteer']);
        $userId = (int)$user['id'];
        $eventId = (int)($body['eventId'] ?? 0);

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'SELECT id, event_role_id, status FROM registrations WHERE user_id = ? AND event_id = ? FOR UPDATE'
            );
            $stmt->execute([$userId, $eventId]);
            $reg = $stmt->fetch();

            if (!$reg) {
                $pdo->rollBack();
                Response::error('Pendaftaran tidak ditemukan.', 404);
            }
            if ($reg['status'] === 'completed') {
                $pdo->rollBack();
                Response::error('Kegiatan yang sudah selesai dan tersertifikasi tidak dapat dibatalkan.', 409);
            }

            $pdo->prepare('DELETE FROM registrations WHERE id = ?')->execute([(int)$reg['id']]);
            if ($reg['status'] !== 'rejected') {
                $pdo->prepare('UPDATE event_roles SET filled_count = GREATEST(0, filled_count - 1) WHERE id = ?')
                    ->execute([(int)$reg['event_role_id']]);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        Response::json([
            'ok' => true,
            'user' => Auth::fetchUserProfile($pdo, $userId),
            'events' => EventController::fetchPublishedEvents($pdo, $userId),
        ]);
    }

    /**
     * Volunteer Day-Of Check-In using Coordinator's Session Check-In Code
     */
    public static function checkInWithCode(PDO $pdo, array $body): void
    {
        $user = Auth::requireRoles($pdo, ['volunteer']);
        $userId = (int)$user['id'];
        $eventId = (int)($body['eventId'] ?? 0);
        $code = strtoupper(trim((string)($body['code'] ?? '')));

        if ($code === '') {
            Response::error('Masukkan kode sesi check-in dari koordinator lapangan.', 422);
        }

        $stmt = $pdo->prepare(
            'SELECT r.id AS reg_id, r.status, e.title, e.checkin_code
             FROM registrations r
             JOIN events e ON e.id = r.event_id
             WHERE r.user_id = ? AND r.event_id = ?'
        );
        $stmt->execute([$userId, $eventId]);
        $row = $stmt->fetch();

        if (!$row) {
            Response::error('Anda tidak terdaftar pada kegiatan ini.', 404);
        }
        if ($row['status'] === 'completed') {
            Response::error('Kehadiran Anda sudah diverifikasi selesai.', 409);
        }
        if ($row['status'] === 'checked_in') {
            Response::error('Anda sudah tercatat check-in. Menunggu validasi akhir koordinator.', 409);
        }
        if (strtoupper((string)$row['checkin_code']) !== $code) {
            Response::error('Kode sesi check-in tidak cocok. Periksa kembali kode dari koordinator hari-H.', 422);
        }

        $pdo->prepare(
            'UPDATE registrations SET status = "checked_in", check_in_at = NOW() WHERE id = ?'
        )->execute([(int)$row['reg_id']]);

        Database::logActivity(
            $pdo,
            $userId,
            'attendance.checked_in',
            'registration',
            (int)$row['reg_id'],
            "{$user['name']} melakukan check-in hari-H pada \"{$row['title']}\""
        );

        Response::json([
            'ok' => true,
            'user' => Auth::fetchUserProfile($pdo, $userId),
            'events' => EventController::fetchPublishedEvents($pdo, $userId),
        ]);
    }

    /**
     * Organizer/Admin validates participant attendance & auto-generates verifiable E-Certificate
     */
    public static function verifyAttendance(PDO $pdo, array $body): void
    {
        $actor = Auth::requireRoles($pdo, ['organizer', 'admin']);
        $actorId = (int)$actor['id'];
        $regId = (int)($body['registrationId'] ?? 0);
        $org = $actor['account_type'] === 'organizer' ? Auth::getUserOrganization($pdo, $actorId) : null;

        $certCode = self::verifySingleRegistration($pdo, $regId, $actor, $org);

        Response::json([
            'ok' => true,
            'certificateCode' => $certCode,
        ]);
    }

    /**
     * Bulk verify all checked-in (or approved) participants of an event & auto-generate certificates
     */
    public static function bulkVerifyAttendance(PDO $pdo, array $body): void
    {
        $actor = Auth::requireRoles($pdo, ['organizer', 'admin']);
        $actorId = (int)$actor['id'];
        $eventId = (int)($body['eventId'] ?? 0);
        $includeApproved = !empty($body['includeApproved']);
        $org = $actor['account_type'] === 'organizer' ? Auth::getUserOrganization($pdo, $actorId) : null;

        $evStmt = $pdo->prepare(
            'SELECT e.id, e.created_by, o.user_id AS org_owner_id
             FROM events e
             JOIN organizations o ON o.id = e.organization_id
             WHERE e.id = ?'
        );
        $evStmt->execute([$eventId]);
        $ev = $evStmt->fetch();
        $owns = $ev && ((int)$ev['org_owner_id'] === $actorId || (int)$ev['created_by'] === $actorId);
        if (!$ev || ($actor['account_type'] !== 'admin' && !$owns)) {
            Response::error('Kegiatan tidak ditemukan.', 404);
        }

        $statuses = $includeApproved ? ['checked_in', 'approved'] : ['checked_in'];
        $in = implode(',', array_fill(0, count($statuses), '?'));
        $stmt = $pdo->prepare("SELECT id FROM registrations WHERE event_id = ? AND status IN ({$in})");
        $stmt->execute(array_merge([$eventId], $statuses));
        $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $count = 0;
        foreach ($ids as $rid) {
            self::verifySingleRegistration($pdo, (int)$rid, $actor, $org);
            $count++;
        }

        Response::json(['ok' => true, 'verifiedCount' => $count]);
    }

    public static function rejectParticipant(PDO $pdo, array $body): void
    {
        $actor = Auth::requireRoles($pdo, ['organizer', 'admin']);
        $regId = (int)($body['registrationId'] ?? 0);
        $org = $actor['account_type'] === 'organizer' ? Auth::getUserOrganization($pdo, (int)$actor['id']) : null;

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'SELECT r.*, e.created_by, o.user_id AS org_owner_id
                 FROM registrations r
                 JOIN events e ON e.id = r.event_id
                 JOIN organizations o ON o.id = e.organization_id
                 WHERE r.id = ? FOR UPDATE'
            );
            $stmt->execute([$regId]);
            $reg = $stmt->fetch();
            $owns = $reg && ((int)$reg['org_owner_id'] === (int)$actor['id'] || (int)$reg['created_by'] === (int)$actor['id']);

            if (!$reg || ($actor['account_type'] !== 'admin' && !$owns)) {
                $pdo->rollBack();
                Response::error('Pendaftaran tidak ditemukan.', 404);
            }
            if ($reg['status'] === 'completed') {
                $pdo->rollBack();
                Response::error('Relawan yang sudah tersertifikasi tidak dapat ditolak.', 409);
            }

            if ($reg['status'] !== 'rejected') {
                $pdo->prepare('UPDATE registrations SET status = "rejected" WHERE id = ?')->execute([$regId]);
                $pdo->prepare('UPDATE event_roles SET filled_count = GREATEST(0, filled_count - 1) WHERE id = ?')
                    ->execute([(int)$reg['event_role_id']]);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }

        Response::json(['ok' => true]);
    }

    private static function verifySingleRegistration(PDO $pdo, int $regId, array $actor, ?array $org): string
    {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'SELECT r.*, e.hours, e.title AS event_title, e.organization_id, e.created_by,
                        o.user_id AS org_owner_id,
                        er.role_name, er.shift_label,
                        u.name AS volunteer_name
                 FROM registrations r
                 JOIN events e ON e.id = r.event_id
                 JOIN organizations o ON o.id = e.organization_id
                 JOIN event_roles er ON er.id = r.event_role_id
                 JOIN users u ON u.id = r.user_id
                 WHERE r.id = ? FOR UPDATE'
            );
            $stmt->execute([$regId]);
            $reg = $stmt->fetch();

            if (!$reg) {
                $pdo->rollBack();
                Response::error('Data pendaftaran tidak ditemukan.', 404);
            }
            $owns = (int)$reg['org_owner_id'] === (int)$actor['id'] || (int)$reg['created_by'] === (int)$actor['id'];
            if ($actor['account_type'] !== 'admin' && !$owns) {
                $pdo->rollBack();
                Response::error('Anda tidak berwenang memverifikasi peserta kegiatan ini.', 403);
            }
            if ($reg['status'] === 'completed') {
                $existingCert = $pdo->prepare('SELECT certificate_code FROM certificates WHERE registration_id = ?');
                $existingCert->execute([$regId]);
                $pdo->commit();
                return (string)($existingCert->fetchColumn() ?: '');
            }

            $hours = (int)$reg['hours'];
            $certCode = sprintf('AK-%04d-%04d-%04d', (int)date('Y'), (int)$reg['event_id'], (int)$reg['user_id']);
            $hashPayload = implode('|', [$certCode, $reg['user_id'], $reg['event_id'], $reg['organization_id'], $hours, date('c')]);
            $verificationHash = hash('sha256', $hashPayload);

            $pdo->prepare(
                'UPDATE registrations
                 SET status = "completed",
                     check_in_at = COALESCE(check_in_at, NOW()),
                     verified_by = ?,
                     verified_at = NOW(),
                     hours_earned = ?
                 WHERE id = ?'
            )->execute([(int)$actor['id'], $hours, $regId]);

            $pdo->prepare(
                'INSERT INTO certificates (registration_id, user_id, event_id, organization_id, certificate_code, verification_hash, role_name, shift_label, hours_earned)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE hours_earned = VALUES(hours_earned)'
            )->execute([
                $regId,
                (int)$reg['user_id'],
                (int)$reg['event_id'],
                (int)$reg['organization_id'],
                $certCode,
                $verificationHash,
                $reg['role_name'],
                $reg['shift_label'],
                $hours,
            ]);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }

        Database::logActivity(
            $pdo,
            (int)$actor['id'],
            'attendance.verified',
            'certificate',
            $regId,
            "Memvalidasi kehadiran {$reg['volunteer_name']} & menerbitkan E-Sertifikat {$certCode}"
        );

        return $certCode;
    }
}
