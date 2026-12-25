# The Glass Falcon

*Lead a fantasy county, master its spells and hold the gaze of the Glass Falcon.*

| | |
|---|---|
| Key | `glassfalcon` |
| Version | 0.1.1-dev (0.1.0 is the latest release) |
| Family | empire |
| Engine | RealmForge `^0.6 \|\| ^0.7` |
| Turn model | Daily turns (8 a day, each one a month) |
| License | CC BY-NC-SA 4.0 or later |

## The game

Rule a fantasy county as one of twenty peoples, each with its own gifts, failings and troops. Put your people to work
in seven trades, raise improvements from a tree of nearly sixty, train an army with the arms your armourers forge,
and let your mages cast spells from the three books of magic you choose, to help your county or harm a rival's. Keep
your people happy, because their approval decides how many will live with you and how hard they work. Each day, the
county with the highest score holds the Glass Falcon's gaze.

### A month in the county

Each turn is a month, and a real day is a year of eight months. A county gets 8 turns a day and can keep up to 9 in
store, so the goblins and centaurs, who get an extra month a day, have room for it. In a month the trades and
improvements produce, every worker draws a wage, and the land, improvements and troops are paid for. People and troops
eat, the people grow toward the room the land gives, and some food, arms and runes spoil in store. Then your people's
approval moves. Workers grow more skilled with each year, which is each real day, rather than each month.

Only a quarter of the month's upkeep and wages is due at once. The rest can wait as debt, which grows 5% a day. You can
pay it from the county's page whenever you like, or turn on auto-pay and let each month clear what you owe. Missing the
quarter is what counts as unpaid, and it costs approval.

A new county starts with 100 acres, 100 people, 15,000 silver, 2,000 bushels of grain, 200 hewn stone, 400 arms, 25
runes and 100 levies, with protection for its first 20 months.

### Work

There is no tax: silver comes from the trades, and every worker is paid 15 silver a month. A new county's 100 people
are all at work, split between the trades. People who are born into the county afterwards have no work until you hire
them, and while they wait they make nothing and draw no wage. You may hire from them, or lay off a trade's workers,
whenever you like, and it takes no month. Mages are hired the same way and are paid the same; they make nothing but
cast the spells.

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
starts at 5.0 (7.0 with an academy), and a trade's skill is the average of its workers, so hiring into a trade pulls it
down for a while. Skill rises 2 points a day, which is a quarter point for each of the eight months. What a worker makes
is also its people's gift for the trade, the improvements that help it, and the Falcon's gaze, if you hold it. Each
point of lore per acre cuts every upkeep by 1%, up to 25%.

People and troops eat 0.075 bushels a month each. While there is room, the people grow 10% a month. Each acre holds 2
people at 50% approval; at 0% it holds half that, at 100% half again as many. An acre costs 545 silver and 14 more for
each acre you already hold, bought from a market shared by every county, which opens with 20,000 and gains 2,000 a day,
and 2 silver a month each to keep. So the bigger a county grows, the dearer its next acre. Both the room an acre gives and
the 14 silver are my balance, tuned in simulated rounds: with 20 people an acre and one flat price, an acre paid for
itself within a day, silver ran into the hundreds of millions, the people outgrew the common market's grain and the
whole stock of land sold out.

### Approval

Approval starts at 50% and drifts 2 points a month toward 70%. A hungry month costs 10 points and an unpaid one 5.
Spells move it too (kindle hope lifts yours, sow discord lowers a rival's), and so does the Falcon's gaze.
Below 40%, people work less, down to half at 0%. Your people are content from 60%, uneasy from 45%, restless from 30%,
and in revolt below that; your troops fight at 100%, 95%, 85% or 70% of their strength down that ladder.

### Peoples

The extra or missing attacks, spells, books and months a day in the table below are added to, or taken from, the
county's base of 7 attacks, 15 spells, 3 books and 8 months a day. A people that cannot learn a book is left out of that
book.

| People | Strengths | Weaknesses |
|--------|-----------|------------|
| Humans | none | none |
| Reavers | armourers 120%, masons 110%, +1 attack | rune-carvers and mages 85%, a book and 2 spells fewer |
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
each. Your masons raise one at a time. An improvement takes a month for each 300 stone it costs, rounded up (at least
one), and stands on an acre for each 200 stone, rounded to the nearest (at least one), of your housing land, which no
one then lives on and no attack can take. You may pull one down for good, but nothing comes back: the dwarves, who
build for nothing, would otherwise raise and raze for profit. They grow in branches, each step needing the one before:

- **Learning:** library (scholars +10%), school (every trade +3%), painters' gallery (+1 approval a month), hall of
  relics (+2 approval), academy (new hires start at 7.0).
- **Trade:** town square, market fair (merchants +5%), grain exchange, moot hall (+3 approval), marketplace
  (merchants +10%), traders' guild, counting house (2% a month on up to 100,000 silver).
- **The army:** barracks (arms keep), drill hall (+1 attack a day), gaol (50 levies a month; needs the rune vault),
  training yard (1% of levies trained to your first troop each month), arena (+2 approval), town walls (a tenth less
  taken from you),
  watchtowers, then either a keep and palace or a bastion and citadel, and the war school (1% of your first troop to
  your second each month). The Maze, the tide palace and the sky hold belong to one people each; the sky hold hides
  four people in five from capture.
- **Industry:** forge (attack +5%), armoury, smiths' guild (armourers +10%), water mill (every trade +2%), weaving
  hall (+3%), sawmill (masons +15%), silver mine (300 silver a month), masons' lodge (improvements a quarter cheaper),
  sellswords' hall, infirmary (the army wears down half as fast).
- **Faith:** either a shrine, rune vault (runes keep), seer's house (spells +20%, 2 spells more a day) and mage spire
  (rune-carvers +10%, 3 spells more), or a chapel, cathedral and almshouse (approval falls half as fast).
- **The land:** county farmstead (50 bushels a month), irrigation ditches (farmers +5%), cistern (+10%), sacred
  grove, elder tree, granary (grain keeps), covered wagons.
- **Pastimes:** tavern (approval up, troops 5% weaker), playhouse, carnival (approval up, trades 5% slower), the
  wandwrights' house (a fourth book) and the Shades' hall of whispers (no limit on spells).
- **The Fey:** fey glade and wellspring.

The original's stone costs are kept where I saw them (library 100, town square 200, barracks 400, forge 250, shrine
400, chapel 650, county farmstead 100, tavern 75); the rest are my balance, as are the months and acres each takes and
which improvement adds to which day's limit.

### War

| Troop | Cost | Attack | Defence | Upkeep |
|-------|------|--------|---------|--------|
| Levies | 4 arms | 2 | 2 | 0.4 silver |
| A people's first troop | 10 arms | 1-8 | 1-10 | 0.1 silver per point |
| A people's second troop | 20 arms | 1-14 | 1-12 | 0.1 silver per point |

Each people has its own two troops (the Humans' sentinels at 6/3 and bannerets at 8/8, for one), and every troop eats
like a person. War must be declared first. After that you may attack 7 times a day, at no cost in turns, to **seize
land** (a tenth of it), **carry off people** (a tenth) or **plunder the stores** (15%). Your people's gift or an
improvement can raise or lower those 7 attacks.

Your army's quality starts at 100 and sets how hard your troops fight, from half strength at 0 to full strength at 100,
on top of the approval ladder. Each attack costs 6 points, up to 6 more for a win over a defence less than half your
strength, and an infirmary halves the loss. Quality mends by 5 points a month at home. Troops sent to another county in
a deal or as aid arrive at quality 60 and pull down the army that takes them in. Passing sellswords offer themselves for
a day, a company of 100 for 1,500 silver, and they come more often to a county with a sellswords' hall. You can also hire
them from the Actions page at 30 silver each. They fight at 7 attack and 4 defence, belong to no people, and join your
army as they are. These numbers are my own balance.

**Group attacks.** Up to four counties of a league may pool their armies to seize land, carry off people or plunder
the stores. A ruler opens a group attack on a county and commits troops, which leave home at once. The rest of the
league then has four hours to add theirs. The group marches when the time is up, or sooner if the ruler who opened it
sends it off with at least two counties in. A county can be in only one group at a time. It may pull its troops out
again, and the ruler who opened the group may call the whole thing off.

As the group sets out, every county is checked again as if it were making an attack of its own. A county that is no
longer at war with the target, is protected, or has used its seven attacks for the day drops out, and its troops go
home. If fewer than two counties are left, the group is called off. The rest fight as one army under the opener's
approval ladder. Losses are shared out by the troops each county committed and what the group takes by the strength
they add up to, with each county keeping four fifths of its share. The target loses all of it, so a group takes less
than the same armies would in one hand, and what it buys is safety in numbers. A group attack counts as one of the
day's seven attacks.

A ruler may abdicate and found a new county at once, once a round. A county that nobody has played for 7 days is
cleared from the round.

### Magic

Mages cast spells with runes; a spell works when your mages per acre outmatch the target's, and casting the same
spell again in a year triples its cost. A spell that fails never names its caster. You may cast 15 spells a day (a people,
a seer's house or a mage spire can add to it); far sight does not count, and shows a rival's county. The other spells come in
five books of four, and you learn three of them for good (a people may have more or fewer, and some may never learn one):

- **Sorcery:** steal silver, hex a rival's upkeep, gather power for your own spells, and lure a rival's people away.
- **Nature:** a bountiful harvest, a tempest over a rival's fields, a draught that makes your troops fight harder, and
  earthquakes (one a year in all).
- **Life:** ward your army, kindle hope (your approval up 10), lend splendour to every trade, and lift a curse from
  yourself.
- **Death:** rot a rival's grain, spread pestilence, stupefy an army (it fights weaker and attacks less) and lay a gloom that
  leaves less room.
- **Chaos:** night terrors, siphon runes, turn silver to cinders, and sow discord (a rival's approval down 10).

### Diplomacy

Peace (no limit), open markets (3 at most; the wages of the county with more land fall by 5%, and the smaller one's do
not), kinship (3; people grow faster the nearer the partner's size is to double yours, and the longer the pact has
stood), a protector's oath (1; the protector lends a fifth of its defence and the county it protects pays it a tenth
of its silver income), an alliance of arms (2; each lends a fifth of its army) and a pledge of no war, which also stops
a partner's allies from lending help against the other. The tribute, the wage cut and the kinship numbers are my balance. Counties may also band into leagues of any size, which is what a group attack draws on. The common market sells
grain at 3.50 silver, stone at 4.50, arms at 6.50 and runes at 4.50, and buys at half; it opens with 400,000 bushels of
grain and gains 100,000 a day (my balance), enough to feed computer rulers who hire no farmers. Counties trade with each
other in deals that wait 72 hours for an answer. Food, arms and runes that go by deal or aid lose 5% on the road, unless the
sender has covered wagons.

### The Glass Falcon

Each day the county with the highest score receives 5,000 silver and 100 runes. If it scores 2,000 or more it also holds the Falcon's
gaze for the day: its workers do 10% more (its scholars 40% more), its approval rises a point a month, and its far sight never
fails. The 2,000 and the size of each gift are my balance.

### Looks and pictures

The game comes in two colour themes: **Heraldry** (deep blue and heraldic gold, the default) and **Glass** (pale
glass and cobalt). Players pick one on the Preferences page. It also has its own pictures, generated by Dragonsys from
the prompts in [docs/images/glassfalcon.md](../../../docs/images/glassfalcon.md): a logo, a banner over the front page,
the browser tab's icon, and a small picture beside each of the twenty peoples, the housing land, every improvement,
every troop, every spell, the three attacks and the six stores. They sit beside the names and never replace them. The
workers' trades have no picture, because the engine has no place for one yet, and the picture of the daily prize
waits in `assets/prize.webp` for the same reason.

### Still to come

The engine now builds nearly everything this list used to wait on (workers, the building queue, debt, the day's limits,
the spell books, the uneven pacts, the Falcon's powers, army quality, goods on the road and offers); what is left is:

- play between servers (RealmForge's [#289](https://github.com/Dragonsys/realmforge/issues/289)): the leagues here fight group
  attacks inside one server, and the engine does not yet connect servers;
- the yearly events for the whole round, which the engine can run (its `events` section) and I have not written;
- the Falcon's holder losing score faster as the year goes on, which a ruleset has to do itself;
- the numbers I had to guess: the army's wear and quality, the pacts' terms, the debt's interest, what the sellswords
  cost, how long each improvement takes and how many acres, and which improvement adds to which day's limit. Simulated
  rounds of six computer rulers have settled the room an acre gives, what an acre costs as a county grows and how the
  computer rulers play, but a round with real players will still show what else to change.

Where I used the engine's features is in [docs/ENGINE_CHANGES.md](../../../docs/ENGINE_CHANGES.md).

## Computer players

The server can run computer rulers here, and they play through the game's own actions. They build the farmstead,
granary, forge and town square first and then work up the chain of improvements to the counting house. They train
levies, cast spells, trade and attack, and they put their idle people to work in the trades that pay. The engine judges
a trade by what it makes against its wage, and by that measure every trade but the alchemists' and the merchants' is a
loss, so the rulers hire no farmers and buy their grain from the common market. Here they never lay anyone off either,
because that would send the farmers and rune-carvers home and the grain and runes with them. They never pull an
improvement down, they buy land and cast spells more readily than the engine would by default, and the raiders seek
treaties so there are leagues for group attacks to draw on. These weights are my own balance.

The engine's own strategy also declares the war this game requires before an attack, and it takes a league's part in
group attacks: a ruler joins its allies' group attack on a county it would attack anyway, now and then opens one on a
stronger county when enough of its league could join, and sends its own off early. Because of that, the game needs no
strategy class of its own. No play in this game ends a round. Their names are written in the county's own voice.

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

This is version 0.1.0, the first release, tagged `glassfalcon-v0.1.0`. The game lives in `config.php` and its class, and
it loads on RealmForge 0.6 and 0.7 (I checked it against the 0.6.0 release and the 0.7.0-dev branch). It has had
simulated rounds with computer rulers but no round with real players yet, so the numbers may change, including the group
attacks' window, size and share.

The design is in RealmForge's [plan](https://github.com/Dragonsys/realmforge/blob/dev/docs/REALMFORGE_PLAN.md).

## Installing

1. Check that your RealmForge version fits the manifest's `engine` range (`^0.6 || ^0.7`, so 0.6.x or 0.7.x).
2. Copy this folder to `rulesets/glassfalcon/` on your server.
3. Add the tested-version entry for `glassfalcon-v0.1.0`, which the release notes list, to `config/rulesets.php`. A copy
   that does not match a tested version, such as a later `dev`, installs only if you turn off **Install or switch to
   only rulesets whose files match a tested version** in the admin panel's Settings (turn it back on afterwards).
4. Install a new server with it, or switch to it on the admin panel's **Ruleset** page between rounds.

RealmForge's [RULESETS.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/RULESETS.md) describes the package
format and every config section.

## Files

| File | What it holds |
|------|---------------|
| `ruleset.json` | The manifest: key, name, tagline, version, family, engine range, author, license, and its class |
| `config.php` | Every game number and the pictures, the county's own rules included (`labour`, `peoples`, `approval`, `research`, `storage`, `training`, `bank_interest`, `walls`, `skyhold`, `army_quality`, `transit`, `pacts`, `mercenaries`) |
| `src/FalconRuleset.php` | The rules of its own: what a trade makes, approval, the room housing leaves, research, storage, training, the counting house, the walls and the sky hold, the army's wear, goods and troops on the road, the pacts' uneven terms, the Falcon's far sight, and the sellswords |
| `lang/en.php` | The county's wording |
| `assets/` | The pictures: `logo.webp`, `banner.webp`, `favicon.png`, `prize.webp` (not shown yet) and one WebP for each people, the housing land, each improvement, troop, spell, attack and store |
| `README.md` | This page |

## License

[Creative Commons BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/) or any later version, like the
rest of this repository: free to share and adapt, not for commercial use. All names and text are new.
