<?php
/**
 * AROVA — Unified Page Header Component
 * Strict implementation of AQ Admin Design System (references/page-header.md).
 *
 * Variables expected:
 * @var string $pageTitle Current strong page title
 * @var string|null $pageSubtitle Optional small subtitle
 * @var array $breadcrumbs Array of ['title' => '...', 'url' => '...']
 * @var string|null $backUrl Optional back button destination
 * @var string|null $pageActionsHtml Optional HTML string for page-level actions
 */

$breadcrumbs = $breadcrumbs ?? [];
$backUrl = $backUrl ?? null;
$pageSubtitle = $pageSubtitle ?? null;
$pageActionsHtml = $pageActionsHtml ?? null;
?>

<div class="page-header">
    
    <!-- Right side (RTL): Back Button + Breadcrumbs + Strong Title -->
    <div class="page-header-right">
        <?php if (!empty($backUrl)): ?>
            <a href="<?= htmlspecialchars($backUrl) ?>" class="back-btn" title="رجوع" aria-label="رجوع">
                <i class="fa-solid fa-arrow-right"></i>
            </a>
        <?php endif; ?>

        <div class="page-title-box">
            <?php if (!empty($breadcrumbs)): ?>
                <nav class="breadcrumbs" aria-label="مسار التنقل">
                    <?php 
                    $count = count($breadcrumbs);
                    foreach ($breadcrumbs as $idx => $bc): 
                        $isLast = ($idx === $count - 1);
                    ?>
                        <?php if (!empty($bc['url']) && !$isLast): ?>
                            <a href="<?= htmlspecialchars($bc['url']) ?>" class="breadcrumb-link"><?= htmlspecialchars($bc['title']) ?></a>
                            <span class="breadcrumb-sep">/</span>
                        <?php else: ?>
                            <span style="color: #0F172A; font-weight: 600;"><?= htmlspecialchars($bc['title']) ?></span>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>

            <h1 class="page-title"><?= htmlspecialchars($pageTitle) ?></h1>
            <?php if (!empty($pageSubtitle)): ?>
                <div class="page-subtitle"><?= htmlspecialchars($pageSubtitle) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Left side (RTL): Page-level Actions -->
    <?php if (!empty($pageActionsHtml)): ?>
        <div class="page-header-actions">
            <?= $pageActionsHtml ?>
        </div>
    <?php endif; ?>

</div>
