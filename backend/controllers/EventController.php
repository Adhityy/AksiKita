<?php
declare(strict_types=1);

class EventController
{
    public static function fetchPublishedEvents(PDO $pdo, ?int $userId): array
    {
        $userProfile = null;
        if ($userId) {
            $uStmt = $pdo->prepare('SELECT city, interests, skills FROM users WHERE id = ?');
            $uStmt->execute([$userId]);
            $uRow = $uStmt->fetch();
            if ($uRow) {
                $userProfile = [
                    'city' => $uRow['city'],
                    'interests' => json_decode((string)($uRow['interests'] ?? '[]'), true) ?: [],
                    'skills' => json_decode((string)($uRow['skills'] ?? '[]'), true) ?: [],
                ];
            }
        }

        $uid = $userId ?? 0;
        $sql = 'SELECT e.*,
                       o.name AS org_name, o.slug AS org_slug, o.verification_status AS org_status,
                       o.logo_color AS org_color, o.category AS org_category, o.city AS org_city,
                       r.id AS reg_id, r.event_role_id AS reg_role_id, r.note AS reg_note,
                       r.status AS reg_status, r.check_in_at, r.hours_earned AS reg_hours_earned,
                       er_sel.role_name AS selected_role_name, er_sel.shift_label AS selected_shift_label,
                       c.certificate_code, c.verification_hash,
                       b.id AS bm_id,
                       rev_me.id AS my_review_id, rev_me.rating AS my_review_rating
                FROM events e
                JOIN organizations o ON o.id = e.organization_id
                LEFT JOIN registrations r ON r.event_id = e.id AND r.user_id = ?
                LEFT JOIN event_roles er_sel ON er_sel.id = r.event_role_id
                LEFT JOIN certificates c ON c.registration_id = r.id
                LEFT JOIN bookmarks b ON b.event_id = e.id AND b.user_id = ?
                LEFT JOIN reviews rev_me ON rev_me.event_id = e.id AND rev_me.user_id = ?
                WHERE e.status IN ("published", "completed")
                ORDER BY FIELD(e.status, "published", "completed"), e.featured DESC, e.event_date ASC, e.id DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$uid, $uid, $uid]);
        $eventRows = $stmt->fetchAll();

        if (!$eventRows) {
            return [];
        }

        $eventIds = array_map(static fn($r) => (int)$r['id'], $eventRows);
        $placeholders = implode(',', array_fill(0, count($eventIds), '?'));

        // Fetch roles/shifts for all events in one query
        $rolesStmt = $pdo->prepare(
            "SELECT * FROM event_roles WHERE event_id IN ({$placeholders}) ORDER BY id ASC"
        );
        $rolesStmt->execute($eventIds);
        $rolesByEvent = [];
        foreach ($rolesStmt->fetchAll() as $role) {
            $eid = (int)$role['event_id'];
            $quota = (int)$role['quota'];
            $filled = (int)$role['filled_count'];
            $rolesByEvent[$eid][] = [
                'id' => (int)$role['id'],
                'roleName' => $role['role_name'],
                'shiftLabel' => $role['shift_label'],
                'description' => $role['description'] ?? '',
                'quota' => $quota,
                'filledCount' => $filled,
                'remainingSlots' => max(0, $quota - $filled),
            ];
        }

        // Fetch reviews for all events in one query
        $revStmt = $pdo->prepare(
            "SELECT rev.id, rev.event_id, rev.rating, rev.comment, rev.created_at, u.name AS user_name, u.city AS user_city
             FROM reviews rev
             JOIN users u ON u.id = rev.user_id
             WHERE rev.event_id IN ({$placeholders})
             ORDER BY rev.created_at DESC"
        );
        $revStmt->execute($eventIds);
        $reviewsByEvent = [];
        foreach ($revStmt->fetchAll() as $rev) {
            $eid = (int)$rev['event_id'];
            $reviewsByEvent[$eid][] = [
                'id' => (int)$rev['id'],
                'userName' => $rev['user_name'],
                'userCity' => $rev['user_city'],
                'rating' => (int)$rev['rating'],
                'comment' => $rev['comment'],
                'createdAt' => $rev['created_at'],
            ];
        }

        return array_map(static function (array $row) use ($rolesByEvent, $reviewsByEvent, $userProfile): array {
            $eid = (int)$row['id'];
            $roles = $rolesByEvent[$eid] ?? [];
            $totalSlots = 0;
            $filledSlots = 0;
            foreach ($roles as $role) {
                $totalSlots += $role['quota'];
                $filledSlots += $role['filledCount'];
            }
            $availableSlots = max(0, $totalSlots - $filledSlots);

            $reviews = $reviewsByEvent[$eid] ?? [];
            $reviewsCount = count($reviews);
            $avgRating = $reviewsCount > 0
                ? round(array_sum(array_column($reviews, 'rating')) / $reviewsCount, 1)
                : null;

            $reqSkills = json_decode((string)($row['required_skills'] ?? '[]'), true);
            if (!is_array($reqSkills)) $reqSkills = [];

            // Smart Matching Score (0-100) based on Interests, Skills, and Area
            $matchScore = 0;
            $matchReasons = [];
            if ($userProfile) {
                if (in_array($row['category'], $userProfile['interests'], true)) {
                    $matchScore += 45;
                    $matchReasons[] = 'Sesuai minat isu ' . $row['category'];
                }
                $sharedSkills = array_values(array_intersect($reqSkills, $userProfile['skills']));
                if (count($sharedSkills) > 0) {
                    $skillBoost = min(40, count($sharedSkills) * 20);
                    $matchScore += $skillBoost;
                    $matchReasons[] = 'Cocok dengan keahlian: ' . implode(', ', array_slice($sharedSkills, 0, 2));
                }
                if (strcasecmp((string)$row['area'], (string)$userProfile['city']) === 0) {
                    $matchScore += 15;
                    $matchReasons[] = 'Di wilayahmu (' . $row['area'] . ')';
                }
            }

            return [
                'id' => $eid,
                'title' => $row['title'],
                'category' => $row['category'],
                'area' => $row['area'],
                'organizer' => $row['org_name'],
                'organization' => [
                    'id' => (int)$row['organization_id'],
                    'name' => $row['org_name'],
                    'slug' => $row['org_slug'],
                    'verified' => $row['org_status'] === 'verified',
                    'logoColor' => $row['org_color'],
                    'category' => $row['org_category'],
                    'city' => $row['org_city'],
                ],
                'date' => $row['event_date'],
                'time' => $row['event_time'],
                'hours' => (int)$row['hours'],
                'location' => $row['location'],
                'latitude' => (float)$row['latitude'],
                'longitude' => (float)$row['longitude'],
                'description' => $row['description'] ?? '',
                'image' => $row['image'],
                'requiredSkills' => $reqSkills,
                'featured' => (bool)$row['featured'],
                'status' => $row['status'],
                'roles' => $roles,
                'totalSlots' => $totalSlots,
                'filledSlots' => $filledSlots,
                'slots' => $availableSlots,
                'matchScore' => $matchScore,
                'matchReasons' => $matchReasons,
                'averageRating' => $avgRating,
                'reviewsCount' => $reviewsCount,
                'reviews' => array_slice($reviews, 0, 6),
                'registered' => $row['reg_id'] !== null && $row['reg_status'] !== 'rejected',
                'registrationId' => $row['reg_id'] ? (int)$row['reg_id'] : null,
                'regStatus' => $row['reg_status'] ?? null,
                'selectedRoleId' => $row['reg_role_id'] ? (int)$row['reg_role_id'] : null,
                'selectedRole' => $row['selected_role_name'] ?? null,
                'selectedShift' => $row['selected_shift_label'] ?? null,
                'note' => $row['reg_note'] ?? '',
                'checkInAt' => $row['check_in_at'] ?? null,
                'hoursEarned' => (int)($row['reg_hours_earned'] ?? 0),
                'certificateCode' => $row['certificate_code'] ?? null,
                'verificationHash' => $row['verification_hash'] ?? null,
                'hasReviewed' => $row['my_review_id'] !== null,
                'myReviewRating' => $row['my_review_rating'] ? (int)$row['my_review_rating'] : null,
                'saved' => $row['bm_id'] !== null,
            ];
        }, $eventRows);
    }

    public static function fetchPublicOrganizations(PDO $pdo): array
    {
        $sql = 'SELECT o.id, o.name, o.slug, o.category, o.city, o.legal_number, o.description,
                       o.website, o.logo_color, o.verification_status, o.verified_at,
                       (SELECT COUNT(*) FROM events e WHERE e.organization_id = o.id AND e.status IN ("published", "completed")) AS events_count,
                       (SELECT COUNT(*) FROM registrations r JOIN events e2 ON e2.id = r.event_id WHERE e2.organization_id = o.id AND r.status != "rejected") AS volunteers_count,
                       (SELECT ROUND(AVG(rev.rating), 1) FROM reviews rev JOIN events e3 ON e3.id = rev.event_id WHERE e3.organization_id = o.id) AS avg_rating
                FROM organizations o
                WHERE o.verification_status = "verified"
                ORDER BY events_count DESC, o.name ASC';

        return array_map(static function (array $row): array {
            return [
                'id' => (int)$row['id'],
                'name' => $row['name'],
                'slug' => $row['slug'],
                'category' => $row['category'],
                'city' => $row['city'],
                'legalNumber' => $row['legal_number'],
                'description' => $row['description'] ?? '',
                'website' => $row['website'] ?? '',
                'logoColor' => $row['logo_color'],
                'verified' => true,
                'verifiedAt' => $row['verified_at'],
                'eventsCount' => (int)$row['events_count'],
                'volunteersCount' => (int)$row['volunteers_count'],
                'avgRating' => $row['avg_rating'] !== null ? (float)$row['avg_rating'] : null,
            ];
        }, $pdo->query($sql)->fetchAll());
    }

    public static function toggleBookmark(PDO $pdo, array $body): void
    {
        $user = Auth::requireUser($pdo);
        $userId = (int)$user['id'];
        $eventId = (int)($body['eventId'] ?? 0);

        $check = $pdo->prepare('SELECT id FROM bookmarks WHERE user_id = ? AND event_id = ?');
        $check->execute([$userId, $eventId]);
        $existing = $check->fetch();

        if ($existing) {
            $pdo->prepare('DELETE FROM bookmarks WHERE id = ?')->execute([$existing['id']]);
            $saved = false;
        } else {
            $pdo->prepare('INSERT INTO bookmarks (user_id, event_id) VALUES (?, ?)')->execute([$userId, $eventId]);
            $saved = true;
        }

        Response::json([
            'saved' => $saved,
            'events' => self::fetchPublishedEvents($pdo, $userId),
        ]);
    }

    public static function myHostedEvents(PDO $pdo): void
    {
        $user = Auth::requireRoles($pdo, ['organizer']);
        $userId = (int)$user['id'];
        $org = Auth::getUserOrganization($pdo, $userId);
        if (!$org) {
            Response::json(['hosted' => [], 'organization' => null]);
        }

        $stmt = $pdo->prepare(
            'SELECT e.*
             FROM events e
             JOIN organizations o ON o.id = e.organization_id
             WHERE o.user_id = ? OR e.created_by = ?
             ORDER BY FIELD(e.status, "published", "pending", "completed", "rejected"), e.event_date ASC, e.id DESC'
        );
        $stmt->execute([$userId, $userId]);
        $events = $stmt->fetchAll();

        $result = [];
        foreach ($events as $ev) {
            $eid = (int)$ev['id'];

            $rolesStmt = $pdo->prepare('SELECT * FROM event_roles WHERE event_id = ? ORDER BY id ASC');
            $rolesStmt->execute([$eid]);
            $roles = array_map(static fn($r) => [
                'id' => (int)$r['id'],
                'roleName' => $r['role_name'],
                'shiftLabel' => $r['shift_label'],
                'description' => $r['description'] ?? '',
                'quota' => (int)$r['quota'],
                'filledCount' => (int)$r['filled_count'],
                'remainingSlots' => max(0, (int)$r['quota'] - (int)$r['filled_count']),
            ], $rolesStmt->fetchAll());

            $pStmt = $pdo->prepare(
                'SELECT r.id AS registration_id, r.note, r.status, r.check_in_at, r.verified_at, r.hours_earned, r.created_at,
                        u.id AS user_id, u.name, u.email, u.city,
                        er.role_name, er.shift_label,
                        c.certificate_code
                 FROM registrations r
                 JOIN users u ON u.id = r.user_id
                 JOIN event_roles er ON er.id = r.event_role_id
                 LEFT JOIN certificates c ON c.registration_id = r.id
                 WHERE r.event_id = ?
                 ORDER BY FIELD(r.status, "checked_in", "pending", "approved", "completed", "rejected"), r.created_at ASC'
            );
            $pStmt->execute([$eid]);
            $participants = array_map(static fn($p) => [
                'registrationId' => (int)$p['registration_id'],
                'userId' => (int)$p['user_id'],
                'name' => $p['name'],
                'email' => $p['email'],
                'city' => $p['city'],
                'roleName' => $p['role_name'],
                'shiftLabel' => $p['shift_label'],
                'note' => $p['note'] ?? '',
                'status' => $p['status'],
                'checkInAt' => $p['check_in_at'],
                'verifiedAt' => $p['verified_at'],
                'hoursEarned' => (int)$p['hours_earned'],
                'certificateCode' => $p['certificate_code'],
            ], $pStmt->fetchAll());

            $totalSlots = array_sum(array_column($roles, 'quota'));
            $filledSlots = array_sum(array_column($roles, 'filledCount'));

            $result[] = [
                'id' => $eid,
                'title' => $ev['title'],
                'category' => $ev['category'],
                'area' => $ev['area'],
                'date' => $ev['event_date'],
                'time' => $ev['event_time'],
                'hours' => (int)$ev['hours'],
                'location' => $ev['location'],
                'latitude' => (float)$ev['latitude'],
                'longitude' => (float)$ev['longitude'],
                'description' => $ev['description'] ?? '',
                'image' => $ev['image'],
                'requiredSkills' => json_decode((string)($ev['required_skills'] ?? '[]'), true) ?: [],
                'checkinCode' => $ev['checkin_code'],
                'status' => $ev['status'],
                'reviewNote' => $ev['review_note'],
                'totalSlots' => $totalSlots,
                'filledSlots' => $filledSlots,
                'roles' => $roles,
                'participants' => $participants,
            ];
        }

        Response::json(['hosted' => $result]);
    }

    public static function createEvent(PDO $pdo, array $body): void
    {
        $user = Auth::requireRoles($pdo, ['organizer']);
        $userId = (int)$user['id'];
        $org = Auth::getUserOrganization($pdo, $userId);

        if (!$org) {
            Response::error('Profil organisasi belum terdaftar.', 403);
        }
        if ($org['verification_status'] !== 'verified') {
            Response::error('Organisasi Anda masih menunggu verifikasi Admin sebelum dapat mempublikasikan kegiatan.', 403);
        }

        $title = trim((string)($body['title'] ?? ''));
        $category = (string)($body['category'] ?? 'Lingkungan');
        $area = (string)($body['area'] ?? 'Jakarta');
        $date = (string)($body['date'] ?? date('Y-m-d', strtotime('+7 days')));
        $time = trim((string)($body['time'] ?? '08:00 - 12:00 WIB'));
        $hours = max(1, min(24, (int)($body['hours'] ?? 4)));
        $location = trim((string)($body['location'] ?? ''));
        $lat = (float)($body['latitude'] ?? self::defaultCoordsForArea($area)[0]);
        $lng = (float)($body['longitude'] ?? self::defaultCoordsForArea($area)[1]);
        $description = trim((string)($body['description'] ?? ''));
        $image = trim((string)($body['image'] ?? ''));
        $requiredSkills = is_array($body['requiredSkills'] ?? null) ? array_values($body['requiredSkills']) : ['Koordinasi Lapangan'];
        $rolesInput = is_array($body['roles'] ?? null) ? $body['roles'] : [];

        $allowedCats = ['Lingkungan', 'Pendidikan', 'Kesehatan', 'Sosial'];
        $allowedAreas = ['Jakarta', 'Bogor', 'Depok', 'Tangerang', 'Bekasi'];
        if (!in_array($category, $allowedCats, true)) $category = 'Lingkungan';
        if (!in_array($area, $allowedAreas, true)) $area = 'Jakarta';

        if (mb_strlen($title) < 6 || $location === '' || mb_strlen($description) < 15) {
            Response::error('Judul (min. 6 karakter), lokasi, dan deskripsi (min. 15 karakter) wajib diisi.', 422);
        }

        if ($image === '') {
            $image = self::defaultImageForCategory($category);
        }

        if (count($rolesInput) === 0) {
            $rolesInput = [[
                'roleName' => 'Relawan Lapangan',
                'shiftLabel' => "Shift Penuh ({$time})",
                'description' => 'Mendukung pelaksanaan utama kegiatan di lapangan',
                'quota' => max(5, (int)($body['slots'] ?? 25)),
            ]];
        }

        $checkinCode = self::generateCheckinCode($category);

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO events (organization_id, created_by, title, category, area, event_date, event_time, hours, location, latitude, longitude, description, image, required_skills, checkin_code, featured, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, "pending")'
            );
            $stmt->execute([
                (int)$org['id'],
                $userId,
                $title,
                $category,
                $area,
                $date,
                $time,
                $hours,
                $location,
                $lat,
                $lng,
                $description,
                $image,
                json_encode($requiredSkills, JSON_UNESCAPED_UNICODE),
                $checkinCode,
            ]);
            $eventId = (int)$pdo->lastInsertId();

            $roleStmt = $pdo->prepare(
                'INSERT INTO event_roles (event_id, role_name, shift_label, description, quota, filled_count)
                 VALUES (?, ?, ?, ?, ?, 0)'
            );
            $insertedRoles = 0;
            foreach ($rolesInput as $r) {
                $rName = trim((string)($r['roleName'] ?? ''));
                if ($rName === '') continue;
                $rShift = trim((string)($r['shiftLabel'] ?? "Shift Penuh ({$time})"));
                $rDesc = trim((string)($r['description'] ?? ''));
                $rQuota = max(1, min(300, (int)($r['quota'] ?? 15)));
                $roleStmt->execute([$eventId, $rName, $rShift, $rDesc, $rQuota]);
                $insertedRoles++;
            }
            if ($insertedRoles === 0) {
                $roleStmt->execute([$eventId, 'Relawan Lapangan', "Shift Penuh ({$time})", 'Mendukung pelaksanaan kegiatan di lapangan', 20]);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        Database::logActivity($pdo, $userId, 'event.submitted', 'event', $eventId, "{$org['name']} mengajukan kegiatan \"{$title}\"");

        Response::json([
            'ok' => true,
            'eventId' => $eventId,
            'checkinCode' => $checkinCode,
            'user' => Auth::fetchUserProfile($pdo, $userId),
            'events' => self::fetchPublishedEvents($pdo, $userId),
        ], 201);
    }

    public static function updateEvent(PDO $pdo, array $body): void
    {
        $user = Auth::requireRoles($pdo, ['organizer']);
        $userId = (int)$user['id'];
        $org = Auth::getUserOrganization($pdo, $userId);
        $eventId = (int)($body['eventId'] ?? 0);

        $check = $pdo->prepare(
            'SELECT e.*
             FROM events e
             JOIN organizations o ON o.id = e.organization_id
             WHERE e.id = ? AND (o.user_id = ? OR e.created_by = ?)'
        );
        $check->execute([$eventId, $userId, $userId]);
        $existing = $check->fetch();
        if (!$existing) {
            Response::error('Kegiatan tidak ditemukan atau bukan milik organisasi Anda.', 404);
        }

        $title = trim((string)($body['title'] ?? $existing['title']));
        $category = (string)($body['category'] ?? $existing['category']);
        $area = (string)($body['area'] ?? $existing['area']);
        $date = (string)($body['date'] ?? $existing['event_date']);
        $time = trim((string)($body['time'] ?? $existing['event_time']));
        $hours = max(1, min(24, (int)($body['hours'] ?? $existing['hours'])));
        $location = trim((string)($body['location'] ?? $existing['location']));
        $lat = (float)($body['latitude'] ?? $existing['latitude']);
        $lng = (float)($body['longitude'] ?? $existing['longitude']);
        $description = trim((string)($body['description'] ?? $existing['description']));
        $image = trim((string)($body['image'] ?? $existing['image']));
        $requiredSkills = is_array($body['requiredSkills'] ?? null) ? array_values($body['requiredSkills']) : json_decode((string)$existing['required_skills'], true);

        if (mb_strlen($title) < 6 || $location === '' || mb_strlen($description) < 15) {
            Response::error('Judul, lokasi, dan deskripsi wajib dilengkapi.', 422);
        }

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'UPDATE events
                 SET title = ?, category = ?, area = ?, event_date = ?, event_time = ?, hours = ?,
                     location = ?, latitude = ?, longitude = ?, description = ?, image = ?, required_skills = ?
                 WHERE id = ?'
            );
            $stmt->execute([
                $title,
                $category,
                $area,
                $date,
                $time,
                $hours,
                $location,
                $lat,
                $lng,
                $description,
                $image !== '' ? $image : self::defaultImageForCategory($category),
                json_encode($requiredSkills ?: [], JSON_UNESCAPED_UNICODE),
                $eventId,
            ]);

            if (is_array($body['roles'] ?? null) && count($body['roles']) > 0) {
                $keptIds = [];
                foreach ($body['roles'] as $r) {
                    $rId = (int)($r['id'] ?? 0);
                    $rName = trim((string)($r['roleName'] ?? ''));
                    if ($rName === '') continue;
                    $rShift = trim((string)($r['shiftLabel'] ?? "Shift Penuh ({$time})"));
                    $rDesc = trim((string)($r['description'] ?? ''));
                    $rQuota = max(1, min(300, (int)($r['quota'] ?? 15)));

                    if ($rId > 0) {
                        $pdo->prepare(
                            'UPDATE event_roles SET role_name = ?, shift_label = ?, description = ?, quota = GREATEST(filled_count, ?)
                             WHERE id = ? AND event_id = ?'
                        )->execute([$rName, $rShift, $rDesc, $rQuota, $rId, $eventId]);
                        $keptIds[] = $rId;
                    } else {
                        $pdo->prepare(
                            'INSERT INTO event_roles (event_id, role_name, shift_label, description, quota, filled_count)
                             VALUES (?, ?, ?, ?, ?, 0)'
                        )->execute([$eventId, $rName, $rShift, $rDesc, $rQuota]);
                        $keptIds[] = (int)$pdo->lastInsertId();
                    }
                }

                // Safely delete removed roles that have zero filled registrations
                if (count($keptIds) > 0) {
                    $inPlaceholders = implode(',', array_fill(0, count($keptIds), '?'));
                    $delParams = array_merge([$eventId], $keptIds);
                    $pdo->prepare(
                        "DELETE FROM event_roles WHERE event_id = ? AND filled_count = 0 AND id NOT IN ({$inPlaceholders})"
                    )->execute($delParams);
                }
            }

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        Response::json([
            'ok' => true,
            'events' => self::fetchPublishedEvents($pdo, $userId),
        ]);
    }

    public static function regenerateCheckinCode(PDO $pdo, array $body): void
    {
        $user = Auth::requireRoles($pdo, ['organizer', 'admin']);
        $userId = (int)$user['id'];
        $eventId = (int)($body['eventId'] ?? 0);

        $stmt = $pdo->prepare(
            'SELECT e.id, e.category, e.created_by, o.user_id AS org_owner_id
             FROM events e
             JOIN organizations o ON o.id = e.organization_id
             WHERE e.id = ?'
        );
        $stmt->execute([$eventId]);
        $ev = $stmt->fetch();
        $owns = $ev && ((int)$ev['org_owner_id'] === $userId || (int)$ev['created_by'] === $userId);
        if (!$ev || ($user['account_type'] !== 'admin' && !$owns)) {
            Response::error('Kegiatan tidak ditemukan.', 404);
        }

        $newCode = self::generateCheckinCode($ev['category']);
        $pdo->prepare('UPDATE events SET checkin_code = ? WHERE id = ?')->execute([$newCode, $eventId]);

        Response::json(['ok' => true, 'checkinCode' => $newCode]);
    }

    public static function completeEvent(PDO $pdo, array $body): void
    {
        $user = Auth::requireRoles($pdo, ['organizer', 'admin']);
        $userId = (int)$user['id'];
        $eventId = (int)($body['eventId'] ?? 0);

        $sql = $user['account_type'] === 'admin'
            ? 'UPDATE events SET status = "completed" WHERE id = ? AND status = "published"'
            : 'UPDATE events e JOIN organizations o ON o.id = e.organization_id
               SET e.status = "completed"
               WHERE e.id = ? AND (o.user_id = ? OR e.created_by = ?) AND e.status = "published"';

        $stmt = $pdo->prepare($sql);
        $params = $user['account_type'] === 'admin' ? [$eventId] : [$eventId, $userId, $userId];
        $stmt->execute($params);

        if ($stmt->rowCount() === 0) {
            Response::error('Kegiatan tidak ditemukan atau sudah selesai.', 409);
        }

        Database::logActivity($pdo, $userId, 'event.completed', 'event', $eventId, "Menandai kegiatan #{$eventId} telah selesai dilaksanakan");
        Response::json(['ok' => true, 'events' => self::fetchPublishedEvents($pdo, $userId)]);
    }

    public static function deleteEvent(PDO $pdo, array $body): void
    {
        $user = Auth::requireRoles($pdo, ['organizer', 'admin']);
        $userId = (int)$user['id'];
        $eventId = (int)($body['eventId'] ?? 0);

        $sql = $user['account_type'] === 'admin'
            ? 'DELETE FROM events WHERE id = ?'
            : 'DELETE e FROM events e JOIN organizations o ON o.id = e.organization_id
               WHERE e.id = ? AND (o.user_id = ? OR e.created_by = ?)';

        $stmt = $pdo->prepare($sql);
        $params = $user['account_type'] === 'admin' ? [$eventId] : [$eventId, $userId, $userId];
        $stmt->execute($params);

        if ($stmt->rowCount() === 0) {
            Response::error('Kegiatan tidak ditemukan.', 404);
        }

        Response::json([
            'ok' => true,
            'events' => self::fetchPublishedEvents($pdo, $userId),
        ]);
    }

    public static function submitReview(PDO $pdo, array $body): void
    {
        $user = Auth::requireRoles($pdo, ['volunteer']);
        $userId = (int)$user['id'];
        $eventId = (int)($body['eventId'] ?? 0);
        $rating = max(1, min(5, (int)($body['rating'] ?? 5)));
        $comment = trim((string)($body['comment'] ?? ''));

        if (mb_strlen($comment) < 8) {
            Response::error('Tuliskan ulasan singkat minimal 8 karakter.', 422);
        }

        $check = $pdo->prepare(
            'SELECT id FROM registrations WHERE user_id = ? AND event_id = ? AND status = "completed"'
        );
        $check->execute([$userId, $eventId]);
        if (!$check->fetch()) {
            Response::error('Hanya relawan yang kehadirannya sudah terverifikasi yang dapat memberi ulasan.', 403);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO reviews (event_id, user_id, rating, comment)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment)'
        );
        $stmt->execute([$eventId, $userId, $rating, $comment]);

        Response::json([
            'ok' => true,
            'events' => self::fetchPublishedEvents($pdo, $userId),
            'organizations' => self::fetchPublicOrganizations($pdo),
        ]);
    }

    private static function generateCheckinCode(string $category): string
    {
        $prefixes = [
            'Lingkungan' => 'ECO',
            'Pendidikan' => 'EDU',
            'Kesehatan' => 'MED',
            'Sosial' => 'SOC',
        ];
        $prefix = $prefixes[$category] ?? 'AKSI';
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $suffix = '';
        for ($i = 0; $i < 4; $i++) {
            $suffix .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return "{$prefix}-{$suffix}";
    }

    private static function defaultCoordsForArea(string $area): array
    {
        return match ($area) {
            'Bogor' => [-6.597147, 106.806039],
            'Depok' => [-6.402484, 106.794241],
            'Tangerang' => [-6.178306, 106.631889],
            'Bekasi' => [-6.238270, 106.975573],
            default => [-6.208763, 106.845599],
        };
    }

    private static function defaultImageForCategory(string $category): string
    {
        return match ($category) {
            'Pendidikan' => 'images/events/coding-depok.jpg',
            'Kesehatan' => 'images/events/donor-pmi.jpg',
            'Sosial' => 'images/hero-2.webp',
            default => 'images/events/tanam-bogor.jpg',
        };
    }
}
