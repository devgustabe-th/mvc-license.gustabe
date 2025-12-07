<nav id="sidebar">
    <div class="sidebar-header">
        <h4 class="mb-0 fw-bold"><i class="fas fa-cube" style="color: var(--primary-red);"></i> GUSTABE</h4>
        <small style="color: rgba(255,255,255,0.5);">License Manager</small>
    </div>

    <ul class="list-unstyled components mt-4 mb-3">
        <li>
            <a href="<?php echo BASE_URL; ?>index.php?page=dashboard" class="nav-link <?php echo ($current_page == 'dashboard') ? 'active' : ''; ?>">
                <i class="fas fa-chart-pie"></i> Dashboard
            </a>
        </li>
        <li>
            <a href="<?php echo BASE_URL; ?>index.php?page=products" class="nav-link <?php echo ($current_page == 'products') ? 'active' : ''; ?>">
                <i class="fas fa-box-open"></i> Products
            </a>
        </li>
        <li>
            <a href="<?php echo BASE_URL; ?>index.php?page=keys" class="nav-link <?php echo ($current_page == 'keys') ? 'active' : ''; ?>">
                <i class="fas fa-key"></i> License Keys
            </a>
        </li>
        <li>
            <a href="<?php echo BASE_URL; ?>index.php?page=customers" class="nav-link <?php echo ($current_page == 'customers') ? 'active' : ''; ?>">
                <i class="fas fa-users"></i> Customers
            </a>
        </li>
        <li>
            <a href="<?php echo BASE_URL; ?>index.php?page=versions" class="nav-link <?php echo ($current_page == 'versions') ? 'active' : ''; ?>">
                <i class="fas fa-cloud-upload-alt"></i> Versions
            </a>
        </li>
        <li>
            <a href="<?php echo BASE_URL; ?>index.php?page=integration" class="nav-link <?php echo ($current_page == 'integration') ? 'active' : ''; ?>">
                <i class="fas fa-code"></i> Integration
            </a>
        </li>
        <li>
            <a href="<?php echo BASE_URL; ?>index.php?page=expenses" class="nav-link <?php echo ($current_page == 'expenses') ? 'active' : ''; ?>">
                <i class="fas fa-file-invoice-dollar"></i> Expenses
            </a>
        </li>
        <li>
            <a href="<?php echo BASE_URL; ?>index.php?page=accounting" class="nav-link <?php echo ($current_page == 'accounting') ? 'active' : ''; ?>">
                <i class="fas fa-chart-line"></i> Accounting
            </a>
        </li>
        
        <?php if(isSuperAdmin()): ?>
        <li>
            <a href="<?php echo BASE_URL; ?>index.php?page=users" class="nav-link <?php echo ($current_page == 'users') ? 'active' : ''; ?>">
                <i class="fas fa-user-shield"></i> Users
            </a>
        </li>
        <?php endif; ?>
    </ul>

    <div class="user-panel">
        <div class="d-flex align-items-center mb-3">
            <div class="avatar rounded-circle text-center me-3" style="width:40px; height:40px; line-height:40px; background: rgba(255,255,255,0.1); color: #fff;">
                <i class="fas fa-user"></i>
            </div>
            <div style="line-height: 1.2;">
                <div class="fw-bold text-white"><?php echo $_SESSION['username'] ?? 'Admin'; ?></div>
                <small style="color: var(--primary-red); font-weight:600; font-size: 0.75rem; text-transform: uppercase;"><?php echo $_SESSION['role'] ?? '-'; ?></small>
            </div>
        </div>
        <a href="<?php echo BASE_URL; ?>index.php?page=logout" class="btn btn-sm w-100" style="background: rgba(255,255,255,0.1); color: #fff; border:none;">
            <i class="fas fa-sign-out-alt me-1"></i> Logout
        </a>
    </div>
</nav>

<div id="content">
    <nav class="navbar navbar-expand-lg navbar-dark d-md-none mb-3">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h1 fw-bold">GUSTABE</span>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#sidebar">
                <span class="navbar-toggler-icon"></span>
            </button>
        </div>
    </nav>