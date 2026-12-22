# The Glass Falcon

*Lead a fantasy county, master its spells and hold the gaze of the Glass Falcon.*

| | |
|---|---|
| Key | `glassfalcon` |
| Version | 0.1.0-dev |
| Family | empire |
| Engine | RealmForge `^0.6 \|\| ^0.7` |
| Turn model | Daily turns (8 a day, each one a month) |
| License | CC BY-NC-SA 4.0 or later |

## The game

Rule a fantasy county as one of twenty peoples, each with its own gifts, failings and troops. Put your people to work
in seven trades, raise improvements from a tree of nearly sixty, train an army with the arms your armourers forge,
and let your mages cast spells to help your county or harm a rival's. Keep your people happy, because their approval
decides how many will live with you and how hard they work. Each day, the county with the highest score holds the
Glass Falcon's gaze.

### A month in the county

Each turn is a month, and a real day is a year of eight months. A county gets 8 turns a day, and the ones you don't
use are lost. In a month the trades and improvements produce, every worker draws a wage, and the land, improvements
and troops are paid for. People and troops eat, the people grow toward the room the land gives, and some food, arms
and runes spoil in store. Then your people's approval moves, and every worker grows a little more skilled.

A new county starts with 100 acres, 100 people, 15,000 silver, 2,000 bushels of grain, 200 hewn stone, 400 arms, 25
runes and 100 levies, with protection for its first 20 months.

### Work

There is no tax: silver comes from the trades, and every worker is paid 15 silver a month. Everyone works. A new
county's people are split between the trades, and a month spent hiring moves a tenth of them into one trade.

| Trade | Makes, each a month at full skill |
|-------|-----------------------------------|
| Farmers | 1 bushel of grain |
| Armourers | 1 arm |
| Masons | 1 hewn stone |
| Alchemists | 100 silver |
| Merchants | 60 silver |
| Scholars | 1 lore |
| Rune-carvers | 1 rune |

Skill runs from 5.0 to 10.0, and a worker makes skill ÷ 10 of a full share. The first people start at 7.0; a new hire
starts at 5.0 (7.0 with an academy), and skill rises a quarter point a month. Each point of lore per acre cuts every
upkeep by 1%, up to 25%.

People and troops eat 0.075 bushels a month each. While there is room, the people grow 10% a month. Each acre holds 20
people at 50% approval; at 0% it holds half that, at 100% half again as many. Acres cost 545 silver from a market
shared by every county, which opens with 20,000 and gains 2,000 a day, and 2 silver a month each to keep.

### Approval

Approval starts at 50% and drifts 2 points a month toward 70%. A hungry month costs 10 points and an unpaid one 5.
Below 40%, people work less, down to half at 0%. Your people are content from 60%, uneasy from 45%, restless from 30%,
and in revolt below that; your troops fight at 100%, 95%, 85% or 70% of their strength down that ladder.

### Peoples

| People | Strengths | Weaknesses |
|--------|-----------|------------|
| Humans | none | none |
| Reavers | armourers 120%, masons 110%, +1 attack a year | rune-carvers and mages 85%, a book and 2 spells fewer |
| Aerie-folk | armourers and masons 110%, +1 attack, a sky hold of their own | rune-carvers 85%, farmers 90%, 2 spells fewer |
| Centaurs | masons 125%, farmers and armourers 110%, wages 80%, +1 turn | rune-carvers and scholars 85%, mages 90% |
| Dwarves | farmers 110%, improvements cost no stone | mages 80%, rune-carvers 85%, wages 110%, a spell fewer |
| Elves | rune-carvers and mages 110%, +1 book, +2 spells | armourers, scholars and farmers 90%, wages 110%, an attack fewer |
| The Fey | rune-carvers 130%, +2 books, +4 spells, start with a glade and wellspring | armourers 80%, farmers 85%, wages 110%, an attack fewer |
| Shades | mages 150%, rune-carvers 120%, +1 book, +2 spells, a hall of whispers | armourers, masons, scholars 90%, an attack fewer, no life spells |
| Ghouls | no wages, mages 115%, rune-carvers 110%, +2 spells | scholars 75%, armourers and farmers 80%, masons 85%, a turn fewer, no nature spells |
| Goblins | alchemists 115%, scholars and farmers 110%, +1 turn | rune-carvers and mages 85%, masons 90%, 2 spells fewer |
| Halflings | farmers 120%, armourers, alchemists, scholars 110% | mages 90%, a spell fewer |
| Merfolk | armourers and alchemists 120%, masons and scholars 110%, a tide palace | rune-carvers and farmers 90%, an attack fewer, no death spells |
| Minotaurs | armourers 120%, +1 attack, the Maze | alchemists, masons, scholars 90%, 3 spells fewer |
| Ogres | masons 115%, armourers 110%, +1 attack | rune-carvers 75%, scholars 90%, 2 spells fewer |
| Orcs | farmers 110%, +1 attack | rune-carvers, alchemists and mages 90% |
| Mannikins | armourers, rune-carvers and farmers 120% | 2 attacks fewer, no death spells |
| Sprites | mages 130%, scholars 120%, +1 book, +3 spells | armourers and masons 85%, alchemists 90% |
| Trolls | masons and farmers 110%, armourers 105%, wages 85% | rune-carvers 95%, a spell fewer |
| Wolfkin | armourers 125%, farmers 120%, wages 50%, +3 attacks | scholars 90%, can build nothing |
| The Risen | masons and farmers 115%, +2 attacks | rune-carvers and mages 80%, a book fewer, no life spells |

### Improvements

Improvements are paid in hewn stone and each costs a twentieth of its stone in silver a month; you may own one of
each. They grow in branches, each step needing the one before:

- **Learning:** library (scholars +10%), school (every trade +3%), painters' gallery (+1 approval a month), hall of
  relics (+2 approval), academy (new hires start at 7.0).
- **Trade:** town square, market fair (merchants +5%), grain exchange, moot hall (+3 approval), marketplace
  (merchants +10%), traders' guild, counting house (2% a month on up to 100,000 silver).
- **The army:** barracks (arms keep), drill hall, gaol (50 levies a month; needs the rune vault), training yard (1% of
  levies trained to your first troop each month), arena (+2 approval), town walls (a tenth less taken from you),
  watchtowers, then either a keep and palace or a bastion and citadel, and the war school (1% of your first troop to
  your second each month). The Maze, the tide palace and the sky hold belong to one people each; the sky hold hides
  four people in five from capture.
- **Industry:** forge (attack +5%), armoury, smiths' guild (armourers +10%), water mill (every trade +2%), weaving
  hall (+3%), sawmill (masons +15%), silver mine (300 silver a month), masons' lodge (improvements a quarter cheaper),
  sellswords' hall, infirmary.
- **Faith:** either a shrine, rune vault (runes keep), seer's house (spells +20%) and mage spire (rune-carvers +10%),
  or a chapel, cathedral and almshouse (approval falls half as fast).
- **The land:** county farmstead (50 bushels a month), irrigation ditches (farmers +5%), cistern (+10%), sacred
  grove, elder tree, granary (grain keeps), covered wagons.
- **Pastimes:** tavern (approval up, troops 5% weaker), playhouse, carnival (approval up, trades 5% slower), the
  wandwrights' house, and the Shades' hall of whispers.
- **The Fey:** fey glade and wellspring.

The original's stone costs are kept where I saw them (library 100, town square 200, barracks 400, forge 250, shrine
400, chapel 650, county farmstead 100, tavern 75); the rest are my balance.

### War

| Troop | Cost | Attack | Defence | Upkeep |
|-------|------|--------|---------|--------|
| Levies | 4 arms | 2 | 2 | 0.4 silver |
| A people's first troop | 10 arms | 1-14 | 1-12 | 0.1 silver per point |
| A people's second troop | 20 arms | | | |

Each people has its own two troops (the Humans' sentinels at 6/3 and bannerets at 8/8, for one), and every troop eats
like a person. War must be declared first. After that you may attack 7 times a day, at no cost in turns, to **seize
land** (a tenth of it), **carry off people** (a tenth) or **plunder the stores** (15%).

**Group attacks.** Up to four counties of a league may pool their armies to seize land, carry off people or plunder
the stores. A ruler opens a group attack on a county and commits troops, which leave home at once. The rest of the
league then has four hours to add theirs. The group marches when the time is up, or sooner if the ruler who opened it
sends it off with at least two counties in. A county can be in only one group at a time. It may pull its troops out
again, and the ruler who opened the group may call the whole thing off.

As the group sets out, every county is checked again as if it were making an attack of its own. A county that is no
longer at war with the target, is protected, or has used its seven attacks for the day drops out, and its troops go
home. If fewer than two counties are left, the group is called off. The rest fight as one army under the opener's
approval ladder. Losses are shared out by how many troops each county committed, and so is what the group takes, with
each county keeping four fifths of its share. The target loses all of it, so a group takes less than the same armies
would in one hand, and what it buys is safety in numbers. A group attack counts as one of the day's seven attacks.

A ruler may abdicate and found a new county at once, once a round. A county that nobody has played for 7 days is
cleared from the round.

### Magic

Mages cast spells with runes; a spell works when your mages per acre outmatch the target's, and casting the same
spell again in a year triples its cost. Far sight shows a rival's county. Sorcery steals silver, hexes a rival's
upkeep and gathers power for your own spells; nature makes a bountiful harvest, a tempest over a rival's fields, a
draught that makes your troops fight harder, and earthquakes (one a year on each county); life wards your army,
kindles hope and lends splendour to every trade; death rots grain, spreads pestilence, stupefies an army and lays a
gloom that leaves less room; chaos brings night terrors, siphons runes and turns silver to cinders.

### Diplomacy

Peace (no limit), open markets (3 at most; upkeep falls), kinship (3; growth rises), a protector's oath (1; the
protector lends a fifth of its defence), an alliance of arms (2; each lends a fifth of its army) and a pledge of no
war. Counties may also band into leagues of any size, which is what a group attack draws on. The common market sells
grain at 3.50 silver, stone at 4.50, arms at 6.50 and runes at 4.50, and buys at half; counties trade with each other in
deals that wait 72 hours for an answer.

### The Glass Falcon

Each day the county with the highest score holds the Falcon's gaze and receives 5,000 silver and 100 runes.

### Colours

The game comes in two colour themes: **Heraldry** (deep blue and heraldic gold, the default) and **Glass** (pale
glass and cobalt). Players pick one on the Preferences page.

### Still to come

These need features the engine does not have yet (RealmForge's changes for them are listed in this repository's
[docs/ENGINE_CHANGES.md](../../../docs/ENGINE_CHANGES.md)):

- hiring and firing workers freely, without spending a month (item 19);
- one improvement at a time, taking time and acres of housing land, and pulling improvements down (item 20);
- paying a quarter of the month's costs at once and the rest later, with interest (item 21);
- each people's extra or fewer attacks, spells, books and turns a day (item 22);
- choosing three of the five spell books, and spells such as carrying off people, lifting a curse or raising
  approval (item 16);
- the uneven treaties: the protected county's tribute, wages that fall only for the larger partner, kinship that
  grows with time (item 17);
- the Falcon's powers for its holder: more work, sure far sight and rising approval (item 23);
- army quality, falling with each attack and recovering at home (item 14);
- goods spoiling in transit, troops arriving weaker, and offers of sellswords (items 18 and 27);
- play between servers (item 30): the leagues here fight group attacks inside one server, and the engine does not yet
  connect servers.

## Computer players

The server can run computer rulers here, and they play through the game's own actions. They build the farmstead, forge
and town square first, train levies, cast spells, trade and attack, and they spend months hiring workers, mostly
alchemists and merchants. The engine's own strategy also declares the war this game requires before an attack, and it
takes a league's part in group attacks: a ruler joins its allies' group attack on a county it would attack anyway, now
and then opens one on a stronger county when enough of its league could join, and sends its own off early. Because of
that, the game needs no strategy class of its own. No play in this game ends a round. Their names are written in the
county's own voice.

## Based on Falcon's Eye

The Glass Falcon is based on **Falcon's Eye**, the BBS door game created by Mehul Patel and published by John Dailey
Software in the late 1990s. Like it, The Glass Falcon is a game of fantasy counties where a turn is a month and a day
is a year, with twenty peoples, workers in trades, an improvement tree, five books of spells, treaties with limits,
and a daily award to the top county.

It is a clean-room remake. Its rules and their proportions follow the original as I recorded them by playing it and
reading its manual and help text; every name and line of text is new, and nothing is copied from the original game or
its files. Falcon's Eye is a trademark of its owner; this project is not affiliated with or endorsed by John Dailey
Software.

## State

This is the build for the first release, `glassfalcon-v0.1.0`, on the `feature/glassfalcon` branch. The game lives in
`config.php` and its class, and it loads on RealmForge 0.6 (I checked it against the engine's dev branch at 0.6.0-dev,
because group attacks need that). It has not had a test round yet, so the numbers may change, including the group
attacks' window, size and share.
The design is in RealmForge's [plan](https://github.com/Dragonsys/realmforge/blob/dev/docs/REALMFORGE_PLAN.md).

## Installing

1. Check that your RealmForge version fits the manifest's `engine` range (`^0.6 || ^0.7`, so 0.6.x or 0.7.x).
2. Copy this folder to `rulesets/glassfalcon/` on your server.
3. Add the release's tested-version entry, which its release notes list, to `config/rulesets.php`. Until the first
   release there is no such entry. To try the package before then, turn off **Install or switch to only rulesets whose
   files match a tested version** in the admin panel's Settings, and turn it back on afterwards.
4. Install a new server with it, or switch to it on the admin panel's **Ruleset** page between rounds.

RealmForge's [RULESETS.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/RULESETS.md) describes the package
format and every config section.

## Files

| File | What it holds |
|------|---------------|
| `ruleset.json` | The manifest: key, name, tagline, version, family, engine range, author, license, and its class |
| `config.php` | Every game number, the county's own rules included (`labour`, `peoples`, `approval`, `research`, `storage`, `training`, `bank_interest`, `mine`, `walls`, `skyhold`, `books`) |
| `src/FalconRuleset.php` | The rules of its own: the trades and their skill, the peoples' traits, approval, research, storage, training, the counting house, the mine, the walls and the sky hold |
| `lang/en.php` | The county's wording |
| `README.md` | This page |

## License

[Creative Commons BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/) or any later version, like the
rest of this repository: free to share and adapt, not for commercial use. All names and text are new.
