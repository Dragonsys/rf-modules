# Corner Kings

*Run the best food stand in the city, hire the best cooks, and buy out the famous diner.*

| | |
|---|---|
| Key | `cornerkings` |
| Version | 0.1.0-dev |
| Family | empire |
| Engine | RealmForge `^0.2 \|\| ^0.3 \|\| ^0.4 \|\| ^0.5` |
| Turn model | Daily turns, counted as minutes of the evening |
| License | CC BY-NC-SA 4.0 or later |

## The game

An optional, lighter game. Rival street-food vendors work one city, and each evening is a clock: every action costs
minutes until nightfall. Set up a stand on a street corner, buy style items in order, and hire cooks who earn for you
overnight. Bribe an inspector to close a rival's cook, poach their cooks, steal their cash, tip off the police or
sabotage their stand, and try your luck at the casino. Save enough cash, own the finest style, let your cooks go, and
the owner of the city's famous diner sells it to you: you win the round.

## Based on PimpWars

Corner Kings is based on **PimpWars**, the BBS door game written by Paul J. Martino and published by Ahpah Software in
1990 (PimpWars II followed in 1994, and James Coyle of Mystic BBS kept later versions going). Like it, Corner Kings is
a small daily business war played against an evening clock: a place on a street corner, ten style items that decide
who will work for you, workers who earn overnight, dirty tricks against rivals, a casino, and buying a famous
restaurant to win. Corner Kings moves it to rival street-food vendors.

It is a clean-room remake. Its rules will follow the original's mechanics; every name and line of text is new, and
nothing is copied from the original game or its files. PimpWars belongs to its authors; this project is not affiliated
with or endorsed by Paul J. Martino, Ahpah Software or James Coyle.

## State

Being forged. The package holds only its identity (`ruleset.json`) and its turn model (`config.php`), so a server
running it shows "being forged" and no game pages. It is built on the `feature/cornerkings` branch and comes to `main` with
its first release, tagged `cornerkings-v<version>`. The design is in RealmForge's
[plan](https://github.com/Dragonsys/realmforge/blob/dev/docs/REALMFORGE_PLAN.md); the numbers come with the build.

## Installing

1. Check that your RealmForge version is one the manifest's `engine` takes
   (`^0.2 || ^0.3 || ^0.4 || ^0.5`: 0.2.x, 0.3.x, 0.4.x or 0.5.x).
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
