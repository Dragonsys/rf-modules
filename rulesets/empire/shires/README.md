# Shires of Arcady

*Steward a medieval shire one day at a time, month after month.*

| | |
|---|---|
| Key | `shires` |
| Version | 0.1.0-dev |
| Family | empire |
| Engine | RealmForge `^0.6 \|\| ^0.7` |
| Turn model | Daily turns (a month of 20 days each real day) |
| License | CC BY-NC-SA 4.0 or later |

## The game

Steward a shire in the green country of Arcady. Every acre holds one building: cottages for your folk, grain fields,
silver mines, market stalls or stone keeps. Spend your days scouting the wilds for land, working the fields or the
mines, rousing your folk or studying, and raise militia, lancers, bowmen and trebuchets to take land from your
neighbours or wreck what they've built. Informers work in the shadows, and pacts keep friends close.

### A day in the shire

Each real day is a month of 20 days for every shire, and each day you do one thing. Days you leave unplayed are
spent for you: on the fields when the grain won't last a day, and in the mines otherwise.

| A day's work | What it does |
|--------------|--------------|
| Scout the wilds | 10 new acres, free to build on |
| Work the fields | each grain field yields 25 bushels |
| Work the mines | each silver mine yields 50 silver |
| Rouse the folk | 5% more morale than the day brings anyway |
| Study (husbandry, mining, building, commerce, the armoury) | a point of that learning |
| An attack | two days |
| A spy mission | one day |

Fields and mines yield only on their own day. Every day, whatever you do, the reeve gathers taxes, the shire eats a
twentieth of a bushel a head, the folk grow toward the room in their cottages, and morale comes back 1%.

A new shire starts with 100 acres (35 of cottages, 15 of fields, 5 of mines, 5 of markets and 40 free), 100 folk taxed
at 15%, 1,000 silver, 50 bushels of grain, 20 militia and full morale, with protection for its first 60 days.

### Land and buildings

| Building | Price an acre | What it does |
|----------|---------------|--------------|
| Cottages | 150 | room for 5 folk |
| Grain fields | 500 | 25 bushels on a harvest day |
| Silver mines | 1,000 | 50 silver on a digging day |
| Market stalls | 1,000 | raise the income each person can reach |
| Stone keeps | 4,000 | strengthen the shire's defence against an assault |

A building needs a free acre; scouting is the only way to get more besides war.

### Folk and silver

Taxes are folk × income per head × the tax rate. Income per head starts at 5 silver and moves 3% of the way each day
toward a ceiling of 4.5 silver plus 30 for each market per person (6 at the start). Folk grow 3% a day at a 15% tax,
4% slower for each point above it (not at all at 40%) and quicker below it. A day of famine loses folk and leaves the
shire hungry, and hungry troops fight at four fifths, until a day it eats again.

### Learning

Each day of study is a point in one of five kinds of learning, each point worth 1%, up to 50%: husbandry lifts the
harvest, mining the mines' yield, building the room in cottages, commerce the income ceiling, and the armoury cuts the
price of troops.

### War

| Troop | Price | Attack | Defence |
|-------|-------|--------|---------|
| Militia | 30 | 2 | 2 |
| Lancers | 60 | 6 | 3 |
| Bowmen | 60 | 3 | 6 |
| Trebuchets | 100 | 12 | 4 |
| Informers | 25 | 0 | 0 |

Troops eat nothing and cost nothing to keep. You must declare war on a shire before you attack it. Morale multiplies
both sides' strength, and keeps raise defence by five times their share of your acres, up to half again, but only
against an assault.

| Attack | Who fights whom | On a win |
|--------|-----------------|----------|
| Open assault | everyone against everyone | a tenth of the land, and a tenth of each building on it is wrecked |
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

The warden speaks for the fellowship to the others: it may declare war on another fellowship, or offer it a truce, a
fair-day pact, a shield pact or a pact to stand aside, and the other warden answers. A war or pact between fellowships holds
for every shire in them at once, so a shire that joins is covered and one that leaves is not. A pact between two shires
still comes first, and between fellowships only the peace a pact brings counts: the shield pact's help in defence and the
fair-day pact's silver stay between shires.

### Informers

Informers succeed by how many you have for each acre against the target's. They report on a shire, coax its militia
away, spread dismay (weaker troops for a day), talk folk into leaving (slower growth and less tax for a day), fire its
granaries, torch its cottages and hunt its informers. Each mission takes a day.

### Pacts

There are four kinds: a truce (any number), a fair-day pact (up to 2, 5% more taxes), a shield pact (up to 2, a fifth
of the ally's army helps defend you) and a pact to stand aside (up to 3). Shires that share a pact may not attack each
other while it binds, which is a day at least. Shires also trade goods in deals with no fee.

### Colours

The game comes in two colour themes: **Meadow** (cream and meadow green, the default) and **Hearthside** (dark loam
and spring green). Players pick one on the Preferences page.

### Pictures

The game has its own pictures, generated by Dragonsys from the prompts in
[docs/images/shires.md](../../../docs/images/shires.md): a logo, a banner over the front page, and a small picture
beside the land, each building, troop, informer's mission, attack and store. They sit beside the names and never
replace them.

### Still to come

These need features the engine does not have yet (RealmForge's changes for them are listed in this repository's
[docs/ENGINE_CHANGES.md](../../../docs/ENGINE_CHANGES.md)):

- building, training, each trade deal, each pact offered and declaring war taking a day, while training informers
  stays free (item 13);
- morale, the income per head and learning shown on the status page (item 8);
- keeps strengthening bowmen and trebuchets most (item 14);
- inciting revolts with your own drafted folk, and missions whose effect grows with your informers (item 16);
- the pact that shares a fifth of a partner's learning, fair-day pacts worth more with a bigger partner, and standing
  aside overriding a shield pact (item 17);
- protection that also stops a new shire trading (item 18);
- tearing buildings down to free the acre (item 20);
- worth, land and worth per acre ranked beside the score (item 24);
- league play between servers, each server a nation with its own president (item 30): the fellowships here elect a warden and
  fight group attacks inside one server, and the engine does not yet connect servers.

## Computer players

The server can run computer lords here. They build fields and cottages first, train militia and bowmen, trade and attack.
They spend their days on a harvest (the most), digging, rallying and study, which the game's own rules keep to
themselves, so `config.php` tells the computer what such a day is worth.

The engine's own strategy declares the war this game requires before an attack and trains informers to cast the ops: a
scouting of a rival now and then, and what hurts a rival for a lord who likes to fight. That is why the game has no
strategy class of its own. The same strategy takes a fellowship's part in the newer play. A computer lord joins its
allies' group attacks on a rival it would attack anyway, and opens one now and then on a stronger rival when enough of
its fellowship could join. It votes for a warden (a raider or trader who stands votes for itself, a builder or turtle
for the warden), and as warden it answers pact offers and offers peace or declares war on other fellowships. No play in
this game ends a round, and the computer lords take their names from a list of shire names.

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

This is the build for the first release, `shires-v0.1.0`, on the `feature/shires` branch. The game is in `config.php`
and its class, and it loads on RealmForge 0.6 (checked against its dev branch at 0.6.0-dev, since group attacks and
nations need it). It has not had a test round yet, so the numbers may change.

The start, the day model, prices, troops, the harvest, the mines, food, taxes, and the first three days' growth and
income per head follow the original. The engine rounds food up where the original rounds down, so a shire eats a bushel
more on some days. Cottage room, the tax's drag on growth, combat shares, missions, learning and keeps are my balance,
and so are the group attacks' window, size and share and the warden's term. The design is in RealmForge's [plan](https://github.com/Dragonsys/realmforge/blob/dev/docs/REALMFORGE_PLAN.md).

## Installing

1. Check that your RealmForge version is one the manifest's `engine` takes
   (`^0.6 || ^0.7`: 0.6.x or 0.7.x).
2. Copy this folder to `rulesets/shires/` on your server.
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
| `config.php` | Every game number, the shire's own rules included (`workdays`, `income`, `people`, `morale`, `research`, `forts`, `damage`, `idle`) |
| `src/ShiresRuleset.php` | The rules of its own: work days, income per head, the tax's drag on growth, morale, learning, building on free acres, keeps, the attacks' damage and the unplayed day |
| `lang/en.php` | The shire's wording |
| `assets/` | The pictures, WebP: `logo.webp`, `banner.webp` and one icon for each land type, building, unit, op, attack and resource |
| `README.md` | This page |

## License

[Creative Commons BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/) or any later version, like the
rest of this repository: free to share and adapt, not for commercial use. All names and text are new.
