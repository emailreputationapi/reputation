<?php

namespace EmailReputationAPI\Reputation\Rules;

use Closure;
use EmailReputationAPI\Reputation\Client;
use EmailReputationAPI\Reputation\Enums\Reason;
use EmailReputationAPI\Reputation\Enums\Verdict;
use EmailReputationAPI\Reputation\Exceptions\ReputationException;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Log;

/**
 * Fails for addresses EmailReputationAPI says to block, and (unless you call
 * allowReview()) for ones it says to review.
 *
 *     'email' => ['required', 'email', new Reputable],
 *     'email' => ['required', 'email', (new Reputable)->allowReview()],
 */
class Reputable implements ValidationRule
{
    private bool $allowReview = false;

    private ?string $message = null;

    /**
     * Let "review" verdicts pass (e.g. when you verify emails anyway).
     */
    public function allowReview(bool $allow = true): static
    {
        $this->allowReview = $allow;

        return $this;
    }

    /**
     * Use your own error message. :attribute is replaced as usual.
     */
    public function message(string $message): static
    {
        $this->message = $message;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || trim($value) === '') {
            return;
        }

        try {
            $check = app(Client::class)->check($value);
        } catch (ReputationException $e) {
            Log::warning('EmailReputationAPI check failed: '.$e->getMessage(), ['code' => $e->errorCode]);

            if (! config('reputation.fail_open', true)) {
                $fail($this->message ?? "We couldn't verify this email address. Please try again.");
            }

            return;
        }

        $passes = $check->verdict === Verdict::Allow
            || ($check->verdict === Verdict::Review && $this->allowReview);

        if (! $passes) {
            $fail($this->message ?? ($check->has(Reason::InvalidSyntax)
                ? 'The :attribute must be a valid email address.'
                : "The :attribute can't be used to sign up. Please use a different email address."));
        }
    }
}
