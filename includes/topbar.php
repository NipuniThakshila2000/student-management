<div class="topbar">
    <div class="d-flex align-items-center gap-3">
        <button class="btn btn-outline-primary d-lg-none" id="menuToggle">
            <i class="bi bi-list"></i>
        </button>
        <div></div>
    </div>

    <div class="d-flex align-items-center gap-3">
        <div class="dropdown">
            <button class="profile-btn dropdown-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="profile-avatar">
                    <?php echo strtoupper(substr($_SESSION['full_name'] ?? 'A', 0, 1)); ?>
                </span>

                <span class="fw-semibold text-dark d-none d-md-inline">
                    <?php echo htmlspecialchars($_SESSION['full_name'] ?? 'Admin'); ?>
                </span>
            </button>

            <ul class="dropdown-menu dropdown-menu-end shadow border-0">
                <li>
                    <a class="dropdown-item" href="my_profile.php">
                        <i class="bi bi-person-circle me-2"></i> My Profile
                    </a>
                </li>
                <li>
                    <a class="dropdown-item" href="account_settings.php">
                        <i class="bi bi-gear me-2"></i> Account Settings
                    </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <a class="dropdown-item" href="logout.php">
                        <i class="bi bi-box-arrow-right me-2"></i> Logout
                    </a>
                </li>
            </ul>
        </div>
    </div>
</div>