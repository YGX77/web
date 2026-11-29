<?php

namespace App\Providers;

use App\Models\Course;
use App\Models\Package;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(\App\Support\Features::class);
    }

    public function boot(): void
    {
        Relation::morphMap([
            'course' => Course::class,
            'package' => Package::class,
            'user' => User::class,
            'order' => \App\Models\Order::class,
            'payment' => \App\Models\Payment::class,
            'certificate' => \App\Models\Certificate::class,
            'enrollment' => \App\Models\Enrollment::class,
            'campaign' => \App\Models\Campaign::class,
        ]);

        // Role based permissions: @can('courses.manage') / ->middleware('can:orders.manage').
        Gate::before(function (User $user, string $ability) {
            return $user->hasPermission($ability) ? true : null;
        });

        Gate::define('courses.manage-any', fn (User $user) => $user->hasPermission('courses.manage') || $user->hasPermission('courses.manage_all'));

        // Behind a proxy that rewrites the Host header (e.g. GitHub Codespaces), build every URL from APP_URL.
        if (config('app.force_url')) {
            URL::forceRootUrl(config('app.url'));
            URL::forceScheme(parse_url(config('app.url'), PHP_URL_SCHEME) ?: 'https');
        }

        \Illuminate\Support\Facades\Blade::if('feature', fn (string $key) => feature($key));

        Paginator::defaultView('partials.pagination');
    }
}
