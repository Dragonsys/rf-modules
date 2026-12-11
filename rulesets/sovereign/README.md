# Sovereign Stars

*Settle planets, run a star empire and send fleets across the void.*

| | |
|---|---|
| Key | `sovereign` |
| Version | 0.1.0-dev |
| Family | empire |
| Engine | RealmForge `^0.1` |
| Turn model | Continuous economy, with action turns for attacks |
| License | CC BY-NC-SA 4.0 or later |

## The game

Build a star empire one planet at a time. Each kind of planet does one job: mining, tourism, fuel, food, cities,
schools, supply, research, government. The economy runs on its own every few minutes; action turns, earned by the
hour, pay for attacks, and fleets take time to cross the void, leaving home exposed while they are away. Covert
agents, a food market priced by what you already hold, bonds that hide money from raiders, a bank, a lottery and
pirates round out the stars.

## State

Being forged. The package holds only its identity (`ruleset.json`) and its turn model (`config.php`), so a server
running it shows "being forged" and no game pages. It is built on the `feature/sovereign` branch and comes to `main` with
its first release, tagged `sovereign-v<version>`. The design is in RealmForge's
[plan](https://github.com/Dragonsys/realmforge/blob/dev/docs/REALMFORGE_PLAN.md); the numbers come with the build.

## Installing

1. Check that your RealmForge version is one the manifest's `engine` takes (`^0.1`: 0.1.x).
2. Copy this folder to `rulesets/sovereign/` on your server.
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
