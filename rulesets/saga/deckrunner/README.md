# Deckrunner

*Jack into the grid, crack system after system, and stay ahead of the ICE.*

| | |
|---|---|
| Key | `deckrunner` |
| Version | 0.1.0-dev |
| Family | saga |
| Engine | RealmForge `^0.6 \|\| ^0.7` |
| Turn model | Daily turns |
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

Being forged. For now the package holds only its identity (`ruleset.json`) and a `config.php` that sets just the turn
model. It belongs to the Saga family, which RealmForge doesn't have yet, so no server lists it until the engine gains
that family. I'll build it on its own `feature/deckrunner` branch, and it reaches `main` with its first release,
tagged `deckrunner-v<version>`. The design is in RealmForge's
[SAGA_PLAN.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/SAGA_PLAN.md), and the numbers will come with the
build.

## Installing

Not yet: it needs a RealmForge version with the Saga family. Once there is one, the steps are the same as for every
ruleset: check that the engine version falls inside the manifest's `engine` range, copy this folder to
`rulesets/deckrunner/` on your server, add the release's tested-version entry to `config/rulesets.php`, and install a
new server with it.

## Files

| File | What it holds |
|------|---------------|
| `ruleset.json` | The manifest: key, name, tagline, version, family, engine range, author, license |
| `config.php` | Every game number; for now only the turn model |
| `README.md` | This page |

## License

[Creative Commons BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/) or any later version, like the
rest of this repository: free to share and adapt, not for commercial use. All names and text are new.
