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
farmland, mines, settlements, barracks, labs and fortified zones. Raise infantry, armour, aircraft and missiles, each
strong against one kind and weak against another, and send them to seize a rival's land or raid their stores. Spies
work in the dark. Let rations or pay run short, and your people's support, and your army's morale with it, falls. A
round lasts four to eight weeks.

### A day in the barony

Each turn is one day. The barony's regions produce, the settlements pay their tithes, upkeep is paid, people and
troops eat, the population grows toward the shelter the regions give, and 1% of the rations spoil. Then you spend
the turn: a plain day, or one of these.

| Action | Effect that day |
|--------|-----------------|
| Work the fields | +50% rations |
| Levy the settlements | +50% tithes |
| Drill recruits | three times the infantry from the barracks |
| Reclaim the ash | 2 acres of new farmland |

A new baron starts with 100 acres, 1,200 people, 5,000 gold, 2,000 rations, 100 infantry and 10 spies, 40 turns, and
protection for the first 20 turns.

### Regions

| Region | Gives, per acre |
|--------|-----------------|
| Farmland | 8 rations a day; shelter for 5 |
| Mines | 10 gold a day; shelter for 5 |
| Settlements | shelter for 40, who pay tithes |
| Barracks | an infantry every 10 days; shelter for 5 |
| Labs | +1% to every region's output for each 1% of the land they cover, up to +20%; 2 gold upkeep |
| Fortified zones | +2% defence for each 1% of the land they cover, up to +50%; 1 gold upkeep |

Land is bought from the wasteland market, shared by every baron: an acre costs 250 gold plus 2 for each acre you
already hold, 20 acres a turn at most. The market refills through the day, and a protected newcomer can always buy 30
acres.

### War

| Troop | Cost | Attack | Defence | Strong against |
|-------|------|--------|---------|----------------|
| Infantry | 60 | 2 | 3 | missiles |
| Armour | 300 | 8 | 6 | infantry |
| Aircraft | 500 | 12 | 5 | armour |
| Missiles | 250 | 10 | 1 | aircraft |

A troop fights at one and a half times its strength against the kind it is strong against. An **assault** sends any
troops and takes 8% of the target's land; a **raid** sends infantry and armour and carries off 10% of the target's
stores. A battle has three rounds. You may attack 10 times a day; a barony takes at most 3 hits a day, each repeat on
the same target takes half as much, and you may only strike barons with at least 30% of your score.

Spies **scout** a rival, **sow dread** (their troops fight at 85% attack and 90% defence for eight hours), **poison
the rations** (15% of their stores) or **rob the vaults** (5% of their gold). A mission works when your spies per acre
outmatch theirs; a failed one loses a tenth of the spies sent and may tell the target who sent them.

### Rule and diplomacy

Popular support runs from loyal to uneasy, restive and rebellious. A day of hunger or unpaid upkeep pushes it down a
step each; a good day lifts it one. Your troops fight at 100%, 90%, 75% or 50% of their strength down that ladder.

A **truce** forbids attacks and spying between two barons for at least two days; a **trade route** does the same,
adds 5% to both barons' tithes and lets aid travel. Up to 5 barons form an alliance. Rations trade on a shared
market, and barons trade with each other through listings and deals.

The baron with the highest score (land counts most, then people and troops) leads the round; the Hall of Fame also
honours the widest barony, the mightiest army and the most people.

### Still to come

Guerrilla strikes, whose damage grows with the target's army so a small barony can hurt a large one, and nuclear
strikes, which wreck land and people and bring sanctions on the attacker, wait for an engine hook that lets a ruleset
change how a battle is resolved.

## Based on Barren Realms Elite

Ashen Baronies is based on **Barren Realms Elite**, the BBS door game written by Mehul Patel in the 1990s as the
successor to his brother Amit Patel's Solar Realms Elite, and owned and sold since 1998 by John Dailey Software. Like
it, Ashen Baronies is a game of barons rebuilding after a nuclear war, with daily turns, regions as the economy, and
war, espionage and diplomacy between players.

It is a clean-room remake: only the original's concepts are used. Every name, line of text and number here is new,
and nothing is copied from the original game or its files. Barren Realms Elite is a trademark of its owner; this
project is not affiliated with or endorsed by John Dailey Software.

## State

In the build for its first release, `baronies-v0.1.0`, on the `feature/baronies` branch. The whole game is in
`config.php` and loads on RealmForge 0.1; it has not yet had a test round, so the numbers may change. The design is in
RealmForge's [plan](https://github.com/Dragonsys/realmforge/blob/dev/docs/REALMFORGE_PLAN.md).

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
| `ruleset.json` | The manifest: key, name, tagline, version, family, engine range, author, license, and its class |
| `config.php` | Every game number |
| `src/BaronyRuleset.php` | The one rule of its own: labs and fortified zones give bonuses that grow with their share of the land (`region_bonuses` in the config) |
| `lang/en.php` | The barony's wording |
| `README.md` | This page |

## License

[Creative Commons BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/) or any later version, like the
rest of this repository: free to share and adapt, not for commercial use. All names and text are new.
