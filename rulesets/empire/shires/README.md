# Shires of Arcady

*Steward a medieval shire one day at a time, month after month.*

| | |
|---|---|
| Key | `shires` |
| Version | 0.2.2-dev (0.2.1 is the latest release) |
| Family | empire |
| Engine | RealmForge `^0.6 \|\| ^0.7 \|\| ^0.8 \|\| ^0.9` |
| Turn model | Daily turns (a month of 20 days each real day) |
| License | CC BY-NC-SA 4.0 or later |

## The game

Steward a shire in the green country of Arcady. Every acre holds one building: cottages for your folk, grain fields,
silver mines, market stalls or stone keeps. Spend your days scouting the wilds for land, working the fields or the
mines, rousing your folk or studying, and raise militia, lancers, bowmen and trebuchets to take land from your
neighbours or wreck what they've built. Informers work in the shadows, and pacts keep friends close. Few things in the
shire come free: a day goes on almost every order you give.

### A day in the shire

Each real day is a month of 20 days for every shire, and each day you do one thing. Days you leave unplayed are
spent for you: on the fields when the grain won't last a day, and in the mines otherwise.

| A day's work | What it does |
|--------------|--------------|
| Scout the wilds | 10 new acres, free to build on |
| Work the fields | each grain field yields 25 bushels |
| Work the mines | each silver mine yields 50 silver |
| Rouse the folk | 5 points more morale than the day brings anyway |
| Study (husbandry, mining, building, commerce, the armoury) | five points of that learning |
| An attack | two days |
| A spy mission | one day |
| An order to build one kind of building | one day, however many you build |
| An order to train one kind of troop | one day, however many you train (informers too) |
| Offering or answering a trade deal, or a pact | one day each |

Fields and mines yield only on their own day. Every day, whatever you do, the reeve gathers taxes, the shire eats a
twentieth of a bushel a head, the folk grow toward the room in their cottages, and morale comes back a point. Pulling
a building down takes no time and gives nothing back, but it frees the acre.

The status page shows how the shire stands: its morale, the income each person earns, and the points of each kind of
learning it has put by, alongside its silver and grain.

A new shire starts with 100 acres (35 of cottages, 15 of fields, 5 of mines, 5 of markets and 40 free), 100 folk taxed
at 15%, 1,000 silver, 50 bushels of grain, 20 militia and full morale, with protection for its first 60 days. Until it ends, the
shire can neither attack nor send informers, can neither be attacked nor spied on, and can neither trade nor use the
grain market.

### Land and buildings

| Building | Price an acre | What it does |
|----------|---------------|--------------|
| Cottages | 150 | room for 5 folk |
| Grain fields | 500 | 25 bushels on a harvest day |
| Silver mines | 1,000 | 50 silver on a digging day |
| Market stalls | 1,000 | raise the income each person can reach |
| Stone keeps | 4,000 | strengthen the shire's defence against an assault |

A building needs a free acre; scouting is the only way to get more besides war. A lord who wants a different building
can tear one down to free its acre, and rebuild.

### Folk and silver

Taxes are folk × income per head × the tax rate. Income per head starts at 5 silver and moves 3% of the way each day
toward a ceiling of 4.5 silver plus 30 for each market per person (6 at the start), a ceiling that learning in commerce
lifts. Folk grow 3% a day at a 15% tax,
4% slower for each point above it (not at all at 40%) and quicker below it. A day of famine loses folk and leaves the
shire hungry, and hungry troops fight at four fifths, until a day it eats again.

### The grain market

The round has one market, shared by every shire, and it deals in grain alone. A lord who has harvested more than he needs can sell the surplus for silver, and one whose stores are running low can buy grain rather than watch his folk starve. A bushel costs 3 silver when the market is full, and the market pays half the price for one, so a bushel bought and sold straight back loses half its silver. The market starts the round with 60,000 bushels, holds at most 300,000 and gains 25,000 each real day. As its stock runs down, the price climbs, up to twice as much when it is empty. A new shire may not use it while it is protected. The original has no such market: it is my own balance, added to give silver another use and to keep a shire that has misjudged its harvest from starving, and the price and the room are not recorded from anywhere.

### Learning

Each day of study brings five points to one of five kinds of learning. A point is worth a fifth of a percent, so a day is
worth 1%, up to 50% (250 points): husbandry lifts the harvest, mining the mines' yield, building the room in cottages,
commerce the income ceiling, and the armoury cuts the price of troops. The points are kept among the shire's stores and
cannot be traded, and a lord whose scholars have learned all there is in one kind is turned away from studying it, before
the day is spent.

### War

| Troop | Price | Attack | Defence | Wage a day |
|-------|-------|--------|---------|------------|
| Militia | 30 | 2 | 2 | 0.4 |
| Lancers | 60 | 6 | 3 | 0.8 |
| Bowmen | 60 | 3 | 6 | 0.8 |
| Trebuchets | 100 | 12 | 4 | 1.33 |
| Informers | 25 | 0 | 0 | 0.33 |

Troops eat no grain, but each draws a wage in silver every day, a seventy-fifth of what it cost to train, out of that
day's taxes. The original keeps its troops for nothing; the wage is my own balance, added so that a large army has a
price to keep and silver has somewhere to go once the buildings are up. A shire with too little silver to pay its
wages that day goes hungry, as one with no grain does, until it can pay again.

You must declare war on a shire before you attack it. Morale multiplies
both sides' strength, and keeps raise defence by five times their share of your acres, up to half again, but only
against an assault. Bowmen and trebuchets, who man the walls, gain half as much again from the same keeps: with a tenth
of your acres under keeps, most of your troops defend half again as well, and bowmen and trebuchets three quarters
again.

A shire can be attacked twice in a day, and when the same attacker hits it a second time that day the blow takes half as much. Neither limit is in the original, which only ever held back an attacker by the days an attack costs: I added them after a test round, so that a shire that has been beaten gets room to build again.

| Attack | Who fights whom | On a win |
|--------|-----------------|----------|
| Open assault | everyone against everyone | a twentieth of the land, and a twentieth of each building on it is wrecked |
| Raid the markets and mines | lancers against militia and lancers, 40% harder | a tenth of the markets and mines wrecked |
| Harry the countryside | bowmen against lancers and bowmen, 40% harder | a tenth of the markets and cottages wrecked |
| Fire the cottages | militia against militia, 40% harder | a tenth of the cottages burned |
| Bombard the keeps | trebuchets against bowmen and trebuchets, 40% harder | a tenth of the keeps knocked down |

A lord may abdicate and take up a new shire at once, once a round. A shire nobody has played for 7 days is cleared
from the round.

### Group attacks

Up to five shires of a fellowship may pool their troops in one attack, an open assault or any of the four special ones. A
shire opens a group attack on another shire, or on a whole rival fellowship, and commits troops, which leave home at once;
every shire that joins pays the two days an attack costs. The rest of the fellowship has four hours to join, and the group
fights when the time is up or when the shire that opened it sends it early, with at least two in. A shire is in one group
at a time. A lord may pull a shire's troops out again or, as the opener, call the whole group off, though the days spent
are not given back.

The group is checked once more as it sets out, by the rules of an attack of one's own: a shire that has since made peace
with the target, or is protected again, drops out and its troops come home, and fewer than two left calls it off. The
troops that remain fight as one army under the opener's morale, and the special attacks wreck what they would for one shire.
The troops lost are shared by what each shire committed, and the land taken by committed strength: each shire keeps seven
tenths of its share while the target loses all of it, which is the price of safety in numbers. Against a whole fellowship
the pool fights its strongest shire, once. The war this game asks for before an attack still comes first, whether a shire's
own war on the target or, against a fellowship, a war between the two that a warden has declared (see below).

### Fellowships and wardens

Shires may band into fellowships, each a small nation. The members choose a **warden** by vote: any member may stand for the
seat, each votes once (and may change a vote while the poll is open), and the poll stays open for a day. A warden serves
for a week, and a new poll opens when the term is up, when the warden leaves or falls, or when half the fellowship has
filed a motion of no confidence. The candidate with the most votes wins, and a tie goes to the sitting warden; with no
votes cast the warden stays on.

The warden speaks for the fellowship to the others: it may declare war on another fellowship, or offer it a truce or
any of the pacts, and the other warden answers. A war or pact between fellowships holds
for every shire in them at once, so a shire that joins is covered and one that leaves is not. A pact between two shires
still comes first, and between fellowships only the peace a pact brings counts: the shield pact's help in defence, the
fair-day pact's silver and the scholars' pact's shared learning stay between shires.

### Informers

Informers succeed by how many you have for each acre against the target's. They report on a shire, coax its militia
away, spread dismay (weaker troops for a day), talk folk into leaving (slower growth and less tax for a day), fire its
granaries, torch its cottages and hunt its informers. Each mission takes a day.

A mission that wins strikes harder the more informers you have, compared with the target's: if you have twice as many for
each acre, it lands twice over, as if you had made it again, and it can land three times at most, which is what a shire
with no informers suffers. Scouting is the only one that doesn't grow. A lord may also **incite a revolt**: 20 of your own
folk are drafted, and lost whether it works or not, and a won revolt kills a twentieth of the target's people.

### Pacts

A truce (any number), a fair-day pact (up to 2, 5% more taxes, and up to 5% more again the bigger your partner: a
partner no larger than you gives the 5%, one twice your size the most), a scholars' pact (up to 2: each side gets a
fifth of the points the other puts into learning, which is a point of the five a day brings), a shield pact (up to 2, a
fifth of the ally's army helps defend you) and a pact to stand aside (up to 3, which also keeps a shield ally of yours
out of a quarrel with a shire you have stood aside with). None of them may attack each other while it binds, a day at
least. Shires trade goods in deals with no fee.

### Colours

The game comes in two colour themes: **Meadow** (cream and meadow green, the default) and **Hearthside** (dark loam
and spring green), and every text colour in both reaches 4.5:1 contrast or better. Players pick one on the Preferences page.

### Pictures

The game has its own pictures, generated by Dragonsys from the prompts in
[docs/images/shires.md](../../../docs/images/shires.md): a logo, a banner over the front page, and a small picture
beside the land, each building, troop, informer's mission, attack and store, the five kinds of learning included.
They sit beside the names and never replace them.

### Still to come

These need features the engine does not have yet (RealmForge's changes for them are listed in this repository's
[docs/ENGINE_CHANGES.md](../../../docs/ENGINE_CHANGES.md)):

- declaring war taking a day (item 13): the engine has no setting for it;
- one day paying for a whole session of building or training (item 13): the engine charges a day for each order of one
  kind of building or troop;
- league play between servers, each server a nation with its own president (item 30): the fellowships here elect a warden and
  fight group attacks inside one server, and the engine does not yet connect servers.

The numbers for the scholars' pact, what the keeps give bowmen and trebuchets, how hard a mission lands with more informers, the
revolt and the bigger partner's fair-day bonus are mine, not recorded from the original, and wait for a test round.

## Computer players

The server can run computer lords here. They build fields and cottages first, train militia and bowmen, trade and attack.
They spend their days scouting for land, harvesting when the grain runs low, digging, rallying and studying. The game's
own rules keep what a harvest, a dig or a day of study does to themselves, so `config.php` tells the computer what such
a day is worth, and an `autoplay` line there tells it when the grain is low enough to need a harvest.

The engine's own strategy declares the war this game requires before an attack and trains informers to cast the ops: a
scouting of a rival now and then, and what hurts a rival for a lord who likes to fight. That is why the game has no
strategy class of its own. The same strategy takes a fellowship's part in the newer play. A computer lord joins its
allies' group attacks on a rival it would attack anyway, and opens one now and then on a stronger rival when enough of
its fellowship could join. It votes for a warden (a raider or trader who stands votes for itself, a builder or turtle
for the warden), and as warden it answers pact offers and offers peace or declares war on other fellowships. The lords
use the grain market too: one whose grain is running low buys some, and one with far more than it needs sells part of
the surplus. No play in this game ends a round, and the computer lords take their names from a list of shire names.

## Based on The Arcadian Legends

Shires of Arcady is based on **The Arcadian Legends**, the BBS door game published by John Dailey Software in the
mid-1990s. Like it, Shires of Arcady is a game of medieval counties where a real day is a month and every order costs
days: acres that each take one building, fields and mines that work only on the days you send your people to them,
income per head climbing toward what your markets allow, four kinds of troops, a land-taking attack and four special
attacks that strike harder at one target, spies, five fields of research and pacts with limits.

It is a clean-room remake. Its rules and their numbers follow the original as I recorded them by playing it and
reading its help text; every name and line of text is new, and nothing is copied from the original game or its files.
The Arcadian Legends belongs to its author; this project is not affiliated with or endorsed by John Dailey Software.

## State

This is version 0.2.1, tagged `shires-v0.2.1`. The game is in `config.php` and its class, and it runs on RealmForge 0.6,
0.7, 0.8 and 0.9. Version 0.2.0 had dropped 0.6, which the first release took; 0.2.1 takes it again and adds 0.9. The
checks pass on RealmForge 0.6.0, 0.7.0, 0.8.0 and the 0.9 development version. The Meadow theme's colours now reach
4.5:1 contrast. It has had simulated rounds with six computer lords over 42 days on three seeds, which is what set the
computer lords' hints, the assault's share, the limits on being hit, the troops' wage and the grain market; the
simulation itself is not part of the repository. The start, the day model, prices, troops' strength, the harvest, the mines, food, taxes,
and the first three days' growth and income per head follow the original (the engine rounds food up where the original
rounds down, so a shire eats a bushel more on some days, and the troops' wage takes a few silver more a day than the
original's first days show).

The rest is my balance: cottage room, the tax's drag on growth, combat shares, missions, learning and keeps, the group
attacks' window, size and share and the warden's term. Among the combat shares, an assault takes a twentieth of the land
rather than a tenth, since a tenth ground a few shires down for good in the test round, and a shire can be hit twice a
day, the second blow from the same attacker at half strength.

The wage and the grain market are new balance too. In the earlier rounds the top shires ended with one to two million
silver they could not spend, because nothing cost enough once the buildings stood. With the wage and the market in, the
silver left at the end is about half as much and the richest shire holds 0.9 to 1.6 million, the computer lords buy grain
on the market a hundred times or so in a round and starve less often, and the best score is two to four times the worst.
A lord who builds and does little else still ends with a good deal, since his days run out before his silver does.

The design is in RealmForge's [plan](https://github.com/Dragonsys/realmforge/blob/dev/docs/REALMFORGE_PLAN.md).

## Installing

1. Check that your RealmForge version is one the manifest's `engine` takes
   (`^0.6 || ^0.7 || ^0.8 || ^0.9`: 0.6.x to 0.9.x).
2. Copy this folder to `rulesets/shires/` on your server. On RealmForge 0.6 with its tested-version check on, first
   add the entry from this release's notes to `config/rulesets.php`; 0.7 and later keep no such list.
3. Install a new server with it, or switch to it on the admin panel's **Ruleset** page between rounds.

RealmForge's [RULESETS.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/RULESETS.md) describes the package
format and every config section.

## Files

| File | What it holds |
|------|---------------|
| `ruleset.json` | The manifest: key, name, tagline, version, family, engine range, author, license, and its class |
| `config.php` | Every game number, the shire's own rules included (`workdays`, `income`, `people`, `morale`, `research`, `forts`, `missions`, `fair_day`, `damage`, `idle`) |
| `src/ShiresRuleset.php` | The rules of its own: work days, income per head, the tax's drag on growth, what morale and learning do and the days of study, building on free acres, keeps (bowmen and trebuchets most), how hard a mission lands, the fair-day pact's bigger-partner bonus, worth for each acre, the attacks' damage and the unplayed day |
| `lang/en.php` | The shire's wording |
| `assets/` | The pictures, WebP: `logo.webp`, `banner.webp`, `favicon.png` and one icon for each land type, building, unit, op, attack and resource |
| `README.md` | This page |

## License

[Creative Commons BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/) or any later version, like the
rest of this repository: free to share and adapt, not for commercial use. All names and text are new.
