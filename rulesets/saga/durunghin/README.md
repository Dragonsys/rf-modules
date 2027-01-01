# Throne of Durunghin

*Descend a hundred levels of dungeon, make friends and enemies in town, and take the throne.*

| | |
|---|---|
| Key | `durunghin` |
| Version | 0.1.0-dev |
| Family | saga |
| Engine | RealmForge `^0.8 \|\| ^0.9` |
| Time | Daily budgets |
| License | CC BY-NC-SA 4.0 or later |

## The game

A large, optional RPG. Beneath the town lies a dungeon a hundred levels deep. Above it, the town is full of characters
who act on their own: they make friends and enemies, marry and raise children, form teams and fight for control of the
town. At the top of it all is the throne.

## Based on Usurper

Throne of Durunghin is based on **Usurper**, the BBS door game written by Jakob Dangarden in 1993. Like it, Throne of
Durunghin combines a deep dungeon with a living town: characters who act on their own, relations, marriage and
children, teams, town control and the throne.

It is a clean-room remake. Its rules will follow the original's mechanics; every name and line of text is new, and
nothing is copied from the original game or its files. Usurper belongs to its author; this project is not affiliated
with or endorsed by Jakob Dangarden.

## State

Being forged. RealmForge 0.8.0 brought the Saga family, but this package holds no game yet: only its identity
(`ruleset.json`) and a `config.php` with none of the family's game sections. A config becomes a game when it
has a `day`, `budgets`, `stats`, `health`, `levels`, `places`, `characters` and `combat`. Until then a server
that runs the Saga family on RealmForge 0.8 or later can list the package on the admin panel's **Ruleset**
page, but the front page says the realm is being forged and no round can start. In the plan's order it
comes last: it is the largest game, and it may move to a different engine instead. I'll build it on its own
`feature/durunghin` branch, and its first release will be tagged `durunghin-v<version>`. The design is in
RealmForge's [SAGA_PLAN.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/SAGA_PLAN.md), and the numbers
will come with the build.

## Installing

There is nothing to play yet. It needs RealmForge 0.8 or later, which has the Saga family. The steps are the
same as for every ruleset: check that the engine version falls inside the manifest's `engine` range, copy this
folder to `rulesets/durunghin/` on your server, and install a new server with it (or switch a Saga server to it
between rounds). Until the game is built, that shows the "being forged" page.

## Files

| File | What it holds |
|------|---------------|
| `ruleset.json` | The manifest: key, name, tagline, version, family, engine range, author, license |
| `config.php` | Every game number; none yet |
| `README.md` | This page |

## License

[Creative Commons BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/) or any later version, like the
rest of this repository: free to share and adapt, not for commercial use. All names and text are new.
