# Cafeteria Chaos

*Hurl the lunch line at your classmates and top the cafeteria by the last bell.*

| | |
|---|---|
| Key | `cafeteria` |
| Version | 0.1.0-dev |
| Family | saga |
| Engine | RealmForge `^0.6 \|\| ^0.7` |
| Turn model | Daily turns |
| License | CC BY-NC-SA 4.0 or later |

## The game

A light, fast food-fight game. Every player is a student with a score instead of experience. You search for lunch
money, buy food to throw and gear to shield yourself, and hit your classmates for points. Each food has its own
damage, cost and chance to hit. A lottery, a loan shark and spies round out the school.

## Based on Food Fight

Cafeteria Chaos is based on **Food Fight**, the BBS door game written by Michael Wilson in 1995. Like it, Cafeteria
Chaos is a game of throwing food for points: money searches, foods with damage, cost and hit chance, protective gear,
a lottery, loans and spies.

It is a clean-room remake. Its rules will follow the original's mechanics; every name and line of text is new, and
nothing is copied from the original game or its files. Food Fight belongs to its author; this project is not
affiliated with or endorsed by Michael Wilson.

## State

Being forged. For now the package holds only its identity (`ruleset.json`) and a `config.php` that sets just the turn
model. It belongs to the Saga family, which RealmForge doesn't have yet, so no server lists it until the engine gains
that family. I'll build it on its own `feature/cafeteria` branch, and it reaches `main` with its first release, tagged
`cafeteria-v<version>`. The design is in RealmForge's
[SAGA_PLAN.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/SAGA_PLAN.md), and the numbers will come with the
build.

## Installing

Not yet: it needs a RealmForge version with the Saga family. Once there is one, the steps are the same as for every
ruleset: check that the engine version falls inside the manifest's `engine` range, copy this folder to
`rulesets/cafeteria/` on your server, add the release's tested-version entry to `config/rulesets.php`, and install a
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
