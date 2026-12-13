# RealmForge add-ons

Rulesets and modules for [RealmForge](https://github.com/Dragonsys/realmforge), a PHP engine for browser games in the
style of the 1990s BBS door games. It runs families of games: empire games now, with character RPGs (Saga) and space
trading (Traders) planned. The engine ships with the `demo` ruleset and the example module `chronicle`; the games and
the extra modules live here, each package versioned and released on its own.

The rulesets below are all empire games. Saga and Traders rulesets will join them when the engine supports those
families.

## Rulesets

| Ruleset | Game | Setting | Turn model |
|---------|------|---------|------------|
| `baronies` | Ashen Baronies | Post-apocalyptic baronies | Daily turns |
| `glassfalcon` | The Glass Falcon | Fantasy counties with races, spells and a daily prize | Daily turns |
| `sovereign` | Sovereign Stars | Space empires built on planets | Daily turns |
| `shires` | Shires of Arcady | Medieval shires, where every order costs days of the month | Daily turns |
| `cornerkings` | Corner Kings | Optional: rival street-food vendors in one city | Daily turns |

Every package is named after its own game, never after the game it is based on. Each ruleset is being built on its
own branch (`feature/<key>`) and comes to `main` with its first release. A package not built yet holds only its
identity, and a server running it shows "being forged". The design of each game is in RealmForge's
[plan](https://github.com/Dragonsys/realmforge/blob/dev/docs/REALMFORGE_PLAN.md).

## Layout

Packages are grouped by game family (`empire`, `saga`, `traders`). A package made for one game sits in that game's
folder inside its family; one that works with every game in the family sits in the family's folder.

```
rulesets/<family>/<key>/                a ruleset (README.md, manifest ruleset.json, config.php, lang/, views/, src/,
                                        migrations/), for example rulesets/empire/baronies/
modules/<family>/<name>/                a module for every game in the family (README.md, manifest module.json, its
                                        class, views/, migrations/)
modules/<family>/<key>/<name>/          a module for one game
themes/<family>/[<key>/]<name>/         a theme, laid out the same way
addons/<family>/[<key>/]<name>/         any other add-on, laid out the same way
tests/<family>/<key>.php                a ruleset's checks; tests/lib/ holds what they share
```

The family and game folders exist only in this repository. On a server, a package goes straight into the engine's own
folder, as each package's README says: `rulesets/empire/baronies/` here is `rulesets/baronies/` there.

Every package has its own `README.md`: what it is, its state, the engine versions it needs, how to install it, what
its files hold, and its license. The tested-version entry hashes every file, the README too, so a README change comes
with a new version like any other change.

RealmForge's [RULESETS.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/RULESETS.md) and
[MODULES.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/MODULES.md) describe both formats.

[docs/ENGINE_CHANGES.md](docs/ENGINE_CHANGES.md) records the changes the add-ons need in the engine, and which package
waits on each. [docs/RULESET_IDEAS.md](docs/RULESET_IDEAS.md) lists games that could become rulesets or game modes
later, and feature ideas for the RPG and Traders families.

## Installing

1. Check that the package's manifest takes your engine's version (`engine` in `ruleset.json`, `api` in
   `module.json`).
2. Copy the package folder into your RealmForge server, without its family or game folder: `rulesets/<key>/` or
   `modules/<name>/`.
3. Add the release's tested-version entry to `config/rulesets.php` or `config/modules.php`. Each release lists it.
4. Rulesets: install a new server with it, or switch to it on the admin panel's **Ruleset** page between rounds.
   Modules: install and switch it on from the **Modules** page.

## Versions and releases

Every package follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html) and is released on its own, tagged
`<key>-v<version>` (for example `baronies-v1.0.0`). Its manifest names the engine versions it works with, so a
breaking engine change shows up as a refused add-on, not a broken game.

## Checks

GitHub Actions ([check.yml](.github/workflows/check.yml)) checks every push to `main` and `dev` and every pull
request:

- PHP syntax on every supported PHP version, and JSON syntax;
- each package's checks, `tests/<family>/<key>.php`, against RealmForge's `dev` branch. Run one yourself with
  `php tests/<family>/<key>.php <path to realmforge>`;
- a [SonarQube Cloud](https://sonarcloud.io/project/overview?id=Dragonsys_rf-modules) scan, whose quality gate a pull
  request must pass.

## License

Everything here is licensed under [Creative Commons BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/)
or any later version, like RealmForge itself: free to share and adapt, not for commercial use. See [LICENSE](LICENSE).
The games are clean-room remakes of 1990s BBS door games: only their concepts are used, and all names, text and art
are new.
