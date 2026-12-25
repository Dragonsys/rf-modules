# Once A Day Dynasty

*Write your orders, seal them, and see who holds the holdfasts when the day is settled.*

| | |
|---|---|
| Key | `dynasty` |
| Version | 0.1.0-dev |
| Family | orders |
| Engine | RealmForge `^0.7` |
| Turn model | One turn a day, every order settled at 20:00 UTC |
| License | CC BY-NC-SA 4.0 or later |

## The game

Five dynasties fight over the provinces of a kingdom whose crown has gone missing. Once a day each dynasty writes a
sealed order for every banner it has: hold, move one step, or support a neighbour. Nobody sees anyone else's orders,
and at 20:00 UTC all of them are settled together, so logging in first gains nothing and logging in last loses nothing.

The provinces that matter are the holdfasts. Whoever stands on a holdfast at the end of a turn claims it, and the claim
holds until a rival's banner stands there. Holdfasts pay for banners: every few turns a dynasty with more holdfasts than
banners raises new ones at home, and a dynasty that has lost ground sends banners home. The first dynasty to hold most
of the holdfasts takes the crown.

## Based on Diplomacy

Once A Day Dynasty takes its central idea from **Diplomacy**, the board game Allan B. Calhamer designed in the 1950s,
now owned by Hasbro and published under its Avalon Hill name. The idea is that every player writes orders in secret
and all of them are carried out at the same moment, so strength and deals decide a clash, not speed.

It is a clean-room design, not a remake. Its map, its rules beyond holding, moving and supporting, and every name,
line and number are new, and nothing is copied from the board game or its rulebook. Diplomacy belongs to its owners;
this project is not affiliated with or endorsed by them.

## State

Being forged. For now the package holds only its identity (`ruleset.json`) and an empty `config.php`, so a server
running it shows "being forged". It belongs to the Orders family, which arrives in RealmForge 0.7. The family's
contract is on the engine's `dev` branch, but joining, sealed orders, settling a turn and the turn reports are still
being built there. I'll build the game on its own `feature/dynasty` branch, and its first release
will be tagged `dynasty-v<version>`. The family's design is in RealmForge's
[ORDERS_PLAN.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/ORDERS_PLAN.md), and the game's first design is
in [issue #182](https://github.com/Dragonsys/rf-modules/issues/182).

## Installing

Not yet: it needs RealmForge 0.7, which isn't out. Once it is, the steps are the same as for every ruleset: check
that the engine version falls inside the manifest's `engine` range, copy this folder to `rulesets/dynasty/` on your
server, add the release's tested-version entry to `config/rulesets.php`, and install a new server with it.

## Files

| File | What it holds |
|------|---------------|
| `ruleset.json` | The manifest: key, name, tagline, version, family, engine range, author, license |
| `config.php` | Every game number; for now none |
| `README.md` | This page |

## License

[Creative Commons BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/) or any later version, like the
rest of this repository: free to share and adapt, not for commercial use. All names and text are new.
