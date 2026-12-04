# EmailReputationAPI for Laravel

[EmailReputationAPI](https://emailreputationapi.com) helps you turn away bot signups that use disposable, remailer and anonymizing email services. It checks each address against a shared, crowd-sourced list: when one member reports a bot domain and our team confirms it, every member blocks it.

This package checks addresses from your Laravel app, gives you a validation rule, and lets you report bots back to the network.

## Installation

```bash
composer require emailreputationapi/reputation
```

Start a free trial at [emailreputationapi.com](https://emailreputationapi.com), generate an API key on your dashboard, and add it to `.env`:

```dotenv
EMAIL_REPUTATION_API_KEY=your-api-key
```

To change the defaults, publish the config file:

```bash
php artisan vendor:publish --tag="reputation-config"
```

## Block bot signups

Add the `Reputable` rule wherever accounts are created:

```php
use EmailReputationAPI\Reputation\Rules\Reputable;

$request->validate([
    'email' => ['required', 'email', new Reputable],
]);
```

The rule fails for addresses the API says to **block** (malformed addresses, disposable and remailer services, confirmed bot domains) and for ones it says to **review**. If you verify email addresses anyway, let review verdicts through:

```php
'email' => ['required', 'email', (new Reputable)->allowReview()],
```

Use your own message with `(new Reputable)->message('Please use your work email.')`.

## Check an address yourself

```php
use EmailReputationAPI\Reputation\Facades\Reputation;

$check = Reputation::check('k9vq2x@sharklasers.com');

$check->verdict;        // Verdict::Block
$check->shouldBlock();  // true
$check->needsReview();  // false
$check->isAllowed();    // false
$check->reasons;        // [Reason::DisposableDomain]
$check->domain->type;   // DomainType::Disposable
$check->isDisposable(); // true
```

`check()` also accepts a bare domain (`Reputation::check('sharklasers.com')`). To check many addresses at once, use `checkMany()`, which returns results in the same order:

```php
$checks = Reputation::checkMany($emails);
```

### Verdicts

| Verdict | Meaning |
|---|---|
| `Verdict::Allow` | Let the signup through. |
| `Verdict::Block` | Turn it away: malformed, disposable, or a confirmed bot domain. |
| `Verdict::Review` | Suspicious but unconfirmed: reported by several members, or an unrecognized top-level domain. Hold it, add friction, or watch it. |

### Reasons

`Reason::InvalidSyntax`, `Reason::DisposableDomain`, `Reason::AbusiveDomain`, `Reason::ReportedDomain`, `Reason::UnknownTld`. Use `$check->has(Reason::ReportedDomain)` to test for one.

## Report a bot

Spotted a bot that got through? Report the address it used, with an optional note. Our team reviews every report and classifies the domain; once confirmed, every member blocks it.

```php
$report = Reputation::report('jenna.m.4471@fresh-inbox.io', 'Burst of signups from one IP range');

$report->id;      // "rpt_01jf8x2k9qz3m4n5p6r7s8t9vw"
$report->status;  // "pending", later "confirmed" or "rejected"

Reputation::findReport($report->id)->isConfirmed();
Reputation::reports(); // your reports, newest first
```

During the free trial you can report 20 bots a month; paid plans are unlimited.

## Usage

```php
$usage = Reputation::usage();

$usage->plan;            // "trial", "essential", "enterprise" or "none"
$usage->checksRemaining; // 63 (null when unlimited)
$usage->resetsAt;        // "2027-01-01T00:00:00+00:00"
```

## Privacy, caching and failures

- **Only domains are sent.** Verdicts depend on the domain alone, so the package checks the part before the @ locally and never sends it to the API.
- **Malformed addresses never use a check.** They're answered locally.
- **Results are cached per domain** for an hour, so repeat signups from the same domain don't use your quota. Set `EMAIL_REPUTATION_CACHE_TTL=0` to turn caching off.
- **The rule fails open.** If the API can't be reached or your quota is used up, `Reputable` lets the signup through and logs a warning, so an outage never blocks real customers. Set `EMAIL_REPUTATION_FAIL_OPEN=false` to fail validation instead.
- **Direct calls throw.** `Reputation::check()` and the other methods throw `ReputationException` on errors. `$e->errorCode` holds the API's error code (for example `quota_exceeded`), and `$e->isUnavailable()` tells you whether the API couldn't be reached.

## Testing

```bash
composer test
```

## Changelog

See [CHANGELOG](CHANGELOG.md).

## Security Vulnerabilities

Did I do something stupid? Please email me at wj@wjgilmore.com.

## License

The MIT License (MIT). See [License File](LICENSE.md).
