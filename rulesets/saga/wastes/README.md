# Crystal Wastes

*Survive the crystal wastes: find food and water, run with a gang, and hold a fortress against the rest.*

| | |
|---|---|
| Key | `wastes` |
| Version | 0.1.0-dev |
| Family | saga |
| Engine | RealmForge `^0.8 \|\| ^0.9` |
| Time | Daily budgets |
| License | CC BY-NC-SA 4.0 or later |

## The game

A survival RPG on a wasteland map. Characters cross a grid of ruined land, keep themselves fed and watered, join
gangs, and build fortresses with vaults, tolls and sensors. Cities offer trade and shelter, and a quest for machine
parts gives a second way to win.

## Based on Operation: Overkill II

Crystal Wastes is based on **Operation: Overkill II**, the BBS door game written by Dustin Nulf in 1990, with ideas
from **Land of Devastation**. Like them, Crystal Wastes is a post-apocalyptic survival game on a map: food and water,
gangs, fortresses, cities and a long quest.

It is a clean-room remake. Its rules will follow the original's mechanics; every name and line of text is new, and
nothing is copied from the original game or its files. Operation: Overkill II and Land of Devastation belong to their
authors; this project is not affiliated with or endorsed by them.

## State

Being forged. RealmForge 0.8.0 brought the Saga family, but this package holds no game yet: only its identity
(`ruleset.json`) and a `config.php` with none of the family's game sections. A config becomes a game
when it has a `day`, `budgets`, `stats`, `health`, `levels`, `places`, `characters` and `combat`. Until
then a server that runs the Saga family on RealmForge 0.8 or later can list the package on the admin
panel's **Ruleset** page, but the front page says the realm is being forged and no round can start. In
the plan's order it comes after Deckrunner, along with Halvenreach and Clanhold. I'll build it on its own
`feature/wastes` branch, and its first release will be tagged `wastes-v<version>`. The design is in RealmForge's
[SAGA_PLAN.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/SAGA_PLAN.md), and the numbers will come
with the build.

## Installing

There is nothing to play yet. It needs RealmForge 0.8 or later, which has the Saga family. The steps are the
same as for every ruleset: check that the engine version falls inside the manifest's `engine` range, copy this
folder to `rulesets/wastes/` on your server, and install a new server with it (or switch a Saga server to it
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
