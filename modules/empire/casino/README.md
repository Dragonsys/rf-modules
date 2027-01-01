# Casino

*Six games of chance for empire games, all played against the house: blackjack, dice blackjack, craps, roulette, slots
and a push-your-luck dice duel.*

| | |
|---|---|
| Name | `casino` |
| Version | 0.2.2-dev (0.2.1 is the latest release) |
| Module API | 2 |
| Category | Economy (the group it sits in on the admin's Modules page) |
| Engine | RealmForge 0.6 or later |
| Families | empire |
| Rulesets | all (`*`), but it loads only where the ruleset has a `modules.casino` entry |
| License | CC BY-NC-SA 4.0 or later |

## What it does

A player opens the casino's page, `/m/casino`, picks a game, sets a bet and plays. The bet is in whatever resource the
ruleset names for the casino, and the ruleset also decides the top bet and what a game costs in turns (see "What a game
needs"). Every game has the house ahead in the long run, as it should: the table below gives each one's edge, and the
numbers come from `tests/empire/casino.php`, which works them out exactly or measures them over many seeded games.

| Game | How it plays | A win pays | House edge |
|------|--------------|------------|------------|
| Blackjack | Hit or stand against the house, from a fresh deck of 52 each hand | 1 to 1, and 3 to 2 for a blackjack | about 2% |
| Dice blackjack | The same with dice: roll or hold, aiming for 21 | 9 to 10 | 1.55% |
| Craps | The pass line, played out in one go | 1 to 1 | 1.41% |
| Roulette | An American wheel (0 and 00) and eight kinds of bet | 1 to 1 up to 35 to 1 | 5.26% |
| Slots | Three reels of 20 stops | 2 to 200 times the bet, by what lines up | 5.68% |
| Dice duel | Roll on to beat the house's hidden total without rolling a 1 | 1 to 1 | 2.01% |

A tie in blackjack, dice blackjack or the duel gives the bet back.

**Blackjack.** The player and the house are each dealt two cards, the house's second face down, from a full deck of 52
that is shuffled for every hand, so there is nothing to count. An ace and a ten or a face card dealt together is a
blackjack and pays 3 to 2; two blackjacks tie, and one for the house takes the bet at once (the house looks at its hole
card before play goes on). Otherwise the player hits (takes a card) or stands. Going over 21 loses, and reaching exactly 21
stands by itself. The house then turns its card over and draws until it has 17, and it stands on every 17, soft ones too.
A higher total wins, a house that goes over loses, and equal totals tie. There is no doubling, splitting or insurance. The
best hit-or-stand play leaves the house about 2% ahead.

**Dice blackjack.** The player rolls two dice and may roll one more at a time to get closer to 21, or hold. Going over 21
loses; 21 holds by itself. When the player holds, the house rolls two dice and goes on rolling one at a time until it has
18 or more, and then the higher total wins, a house that goes over loses and equal totals tie. Dice never run out the way
a deck does, so the house gets its edge from the pay: a win pays 9 to 10 (the stake and 0.9 times it), rounded down to a
whole unit. The best play is to hold from 19; it leaves the house ahead by 1.55%.

**Craps.** One bet, the pass line, and the whole game is played out when the player presses the button, so there is no
state between rolls. The first roll of two dice wins on 7 or 11 and loses on 2, 3 or 12. Any other total is the point, and
the dice are rolled until the point comes up again (a win) or a 7 does (a loss). The page tells every roll. The pass line
wins 244 times in 495, so the house is ahead by 7 in 495.

**Roulette.** The wheel has 38 pockets, 1 to 36 and a 0 and a 00. One bet, one spin, of eight kinds:

| Bet | What it covers | Pays |
|-----|----------------|------|
| Single number | one of 0, 00, 1 to 36 | 35 to 1 |
| Split | two numbers that touch, side by side or one above the other (57 of them, from 1 to 36) | 17 to 1 |
| Street | a row of three: 1 to 3, 4 to 6 and so on up to 34 to 36 | 11 to 1 |
| Corner | four numbers around one point (22 of them) | 8 to 1 |
| Dozen | 1 to 12, 13 to 24 or 25 to 36 | 2 to 1 |
| Column | the numbers 1, 4, 7 ... 34, or 2, 5, 8 ... 35, or 3, 6, 9 ... 36 | 2 to 1 |
| Red or black | the eighteen of a colour | 1 to 1 |
| Odd or even | the eighteen odd or even numbers | 1 to 1 |

The 0 and the 00 are green, neither odd nor even, and in no dozen or column, so they take every bet but a single number.
Each bet pays what its numbers would pay on a wheel with 36 pockets, so each returns 36 stakes in 38 on average and the
house is ahead by 2 in 38, 5.26%, whatever the bet.

**Slots.** Three reels, each the same strip of 20 stops: six cherries, five lemons, four plums, two bells, two stars and
a crown. Three of a kind pays by its symbol, and exactly two cherries pay 2 times; nothing else pays. A win is that many
times the bet in all, so the bet is not returned on top.

| Three of a kind | Pays |
|-----------------|------|
| cherries | 7 times |
| lemons | 10 times |
| plums | 15 times |
| bells | 25 times |
| stars | 50 times |
| crowns | 200 times |
| exactly two cherries | 2 times |

Of the 8,000 ways the reels can stop, the table returns 94.325% of what is bet, so the house is ahead by 5.675%.

**Dice duel.** Before the player rolls anything, the house rolls out of sight: a die at a time, adding each roll to its
total, until it has 10 or more, or until it rolls a 1 and goes bust. The player then rolls the same way and must roll at
least once. A 1 busts the player and loses; any other roll adds to the total, and the player may hold after any roll. The
house's total is turned over: if it busted, or the player's total is higher, the player wins 1 to 1, equal totals tie and
a lower total loses. The best play holds from 13 and leaves the house ahead by 2.01%.

**How a game goes on.** Craps, roulette and slots (and a blackjack on the deal) are over in the move that starts them,
and pay once, for what comes back less the bet. In blackjack, dice blackjack and the duel, the bet is taken from the
player at the deal, so it cannot be spent in the meantime, and the game waits for the player's next move: hit or stand,
roll or hold. What the player must not see, the cards left in the deck and the house's hole card or hidden total, is kept
by the host between moves (`Play::keep()`) and never reaches the page. A player has one game on the table at a time and starts another when
it is over. A game left open keeps its bet on the table, and nothing times it out. The moves that follow the first cost
no turns and take no new bet, and a move that does not fit the game (a hold before the first roll of the duel, say) is
refused and changes nothing.

The page lists the player's latest games with what each one came to, and every game is a line in the module's own
table (`mod_casino_games`): the bet, how it went and what came back.

## What a game needs

The module runs only in a game whose ruleset gives it limits, in its `modules` section (RealmForge's
[MODULES.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/MODULES.md)). It sets
`needs_ruleset_entry`, so where the ruleset has no `modules.casino` entry it doesn't load at all: no menu link and no
page. `cornerkings` has one:

```php
'modules' => [
    'casino' => ['resource' => 'cash', 'max_stake_share' => 0.025, 'turns' => 5],
],
```

- `resource` is what a bet is made and paid in.
- `max_stake` and `max_stake_share` cap a bet: the most it may be, and the most as a share of what the player holds (the
  lower of the two applies). Corner Kings' 0.025 is 2.5% of a vendor's cash, rounded down, so a vendor with under 40 cash
  has a top bet of 0 and the casino is closed to them. With neither, only what the player holds limits a bet.
- `turns` is what starting a game costs, a number or a range. On a game that counts its turns in minutes, as Corner Kings
  does, 5 turns are 5 minutes. The moves after a game's first cost none, and the turns are taken back with the bet if the
  game is refused.
- `daily` is optional and counts every move, a hit or a roll as well as the first one, so a ruleset that sets it should
  allow for hands that go on for several moves. Corner Kings sets none, since its minutes are the limit.
- `allow` can be left out: the casino changes only the resource of its bets, and posts no notices and uses no pools.

A ruleset may reword three lines of the page in its language file, and the module falls back to plain words without them:
`casino.title` (the heading), `casino.intro` (the opening paragraph) and `casino.cost` (what a game costs, with the
number as `{cost}`). Corner Kings words all three in the voice of its street.

## Settings

On the admin panel's **Modules** page, one switch for each game: `blackjack`, `dicejack`, `craps`, `roulette`, `slots` and
`duel`, all on by default. A game switched off cannot be started and is left off the page, but a game already on the table
can still be finished.

## State

This is version 0.2.1, released on 2027-01-01 and tagged `casino-v0.2.1`. It changes only the `engine` range, to
`^0.6 || ^0.7 || ^0.8 || ^0.9`: version 0.2.0 had dropped RealmForge 0.6, and this one takes it again and adds 0.9. It is
tested on RealmForge 0.6, 0.7 and 0.8, and on 0.9 from RealmForge's dev branch. Its checks are in
`tests/empire/casino.php`: each game's rules worked out by hand with known dice, every game's house edge, and the module
in a game of Corner Kings on a test database.

## Installing

1. It needs RealmForge 0.6 or later (module API 2) and a ruleset with a `modules.casino` entry.
2. Copy this folder to `modules/casino/` on your server (without the `empire` folder it sits in here).
3. On RealmForge 0.6, if its tested-version check is on, add the entry from the release's notes to
   `config/modules.php` first; RealmForge 0.7 and later need no entry.
4. On the admin panel's **Modules** page, **Install** it, then **Switch on**.

From RealmForge 0.7 the module's own `module.json` decides whether it fits: the module is offered when its engine range
(`^0.6 || ^0.7 || ^0.8 || ^0.9`) takes your RealmForge and its game families and rulesets match your game, with no
list of tested versions to keep. RealmForge 0.6 reads no engine range and keeps that list (step 3).

To upgrade, replace the folder with the new version's files and choose **Upgrade** on the Modules page. Removing the
module offers to keep its table (`mod_casino_games`) and the games it holds for players, so installing it again finds
them.

## Files

| File | What it holds |
|------|---------------|
| `module.json` | The manifest: name, title, version, category, API, class, families, rulesets, hooks and settings |
| `Casino.php` | The module's class: starting a game and making its moves through the host, the menu link and the page |
| `Rules.php` | What the games share, with no database: the list of games, the dice, what a stake and a payout are, the shape of a turn |
| `Game.php` | The base every game extends: its name, rules, bets, moves and table |
| `Blackjack.php`, `DiceBlackjack.php`, `Craps.php`, `Roulette.php`, `Slots.php`, `Duel.php` | One game each: its rules and nothing else |
| `migrations/0001_casino.sql` | Its table: the games |
| `views/casino.php` | The page's template |
| `assets/` | The pictures: the banner across the top and one for each game's card, generated by Dragonsys (the prompts are in `docs/images/modules.md`) |
| `README.md` | This page |

## License

[Creative Commons BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/) or any later version, like the
rest of this repository: free to share and adapt, not for commercial use. The author is Dragonsys. All names and text
are new.
