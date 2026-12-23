# Changelog

All notable changes to `laravel-newsletter` will be documented in this file.

## 5.6.1 - 2026-12-23

### What's fixed

- Fix double-encoded email addresses in Resend contact lookups, updates, and segment removals with Resend PHP SDK 1.22 and later. Thanks to @roble for #357.
- Require Resend SDK 1.22 or later when it is installed, and document the minimum version. Resend remains optional; other newsletter drivers are unchanged.

**Full changelog:** https://github.com/spatie/laravel-newsletter/compare/5.6.0...5.6.1

## 5.6.0 - 2026-12-21

### What's new

- Add an optional Resend driver that maps newsletter lists to Resend segments. Thanks to @roble for #356.
- Create and update contacts, check segment membership and subscription status, and remove contacts from a selected or default segment.
- Keep `unsubscribe` and `delete` segment-scoped, preserving the global contact and other segment memberships. Updates preserve existing global opt-outs.
- Document setup and error handling, with Laravel facade tests covering SDK requests, pagination, API and transport errors, and partial failures.

### Setup

Install `resend/resend-php:^1.0`, select `Spatie\Newsletter\Drivers\ResendDriver::class`, and configure `NEWSLETTER_API_KEY` with a full-access API key and `NEWSLETTER_LIST_ID` with a segment id. Existing drivers and runtime requirements are unchanged.

**Full changelog:** https://github.com/spatie/laravel-newsletter/compare/5.5.0...5.6.0

## 5.5.0 - 2026-10-19

### What's new

- Add an opt-in Brevo driver for creating and updating contacts, checking list membership and subscription status, removing contacts from a list, and deleting contacts. Thanks to @robinvdvleuten for #350.
- Preserve Brevo contact attributes and request errors, encode email identifiers, validate list IDs, and detect per-contact unsubscribe failures.
- Add Laravel facade integration tests using the real Brevo SDK with mocked HTTP responses, and modernize Pest, PHPStan, and CI.

### Compatibility and setup

- Requires PHP 8.2+ and Laravel 12 or 13; Laravel 13 requires PHP 8.3+. End-of-life PHP 8.1 and Laravel 9–11 are no longer supported. Existing drivers are unchanged.
- To use Brevo, install `getbrevo/brevo-php:^5.0`, select `Spatie\Newsletter\Drivers\BrevoDriver::class`, and configure `newsletter.driver_arguments.api_key` and `newsletter.lists.subscribers.id`.
- Brevo `unsubscribe` removes only the selected or default list membership. Brevo `delete` permanently deletes the contact across the account, regardless of list name.

**Full changelog:** https://github.com/spatie/laravel-newsletter/compare/5.4.0...5.5.0

## 5.4.0 - 2026-04-28

### What's Changed

* Bump ramsey/composer-install from 3 to 4 by @dependabot\[bot\] in https://github.com/spatie/laravel-newsletter/pull/347
* Add MailerLite driver support by @freekmurze in https://github.com/spatie/laravel-newsletter/pull/348

**Full Changelog**: https://github.com/spatie/laravel-newsletter/compare/5.3.2...5.4.0

## 5.3.2 - 2026-02-21

Add Laravel 13 support

## 5.3.1 - 2025-03-26

### What's Changed

* Update facade docblock by @duncanmcclean in https://github.com/spatie/laravel-newsletter/pull/334

### New Contributors

* @duncanmcclean made their first contribution in https://github.com/spatie/laravel-newsletter/pull/334

**Full Changelog**: https://github.com/spatie/laravel-newsletter/compare/5.3.0...5.3.1

## 5.3.0 - 2025-03-26

### What's Changed

* Bump aglipanci/laravel-pint-action from 2.4 to 2.5 by @dependabot in https://github.com/spatie/laravel-newsletter/pull/331
* Laravel 12 by @jochensengier in https://github.com/spatie/laravel-newsletter/pull/332

### New Contributors

* @jochensengier made their first contribution in https://github.com/spatie/laravel-newsletter/pull/332

**Full Changelog**: https://github.com/spatie/laravel-newsletter/compare/5.2.1...5.3.0

## 5.2.1 - 2025-01-31

### What's Changed

* Add method chaining support to NullDriver by @imacrayon in https://github.com/spatie/laravel-newsletter/pull/328

### New Contributors

* @imacrayon made their first contribution in https://github.com/spatie/laravel-newsletter/pull/328

**Full Changelog**: https://github.com/spatie/laravel-newsletter/compare/5.2.0...5.2.1

## 5.2.0 - 2024-07-18

### What's Changed

* Update 'Using mailchimp' readme section by @jose-bittacora in https://github.com/spatie/laravel-newsletter/pull/293
* Bump ramsey/composer-install from 1 to 3 by @dependabot in https://github.com/spatie/laravel-newsletter/pull/319
* Fix typos by @imanghafoori1 in https://github.com/spatie/laravel-newsletter/pull/317
* Bump aglipanci/laravel-pint-action from 1.0.0 to 2.3.1 by @dependabot in https://github.com/spatie/laravel-newsletter/pull/316
* Reintroduce NullDriver From v4 by @kellerjmrtn in https://github.com/spatie/laravel-newsletter/pull/323
* Bump aglipanci/laravel-pint-action from 2.3.1 to 2.4 by @dependabot in https://github.com/spatie/laravel-newsletter/pull/320

### New Contributors

* @jose-bittacora made their first contribution in https://github.com/spatie/laravel-newsletter/pull/293
* @dependabot made their first contribution in https://github.com/spatie/laravel-newsletter/pull/319
* @imanghafoori1 made their first contribution in https://github.com/spatie/laravel-newsletter/pull/317
* @kellerjmrtn made their first contribution in https://github.com/spatie/laravel-newsletter/pull/323

**Full Changelog**: https://github.com/spatie/laravel-newsletter/compare/5.1.1...5.2.0

## 5.1.1 - 2023-02-09

**Full Changelog**: https://github.com/spatie/laravel-newsletter/compare/5.1.0...5.1.1

## 5.1.0 - 2023-01-14

### What's Changed

- Laravel 10.x Compatibility by @laravel-shift in https://github.com/spatie/laravel-newsletter/pull/292

**Full Changelog**: https://github.com/spatie/laravel-newsletter/compare/5.0.0...5.1.0

## 5.0.0 - 2022-11-10

- the package is now driver based
- added driver from [Mailcoach](https://mailcoach.app) and [MailChimp](https://mailchimp.com)
- simplified code
- refactored tests to Pest

## 4.11.0 - 2022-01-14

- allow Laravel 9

## 4.10.0 - 2021-05-18

- add support for marketing permissions (#262)

## 4.9.0 - 2020-11-25

- add support for PHP 8.0 (#253)
- drop support for Laravel 5.8 (#253)

## 4.8.2 - 2020-09-30

- ensure the last action succeeded on `isSubscribed` (#244)

## 4.8.1 - 2020-09-09

- Add support for Laravel 8

## 4.8.0 - 2020-03-03

- add support for laravel 7

## 4.7.1 - 2019-09-16

- add support for laravel 6

## 4.7.0 - 2019-09-13

- Added: Ability to permanently delete list members

## 4.6.0 - 2019-09-04

- Added: Laravel 6.0 compatibility

## 4.5.0 - 2019-05-21

- add `null` driver

## 4.4.1 - 2019-04-28

- fix functions to manage tags

## 4.4.0 - 2019-04-24

- add functions to manage tags

## 4.3.0 - 2019-02-28

- drop support for L5.7 and below, PHP 7.1 and PHPUnit 7

## 4.2.3 - 2019-02-28

- Added: Laravel 5.8 compatibility

## 4.2.2 - 2018-09-04

- Added: Laravel 5.7 compatibility

## 4.2.1 - 2018-02-08

- Fixed: `unsubscribe` now returns a boolean when it fails

## 4.2.0 - 2018-02-08

- Added: Laravel 5.6 compatibility

## 4.1.0 - 2017-08-31

- Added: `subscribePending`

## 4.0.0 - 2017-08-30

- Added Laravel 5.5 compatibility
- Removed: Dropped support for older Laravel versions
- Changed: Renamed config file from `laravel-newsletter` to `newsletter`

## 3.7.0 - 2017-07-12

- Added: `isSubscribed`

## 3.6.1 - 2017-07-11

- Fixed: `lastActionSucceeded` check

## 3.6.0 - 2017-06-29

- Added: `getMembers` and `getMemberActivity`

## 3.5.0 - 2017-06-23

- Added: Method to update existing email address

## 3.4.0 - 2017-01-23

- Added: Support for Laravel 5.4

## 3.3.0 - 2016-11-24

- Added: Support for connection to MailChimp via http

## 3.2.0 - 2016-11-08

- Added: `subscribeOrUpdate` method

## 3.1.0 - 2016-10-17

- Added: `delete` method

## 3.0.6 - 2016-10-13

- Fixed: When unsubcribing a user the status of that user will be set to `unsubscribed` instead of downright deleting the user

## 3.0.5 - 2016-09-20

- Fixed: Fail when calling `hasMember` multiple times

## 3.0.4 - 2016-08-24

- Added: L5.3 compatiblity

## 3.0.3 - 2016-07-11

- Fixed: E-mail adresses with capitals

## 3.0.2 - 2016-04-22

- Fixed: Make has `hasMember` more robust

## 3.0.1 - 2016-04-22

- Fixed: `hasMember` bug

## 3.0.0 - 2016-04-22

- Changed: Complete rewrite
- Changed: Under the hood v3 of the MailChimp API is used

## 2.2.0

- Added: Compatibility for Laravel 5.2

## 2.1.0

- Added: Dunctions to create, update, delete campaigns, update subscriber details

## 2.0.0

- Changed: Merge vars can now be specified in the subscribe function.

## 1.1.0

- Added: Various configuration options

## 1.0.3

- Fixed: Binding of the `NewsletterInterface` in the service provider

## 1.0.2

- Changed: `getenv()` to Laravel's `env()` in the config file

## 1.0.1

- Added: Missing binding to the service provider

## 1.0.0

- Initial release
