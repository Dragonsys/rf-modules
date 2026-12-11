# Ashen Baronies

*Rebuild a barony from the ashes and take what your neighbours cannot hold.*

| | |
|---|---|
| Key | `baronies` |
| Version | 0.1.0-dev |
| Family | empire |
| Engine | RealmForge `^0.1` |
| Turn model | Daily turns (40 a day, banked to 100) |
| License | CC BY-NC-SA 4.0 or later |

## The game

Long after the fall, barons scratch new holdings out of the ash. Buy land from a shared market and turn it into
farmland, mines, towns, barracks, labs and fortified zones. Raise infantry, armour, aircraft and missiles, each strong
against one kind and weak against another, and send them to seize a rival's land or raid their stores. Guerrilla
strikes let a small barony hurt a large one. Scouts and saboteurs work in the dark. Let food, pay or upkeep slip, and
your people's support and your army's morale fall with them. A round lasts four to eight weeks.

## State

Being forged. The package holds only its identity (`ruleset.json`) and its turn model (`config.php`), so a server
running it shows "being forged" and no game pages. It is built on the `feature/baronies` branch and comes to `main` with
its first release, tagged `baronies-v<version>`. The design is in RealmForge's
[plan](https://github.com/Dragonsys/realmforge/blob/dev/docs/REALMFORGE_PLAN.md); the numbers come with the build.

## Installing

1. Check that your RealmForge version is one the manifest's `engine` takes (`^0.1`: 0.1.x).
2. Copy this folder to `rulesets/baronies/` on your server.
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
