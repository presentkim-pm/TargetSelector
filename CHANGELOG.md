# Changelog

## 2.0.0 (2026-11-27)

The version for the old [PocketMine-MP](https://github.com/pmmp/PocketMine-MP) API 4 is kept on the
[`legacy/pmmp-5.44`](https://github.com/presentkim-pm/targetselector/tree/legacy/pmmp-5.44) branch.

### ⚠️ Breaking changes
- Targets [axolotl-pm/PocketMine-MP](https://github.com/axolotl-pm/PocketMine-MP) `5.51` (BedrockProtocol 64,
  Bedrock `1.26.60`) and **PHP 8.4+**.
- Distributed as a phar from GitHub Releases instead of Poggit.
- The source files moved from `src/kim/present/targetselector/` to `src/` (`src-namespace-prefix` in `plugin.yml`);
  the namespaces are unchanged.
- `Variable::getPattern()` matches the selector with a lookahead (`/@p(?=\s|$)/i`) instead of consuming the
  whitespace after it. Custom variables should replace their selector with the new `Variable::replaceIn()`.

### ✨ Features
- `TargetSelector::registerPermission()` registers the permission of a variable from a config value.
- PHPUnit tests for the selectors, command parsing, permissions and the default config files.

### 🔄 Changes
- `composer.json` added (Composer is only used for development and testing).
- The permissions are registered with `DefaultPermissions::registerPermission()`. A boolean config value (`player: true`)
  is accepted, and an invalid value logs a warning and falls back to `op` instead of failing the plugin.

### 🐛 Fixes
- `@p` never looked for the nearest player, because the entity-based command senders of API 5 are no longer `Position`s.
- `@a` with more than one player dropped all but the first result (array union of lists).
- Upper case selectors (`@A`) passed the validation but were never replaced, which recursed forever.
  The selectors are now replaced with the same pattern that validates them, and a denied selector is replaced everywhere.
- `notop` as permission default crashed (`void | void`), and `false` was not handled by the `match`.
- The default config was copied with a stream that could be left open and failed on an empty resource.
