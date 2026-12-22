<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ config('app.name', 'SaaSApps') }} &mdash; Learning Portal</title>

        <!-- Local Preloaded Typefaces -->
        <link rel="preload" href="/css/fonts/ABCMarist-Regular.woff2" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="/css/fonts/Inter-Regular.woff2" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="/css/fonts/Inter-Medium.woff2" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="/css/fonts/Inter-SemiBold.woff2" as="font" type="font/woff2" crossorigin>

        <!-- Stylesheets -->
        <link rel="stylesheet" href="/css/app/style.min.css">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <link rel="stylesheet" href="/css/custom.css">

        @stack('styles')
    </head>
    <body data-theme="theme-Greylight" class="svgstroke-a admin-layout-body">
        <main class="container-fluid px-0 position-relative admin-layout-shell"
              x-data="{ sidebarOpen: false }"
              @keydown.escape.window="sidebarOpen = false"
              x-effect="document.body.classList.toggle('sidebar-drawer-open', sidebarOpen)">

            <!-- Mobile Drawer Backdrop Overlay -->
            <div x-show="sidebarOpen"
                 @click="sidebarOpen = false"
                 x-transition:enter="transition-opacity ease-out duration-250"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition-opacity ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 x-cloak
                 class="d-lg-none position-fixed top-0 start-0 w-100 h-100"
                 style="background-color: rgba(15, 23, 42, 0.45); z-index: 1045; backdrop-filter: blur(2px);"
                 aria-hidden="true">
            </div>

            <!-- Dedicated Trainee Learning Sidebar -->
            <aside id="traineeSidebarDrawer" class="ps-3 pe-2 py-2 sidebar" :class="{ 'open': sidebarOpen }">
                <div class="flex-grow-1">
                    <div class="d-flex align-items-center mb-2 logo-info">
                        <div class="d-flex align-items-center">
                            <a href="{{ route('training.dashboard') }}" title="SaaSApps Learning Portal" class="brand-icon">
                                <img id="LogoLg" src="/images/logo.svg" alt="SaaSApps" class="h-44">
                                <img id="LogoSm" src="/images/logo-sm.png" alt="SaaSApps" class="h-44 d-none">
                            </a>
                        </div>
                        <button class="btn btn-sm btn-close admin-drawer-close border ms-auto d-lg-none" type="button" @click="sidebarOpen = false" aria-label="Close navigation sidebar" style="width: 32px; height: 32px;"></button>
                    </div>

                    <div class="px-3 mb-2">
                        <span class="d-inline-flex align-items-center gap-1.5 px-2.5 py-1 rounded-pill" style="background-color: #F1F5F9; color: #475569; font-size: 11px; font-weight: 600; letter-spacing: 0.04em; text-transform: uppercase;">
                            Learning Portal
                        </span>
                    </div>

                    <hr class="dropdown-divider mb-3" />

                    <ul class="list-unstyled mb-2 menu-list ps-3">
                        <li>
                            <a href="{{ route('training.dashboard') }}"
                               @click="if (window.innerWidth < 992) sidebarOpen = false"
                               aria-label="Dashboard"
                               class="{{ request()->routeIs('training.dashboard') ? 'active' : '' }}">
                                <svg class="svg-stroke" xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                    <path stroke="none" d="M0 0h24v24H0z" fill="none"></path>
                                    <path d="M5 12l-2 0l9 -9l9 9l-2 0"></path>
                                    <path d="M5 12v7a2 2 0 0 0 2 2h10a2 2 0 0 0 2 -2v-7"></path>
                                    <path d="M10 12h4v4h-4z"></path>
                                </svg>
                                <span class="mx-3">Dashboard</span>
                            </a>
                        </li>

                        <li>
                            <a href="{{ route('training.my-courses') }}"
                               @click="if (window.innerWidth < 992) sidebarOpen = false"
                               aria-label="My Courses"
                               class="{{ request()->routeIs('training.my-courses*') && ! request()->routeIs('training.my-courses.quizzes*') ? 'active' : '' }}">
                                <svg class="svg-stroke" xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                    <path stroke="none" d="M0 0h24v24H0z" fill="none"></path>
                                    <path d="M3 19a9 9 0 0 1 9 0a9 9 0 0 1 9 0"></path>
                                    <path d="M3 6a9 9 0 0 1 9 0a9 9 0 0 1 9 0"></path>
                                    <path d="M3 6l0 13"></path>
                                    <path d="M12 6l0 13"></path>
                                    <path d="M21 6l0 13"></path>
                                </svg>
                                <span class="mx-3">My Courses</span>
                            </a>
                        </li>

                        <li>
                            <a href="{{ route('training.quizzes.index') }}"
                               @click="if (window.innerWidth < 992) sidebarOpen = false"
                               aria-label="Quizzes"
                               class="{{ request()->routeIs('training.quizzes*') || request()->routeIs('training.my-courses.quizzes*') ? 'active' : '' }}">
                                <svg class="svg-stroke" xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                    <path stroke="none" d="M0 0h24v24H0z" fill="none"></path>
                                    <path d="M9 5h-2a2 2 0 0 0 -2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2 -2v-12a2 2 0 0 0 -2 -2h-2"></path>
                                    <path d="M9 3m0 2a2 2 0 0 1 2 -2h2a2 2 0 0 1 2 2v0a2 2 0 0 1 -2 2h-2a2 2 0 0 1 -2 -2z"></path>
                                    <path d="M9 14l2 2l4 -4"></path>
                                </svg>
                                <span class="mx-3">Quizzes</span>
                            </a>
                        </li>

                        <li>
                            <a href="{{ route('training.my-progress') }}"
                               @click="if (window.innerWidth < 992) sidebarOpen = false"
                               aria-label="My Progress"
                               class="{{ request()->routeIs('training.my-progress*') ? 'active' : '' }}">
                                <svg class="svg-stroke" xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                    <path stroke="none" d="M0 0h24v24H0z" fill="none"></path>
                                    <path d="M3 12m0 1a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v6a1 1 0 0 1 -1 1h-4a1 1 0 0 1 -1 -1z"></path>
                                    <path d="M9 8m0 1a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v10a1 1 0 0 1 -1 1h-4a1 1 0 0 1 -1 -1z"></path>
                                    <path d="M15 4m0 1a1 1 0 0 1 1 -1h4a1 1 0 0 1 1 1v14a1 1 0 0 1 -1 1h-4a1 1 0 0 1 -1 -1z"></path>
                                </svg>
                                <span class="mx-3">My Progress</span>
                            </a>
                        </li>

                        <li>
                            <a href="{{ route('training.profile.edit') }}"
                               @click="if (window.innerWidth < 992) sidebarOpen = false"
                               aria-label="My Profile"
                               class="{{ request()->routeIs('training.profile*') ? 'active' : '' }}">
                                <svg class="svg-stroke" xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                    <path stroke="none" d="M0 0h24v24H0z" fill="none"></path>
                                    <path d="M8 7a4 4 0 1 0 8 0a4 4 0 0 0 -8 0"></path>
                                    <path d="M6 21v-2a4 4 0 0 1 4 -4h4a4 4 0 0 1 4 4v2"></path>
                                </svg>
                                <span class="mx-3">My Profile</span>
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Sidebar Footer -->
                <div class="sidebar-footer-container">
                    <div class="sidebar-profile-card d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center min-w-0" style="max-width: calc(100% - 28px);">
                            <img src="{{ Auth::user()->avatar ?: '/images/avatar.png' }}"
                                 alt="{{ Auth::user()->name }}"
                                 class="rounded-circle object-fit-cover border flex-shrink-0"
                                 style="width: 36px; height: 36px; border-color: #E2E8F0 !important;"
                                 onerror="this.src='/images/avatar.png';">
                            <div class="ms-2 min-w-0 text-truncate" style="padding-left: 2px;">
                                <div class="fw-semibold text-truncate" style="font-size: 13px; color: #0F172A; line-height: 1.25;" title="{{ Auth::user()->name }}">
                                    {{ Auth::user()->name }}
                                </div>
                                <div class="text-truncate" style="font-size: 11px; color: #64748B; line-height: 1.25; margin-top: 2px;" title="{{ Auth::user()->email }}">
                                    {{ Auth::user()->email }}
                                </div>
                            </div>
                        </div>
                        <div class="dropdown dropstart">
                            <button class="btn btn-sm p-1 border-0 rounded-circle text-muted" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Account options">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="1.5"></circle>
                                    <circle cx="12" cy="5" r="1.5"></circle>
                                    <circle cx="12" cy="19" r="1.5"></circle>
                                </svg>
                            </button>
                            <div class="dropdown-menu shadow-sm border py-1" style="font-size: 13px; border-color: #E2E8F0 !important;">
                                <a class="dropdown-item py-1.5 px-3 d-flex align-items-center" @click="if (window.innerWidth < 992) sidebarOpen = false" href="{{ route('training.profile.edit') }}" style="color: #334155;">
                                    <svg class="me-2" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                        <circle cx="12" cy="7" r="4"></circle>
                                    </svg>
                                    {{ __('My Profile') }}
                                </a>
                                <hr class="dropdown-divider my-1" style="border-color: #F1F5F9;">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <a class="dropdown-item py-1.5 px-3 text-danger d-flex align-items-center" href="{{ route('logout') }}" onclick="event.preventDefault(); this.closest('form').submit();">
                                        <svg class="me-2" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                                            <polyline points="16 17 21 12 16 7"></polyline>
                                            <line x1="21" y1="12" x2="9" y2="12"></line>
                                        </svg>
                                        {{ __('Log Out') }}
                                    </a>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </aside>

            <!-- Main Content Area -->
            <div class="content admin-main-wrapper">
                <!-- Trainee Top Header -->
                <header class="admin-header px-xl-5 px-lg-4 px-3 sticky-top top-0" style="background-color: #FFFFFF; border-bottom: 1px solid #E5E7EB; z-index: 1020;">
                    <div class="d-flex align-items-center justify-content-between py-2 w-100">
                        <div class="d-flex align-items-center gap-2.5 min-w-0">
                            <button type="button"
                                    @click="sidebarOpen = !sidebarOpen"
                                    aria-label="Toggle navigation menu"
                                    :aria-expanded="sidebarOpen.toString()"
                                    aria-controls="traineeSidebarDrawer"
                                    class="btn btn-sm admin-mobile-toggle d-lg-none d-inline-flex align-items-center justify-center p-0 rounded-2 border flex-shrink-0"
                                    style="width: 38px; height: 38px; background-color: #F8FAFC; border-color: #E2E8F0 !important; color: #0F172A;">
                                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="3" y1="12" x2="21" y2="12"></line>
                                    <line x1="3" y1="6" x2="21" y2="6"></line>
                                    <line x1="3" y1="18" x2="21" y2="18"></line>
                                </svg>
                            </button>

                            @isset($header)
                                <div class="d-flex align-items-center min-w-0">
                                    {{ $header }}
                                </div>
                            @endisset
                        </div>

                        <div class="d-flex align-items-center gap-2 ms-auto flex-shrink-0">
                            <span class="d-none d-md-inline-flex align-items-center px-2.5 py-1 rounded-pill" style="background-color: #F8FAFC; border: 1px solid #E2E8F0; font-size: 12px; color: #475569;">
                                Trainee Account
                            </span>
                            <form method="POST" action="{{ route('logout') }}" class="m-0">
                                @csrf
                                <button type="submit" class="btn-action-edit d-inline-flex align-items-center gap-1.5" style="padding: 6px 14px !important; font-size: 12.5px !important;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path>
                                        <polyline points="16 17 21 12 16 7"></polyline>
                                        <line x1="21" y1="12" x2="9" y2="12"></line>
                                    </svg>
                                    <span class="d-none d-sm-inline">Log Out</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </header>

                <div class="admin-main-container w-100">
                    {{ $slot }}
                </div>
            </div>
        </main>

        <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
        @stack('scripts')
    </body>
</html>
