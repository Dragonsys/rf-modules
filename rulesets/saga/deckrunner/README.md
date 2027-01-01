# Deckrunner

*Jack into the grid, crack system after system, and stay ahead of the ICE.*

| | |
|---|---|
| Key | `deckrunner` |
| Version | 0.1.0-dev |
| Family | saga |
| Engine | RealmForge `^0.8 \|\| ^0.9` |
| Time | Daily budgets |
| License | CC BY-NC-SA 4.0 or later |

## The game

A cyberpunk hacking RPG. A runner's stats are intelligence, reflexes, body and luck, and their gear is programs, each
with a strength that wears down with use. The Net is a grid of systems, each one a graph of nodes guarded by ICE, and
every day gives a runner a limited number of moves through it. Viruses, systems that win back their money over time,
and mines in the Net add to the danger.

## Based on NetRunner

Deckrunner is based on **NetRunner**, the BBS door game written by Rob Jacob in 1992. Like it, Deckrunner is a game of
breaking into systems on a grid: programs as gear, node graphs guarded by ICE, viruses, and systems whose money comes
back over time.

It is a clean-room remake. Its rules will follow the original's mechanics; every name and line of text is new, and
nothing is copied from the original game or its files. NetRunner belongs to its author; this project is not affiliated
with or endorsed by Rob Jacob.

## State

Being forged. RealmForge 0.8.0 brought the Saga family, but this package holds no game yet: only its identity
(`ruleset.json`) and a `config.php` with none of the family's game sections. A config becomes a game when
it has a `day`, `budgets`, `stats`, `health`, `levels`, `places`, `characters` and `combat`. Until then
a server that runs the Saga family on RealmForge 0.8 or later can list the package on the admin panel's
**Ruleset** page, but the front page says the realm is being forged and no round can start. In the plan's
order it comes after Wyrmhaven, because it adds maps. I'll build it on its own `feature/deckrunner`
branch, and its first release will be tagged `deckrunner-v<version>`. The design is in RealmForge's
[SAGA_PLAN.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/SAGA_PLAN.md), and the numbers will come
with the build.

## Installing

There is nothing to play yet. It needs RealmForge 0.8 or later, which has the Saga family. The steps are the
same as for every ruleset: check that the engine version falls inside the manifest's `engine` range, copy this
folder to `rulesets/deckrunner/` on your server, and install a new server with it (or switch a Saga server to
it between rounds). Until the game is built, that shows the "being forged" page.

## Files

| File | What it holds |
|------|---------------|
| `ruleset.json` | The manifest: key, name, tagline, version, family, engine range, author, license |
| `config.php` | Every game number; none yet |
| `README.md` | This page |

## License

[Creative Commons BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/) or any later version, like the
rest of this repository: free to share and adapt, not for commercial use. All names and text are new.
