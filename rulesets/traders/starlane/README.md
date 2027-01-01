# Starlane Traders

*Trade between the stars, build up your ship and your fortune, and stay one jump ahead of the law.*

| | |
|---|---|
| Key | `starlane` |
| Version | 0.1.0-dev |
| Family | traders |
| Engine | RealmForge `^0.7 \|\| ^0.8 \|\| ^0.9` |
| Turn model | Chosen with the engine |
| License | CC BY-NC-SA 4.0 or later |

## The game

A space trading and combat game. Captains fly between linked sectors, buy and sell goods at ports, upgrade their
ships, settle and defend planets, and fight other captains and the galaxy's own factions. An alignment from paragon to
pirate decides where a captain is welcome, and rounds end with a winner. Rounds can be set up with game modes, map
layouts and modifiers.

## Based on Trade Wars 2002 and BlackNova Traders Enhanced Edition

Starlane Traders is based, at its root, on **Trade Wars 2002** (TW2002), the BBS door game written by Gary Martin and
later developed with John Pritchett. It comes to it by way of my own **BlackNova Traders Enhanced Edition**
(bnt-enhanced), which grew out of the open-source BlackNova Traders. Like them, Starlane Traders is a game of trading
and fighting across a galaxy of sectors and ports, with ships to upgrade, planets to settle and a law to stay on the
right side of.

It is a clean-room remake. Its rules will follow the originals' mechanics; every name and line of text is new, and
nothing is copied from the original games or their files. Trade Wars 2002 belongs to its owners and BlackNova Traders
to its authors; this project is not affiliated with or endorsed by them.

## State

Being forged. For now the package holds only its identity (`ruleset.json`) and an empty `config.php`. It belongs to
the Traders family, which no RealmForge has yet: version 0.8.0 has the Empire, Orders and Saga families, and Traders
is planned for 0.9.0. Until then no server lists it, since a server accepts only a ruleset whose family it has. I'll
build it on its own `feature/starlane` branch, and its first release will be tagged `starlane-v<version>`. The
design is in RealmForge's [TRADERS_PLAN.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/TRADERS_PLAN.md),
and the numbers will come with the build.

## Installing

Not yet: it needs a RealmForge version with the Traders family, which is planned for 0.9.0. Once there is one,
the steps are the same as for every ruleset: check that the engine version falls inside the manifest's `engine`
range, copy this folder to `rulesets/starlane/` on your server, and install a new server with it.

## Files

| File | What it holds |
|------|---------------|
| `ruleset.json` | The manifest: key, name, tagline, version, family, engine range, author, license |
| `config.php` | Every game number; for now nothing |
| `README.md` | This page |

## License

[Creative Commons BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/) or any later version, like the
rest of this repository: free to share and adapt, not for commercial use. All names and text are new.
