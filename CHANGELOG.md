# Changelog

All notable changes to `laravel-emailreputationapi` will be documented in this file.

## 0.0.5 - 2026-11-30

- Support Laravel 11, 12 and 13 (`illuminate/contracts` ^10.0|^11.0|^12.0|^13.0)
- Widen dev dependency ranges (Testbench, Pest, Collision) for newer Laravel versions
- Tests no longer call the live API; they use `Http::fake()`
