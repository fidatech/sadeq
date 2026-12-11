<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" class="layout-navbar-fixed layout-menu-fixed layout-compact {{ $isRtl ? 'layout-rtl' : '' }}"
    data-skin="default" data-assets-path="{{ asset('assets') }}" data-template="vertical-menu-template-starter" data-bs-theme="light">

    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
        <title>@yield('title')</title>
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <link rel="shortcut icon" href="{{ asset('images/' . $setting->logo) }}" alt="{{ $setting->company_name }}" type="image/x-icon">

        <!-- SEO -->
        <meta name="robots" content="noindex" />
        <meta name="description" content="RAHE-ARYA SARAFI is a powerful and modern currency exchange management system designed for efficient tracking of transactions, balances, and remittances." />
        <meta name="keywords"content="sarafi system, currency exchange software, money exchange management, remittance system, forex software, hawala, sarafi management Afghanistan" />
        <meta name="author" content="Fida Technologies" />
        <link rel="canonical" href="https://fida.af" />
        <meta property="og:title" content="@yield('title')" />
        <meta property="og:description"
            content="Manage all your currency exchange and remittance operations with RAHE-ARYA SARAFI – a secure, fast, and user-friendly Sarafi system." />
        <meta property="og:image" content="https://fida.af/images/rahe-arya-sarafi.jpg" />
        <meta property="og:url" content="https://fida.af" />
        <meta property="og:type" content="website" />
        <meta name="twitter:card" content="summary_large_image" />
        <meta name="twitter:title" content="@yield('title')" />
        <meta name="twitter:description" content="Track currency exchange, customer accounts, and financial reports with RAHE-ARYA SARAFI by Fida Technologies." />
        <meta name="twitter:image" content="https://fida.af/images/rahe-arya-sarafi.jpg" />

        <!-- Vendor Styles -->
        <link rel="stylesheet" href="{{ asset('assets/vendor/libs/node-waves/node-waves.css') }}" />
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" />
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
        <link rel="stylesheet" href="{{ asset('assets/vendor/libs/pickr/pickr-themes.css') }}" />
        <link rel="stylesheet" href="{{ asset('assets/vendor/css/core.css') }}" />
        <link rel="stylesheet" href="{{ asset('assets/css/demo.css') }}" />
        <link rel="stylesheet" href="{{ asset('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.css') }}" />
        <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">

        <!-- Custom Styles -->
        <style>
            .select2-container--open {
                z-index: 999999 !important;
            }

            .select2-container .select2-selection--single {
                height: 47px !important;
                padding: 6px 12px !important;
                border: 1px solid #ced4da !important;
                border-radius: 0.375rem !important;
                display: flex !important;
                align-items: center !important;
            }

            .bg-success {
                box-shadow: 0 0 4px #28a745;
            }

            .bg-warning {
                box-shadow: 0 0 4px #ffc107;
            }

            .bg-secondary {
                opacity: 0.6;
            }
        </style>

        <!-- RTL Support -->
        @if ($isRtl)
            <style>
                body {
                    direction: rtl;
                    text-align: right;
                }

                .menu-inner,
                .layout-rtl .menu-inner {
                    text-align: right;
                }

                .navbar-nav-right,
                .layout-rtl .navbar-nav-right {
                    margin-left: auto;
                    margin-right: 0;
                }

                .dropdown-menu {
                    left: auto;
                    right: 0;
                    text-align: right;
                }

                .form-control {
                    text-align: right;
                }

                .me-2 {
                    margin-left: .5rem !important;
                    margin-right: 0 !important;
                }
            </style>
        @endif

        <!-- Arabic Fonts -->
        @if (app()->getLocale() === 'fa' || app()->getLocale() === 'ps')
            <link href="https://fonts.googleapis.com/css2?family=Droid+Arabic+Kufi&display=swap" rel="stylesheet">
            <style>
                body,
                html,
                * {
                    font-family: 'Droid Arabic Kufi', sans-serif !important;
                }

                .menu .menu-inner .menu-item>a,
                .menu .menu-inner .menu-header {
                    white-space: nowrap;
                    font-weight: bolder !important;
                    font-size: 17px !important;
                }
            </style>
        @endif

        @yield('css')

        <!-- Helpers -->
        <script src="{{ asset('assets/vendor/js/helpers.js') }}"></script>
        <script src="{{ asset('assets/js/config.js') }}"></script>
    </head>

    <body>
        <div class="layout-wrapper layout-content-navbar">
            <div class="layout-container">

                <!-- Sidebar -->
                @include('layouts.admin.menu')

                <div class="layout-page">
                    <!-- Navbar -->
                    @include('layouts.admin.navbar')

                    <!-- Page Content -->
                    <div class="content-wrapper">
                        <div class="container-xxl flex-grow-1 container-p-y">
                            @yield('content')
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Core JS -->
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <script src="{{ asset('assets/vendor/libs/popper/popper.js') }}"></script>
        <script src="{{ asset('assets/vendor/js/bootstrap.js') }}"></script>
        <script src="{{ asset('assets/vendor/libs/node-waves/node-waves.js') }}"></script>
        <script src="{{ asset('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js') }}"></script>
        <script src="{{ asset('assets/vendor/js/menu.js') }}"></script>
        <script src="{{ asset('assets/js/main.js') }}"></script>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        @yield('js')

        <!-- SweetAlert Toasts -->
        <script>
            @if (session('success'))
                Swal.fire({
                    icon: 'success',
                    title: 'Success',
                    text: '{{ session('success') }}',
                    showConfirmButton: false,
                    timer: 3000
                });
            @endif
            @if (session('error'))
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: '{{ session('error') }}',
                    showConfirmButton: false,
                    timer: 3000
                });
            @endif
        </script>

    </body>

</html>
