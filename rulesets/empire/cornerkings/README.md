# Corner Kings

*Run the best food stand in the city, hire the best cooks, and buy out the famous diner.*

| | |
|---|---|
| Key | `cornerkings` |
| Version | 0.2.2-dev (0.2.1 is the latest release) |
| Family | empire |
| Engine | RealmForge `^0.6 \|\| ^0.7 \|\| ^0.8 \|\| ^0.9` |
| Turn model | Daily turns, counted as minutes of the evening |
| License | CC BY-NC-SA 4.0 or later |

## The game

An optional, lighter game. Rival street-food vendors work one city, and each evening is a clock: every action costs
minutes until nightfall. Set up a stand on a street corner, buy style items in order, and hire cooks who earn for you
overnight. Bribe an inspector to close a rival's cook, poach their cooks, steal their cash, tip off the police or
sabotage their stand. Save enough cash, own the finest style, let your cooks go, and the owner of the city's famous
diner, The Golden Griddle, sells it to you: you win the round.

### A day on the street

A vendor has 540 minutes a day. The page shows them as an evening on a story clock that runs from 1 PM to 10 PM; time
not spent is lost, and nothing is saved for the next day. The clock refills at 06:00 UTC, which is also when the night's
work is settled: that run is where the cooks earn, rates drift, the day's hires start again and the morning report tells
what rivals did. Every action costs minutes, shown beside it:

| Action | Minutes | What it does |
|--------|---------|--------------|
| Set up a stand | 75 | Stand on a street from 1 to 99 |
| Buy the next style item | 20 | Style items are bought strictly in order |
| Buy health permits | 25 | $12 each; they cover your cooks against the inspector |
| Hire a cook | 40 to 50 | She may say no; the time is spent either way |
| Let a cook go | 10 | The cooks after her move up a number |
| Look up a rival | 5 | Shows all their figures; they are told |
| Pick a pocket | 35 | Take a share of a rival's cash, or fail |
| Poach a cook | 40 to 50 | Lure a cook from a rival |
| Bribe the inspector | 30 | Have a rival's cook closed; settled overnight |
| Tip off the police | 40 | A fine for a rival, or a hoax |
| Sabotage a stand | 65 | Wreck a rival's stand, or backfire |
| Dine at The Golden Griddle | 30 | Buy the diner and win |

A new vendor starts with $1,000, the first style item, no stand, no cooks and no permits, standing at 1st & Main. There
is no protection and no way to save time: the whole game is how you spend the 540 minutes.

### Stands, style and cooks

A **stand** at street n costs $60 times n squared: $60 at 1st & Main, $6,000 at 10th, $588,060 at 99th. A new stand sells
the old one back for half its price. A better street helps your cooks earn, and helps you hire.

**Style** is ten items, bought strictly in order; the first you own at the start. Item n costs $2,000 times n squared:
the second costs $8,000, the tenth $200,000, and the nine you buy come to $768,000. The best item you own helps you hire
and poach, and the last one is part of winning.

**Cooks** are hired with a stand, at most 4 a day and 20 in all. The chance that one says yes is 15%, plus 50% times
your style item over 10, plus 35% times your street over 99, never over 95%. Each cook asks $300 to $420 an hour and
works 8 or 10 hours. Overnight she earns her rate times her hours times a roll of 40% to 85%, plus $700 to $900 of odd
jobs if you have a stand; her rate then drifts by up to 4% either way, between $250 and $480.

A vendor's **score** is its **worth**: cash, plus what every cook asks for her hours, plus the price of the stand and of the
style items it bought. Buying a stand or an item swaps cash for worth, so a purchase late in the round does not cost you
your place. Moving to a new stand loses only what the old one does not sell back for, and a stand a rival wrecks takes its
price with it. The rankings show the number of cooks and the worth, and leave out the engine's Land and Population columns
(`rankings.hide`, RealmForge 0.5.0).

The game's pages have street names (the `paths` section): your cart is at `/cart`, Street work at
`/cart/street`, starting out at `/cart/open`, giving up at `/cart/pack-up`, and the notes between vendors at `/notes`.
The pages below the cart follow it (Diplomacy is at `/cart/diplomacy`), and the old `/empire` and `/messages` addresses
redirect.

**Health permits** are never used up. They cover your cooks in the order you hired them: with 3 permits, cooks 1, 2 and
3 are safe from the inspector.

### Against a rival

| Action | Odds and costs |
|--------|----------------|
| Pick a pocket | 40% a share of 5% to 15% of their cash; 25% nothing; 25% you are noticed and run; 10% you are caught and lose all your own cash. They are told in every case |
| Poach a cook | 30%, plus 40% times your style over theirs over 10, plus 20% times your street over theirs over 99, held between 5% and 80%. You need a stand and room for another cook |
| Bribe the inspector | You put down $1,500 now; overnight the bribe is rolled at $150 to $1,500 and the rest comes back. If the cook is not covered by a permit she is closed for good |
| Tip off the police | 55% a fine of 8% of their cash, at least $100 and never more than they have; otherwise it is a hoax and they are told who sent it |
| Sabotage a stand | 50% their stand is lost and their business is poor (half the night's takings) for 72 hours; 35% it fizzles; 15% it backfires and costs you a style item (never below the first). It needs a stand to wreck |

### Winning, going broke and the round

Buy the diner for $1,000,000 with the tenth style item and no cooks, and the round ends with you as its winner. With
the nine style items before it that comes to about $1.8 million, and a vendor with twenty cooks takes in roughly $55,000
a night, so the diner is a prize for a strong vendor in the last week or two of a long round, not for a short one. The
round also ends at the end of the 28th of a month (UTC), but never before it has run 14 days, and then the best worth
wins. A vendor with under $60, no stand and no
cooks is out; they may start again once, with protection. A vendor who stays away for 14 days is deleted.

There are no alliances and no aid between vendors; players may write to each other.

### The back-room casino

With the `casino` module installed (it needs RealmForge 0.6 or later, and this game turns it on in its `modules` section),
a vendor has a casino page with six games against the house: blackjack, dice blackjack, craps, roulette, slots and a dice
duel. Each game costs 5 minutes of the evening, taken when it starts; the moves that follow in blackjack, dice blackjack
and the duel cost nothing more. The top bet is 2.5% of the vendor's cash, rounded down, so a vendor with under $40 has
nothing to bet and the tables are closed to them. Bets and winnings are cash and nothing else. Every game leaves the
house ahead in the long run, from about 1.4% in craps to 5.7% in slots; the module's
[README](../../../modules/empire/casino/README.md) gives the rules, the pay and the edge of each.

### Pages

The **Vendor** page holds the report since your last visit, tonight's clock, your stand, your cooks and the news. The
**Street work** page holds every action, with what it costs in minutes and cash, a list of what waits for tonight, and
what happened when you last acted. The engine's Diplomacy and Notes pages are on; War, Plans and the Market are not
part of this game.

### Looks and pictures

The game has two colour themes: **Lantern** (dusk indigo and lamp amber, the default) and **Daylight** (cream and
chili red, with every text colour at 4.5:1 contrast or better); players pick one on the Preferences page. It has its own pictures, generated by Dragonsys from the prompts in
[docs/images/cornerkings.md](../../../docs/images/cornerkings.md): a logo, a banner over the front page, the
browser tab's icon, and a small picture beside cash and health permits. They sit beside the names and never replace
them. The engine has no place for pictures of the style items, the cooks or the actions yet, so those show their names
alone.

### In the admin's player editor

A gamemaster or administrator who opens a vendor in the admin's player editor finds the vendor's own state beside the
standard fields (cash, health permits, turns). Every field keeps to the `corner` limits, and nothing here changes the cash.

- **Stand** group: the stand's **street** (0 for no stand, up to the number of streets, 99) and the **style items owned**
  (1 up to the last item, 10). Setting a street also moves where the vendor stands.
- **Cooks** group: the **cooks hired today** (0 up to the day's limit, 4) and the **number of cooks** (0 up to 20). A higher
  number adds cooks without dice at the middle rate (360 an hour) and the shorter working day (8 hours), each with a name from the list that the vendor does not
  have yet; a lower number lets the last cooks go. Adding a cook is not a hire.
- One group for each cook (**Cook 1**, **Cook 2** and so on): her **name** (letters and apostrophes, up to 24), her **rate**
  an hour (within the rate bounds, 250 to 480) and her **hours** a day (within the hours the cooks may work, 8 to 10).

The log of what rivals did since the last night is not editable; the night's run clears it.

## Computer players

The server can run computer vendors here, from the `computer` section of `config.php`.
`src/CornerKingsStrategy.php` plays them the way a vendor plays a street:

- A computer vendor reads its own cart (its street, its style items, its cooks and the hires it has made today) and asks
  the game only for what it can pay and what the game allows, so it never tries a stand it cannot afford, a style item it
  owns, or a hire without a stand or past the day's four.
- A new vendor sets up the dearest stand that still leaves the price of a few permits, then starts hiring. After a rival
  wrecks its stand it sets one up again where it stood, or higher if a twelfth of what it is worth buys a better street
  and its cash reaches. Once it has a stand it moves
  only to a better street, and only when the move costs under a twelfth of what it is worth (less what its old stand
  sells back for) and the cooks it then wins in fewer tries save the minutes of moving within a few evenings. A vendor
  with all twenty cooks stays put.
- It buys health permits for every cook, plus as many to spare as it may still hire today. Once it has a stand, it buys
  the next style item when the cash is there (never once it owns them all) and hires with as many tries as a cook's chance calls for. Once it
  has a stand and room for another cook, it poaches from any rival that has cooks, in the same evening step as its hires.
  It poaches before hiring when a poach is as likely to win a cook as a hire, and after hiring otherwise, since the day's
  hires do not limit poaching.
- A raider does the most rival tricks and a trader a few; a builder or a turtle only poaches. The others look a rival up,
  then rob it, tip off the police, sabotage its stand or bribe the inspector against one of its cooks, by what each is
  worth. It reads a rival from the rankings, which show its worth and its cooks, so it takes a rival's cash to be its worth
  less what its cooks ask (a little high for a rival that has built much, since its stand and style are in its worth). It
  picks a pocket only when it has little to lose, since a thief who is caught loses all its cash. It sabotages only a
  rival that has cooks, and only when it can afford it. It bribes the inspector against the last cook of the rival with
  the most cooks, because a rival that kept few permits has probably left her uncovered (the rankings do not show a
  rival's permits). Computer vendors keep a permit for every cook, so a bribe against one of them always fails; it only
  works on a vendor that skimped.
- It never dines at The Golden Griddle, so a computer vendor cannot end the round, and it never lets a cook go: a cook
  costs nothing, and only the diner would need her gone.

Their names are street-food names.

## Based on PimpWars

Corner Kings is based on **PimpWars**, the BBS door game written by Paul J. Martino and published by Ahpah Software in
1990 (PimpWars II followed in 1994, and James Coyle of Mystic BBS kept later versions going). Like it, Corner Kings is
a small daily business war played against an evening clock: a place on a street corner, ten style items that decide
who will work for you, workers who earn overnight, dirty tricks against rivals, and buying a famous restaurant to win.
Corner Kings moves it to rival street-food vendors.

It is a clean-room remake. Its rules follow the original's mechanics; every name, line of text and number is new, and
nothing is copied from the original game or its files. PimpWars belongs to its authors; this project is not affiliated
with or endorsed by Paul J. Martino, Ahpah Software or James Coyle.

## State

This is version 0.2.1, tagged `cornerkings-v0.2.1`. It runs on RealmForge 0.6, 0.7, 0.8 and 0.9. Version 0.2.0 had
dropped 0.6, which the first release took; 0.2.1 takes it again and adds 0.9. The checks pass on RealmForge 0.6.0, 0.7.0,
0.8.0 and the 0.9 development version. Since 0.1.0 the Daylight theme's colours reach 4.5:1 contrast, and the founding
page, the notes and the home page use street words where the engine would say "realm". The game lives in `config.php` and
its class. Six computer vendors have played it through simulated rounds (the prices, the diner and the score were tuned
against those), but no one has played it with people yet, so the numbers may still change. The casino of the original
is not in this package: it is the shared `casino` module (`modules/empire/casino`), which this game turns on with its
`modules.casino` entry (see "The back-room casino"). The design is in RealmForge's
[plan](https://github.com/Dragonsys/realmforge/blob/dev/docs/REALMFORGE_PLAN.md).

## Installing

1. Check that your RealmForge version is one the manifest's `engine` takes
   (`^0.6 || ^0.7 || ^0.8 || ^0.9`: 0.6.x to 0.9.x).
2. Copy this folder to `rulesets/cornerkings/` on your server. On RealmForge 0.6 with its tested-version check on, first
   add the entry from this release's notes to `config/rulesets.php`; 0.7 and later keep no such list.
3. Install a new server with it, or switch to it on the admin panel's **Ruleset** page between rounds.

RealmForge's [RULESETS.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/RULESETS.md) describes the package
format and every config section.

## Files

| File | What it holds |
|------|---------------|
| `ruleset.json` | The manifest: key, name, tagline, version, family, engine range, author, license, and its class |
| `config.php` | Every game number: the clock, the actions' minutes, the casino's entry in `modules`, the two themes, the pictures, and the `corner` section with the prices, the odds and the cooks' names |
| `src/CornerKingsRuleset.php` | The rules of its own: stands, style, permits, hiring and letting go, the night's takings, theft, poaching, the inspector, the police, sabotage, looking up and buying the diner, the daily-profit score, going broke, and a check of the `corner` section |
| `src/CornerKingsStrategy.php` | How a computer vendor plays: the stand, permits, style, hiring and the rival actions |
| `lang/en.php` | The game's wording, with its words for the casino page |
| `views/empire/show.php` | The Vendor page |
| `views/empire/actions-actions.php` | The Street work page |
| `assets/` | The pictures: `logo.webp`, `banner.webp`, `favicon.png` and the two resources' icons |
| `README.md` | This page |

## License

[Creative Commons BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/) or any later version, like the
rest of this repository: free to share and adapt, not for commercial use. All names and text are new.
