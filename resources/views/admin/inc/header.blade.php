@php
    $routeName = \Illuminate\Support\Facades\Route::currentRouteName() ?? '';

    $sections = [
        'admin.home' => 'Dashboard',
        'admin.cats' => 'Categories',
        'admin.trainers' => 'Trainers',
        'admin.courses' => 'Courses',
        'admin.students' => 'Students',
        'admin.requests' => 'Requests',
        'admin.reviews' => 'Reviews',
        'admin.profile' => 'Profile',
    ];

    $pageTitle = 'Dashboard';

    foreach ($sections as $prefix => $label) {
        if ($routeName === $prefix || \Illuminate\Support\Str::startsWith($routeName, $prefix . '.')) {
            $pageTitle = $label;
        }
    }

    $adminName = auth('admin')->user()->username ?? 'Admin';
    $adminInitials = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($adminName, 0, 1));

    // The sidebar shows how many enrolment requests are still waiting, on every
    // dashboard page, so nobody has to open the dashboard to notice them. The
    // dashboard banner and the requests queue ask the same class, so the three
    // numbers cannot drift apart.
    $pendingRequests = \App\Support\EnrollmentRequests::pendingCount();

    // Reviews wait for a decision the same way, so the sidebar says how many
    // are waiting there too.
    $pendingReviews = \Illuminate\Support\Facades\DB::table('reviews')
        ->where('status', \App\Models\Review::PENDING)
        ->count();
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }} · Learning Academy Admin</title>
    <meta name="description" content="Learning Academy admin console, {{ $pageTitle }}: manage categories, trainers and courses, and answer enrolment requests.">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet"
          integrity="sha384-EVSTQN3/azprG1Anm3QDgpJLIm9Nao0Yz1ztcQTwFspd3yD65VohhpuuCOmLASjC" crossorigin="anonymous">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@500;600;700&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link href="{{ asset('admin/css/admin.css') }}" rel="stylesheet">
    @stack('styles')
</head>

<body class="admin-body">

<div class="admin-nav-backdrop" aria-hidden="true"></div>

<div class="admin-shell">
    <aside class="admin-sidebar" id="admin-sidebar">
        <a class="admin-brand" href="{{ route('admin.home') }}">
            <span class="brand-mark">E</span>
            <span class="brand-text">
                <strong>Etrain</strong>
                <span>Learning Academy</span>
            </span>
        </a>

        <nav class="admin-nav">
            <span class="admin-nav-label">Manage</span>

            <a class="{{ request()->routeIs('admin.home') ? 'active' : '' }}" href="{{ route('admin.home') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/></svg>
                Dashboard
            </a>

            <a class="{{ request()->routeIs('admin.cats.*') ? 'active' : '' }}" href="{{ route('admin.cats.index') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
                Categories
            </a>

            <a class="{{ request()->routeIs('admin.trainers.*') ? 'active' : '' }}" href="{{ route('admin.trainers.index') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                Trainers
            </a>

            <a class="{{ request()->routeIs('admin.courses.*') ? 'active' : '' }}" href="{{ route('admin.courses.index') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                Courses
            </a>

            <a class="{{ request()->routeIs('admin.students.*') ? 'active' : '' }}" href="{{ route('admin.students.index') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10 12 5 2 10l10 5 10-5z"/><path d="M6 12v5c0 1.7 2.7 3 6 3s6-1.3 6-3v-5"/></svg>
                Students
            </a>

            <a class="{{ request()->routeIs('admin.requests.*') ? 'active' : '' }}" href="{{ route('admin.requests.index') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg>
                Requests
                @if ($pendingRequests > 0)
                    <span class="nav-badge">{{ $pendingRequests }}</span>
                @endif
            </a>

            <a class="{{ request()->routeIs('admin.reviews.*') ? 'active' : '' }}" href="{{ route('admin.reviews.index') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M12 17.27 18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg>
                Reviews
                @if ($pendingReviews > 0)
                    <span class="nav-badge">{{ $pendingReviews }}</span>
                @endif
            </a>

            <span class="admin-nav-label">Account</span>

            <a class="{{ request()->routeIs('admin.profile.*') ? 'active' : '' }}" href="{{ route('admin.profile.edit') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                Profile
            </a>
        </nav>

        <div class="admin-sidebar-foot">
            <a href="{{ route('front.homepage') }}" target="_blank" rel="noopener">View the site
                <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17 17 7"/><path d="M8 7h9v9"/></svg>
            </a>
            <p>Signed in as {{ $adminName }}</p>
        </div>
    </aside>

    <div class="admin-workspace">
        <header class="admin-topbar">
            <button class="admin-nav-toggle" type="button" aria-controls="admin-sidebar" aria-expanded="false"
                    aria-label="Open the menu">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="17" x2="20" y2="17"/></svg>
            </button>

            <div>
                {{-- the page name is already the title on the line above, so the
                     trail that repeated it ("Admin / Trainers") is gone --}}
                <p class="topbar-title">{{ $pageTitle }}</p>
            </div>

            <div class="topbar-user">
                <a class="d-inline-flex align-items-center gap-2 text-decoration-none"
                   href="{{ route('admin.profile.edit') }}" title="Open your profile">
                    <span class="avatar">{{ $adminInitials }}</span>
                    <span class="topbar-name">{{ $adminName }}</span>
                </a>

                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="btn-logout">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        Logout
                    </button>
                </form>
            </div>
        </header>

        <main class="admin-content">
