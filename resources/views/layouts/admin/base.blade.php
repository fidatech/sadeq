<!doctype html>
{{--
    The frame of every admin page, in the fida-sarafi template design.
    Styles: public/fida/css (built by php tools/build-assets.php from resources/fida).
    The pages keep their own @section('css') / @section('js'), jQuery, Bootstrap JS, DataTables, Select2 and SweetAlert2.
--}}
<html lang="{{ app()->getLocale() }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}" data-bs-theme="light" data-sidebar="light" data-layout="vertical" data-primary="blue" data-width="fluid"
    data-icons="{{ asset_v('fida/icons.svg') }}" data-home="{{ url('admin/dashboard') }}">

    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#2160d8">
        <meta name="robots" content="noindex, nofollow" />
        <title>@yield('title')</title>
        @if (! empty($setting?->logo))
            <link rel="icon" href="{{ asset('images/' . $setting->logo) }}">
        @else
            <link rel="icon" href="{{ asset('favicon.ico') }}">
        @endif

        {{-- the chosen width of the sidebar, before the first paint (the pages of sadeq are made for the light theme) --}}
        <script>(function(){var s={};try{s=JSON.parse(localStorage.getItem('erp.ui')||'{}')}catch(e){}document.documentElement.setAttribute('data-layout',s.layout==='collapsed'?'collapsed':'vertical')})();</script>

        <link rel="stylesheet" href="{{ asset_v($isRtl ? 'fida/css/app.rtl.css' : 'fida/css/app.css') }}">
        @include('layouts.admin.font')

        {{-- icon fonts and plugins the pages use --}}
        <link rel="stylesheet" href="{{ asset('libs/remixicon@3.5.0/remixicon.css') }}" />
        <link rel="stylesheet" href="{{ asset('libs/bootstrap-icons@1.10.5/bootstrap-icons.min.css') }}">
        <link rel="stylesheet" href="{{ asset('libs/sweetalert2@11/sweetalert2.min.css') }}">

        @yield('css')
    </head>

    <body>
        <div class="app-wrapper">
            @include('layouts.admin.menu')

            <div class="app-main">
                @include('layouts.admin.navbar')

                <main class="app-content">
                    <div class="content-container">
                        @yield('content')
                    </div>
                </main>

                <footer class="app-footer">
                    <span>© {{ date('Y') }} {{ $setting->company_name ?? config('app.name') }}</span>
                    <nav><span class="text-muted">{{ __('ui.by') }} <a href="https://fida.af" target="_blank" rel="noopener">Fida Technologies</a></span></nav>
                </footer>
            </div>
        </div>

        {{-- the bottom bar of phones and tablets --}}
        <nav class="app-tabbar" aria-label="{{ __('ui.menu') }}">
            <a href="{{ url('admin/dashboard') }}" class="tab-item {{ request()->is('admin/dashboard') ? 'active' : '' }}"><x-icon name="house" /><em>{{ __('ui.dashboard') }}</em></a>
            <button type="button" class="tab-item" data-bs-toggle="modal" data-bs-target="#searchModal"><x-icon name="magnifying-glass" /><em>{{ __('ui.search') }}</em></button>
            <button type="button" class="tab-item" id="tabMenu" aria-controls="appSidebar"><x-icon name="grip" /><em>{{ __('ui.menu') }}</em></button>
        </nav>

        {{-- search the menu --}}
        <div class="modal fade" id="searchModal" tabindex="-1" aria-label="{{ __('ui.search') }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-scrollable search-dialog">
                <div class="modal-content">
                    <div class="search-input"><x-icon name="magnifying-glass" /><input type="text" id="searchInput" placeholder="{{ __('ui.search_menu') }}" autocomplete="off"><kbd>Esc</kbd></div>
                    <div class="modal-body p-2" id="searchResults"></div>
                </div>
            </div>
        </div>

        <form method="POST" id="logout-form" action="{{ route('logout') }}" hidden>@csrf</form>

        {{-- Core JS --}}
        <script src="{{ asset('libs/jquery@3.7.1/jquery.min.js') }}"></script>
        <script src="{{ asset('assets/vendor/libs/popper/popper.js') }}"></script>
        <script src="{{ asset('assets/vendor/js/bootstrap.js') }}"></script>
        <script src="{{ asset('libs/sweetalert2@11/sweetalert2.all.min.js') }}"></script>
        <script>window.ERP_TEXT = {{ Illuminate\Support\Js::from(['noResults' => __('ui.no_results')]) }};</script>
        {{-- every form carries its own key: when it arrives twice, the server saves it once (OncePerForm) --}}
        <script>document.addEventListener('submit',function(e){var f=e.target;if(!f.elements._once&&(f.getAttribute('method')||'').toLowerCase()==='post')f.insertAdjacentHTML('beforeend','<input type="hidden" name="_once" value="'+Date.now().toString(36)+Math.random().toString(36).slice(2)+'">')},true)</script>
        {{-- an answer arrived (forms sent without leaving the page): the next paper gets a new key --}}
        <script>jQuery(document).ajaxSuccess(function(){document.querySelectorAll('input[name=_once]').forEach(function(i){i.remove()})})</script>
        <script src="{{ asset_v('fida/js/app.js') }}"></script>
        <script src="{{ asset_v('fida/js/shamsi.js') }}"></script>
        @yield('js')

        {{-- SweetAlert Toasts --}}
        <script>
            @if (session('success'))
                Swal.fire({
                    icon: 'success',
                    title: @json(__('ui.success')),
                    text: @json(session('success')),
                    showConfirmButton: false,
                    timer: 3000
                });
            @endif
            @if (session('error'))
                Swal.fire({
                    icon: 'error',
                    title: @json(__('ui.error')),
                    text: @json(session('error')),
                    showConfirmButton: false,
                    timer: 3000
                });
            @endif
        </script>
    </body>

</html>
