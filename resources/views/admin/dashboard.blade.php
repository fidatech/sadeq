@extends('layouts.admin.base')

@section('title', __('Dashboard') . ' | ' . config('app.name'))

@section('css')
    <style>
        :root {
            --odoo-primary: #7c7bad;
            --odoo-violet: #875A7B;
            --odoo-green: #26B99A;
            --odoo-blue: #3498DB;
            --odoo-orange: #F39C12;
            --odoo-purple: #9B59B6;
            --odoo-gray: #6c757d;
            --odoo-bg: #f8f9fa;
        }

        /* Odoo-style Module Cards */
        .odoo-app-card {
            background: white;
            border-radius: 16px;
            padding: 24px 20px;
            text-align: center;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
            border: 1px solid #e9ecef;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            height: 100%;
            position: relative;
            overflow: hidden;
        }

        .odoo-app-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, transparent 30%, rgba(124, 123, 173, 0.04) 100%);
            opacity: 0;
            transition: opacity 0.3s;
        }

        .odoo-app-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.12);
            border-color: var(--odoo-primary);
        }

        .odoo-app-card:hover::before {
            opacity: 1;
        }

        .odoo-app-icon {
            font-size: 3rem;
            margin-bottom: 16px;
            display: block;
            background: linear-gradient(135deg, var(--odoo-primary), #a8a6d8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .odoo-app-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: #4a4a4a;
            margin: 0;
        }

        /* Odoo-style Stat Cards (like Accounting Dashboard) */
        .odoo-stat-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            border: none;
            height: 100%;
            transition: all 0.3s ease;
        }

        .odoo-stat-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.12);
        }

        .odoo-stat-header {
            padding: 20px 24px 16px;
            color: white;
            font-weight: 600;
            font-size: 1.05rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .odoo-stat-body {
            padding: 0 24px 20px;
        }

        .odoo-currency-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.15);
            font-size: 1.1rem;
            font-weight: 500;
        }

        .odoo-currency-row:last-child {
            border-bottom: none;
        }

        /* Simple Counter Cards */
        .odoo-counter-card {
            background: white;
            border-radius: 16px;
            padding: 24px;
            text-align: left;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.06);
            border-left: 5px solid;
            height: 100%;
            transition: all 0.3s ease;
        }

        .odoo-counter-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 25px rgba(0, 0, 0, 0.1);
        }

        .odoo-counter-title {
            font-size: 0.95rem;
            color: #666;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }

        .odoo-counter-value {
            font-size: 2.2rem;
            font-weight: 700;
            color: #2c3e50;
        }

        /* Section Headers - Odoo Style */
        .odoo-section-title {
            font-size: 1.4rem;
            font-weight: 600;
            color: #4a4a4a;
            margin: 2.5rem 0 1.5rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #eee;
            display: inline-block;
        }

        .odoo-section-title::after {
            content: '';
            display: block;
            width: 60px;
            height: 4px;
            background: var(--odoo-primary);
            border-radius: 2px;
            margin-top: 8px;
        }
    </style>
@endsection

@section('content')
    <div class="container-fluid py-0">

        <!-- Quick Access - Odoo Apps Style -->
        <h4 class="odoo-section-title">{{ __('ui.quick_access') }}</h4>

        <div class="row g-4 mb-0">
            @php
                $menuCards = [
                    ['title' => __('ui.finance'), 'icon' => 'bi bi-cash-stack', 'url' => url('admin/journal'), 'gradient' => ['#7c7bad', '#5c5b9c']],
                    ['title' => __('ui.employees'), 'icon' => 'bi bi-person-badge-fill', 'url' => url('admin/employees'), 'gradient' => ['#3498db', '#2980b9']],
                    ['title' => __('ui.projects'), 'icon' => 'bi bi-kanban', 'url' => url('admin/projects'), 'gradient' => ['#9b59b6', '#8e44ad']],
                    ['title' => __('ui.materials'), 'icon' => 'bi bi-box-seam', 'url' => url('admin/materials'), 'gradient' => ['#f39c12', '#e67e22']],
                    ['title' => __('ui.expenses'), 'icon' => 'bi bi-receipt', 'url' => url('admin/expenses'), 'gradient' => ['#e74c3c', '#c0392b']],
                    ['title' => __('ui.reports'), 'icon' => 'bi bi-graph-up', 'url' => url('admin/reports/customers'), 'gradient' => ['#26b99a', '#1abc9c']],
                    ['title' => __('ui.users'), 'icon' => 'bi bi-people', 'url' => url('admin/users'), 'gradient' => ['#6c757d', '#495057']],
                    ['title' => __('ui.settings'), 'icon' => 'bi bi-gear-wide-connected', 'url' => url('admin/settings'), 'gradient' => ['#95a5a6', '#7f8c8d']],
                ];
            @endphp

            @foreach ($menuCards as $menu)
                <div class="col-xl-3 col-lg-3 col-md-4 col-sm-6 col-6">
                    <a href="{{ $menu['url'] }}" class="text-decoration-none">
                        <div class="odoo-app-card">
                            <i class="{{ $menu['icon'] }} odoo-app-icon"
                               style="background: linear-gradient(135deg, {{ $menu['gradient'][0] }}, {{ $menu['gradient'][1] }});
                               -webkit-background-clip: text;
                               -webkit-text-fill-color: transparent;
                               background-clip: text;">
                            </i>
                            <h6 class="odoo-app-title">{{ $menu['title'] }}</h6>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>

        <!-- Financial Overview - Odoo Accounting Style -->
        <h4 class="odoo-section-title">{{ __('ui.financial_overview') }}</h4>

        <div class="row g-4 mb-5">
            <!-- Safe Accounts -->
            <div class="col-xl-3 col-md-6">
                <div class="card odoo-stat-card">
                    <div class="odoo-stat-header" style="background: linear-gradient(135deg, #7c7bad, #5f5b9c);">
                        {{ __('ui.safe_accounts') }}
                    </div>
                    <div class="odoo-stat-body">
                        @foreach ($safeTotals as $currency => $amount)
                            <div class="odoo-currency-row">
                                <span>{{ $currency }}</span>
                                <strong>{{ number_format($amount, 2) }}</strong>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Material Accounts -->
            <div class="col-xl-3 col-md-6">
                <div class="card odoo-stat-card">
                    <div class="odoo-stat-header" style="background: linear-gradient(135deg, #6c757d, #495057);">
                        {{ __('ui.material_accounts') }}
                    </div>
                    <div class="odoo-stat-body">
                        @foreach ($purchaseTotals as $currency => $amount)
                            <div class="odoo-currency-row">
                                <span>{{ $currency }}</span>
                                <strong>{{ number_format($amount, 2) }}</strong>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Customer Credits -->
            <div class="col-xl-3 col-md-6">
                <div class="card odoo-stat-card">
                    <div class="odoo-stat-header" style="background: linear-gradient(135deg, #26B99A, #1d8a75);">
                        {{ __('ui.customer_credits') }}
                    </div>
                    <div class="odoo-stat-body">
                        @foreach ($creditors as $currency => $amount)
                            <div class="odoo-currency-row">
                                <span>{{ $currency }}</span>
                                <strong>{{ number_format($amount, 2) }}</strong>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Customer Debits -->
            <div class="col-xl-3 col-md-6">
                <div class="card odoo-stat-card">
                    <div class="odoo-stat-header" style="background: linear-gradient(135deg, #f39c12, #e67e22);">
                        {{ __('ui.customer_debits') }}
                    </div>
                    <div class="odoo-stat-body">
                        @foreach ($debtors as $currency => $amount)
                            <div class="odoo-currency-row">
                                <span>{{ $currency }}</span>
                                <strong>{{ number_format($amount, 2) }}</strong>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Company Expenses -->
            <div class="col-xl-3 col-md-6">
                <div class="card odoo-stat-card">
                    <div class="odoo-stat-header" style="background: linear-gradient(135deg, #f39c12, #ed4d12);">
                        {{ __('ui.company_expenses') }}
                    </div>
                    <div class="odoo-stat-body">
                        @foreach ($companyExpenses as $currency => $amount)
                            <div class="odoo-currency-row">
                                <span>{{ $currency }}</span>
                                <strong>{{ number_format($amount, 2) }}</strong>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Project Expenses -->
            <div class="col-xl-3 col-md-6">
                <div class="card odoo-stat-card">
                    <div class="odoo-stat-header" style="background: linear-gradient(135deg, #f39c12, #ed4d12);">
                        {{ __('ui.project_expenses') }}
                    </div>
                    <div class="odoo-stat-body">
                        @foreach ($projectExpenses as $currency => $amount)
                            <div class="odoo-currency-row">
                                <span>{{ $currency }}</span>
                                <strong>{{ number_format($amount, 2) }}</strong>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- Key Metrics -->
        <h4 class="odoo-section-title">{{ __('ui.key_metrics') }}</h4>

        <div class="row g-4">
            @foreach ([
                ['title' => __('ui.total_customers'), 'count' => $totalCustomers, 'color' => '#26B99A'],
                ['title' => __('ui.total_employees'), 'count' => $totalEmployees, 'color' => '#3498DB'],
                ['title' => __('ui.total_projects'), 'count' => $totalProjects, 'color' => '#9B59B6'],
                ['title' => __('ui.total_office_accounts'), 'count' => $totalSafe, 'color' => '#7c7bad'],
            ] as $card)
                <div class="col-xl-3 col-md-6">
                    <div class="odoo-counter-card" style="border-left-color: {{ $card['color'] }};">
                        <div class="odoo-counter-title">{{ $card['title'] }}</div>
                        <div class="odoo-counter-value">{{ $card['count'] }}</div>
                    </div>
                </div>
            @endforeach
        </div>

    </div>
@endsection

@push('js')
    <!-- Optional: Add subtle animation on load -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.odoo-app-card, .odoo-stat-card, .odoo-counter-card').forEach((el, i) => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    el.style.transition = 'all 0.6s ease';
                    el.style.opacity = '1';
                    el.style.transform = 'translateY(0)';
                }, i * 100);
            });
        });
    </script>
@endpush
