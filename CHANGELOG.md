# Changelog

## Unreleased

### ♻️ Changes
- Config values are read with [presentkim/config-reader](https://github.com/presentkim-pm/config-reader): invalid values now
  log a warning with the full key and fall back to the default. A negative `max-commands` is raised to `0` (no limit).

## 2.2.0 (2026-12-01)

### ✨ Features
- The error messages are translated to the language of the sender (English and Korean) with
  [libmultilingual](https://github.com/presentkim-pm/libmultilingual); the locale files are `resources/locale/*.ini`.
- A player hears an error sound when a selector fails (invalid arguments or too many targets).
  `feedback-sound` in `config.yml` (default `true`) turns it off; a missing key (older config files) means `true`.

### 🔄 Changes
- `InvalidSelectorArgumentException` carries a message key and its parameters (`getMessageKey()`, `getParams()`)
  instead of an English text, so that the reason is translated for the sender.
- `TargetSelector::sendError()` sends a translated error to the sender and plays the error sound to a player.

## 2.1.0 (2026-12-01)

### ✨ Features
- `@s` (the sender itself) and `@e` (all entities; other entities than players are replaced by their runtime id).
- Target selector arguments in brackets: `r`, `rm`, `c` (negative for the farthest first), `name`, `type`, `m` and `tag`,
  with `!` negation, e.g. `@a[r=10,name=!Steve]`. Invalid arguments run nothing and tell the sender why.
- `EntitySelectorVariable::setTagProvider()` lets another plugin provide entity tags for the `tag` argument.
- `max-commands` in `config.yml` (default `100`, `0` for no limit) limits how many commands one command can be expanded
  to, e.g. `tp @a @a` with 20 players is 400 commands. `TargetSelector::getMaxCommands()` and `setMaxCommands()`.

### 🔄 Changes
- `@p`, `@r` and `@a` extend the new `EntitySelectorVariable`, which selects entities by the arguments.
- `Variable::getPattern()` also matches the arguments in brackets (captured as group 1), so `replaceIn()` replaces them too.
- `@p` looks for the nearest player in the whole world of the sender, not only within 255 blocks.
- A permission missing in `config.yml` (older config files) uses its default instead of `op` with a warning.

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
