<!--suppress MarkdownUnresolvedLinkLabel -->
# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

- `[Unreleased]` for upcoming features.
- `Added` for new features.
- `Changed` for changes in existing functionality.
- `Deprecated` for soon-to-be removed features.
- `Removed` for now removed features.
- `Fixed` for any bug fixes.
- `Security` in case of vulnerabilities

## [1.7.0] - 2026.12.13

### Added

- Added tests and static analysis, run with `composer test` and `composer analyse`
- Added GitHub workflow to run tests for PHP versions `8.2` to `8.5`

### Changed

- Updated minimum required PHP version to `8.2`
- Updated dependencies
- Updated locale redirects to use a URL relative to the current host
- Updated `processLocale` to resolve the route only after checking excluded hosts and paths
- Updated documentation to be consistent with the code

### Fixed

- Fixed the `webapp.locale.cookie.http_only` and `webapp.locale.cookie.same_site` config values being ignored.
  The undocumented `httponly` and `samesite` keys are no longer used, and should be renamed if used.
- Fixed `@route:` and `@say:` template tags whose names begin with the name of another tag being replaced incorrectly
- Fixed `@route:` and `@say:` template tags followed by a period not being replaced
- Fixed all remaining `@say:` template tags being skipped when a translation is unable to be read
- Fixed `TypeError` when a `@say:` template tag translation is not a string
- Fixed deprecation notice when the `router.route_prefix` config value does not exist
- Fixed `WebAppServiceException` thrown by the `WebAppService` constructor not containing the previous exception

### Security

- Updated `VeilData` sanitizing to escape `@route:` and `@say:` template tags so they are not processed

## [1.6.3] - 2026.12.01

### Fixed

- Cleanup Packagist artifact

## [1.6.2] - 2026.12.01

### Changed

- Updated `WebAppService` to accept a `config` array in the constructor instead of relying on `App::getConfig()`
  as was already documented ([#7](https://github.com/bayfrontmedia/bones-service-webapp/issues/7))

### Fixed

- Fixed possible endless redirect loop when using `redirectTo` method in `WebAppServiceEvents`

## [1.6.1] - 2026.11.29

### Added

- Added additional configuration options to further customize the locale cookie

## [1.6.0] - 2025.11.04

### Added

- Added `ACTION_*` constants in `VeilData`
- Added `sanitize` method to `VeilData`

### Changed

- Updated `redirectTo` method to trim trailing slashes which reduces number of potential redirects

## [1.5.0] - 2025.03.07

### Added

- Added `getJsonBody` method to `WebAppController`

### Changed

- Changed array keys of Veil template data in `setWebAppData`

## [1.4.0] - 2025.01.10

### Added

- Added public `Translate` class to `WebAppService`

## [1.3.0] - 2025.01.19

### Added

- Added `WebAppService` config array to Veil data array
- Added locale functionality
- Added `@route` and `@say` template tags

### Changed

- Moved `respond` method from `WebAppService` to `WebAppController`

## [1.2.0] - 2025.01.09

### Added

- Added `VeilData` utility class

## [1.1.2] - 2025.01.08

### Fixed

- Fixed bug in `respond` method

## [1.1.1] - 2024.12.23

### Added

- Tested up to PHP v8.4

### Changed

- Updated all dependencies

## [1.1.0] - 2024.09.10

### Changed

- Updated Bones to v5.1

## [1.0.0] - 2024.05.31

### Added

- Initial release.