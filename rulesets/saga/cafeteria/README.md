# Cafeteria Chaos

*Hurl the lunch line at your classmates and top the cafeteria by the last bell.*

| | |
|---|---|
| Key | `cafeteria` |
| Version | 0.1.0-dev |
| Family | saga |
| Engine | RealmForge `^0.8 \|\| ^0.9` |
| Time | Daily budgets |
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

Being forged. RealmForge 0.8.0 brought the Saga family, but this package holds no game yet: only its identity
(`ruleset.json`) and a `config.php` with none of the family's game sections. A config becomes a game when
it has a `day`, `budgets`, `stats`, `health`, `levels`, `places`, `characters` and `combat`. Until then
a server that runs the Saga family on RealmForge 0.8 or later can list the package on the admin panel's
**Ruleset** page, but the front page says the realm is being forged and no round can start. It is first in
the plan's order, as the smallest game, so that it proves the engine end to end. I'll build it on its own
`feature/cafeteria` branch, and its first release will be tagged `cafeteria-v<version>`. The design is in
RealmForge's [SAGA_PLAN.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/SAGA_PLAN.md), and the numbers
will come with the build.

## Installing

There is nothing to play yet. It needs RealmForge 0.8 or later, which has the Saga family. The steps are the
same as for every ruleset: check that the engine version falls inside the manifest's `engine` range, copy this
folder to `rulesets/cafeteria/` on your server, and install a new server with it (or switch a Saga server to it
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
