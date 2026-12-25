<?php
declare(strict_types=1);

class AuthController
{
    public static function bootstrap(PDO $pdo): void
    {
        $userId = Auth::currentUserId();
        $user = $userId ? Auth::fetchUserProfile($pdo, $userId) : null;
        if (!$user) {
            unset($_SESSION['user_id']);
            $userId = null;
        }

        Response::json([
            'user' => $user,
            'events' => EventController::fetchPublishedEvents($pdo, $userId),
            'organizations' => EventController::fetchPublicOrganizations($pdo),
            'platformStats' => self::fetchPlatformStats($pdo),
        ]);
    }

    public static function fetchPlatformStats(PDO $pdo): array
    {
        $orgs = (int)$pdo->query("SELECT COUNT(*) FROM organizations WHERE verification_status = 'verified'")->fetchColumn();
        $events = (int)$pdo->query("SELECT COUNT(*) FROM events WHERE status IN ('published', 'completed')")->fetchColumn();
        $volunteers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE account_type = 'volunteer'")->fetchColumn();
        $hours = (int)$pdo->query("SELECT COALESCE(SUM(hours_earned), 0) FROM certificates")->fetchColumn();
        $certs = (int)$pdo->query("SELECT COUNT(*) FROM certificates")->fetchColumn();

        return [
            'verifiedOrganizations' => $orgs,
            'totalEvents' => $events,
            'totalVolunteers' => $volunteers,
            'verifiedHours' => $hours,
            'certificatesIssued' => $certs,
        ];
    }

    public static function login(PDO $pdo, array $body): void
    {
        $email = strtolower(trim((string)($body['email'] ?? '')));
        $password = (string)($body['password'] ?? '');

        if ($email === '' || $password === '') {
            Response::error('Email dan kata sandi wajib diisi.', 422);
        }

        $stmt = $pdo->prepare('SELECT id, password_hash FROM users WHERE LOWER(email) = ? LIMIT 1');
        $stmt->execute([$email]);
        $row = $stmt->fetch();

        if (!$row || !password_verify($password, $row['password_hash'])) {
            Response::error('Email atau kata sandi salah.', 401);
        }

        $userId = (int)$row['id'];
        $_SESSION['user_id'] = $userId;

        Response::json([
            'user' => Auth::fetchUserProfile($pdo, $userId),
            'events' => EventController::fetchPublishedEvents($pdo, $userId),
            'organizations' => EventController::fetchPublicOrganizations($pdo),
            'platformStats' => self::fetchPlatformStats($pdo),
        ]);
    }

    public static function registerVolunteer(PDO $pdo, array $body): void
    {
        $name = trim((string)($body['name'] ?? ''));
        $email = strtolower(trim((string)($body['email'] ?? '')));
        $password = (string)($body['password'] ?? '');
        $city = trim((string)($body['city'] ?? 'Jakarta'));
        $interests = is_array($body['interests'] ?? null) ? array_values($body['interests']) : ['Lingkungan', 'Pendidikan'];
        $skills = is_array($body['skills'] ?? null) ? array_values($body['skills']) : ['Koordinasi Lapangan'];

        if (mb_strlen($name) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            Response::error('Nama, email valid, dan kata sandi minimal 6 karakter wajib diisi.', 422);
        }

        $exists = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = ?');
        $exists->execute([$email]);
        if ($exists->fetch()) {
            Response::error('Email sudah terdaftar. Silakan masuk.', 409);
        }

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare(
            'INSERT INTO users (name, email, password_hash, city, role, account_type, monthly_goal, interests, skills, notifications)
             VALUES (?, ?, ?, ?, ?, "volunteer", 20, ?, ?, 1)'
        );
        $stmt->execute([
            $name,
            $email,
            $hash,
            $city,
            'Relawan Aktif',
            json_encode($interests, JSON_UNESCAPED_UNICODE),
            json_encode($skills, JSON_UNESCAPED_UNICODE),
        ]);

        $userId = (int)$pdo->lastInsertId();
        $_SESSION['user_id'] = $userId;

        Database::logActivity($pdo, $userId, 'user.registered', 'user', $userId, "{$name} bergabung sebagai relawan baru ({$city})");

        Response::json([
            'user' => Auth::fetchUserProfile($pdo, $userId),
            'events' => EventController::fetchPublishedEvents($pdo, $userId),
            'organizations' => EventController::fetchPublicOrganizations($pdo),
            'platformStats' => self::fetchPlatformStats($pdo),
        ], 201);
    }

    public static function registerOrganization(PDO $pdo, array $body): void
    {
        $picName = trim((string)($body['name'] ?? ''));
        $email = strtolower(trim((string)($body['email'] ?? '')));
        $password = (string)($body['password'] ?? '');
        $orgName = trim((string)($body['orgName'] ?? ''));
        $category = (string)($body['category'] ?? 'Lingkungan');
        $city = (string)($body['city'] ?? 'Jakarta');
        $legalNumber = trim((string)($body['legalNumber'] ?? ''));
        $description = trim((string)($body['description'] ?? ''));
        $website = trim((string)($body['website'] ?? ''));

        $allowedCats = ['Lingkungan', 'Pendidikan', 'Kesehatan', 'Sosial'];
        $allowedCities = ['Jakarta', 'Bogor', 'Depok', 'Tangerang', 'Bekasi'];
        if (!in_array($category, $allowedCats, true)) $category = 'Lingkungan';
        if (!in_array($city, $allowedCities, true)) $city = 'Jakarta';

        if (mb_strlen($picName) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
            Response::error('Nama penanggung jawab, email valid, dan kata sandi minimal 6 karakter wajib diisi.', 422);
        }
        if (mb_strlen($orgName) < 3 || mb_strlen($description) < 15) {
            Response::error('Nama organisasi (min. 3 karakter) dan deskripsi (min. 15 karakter) wajib diisi.', 422);
        }

        $exists = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = ?');
        $exists->execute([$email]);
        if ($exists->fetch()) {
            Response::error('Email sudah terdaftar. Gunakan email lain.', 409);
        }

        $slugBase = strtolower((string)preg_replace('/[^a-zA-Z0-9]+/', '-', $orgName));
        $slug = trim($slugBase, '-') . '-' . substr(bin2hex(random_bytes(3)), 0, 5);
        $colors = ['#065f46', '#1d4ed8', '#be123c', '#c2410c', '#6d28d9', '#0f766e'];
        $logoColor = $colors[array_rand($colors)];

        $pdo->beginTransaction();
        try {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $uStmt = $pdo->prepare(
                'INSERT INTO users (name, email, password_hash, city, role, account_type, monthly_goal, interests, skills, notifications)
                 VALUES (?, ?, ?, ?, "Koordinator Organisasi", "organizer", 20, ?, ?, 1)'
            );
            $uStmt->execute([
                $picName,
                $email,
                $hash,
                $city,
                json_encode([$category], JSON_UNESCAPED_UNICODE),
                json_encode(['Koordinasi Lapangan'], JSON_UNESCAPED_UNICODE),
            ]);
            $userId = (int)$pdo->lastInsertId();

            $oStmt = $pdo->prepare(
                'INSERT INTO organizations (user_id, name, slug, category, city, legal_number, description, website, logo_color, verification_status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, "pending")'
            );
            $oStmt->execute([
                $userId,
                $orgName,
                $slug,
                $category,
                $city,
                $legalNumber !== '' ? $legalNumber : 'MENUNGGU-DOKUMEN',
                $description,
                $website,
                $logoColor,
            ]);
            $orgId = (int)$pdo->lastInsertId();

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        $_SESSION['user_id'] = $userId;
        Database::logActivity($pdo, $userId, 'org.registered', 'organization', $orgId, "{$orgName} mendaftar & menunggu verifikasi admin");

        Response::json([
            'user' => Auth::fetchUserProfile($pdo, $userId),
            'events' => EventController::fetchPublishedEvents($pdo, $userId),
            'organizations' => EventController::fetchPublicOrganizations($pdo),
            'platformStats' => self::fetchPlatformStats($pdo),
        ], 201);
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        Response::json(['ok' => true]);
    }

    public static function updateProfile(PDO $pdo, array $body): void
    {
        $user = Auth::requireUser($pdo);
        $userId = (int)$user['id'];

        $name = trim((string)($body['name'] ?? ''));
        $email = strtolower(trim((string)($body['email'] ?? '')));
        $city = trim((string)($body['city'] ?? 'Jakarta'));
        $bio = trim((string)($body['bio'] ?? ''));
        $role = trim((string)($body['role'] ?? $user['role']));
        $monthlyGoal = max(4, min(120, (int)($body['monthlyGoal'] ?? 20)));
        $interests = is_array($body['interests'] ?? null) ? array_values($body['interests']) : [];
        $skills = is_array($body['skills'] ?? null) ? array_values($body['skills']) : [];
        $notifications = !empty($body['notifications']) ? 1 : 0;

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Response::error('Nama dan email valid wajib diisi.', 422);
        }

        $dup = $pdo->prepare('SELECT id FROM users WHERE LOWER(email) = ? AND id != ?');
        $dup->execute([$email, $userId]);
        if ($dup->fetch()) {
            Response::error('Email tersebut sudah digunakan akun lain.', 409);
        }

        $stmt = $pdo->prepare(
            'UPDATE users
             SET name = ?, email = ?, city = ?, bio = ?, role = ?, monthly_goal = ?, interests = ?, skills = ?, notifications = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $name,
            $email,
            $city,
            $bio,
            $role,
            $monthlyGoal,
            json_encode($interests, JSON_UNESCAPED_UNICODE),
            json_encode($skills, JSON_UNESCAPED_UNICODE),
            $notifications,
            $userId,
        ]);

        Response::json([
            'user' => Auth::fetchUserProfile($pdo, $userId),
            'events' => EventController::fetchPublishedEvents($pdo, $userId),
        ]);
    }

    public static function updateOrganization(PDO $pdo, array $body): void
    {
        $user = Auth::requireRoles($pdo, ['organizer']);
        $org = Auth::getUserOrganization($pdo, (int)$user['id']);
        if (!$org) {
            Response::error('Profil organisasi tidak ditemukan.', 404);
        }

        $name = trim((string)($body['name'] ?? $org['name']));
        $category = (string)($body['category'] ?? $org['category']);
        $city = (string)($body['city'] ?? $org['city']);
        $legalNumber = trim((string)($body['legalNumber'] ?? $org['legal_number']));
        $description = trim((string)($body['description'] ?? $org['description']));
        $website = trim((string)($body['website'] ?? $org['website']));

        $allowedCats = ['Lingkungan', 'Pendidikan', 'Kesehatan', 'Sosial'];
        $allowedCities = ['Jakarta', 'Bogor', 'Depok', 'Tangerang', 'Bekasi'];
        if (!in_array($category, $allowedCats, true)) $category = $org['category'];
        if (!in_array($city, $allowedCities, true)) $city = $org['city'];

        if (mb_strlen($name) < 3 || mb_strlen($description) < 15) {
            Response::error('Nama dan deskripsi organisasi wajib diisi lengkap.', 422);
        }

        $stmt = $pdo->prepare(
            'UPDATE organizations
             SET name = ?, category = ?, city = ?, legal_number = ?, description = ?, website = ?
             WHERE id = ?'
        );
        $stmt->execute([$name, $category, $city, $legalNumber, $description, $website, (int)$org['id']]);

        Response::json([
            'user' => Auth::fetchUserProfile($pdo, (int)$user['id']),
            'organizations' => EventController::fetchPublicOrganizations($pdo),
        ]);
    }
}
