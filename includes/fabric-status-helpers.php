<?php
/**
 * AROVA — Unified Fabric Order Statuses & Replacement Lifecycle Helpers
 * Single source of truth for Customer, Tailor, Fabric Shop, and Admin portals.
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);

const UNIFIED_FABRIC_STATUS_LABELS = [
    'not_selected'         => 'لم يتم الاختيار بعد',
    'awaiting_shop_review' => 'بانتظار مراجعة المتجر',
    'awaiting_payment'     => 'مؤكد وبانتظار السداد بالمتجر',
    'paid'                 => 'تم سداد القيمة',
    'preparing'            => 'قيد القص والتجهيز بالمتجر',
    'ready'                => 'جاهز للإرسال إلى الخياط',
    'sent_to_tailor'       => 'تم إرساله لمشغل الخياط',
    'received_by_tailor'   => 'استلمه الخياط وأكد مطابقته',
    'rejected_by_tailor'   => 'مرفوض من الخياط (مطلوب بديل)',
    'replaced'             => 'تم استبداله بقماش آخر',
    'cancelled'            => 'ملغي',
];

const UNIFIED_FABRIC_STATUS_COLORS = [
    'not_selected'         => '#64748B',
    'awaiting_shop_review' => '#D97706',
    'awaiting_payment'     => '#D97706',
    'paid'                 => '#0284C7',
    'preparing'            => '#1E40AF',
    'ready'                => '#0284C7',
    'sent_to_tailor'       => '#7C3AED',
    'received_by_tailor'   => '#059669',
    'rejected_by_tailor'   => '#DC2626',
    'replaced'             => '#64748B',
    'cancelled'            => '#DC2626',
];

const UNIFIED_FABRIC_SHOP_ALLOWED_STATUSES = [
    'awaiting_shop_review',
    'awaiting_payment',
    'paid',
    'preparing',
    'ready',
    'sent_to_tailor',
    'cancelled',
];

const UNIFIED_FABRIC_PENDING_SHOP_STATUSES = [
    'awaiting_shop_review',
    'awaiting_payment',
    'paid',
    'preparing',
    'ready',
];

/**
 * Ensures `order_fabrics` has all unified lifecycle/replacement/settlement columns & non-unique order_id index.
 * Runs at most once per request; zero DDL executed when schema is already up to date.
 */
function ensureOrderFabricsSchema(PDO $pdo): void {
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    try {
        $existingCols = $pdo->query("SHOW COLUMNS FROM order_fabrics")->fetchAll(PDO::FETCH_COLUMN);
        $colSet = array_flip($existingCols);

        $alterParts = [];
        $columnDefs = [
            'is_active'                => "ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `status`",
            'previous_order_fabric_id' => "ADD COLUMN `previous_order_fabric_id` INT UNSIGNED NULL AFTER `is_active`",
            'rejection_reason'         => "ADD COLUMN `rejection_reason` TEXT NULL AFTER `previous_order_fabric_id`",
            'rejected_by'              => "ADD COLUMN `rejected_by` INT UNSIGNED NULL AFTER `rejection_reason`",
            'rejected_at'              => "ADD COLUMN `rejected_at` DATETIME NULL AFTER `rejected_by`",
            'shop_settlement_status'   => "ADD COLUMN `shop_settlement_status` ENUM('unpaid', 'paid', 'not_required') NOT NULL DEFAULT 'unpaid' AFTER `rejected_at`",
            'shop_settled_at'          => "ADD COLUMN `shop_settled_at` DATETIME NULL AFTER `shop_settlement_status`",
            'shop_settlement_note'     => "ADD COLUMN `shop_settlement_note` VARCHAR(255) NULL AFTER `shop_settled_at`",
            'shop_payment_id'          => "ADD COLUMN `shop_payment_id` INT UNSIGNED NULL AFTER `shop_settlement_note`",
        ];

        foreach ($columnDefs as $colName => $ddl) {
            if (!isset($colSet[$colName])) {
                $alterParts[] = $ddl;
            }
        }

        $indexes = $pdo->query("SHOW INDEX FROM order_fabrics")->fetchAll(PDO::FETCH_ASSOC);
        $hasOldUniqueOrderId = false;
        $hasNonUniqueIdx = false;
        foreach ($indexes as $idx) {
            if ($idx['Key_name'] === 'order_id' && (int)$idx['Non_unique'] === 0) {
                $hasOldUniqueOrderId = true;
            }
            if ($idx['Key_name'] === 'idx_of_order_id') {
                $hasNonUniqueIdx = true;
            }
        }
        if (!$hasNonUniqueIdx) {
            $alterParts[] = "ADD INDEX `idx_of_order_id` (`order_id`)";
        }
        if ($hasOldUniqueOrderId) {
            $alterParts[] = "DROP INDEX `order_id`";
        }

        if (!empty($alterParts)) {
            $pdo->exec("ALTER TABLE `order_fabrics` " . implode(", ", $alterParts));
        }
    } catch (Throwable $e) {
        error_log("[AROVA Schema Guard] order_fabrics check error: " . $e->getMessage());
    }
}

/**
 * Renders unified fabric status as colored text (default) or badge
 */
function renderUnifiedFabricStatus(string $status, bool $asBadge = false): string {
    $label = UNIFIED_FABRIC_STATUS_LABELS[$status] ?? $status;
    $color = UNIFIED_FABRIC_STATUS_COLORS[$status] ?? '#64748B';

    if ($asBadge) {
        $badgeClass = 'badge-neutral';
        if (in_array($status, ['received_by_tailor', 'paid'], true)) {
            $badgeClass = 'badge-success';
        } elseif (in_array($status, ['awaiting_shop_review', 'awaiting_payment', 'preparing', 'ready', 'sent_to_tailor'], true)) {
            $badgeClass = 'badge-warning';
        } elseif (in_array($status, ['rejected_by_tailor', 'cancelled'], true)) {
            $badgeClass = 'badge-danger';
        }
        return '<span class="badge ' . $badgeClass . '">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span>';
    }

    return '<span style="color: ' . htmlspecialchars($color, ENT_QUOTES, 'UTF-8') . '; font-weight: 700;">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span>';
}

/**
 * Logs a fabric order status transition in fabric_order_status_history
 */
function logFabricOrderStatusChange(
    PDO $pdo,
    int $orderFabricId,
    ?string $oldStatus,
    string $newStatus,
    ?string $notes,
    ?int $changedBy
): bool {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO fabric_order_status_history (
                order_fabric_id, old_status, new_status, notes, changed_by, created_at
            ) VALUES (?, ?, ?, ?, ?, NOW())
        ");
        return $stmt->execute([$orderFabricId, $oldStatus, $newStatus, $notes, $changedBy]);
    } catch (PDOException $e) {
        error_log("[AVORA Fabric History Error] " . $e->getMessage());
        return false;
    }
}

/**
 * Fetches the active (or latest) fabric record for an order
 */
function getActiveOrderFabric(PDO $pdo, int $orderId): ?array {
    $stmt = $pdo->prepare("
        SELECT ofb.*, f.name AS fabric_name, f.fabric_type, f.color, f.image_path,
               fs.shop_name, fs.city AS shop_city, fs.address AS shop_address, fs.user_id AS shop_user_id
        FROM order_fabrics ofb
        LEFT JOIN fabrics f ON ofb.fabric_id = f.id
        LEFT JOIN fabric_shops fs ON ofb.shop_id = fs.id
        WHERE ofb.order_id = ?
        ORDER BY ofb.is_active DESC, ofb.id DESC
        LIMIT 1
    ");
    $stmt->execute([$orderId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

/**
 * Fetches all fabric records (old replaced/rejected + current) for audit & transparency
 */
function getOrderFabricsWithHistory(PDO $pdo, int $orderId): array {
    $stmt = $pdo->prepare("
        SELECT ofb.*, f.name AS fabric_name, f.fabric_type, f.color, f.image_path,
               fs.shop_name, fs.city AS shop_city,
               u_rej.full_name AS rejected_by_name
        FROM order_fabrics ofb
        LEFT JOIN fabrics f ON ofb.fabric_id = f.id
        LEFT JOIN fabric_shops fs ON ofb.shop_id = fs.id
        LEFT JOIN users u_rej ON ofb.rejected_by = u_rej.id
        WHERE ofb.order_id = ?
        ORDER BY ofb.id DESC
    ");
    $stmt->execute([$orderId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/**
 * Checks whether the tailor is allowed to start or update execution stages for an order.
 * Enforces: fabric must be received and confirmed by tailor ('received_by_tailor').
 */
function canTailorStartExecution(PDO $pdo, array $order): array {
    $orderId = (int)($order['id'] ?? 0);
    $status = (string)($order['status'] ?? '');
    $fabricSource = (string)($order['fabric_source'] ?? 'customer_provided');

    // Once already in progress / fitting / alteration / delivery / completed, allow progression
    if (in_array($status, ['ready_to_start', 'in_progress', 'ready_for_fitting', 'alteration_requested', 'ready_for_delivery', 'completed'], true)) {
        // Still verify if active fabric is not currently rejected_by_tailor
        if ($fabricSource === 'shop_purchase') {
            $activeFab = getActiveOrderFabric($pdo, $orderId);
            if ($activeFab && $activeFab['status'] === 'rejected_by_tailor') {
                return [
                    'allowed' => false,
                    'reason' => 'تم رفض القماش السابق من قبلكِ. يرجى انتظار اختيار العميلة لقماش بديل وتأكيد استلامه أولاً.',
                    'fabric_row' => $activeFab,
                ];
            }
        }
        return ['allowed' => true, 'reason' => '', 'fabric_row' => null];
    }

    if ($fabricSource === 'shop_purchase') {
        $activeFab = getActiveOrderFabric($pdo, $orderId);
        if (!$activeFab) {
            return [
                'allowed' => false,
                'reason' => 'لم تقم العميلة باختيار قماش من متاجر المنصة بعد.',
                'fabric_row' => null,
            ];
        }
        if ($activeFab['status'] === 'rejected_by_tailor') {
            return [
                'allowed' => false,
                'reason' => 'تم رفض القماش السابق وتوجيه العميلة لاختيار قماش بديل. لا يمكن بدء القص حتى وصول واستلام القماش الجديد.',
                'fabric_row' => $activeFab,
            ];
        }
        if ($activeFab['status'] !== 'received_by_tailor') {
            $lbl = UNIFIED_FABRIC_STATUS_LABELS[$activeFab['status']] ?? $activeFab['status'];
            return [
                'allowed' => false,
                'reason' => "حالة القماش الحالية هي ({$lbl}). يجب أولاً استلام القماش وفحصه وتأكيد الاستلام من صفحة (تأكيد استلام القماش) قبل بدء القص والتنفيذ.",
                'fabric_row' => $activeFab,
            ];
        }
        return ['allowed' => true, 'reason' => '', 'fabric_row' => $activeFab];
    }

    // customer_provided: must have passed fabric confirmation (status moved to ready_to_start or confirmed)
    return [
        'allowed' => false,
        'reason' => 'لم يتم تأكيد استلام قماش العميلة وفحصه بعد. يُرجى التوجه أولاً إلى صفحة (تأكيد استلام القماش) لتوثيق استلام القماش وبدء القص.',
        'fabric_row' => null,
    ];
}

/**
 * Renders shop financial settlement status badge
 */
function renderShopSettlementBadge(string $status): string {
    return match ($status) {
        'paid'         => '<span class="badge badge-success">مسدد للمتجر</span>',
        'not_required' => '<span class="badge badge-neutral">غير مستحق (ملغي/مستبدل)</span>',
        default        => '<span class="badge badge-danger">غير مسدد للمتجر</span>',
    };
}

/**
 * Computes complete financial balance for a tailor:
 * receivables from customers vs payables owed to fabric shops.
 */
function getTailorFinancialSummary(PDO $pdo, int $tailorId): array {
    $stmt = $pdo->prepare("
        SELECT
            COALESCE(SUM(CASE WHEN o.status NOT IN ('rejected', 'cancelled') THEN COALESCE(o.tailoring_price, 0) ELSE 0 END), 0) AS total_tailoring_fees,
            COALESCE(SUM(CASE WHEN o.status NOT IN ('rejected', 'cancelled') AND ofb.id IS NOT NULL THEN COALESCE(ofb.total_price, 0) ELSE 0 END), 0) AS total_fabric_costs
        FROM orders o
        LEFT JOIN order_fabrics ofb ON o.id = ofb.order_id AND ofb.is_active = 1 AND ofb.status NOT IN ('rejected_by_tailor', 'cancelled', 'replaced')
        WHERE o.tailor_id = ?
    ");
    $stmt->execute([$tailorId]);
    $ordTotals = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

    $totalTailoring = (float)($ordTotals['total_tailoring_fees'] ?? 0);
    $totalFabrics   = (float)($ordTotals['total_fabric_costs'] ?? 0);
    $totalBilled    = $totalTailoring + $totalFabrics;

    $paidStmt = $pdo->prepare("
        SELECT COALESCE(SUM(p.amount), 0)
        FROM payments p
        JOIN orders o ON p.order_id = o.id
        WHERE o.tailor_id = ? AND p.payment_for = 'tailoring' AND p.status = 'paid'
    ");
    $paidStmt->execute([$tailorId]);
    $customerPaid = (float)$paidStmt->fetchColumn();

    $shopStmt = $pdo->prepare("
        SELECT
            COUNT(CASE WHEN ofb.shop_settlement_status = 'unpaid' THEN 1 END) AS unpaid_count,
            COALESCE(SUM(CASE WHEN ofb.shop_settlement_status = 'unpaid' THEN ofb.total_price ELSE 0 END), 0) AS unpaid_amount,
            COUNT(CASE WHEN ofb.shop_settlement_status = 'paid' THEN 1 END) AS paid_count,
            COALESCE(SUM(CASE WHEN ofb.shop_settlement_status = 'paid' THEN ofb.total_price ELSE 0 END), 0) AS paid_amount
        FROM order_fabrics ofb
        JOIN orders o ON ofb.order_id = o.id
        WHERE o.tailor_id = ?
          AND ofb.is_active = 1
          AND ofb.status NOT IN ('rejected_by_tailor', 'cancelled', 'replaced')
          AND o.status NOT IN ('rejected', 'cancelled')
    ");
    $shopStmt->execute([$tailorId]);
    $shopTotals = $shopStmt->fetch(PDO::FETCH_ASSOC) ?: [];

    $unpaidShopAmt = (float)($shopTotals['unpaid_amount'] ?? 0);
    $paidShopAmt   = (float)($shopTotals['paid_amount'] ?? 0);

    return [
        'total_tailoring_fees'     => $totalTailoring,
        'total_fabric_costs'       => $totalFabrics,
        'total_customer_billed'    => $totalBilled,
        'total_customer_paid'      => $customerPaid,
        'total_customer_remaining' => max(0.0, $totalBilled - $customerPaid),
        'unpaid_shop_count'        => (int)($shopTotals['unpaid_count'] ?? 0),
        'unpaid_shop_amount'       => $unpaidShopAmt,
        'paid_shop_count'          => (int)($shopTotals['paid_count'] ?? 0),
        'paid_shop_amount'         => $paidShopAmt,
        'cash_net_after_shops'     => $customerPaid - $paidShopAmt,
        'projected_tailor_net'     => $totalBilled - ($unpaidShopAmt + $paidShopAmt),
    ];
}

/**
 * Atomically records a tailor's settlement payment to a fabric shop for an order_fabrics item.
 */
function settleOrderFabricToShop(
    PDO $pdo,
    int $orderFabricId,
    int $tailorId,
    int $tailorUserId,
    string $note = 'سداد قيمة القماش لمتجر الأقمشة'
): array {
    $stmt = $pdo->prepare("
        SELECT ofb.*, o.order_number, o.tailor_id, o.status AS order_status,
               f.name AS fabric_name, fs.shop_name, fs.user_id AS shop_user_id
        FROM order_fabrics ofb
        JOIN orders o ON ofb.order_id = o.id
        LEFT JOIN fabrics f ON ofb.fabric_id = f.id
        LEFT JOIN fabric_shops fs ON ofb.shop_id = fs.id
        WHERE ofb.id = ? AND o.tailor_id = ?
    ");
    $stmt->execute([$orderFabricId, $tailorId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        return ['success' => false, 'error' => 'سجل القماش المطلوب غير موجود أو لا يخص خياطك.'];
    }
    if (in_array($row['status'], ['rejected_by_tailor', 'cancelled', 'replaced'], true)) {
        return ['success' => false, 'error' => 'لا يمكن سداد قماش مرفوض أو مستبدل أو ملغي.'];
    }
    if (($row['shop_settlement_status'] ?? 'unpaid') === 'paid') {
        return ['success' => false, 'error' => 'تم تسديد قيمة هذا القماش للمتجر مسبقاً.'];
    }
    $shopUserId = (int)($row['shop_user_id'] ?? 0);
    if ($shopUserId <= 0) {
        return ['success' => false, 'error' => 'تعذر تحديد حساب متجر الأقمشة المستلم.'];
    }

    $amount = (float)$row['total_price'];
    $cleanNote = trim($note) ?: 'سداد قيمة القماش لمتجر الأقمشة';

    try {
        $pdo->beginTransaction();

        $insPay = $pdo->prepare("
            INSERT INTO payments (
                order_id, payment_for, payer_user_id, receiver_user_id, amount, status,
                payment_method_note, recorded_by_user_id, recorded_at
            ) VALUES (?, 'fabric', ?, ?, ?, 'paid', ?, ?, NOW())
        ");
        $insPay->execute([
            (int)$row['order_id'],
            $tailorUserId,
            $shopUserId,
            $amount,
            $cleanNote,
            $tailorUserId
        ]);
        $paymentId = (int)$pdo->lastInsertId();

        $newFabStatus = in_array($row['status'], ['awaiting_shop_review', 'awaiting_payment'], true) ? 'paid' : $row['status'];
        $updOf = $pdo->prepare("
            UPDATE order_fabrics
            SET shop_settlement_status = 'paid',
                shop_settled_at = NOW(),
                shop_settlement_note = ?,
                shop_payment_id = ?,
                status = ?,
                updated_at = NOW()
            WHERE id = ?
        ");
        $updOf->execute([$cleanNote, $paymentId, $newFabStatus, $orderFabricId]);

        logFabricOrderStatusChange(
            $pdo,
            $orderFabricId,
            $row['status'],
            $newFabStatus,
            "تسديد قيمة القماش للمتجر (" . formatPrice($amount) . "): {$cleanNote}",
            $tailorUserId
        );

        if (function_exists('logOrderStatusChange')) {
            logOrderStatusChange(
                $pdo,
                (int)$row['order_id'],
                $row['order_status'],
                $row['order_status'],
                'تسديد قيمة القماش لمتجر الأقمشة',
                "قام الخياط بتسديد مبلغ (" . formatPrice($amount) . ") لمتجر ({$row['shop_name']}) عن قماش ({$row['fabric_name']}). التفاصيل: {$cleanNote}",
                $tailorUserId
            );
        }

        if (function_exists('createNotification')) {
            createNotification(
                $pdo,
                $shopUserId,
                'تم سداد قيمة القماش من الخياط',
                "قام الخياط بتسديد مبلغ (" . formatPrice($amount) . ") لقماش ({$row['fabric_name']}) للطلب ({$row['order_number']}). البيان: {$cleanNote}",
                "modules/fabric-shop/payments.php",
                'payment'
            );
        }

        $pdo->commit();
        return ['success' => true, 'payment_id' => $paymentId, 'amount' => $amount, 'shop_name' => $row['shop_name']];
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[AVORA Settle Fabric Error] ' . $e->getMessage());
        return ['success' => false, 'error' => 'حدث خطأ أثناء تسجيل التسديد: ' . $e->getMessage()];
    }
}

/**
 * Updates an order_fabric status from the Fabric Shop portal, records history, and notifies tailor & customer.
 */
function updateShopFabricOrderStatus(
    PDO $pdo,
    int $ofId,
    array $order,
    int $shopId,
    string $shopName,
    int $userId,
    string $newStatus,
    string $notes = ''
): array {
    if (!in_array($newStatus, UNIFIED_FABRIC_SHOP_ALLOWED_STATUSES, true)) {
        return ['success' => false, 'error' => 'حالة التوريد المختارة غير مسموح بها للمتجر.'];
    }

    $oldStatus = $order['status'] ?? null;
    $upd = $pdo->prepare("UPDATE order_fabrics SET status = ?, updated_at = NOW() WHERE id = ? AND shop_id = ?");
    $upd->execute([$newStatus, $ofId, $shopId]);

    $histSaved = logFabricOrderStatusChange(
        $pdo,
        $ofId,
        $oldStatus,
        $newStatus,
        $notes ?: 'تحديث حالة تجهيز القماش من قبل المتجر',
        $userId
    );

    if (function_exists('notifyOrderParty')) {
        if ($newStatus === 'sent_to_tailor') {
            notifyOrderParty(
                $pdo,
                (int)$order['order_id'],
                'tailor',
                'تم إرسال القماش للمشغل — بانتظار تأكيد الاستلام',
                "قام متجر الأقمشة ({$shopName}) بإرسال قماش الطلب ({$order['order_number']}). يرجى فحص القماش وتأكيد استلامه قبل بدء القص.",
                "modules/tailor/confirm-fabric.php?order_id={$order['order_id']}",
                'order'
            );
            notifyOrderParty(
                $pdo,
                (int)$order['order_id'],
                'customer',
                'تم إرسال قماش الفستان إلى الخياط',
                "أرسل متجر الأقمشة قماش فستانكِ للطلب رقم ({$order['order_number']}) إلى مشغل الخياط، وهو بانتظار فحص الخياط وتأكيد الاستلام.",
                "modules/customer/order-tracking.php?id={$order['order_id']}",
                'order'
            );
        } elseif ($newStatus === 'ready') {
            notifyOrderParty(
                $pdo,
                (int)$order['order_id'],
                'tailor',
                'القماش جاهز للإرسال والتسليم',
                "تم تجهيز وقص قماش الطلب ({$order['order_number']}) وهو جاهز الآن للإرسال من متجر ({$shopName}).",
                "modules/tailor/confirm-fabric.php?order_id={$order['order_id']}",
                'order'
            );
            notifyOrderParty(
                $pdo,
                (int)$order['order_id'],
                'customer',
                'تجهيز قماش الفستان بالمتجر',
                "قام متجر الأقمشة بقص وتجهيز قماش فستانكِ للطلب رقم ({$order['order_number']}) تمهيداً لإرساله إلى الخياط.",
                "modules/customer/order-tracking.php?id={$order['order_id']}",
                'order'
            );
        } elseif (in_array($newStatus, ['awaiting_shop_review', 'awaiting_payment', 'paid', 'preparing', 'cancelled'], true)) {
            $labelText = UNIFIED_FABRIC_STATUS_LABELS[$newStatus] ?? $newStatus;
            notifyOrderParty(
                $pdo,
                (int)$order['order_id'],
                'tailor',
                'تحديث حالة توفير القماش',
                "قام متجر الأقمشة ({$shopName}) بتحديث حالة قماش الطلب ({$order['order_number']}) إلى: {$labelText}.",
                "modules/tailor/order-details.php?id={$order['order_id']}",
                'order'
            );
            notifyOrderParty(
                $pdo,
                (int)$order['order_id'],
                'customer',
                'تحديث حالة قماش الفستان',
                "تم تحديث حالة قماش فستانكِ للطلب رقم ({$order['order_number']}) لدى متجر الأقمشة إلى: {$labelText}.",
                "modules/customer/order-tracking.php?id={$order['order_id']}",
                'order'
            );
        }
    }

    if (function_exists('logAdminActivity')) {
        logAdminActivity($pdo, $userId, 'supply_status_update', "تحديث حالة توريد القماش رقم #{$ofId} إلى: {$newStatus}");
    }

    return ['success' => true, 'history_saved' => $histSaved];
}
