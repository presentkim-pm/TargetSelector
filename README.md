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
    Implements the command target selectors (`@p`, `@r`, `@a`) for Minecraft Bedrock (axolotl-pm/PocketMine-MP).

[Contact to me][author-discord] · [Report a bug][issues-url] · [Request a feature][issues-url]

  </p>
</div>


<!-- ABOUT THE PROJECT -->

### Overview

- **What it does**
  - Replaces the target selectors of a command line with player names before the server parses the command, e.g.
    `give @a apple` runs `give Steve apple` and `give Alex apple`.
  - See [Commands#Target_selectors](https://minecraft.wiki/w/Target_selectors) for the meaning of the selectors.
- **Features**
  - [x] `@p` (nearest player; the command sender itself when it is not in a world)
  - [x] `@r` (random player)
  - [x] `@a` (all players)
  - [ ] `@e` (all entities)
  - [ ] `@s` (the entity executing the command)
  - [ ] Target selector arguments
  - [x] Permissions per selector, configurable in `config.yml`
  - [x] Other plugins can add selectors by extending `Variable` and calling `TargetSelector::registerVariable()`.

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

### Permissions & Configuration

| Permission                | Selector | Default (`config.yml`) |
|---------------------------|----------|------------------------|
| `targetselector.player`   | `@p`     | `true`                 |
| `targetselector.random`   | `@r`     | `true`                 |
| `targetselector.all`      | `@a`     | `op`                   |

The config file is created in the plugin's data folder when the plugin is enabled (in the language of the server, English or Korean).
`permission.player`, `permission.random` and `permission.all` take `true`, `false`, `op` or `notop`.
A sender without the permission gets the selector replaced by `PERMISSION_DENIED`.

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
