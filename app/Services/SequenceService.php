<?php
/**
 * AROVA — Sequence Generator Service
 * Generates atomic, concurrency-safe serial numbers for system actors.
 * Admin/Employee: 1001+, Customer: 2001+, Tailor: 3001+, Fabric Shop: 4001+
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);

class SequenceService {

    /**
     * Map user role to its sequence key in user_sequences table
     */
    public static function getSequenceKeyForRole(string $role): string {
        switch ($role) {
            case ROLE_ADMIN:
            case ROLE_EMPLOYEE:
                return 'admin_employee';
            case ROLE_CUSTOMER:
                return 'customer';
            case ROLE_TAILOR:
                return 'tailor';
            case ROLE_FABRIC_SHOP:
                return 'fabric_shop';
            default:
                throw new InvalidArgumentException("نوع المستخدم غير مدعوم لتوليد الأرقام التسلسلية: {$role}");
        }
    }

    /**
     * Generates next serial number atomically inside an active PDO transaction.
     *
     * @param PDO $pdo Active PDO instance with an ongoing transaction
     * @param string $role Role for which to generate the number
     * @return string The unique generated serial number as string (e.g. '2001', '3001')
     * @throws RuntimeException
     */
    public static function generateNextSerialNumber(PDO $pdo, string $role): string {
        if (!$pdo->inTransaction()) {
            throw new RuntimeException("يجب استدعاء SequenceService::generateNextSerialNumber داخل Database Transaction حصراً لضمان الأمان والتزامن.");
        }

        $sequenceKey = self::getSequenceKeyForRole($role);

        // Lock the row with FOR UPDATE to prevent race conditions during concurrent registration
        $stmt = $pdo->prepare("
            SELECT current_number 
            FROM user_sequences 
            WHERE role_type = ? 
            FOR UPDATE
        ");
        $stmt->execute([$sequenceKey]);
        $currentNumber = $stmt->fetchColumn();

        if ($currentNumber === false) {
            // If row missing, initialize standard base
            $baseNumber = match ($sequenceKey) {
                'admin_employee' => 1000,
                'customer'       => 2000,
                'tailor'         => 3000,
                'fabric_shop'    => 4000,
                default          => 1000
            };
            $initStmt = $pdo->prepare("INSERT INTO user_sequences (role_type, current_number) VALUES (?, ?)");
            $initStmt->execute([$sequenceKey, $baseNumber]);
            $currentNumber = $baseNumber;
        }

        $nextNumber = ((int)$currentNumber) + 1;

        // Ensure uniqueness if any serial already exists in users (e.g. seeded Admin 1001)
        $chkStmt = $pdo->prepare("SELECT 1 FROM users WHERE username = ? LIMIT 1");
        while (true) {
            $chkStmt->execute([(string)$nextNumber]);
            if (!$chkStmt->fetchColumn()) {
                break;
            }
            $nextNumber++;
        }

        // Update the counter
        $updateStmt = $pdo->prepare("
            UPDATE user_sequences 
            SET current_number = ? 
            WHERE role_type = ?
        ");
        $updateStmt->execute([$nextNumber, $sequenceKey]);

        return (string)$nextNumber;
    }
}

