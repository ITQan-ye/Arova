<?php
/**
 * AROVA — Customer Portal: Feedback & Ratings
 * Use Case: UC-1.14
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

$activeMenu = 'feedback';
$pageTitle = 'تقييماتي وتجاربي';
$pageSubtitle = 'تقييم جودة الخياطة، الأقمشة، ومستوى الخدمة داخل المنصة';
$breadcrumbs = [
    ['title' => 'تقييماتي', 'url' => '']
];

$pageActions = '
    <button type="submit" form="feedbackForm" class="btn-icon-only btn-warning" title="إرسال التقييم">
        <i class="fas fa-paper-plane"></i>
    </button>
';

$orderId = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
$orderToRate = null;
if ($orderId > 0) {
    $stmt = $db->prepare("SELECT o.*, t.shop_name AS tailor_name, t.id AS tailor_id FROM orders o JOIN tailors t ON o.tailor_id = t.id WHERE o.id = ? AND o.customer_id = ?");
    $stmt->execute([$orderId, $customerId]);
    $orderToRate = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Handle Form Submission
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ratedOrderId = (int)($_POST['order_id'] ?? 0);
    $rating = (int)($_POST['rating'] ?? 5);
    $comment = trim($_POST['comment'] ?? '');

    $chk = $db->prepare("SELECT o.*, t.id AS tailor_id FROM orders o JOIN tailors t ON o.tailor_id = t.id WHERE o.id = ? AND o.customer_id = ?");
    $chk->execute([$ratedOrderId, $customerId]);
    $validOrder = $chk->fetch(PDO::FETCH_ASSOC);

    if (!$validOrder) {
        $errors[] = 'الطلب المحدد غير صالح للتقييم.';
    } elseif ($rating < 1 || $rating > 5) {
        $errors[] = 'يُرجى اختيار تقييم بين 1 و 5 نجوم.';
    } else {
        try {
            $db->beginTransaction();

            // Insert into feedback table
            $ins = $db->prepare("
                INSERT INTO feedback (order_id, customer_id, target_type, target_id, rating, comment, created_at)
                VALUES (?, ?, 'tailor', ?, ?, ?, NOW())
            ");
            $ins->execute([$ratedOrderId, $customerId, $validOrder['tailor_id'], $rating, $comment]);

            // Recompute tailor rating average
            $calcStmt = $db->prepare("SELECT AVG(rating) AS avg_rate, COUNT(*) AS count_rate FROM feedback WHERE target_type = 'tailor' AND target_id = ?");
            $calcStmt->execute([$validOrder['tailor_id']]);
            $calc = $calcStmt->fetch(PDO::FETCH_ASSOC);

            $db->prepare("UPDATE tailors SET rating_avg = ?, rating_count = ? WHERE id = ?")->execute([
                round((float)$calc['avg_rate'], 2),
                (int)$calc['count_rate'],
                $validOrder['tailor_id']
            ]);

            $db->commit();
            $_SESSION['flash_success'] = 'شكراً لكِ! تم تسجيل تقييمكِ للخياط بنجاح.';
            header("Location: feedback.php");
            exit;

        } catch (Exception $e) {
            $db->rollBack();
            $errors[] = 'حدث خطأ أثناء حفظ التقييم: ' . $e->getMessage();
        }
    }
}

// Fetch all feedback submitted by this customer
$fStmt = $db->prepare("
    SELECT f.*, o.order_number, o.item_type, t.shop_name AS tailor_name
    FROM feedback f
    JOIN orders o ON f.order_id = o.id
    LEFT JOIN tailors t ON f.target_id = t.id AND f.target_type = 'tailor'
    WHERE f.customer_id = ?
    ORDER BY f.created_at DESC
");
$fStmt->execute([$customerId]);
$myFeedbacks = $fStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch completed orders not yet rated
$unratedStmt = $db->prepare("
    SELECT o.id, o.order_number, o.item_type, t.shop_name AS tailor_name
    FROM orders o
    JOIN tailors t ON o.tailor_id = t.id
    WHERE o.customer_id = ? AND o.status = 'completed'
      AND NOT EXISTS (SELECT 1 FROM feedback f WHERE f.order_id = o.id AND f.target_type = 'tailor')
");
$unratedStmt->execute([$customerId]);
$unratedOrders = $unratedStmt->fetchAll(PDO::FETCH_ASSOC);

require_once __DIR__ . '/includes/layout-start.php';
?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger" style="margin-bottom: 1.5rem;">
        <ul style="margin: 0; padding-right: 1.25rem;">
            <?php foreach ($errors as $e): ?>
                <li><?= htmlspecialchars($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<!-- Submit Feedback Form (if order selected or unrated orders exist) -->
<?php if ($orderToRate || !empty($unratedOrders)): ?>
    <div class="detail-panel">
        <div class="detail-panel-header">
            <div class="detail-panel-title">
                <i class="fas fa-star" style="color: #F59E0B;"></i>
                <span>تقييم تجربة تفصيل جديدة</span>
            </div>
        </div>

        <div class="detail-panel-body">
            <form method="POST" action="" id="feedbackForm"> <?= getCsrfField() ?>
                <div style="margin-bottom: 1.25rem;">
                    <label style="font-size: 0.88rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem; display: block;">
                        اختيار الطلب المراد تقييمه <span style="color: #EF4444;">*</span>
                    </label>
                    <select name="order_id" required class="form-control searchable-select" style="width: 100%; max-width: 450px;">
                        <?php if ($orderToRate): ?>
                            <option value="<?= $orderToRate['id'] ?>" selected>
                                <?= htmlspecialchars($orderToRate['order_number']) ?> — <?= htmlspecialchars($orderToRate['item_type']) ?> (الخياط: <?= htmlspecialchars($orderToRate['tailor_name']) ?>)
                            </option>
                        <?php endif; ?>
                        <?php foreach ($unratedOrders as $uo): ?>
                            <?php if (!$orderToRate || $uo['id'] != $orderToRate['id']): ?>
                                <option value="<?= $uo['id'] ?>">
                                    <?= htmlspecialchars($uo['order_number']) ?> — <?= htmlspecialchars($uo['item_type']) ?> (الخياط: <?= htmlspecialchars($uo['tailor_name']) ?>)
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Star Rating Radio Group -->
                <div style="margin-bottom: 1.25rem;">
                    <label style="font-size: 0.88rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem; display: block;">
                        التقييم العام بالنجوم <span style="color: #EF4444;">*</span>
                    </label>
                    <div class="star-rating">
                        <input type="radio" id="star5" name="rating" value="5" checked><label for="star5" title="ممتاز"><i class="fas fa-star"></i></label>
                        <input type="radio" id="star4" name="rating" value="4"><label for="star4" title="جيد جداً"><i class="fas fa-star"></i></label>
                        <input type="radio" id="star3" name="rating" value="3"><label for="star3" title="جيد"><i class="fas fa-star"></i></label>
                        <input type="radio" id="star2" name="rating" value="2"><label for="star2" title="مقبول"><i class="fas fa-star"></i></label>
                        <input type="radio" id="star1" name="rating" value="1"><label for="star1" title="ضعيف"><i class="fas fa-star"></i></label>
                    </div>
                </div>

                <div style="margin-bottom: 1.5rem;">
                    <label style="font-size: 0.88rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem; display: block;">
                        تعليقكِ وملاحظاتكِ حول جودة الخياطة والتعامل
                    </label>
                    <textarea name="comment" rows="3" placeholder="شاركينا رأيكِ في دقة المقاس، التزام الخياط بالمواعيد، والتشطيب النهائي..." class="form-control" style="width: 100%; padding: 0.65rem; border: 1px solid #CBD5E1; border-radius: 6px; font-family: inherit;"></textarea>
                </div>

                <button type="submit" class="btn btn-primary" style="padding: 0.65rem 2rem; background: #F59E0B; border-color: #F59E0B;">
                    <i class="fas fa-paper-plane"></i> نشر التقييم
                </button>
            </form>
        </div>
    </div>
<?php endif; ?>

<!-- Previous Feedback List -->
<div class="detail-panel">
    <div class="detail-panel-header">
        <div class="detail-panel-title">
            <i class="fas fa-clock-rotate-left" style="color: var(--color-primary);"></i>
            <span>سجل تقييماتي السابقة</span>
        </div>
    </div>

    <div class="detail-panel-body" style="padding: 0;">
        <?php if (empty($myFeedbacks)): ?>
            <div style="padding: 3rem 1.5rem; text-align: center; color: #64748B;">
                <i class="fas fa-star" style="font-size: 2.5rem; color: #CBD5E1; margin-bottom: 0.75rem;"></i>
                <p style="margin: 0; font-weight: 600;">لم تقومي بنشر أي تقييمات بعد</p>
            </div>
        <?php else: ?>
            <?php foreach ($myFeedbacks as $fb): ?>
                <div style="padding: 1.25rem; border-bottom: 1px solid #F1F5F9;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.5rem;">
                        <div>
                            <span style="font-weight: 700; color: #1E293B;"><?= htmlspecialchars($fb['tailor_name']) ?></span>
                            <span style="color: #64748B; font-size: 0.85rem; margin-right: 0.5rem;">(طلب <?= htmlspecialchars($fb['order_number']) ?> - <?= htmlspecialchars($fb['item_type']) ?>)</span>
                        </div>
                        <div style="color: #F59E0B; font-size: 0.95rem;">
                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star<?= $i <= $fb['rating'] ? '' : '-o' ?>"></i>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <?php if (!empty($fb['comment'])): ?>
                        <p style="margin: 0 0 0.5rem; color: #334155; font-size: 0.9rem; line-height: 1.5;"><?= nl2br(htmlspecialchars($fb['comment'])) ?></p>
                    <?php endif; ?>
                    <small style="color: #94A3B8; font-size: 0.75rem;"><?= date('d M Y', strtotime($fb['created_at'])) ?></small>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

