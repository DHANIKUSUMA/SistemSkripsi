<?php

namespace App\Providers;

use App\Services\Siakad\Contracts\SiakadClientInterface;
use App\Services\Siakad\SiakadHttpClient;
use App\Services\Siakad\SiakadPayloadMapper;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SiakadPayloadMapper::class, function (): SiakadPayloadMapper {
            return new SiakadPayloadMapper(config('siakad.field_map', []));
        });

        $this->app->bind(SiakadClientInterface::class, function ($app): SiakadHttpClient {
            return new SiakadHttpClient(
                config('siakad', []),
                $app->make(SiakadPayloadMapper::class)
            );
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
