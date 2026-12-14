# Changelog

## v2.2.0 - 2026-12-14

### 🚀 New

- Support more than one config file per feature [@edalzell](https://github.com/edalzell) (#146)

### 🧰 Maintenance

- Test against PHP 8.6 [@edalzell](https://github.com/edalzell) (#147)
- Bump stefanzweifel/git-auto-commit-action from 7.2.1 to 7.3.1 in the github-actions group [@[dependabot[bot]](https://github.com/apps/dependabot)](https://github.com/[dependabot[bot]](https://github.com/apps/dependabot)) (#145)

## v2.1.0 - 2026-11-20

### 🚀 New

- Add #[ListensTo] and src/Subscribers [@edalzell](https://github.com/edalzell) (#142)

## v2.0.1 - 2026-11-11

### 🐛 Fixed

- Read a feature's options() at boot [@edalzell](https://github.com/edalzell) (#140)

### 🧰 Maintenance

- Bump the github-actions group with 3 updates [@[dependabot[bot]](https://github.com/apps/dependabot)](https://github.com/[dependabot[bot]](https://github.com/apps/dependabot)) (#138)

## v2.0.0 - 2026-11-03

### 🚀 New

- Let extensions supply route groups [@edalzell](https://github.com/edalzell) (#135)

### 🧰 Maintenance

- Tighten up comments & README [@edalzell](https://github.com/edalzell) (#136)

## v1.6.2 - 2026-10-27

### 🐛 Fixed

- Give a feature a boot hook that respects BootAfter [@edalzell](https://github.com/edalzell) (#133)

## v1.6.1 - 2026-10-27

### 🐛 Fixed

- Find a provider's position by identity [@edalzell](https://github.com/edalzell) (#131)

## v1.6.0 - 2026-10-27

### 🚀 New

- Let a feature boot after a named provider [@edalzell](https://github.com/edalzell) (#128)

### 🧰 Maintenance

- Use the README's own example package in the config section [@edalzell](https://github.com/edalzell) (#129)

## v1.5.0 - 2026-10-27

### 🚀 New

- Publish a feature's views [@edalzell](https://github.com/edalzell) (#126)

## v1.4.0 - 2026-10-27

### 🚀 New

- Let classes() cap how deep it scans [@edalzell](https://github.com/edalzell) (#124)

## v1.3.0 - 2026-10-27

### 🚀 New

- Expose class discovery for custom directories [@edalzell](https://github.com/edalzell) (#122)

### 🧰 Maintenance

- Bump stefanzweifel/git-auto-commit-action from 7.2.0 to 7.2.1 in the github-actions group [@[dependabot[bot]](https://github.com/apps/dependabot)](https://github.com/[dependabot[bot]](https://github.com/apps/dependabot)) (#120)

## v1.2.0 - 2026-10-18

### 🚀 New

- Hook extensions into a feature's boot [@edalzell](https://github.com/edalzell) (#115)

### 🐛 Fixed

- Review pass: registry, discovery, route groups, disk [@edalzell](https://github.com/edalzell) (#117)

## v1.1.0 - 2026-10-08

### 🚀 New

- Register a feature's console commands [@edalzell](https://github.com/edalzell) (#107)
- Load a feature's translations [@edalzell](https://github.com/edalzell) (#108)
- Let a route group be a closure [@edalzell](https://github.com/edalzell) (#109)

### 🐛 Fixed

- Discover seeders that reference another seeder with ::class [@edalzell](https://github.com/edalzell) (#110)

### 🧰 Maintenance

- Bump the github-actions group with 3 updates [@[dependabot[bot]](https://github.com/apps/dependabot)](https://github.com/[dependabot[bot]](https://github.com/apps/dependabot)) (#106)
- Document where feature dependencies go [@edalzell](https://github.com/edalzell) (#105)

## v1.0.0 - 2026-09-16

### 🚀 New

- Let a host package opt its features out of config publishing [@edalzell](https://github.com/edalzell) (#103)

## v0.11.0 - 2026-09-16

### 🚀 New

- Order feature seeders with #[SeedAfter] [@edalzell](https://github.com/edalzell) (#101)

## v0.10.0 - 2026-09-15

### 🚀 New

- Register the views root so livewire/ and pages/ share the namespace [@edalzell](https://github.com/edalzell) (#99)

### 🧰 Maintenance

- Bump the github-actions group with 3 updates [@[dependabot[bot]](https://github.com/apps/dependabot)](https://github.com/[dependabot[bot]](https://github.com/apps/dependabot)) (#98)

## v0.9.2 - 2026-09-11

### 🐛 Fixed

- Keep feature config files flat; derive configGroup from package [@edalzell](https://github.com/edalzell) (#96)

## v0.9.1 - 2026-09-10

### 🐛 Fixed

- Prefix config merge key with configGroup [@edalzell](https://github.com/edalzell) (#94)

## v0.9.0 - 2026-09-10

### 🚀 New

- Add FeatureRegistry for discovered features [@edalzell](https://github.com/edalzell) (#92)

## v0.8.1 - 2026-08-22

### 🐛 Fixed

- Load a feature's routes on boot rather than register [@edalzell](https://github.com/edalzell) (#90)

## v0.8.0 - 2026-08-20

- Auto-register a feature's Livewire components [@edalzell](https://github.com/edalzell) (#88)

### 🚀 New

- Add a Boost skill for using this package [@edalzell](https://github.com/edalzell) (#87)

## v0.7.0 - 2026-08-08

### 🚀 New

- Put feature route files in their conventional route groups [@edalzell](https://github.com/edalzell) (#85)

## v0.6.3 - 2026-08-05

### 🐛 Fixed

- Require laravel-features-plugin ^0.2 [@edalzell](https://github.com/edalzell) (#83)

## v0.6.2 - 2026-08-05

### 🐛 Fixed

- Derive the feature path from the provider's own location [@edalzell](https://github.com/edalzell) (#81)

### 🧰 Maintenance

- Bump actions/checkout from 7.0.0 to 7.0.1 in the github-actions group [@[dependabot[bot]](https://github.com/apps/dependabot)](https://github.com/[dependabot[bot]](https://github.com/apps/dependabot)) (#78)

## v0.6.1 - 2026-07-27

- Bump release-drafter/release-drafter from 7.5.1 to 7.6.0 [@[dependabot[bot]](https://github.com/apps/dependabot)](https://github.com/[dependabot[bot]](https://github.com/apps/dependabot)) (#75)

### 🐛 Fixed

- Adopt github-workflows v1.1.2 (branch-based release PR) [@edalzell](https://github.com/edalzell) (#79)

### 🧰 Maintenance

- Migrate release to shared v1.1.0 workflows (PR-gated) [@edalzell](https://github.com/edalzell) (#77)
- Pin actions [@edalzell](https://github.com/edalzell) (#76)

## v0.6.0 - 2026-07-01

### 🚀 New

- Allow providers to have features [@edalzell](https://github.com/edalzell) (#70)
- Support config groups [@edalzell](https://github.com/edalzell) (#68)
- Customizable  config filename [@edalzell](https://github.com/edalzell) (#67)

### 🐛 Fixed

- Improve feature namespace autoloading [@edalzell](https://github.com/edalzell) (#62)
- Fix local feature namespace when used inside a package [@marcorieser](https://github.com/marcorieser) (#59)

### 🧰 Maintenance

- Bump stefanzweifel/git-auto-commit-action from 7.1.0 to 7.2.0 [@[dependabot[bot]](https://github.com/apps/dependabot)](https://github.com/[dependabot[bot]](https://github.com/apps/dependabot)) (#74)
- Bump release-drafter/release-drafter from 7.4.0 to 7.5.1 [@[dependabot[bot]](https://github.com/apps/dependabot)](https://github.com/[dependabot[bot]](https://github.com/apps/dependabot)) (#73)
- Bump actions/checkout from 6.0.3 to 7.0.0 [@[dependabot[bot]](https://github.com/apps/dependabot)](https://github.com/[dependabot[bot]](https://github.com/apps/dependabot)) (#72)
- Bump release-drafter/release-drafter from 7.3.1 to 7.4.0 [@[dependabot[bot]](https://github.com/apps/dependabot)](https://github.com/[dependabot[bot]](https://github.com/apps/dependabot)) (#71)
- Add write permission to release drafter action [@edalzell](https://github.com/edalzell) (#61)
- Bump shivammathur/setup-php from 2.37.1 to 2.37.2 [@[dependabot[bot]](https://github.com/apps/dependabot)](https://github.com/[dependabot[bot]](https://github.com/apps/dependabot)) (#58)
- Allow fork PRs to get labelled [@edalzell](https://github.com/edalzell) (#60)

## v0.5.1 - 2026-06-11

### 🐛 Fixed

- Don’t use helper for composer hooks [@edalzell](https://github.com/edalzell) (#56)
- Fix package feature loading [@edalzell](https://github.com/edalzell) (#57)
- Fix stub namespace [@edalzell](https://github.com/edalzell) (#55)

### 🧰 Maintenance

- Bump release-drafter/release-drafter from 7.3.0 to 7.3.1 [@[dependabot[bot]](https://github.com/apps/dependabot)](https://github.com/[dependabot[bot]](https://github.com/apps/dependabot)) (#49)
  
- Bump cardinalby/git-get-release-action from 1.2.5 to 1.2.6 [@[dependabot[bot]](https://github.com/apps/dependabot)](https://github.com/[dependabot[bot]](https://github.com/apps/dependabot)) (#50)
  
- Bump actions/checkout from 6.0.2 to 6.0.3 [@[dependabot[bot]](https://github.com/apps/dependabot)](https://github.com/[dependabot[bot]](https://github.com/apps/dependabot)) (#51)
  
- Ensure whole test suite can be run [@edalzell](https://github.com/edalzell) (#48)
  

## v0.5.0 - 2026-05-24

### 🚀 New

- Auto-register policies [@edalzell](https://github.com/edalzell) (#39)

### 🧰 Maintenance

- Simplify namespace() by removing no-op [@edalzell](https://github.com/edalzell) (#47)
- Replace Storage disk with File::directories() [@edalzell](https://github.com/edalzell) (#46)
- Simplify seeders singleton [@edalzell](https://github.com/edalzell) (#45)
- Don't add composer hook unless it's needed [@edalzell](https://github.com/edalzell) (#44)
- Improve namespaces error handling [@edalzell](https://github.com/edalzell) (#43)
- Replace placeholder description in composer.json [@edalzell](https://github.com/edalzell) (#42)
- Fix bootConfig() publishing a relative source path [@edalzell](https://github.com/edalzell) (#41)
- Document the global side-effect of guessClassNamesUsing() [@edalzell](https://github.com/edalzell) (#40)
- Bump shivammathur/setup-php from 2.37.0 to 2.37.1 [@[dependabot[bot]](https://github.com/apps/dependabot)](https://github.com/[dependabot[bot]](https://github.com/apps/dependabot)) (#37)
- Update Get Release action [@edalzell](https://github.com/edalzell) (#38)

## v0.4.0 - 2026-05-17

### 🚀 New

- Support package features [@edalzell](https://github.com/edalzell) (#26)
- Drop Laravel 11, add Laravel 13 support [@edalzell](https://github.com/edalzell) (#36)
- Support Windows [@edalzell](https://github.com/edalzell) (#35)

### 🧰 Maintenance

- Update GitHub Action Versions [@edalzell](https://github.com/edalzell) (#33)

## v0.3.1 - 2026-02-17

### 🐛 Fixed

- Fix how seeders are called [@edalzell](https://github.com/edalzell) (https://github.com/edalzell/laravel-features/pull/24)

### 🧰 Maintenance

- Update GitHub Action Versions [@edalzell](https://github.com/edalzell) (#22)

## v0.3.0 - 2026-01-21

### 🚀 New

- Register listeners [@edalzell](https://github.com/edalzell) (#16)

### 🐛 Fixed

- Add test namespaces [@edalzell](https://github.com/edalzell) (#19)
- Improve database classes namespacing [@edalzell](https://github.com/edalzell) (#18)

### 🧰 Maintenance

- Blink is not used anymore [@edalzell](https://github.com/edalzell) (#17)

## v0.2.0 - 2026-01-15

### 🔥 Breaking

- Location of features moved to root [@edalzell](https://github.com/edalzell) (#15)

### 🚀 New

- Seeder support [@edalzell](https://github.com/edalzell) (#14)

### 🐛 Fixed

- Fix database name spacing [@edalzell](https://github.com/edalzell) (#12)

### 🧰 Maintenance

- Refactor [@edalzell](https://github.com/edalzell) (#13)

## v0.1 - 2025-10-25

### 🚀 New

- Initial release!
