# RealmForge add-ons

Rulesets and modules for [RealmForge](https://github.com/Dragonsys/realmforge), a PHP engine for browser games in the
style of the 1990s BBS door games. It runs families of games: empire games, sealed-order games (Orders) and character
RPGs (Saga), with space trading (Traders) planned. The engine ships with the Hearthvale ruleset (`hearthvale`), the
Orders demo Reedmere (`reedmere`), the Saga demo Brackenmoor (`brackenmoor`) and the example module `chronicle`; the
games and the extra modules live here, each package versioned and released on its own.

Every ruleset of the four families is here. The empire rulesets and the Orders game are built and released: Once A Day
Dynasty as 0.1.1, Seventh Day as 0.1.2 and the other five empire games as 0.2.1. They run on RealmForge 0.7, 0.8 and
0.9, and all but Seventh Day and Dynasty run on 0.6 too. The Saga and Traders rulesets hold only their identity for now:
RealmForge has had the Saga family since 0.8.0 and those games wait to be built on it, while Traders is still to come.
The four modules are released too, each as version 0.2.1.

## Rulesets

### Empire

| Ruleset | Game | Setting | Turn model | State |
|---------|------|---------|------------|-------|
| `baronies` | Ashen Baronies | Post-apocalyptic baronies | Daily turns | Released, 0.2.1 |
| `glassfalcon` | The Glass Falcon | Fantasy counties with races, spells and a daily prize | Daily turns | Released, 0.2.1 |
| `sovereign` | Sovereign Stars | Space empires built on planets | Daily turns | Released, 0.2.1 |
| `shires` | Shires of Arcady | Medieval shires, where every order costs days of the month | Daily turns | Released, 0.2.1 |
| `cornerkings` | Corner Kings | Optional: rival street-food vendors in one city | Daily turns | Released, 0.2.1 |
| `seventh` | Seventh Day | Optional: young gods competing for followers | Daily turns | Released, 0.1.2 |

The five games at 0.2.1 run on RealmForge 0.6 to 0.9. Seventh Day has always needed 0.7, because it uses a few things
the engine added after 0.6.0 (they are listed in [docs/ENGINE_CHANGES.md](docs/ENGINE_CHANGES.md)), so it runs on 0.7 to
0.9. RealmForge 0.9 is not out yet, and the checks run against its `dev` branch.

### Orders (sealed-order games)

| Ruleset | Game | Setting | State |
|---------|------|---------|-------|
| `dynasty` | Once A Day Dynasty | Rival dynasties sending banners across a kingdom's provinces, one sealed turn a day | Released, 0.1.1 |

### Saga (character RPGs)

| Ruleset | Game | Setting | State |
|---------|------|---------|-------|
| `wyrmhaven` | Wyrmhaven | A town-and-forest RPG with a wyrm at the top | Being forged |
| `cafeteria` | Cafeteria Chaos | A school food fight for points | Being forged |
| `deckrunner` | Deckrunner | Hacking through a grid of systems guarded by ICE | Being forged |
| `halvenreach` | Houses of Halvenreach | A town of great houses that give quests | Being forged |
| `wastes` | Crystal Wastes | Survival, gangs and fortresses on a wasteland map | Being forged |
| `clanhold` | Clanhold | Leading a clan of fighters and its village | Being forged |
| `durunghin` | Throne of Durunghin | Optional: a deep dungeon, a living town and a throne | Being forged |

### Traders (space trading)

| Ruleset | Game | Setting | State |
|---------|------|---------|-------|
| `starlane` | Starlane Traders | Trading and fighting across sectors and ports | Being forged |
| `frontier` | Frontier | Exploring uncharted star systems | Being forged |

Every package is named after its own game, never after the game it is based on. A package not built yet holds only
its identity, and a server running it shows "being forged". Each ruleset is built on its own branch
(`feature/<key>`) and released once it is built, as the six empire rulesets and Once A Day Dynasty were. The design of
each game is in RealmForge's plans:
[empire](https://github.com/Dragonsys/realmforge/blob/dev/docs/REALMFORGE_PLAN.md),
[Orders](https://github.com/Dragonsys/realmforge/blob/dev/docs/ORDERS_PLAN.md),
[Saga](https://github.com/Dragonsys/realmforge/blob/dev/docs/SAGA_PLAN.md) and
[Traders](https://github.com/Dragonsys/realmforge/blob/dev/docs/TRADERS_PLAN.md).

## Modules

### All families

| Module | What it does | Engine | State |
|--------|--------------|--------|-------|
| `staff` | A public staff list: each person's name, role and way to reach them (an in-game message or an address the admin chooses), kept by the admin; it links from the footer or the top bar, as the admin chooses | RealmForge 0.6 to 0.9 (module API 2) | Released, 0.2.1 |

### Empire

| Module | What it does | Engine | State |
|--------|--------------|--------|-------|
| `lottery` | A daily pick-five lottery with a jackpot that grows with every ticket; a game turns it on with a `modules.lottery` entry, as `sovereign` does | RealmForge 0.6 to 0.9 (module API 2) | Released, 0.2.1 |
| `casino` | Six games against the house, cash only and with a top bet: blackjack, dice blackjack, craps, roulette, slots and a dice duel; a game turns it on with a `modules.casino` entry, as `cornerkings` does | RealmForge 0.6 to 0.9 (module API 2) | Released, 0.2.1 |
| `moneylender` | Loans against what an empire is worth, with daily interest and collection, and a vault that attacks and thieves cannot reach; a game turns it on with a `modules.moneylender` entry, as `baronies` does | RealmForge 0.6 to 0.9 (module API 2) | Released, 0.2.1 |

The engine column is the range in each module's manifest, and the released 0.2.1 versions take all of it.

## Layout

Packages are grouped by game family (`empire`, `orders`, `saga`, `traders`). A package made for one game sits in that game's
folder inside its family; one that works with every game in the family sits in the family's folder. A module that
works in every game of every family sits in `all`, which is not a family but the place for such modules.

```
rulesets/<family>/<key>/                a ruleset (README.md, manifest ruleset.json, config.php, lang/, views/, src/,
                                        migrations/), for example rulesets/empire/baronies/
modules/<family>/<name>/                a module for every game in the family (README.md, manifest module.json, its
                                        class, views/, migrations/)
modules/<family>/<key>/<name>/          a module for one game
modules/all/<name>/                     a module for every game in every family (manifest `"families": ["*"]`)
themes/<family>/[<key>/]<name>/         a theme, laid out the same way
addons/<family>/[<key>/]<name>/         any other add-on, laid out the same way
tests/<family>/<key>.php                a ruleset's or module's checks; tests/lib/ holds what they share
tests/all/<name>.php                    the checks of a module in modules/all/
```

The family and game folders exist only in this repository. On a server, a package goes straight into the engine's own
folder, as each package's README says: `rulesets/empire/baronies/` here is `rulesets/baronies/` there.

Every package has its own `README.md`: what it is, its state, the engine versions it needs, how to install it, what
its files hold, and its license.

RealmForge's [RULESETS.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/RULESETS.md) and
[MODULES.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/MODULES.md) describe both formats.

[docs/ENGINE_CHANGES.md](docs/ENGINE_CHANGES.md) records the changes the add-ons need in the engine, and which package
waits on each. [docs/RULESET_IDEAS.md](docs/RULESET_IDEAS.md) lists games that could become rulesets or game modes
later, and feature ideas for the RPG and Traders families. [docs/RULED_OUT.md](docs/RULED_OUT.md) lists the games I
ruled out, why, and what kind of framework would suit them. [docs/images/](docs/images/README.md) records which
screens of each original game had pictures, and holds the prompts for generating each ruleset's own pictures and
the modules' pictures.

## Installing

1. Check that the package's manifest takes your engine's version (`engine` in `ruleset.json` or `module.json`, and
   `api` in `module.json`).
2. Copy the package folder into your RealmForge server, without its family or game folder: `rulesets/<key>/` or
   `modules/<name>/`.
3. Rulesets: install a new server with it, or switch to it on the admin panel's **Ruleset** page between rounds.
   Modules: install and switch it on from the **Modules** page.

## Versions and releases

Every package follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html) and is released on its own, tagged
`<key>-v<version>` (`<name>-v<version>` for a module). The six empire rulesets had their first release together, each as
0.1.0 (`baronies-v0.1.0`, `cornerkings-v0.1.0`, `glassfalcon-v0.1.0`, `seventh-v0.1.0`, `shires-v0.1.0` and
`sovereign-v0.1.0`), and the four modules followed the same day, each as 0.1.0 (`staff-v0.1.0`, `casino-v0.1.0`,
`lottery-v0.1.0` and `moneylender-v0.1.0`). The releases for RealmForge 0.7.0 came on 2026-12-29: Once A Day Dynasty's
first (`dynasty-v0.1.0`), Seventh Day's `seventh-v0.1.1`, and 0.2.0 for the other five empire rulesets
(`baronies-v0.2.0`, `cornerkings-v0.2.0`, `glassfalcon-v0.2.0`, `shires-v0.2.0` and `sovereign-v0.2.0`) and the four
modules (`staff-v0.2.0`, `casino-v0.2.0`, `lottery-v0.2.0` and `moneylender-v0.2.0`), which dropped RealmForge 0.6. The
ones for RealmForge 0.8.0 followed on 2027-01-01: `dynasty-v0.1.1`, `seventh-v0.1.2`, and 0.2.1 for the five empire
rulesets and the four modules (`baronies-v0.2.1`, `cornerkings-v0.2.1`, `glassfalcon-v0.2.1`, `shires-v0.2.1`,
`sovereign-v0.2.1`, `staff-v0.2.1`, `casino-v0.2.1`, `lottery-v0.2.1` and `moneylender-v0.2.1`). They change no game:
the nine at 0.2.1 take RealmForge 0.6 again, and all eleven add 0.9. A release of a package that takes 0.6
also carries its tested-version entry for that engine, since RealmForge 0.6 loads only what its list names; 0.7 and
later keep no such list. The Saga and Traders rulesets are still at `0.1.0-dev` and have no release yet.
[CHANGELOG.md](CHANGELOG.md) lists every release. A package's manifest names the engine versions it works with, so a
breaking engine change shows up as a refused add-on, not a broken game.

## Checks

GitHub Actions ([check.yml](.github/workflows/check.yml)) checks every push to `main` and `dev` and every pull
request:

- PHP syntax on PHP 8.4, 8.5 and 8.6, and JSON syntax;
- each package's checks, `tests/<family>/<key>.php`, on PHP 8.4 and 8.6, against RealmForge's `dev` branch. Run one
  yourself with `php tests/<family>/<key>.php <path to realmforge>`. The folder `tests/all/` holds the checks of the
  modules for every family. A check of a module that keeps data (`tests/empire/lottery.php`,
  `tests/empire/moneylender.php`, `tests/empire/casino.php`, `tests/all/staff.php`), and the check of the Orders game
  (`tests/orders/dynasty.php`), also runs it in a game on a throw-away database: CI starts a MariaDB service for it,
  and a run of your own needs `RF_TEST_DB_HOST`, `RF_TEST_DB_PORT`, `RF_TEST_DB_USER` and `RF_TEST_DB_PASS` (an account
  that may create databases named `rf_test_*`); without them that part is skipped;
- a [SonarQube Cloud](https://sonarcloud.io/project/overview?id=Dragonsys_rf-modules) scan, whose quality gate a pull
  request must pass.

## Contributing

[CONTRIBUTING.md](CONTRIBUTING.md) lists what a ruleset, a module or any other add-on must meet before I accept it.

## License

Everything here is licensed under [Creative Commons BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/)
or any later version, like RealmForge itself: free to share and adapt, not for commercial use. See [LICENSE](LICENSE).
The games are clean-room remakes of 1990s BBS door games: only their concepts are used, and all names, text and art
are new.
