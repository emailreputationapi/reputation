<?php

namespace EmailReputationAPI\Reputation;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Factory as Http;
use Spatie\LaravelPackageTools\Commands\InstallCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class ReputationServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('reputation')
            ->hasConfigFile()
            ->hasInstallCommand(fn (InstallCommand $command) => $command->publishConfigFile());
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(Client::class, fn (Application $app) => new Client(
            http: $app->make(Http::class),
            cache: $app['cache']->store($app['config']->get('reputation.cache_store')),
            apiKey: $app['config']->get('reputation.api_key'),
            baseUrl: $app['config']->get('reputation.base_url', 'https://emailreputationapi.com/api/v1'),
            timeout: (int) $app['config']->get('reputation.timeout', 5),
            cacheTtl: (int) $app['config']->get('reputation.cache_ttl', 3600),
        ));
    }
}
