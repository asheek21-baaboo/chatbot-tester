<?php

namespace App\Providers;

use App\Chat\PublicChatResponder;
use App\Chat\StaticPublicChatResponder;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PublicChatResponder::class, StaticPublicChatResponder::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
