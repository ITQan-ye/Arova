<?php
/**
 * AROVA — Tailor Portal: Customer Feedback & Reviews
 * Use Case: UC-ADM-01
 */

defined('AROVA_ACCESS') or define('AROVA_ACCESS', true);
require_once __DIR__ . '/includes/bootstrap.php';

// Fetch Reviews for this tailor
$stmt = $db->prepare("
    SELECT f.*, u_cust.full_name AS customer_name, o.order_number, o.item_type
    FROM feedback f
    JOIN customers c ON f.customer_id = c.id
    JOIN users u_cust ON c.user_id = u_cust.id
    LEFT JOIN orders o ON f.order_id = o.id
    WHERE f.target_type = 'tailor' AND (f.target_id = ? OR o.tailor_id = ?)
    ORDER BY f.id DESC
");
$stmt->execute([$tailorId, $tailorId]);
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Rating Breakdown
$breakdown = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
foreach ($reviews as $r) {
    $stars = (int)$r['rating'];
    if (isset($breakdown[$stars])) {
        $breakdown[$stars]++;
    }
}

$activeMenu = 'reviews';
$pageTitle = 'تقييمات وآراء العميلات';
$pageSubtitle = 'متابعة تقييمات الجودة والاتقان ورضا العميلات عن فساتين وتصاميم الخياط';
$breadcrumbs = [
    ['title' => 'الرئيسية', 'url' => 'dashboard.php'],
    ['title' => 'تقييمات العميلات', 'url' => '']
];

$pageActions = '
    <a href="reviews.php" class="btn-icon-only" title="تحديث"><i class="fas fa-arrows-rotate"></i></a>
    <a href="profile.php" class="btn-icon-only" title="الملف المهني"><i class="fas fa-store"></i></a>
';

require_once __DIR__ . '/includes/layout-start.php';
?>

<div class="two-col-layout">
    
    <!-- Right Main Column: Reviews List -->
    <div class="two-col-main">
        <div class="detail-panel">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-comments" style="color: var(--color-primary);"></i>
                    <span>سجل تعليقات وتقييمات العميلات (إجمالي <?= count($reviews) ?> تقييم)</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 1.25rem;">
                
                <?php if (empty($reviews)): ?>
                    <div style="text-align: center; padding: 3rem 1.5rem; color: #94A3B8;">
                        <i class="fas fa-star" style="font-size: 2.5rem; color: #CBD5E1; margin-bottom: 0.75rem;"></i>
                        <h4 style="font-size: 1.05rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem;">لا توجد تقييمات مسجلة بعد</h4>
                        <p style="margin: 0; font-size: 0.85rem;">عند اكتمال وتسليم طلبات التفصيل للعميلات، ستظهر تقييماتهن وتعليقاتهن هنا.</p>
                    </div>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 1rem;">
                        <?php foreach ($reviews as $rev): ?>
                            <div style="padding: 1rem; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 8px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem; flex-wrap: wrap; gap: 0.5rem;">
                                    <div>
                                        <strong style="color: #1E293B; font-size: 0.95rem;"><?= htmlspecialchars($rev['customer_name']) ?></strong>
                                        <?php if (!empty($rev['order_number'])): ?>
                                            <span style="font-size: 0.76rem; color: #64748B; margin-right: 0.5rem;">
                                                (طلب: <?= htmlspecialchars($rev['order_number']) ?> — <?= htmlspecialchars($rev['item_type'] ?? '') ?>)
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 0.35rem;">
                                        <?php for ($s = 1; $s <= 5; $s++): ?>
                                            <i class="fas fa-star" style="color: <?= $s <= $rev['rating'] ? '#F59E0B' : '#E2E8F0' ?>; font-size: 0.82rem;"></i>
                                        <?php endfor; ?>
                                        <span style="font-size: 0.75rem; color: #94A3B8; margin-right: 0.5rem;"><?= date('Y-m-d', strtotime($rev['created_at'])) ?></span>
                                    </div>
                                </div>

                                <?php if (!empty($rev['comment'])): ?>
                                    <p style="margin: 0; font-size: 0.85rem; color: #334155; line-height: 1.6;">
                                        <?= nl2br(htmlspecialchars($rev['comment'])) ?>
                                    </p>
                                <?php else: ?>
                                    <span style="font-size: 0.78rem; color: #94A3B8; font-style: italic;">تقييم بالنجوم دون كتابة تعليق نصي.</span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <!-- Left Column: Rating Summary Card -->
    <div class="two-col-side">
        <div class="detail-panel" style="position: sticky; top: 1rem;">
            <div class="detail-panel-header">
                <div class="detail-panel-title">
                    <i class="fas fa-chart-simple" style="color: var(--color-primary);"></i>
                    <span>مؤشر التقييم العام</span>
                </div>
            </div>
            <div class="detail-panel-body" style="padding: 1.25rem;">
                <div style="text-align: center; margin-bottom: 1.25rem;">
                    <div style="font-size: 2.5rem; font-weight: 800; color: var(--color-primary); line-height: 1;">
                        <?= number_format($tailor['rating_avg'], 1) ?>
                    </div>
                    <div style="margin: 0.35rem 0;">
                        <?php
                        $rounded = round((float)$tailor['rating_avg']);
                        for ($s = 1; $s <= 5; $s++):
                        ?>
                            <i class="fas fa-star" style="color: <?= $s <= $rounded ? '#F59E0B' : '#E2E8F0' ?>; font-size: 0.95rem;"></i>
                        <?php endfor; ?>
                    </div>
                    <div style="font-size: 0.78rem; color: #64748B;">بناءً على <?= (int)$tailor['rating_count'] ?> تقييم موثق</div>
                </div>

                <!-- Star Distribution Bars -->
                <div style="display: flex; flex-direction: column; gap: 0.4rem; font-size: 0.78rem;">
                    <?php for ($st = 5; $st >= 1; $st--): ?>
                        <?php
                        $c = $breakdown[$st] ?? 0;
                        $pct = count($reviews) > 0 ? round(($c / count($reviews)) * 100) : 0;
                        ?>
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <span style="width: 45px; color: #64748B;"><?= $st ?> نجوم</span>
                            <div style="flex: 1; height: 7px; background: #E2E8F0; border-radius: 999px; overflow: hidden;">
                                <div style="width: <?= $pct ?>%; height: 100%; background: #F59E0B; border-radius: 999px;"></div>
                            </div>
                            <span style="width: 25px; text-align: left; color: #64748B; font-weight: 600;"><?= $c ?></span>
                        </div>
                    <?php endfor; ?>
                </div>
            </div>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/includes/layout-end.php'; ?>

