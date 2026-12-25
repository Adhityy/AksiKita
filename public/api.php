<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../backend/Database.php';
require_once __DIR__ . '/../backend/Response.php';
require_once __DIR__ . '/../backend/Auth.php';
require_once __DIR__ . '/../backend/controllers/AuthController.php';
require_once __DIR__ . '/../backend/controllers/EventController.php';
require_once __DIR__ . '/../backend/controllers/RegistrationController.php';
require_once __DIR__ . '/../backend/controllers/CertificateController.php';
require_once __DIR__ . '/../backend/controllers/AdminController.php';

try {
    $pdo = Database::getConnection();
    $action = (string)($_GET['action'] ?? 'bootstrap');
    $body = Response::getJsonBody();

    // Release PHP session file lock early on read-only endpoints so concurrent mobile requests never block
    $readOnlyActions = ['bootstrap', 'my_hosted_events', 'verify_certificate', 'my_certificates', 'admin_overview'];
    if (in_array($action, $readOnlyActions, true) && session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    match ($action) {
        // Auth & Profile
        'bootstrap'             => AuthController::bootstrap($pdo),
        'login'                 => AuthController::login($pdo, $body),
        'register_volunteer',
        'register_account'      => AuthController::registerVolunteer($pdo, $body),
        'register_organization' => AuthController::registerOrganization($pdo, $body),
        'logout'                => AuthController::logout(),
        'update_profile'        => AuthController::updateProfile($pdo, $body),
        'update_organization'   => AuthController::updateOrganization($pdo, $body),

        // Events & Bookmarks & Reviews
        'toggle_bookmark'       => EventController::toggleBookmark($pdo, $body),
        'my_hosted_events'      => EventController::myHostedEvents($pdo),
        'create_event'          => EventController::createEvent($pdo, $body),
        'update_event'          => EventController::updateEvent($pdo, $body),
        'regenerate_checkin'    => EventController::regenerateCheckinCode($pdo, $body),
        'complete_event'        => EventController::completeEvent($pdo, $body),
        'delete_event'          => EventController::deleteEvent($pdo, $body),
        'submit_review'         => EventController::submitReview($pdo, $body),

        // Registrations, Concurrency-Safe Booking, Check-In & Attendance Verification
        'register_event'        => RegistrationController::registerEvent($pdo, $body),
        'unregister_event'      => RegistrationController::unregisterEvent($pdo, $body),
        'checkin_code'          => RegistrationController::checkInWithCode($pdo, $body),
        'verify_participant'    => RegistrationController::verifyAttendance($pdo, $body),
        'bulk_verify'           => RegistrationController::bulkVerifyAttendance($pdo, $body),
        'reject_participant'    => RegistrationController::rejectParticipant($pdo, $body),

        // Public & Personal E-Certificates
        'verify_certificate'    => CertificateController::verify($pdo),
        'my_certificates'       => CertificateController::myCertificates($pdo),

        // Admin Control Center
        'admin_overview'        => AdminController::overview($pdo),
        'admin_verify_org'      => AdminController::verifyOrganization($pdo, $body),
        'admin_moderate_event'  => AdminController::moderateEvent($pdo, $body),

        default                 => Response::error("Endpoint '{$action}' tidak dikenal.", 404),
    };
} catch (Throwable $e) {
    Response::error('Terjadi kesalahan server: ' . $e->getMessage(), 500);
}
