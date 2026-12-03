<?php

namespace EmailReputationAPI\Reputation\Facades;

use EmailReputationAPI\Reputation\Client;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \EmailReputationAPI\Reputation\Data\Check check(string $emailOrDomain)
 * @method static list<\EmailReputationAPI\Reputation\Data\Check> checkMany(array $inputs)
 * @method static \EmailReputationAPI\Reputation\Data\Report report(string $email, ?string $note = null)
 * @method static list<\EmailReputationAPI\Reputation\Data\Report> reports(int $page = 1)
 * @method static \EmailReputationAPI\Reputation\Data\Report findReport(string $id)
 * @method static \EmailReputationAPI\Reputation\Data\Usage usage()
 *
 * @see Client
 */
class Reputation extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return Client::class;
    }
}
