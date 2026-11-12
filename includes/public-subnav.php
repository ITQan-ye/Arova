<?php
/**
 * AROVA — Unified Public Sub-Navigation & Breadcrumb Bar
 * Placed at the top-right of subpages, avoiding redundant page titles.
 *
 * @var array $breadcrumbs Array of ['title' => '...', 'url' => '...']
 */

$breadcrumbs = $breadcrumbs ?? [
    ['title' => 'الرئيسية', 'url' => getBaseUrl('index.php')]
];
?>

<div class="page-subnav-bar">
    <div class="container page-subnav-container">
        <a href="javascript:history.back()" class="subnav-back-btn" title="رجوع للصفحة السابقة" aria-label="رجوع">
            <i class="fa-solid fa-arrow-right"></i>
        </a>
        <nav class="page-breadcrumbs" aria-label="مسار التنقل">
            <?php 
            $totalBc = count($breadcrumbs);
            foreach ($breadcrumbs as $idx => $bc): 
                $isLast = ($idx === $totalBc - 1);
            ?>
                <?php if (!empty($bc['url']) && !$isLast): ?>
                    <a href="<?= htmlspecialchars($bc['url']) ?>" class="breadcrumb-link"><?= htmlspecialchars($bc['title']) ?></a>
                    <span class="breadcrumb-sep">/</span>
                <?php else: ?>
                    <span class="breadcrumb-current"><?= htmlspecialchars($bc['title']) ?></span>
                <?php endif; ?>
            <?php endforeach; ?>
        </nav>
    </div>
</div>

