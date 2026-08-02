<?php
$current = basename($_SERVER['SCRIPT_NAME']);
$navBase = $navBase ?? '';   // '' for views/*.php, '../' for views/admin/*.php
$apiBase = $assetBase ?? '../'; // api/ sits next to assets/ at project root
?>
<aside class="cm-sidebar" id="cmSidebar">
    <div class="cm-sidebar-brand">
        <i class="fa-solid fa-calendar-days"></i>
        <span>CalMate</span>
    </div>

    <nav class="cm-nav">
        <a href="<?= $navBase ?>dashboard.php" class="cm-nav-link <?= $current === 'dashboard.php' && !$navBase ? 'active' : '' ?>">
            <i class="fa-solid fa-gauge"></i> <span>Dashboard</span>
        </a>
        <a href="<?= $navBase ?>calendar.php" class="cm-nav-link <?= $current === 'calendar.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-calendar"></i> <span>Calendar</span>
        </a>
        <a href="<?= $navBase ?>profile.php" class="cm-nav-link <?= $current === 'profile.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-user"></i> <span>Profile</span>
        </a>
        <a href="<?= $navBase ?>settings.php" class="cm-nav-link <?= $current === 'settings.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-gear"></i> <span>Settings</span>
        </a>
        <a href="<?= $navBase ?>report.php?type=monthly" class="cm-nav-link <?= $current === 'report.php' ? 'active' : '' ?>">
            <i class="fa-solid fa-file-lines"></i> <span>Reports</span>
        </a>
        <?php if (is_admin()): ?>
        <div class="cm-nav-divider">Admin</div>
        <a href="<?= $navBase ? '' : 'admin/' ?>dashboard.php" class="cm-nav-link <?= $current === 'dashboard.php' && $navBase ? 'active' : '' ?>">
            <i class="fa-solid fa-shield-halved"></i> <span>Admin Panel</span>
        </a>
        <?php endif; ?>
    </nav>

    <div class="cm-sidebar-footer">
        <a href="<?= $apiBase ?>api/logout.php" class="cm-nav-link text-danger" onclick="return confirm('Log out of CalMate?')">
            <i class="fa-solid fa-right-from-bracket"></i> <span>Logout</span>
        </a>
    </div>
</aside>
