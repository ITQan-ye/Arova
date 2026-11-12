<?php
/**
 * AROVA — View Switcher Include Component (Phase 4)
 * Renders Table View & Card View toggle buttons.
 *
 * @var string $viewKey Unique key for saving preference (e.g. 'admin_users', 'customer_orders')
 * @var string $tableTargetId HTML id of the table container
 * @var string $cardTargetId HTML id of the cards container
 * @var string $defaultView 'table' or 'card'
 */

$viewKey = $viewKey ?? 'default_view';
$tableTargetId = $tableTargetId ?? 'tableViewContainer';
$cardTargetId = $cardTargetId ?? 'cardViewContainer';
$defaultView = $defaultView ?? 'table';
?>

<div class="view-switcher" 
     data-view-switcher 
     data-view-key="<?= htmlspecialchars($viewKey) ?>" 
     data-target-table="<?= htmlspecialchars($tableTargetId) ?>" 
     data-target-card="<?= htmlspecialchars($cardTargetId) ?>" 
     data-default-view="<?= htmlspecialchars($defaultView) ?>">
    <button type="button" class="view-btn active" data-view="table" title="عرض البيانات في جدول">
        <i class="fa-solid fa-table-cells"></i>
        <span>جدول</span>
    </button>
    <button type="button" class="view-btn" data-view="card" title="عرض البيانات في بطاقات">
        <i class="fa-solid fa-grip"></i>
        <span>بطاقات</span>
    </button>
</div>
