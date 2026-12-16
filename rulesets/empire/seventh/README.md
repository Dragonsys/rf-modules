# Seventh Day

*Rise as a young god, win followers with miracles, and be the last one still worshipped.*

| | |
|---|---|
| Key | `seventh` |
| Version | 0.1.0-dev |
| Family | empire |
| Engine | RealmForge `^0.2 \|\| ^0.3 \|\| ^0.4 \|\| ^0.5` |
| Turn model | Daily turns |
| License | CC BY-NC-SA 4.0 or later |

## The game

An optional, lighter game. Every player is a young god on a newly made world, and followers are everything: they are
your strength and your score. Spend each day's actions resting to gather energy, working miracles on your enemies to
win their followers over, learning greater miracles as your following grows, making allies and showing respect to
gods stronger than you. A god with almost no followers can be banished, and a god with none can be ended for good.
When only two gods remain, a final battle decides which of them the world worships.

## Based on On The Seventh Day

Seventh Day is based on **On The Seventh Day**, the BBS door game written by Randy Schad and published by ArenaSoft in
1992. Like it, Seventh Day is a game of rival gods competing for followers: energy that rest restores, miracles learned
one after another as a following grows, allies and enemies, respect paid to stronger gods, banishing and ending the
weakest, and a final battle between the last two.

It is a clean-room remake. Its rules will follow the original's mechanics; every name, miracle and line of text is
new, and nothing is copied from the original game or its files. On The Seventh Day belongs to its author; this
project is not affiliated with or endorsed by Randy Schad or ArenaSoft.

## State

Being forged. The package holds only its identity (`ruleset.json`) and its turn model (`config.php`), so a server
running it shows "being forged" and no game pages. It is built on the `feature/seventh` branch and comes to `main` with
its first release, tagged `seventh-v<version>`. It waits on engine features listed in this repository's
[docs/ENGINE_CHANGES.md](../../../docs/ENGINE_CHANGES.md) (items 10, 15, 16, 25, 26 and 28). The design is in RealmForge's
[plan](https://github.com/Dragonsys/realmforge/blob/dev/docs/REALMFORGE_PLAN.md); the numbers come with the build.

## Installing

1. Check that your RealmForge version is one the manifest's `engine` takes
   (`^0.2 || ^0.3 || ^0.4 || ^0.5`: 0.2.x, 0.3.x, 0.4.x or 0.5.x).
2. Copy this folder to `rulesets/seventh/` on your server.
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
