<nav class="layout-navbar container-xxl navbar-detached navbar navbar-expand-xl align-items-center bg-navbar-theme" id="layout-navbar">
    <div class="layout-menu-toggle navbar-nav align-items-xl-center me-xl-0 d-xl-none me-4">
        <a class="nav-item nav-link me-xl-6 px-0" href="javascript:void(0)">
            <i class="icon-base ri ri-menu-line icon-md"></i>
        </a>
    </div>

    <div class="navbar-nav-right d-flex align-items-center" id="navbar-collapse">
        <ul class="navbar-nav align-items-center ms-auto flex-row">

            <!-- Language -->
            <li class="nav-item dropdown">
                <a class="nav-link btn btn-text-secondary rounded-pill btn-icon dropdown-toggle hide-arrow"
                   href="#"
                   data-bs-toggle="dropdown"
                   role="button"
                   aria-expanded="false">
                    <img src="{{ asset('assets/img/flags/' . app()->getLocale() . '.svg') }}"
                         alt="{{ app()->getLocale() }}"
                         class="w-px-20 h-auto" />
                    <span class="d-none d-sm-inline fw-medium ms-2"></span>
                </a>

                <ul class="dropdown-menu dropdown-menu-end animate__animated animate__fadeIn">
                    <li>
                        <a class="dropdown-item d-flex align-items-center {{ app()->getLocale() === 'en' ? 'active' : '' }}"
                           href="{{ route('lang.switch', 'en') }}">
                            <img src="{{ asset('assets/img/flags/en.svg') }}" alt="EN" class="w-px-20 me-2" />
                            <span>{{ __('ui.language_english') }}</span>
                            @if (app()->getLocale() === 'en')
                                <i class="bi bi-check2 text-success ms-auto"></i>
                            @endif
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item d-flex align-items-center {{ app()->getLocale() === 'fa' ? 'active' : '' }}"
                           href="{{ route('lang.switch', 'fa') }}">
                            <img src="{{ asset('assets/img/flags/fa.svg') }}" alt="FA" class="w-px-20 me-2" />
                            <span>{{ __('ui.language_dari') }}</span>
                            @if (app()->getLocale() === 'fa')
                                <i class="bi bi-check2 text-success ms-auto"></i>
                            @endif
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item d-flex align-items-center {{ app()->getLocale() === 'ps' ? 'active' : '' }}"
                           href="{{ route('lang.switch', 'ps') }}">
                            <img src="{{ asset('assets/img/flags/ps.svg') }}" alt="PS" class="w-px-20 me-2" />
                            <span>{{ __('ui.language_pashto') }}</span>
                            @if (app()->getLocale() === 'ps')
                                <i class="bi bi-check2 text-success ms-auto"></i>
                            @endif
                        </a>
                    </li>
                </ul>
            </li>
            <!--/ Language -->

            <!-- Quick links -->
            <li class="nav-item dropdown-shortcuts navbar-dropdown dropdown">
                <a class="nav-link btn btn-text-secondary rounded-pill btn-icon dropdown-toggle hide-arrow"
                   href="javascript:void(0);"
                   data-bs-toggle="dropdown"
                   data-bs-auto-close="outside"
                   aria-expanded="false">
                    <i class='ri-star-smile-line ri-22px'></i>
                </a>

                <div class="dropdown-menu dropdown-menu-end py-0">
                    <div class="dropdown-menu-header border-bottom py-50">
                        <div class="dropdown-header d-flex align-items-center py-2">
                            <h6 class="mb-0 me-auto">{{ __('ui.shortcuts') }}</h6>
                            <a href="javascript:void(0)"
                               class="btn btn-text-secondary rounded-pill btn-icon dropdown-shortcuts-add"
                               data-bs-toggle="tooltip"
                               data-bs-placement="top"
                               title="{{ __('ui.add_shortcuts') }}">
                                <i class="ri-layout-grid-line ri-24px text-heading"></i>
                            </a>
                        </div>
                    </div>

                    <div class="dropdown-shortcuts-list scrollable-container">
                        <div class="row row-bordered g-0 overflow-visible">
                            @can('view customers')
                                <div class="dropdown-shortcuts-item col">
                                    <span class="dropdown-shortcuts-icon rounded-circle mb-2">
                                        <i class="bi bi-people-fill text-primary"></i>
                                    </span>
                                    <a href="{{ route('admin.accounts.index') }}" class="stretched-link">
                                        {{ __('ui.accounts') }}
                                    </a>
                                </div>
                            @endcan
                        </div>

                        <div class="row row-bordered g-0 overflow-visible">
                            @can('view transactions')
                                <div class="dropdown-shortcuts-item col">
                                    <span class="dropdown-shortcuts-icon rounded-circle mb-2">
                                        <i class="bi bi-cash-stack text-warning"></i>
                                    </span>
                                    <a href="{{ route('admin.transactions.index') }}" class="stretched-link">
                                        {{ __('ui.transactions') }}
                                    </a>
                                </div>
                            @endcan

                            @can('view journal')
                                <div class="dropdown-shortcuts-item col">
                                    <span class="dropdown-shortcuts-icon rounded-circle mb-2">
                                        <i class="bi bi-book text-info"></i>
                                    </span>
                                    <a href="{{ route('admin.journal.index') }}" class="stretched-link">
                                        {{ __('ui.journal') }}
                                    </a>
                                </div>
                            @endcan
                        </div>
                    </div>
                </div>
            </li>
            <!--/ Quick links -->

            <!-- Notification -->
            <li class="nav-item dropdown-notifications navbar-dropdown dropdown me-xl-1 me-4">
                <a class="nav-link btn btn-text-secondary rounded-pill btn-icon dropdown-toggle hide-arrow"
                   href="javascript:void(0);"
                   data-bs-toggle="dropdown"
                   data-bs-auto-close="outside"
                   aria-expanded="false">
                    <i class="ri-notification-2-line ri-22px"></i>
                    <span class="position-absolute start-50 translate-middle-y badge badge-dot bg-danger top-0 mt-2 border"></span>
                </a>

                <ul class="dropdown-menu dropdown-menu-end py-0">
                    <li class="dropdown-menu-header border-bottom">
                        <div class="dropdown-header d-flex align-items-center py-3">
                            <h6 class="mb-0 me-auto">{{ __('ui.notifications') }}</h6>
                            <div class="d-flex align-items-center">
                                <span class="badge rounded-pill bg-label-primary me-2">{{ __('ui.new_notifications', ['count' => 8]) }}</span>
                                <a href="javascript:void(0)"
                                   class="btn btn-text-secondary rounded-pill btn-icon dropdown-notifications-all"
                                   data-bs-toggle="tooltip"
                                   data-bs-placement="top"
                                   title="{{ __('ui.mark_all_as_read') }}">
                                    <i class="ri-mail-open-line ri-20px text-body"></i>
                                </a>
                            </div>
                        </div>
                    </li>

                    <li class="border-top">
                        <div class="d-grid p-4">
                            <a class="btn btn-primary btn-sm d-flex" href="javascript:void(0);">
                                <small class="align-middle">{{ __('ui.view_all_notifications') }}</small>
                            </a>
                        </div>
                    </li>
                </ul>
            </li>
            <!--/ Notification -->

            <!-- User -->
            <li class="nav-item navbar-dropdown dropdown-user dropdown">
                <a class="nav-link dropdown-toggle hide-arrow p-0" href="javascript:void(0);" data-bs-toggle="dropdown">
                    <div class="avatar avatar-online">
                        <img src="{{ asset('assets/img/avatars/1.png') }}" alt class="w-px-40 rounded-circle h-auto">
                    </div>
                </a>

                <ul class="dropdown-menu dropdown-menu-end mt-3 py-2">
                    <li>
                        <a class="dropdown-item pb-3"
                           href="{{ Route::has('profile.show') ? route('profile.show') : url('pages/profile-user') }}">
                            <div class="d-flex align-items-center">
                                <div class="me-2 flex-shrink-0">
                                    <div class="avatar avatar-online">
                                        <img src="{{ asset('assets/img/avatars/1.png') }}" alt class="w-px-40 rounded-circle h-auto">
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="small mb-0">
                                        {{ Auth::check() ? Auth::user()->name : __('ui.admin') }}
                                    </h6>
                                    <small class="text-muted">{{ Auth::user()->account_type }}</small>
                                </div>
                            </div>
                        </a>
                    </li>

                    <li><div class="dropdown-divider"></div></li>

                    <li>
                        <a class="dropdown-item"
                           href="{{ Route::has('profile.show') ? route('profile.show') : url('pages/profile-user') }}">
                            <i class="ri-user-3-line ri-22px me-2"></i>
                            <span class="align-middle">{{ __('ui.my_profile') }}</span>
                        </a>
                    </li>

                    <li><div class="dropdown-divider"></div></li>

                    @if (Auth::check())
                        <li>
                            <div class="d-grid px-4 pb-1 pt-2">
                                <a class="btn btn-danger d-flex"
                                   href="{{ route('logout') }}"
                                   onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                    <small class="align-middle">{{ __('ui.logout') }}</small>
                                    <i class="ri-logout-box-r-line ri-16px ms-2"></i>
                                </a>
                            </div>
                        </li>
                        <form method="POST" id="logout-form" action="{{ route('logout') }}">
                            @csrf
                        </form>
                    @else
                        <li>
                            <div class="d-grid px-4 pb-1 pt-2">
                                <a class="btn btn-danger d-flex"
                                   href="{{ Route::has('login') ? route('login') : url('auth/login-basic') }}">
                                    <small class="align-middle">{{ __('ui.login') }}</small>
                                    <i class="ri-logout-box-r-line ri-16px ms-2"></i>
                                </a>
                            </div>
                        </li>
                    @endif
                </ul>
            </li>
            <!--/ User -->

        </ul>
    </div>
</nav>
