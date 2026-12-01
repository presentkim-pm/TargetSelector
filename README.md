<!-- PROJECT BADGES -->
<div align="center">

![Version][version-badge]
[![Stars][stars-badge]][stars-url]
[![License][license-badge]][license-url]

</div>


<!-- PROJECT LOGO -->
<br />
<div align="center">
  <img src="https://raw.githubusercontent.com/presentkim-pm/targetselector/main/assets/icon.png" alt="Logo" width="80" height="80">
  <h3>TargetSelector</h3>
  <p align="center">
    Implements the command target selectors (`@p`, `@r`, `@a`, `@s`, `@e`) and their arguments for Minecraft Bedrock (axolotl-pm/PocketMine-MP).

[Contact to me][author-discord] · [Report a bug][issues-url] · [Request a feature][issues-url]

  </p>
</div>


<!-- ABOUT THE PROJECT -->

### Overview

- **What it does**
  - Replaces the target selectors of a command line with player names before the server parses the command, e.g.
    `give @a apple` runs `give Steve apple` and `give Alex apple`, and `give @a[r=10,name=!Steve] apple` only gives the
    players within 10 blocks except Steve.
  - See [Commands#Target_selectors](https://minecraft.wiki/w/Target_selectors) for the meaning of the selectors.
- **Features**
  - [x] `@p` (nearest player; the command sender itself when it is not in a world)
  - [x] `@r` (random player)
  - [x] `@a` (all players)
  - [x] `@s` (the command sender itself)
  - [x] `@e` (all entities; other entities than players are replaced by their runtime id)
  - [x] Target selector arguments (`r`, `rm`, `c`, `name`, `type`, `m`, `tag`)
  - [x] A limit of how many commands one command can be expanded to (`max-commands`)
  - [x] Permissions per selector, configurable in `config.yml`
  - [x] Error messages in the language of the sender (English, Korean), with an error sound for the player (`feedback-sound`)
  - [x] Other plugins can add selectors by extending `Variable` (or `EntitySelectorVariable`, to get the arguments)
    and calling `TargetSelector::registerVariable()`.

---

### Installation & Requirements

- **Server**
  - [axolotl-pm/PocketMine-MP](https://github.com/axolotl-pm/PocketMine-MP) `5.51` or higher (`plugin.yml` `api: [5.51.0]`),
    which uses BedrockProtocol 64 (Bedrock `1.26.60`).
  - PHP `8.4` or higher.
- **Installation**
  - Download `TargetSelector.phar` from [GitHub Releases][releases-url] and place it into your server's `plugins` directory.
  - Restart the server; the plugin will load automatically according to `plugin.yml`.
- **Old versions**
  - The version for the old PocketMine-MP API 4 (`1.0.4`) is kept on the
    [`legacy/pmmp-5.44`](https://github.com/presentkim-pm/targetselector/tree/legacy/pmmp-5.44) branch.
- **Development**
  - `composer install` then `composer test` runs the PHPUnit tests.

---

### Selector arguments

The arguments go in brackets right after the selector, separated by commas: `@a[r=10,c=3]`.
Spaces are allowed around them, and a value with a comma or a space can be quoted: `@a[name="Big, Alex"]`.

| Argument | Meaning                                                                   | Example              |
|----------|---------------------------------------------------------------------------|----------------------|
| `r`      | Maximum distance from the origin                                          | `@a[r=10]`           |
| `rm`     | Minimum distance from the origin                                          | `@a[rm=5,r=20]`      |
| `c`      | Maximum count, nearest first; a negative count picks the farthest first   | `@a[c=3]`, `@p[c=-1]` |
| `name`   | Name of the player (name tag of other entities), `!` negates it           | `@a[name=!Steve]`    |
| `type`   | Entity type id (`zombie` is `minecraft:zombie`), `!` negates it           | `@e[type=zombie]`    |
| `m`      | Game mode (`survival`, `s`, `0`, `creative`, ...), `!` negates it         | `@a[m=!creative]`    |
| `tag`    | Tag of the target, `!` negates it; `tag=` is no tags, `tag=!` is any tag  | `@a[tag=red]`        |

- The origin is the position of the sender, or the spawn of the default world for the console.
  `r` and `rm` only select the targets in the world of the origin, and `@p` always does.
- `name`, `type`, `m` and `tag` can be given more than once when negated (`tag` also when not negated); all of them must match.
- PocketMine-MP has no entity tags, so every entity has none unless a plugin provides them with
  `EntitySelectorVariable::setTagProvider(fn(Entity $entity) : array => [...])`.
- A selector with invalid arguments (e.g. `@a[r=far]`) runs nothing and tells the sender why.

---

### Permissions & Configuration

| Permission                | Selector | Default (`config.yml`) |
|---------------------------|----------|------------------------|
| `targetselector.player`   | `@p`     | `true`                 |
| `targetselector.random`   | `@r`     | `true`                 |
| `targetselector.all`      | `@a`     | `op`                   |
| `targetselector.self`     | `@s`     | `true`                 |
| `targetselector.entity`   | `@e`     | `op`                   |

The config file is created in the plugin's data folder when the plugin is enabled (in the language of the server, English or Korean).
The `permission` values take `true`, `false`, `op` or `notop`; a missing one (older config files) uses the default above.
A sender without the permission gets the selector replaced by `PERMISSION_DENIED`.

Each selector that selects more than one target runs the command once per target, so `tp @a @a` with 20 players runs
400 commands. `max-commands` (default `100`) limits that: a command that would run more times runs nothing and the sender
is told so. `0` means no limit.

`feedback-sound` (default `true`) plays an error sound to a player when a selector fails; `false` turns it off.
The error messages are sent in the client language of the sender, and the locale files are in `resources/locale/`.

---

### License

Distributed under the **LGPL-3.0-or-later**. See [`LICENSE`][license-url] for more information.


<!-- MARKDOWN LINKS & IMAGES -->

[author-discord]: https://discordapp.com/users/345772340279508993

[version-badge]: https://img.shields.io/github/v/release/presentkim-pm/targetselector?display_name=tag&style=for-the-badge&label=VERSION

[stars-badge]: https://img.shields.io/github/stars/presentkim-pm/targetselector.svg?style=for-the-badge

[license-badge]: https://img.shields.io/github/license/presentkim-pm/targetselector.svg?style=for-the-badge

[stars-url]: https://github.com/presentkim-pm/targetselector/stargazers

[releases-url]: https://github.com/presentkim-pm/targetselector/releases

[issues-url]: https://github.com/presentkim-pm/targetselector/issues

[license-url]: https://github.com/presentkim-pm/targetselector/blob/main/LICENSE
