# Ashen Baronies

*Rebuild a barony from the ashes and take what your neighbours cannot hold.*

| | |
|---|---|
| Key | `baronies` |
| Version | 0.1.0-dev |
| Family | empire |
| Engine | RealmForge `^0.5` |
| Turn model | Daily turns (8 a day, each one a year) |
| License | CC BY-NC-SA 4.0 or later |

## The game

Long after the fall, barons scratch new holdings out of the ash. Buy regions from a shared market and choose what
each becomes: salt coasts, ore ridges, sun flats, farmland, river valleys, foundries, cities or labs. Foundries arm
the barony; labs raise its tech level. Send infantry, jets and tanks to seize a rival's regions, spend gold on spies
to weaken them, and sign treaties to keep the peace or share the roads. Let rations or upkeep run short, and your
people's support, and your army's morale with it, falls. A round lasts four to eight weeks.

### A year in the barony

Each turn is one year, and a baron has 8 a day; a turn not taken that day is lost. The regions produce, the people pay
their tithes, every region and troop is paid for, people and troops eat, the people grow toward the shelter the
regions give, and 5% of the rations spoil. Then you spend the turn: a plain year, or one that turns every foundry to
one kind of troop, which makes three times as many of it.

A new baron starts with 15 regions (2 farmland, 5 sun flats, 5 ore ridges and 3 salt coasts), 100,000,000 people (the
game counts them in tens of thousands), 1,000 rations, 2,000 gold, 100 infantry and a 15% tithe, with protection for
the first 20 years. Regions are the economy and each one pays for itself within a year, so the land you can get is
what holds you back.

### Regions

Every region costs 913 gold a year to hold and shelters 10,000,000 people.

| Region | Gives, each a year |
|--------|--------------------|
| Salt coast | 4,330 gold from visitors, falling to 70%, 40% and 10% as support slips |
| Ore ridge | 3,750 gold; and the foundries make 1% more troops for each 1% of the land in ridges, up to +25% |
| Sun flats | 4,390 gold |
| Farmland | 301 rations |
| River valley | 2,500 gold and 150 rations |
| Foundry | about 5 infantry, 3 jets, 3 turrets and 1 tank, and 250 gold |
| City | shelter for three times the people |
| Lab | a tech point |

Each tech point raises output, tithes, attack and defence by 0.05% and cuts upkeep by 0.025%, up to 1,000 points
(+50% and -25%).

Regions come from the wasteland market, shared by every baron. It opens empty and gains 1,000 regions a day. A region
costs 917 gold plus 33 for each one you already hold, up to 500 a turn, and a protected newcomer can always buy 300.
The game's pages call land regions too: the Regions heading, "1,000 regions for sale".

The tithe is yours to set, up to 50%. Above 15%, each point slows the people's growth by 4% of its rate; from 40%
no one comes at all.

### War

| Troop | Cost | Attack | Defence | Upkeep | Notes |
|-------|------|--------|---------|--------|-------|
| Infantry | 280 | 1 | 1 | 0.4 | cheap, eat the most |
| Jets | 343 | 2 | 0 | 1 | attack only |
| Turrets | 376 | 0 | 2 | 0.5 | defend only |
| Tanks | 2,231 | 4 | 4 | 0.8 | both, cheap to keep |
| Spies | 706 | – | – | 0.5 | for covert work |

Troops sell back for a third of their price. Attacking costs no turns. An **assault** takes a fifth of the target's
regions; a **lightning strike** fights at 110% for half that; a **siege** fights at 85% for a quarter. A battle has
three rounds and each side loses about 15%. You may attack 10 times a day after declaring war; a barony takes at most
3 hits a day, each repeat on the same target takes half as much, and you may only strike barons with at least 30% of
your score.

Covert work costs gold, not turns: **scout** a rival (5,000), **stir unrest** (25,000: their tithes fall 15% and
their growth halves for a day), **buy deserters** (80,000: 5% of their infantry walk off), **sow dread** (80,000: their
troops fight at 85% for a day) or **sabotage the stores** (100,000: 5% of their gold and rations). A mission works
when your spies per acre outmatch theirs; a failed one loses a tenth of the spies sent and may tell the target who
sent them.

A barony with no troops left that can defend it (infantry, turrets or tanks) that loses a battle is **overrun**: every
region goes to the attacker and its jets are lost. A barony with no land left falls and is listed
in ashes below the living in the rankings. A baron may also abdicate; either way, a fresh barony may start the next
day, once a round.

### Rule and diplomacy

Popular support runs from loyal to uneasy, rioting and civil war. A year of hunger or unpaid upkeep pushes it down a
step each; a good year lifts it one. Your troops fight at 100%, 90%, 75% or 50% of their strength down that ladder.

Treaties keep the peace between two barons: a **toll pact** (+2% tithes), **guarded trade** (+2% tithes, and each
sends a tenth of its army to the other's defence), **open roads** (+6% tithes and aid may travel), a **watch pact**
(each is harder to spy on), a **works pact** (+10% tech) and a **shield pact** (aid, and a fifth of each army defends
the other; 3 at most). Up to 5 barons form an alliance. Rations trade on a shared market at 20 gold (it buys back at
7), and barons trade with each other through listings and deals.

The baron with the highest net worth (regions count most, then people and troops) leads the round; the Hall of Fame
also honours the widest barony, the mightiest army and the most people.

### Colours

The game comes in two colour themes, both in a serif font: **Ember** (soot black and ember orange, the default)
and **Charter** (grey parchment and rust). Players pick one on the Preferences page.

### Pictures

The game has its own pictures, generated by Dragonsys from the prompts in
[docs/images/baronies.md](../../../docs/images/baronies.md): a logo, a banner over the front page, and a small
picture beside each kind of region, troop, spy mission, attack and store. They sit beside the names and never replace
them.

### Still to come

These need features the engine does not have yet (RealmForge's changes for them are listed in this repository's
[docs/ENGINE_CHANGES.md](../../../docs/ENGINE_CHANGES.md)):

- foundries whose mix each baron sets, instead of a fixed split and a yearly focus;
- battles that end when a side's losses pass a threshold, as the three attack styles want;
- missiles (nuclear, chemical and biological), waste land and its clean-up, and guerrilla strikes;
- bombers and carriers, raider gangs to fight, and paid support and morale;
- river valleys that change between gold and food, and sun flats that swing with the weather;
- a bank with interest and investments, and a planetary tax that is shared back out.

## Based on Barren Realms Elite

Ashen Baronies is based on **Barren Realms Elite**, the BBS door game written by Mehul Patel in the 1990s as the
successor to his brother Amit Patel's Solar Realms Elite, and owned and sold since 1998 by John Dailey Software. Like
it, Ashen Baronies is a game of barons rebuilding after a nuclear war, with daily turns, regions as the economy, and
war, espionage and diplomacy between players.

It is a clean-room remake. Its rules and their proportions follow the original as I recorded them by playing it;
every name and line of text is new, and nothing is copied from the original game or its files. Barren Realms Elite is a trademark of its owner; this
project is not affiliated with or endorsed by John Dailey Software.

## State

In the build for its first release, `baronies-v0.1.0`, on the `feature/baronies` branch. The game is in `config.php`
and its class, and loads on RealmForge 0.5; it has not yet had a test round, so the numbers may change. The design is in
RealmForge's [plan](https://github.com/Dragonsys/realmforge/blob/dev/docs/REALMFORGE_PLAN.md).

## Installing

1. Check that your RealmForge version is one the manifest's `engine` takes
   (`^0.5`: 0.5.x).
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
| `src/BaronyRuleset.php` | The rules of its own: ore ridges speeding the foundries (`region_bonuses`), the tech level (`tech`), coasts that fade with support (`support_output`), the tax drag on growth (`tax_drag`) and an army-less barony overrun in battle |
| `lang/en.php` | The barony's wording |
| `README.md` | This page |
| `assets/` | The pictures, WebP: `logo.webp`, `banner.webp` and one icon for each region, unit, op, attack and resource |

## License

[Creative Commons BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/) or any later version, like the
rest of this repository: free to share and adapt, not for commercial use. All names and text are new.
