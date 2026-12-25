<?php
declare(strict_types=1);

class Auth
{
    public static function currentUserId(): ?int
    {
        $id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
        return $id > 0 ? $id : null;
    }

    public static function requireUser(PDO $pdo): array
    {
        $userId = self::currentUserId();
        if (!$userId) {
            Response::error('Silakan masuk terlebih dahulu.', 401);
        }

        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        $user = $stmt->fetch();

        if (!$user) {
            unset($_SESSION['user_id']);
            Response::error('Sesi berakhir. Silakan masuk kembali.', 401);
        }

        return $user;
    }

    public static function requireRoles(PDO $pdo, array $roles): array
    {
        $user = self::requireUser($pdo);
        if (!in_array($user['account_type'], $roles, true)) {
            Response::error('Anda tidak memiliki izin untuk mengakses fitur ini.', 403);
        }
        return $user;
    }

    public static function getUserOrganization(PDO $pdo, int $userId): ?array
    {
        $stmt = $pdo->prepare('SELECT * FROM organizations WHERE user_id = ? LIMIT 1');
        $stmt->execute([$userId]);
        $org = $stmt->fetch();
        return $org ?: null;
    }

    public static function fetchUserProfile(PDO $pdo, int $userId): ?array
    {
        $stmt = $pdo->prepare(
            'SELECT id, name, email, city, bio, role, account_type, monthly_goal, interests, skills, notifications, created_at
             FROM users WHERE id = ?'
        );
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        if (!$user) {
            return null;
        }

        $statsStmt = $pdo->prepare(
            'SELECT
                COUNT(*) AS events_joined,
                COALESCE(SUM(CASE WHEN r.status = "completed" THEN r.hours_earned ELSE 0 END), 0) AS verified_hours,
                COALESCE(SUM(e.hours), 0) AS committed_hours,
                COALESCE(SUM(CASE WHEN r.status = "completed" THEN 1 ELSE 0 END), 0) AS completed_count,
                COALESCE(SUM(CASE WHEN r.status = "checked_in" THEN 1 ELSE 0 END), 0) AS checked_in_count
             FROM registrations r
             JOIN events e ON e.id = r.event_id
             WHERE r.user_id = ? AND r.status != "rejected"'
        );
        $statsStmt->execute([$userId]);
        $stats = $statsStmt->fetch() ?: [];

        $catStmt = $pdo->prepare(
            'SELECT e.category, COALESCE(SUM(r.hours_earned), 0) AS hours, COUNT(*) AS count
             FROM registrations r
             JOIN events e ON e.id = r.event_id
             WHERE r.user_id = ? AND r.status = "completed"
             GROUP BY e.category'
        );
        $catStmt->execute([$userId]);
        $hoursByCategory = [];
        foreach ($catStmt->fetchAll() as $row) {
            $hoursByCategory[$row['category']] = [
                'hours' => (int)$row['hours'],
                'count' => (int)$row['count'],
            ];
        }

        $certStmt = $pdo->prepare('SELECT COUNT(*) AS cnt FROM certificates WHERE user_id = ?');
        $certStmt->execute([$userId]);
        $certCount = (int)($certStmt->fetch()['cnt'] ?? 0);

        $interests = json_decode((string)($user['interests'] ?? '[]'), true);
        if (!is_array($interests)) $interests = [];
        $skills = json_decode((string)($user['skills'] ?? '[]'), true);
        if (!is_array($skills)) $skills = [];

        $org = null;
        if ($user['account_type'] === 'organizer') {
            $orgRow = self::getUserOrganization($pdo, $userId);
            if ($orgRow) {
                $org = [
                    'id' => (int)$orgRow['id'],
                    'name' => $orgRow['name'],
                    'slug' => $orgRow['slug'],
                    'category' => $orgRow['category'],
                    'city' => $orgRow['city'],
                    'legalNumber' => $orgRow['legal_number'],
                    'description' => $orgRow['description'],
                    'website' => $orgRow['website'],
                    'verificationStatus' => $orgRow['verification_status'],
                    'rejectionReason' => $orgRow['rejection_reason'],
                    'logoColor' => $orgRow['logo_color'],
                    'verifiedAt' => $orgRow['verified_at'],
                ];
            }
        }

        return [
            'id' => (int)$user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'city' => $user['city'],
            'bio' => $user['bio'] ?? '',
            'role' => $user['role'],
            'accountType' => $user['account_type'],
            'monthlyGoal' => (int)$user['monthly_goal'],
            'interests' => $interests,
            'skills' => $skills,
            'notifications' => (bool)$user['notifications'],
            'eventsJoined' => (int)($stats['events_joined'] ?? 0),
            'totalHours' => (int)($stats['verified_hours'] ?? 0),
            'committedHours' => (int)($stats['committed_hours'] ?? 0),
            'completedCount' => (int)($stats['completed_count'] ?? 0),
            'checkedInCount' => (int)($stats['checked_in_count'] ?? 0),
            'certificatesCount' => $certCount,
            'hoursByCategory' => $hoursByCategory,
            'organization' => $org,
            'isLoggedIn' => true,
        ];
    }
}
