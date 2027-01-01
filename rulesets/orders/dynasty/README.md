# Once A Day Dynasty

*Write your orders, seal them, and see who holds the holdfasts when the day is settled.*

| | |
|---|---|
| Key | `dynasty` |
| Version | 0.1.2-dev (0.1.1 is the latest release) |
| Family | orders |
| Engine | RealmForge `^0.7 \|\| ^0.8 \|\| ^0.9` |
| Turn model | One turn a day, every order settled at 20:00 UTC |
| License | CC BY-NC-SA 4.0 or later |

## The game

Five dynasties, Arvel, Corrin, Deshane, Morwen and Talreth, fight over the provinces of a kingdom whose crown has gone
missing. Each dynasty is a seat, and each starts with a banner on every one of its three home holdfasts. Once a day it
writes a sealed order for every banner it has: hold, move one step, or support a neighbouring banner, even another
dynasty's. Nobody sees anyone else's orders, and at 20:00 UTC all of them are settled together, so logging in first
gains nothing and logging in last loses nothing. A banner that is pushed out of its province may fall back to one of up
to three places written in advance.

The kingdom is a map of 52 provinces of plain, forest, hill and marsh, with five mountains nobody can enter and no sea.
Each dynasty holds a corner of it, and the corners are alike: the same three homes on the same kinds of ground, and
no two dynasties' homes closer than four steps. Between every two neighbours lies a neutral holdfast, two steps from a
home on each side, and two more sit at the middle of the kingdom.

Twenty-two provinces are holdfasts: the fifteen homes and seven neutral ones. When a seat is left empty, its three homes
stay on the map but drop out of play, so nobody can claim them. After the banners move, whoever stands on a holdfast in
play claims it, and the claim holds until a rival's banner stands there, so a banner can march on and leave its claim
behind. A dynasty scores one point for each holdfast it claims. The claims are public: the map tints each claimed
holdfast in its dynasty's colour, even one out of your sight, so a holdfast taken behind your back still shows its new
holder.

Holdfasts pay for banners, and the count is kept every fourth turn. After the movement of turns 4, 8, 12 and so on, a
dynasty's banners are set against the holdfasts it claims. With fewer banners than holdfasts it may raise the difference
in the next turn: a `raise` order, written by one of its banners, names one of its home holdfasts that is still
claimed and empty once the banners have moved (so a banner may march off it in the same turn), and a new banner stands
there. With more banners than holdfasts it must send the extra home with a `disband` order, which removes the banner
that carries it. Whatever it fails to disband is removed for it, in order of
the province keys, and no dice are rolled anywhere.

The first dynasty to claim enough of the holdfasts in play takes the crown at once: more than three-fifths of them
with two or three seats taken, and more than half with four or five, since a crowded kingdom is claimed early and the
rest has to be won from rivals. That's 8 with two seats taken, 10 with three, 10 with four and 12 with all five. Nobody
can take it while fewer than two dynasties are in play, so a dynasty alone in a round can't win it. If nobody takes the
crown, the round's end date decides, and the dynasty with the most holdfasts leads the standings. A dynasty that sends no orders for three turns goes dormant,
and one that stays silent for ten turns more is out. A dynasty that has lost every banner and every holdfast is out at
once, since it could never raise another banner.

Empty seats can be filled by computer players, which the admin adds on the Computer players page. They take a free seat
the way a person does and write their sealed orders before the turn is settled. They head for the neutral holdfasts and
the two at the middle, and after a reckoning they raise or disband the banners they owe.

## Based on Diplomacy

Once A Day Dynasty takes its central idea from **Diplomacy**, the board game Allan B. Calhamer designed in the 1950s,
now owned by Hasbro and published under its Avalon Hill name. The idea is that every player writes orders in secret
and all of them are carried out at the same moment, so strength and deals decide a clash, not speed.

It is a clean-room design, not a remake. Its map, its rules beyond holding, moving and supporting, and every name,
line and number are new, and nothing is copied from the board game or its rulebook. Diplomacy belongs to its owners;
this project is not affiliated with or endorsed by them.

## State

This is version 0.1.1, tagged `dynasty-v0.1.1`. The game plays through, turn by turn, on RealmForge 0.7, 0.8 and 0.9, and
not on 0.6, since the Orders family arrived with 0.7. Version 0.1.1 adds 0.9 to the range of 0.1.0, the first release,
and the checks pass on RealmForge 0.7.0, 0.8.0 and the 0.9 development version. What plays is the claims, the
reckoning every fourth turn, raising and disbanding banners, the score and the crown. The config holds the turn
schedule, the map, the banner, the five seats and the orders, `src/DynastyRuleset.php` holds the rules of the
holdfasts, and `tests/orders/dynasty.php` checks them, down to a few turns played on a test database. The game has two
colour themes, **Parchment** (ink on a pale map, the default) and **Candlelight** (the war table after dark), and its
own pictures, generated by Dragonsys from the prompts in [docs/images/dynasty.md](../../../docs/images/dynasty.md): a
logo, a banner over the front page, the browser tab's icon, the banner unit and a tile for each of the five terrains.

One thing a player will notice: an order belongs to a banner, so a `raise` has to be written by one of the dynasty's own
banners, and that banner holds its place for the turn (it may still list places to fall back to). A dynasty with no
banners left cannot raise any.

Computer players use the engine's own strategy for the Orders family, steered by the `computer` section of the config,
and `src/DynastyStrategy.php` adds what that strategy can't aim by itself: the raises and disbands a reckoning leaves owed.
They go after every holdfast their dynasty doesn't claim yet, the two at the middle most, and guard their own when a
rival comes near. In test rounds they take holdfasts from each other and from a player who seldom sends orders, and a
round with only computer players often ends in a crown, though a careful player still beats them most of the time.

The family's design is in RealmForge's
[ORDERS_PLAN.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/ORDERS_PLAN.md), and the game's first design is in
[issue #182](https://github.com/Dragonsys/rf-modules/issues/182).

## Installing

The steps are the same as for every ruleset: check that the engine version falls inside the manifest's `engine` range
(`^0.7 || ^0.8 || ^0.9`), copy this folder to `rulesets/dynasty/` on your server, and install a new server with it, or switch to
it on the admin panel's **Ruleset** page between rounds.

## Files

| File | What it holds |
|------|---------------|
| `ruleset.json` | The manifest: key, name, tagline, version, family, engine range, author, license and the class |
| `config.php` | Every game number (turns, the map of 52 provinces, the banner, the five seats, the orders, idle and reports), the hints for computer players, the two themes and the pictures |
| `src/DynastyRuleset.php` | The rules of the holdfasts: claims, the reckoning, raising and disbanding, the score and the win |
| `src/DynastyStrategy.php` | How computer players play: the engine's strategy, plus the raises and disbands they owe |
| `lang/en.php` | The wording: dynasties and banners, the province names, the refusals, the news, the report notes and the themes |
| `assets/` | The pictures: `logo.webp`, `banner.webp`, `favicon.png`, the banner unit and the five terrain tiles |
| `README.md` | This page |

A dynasty keeps its own values in its side's state: its `claims` (the holdfasts it claims) and what it `owed`
at the last reckoning (`raise` and `disband`). A dynasty's home holdfasts are the places its seat starts on, and the class
lists the seven neutral ones.

## License

[Creative Commons BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/) or any later version, like the
rest of this repository: free to share and adapt, not for commercial use. All names and text are new.
