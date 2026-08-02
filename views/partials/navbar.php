<?php $apiBase = $assetBase ?? '../'; $navBase = $navBase ?? ''; ?>
<header class="cm-topbar">
    <button class="cm-burger" id="cmBurger" aria-label="Toggle sidebar">
        <i class="fa-solid fa-bars"></i>
    </button>

    <div class="cm-topbar-search">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" id="cmGlobalSearch" placeholder="Search events by title, category, location...">
    </div>

    <div class="cm-topbar-actions">
        <button class="cm-icon-btn" id="cmThemeToggle" title="Toggle dark mode">
            <i class="fa-solid fa-moon"></i>
        </button>

        <div class="cm-dropdown">
            <button class="cm-icon-btn" id="cmNotifBtn" title="Notifications">
                <i class="fa-solid fa-bell"></i>
                <span class="cm-badge" id="cmNotifBadge" style="display:none;">0</span>
            </button>
            <div class="cm-dropdown-menu" id="cmNotifMenu">
                <div class="cm-dropdown-header">Notifications</div>
                <div id="cmNotifList" class="cm-notif-list">
                    <div class="cm-empty-mini">No notifications yet.</div>
                </div>
            </div>
        </div>

        <div class="cm-dropdown">
            <button class="cm-profile-btn" id="cmProfileBtn">
                <img src="<?= $apiBase ?>assets/images/default-avatar.png" alt="avatar" class="cm-avatar-sm"
                     onerror="this.src='https://ui-avatars.com/api/?background=4361ee&color=fff&name=<?= urlencode($_SESSION['name'] ?? 'U') ?>'">
                <span class="d-none d-md-inline"><?= e($_SESSION['name'] ?? '') ?></span>
            </button>
            <div class="cm-dropdown-menu" id="cmProfileMenu">
                <a href="<?= $navBase ?? '' ?>profile.php"><i class="fa-solid fa-user"></i> My Profile</a>
                <a href="<?= $navBase ?? '' ?>settings.php"><i class="fa-solid fa-gear"></i> Settings</a>
                <a href="<?= $apiBase ?>api/logout.php" onclick="return confirm('Log out of CalMate?')"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
            </div>
        </div>
    </div>
</header>
