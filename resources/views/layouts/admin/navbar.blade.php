{{-- The top bar of the fida-sarafi template, with sadeq's own items: language, shortcuts, notifications and the user menu. --}}
@php
    $user = auth()->user();
    $locales = ['en' => __('ui.language_english'), 'fa' => __('ui.language_dari'), 'ps' => __('ui.language_pashto')];
    $initial = mb_strtoupper(mb_substr($user->name ?? '?', 0, 1));
@endphp
<header class="app-topbar" id="appTopbar">
    <button class="btn-icon btn-ghost topbar-toggle" id="sidebarToggle" type="button" aria-label="{{ __('ui.menu') }}"><x-icon name="bars-staggered" /></button>
    <button class="appbar-back" type="button" id="appBack" aria-label="{{ __('ui.back') }}"><x-icon name="chevron-left" /></button>
    <div class="appbar-title" id="appbarTitle">{{ $setting->company_name ?? config('app.name') }}</div>

    <button class="topbar-search" type="button" data-bs-toggle="modal" data-bs-target="#searchModal">
        <x-icon name="magnifying-glass" /><span>{{ __('ui.search_menu') }}</span><span class="kbd-group"><kbd>Ctrl</kbd><kbd>K</kbd></span>
    </button>

    <div class="topbar-right">
        {{-- language --}}
        <div class="dropdown">
            <button class="topbar-icon topbar-lang" data-erp-dropdown type="button" aria-expanded="false" title="{{ __('ui.language') }}"><x-icon name="globe" /><span>{{ strtoupper(app()->getLocale()) }}</span></button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li class="dropdown-header">{{ __('ui.language') }}</li>
                @foreach ($locales as $code => $language)
                    <li><a class="dropdown-item {{ app()->getLocale() === $code ? 'active' : '' }}" href="{{ route('lang.switch', $code) }}" lang="{{ $code }}">{{ $language }}</a></li>
                @endforeach
            </ul>
        </div>

        {{-- shortcuts --}}
        @canany(['view customers', 'view transactions', 'view journal'])
            <div class="dropdown topbar-desktop">
                <button class="topbar-icon" data-erp-dropdown type="button" aria-expanded="false" title="{{ __('ui.shortcuts') }}"><x-icon name="star" /></button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li class="dropdown-header">{{ __('ui.shortcuts') }}</li>
                    @can('view customers')
                        <li><a class="dropdown-item" href="{{ route('admin.accounts.index') }}"><x-icon name="users" /> {{ __('ui.accounts') }}</a></li>
                    @endcan
                    @can('view transactions')
                        <li><a class="dropdown-item" href="{{ route('admin.transactions.index') }}"><x-icon name="arrow-right-arrow-left" /> {{ __('ui.transactions') }}</a></li>
                    @endcan
                    @can('view journal')
                        <li><a class="dropdown-item" href="{{ route('admin.journal.index') }}"><x-icon name="book" /> {{ __('ui.journal') }}</a></li>
                    @endcan
                </ul>
            </div>
        @endcanany

        {{-- notifications --}}
        <div class="dropdown">
            <button class="topbar-icon" data-erp-dropdown type="button" aria-expanded="false" title="{{ __('ui.notifications') }}"><x-icon name="bell" /></button>
            <div class="dropdown-menu dropdown-menu-end p-0" data-erp-keep style="width:340px;max-width:92vw">
                <div class="px-3 py-2 border-bottom"><strong>{{ __('ui.notifications') }}</strong></div>
                <div class="text-center text-muted small py-4">{{ __('ui.no_notifications') }}</div>
            </div>
        </div>

        {{-- user --}}
        <div class="dropdown">
            <button class="topbar-user" data-erp-dropdown type="button" aria-expanded="false" title="{{ $user->name }}">
                <span class="avatar avatar-sm avatar-soft-primary">{{ $initial }}</span><span class="visually-hidden">{{ $user->name }}</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end user-menu">
                <li class="user-menu-head"><span class="avatar avatar-md avatar-soft-primary">{{ $initial }}</span><div><strong>{{ $user->name }}</strong><small>{{ $user->account_type }}</small></div></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="{{ route('admin.users.show', $user->id) }}"><x-icon name="user" /> {{ __('ui.my_profile') }}</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><button class="dropdown-item text-danger" type="submit" form="logout-form"><x-icon name="right-from-bracket" /> {{ __('ui.logout') }}</button></li>
            </ul>
        </div>
    </div>
</header>
