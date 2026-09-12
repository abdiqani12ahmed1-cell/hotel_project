<?php
// Section: Initialize security tables automatically if not present
function ensureSecurityTables(PDO $pdo): void
{
    static $initialized = false;
    if ($initialized) {
        return;
    }

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS login_attempts (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            ip_address VARCHAR(45) NOT NULL,
            email VARCHAR(150) NOT NULL,
            role_attempted VARCHAR(30) NULL,
            attempts_count INT UNSIGNED NOT NULL DEFAULT 1,
            last_attempt_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            locked_until TIMESTAMP NULL,
            INDEX idx_ip_email (ip_address, email),
            INDEX idx_locked_until (locked_until)
        ) ENGINE=InnoDB;");

        $pdo->exec("CREATE TABLE IF NOT EXISTS security_alerts (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            alert_type VARCHAR(50) NOT NULL DEFAULT 'failed_login_lockout',
            ip_address VARCHAR(45) NOT NULL,
            email VARCHAR(150) NOT NULL,
            user_role VARCHAR(30) NULL,
            details TEXT NOT NULL,
            status ENUM('unread', 'read') NOT NULL DEFAULT 'unread',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_status (status),
            INDEX idx_created (created_at)
        ) ENGINE=InnoDB;");

        $initialized = true;
    } catch (Exception $e) {
        // Continue gracefully if tables already exist or cannot be auto-created
    }
}

// Section: Check if user or IP is currently locked out
function checkLoginLockout(PDO $pdo, string $ip, string $email): array
{
    ensureSecurityTables($pdo);

    try {
        $stmt = $pdo->prepare(
            "SELECT attempts_count, locked_until, TIMESTAMPDIFF(SECOND, NOW(), locked_until) AS remaining_seconds 
             FROM login_attempts 
             WHERE ip_address = :ip AND email = :email 
             LIMIT 1"
        );
        $stmt->execute(['ip' => $ip, 'email' => $email]);
        $record = $stmt->fetch();

        if ($record && !empty($record['locked_until'])) {
            $remainingSeconds = (int) $record['remaining_seconds'];
            if ($remainingSeconds > 0) {
                return [
                    'is_locked' => true,
                    'remaining_seconds' => $remainingSeconds,
                    'remaining_minutes' => (int) ceil($remainingSeconds / 60),
                    'attempts' => (int) $record['attempts_count']
                ];
            } else {
                // Lockout period has elapsed; clear the record
                $clearStmt = $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = :ip AND email = :email");
                $clearStmt->execute(['ip' => $ip, 'email' => $email]);
            }
        }
    } catch (Exception $e) {
        // Graceful fallback
    }

    return [
        'is_locked' => false,
        'remaining_seconds' => 0,
        'remaining_minutes' => 0,
        'attempts' => 0
    ];
}

// Section: Record a failed login attempt; lock out on 3 attempts and notify admin
function recordFailedAttempt(PDO $pdo, string $ip, string $email, ?string $roleAttempted = null): array
{
    ensureSecurityTables($pdo);
    $maxAttempts = 3;
    $lockoutMinutes = 3;

    try {
        $stmt = $pdo->prepare(
            "SELECT id, attempts_count, locked_until, TIMESTAMPDIFF(SECOND, NOW(), locked_until) AS remaining_seconds 
             FROM login_attempts 
             WHERE ip_address = :ip AND email = :email 
             LIMIT 1"
        );
        $stmt->execute(['ip' => $ip, 'email' => $email]);
        $record = $stmt->fetch();

        if ($record) {
            $newAttempts = (int) $record['attempts_count'] + 1;
            if ($newAttempts >= $maxAttempts) {
                // Apply 3-minute lockout
                $lockStmt = $pdo->prepare(
                    "UPDATE login_attempts 
                     SET attempts_count = :attempts, 
                         role_attempted = :role, 
                         locked_until = DATE_ADD(NOW(), INTERVAL :lock_min MINUTE) 
                     WHERE id = :id"
                );
                $lockStmt->execute([
                    'attempts' => $newAttempts,
                    'role' => $roleAttempted,
                    'lock_min' => $lockoutMinutes,
                    'id' => $record['id']
                ]);

                // Create Security Alert record for Admin
                createSecurityAlert($pdo, $ip, $email, $roleAttempted, $newAttempts, $lockoutMinutes);

                return [
                    'is_locked' => true,
                    'attempts' => $newAttempts,
                    'remaining_seconds' => $lockoutMinutes * 60,
                    'remaining_minutes' => $lockoutMinutes
                ];
            } else {
                $updateStmt = $pdo->prepare(
                    "UPDATE login_attempts 
                     SET attempts_count = :attempts, 
                         role_attempted = :role 
                     WHERE id = :id"
                );
                $updateStmt->execute([
                    'attempts' => $newAttempts,
                    'role' => $roleAttempted,
                    'id' => $record['id']
                ]);

                return [
                    'is_locked' => false,
                    'attempts' => $newAttempts,
                    'remaining_attempts' => $maxAttempts - $newAttempts
                ];
            }
        } else {
            // First failed attempt
            $insertStmt = $pdo->prepare(
                "INSERT INTO login_attempts (ip_address, email, role_attempted, attempts_count) 
                 VALUES (:ip, :email, :role, 1)"
            );
            $insertStmt->execute([
                'ip' => $ip,
                'email' => $email,
                'role' => $roleAttempted
            ]);

            return [
                'is_locked' => false,
                'attempts' => 1,
                'remaining_attempts' => $maxAttempts - 1
            ];
        }
    } catch (Exception $e) {
        return [
            'is_locked' => false,
            'attempts' => 1,
            'remaining_attempts' => 2
        ];
    }
}

// Section: Create a persistent security alert entry for the admin
function createSecurityAlert(PDO $pdo, string $ip, string $email, ?string $role, int $attempts, int $lockoutMinutes): void
{
    try {
        $roleLabel = $role ? ucfirst($role) : 'Staff / User';
        $details = "Security Alert: {$attempts} consecutive failed login attempts detected on {$roleLabel} account ({$email}) from IP {$ip}. Account has been timed out for {$lockoutMinutes} minutes.";
        $alertType = ($role === 'staff') ? 'staff_login_lockout' : (($role === 'admin') ? 'admin_login_lockout' : 'failed_login_lockout');

        $alertStmt = $pdo->prepare(
            "INSERT INTO security_alerts (alert_type, ip_address, email, user_role, details, status) 
             VALUES (:alert_type, :ip, :email, :role, :details, 'unread')"
        );
        $alertStmt->execute([
            'alert_type' => $alertType,
            'ip' => $ip,
            'email' => $email,
            'role' => $role,
            'details' => $details
        ]);
    } catch (Exception $e) {
        // Continue gracefully
    }
}

// Section: Clear failed attempts on successful login
function clearLoginAttempts(PDO $pdo, string $ip, string $email): void
{
    ensureSecurityTables($pdo);

    try {
        $stmt = $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = :ip AND email = :email");
        $stmt->execute(['ip' => $ip, 'email' => $email]);
    } catch (Exception $e) {
        // Continue gracefully
    }
}

// Section: Fetch active security alerts for admin
function getSecurityAlerts(PDO $pdo, string $status = 'unread', int $limit = 20): array
{
    ensureSecurityTables($pdo);

    try {
        $stmt = $pdo->prepare(
            "SELECT id, alert_type, ip_address, email, user_role, details, status, created_at 
             FROM security_alerts 
             WHERE status = :status 
             ORDER BY created_at DESC 
             LIMIT :limit"
        );
        $stmt->bindValue(':status', $status, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

// Section: Mark security alert as read
function markSecurityAlertAsRead(PDO $pdo, int $alertId): bool
{
    ensureSecurityTables($pdo);

    try {
        $stmt = $pdo->prepare("UPDATE security_alerts SET status = 'read' WHERE id = :id");
        return $stmt->execute(['id' => $alertId]);
    } catch (Exception $e) {
        return false;
    }
}

// Section: Mark all security alerts as read
function markAllSecurityAlertsAsRead(PDO $pdo): bool
{
    ensureSecurityTables($pdo);

    try {
        return $pdo->exec("UPDATE security_alerts SET status = 'read' WHERE status = 'unread'") !== false;
    } catch (Exception $e) {
        return false;
    }
}

