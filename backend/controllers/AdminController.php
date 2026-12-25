<?php
declare(strict_types=1);

class AdminController
{
    public static function overview(PDO $pdo): void
    {
        Auth::requireRoles($pdo, ['admin']);

        // KPI metrics
        $kpis = [
            'totalOrganizations' => (int)$pdo->query('SELECT COUNT(*) FROM organizations')->fetchColumn(),
            'verifiedOrganizations' => (int)$pdo->query("SELECT COUNT(*) FROM organizations WHERE verification_status = 'verified'")->fetchColumn(),
            'pendingOrganizations' => (int)$pdo->query("SELECT COUNT(*) FROM organizations WHERE verification_status = 'pending'")->fetchColumn(),
            'totalEvents' => (int)$pdo->query('SELECT COUNT(*) FROM events')->fetchColumn(),
            'publishedEvents' => (int)$pdo->query("SELECT COUNT(*) FROM events WHERE status = 'published'")->fetchColumn(),
            'pendingEvents' => (int)$pdo->query("SELECT COUNT(*) FROM events WHERE status = 'pending'")->fetchColumn(),
            'totalVolunteers' => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE account_type = 'volunteer'")->fetchColumn(),
            'totalRegistrations' => (int)$pdo->query("SELECT COUNT(*) FROM registrations WHERE status != 'rejected'")->fetchColumn(),
            'certificatesIssued' => (int)$pdo->query('SELECT COUNT(*) FROM certificates')->fetchColumn(),
            'totalVerifiedHours' => (int)$pdo->query('SELECT COALESCE(SUM(hours_earned), 0) FROM certificates')->fetchColumn(),
        ];

        // Category breakdown
        $categoryStats = $pdo->query(
            'SELECT category, COUNT(*) AS events_count
             FROM events
             WHERE status IN ("published", "completed")
             GROUP BY category
             ORDER BY events_count DESC'
        )->fetchAll();

        // Area breakdown
        $areaStats = $pdo->query(
            'SELECT area, COUNT(*) AS events_count
             FROM events
             WHERE status IN ("published", "completed")
             GROUP BY area
             ORDER BY events_count DESC'
        )->fetchAll();

        // All organizations
        $orgRows = $pdo->query(
            'SELECT o.*, u.name AS pic_name, u.email AS pic_email,
                    (SELECT COUNT(*) FROM events e WHERE e.organization_id = o.id) AS events_count
             FROM organizations o
             LEFT JOIN users u ON u.id = o.user_id
             ORDER BY FIELD(o.verification_status, "pending", "verified", "rejected"), o.created_at DESC'
        )->fetchAll();

        $organizations = array_map(static fn($o) => [
            'id' => (int)$o['id'],
            'name' => $o['name'],
            'category' => $o['category'],
            'city' => $o['city'],
            'legalNumber' => $o['legal_number'],
            'description' => $o['description'],
            'website' => $o['website'],
            'logoColor' => $o['logo_color'],
            'verificationStatus' => $o['verification_status'],
            'rejectionReason' => $o['rejection_reason'],
            'picName' => $o['pic_name'] ?? '-',
            'picEmail' => $o['pic_email'] ?? '-',
            'eventsCount' => (int)$o['events_count'],
            'createdAt' => $o['created_at'],
        ], $orgRows);

        // All events with participants & roles
        $eventRows = $pdo->query(
            'SELECT e.*, o.name AS org_name, o.verification_status AS org_status
             FROM events e
             JOIN organizations o ON o.id = e.organization_id
             ORDER BY FIELD(e.status, "pending", "published", "completed", "rejected"), e.event_date ASC, e.id DESC'
        )->fetchAll();

        $events = [];
        foreach ($eventRows as $ev) {
            $eid = (int)$ev['id'];
            $rolesStmt = $pdo->prepare('SELECT role_name, shift_label, quota, filled_count FROM event_roles WHERE event_id = ?');
            $rolesStmt->execute([$eid]);
            $roles = $rolesStmt->fetchAll();

            $pStmt = $pdo->prepare(
                'SELECT r.id AS registration_id, r.status, r.check_in_at, r.note,
                        u.name, u.email, u.city, er.role_name, er.shift_label, c.certificate_code
                 FROM registrations r
                 JOIN users u ON u.id = r.user_id
                 JOIN event_roles er ON er.id = r.event_role_id
                 LEFT JOIN certificates c ON c.registration_id = r.id
                 WHERE r.event_id = ?
                 ORDER BY r.created_at ASC'
            );
            $pStmt->execute([$eid]);
            $participants = array_map(static fn($p) => [
                'registrationId' => (int)$p['registration_id'],
                'name' => $p['name'],
                'email' => $p['email'],
                'city' => $p['city'],
                'roleName' => $p['role_name'],
                'shiftLabel' => $p['shift_label'],
                'note' => $p['note'] ?? '',
                'status' => $p['status'],
                'checkInAt' => $p['check_in_at'],
                'certificateCode' => $p['certificate_code'],
            ], $pStmt->fetchAll());

            $events[] = [
                'id' => $eid,
                'title' => $ev['title'],
                'category' => $ev['category'],
                'area' => $ev['area'],
                'organizer' => $ev['org_name'],
                'orgVerified' => $ev['org_status'] === 'verified',
                'date' => $ev['event_date'],
                'time' => $ev['event_time'],
                'hours' => (int)$ev['hours'],
                'location' => $ev['location'],
                'description' => $ev['description'],
                'checkinCode' => $ev['checkin_code'],
                'status' => $ev['status'],
                'reviewNote' => $ev['review_note'],
                'roles' => array_map(static fn($r) => [
                    'roleName' => $r['role_name'],
                    'shiftLabel' => $r['shift_label'],
                    'quota' => (int)$r['quota'],
                    'filledCount' => (int)$r['filled_count'],
                ], $roles),
                'participants' => $participants,
            ];
        }

        // Users directory
        $users = array_map(static fn($u) => [
            'id' => (int)$u['id'],
            'name' => $u['name'],
            'email' => $u['email'],
            'city' => $u['city'],
            'accountType' => $u['account_type'],
            'eventsJoined' => (int)$u['events_joined'],
            'verifiedHours' => (int)$u['verified_hours'],
            'createdAt' => $u['created_at'],
        ], $pdo->query(
            'SELECT u.id, u.name, u.email, u.city, u.account_type, u.created_at,
                    (SELECT COUNT(*) FROM registrations r WHERE r.user_id = u.id AND r.status != "rejected") AS events_joined,
                    (SELECT COALESCE(SUM(c.hours_earned), 0) FROM certificates c WHERE c.user_id = u.id) AS verified_hours
             FROM users u
             ORDER BY FIELD(u.account_type, "admin", "organizer", "volunteer"), u.created_at DESC'
        )->fetchAll());

        // Certificates registry
        $certificates = array_map(static fn($c) => [
            'certificateCode' => $c['certificate_code'],
            'volunteerName' => $c['volunteer_name'],
            'eventTitle' => $c['event_title'],
            'organizer' => $c['org_name'],
            'roleName' => $c['role_name'],
            'hoursEarned' => (int)$c['hours_earned'],
            'issuedAt' => $c['issued_at'],
        ], $pdo->query(
            'SELECT c.certificate_code, c.role_name, c.hours_earned, c.issued_at,
                    u.name AS volunteer_name, e.title AS event_title, o.name AS org_name
             FROM certificates c
             JOIN users u ON u.id = c.user_id
             JOIN events e ON e.id = c.event_id
             JOIN organizations o ON o.id = c.organization_id
             ORDER BY c.issued_at DESC
             LIMIT 50'
        )->fetchAll());

        // Recent Activity Logs
        $logs = array_map(static fn($l) => [
            'id' => (int)$l['id'],
            'actorName' => $l['actor_name'] ?? 'Sistem',
            'action' => $l['action'],
            'targetType' => $l['target_type'],
            'summary' => $l['summary'],
            'createdAt' => $l['created_at'],
        ], $pdo->query(
            'SELECT l.*, u.name AS actor_name
             FROM activity_logs l
             LEFT JOIN users u ON u.id = l.actor_id
             ORDER BY l.created_at DESC
             LIMIT 25'
        )->fetchAll());

        Response::json([
            'kpis' => $kpis,
            'categoryStats' => $categoryStats,
            'areaStats' => $areaStats,
            'organizations' => $organizations,
            'events' => $events,
            'users' => $users,
            'certificates' => $certificates,
            'logs' => $logs,
        ]);
    }

    public static function verifyOrganization(PDO $pdo, array $body): void
    {
        $admin = Auth::requireRoles($pdo, ['admin']);
        $orgId = (int)($body['organizationId'] ?? 0);
        $decision = (string)($body['decision'] ?? '');
        $reason = trim((string)($body['reason'] ?? ''));

        if (!in_array($decision, ['verified', 'rejected'], true)) {
            Response::error('Keputusan verifikasi tidak valid.', 422);
        }
        if ($decision === 'rejected' && $reason === '') {
            Response::error('Alasan penolakan wajib diisi.', 422);
        }

        $orgStmt = $pdo->prepare('SELECT id, name FROM organizations WHERE id = ?');
        $orgStmt->execute([$orgId]);
        $org = $orgStmt->fetch();
        if (!$org) {
            Response::error('Organisasi tidak ditemukan.', 404);
        }

        $stmt = $pdo->prepare(
            'UPDATE organizations
             SET verification_status = ?, rejection_reason = ?, verified_by = ?, verified_at = NOW()
             WHERE id = ?'
        );
        $stmt->execute([
            $decision,
            $decision === 'rejected' ? $reason : null,
            (int)$admin['id'],
            $orgId,
        ]);

        $msg = $decision === 'verified'
            ? "Memverifikasi legalitas organisasi \"{$org['name']}\""
            : "Menolak verifikasi organisasi \"{$org['name']}\": {$reason}";
        Database::logActivity($pdo, (int)$admin['id'], "org.{$decision}", 'organization', $orgId, $msg);

        Response::json([
            'ok' => true,
            'organizations' => EventController::fetchPublicOrganizations($pdo),
        ]);
    }

    public static function moderateEvent(PDO $pdo, array $body): void
    {
        $admin = Auth::requireRoles($pdo, ['admin']);
        $eventId = (int)($body['eventId'] ?? 0);
        $decision = (string)($body['decision'] ?? '');
        $reason = trim((string)($body['reason'] ?? ''));

        if (!in_array($decision, ['published', 'rejected'], true)) {
            Response::error('Keputusan moderasi tidak valid.', 422);
        }
        if ($decision === 'rejected' && $reason === '') {
            Response::error('Alasan penolakan kegiatan wajib diisi.', 422);
        }

        $evStmt = $pdo->prepare('SELECT id, title FROM events WHERE id = ?');
        $evStmt->execute([$eventId]);
        $ev = $evStmt->fetch();
        if (!$ev) {
            Response::error('Kegiatan tidak ditemukan.', 404);
        }

        $stmt = $pdo->prepare(
            'UPDATE events
             SET status = ?, review_note = ?, reviewed_by = ?, reviewed_at = NOW()
             WHERE id = ?'
        );
        $stmt->execute([
            $decision,
            $decision === 'rejected' ? $reason : null,
            (int)$admin['id'],
            $eventId,
        ]);

        $msg = $decision === 'published'
            ? "Menyetujui & mempublikasikan kegiatan \"{$ev['title']}\""
            : "Menolak kegiatan \"{$ev['title']}\": {$reason}";
        Database::logActivity($pdo, (int)$admin['id'], "event.{$decision}", 'event', $eventId, $msg);

        Response::json([
            'ok' => true,
            'events' => EventController::fetchPublishedEvents($pdo, (int)$admin['id']),
        ]);
    }
}
