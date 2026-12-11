# The Glass Falcon

*Lead a fantasy county, master its spells and hold the gaze of the Glass Falcon.*

| | |
|---|---|
| Key | `glassfalcon` |
| Version | 0.1.0-dev |
| Family | empire |
| Engine | RealmForge `^0.1` |
| Turn model | Daily turns (30 a day, banked to 90) |
| License | CC BY-NC-SA 4.0 or later |

## The game

Rule a fantasy county of one of six races, each with its own strength and weakness. Set your people to work as
farmers, miners, smiths, builders, scholars, soldiers and spies, raise farms, towers, temples and walls, and cast
spells to help your county or harm a rival's. Keep your people's approval: hunger, losses and heavy taxes cost it, and
a county that loses it stops working or revolts. Each day the county with the highest score holds the Glass Falcon's
gaze for a day: more output and a stronger army, but less approval for every day held. A round lasts six weeks.

## State

Being forged. The package holds only its identity (`ruleset.json`) and its turn model (`config.php`), so a server
running it shows "being forged" and no game pages. It is built on the `feature/glassfalcon` branch and comes to `main` with
its first release, tagged `glassfalcon-v<version>`. The design is in RealmForge's
[plan](https://github.com/Dragonsys/realmforge/blob/dev/docs/REALMFORGE_PLAN.md); the numbers come with the build.

## Installing

1. Check that your RealmForge version is one the manifest's `engine` takes (`^0.1`: 0.1.x).
2. Copy this folder to `rulesets/glassfalcon/` on your server.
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
