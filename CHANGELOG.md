# Changelog

All notable changes to `sghimire/mobile-biometric` are documented in this file.

## [1.0.1]

### Changed

- Removed the hardcoded `version` field from `composer.json`.

## [1.0.0] - 2026-07-26

Initial release.

### Added

- Native Face ID / Touch ID / Android `BiometricPrompt` authentication for NativePHP Mobile apps.
- Laravel facade (`Biometrics`) and fluent, chainable prompt builder in PHP.
- JS/TypeScript bindings with matching fluent builder, plus a `biometric.d.ts` type declaration file.
- Optional fallback to the device PIN/pattern/password via `allowDeviceCredential`.
- `Completed` Laravel event — usable with `Event::listen()` or bound directly to a Livewire method via `#[OnNative]`.
- `biometric.verified` route middleware for gating routes behind a successful unlock.
- Native Kotlin (Android) and Swift (iOS) bridge implementation, with no dependency on the paid `nativephp/mobile-biometrics` plugin.
- MIT LICENSE and README with full usage documentation.
