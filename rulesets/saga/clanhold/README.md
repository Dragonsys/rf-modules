# Clanhold

*Lead a clan of fighters, build up its village, and win the wars between the clans.*

| | |
|---|---|
| Key | `clanhold` |
| Version | 0.1.0-dev |
| Family | saga |
| Engine | RealmForge `^0.6 \|\| ^0.7` |
| Turn model | Daily turns |
| License | CC BY-NC-SA 4.0 or later |

## The game

A clan-leading RPG. Each player leads not one hero but a clan of several fighters who fight as a party. The clan's
village has buildings and an economy to grow, and clans go to war with one another.

## Based on The Clans

Clanhold is based on **The Clans**, the BBS door game written by Allen Ussher. Like it, Clanhold is a game of leading
a clan: a party of fighters, a village to build and run, and wars between clans.

It is a clean-room remake. Its rules will follow the original's mechanics; every name and line of text is new, and
nothing is copied from the original game or its files. The Clans belongs to its author; this project is not affiliated
with or endorsed by Allen Ussher.

## State

Being forged. For now the package holds only its identity (`ruleset.json`) and a `config.php` that sets just the turn
model. It belongs to the Saga family, which RealmForge doesn't have yet, so no server lists it until the engine gains
that family. I'll build it on its own `feature/clanhold` branch, and it reaches `main` with its first release, tagged
`clanhold-v<version>`. The design is in RealmForge's
[SAGA_PLAN.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/SAGA_PLAN.md), and the numbers will come with the
build.

## Installing

Not yet: it needs a RealmForge version with the Saga family. Once there is one, the steps are the same as for every
ruleset: check that the engine version falls inside the manifest's `engine` range, copy this folder to
`rulesets/clanhold/` on your server, add the release's tested-version entry to `config/rulesets.php`, and install a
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
