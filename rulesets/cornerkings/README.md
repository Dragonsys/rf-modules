# Corner Kings

*Run the best food stand in the city, hire the best cooks, and buy out the famous diner.*

| | |
|---|---|
| Key | `cornerkings` |
| Version | 0.1.0-dev |
| Family | empire |
| Engine | RealmForge `^0.1` |
| Turn model | Daily turns, counted as minutes of the evening |
| License | CC BY-NC-SA 4.0 or later |

## The game

An optional, lighter game. Rival street-food vendors work one city, and each evening is a clock: every action costs
minutes until nightfall. Set up a stand on a street corner, buy style items in order, and hire cooks who earn for you
overnight. Bribe an inspector to close a rival's cook, poach their cooks, steal their cash, tip off the police or
sabotage their stand, and try your luck at the casino. Save enough cash, own the finest style, let your cooks go, and
the owner of the city's famous diner sells it to you: you win the round.

## State

Being forged. The package holds only its identity (`ruleset.json`) and its turn model (`config.php`), so a server
running it shows "being forged" and no game pages. It is built on the `feature/cornerkings` branch and comes to `main` with
its first release, tagged `cornerkings-v<version>`. The design is in RealmForge's
[plan](https://github.com/Dragonsys/realmforge/blob/dev/docs/REALMFORGE_PLAN.md); the numbers come with the build.

## Installing

1. Check that your RealmForge version is one the manifest's `engine` takes (`^0.1`: 0.1.x).
2. Copy this folder to `rulesets/cornerkings/` on your server.
3. Add the release's tested-version entry, listed in its release notes, to `config/rulesets.php`. Until the first
   release there is none: to try the package, turn off **Install or switch to only rulesets whose files match a tested
   version** in the admin panel's Settings, and turn it back on afterwards.
4. Install a new server with it, or switch to it on the admin panel's **Ruleset** page between rounds.

RealmForge's [RULESETS.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/RULESETS.md) describes the package
format and every config section.

## Files

| File | What it holds |
|------|---------------|
| `ruleset.json` | The manifest: key, name, tagline, version, family, engine range, author, license |
| `config.php` | Every game number; for now only the turn model |
| `README.md` | This page |

## License

[Creative Commons BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/) or any later version, like the
rest of this repository: free to share and adapt, not for commercial use. All names and text are new.
