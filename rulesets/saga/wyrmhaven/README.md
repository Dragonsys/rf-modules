# Wyrmhaven

*Fight through the forest a day at a time, rise level by level, and slay the wyrm to begin again stronger.*

| | |
|---|---|
| Key | `wyrmhaven` |
| Version | 0.1.0-dev |
| Family | saga |
| Engine | RealmForge `^0.3 \|\| ^0.4 \|\| ^0.5` |
| Turn model | Daily turns |
| License | CC BY-NC-SA 4.0 or later |

## The game

A classic town-and-forest RPG. Each day brings a budget of forest fights; the village has shops, a healer, a bank and
an inn; masters must be beaten to rise a level, and at the top waits the wyrm, whose death sends a hero back to the
first level with a title and lasting perks. Death leads to the land of shades, players duel each other while they
sleep, and clans hold their own halls. Like its original, it is built to be extended with modules.

## Based on Legend of the Green Dragon

Wyrmhaven is based on **Legend of the Green Dragon**, the web game written by Eric Stevens and JT Traub, as extended
in my own LotGD Resurrection Enhanced. Like it, Wyrmhaven is a daily forest-and-village RPG: fights from a daily
budget, masters to level up, a dragon-like foe that resets the hero for lasting rewards, death and resurrection, PvP
and clans, and a module system.

It is a clean-room remake. Its rules will follow the original's mechanics; every name and line of text is new, and
nothing is copied from the original game or its files. Legend of the Green Dragon belongs to its authors; this project
is not affiliated with or endorsed by them.

## State

Being forged. The package holds only its identity (`ruleset.json`) and an empty `config.php`. It belongs to the Saga
family, which RealmForge doesn't have yet, so no server lists it until the engine has that family. It will be built on
its own `feature/wyrmhaven` branch and comes to `main` with its first release, tagged `wyrmhaven-v<version>`. The
design is in RealmForge's [SAGA_PLAN.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/SAGA_PLAN.md); the
numbers come with the build.

## Installing

Not yet: it needs a RealmForge version with the Saga family. Once there is one, the steps are those of every ruleset:
check that the engine version is one the manifest's `engine` takes, copy this folder to `rulesets/wyrmhaven/` on your
server, add the release's tested-version entry to `config/rulesets.php`, and install a new server with it.

## Files

| File | What it holds |
|------|---------------|
| `ruleset.json` | The manifest: key, name, tagline, version, family, engine range, author, license |
| `config.php` | Every game number; for now only the turn model |
| `README.md` | This page |

## License

[Creative Commons BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/) or any later version, like the
rest of this repository: free to share and adapt, not for commercial use. All names and text are new.
