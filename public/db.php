<?php
declare(strict_types=1);

require_once __DIR__ . '/../backend/Database.php';

function getDb(): PDO
{
    return Database::getConnection();
}
