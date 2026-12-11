{{--
    The sidebar of the fida-sarafi template, holding sadeq's own menu and nothing more.
    Each entry: label (translation key), icon (Font Awesome name in public/fida/icons.svg),
    url and the addresses it is "current" for; a group has children instead of a url.
--}}
@php
    $user = auth()->user();
    $menu = [
        ['label' => 'ui.dashboard', 'icon' => 'house', 'url' => 'admin/dashboard', 'is' => ['admin/dashboard']],
        ['label' => 'ui.finance', 'icon' => 'money-bill-wave', 'children' => [
            ['label' => 'ui.journal', 'url' => 'admin/journal', 'is' => ['admin/journal*']],
            ['label' => 'ui.transactions', 'url' => 'admin/transactions', 'is' => ['admin/transactions*']],
            ['label' => 'ui.accounts', 'url' => 'admin/accounts', 'is' => ['admin/accounts*']],
        ]],
        ['label' => 'ui.employees', 'icon' => 'id-badge', 'children' => [
            ['label' => 'ui.employee_list', 'url' => 'admin/employees', 'is' => ['admin/employees']],
            ['label' => 'ui.attendance', 'url' => 'admin/attendance', 'is' => ['admin/attendance*']],
            ['label' => 'ui.payroll', 'url' => 'admin/payroll', 'is' => ['admin/payroll*']],
        ]],
        ['label' => 'ui.projects', 'icon' => 'folder-open', 'children' => [
            ['label' => 'ui.projects', 'url' => 'admin/projects', 'is' => ['admin/projects*']],
            ['label' => 'ui.project_expenses', 'url' => 'admin/project-reports/expenses/report', 'is' => ['admin/project-reports/expenses/report']],
            ['label' => 'ui.project_materials', 'url' => 'admin/project-reports/materials/report', 'is' => ['admin/project-reports/materials/report']],
            ['label' => 'ui.project_payments', 'url' => 'admin/project-reports/payments/report', 'is' => ['admin/project-reports/payments/report']],
        ]],
        ['label' => 'ui.materials_tools', 'icon' => 'screwdriver-wrench', 'children' => [
            ['label' => 'ui.materials', 'url' => 'admin/materials', 'is' => ['admin/materials*']],
            ['label' => 'ui.material_purchases', 'url' => 'admin/material-purchases', 'is' => ['admin/material-purchases']],
        ]],
        ['label' => 'ui.expenses', 'icon' => 'wallet', 'url' => 'admin/expenses', 'is' => ['admin/expenses*']],
        ['label' => 'ui.reports', 'icon' => 'chart-column', 'children' => [
            ['label' => 'ui.customer_reports', 'url' => 'admin/reports/customers', 'is' => ['admin/reports/customers']],
            ['label' => 'ui.creditors', 'url' => 'admin/reports/creditors', 'is' => ['admin/reports/creditors']],
            ['label' => 'ui.debtors', 'url' => 'admin/reports/debtors', 'is' => ['admin/reports/debtors']],
        ]],
        ['label' => 'ui.user_management', 'icon' => 'users-gear', 'children' => [
            ['label' => 'ui.users', 'url' => 'admin/users', 'is' => ['admin/users*']],
            ['label' => 'ui.roles', 'url' => 'admin/roles', 'is' => ['admin/roles*']],
            ['label' => 'ui.permissions', 'url' => 'admin/permissions', 'is' => ['admin/permissions*']],
        ]],
        ['label' => 'ui.configuration', 'icon' => 'sliders', 'children' => [
            ['label' => 'ui.currencies', 'url' => 'admin/currencies', 'is' => ['admin/currencies*']],
            ['label' => 'ui.expense_categories', 'url' => 'admin/expense-categories', 'is' => ['admin/expense-categories*']],
            ['label' => 'ui.account_categories', 'url' => 'admin/account-categories', 'is' => ['admin/account-categories*']],
            ['label' => 'ui.account_sub_categories', 'url' => 'admin/account-sub-categories', 'is' => ['admin/account-sub-categories*']],
            ['label' => 'ui.system_settings', 'url' => 'admin/settings', 'is' => ['admin/settings*']],
        ]],
    ];
    $here = fn ($entry) => request()->is(...$entry['is']);
    $brandName = $setting->company_name ?? config('app.name');
@endphp
<aside class="app-sidebar" id="appSidebar" aria-label="{{ __('ui.menu') }}">
    <div class="sidebar-brand is-stacked">
        <a href="{{ url('admin/dashboard') }}" class="brand-link" title="{{ $brandName }}">
            @if (! empty($setting?->logo))
                <img class="erp-brand-logo" src="{{ asset('images/' . $setting->logo) }}" alt="{{ $brandName }}">
            @else
                <span class="brand-mark"><x-brand-logo :size="44" /></span>
                <span class="brand-text">{{ $brandName }}</span>
            @endif
        </a>
    </div>
    <div class="sidebar-scroll" id="sidebarScroll">
        <div class="drawer-profile">
            <span class="avatar avatar-md avatar-soft-primary">{{ mb_strtoupper(mb_substr($user->name ?? '?', 0, 1)) }}</span>
            <div class="min-w-0"><strong>{{ $user->name }}</strong><small>{{ $user->username ?? $user->account_type }}</small></div>
        </div>
        <div class="drawer-quick">
            <button type="button" data-bs-toggle="modal" data-bs-target="#searchModal"><x-icon name="magnifying-glass" /><span>{{ __('ui.search') }}</span></button>
            <button type="submit" form="logout-form"><x-icon name="right-from-bracket" /><span>{{ __('ui.logout') }}</span></button>
        </div>
        <ul class="sidebar-menu" id="sidebarMenu">
            @foreach ($menu as $item)
                @if (isset($item['children']))
                    @php $open = collect($item['children'])->contains(fn ($child) => $here($child)); @endphp
                    <li class="menu-item has-sub {{ $open ? 'open' : '' }}">
                        <a class="menu-link" href="#menu-{{ $loop->index }}" data-erp-collapse role="button" aria-expanded="{{ $open ? 'true' : 'false' }}"><span class="menu-icon"><x-icon :name="$item['icon']" /></span><span class="menu-text">{{ __($item['label']) }}</span><x-icon name="chevron-right" class="menu-arrow" /></a>
                        <ul class="menu-sub collapse {{ $open ? 'show' : '' }}" id="menu-{{ $loop->index }}">
                            @foreach ($item['children'] as $child)
                                <li><a class="menu-sublink {{ $here($child) ? 'active' : '' }}" href="{{ url($child['url']) }}">{{ __($child['label']) }}</a></li>
                            @endforeach
                        </ul>
                    </li>
                @else
                    <li class="menu-item {{ $here($item) ? 'active' : '' }}">
                        <a class="menu-link" href="{{ url($item['url']) }}"><span class="menu-icon"><x-icon :name="$item['icon']" /></span><span class="menu-text">{{ __($item['label']) }}</span></a>
                    </li>
                @endif
            @endforeach
        </ul>
    </div>
</aside>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
