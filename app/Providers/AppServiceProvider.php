<?php

namespace App\Providers;

use App\Adapters\Out\DatabaseAccessStore;
use App\Adapters\Out\EloquentAccounts;
use App\Adapters\Out\SanctumTokens;
use App\Core\AccessPolicy;
use App\Ports\AccessStore;
use App\Ports\Accounts;
use App\Ports\ApiTokens;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(AccessStore::class, DatabaseAccessStore::class);
        $this->app->bind(Accounts::class, EloquentAccounts::class);
        $this->app->bind(ApiTokens::class, SanctumTokens::class);
        $this->app->singleton(AccessPolicy::class, fn () => new AccessPolicy(
            json_decode(file_get_contents(base_path('contracts/permissions.json')), true, flags: JSON_THROW_ON_ERROR),
        ));
    }
}
