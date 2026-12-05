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

### [2.0.0] - Upcoming

### Changed

- Updated minimum PHP version to 8.4

### [1.6.3] - 2026.12.01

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