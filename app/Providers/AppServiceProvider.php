<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use App\Http\Responses\LoginResponse;
use App\Models\Transaction;
use App\Observers\TransactionObserver;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Session;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // asset_v() of the fida-sarafi template (works without composer dump-autoload)
        require_once app_path('Support/helpers.php');

        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        /**
         * ------------------------------------------------------------
         * Default language = Pashto (ps)
         * ------------------------------------------------------------
         * Only set if not already defined (session / middleware)
         */
        if (!Session::has('locale')) {
            App::setLocale('ps');
        } else {
            App::setLocale(Session::get('locale'));
        }

        /**
         * RTL / LTR helper
         */
        Blade::directive('dirMargin', function () {
            return "<?php echo \$isRtl ? 'ms-2' : 'me-2'; ?>";
        });

        /**
         * Global view data
         */
        View::composer('*', function ($view) {
            $rtlLanguages = ['fa', 'ps'];
            $locale = app()->getLocale();

            $view->with('isRtl', in_array($locale, $rtlLanguages));
            $view->with('setting', \App\Models\Setting::first());
        });

        /**
         * Observers
         */
        Transaction::observe(TransactionObserver::class);
    }
}
