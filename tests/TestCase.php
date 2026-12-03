<?php

namespace EmailReputationAPI\Reputation\Tests;

use EmailReputationAPI\Reputation\ReputationServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function getPackageProviders($app)
    {
        return [ReputationServiceProvider::class];
    }

    public function getEnvironmentSetUp($app)
    {
        $app['config']->set('reputation.api_key', 'test-key');
        $app['config']->set('reputation.base_url', 'https://api.example.test/api/v1');
        $app['config']->set('cache.default', 'array');
    }
}
