<aside id="layout-menu" class="layout-menu menu-vertical menu bg-white py-0">
    <div class="app-brand demo d-flex align-items-center justify-content-center position-relative">
    <!-- Logo (centered) -->
    <a href="{{ url('/') }}" class="app-brand-link d-flex justify-content-center">
        <span class="app-brand-logo demo">
            <img
                src="{{ asset('images/' . $setting->logo) }}"
                alt="{{ $setting->company_name }}"
                height="50"
            >
        </span>
    </a>

    <!-- Menu toggle (kept on the right) -->
    <a href="javascript:void(0);"
       class="layout-menu-toggle menu-link text-large position-absolute end-0 me-2">
        <i class="menu-toggle-icon d-xl-inline-block align-middle"></i>
    </a>
</div>


    <div class="menu-inner-shadow"></div>

    <ul class="menu-inner py-3" style="margin-top: 15px;">

        {{-- ============================
         Dashboard
    ============================= --}}
        <li class="menu-item {{ request()->is('admin/dashboard') ? 'active' : '' }}">
            <a href="{{ url('admin/dashboard') }}" class="menu-link">
                <i class="menu-icon icon-base bi bi-house-door"></i>
                <div>{{ __('ui.dashboard') }}</div>
            </a>
        </li>

        {{-- ============================
         Finance
    ============================= --}}
        <li class="menu-item {{ request()->is('admin/transactions*') || request()->is('admin/accounts*') || request()->is('admin/journal*') ? 'active open' : '' }}">
            <a href="javascript:void(0)" class="menu-link menu-toggle">
                <i class="menu-icon icon-base bi bi-cash-stack"></i>
                <div>{{ __('ui.finance') }}</div>
            </a>

            <ul class="menu-sub">

                <li class="menu-item {{ request()->is('admin/journal*') ? 'active' : '' }}">
                    <a href="{{ url('admin/journal') }}" class="menu-link">
                        <i class="menu-icon icon-base bi bi-journal-text"></i>
                        <div>{{ __('ui.journal') }}</div>
                    </a>
                </li>
                <li class="menu-item {{ request()->is('admin/transactions*') ? 'active' : '' }}">
                    <a href="{{ url('admin/transactions') }}" class="menu-link">
                        <i class="menu-icon icon-base bi bi-arrow-left-right"></i>
                        <div>{{ __('ui.transactions') }}</div>
                    </a>
                </li>

                <li class="menu-item {{ request()->is('admin/accounts*') ? 'active' : '' }}">
                    <a href="{{ url('admin/accounts') }}" class="menu-link">
                        <i class="menu-icon icon-base bi bi-people-fill"></i>
                        <div>{{ __('ui.accounts') }}</div>
                    </a>
                </li>

            </ul>
        </li>

        {{-- ============================
         Employees
    ============================= --}}
        <li class="menu-item {{ request()->is('admin/employees*') || request()->is('admin/attendance*') || request()->is('admin/payroll*') ? 'active open' : '' }}">
            <a href="javascript:void(0)" class="menu-link menu-toggle">
                <i class="menu-icon icon-base bi bi-person-badge"></i>
                <div>{{ __('ui.employees') }}</div>
            </a>

            <ul class="menu-sub">

                <li class="menu-item {{ request()->is('admin/employees') ? 'active' : '' }}">
                    <a href="{{ url('admin/employees') }}" class="menu-link">
                        <i class="menu-icon icon-base bi bi-person-lines-fill"></i>
                        <div>{{ __('ui.employee_list') }}</div>
                    </a>
                </li>

                <li class="menu-item {{ request()->is('admin/attendance*') ? 'active' : '' }}">
                    <a href="{{ url('admin/attendance') }}" class="menu-link">
                        <i class="menu-icon icon-base bi bi-calendar-check"></i>
                        <div>{{ __('ui.attendance') }}</div>
                    </a>
                </li>

                <li class="menu-item {{ request()->is('admin/payroll*') ? 'active' : '' }}">
                    <a href="{{ url('admin/payroll') }}" class="menu-link">
                        <i class="menu-icon icon-base bi bi-cash-stack"></i>
                        <div>{{ __('ui.payroll') }}</div>
                    </a>
                </li>

            </ul>
        </li>

        {{-- ============================
         Projects
    ============================= --}}
        <li
            class="menu-item {{ request()->is('admin/projects**') || request()->is('admin/project-reports/expenses/report') || request()->is('admin/project-reports/materials/report') || request()->is('admin/project-reports/payments/report') ? 'active open' : '' }}">
            <a href="javascript:void(0)" class="menu-link menu-toggle">
                <i class="menu-icon icon-base bi bi-folder"></i>
                <div>{{ __('ui.projects') }}</div>
            </a>

            <ul class="menu-sub">

                <li class="menu-item {{ request()->is('admin/projects*') ? 'active' : '' }}">
                    <a href="{{ url('admin/projects') }}" class="menu-link">
                        <i class="menu-icon icon-base bi bi-folder2-open"></i>
                        <div>{{ __('ui.projects') }}</div>
                    </a>
                </li>

                <li class="menu-item {{ request()->is('admin/project-reports/expenses/report') ? 'active' : '' }}">
                    <a href="{{ url('admin/project-reports/expenses/report') }}" class="menu-link">
                        <i class="menu-icon icon-base bi bi-wallet2"></i>
                        <div>{{ __('ui.project_expenses') }}</div>
                    </a>
                </li>

                <li class="menu-item {{ request()->is('admin/project-reports/materials/report') ? 'active' : '' }}">
                    <a href="{{ url('admin/project-reports/materials/report') }}" class="menu-link">
                        <i class="menu-icon icon-base bi bi-stack"></i>
                        <div>{{ __('ui.project_materials') }}</div>
                    </a>
                </li>

                <li class="menu-item {{ request()->is('admin/project-reports/payments/report') ? 'active' : '' }}">
                    <a href="{{ url('admin/project-reports/payments/report') }}" class="menu-link">
                        <i class="menu-icon icon-base bi bi-cash"></i>
                        <div>{{ __('ui.project_payments') }}</div>
                    </a>
                </li>

            </ul>
        </li>
        {{-- ============================
         Materials
    ============================= --}}
        <li
            class="menu-item {{ request()->is('admin/materials*') || request()->is('admin/material-purchases') ? 'active open' : '' }}">
            <a href="javascript:void(0)" class="menu-link menu-toggle">
                <i class="menu-icon icon-base bi bi-tools"></i>
                <div>{{ __('ui.materials_tools') }}</div>
            </a>

            <ul class="menu-sub">

                <li class="menu-item {{ request()->is('admin/materials*') ? 'active' : '' }}">
                    <a href="{{ url('admin/materials') }}" class="menu-link">
                        <i class="menu-icon icon-base bi bi-tools"></i>
                        <div>{{ __('ui.materials') }}</div>
                    </a>
                </li>

                <li class="menu-item {{ request()->is('admin/material-purchases') ? 'active' : '' }}">
                    <a href="{{ url('admin/material-purchases') }}" class="menu-link">
                        <i class="menu-icon icon-base bi bi-wallet2"></i>
                        <div>{{ __('ui.material_purchases') }}</div>
                    </a>
                </li>
            </ul>
        </li>

        {{-- ============================
         Expenses
    ============================= --}}
        <li class="menu-item {{ request()->is('admin/expenses*') ? 'active' : '' }}">
            <a href="{{ url('admin/expenses') }}" class="menu-link">
                <i class="menu-icon icon-base bi bi-wallet2"></i>
                <div>{{ __('ui.expenses') }}</div>
            </a>
        </li>

        {{-- ============================
         Reports
    ============================= --}}
        <li class="menu-item {{ request()->is('admin/reports*') ? 'active open' : '' }}">
            <a href="javascript:void(0)" class="menu-link menu-toggle">
                <i class="menu-icon icon-base bi bi-file-bar-graph"></i>
                <div>{{ __('ui.reports') }}</div>
            </a>

            <ul class="menu-sub">

                <li class="menu-item {{ request()->is('admin/reports/customers') ? 'active' : '' }}">
                    <a href="{{ url('admin/reports/customers') }}" class="menu-link">
                        <i class="menu-icon icon-base bi bi-person-vcard"></i>
                        <div>{{ __('ui.customer_reports') }}</div>
                    </a>
                </li>

                <li class="menu-item {{ request()->is('admin/reports/creditors') ? 'active' : '' }}">
                    <a href="{{ url('admin/reports/creditors') }}" class="menu-link">
                        <i class="menu-icon icon-base bi bi-arrow-up-right-circle"></i>
                        <div>{{ __('ui.creditors') }}</div>
                    </a>
                </li>

                <li class="menu-item {{ request()->is('admin/reports/debtors') ? 'active' : '' }}">
                    <a href="{{ url('admin/reports/debtors') }}" class="menu-link">
                        <i class="menu-icon icon-base bi bi-arrow-down-right-circle"></i>
                        <div>{{ __('ui.debtors') }}</div>
                    </a>
                </li>

            </ul>
        </li>

        {{-- ============================
         User Management
    ============================= --}}
        <li class="menu-item {{ request()->is('admin/users*') || request()->is('admin/roles*') || request()->is('admin/permissions*') ? 'active open' : '' }}">
            <a href="javascript:void(0)" class="menu-link menu-toggle">
                <i class="menu-icon icon-base bi bi-people"></i>
                <div>{{ __('ui.user_management') }}</div>
            </a>

            <ul class="menu-sub">

                <li class="menu-item {{ request()->is('admin/users*') ? 'active' : '' }}">
                    <a href="{{ url('admin/users') }}" class="menu-link">
                        <i class="menu-icon icon-base bi bi-person-badge"></i>
                        <div>{{ __('ui.users') }}</div>
                    </a>
                </li>

                <li class="menu-item {{ request()->is('admin/roles*') ? 'active' : '' }}">
                    <a href="{{ url('admin/roles') }}" class="menu-link">
                        <i class="menu-icon icon-base bi bi-shield-lock"></i>
                        <div>{{ __('ui.roles') }}</div>
                    </a>
                </li>

                <li class="menu-item {{ request()->is('admin/permissions*') ? 'active' : '' }}">
                    <a href="{{ url('admin/permissions') }}" class="menu-link">
                        <i class="menu-icon icon-base bi bi-ui-checks-grid"></i>
                        <div>{{ __('ui.permissions') }}</div>
                    </a>
                </li>

            </ul>
        </li>

        {{-- ============================
         Settings / Configuration
    ============================= --}}
        <li
            class="menu-item {{ request()->is('admin/settings*') || request()->is('admin/expense-categories*') || request()->is('admin/currencies*') || request()->is('admin/account-categories*') || request()->is('admin/account-sub-categories*') ? 'active open' : '' }}">
            <a href="javascript:void(0)" class="menu-link menu-toggle">
                <i class="menu-icon icon-base bi bi-sliders"></i>
                <div>{{ __('ui.configuration') }}</div>
            </a>

            <ul class="menu-sub">

                <li class="menu-item {{ request()->is('admin/currencies*') ? 'active' : '' }}">
                    <a href="{{ url('admin/currencies') }}" class="menu-link">
                        <i class="menu-icon icon-base bi bi-currency-dollar"></i>
                        <div>{{ __('ui.currencies') }}</div>
                    </a>
                </li>

                <li class="menu-item {{ request()->is('admin/expense-categories*') ? 'active' : '' }}">
                    <a href="{{ url('admin/expense-categories') }}" class="menu-link">
                        <i class="menu-icon icon-base bi bi-grid-3x3"></i>
                        <div>{{ __('ui.expense_categories') }}</div>
                    </a>
                </li>

                <li class="menu-item {{ request()->is('admin/account-categories*') ? 'active' : '' }}">
                    <a href="{{ url('admin/account-categories') }}" class="menu-link">
                        <i class="menu-icon icon-base bi bi-menu-button-wide"></i>
                        <div>{{ __('ui.account_categories') }}</div>
                    </a>
                </li>

                <li class="menu-item {{ request()->is('admin/account-sub-categories*') ? 'active' : '' }}">
                    <a href="{{ url('admin/account-sub-categories') }}" class="menu-link">
                        <i class="menu-icon icon-base bi bi-menu-button-wide"></i>
                        <div>{{ __('ui.account_sub_categories') }}</div>
                    </a>
                </li>

                <li class="menu-item {{ request()->is('admin/settings*') ? 'active' : '' }}">
                    <a href="{{ url('admin/settings') }}" class="menu-link">
                        <i class="menu-icon icon-base bi bi-gear"></i>
                        <div>{{ __('ui.system_settings') }}</div>
                    </a>
                </li>

            </ul>
        </li>
    </ul>

</aside>

<div class="menu-mobile-toggler d-xl-none rounded-1">
    <a href="javascript:void(0);" class="layout-menu-toggle menu-link text-large text-bg-secondary rounded-1 p-2">
        <i class="ri ri-menu-line icon-base"></i>
        <i class="ri ri-arrow-right-s-line icon-base"></i>
    </a>
</div>
