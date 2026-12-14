<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blank Page - Spark Admin Premium Bootstrap 5 Admin Dashboard Template</title>

    <!-- SEO Optimization -->
    <meta name="description" content="Blank Page - Spark Admin Premium Bootstrap 5 Admin Dashboard Template">
    <meta name="author" content="Spark Admin Team">

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('assets/images/favicon.ico') }}">

    <!-- Local Third-Party Libraries (100% Offline Compatible) -->
    <link rel="stylesheet" href="{{ asset('assets/libs/bootstrap/css/bootstrap.min.css') }}">

    <link rel="stylesheet" href="{{ asset('assets/libs/bootstrap-icons/bootstrap-icons.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/libs/apexcharts/apexcharts.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/libs/flatpickr/flatpickr.min.css') }}">

    <!-- Main Design System & Custom Stylesheet -->
    <link rel="stylesheet" href="{{ asset('assets/css/main.css') }}">
    <title>Document</title>
</head>

<body>

    <!-- ==========================================
         START: Sidebar Component
         Highly polished, dark-green navigation
         ========================================== -->
    <div class="sidebar-wrapper" id="sidebar">
        <!-- Brand Logo / Identity -->
        <a href="index.html" class="sidebar-brand">
            <i class="bi bi-asterisk"></i>
            <span>Spark Admin</span>
        </a>

        <!-- Navigation Menu -->
        <div class="flex-grow-1 overflow-y-auto">
            <!-- Group: Menu -->
            <div class="sidebar-menu-section">
                <div class="sidebar-menu-title">Menu</div>
                <ul class="sidebar-menu-list">
                    <li class="sidebar-menu-item">
                        <a href="{{ route('dashboard.index') }}"
                            class="sidebar-menu-link {{ request()->is('dashboard') ? 'active' : '' }}"
                            id="menu-Dashboard" title="Dashboard">
                            <i class="bi bi-grid-fill"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    {{-- <li class="sidebar-menu-item">
                        <a href="{{ route('family.index') }}"
                            class="sidebar-menu-link {{ request()->is('family') ? 'active' : '' }}" id="menu-Family"
                            title="Family">
                            <i class="bi bi-people-fill"></i>
                            <span>Family</span>
                        </a>
                    </li> --}}
                    <li class="sidebar-menu-item">
                        <a href="{{ route('bank-accounts.index') }}"
                            class="sidebar-menu-link {{ request()->is('bank-accounts') ? 'active' : '' }}"
                            id="menu-BankAccounts" title="Bank Accounts">
                            <i class="bi bi-bank2"></i>
                            <span>Bank Accounts</span>
                        </a>
                    </li>
                </ul>

            </div>

            <!-- Group: Components -->
            <div class="sidebar-menu-section">
                <div class="sidebar-menu-title">Activities</div>
                <ul class="sidebar-menu-list">
                    <li class="sidebar-menu-item">
                        <a href="{{ route('categories.index') }}"
                            class="sidebar-menu-link {{ request()->is('categories') ? 'active' : '' }}" id="Categories"
                            title="Categories">
                            <i class="bi bi-tags-fill"></i>
                            <span>Categories</span>
                        </a>
                    </li>
                    <li class="sidebar-menu-item">
                        <a href="{{ route('transactions.index') }}"
                            class="sidebar-menu-link {{ request()->is('transactions') ? 'active' : '' }}"
                            id="menu-Transactions" title="Transactions">
                            <i class="bi bi-wallet-fill"></i>
                            <span>Transactions</span>
                        </a>
                    </li>
                    <li class="sidebar-menu-item">
                        <a href="{{ route('monthly-expectations.index') }}"
                            class="sidebar-menu-link {{ request()->is('monthly-expectations') ? 'active' : '' }}"
                            id="menu-MonthlyExpectations" title="Monthly Expectations">
                            <i class="bi bi-piggy-bank-fill"></i>
                            <span>Monthly Expectations</span>
                        </a>
                    </li>
                    <li class="sidebar-menu-item">
                        <a href="{{ route('history.index') }}"
                            class="sidebar-menu-link {{ request()->is('history') ? 'active' : '' }}" id="menu-History"
                            title="History">
                            <i class="bi bi-file-earmark-spreadsheet-fill"></i>
                            <span>History</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Sidebar Profile Card (Dynamic Footer) -->
        <div class="sidebar-profile">
            <img src="{{ Auth::user()->avatar ? asset(Auth::user()->avatar) : asset('assets/images/avatar.png') }}"
                alt="{{ Auth::user()->name }}" class="navbar-profile-img" style="object-fit: cover;">
            <div class="sidebar-profile-info">
                <div class="sidebar-profile-name">{{ Auth::user()->name }}</div>
                <div class="sidebar-profile-email">{{ Auth::user()->role }}</div>
            </div>
        </div>
    </div>
    <!-- ==========================================
         END: Sidebar Component
         ========================================== -->


    <!-- ==========================================
         START: Main Content Area
         ========================================== -->
    <div class="main-wrapper">

        <!-- START: Top Navbar Component -->
        <header class="navbar-custom">
            <div class="navbar-left">
                <!-- Desktop sidebar toggle (visible on large screens only) -->
                <button class="btn-desktop-toggle d-none d-xl-flex align-items-center justify-content-center me-3"
                    id="desktop-sidebar-toggle" aria-label="Minimize Sidebar">
                    <i class="bi bi-chevron-bar-left"></i>
                </button>
                <!-- Mobile sidebar toggle -->
                <button class="sidebar-toggle-btn me-2" id="sidebar-toggle" aria-label="Toggle Navigation">
                    <i class="bi bi-list"></i>
                </button>

                <!-- Quick Actions Dropdown -->
                <div class="dropdown ms-2">
                    <button class="btn-quick-action dropdown-toggle" type="button" data-bs-toggle="dropdown"
                        aria-expanded="false" id="quick-actions-dropdown">
                        <i class="bi bi-plus-lg"></i>
                        <span>Create</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-quick-action" aria-labelledby="quick-actions-dropdown">
                        <li class="dropdown-header">Quick Create</li>
                        <li><a class="dropdown-item" href="{{ route('transactions.create') }}"><i
                                    class="bi bi-wallet-fill"></i> new
                                transaction</a></li>
                        <li><a class="dropdown-item" href="{{ route('bank-accounts.create') }}"><i
                                    class="bi bi-bank2"></i> new Bank
                                Account</a>
                        </li>

                        <li><a class="dropdown-item" href="{{ route('categories.create') }}"><i
                                    class="bi bi-tags-fill"></i> new Category</a>
                        </li>
                        <li><a class="dropdown-item" href="{{ route('monthly-expectations.create') }}"><i
                                    class="bi bi-piggy-bank-fill"></i> new
                                Expectations</a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Mid navbar: search pill -->
            <div class="navbar-search-wrapper">
                {{-- <input type="text" class="navbar-search-input" placeholder="Search anything in Spark..."
                    id="main-search">
                <button class="navbar-search-btn" aria-label="Search">
                    <i class="bi bi-search"></i>
                </button> --}}
            </div>

            <!-- Right actions -->
            <div class="navbar-actions">
                <!-- Fullscreen Toggle -->
                <button class="navbar-action-btn me-1" aria-label="Toggle Fullscreen" id="btn-fullscreen">
                    <i class="bi bi-arrows-fullscreen"></i>
                </button>


                <!-- Profile Dropdown -->
                <div class="dropdown ms-2">
                    <button class="navbar-profile-btn dropdown-toggle" type="button" data-bs-toggle="dropdown"
                        aria-expanded="false" id="profile-dropdown">
                        <img src="{{ Auth::user()->avatar ? asset(Auth::user()->avatar) : asset('assets/images/avatar.png') }}"
                            alt="{{ Auth::user()->name }}" class="navbar-profile-img" style="object-fit: cover;">
                        <span class="navbar-profile-name d-none d-md-inline">{{ Auth::user()->name }}</span>
                        <i class="bi bi-chevron-down navbar-profile-caret"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end dropdown-menu-profile"
                        aria-labelledby="profile-dropdown">
                        <li class="dropdown-header">Welcome !</li>
                        <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-person"></i>
                                My Account</a></li>

                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li>
                            <div>

                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit"
                                        class="dropdown-item text-danger d-flex align-items-center gap-2">
                                        <i class="bi bi-box-arrow-right"></i>
                                        <span>Logout</span>
                                    </button>
                                </form>
                            </div>

                        </li>
                    </ul>
                </div>
            </div>
        </header>
        <!-- END: Top Navbar Component -->

        <!-- START: Page Header Banner -->
        <div class="page-header">
            <div>
                <h1 class="page-title">@yield('title')</h1>
                <p class="page-subtitle">@yield('subtitle')</p>
            </div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="index.html"
                            class="text-decoration-none text-muted-green">Home</a></li>
                    <li class="breadcrumb-item active text-main" aria-current="page">@yield('title')</li>
                </ol>
            </nav>
        </div>
        <!-- END: Page Header Banner -->

        <!-- START: Blank Page Content Area -->

        @yield('content')

        <!-- END: Blank Page Content Area -->


        <!-- START: Footer Component -->
        <footer class="footer-custom">
            <div class="footer-left">
                <span class="footer-logo">
                    <i class="bi bi-asterisk"></i> Spark Admin
                </span>
                <span class="footer-separator">|</span>
                <span class="footer-copy">&copy; 2026 Made with <i
                        class="bi bi-heart-fill text-danger footer-heart"></i> by<a
                        href="https://sparkadminpro.gumroad.com/" target="_blank">Spark Admin</a>• Distributed by <a
                        href="https://www.themewagon.com/" target="_blank">ThemeWagon</a> </span>
            </div>
            <div class="footer-right">
                <ul class="footer-links">
                    <li><a href="#" class="footer-link">Overview</a></li>
                    <li><a href="#" class="footer-link">Statistics</a></li>
                    <li><a href="#" class="footer-link">Help & Documentation</a></li>
                    <li><a href="#" class="footer-link">Status <span class="status-dot"></span></a></li>
                </ul>
            </div>
        </footer>
        <!-- END: Footer Component -->

    </div>
    <!-- ==========================================
         END: Main Content Area
         ========================================== -->

    <!-- Local Third-Party Libraries Script dependencies -->
    <script src="{{ asset('assets/libs/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/libs/apexcharts/apexcharts.min.js') }}"></script>
    <script src="{{ asset('assets/libs/flatpickr/flatpickr.min.js') }}"></script>

    <!-- Local dashboard interactions controller -->
    <script src="{{ asset('assets/js/dashboard.js') }}"></script>
</body>

</html>
