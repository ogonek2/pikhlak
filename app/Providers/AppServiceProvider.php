<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // OpenServer / local: browser host may differ from APP_URL in .env
        if (! $this->app->runningInConsole() && ! $this->app->runningUnitTests()) {
            $request = request();
            if ($request && $request->getHost()) {
                URL::forceRootUrl(rtrim($request->root(), '/'));
            }
        }
    }
}
