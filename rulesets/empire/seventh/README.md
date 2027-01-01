# Seventh Day

*Rise as a young god, win followers with miracles, and be the last one still worshipped.*

| | |
|---|---|
| Key | `seventh` |
| Version | 0.1.3-dev (0.1.2 is the latest release) |
| Family | empire |
| Engine | RealmForge `^0.7 \|\| ^0.8 \|\| ^0.9` |
| Turn model | Daily turns |
| License | CC BY-NC-SA 4.0 or later |

## The game

An optional, lighter game. Every player is a young god on a newly made world, and followers are everything: they are
your strength and your score. Spend each day's actions resting to gather energy, learning greater miracles as your
following grows, working miracles on your enemies to win their followers over, making allies and showing respect to gods
stronger than you. A god with almost no followers can be banished, and a god with none can be ended for good. When only
two gods remain, or the round's end date is near, a final battle between two gods decides which of them the world
worships.

### A day of a god

A god has 10 actions a day. At 00:00 UTC every day it gets exactly 10 fresh ones, and any left over are lost: nothing is
saved. Every action costs one. The night's run at the same hour has little to do, since there is no economy to tick. It
starts the day and, when the time comes, fights the final battle. A new god starts with 250 followers, 100 energy,
1 respect and no miracles.

| Resource | What it is |
|----------|------------|
| Followers | Your strength and your **score**. Most of what a god does moves followers from one god to another |
| Energy | The cost of a miracle. It holds at most 100 and comes back by letting time pass |
| Respect | What other gods give you by bowing to you. It adds to your strength |

A god's **strength** is its followers, times 1 plus 2% for each respect and 4% for each miracle it has devised. Strength
decides a banishing and the final battle.

The rankings show respect, miracles and followers, plus the day of the final battle a god is on (0 for a god that is
not in one), and leave out the engine's Land and Population columns (`rankings.hide`, RealmForge 0.5.0).

### The actions

All of them are on one page, the Heavens.

| Action | What it does |
|--------|--------------|
| Let time pass | Followers grow by 2% to 4% and 10 more; energy rises by 25, up to 100 |
| Devise a new miracle | Learn the next of 25 miracles (below) when your followers allow; or forget your greatest if they have fallen |
| Work a miracle | Turn a miracle you know on an enemy you named: it takes followers from them, and some come over to you; costs energy |
| Declare an enemy | Name a god your enemy, and the world hears of it |
| Declare an ally | Name a god your ally; you are allies when each has named the other |
| Work with your ally | Both of you gain 3% of your own followers; once a day for the two of you |
| Show respect | Bow to a stronger god: it gains respect, you gain followers and its miracles cannot touch you for a day |
| Banish a god | Send a god with fewer than 100 followers away, or be cast into Hell yourself |
| End a god | Put an end to a god with no followers, or be cast into Hell yourself |

**Miracles.** There are 25, learned strictly in order from the cool breeze (tier 1) to the everlasting dawn (tier 25).
Tier n needs 100 times n squared followers: 100 for the first, 400 for the second, 62,500 for the last. If your
followers are under half of the most you have had, devising does the opposite: you forget your greatest miracle (and the
count of your best starts again from what you have). To work a miracle you need the miracle, an enemy you named, and
energy: 5 plus 2 for each tier. Its power is the tier times the square root of your followers, times a roll from 0.8 to
1.2. The enemy loses that many followers, never below none, and you gain a share of what it lost: 25% plus 1% for each
tier. A god a miracle leaves with no followers is **struck down**: it is out of play and may start again.

**Enemies and allies.** You may name up to 10 enemies, and miracles work only on them; they are told that you named them.
An enemy and an ally cannot be the same god. You have one ally at a time, and naming a new one replaces the old. You can
work with an ally only when each of you has named the other, and only once a day for the two of you.

**Respect.** You may bow to a god with more followers than you, unless you named it your enemy. It gains 1 respect, you
gain 2% of your followers, and for 24 hours that god cannot work a miracle on you (it may still do everything else).
You cannot bow to the same god again until those 24 hours are over.

**Banishing and ending.** Banish a god with 1 to 99 followers: you win if a roll falls under your strength divided by
both gods' strengths (kept between 5% and 95%); the god is left with none and you gain 25% to 50% of what it had. If you
lose, you are cast into Hell: out of play, and may start again with 1,000 followers. Ending a god needs it to have no
followers: it works 75% of the time, and the god is struck down for good, never to start again; otherwise you go to Hell.

### Going down, and the final battle

A god **struck down** may start again from its page with 100 followers and 1 respect, keeping its energy, its miracles,
its enemies and its ally. A god **cast into Hell** may start again with 1,000 followers instead. A god may start again
up to 1,000 times in a round (`defeat.restart.max`), which is as good as no limit, and it has no protection afterwards.
A god that was **ended** cannot start again, and RealmForge 0.7 does not offer it a restart at all. A god that has
not played for 14 days is struck down.

When only two gods are left in play, a **final battle** begins and runs for 3 days, one day for each daily run. Each day
both gods lose followers, the weaker more: each loses 25% times 2 times the other's share of both strengths, times a
roll from 0.9 to 1.1, of its followers (at least one). It ends early if a god runs out of followers. The god with more
followers left wins the round (then the one with more respect, then the older), and it is announced to the whole round.
Both gods that fought it are marked **Finalist** in the round's final standings and in the Hall of Fame (RealmForge
0.7 shows the mark).
If a third god returns while a two-god battle is on, the battle is called off, unless the round is in its last days (see
below), when it goes on between the same two. One god left in play wins at once; if none is left, the round ends with no
winner.

A round with an end date does not wait for the gods to thin out. In its last 4 days (`round.end.days_left`, RealmForge
0.7) the engine looks at the round every day, however many gods are in play, and when more than two are the battle
begins at once between the **two strongest** (by the strength above; the lower id first when they are level). Once begun
it stays between those two, even if another god grows stronger meanwhile. The other gods are not in it. They keep their
followers and stay in play, and they may go on as they like, but no god outside the battle can work a miracle on, banish
or end a god in it, and the two in it cannot do those to anyone outside; the two may still strike each other. The daily
run is at midnight UTC, so the three days of the battle are over before the end date. If one of the
two leaves play while it goes on, it begins again between the two strongest that are left. A round with no end date has
no last days, and only the two-left rule starts the battle there.

A round closes to new gods once it has had 5 and fewer than 5 are left in play. Gods founded after day 3 of the round
start with 100 followers instead of 250, so a late arrival is not far behind an early one.

Beyond the allies described above, gods have no aid or land to share, though players may write to each other. The
engine's War, Market and Plans pages are not part of this game.

### Pages

The **God** page holds the report since your last visit, your day's actions and clock, your followers, energy and
respect, the miracles you know and the next one, the final battle if you are in it, and your news. The **Heavens** page
holds every action, with what it costs, and what happened when you last acted.

### Looks and pictures

The game has two colour themes: **Dawn** (deep violet and gold, the default) and **Morning** (ivory and violet);
players pick one on the Preferences page. It has its own pictures, generated by Dragonsys from the prompts in
[docs/images/seventh.md](../../../docs/images/seventh.md): a logo, a banner over the front page, the browser
tab's icon, and a small picture beside followers, energy and respect. They sit beside the names and never replace
them. The engine has no place for pictures of the miracles yet, so those show their names alone.

## Computer players

The server can run computer gods here, from the `computer` section of `config.php`. `src/SeventhStrategy.php` plays
every action a god has:

- A computer god reads its own state (its miracles and its peak, how many enemies it has named, its ally and the day it
  last worked with it, and which gods it has shown respect to) and asks the game only for what it allows. The target
  list carries each god's number, the one the game keeps its enemies and allies by, so it knows which rival is which
  and does not ask for the same thing twice.
- It devises the next miracle as soon as its followers pay for it, except while it is so far under its peak that devising
  would make it forget its best one, and rests when its energy is low.
- Gods pair off by their numbers, an odd number with the next (1 and 2, 3 and 4), so two computer gods name each other
  ally once and work together once a day, whatever their personalities. A god keeps working with the ally it named for
  as long as that god is in play. Once it has left, the god names the partner the numbers give it now, pairing with
  another god that has lost its twin. If a day's work is refused, the god it named has not named it back yet, and it
  waits for it. A god with an ally names no other, and does not work with it twice in a day.
- It names the strongest other god that is not its ally an enemy while it may name more, since a miracle needs one, and
  the next one it names is the strongest of the gods it has not named yet, so it never names the same god twice. It bows
  to each stronger god it has no quarrel with, leaving out its enemies and the gods whose respect still holds.
- It works its best miracle on an enemy when the strike is worth more than a rest, and holds back when it would waste
  energy or the enemy is already down to nothing. A strike on a god far smaller than itself, or one far too big to
  dent, is worth little, so the strong do not keep striking down the weak, who are left to grow. It works miracles only
  on the gods it knows it has named.
- It banishes a god with few followers when the odds are good, reading the other god's respect and miracles from the
  rankings. It ends a god with none only when a failure, which sends it to Hell with a thousand followers, would cost it
  little.
- While the final battle is on it leaves alone what the game would refuse. A god outside the battle aims no miracle,
  banishing or ending at either of the two fighting it, and a god in the battle aims them only at the other. It tells who
  is fighting from the day shown in the rankings, and the two in the battle keep striking each other. Everything else, such as
  bowing, naming enemies and allies, and resting, goes on as before.

A computer god never makes a play that could end the round. The round ends when two gods are left, so it plays a
banishing, an ending or a miracle that could strike a god down only while at least two more gods than that remain, which
means that a round of computer gods alone stops at three, and reaches the final battle only through the round's last days,
when the two strongest fight it. A miracle too weak to strike a god down is played whatever the count. A god that was ended for good may not start again, so its computer
player plays nothing from then on. Their names are the names of gods.

## Based on On The Seventh Day

Seventh Day is based on **On The Seventh Day**, the BBS door game written by Randy Schad and published by ArenaSoft in
1992. Like it, Seventh Day is a game of rival gods competing for followers: energy that rest restores, miracles learned
one after another as a following grows, allies and enemies, respect paid to stronger gods, banishing and ending the
weakest, and a final battle between the last two.

It is a clean-room remake. Its rules follow the original's mechanics; every name, miracle and line of text is
new, and nothing is copied from the original game or its files. On The Seventh Day belongs to its author; this
project is not affiliated with or endorsed by Randy Schad or ArenaSoft.

## State

This is version 0.1.2, tagged `seventh-v0.1.2`. The game lives in `config.php` and its class, and it runs on RealmForge
0.7, 0.8 and 0.9, not on 0.6: the final battle in the last days (`round.end.days_left`) arrived with 0.7. Version 0.1.2
adds 0.9 to the range of 0.1.1, and the checks pass on RealmForge 0.7.0, 0.8.0 and the 0.9 development version. Since
0.1.0, which ran only on an engine built from RealmForge's `dev` branch, a newcomer has its own news line ("A new god is
worshipped in the world") and the founding page, the notices and the home page use the game's own words (the heavens, a
god) wherever the engine would speak of a realm. Simulated rounds of six computer gods tuned the computer players: after
42 days the gods are still level (the best has about a fifth of all the followers), and the game refuses about one move
in thirty, none of them because of the final battle, which the gods outside it leave to the two fighting it. It hasn't
had a round with people yet, so the numbers may still change in a later release.

Where the engine does not reach, the game keeps its own books. An action sees only the two gods' states, never their
names or the engine's treaties, so enemies, allies, the day's safety and the day of a pair's last work are kept in each
god's own state, under a number the god is given the first time another god's action needs it. The target list
carries that number as `god` (a RealmForge 0.7 feature), which is how a computer god tells its enemies and its ally
apart; it says nothing else about a god. Since the books are kept that way, the page counts enemies and allies
rather than listing them, and the round's news says that a god named an enemy without saying which one (the god it
names is told). The final battle follows the engine's order of events: it first asks
the game who is left (after a fall, and every day in the round's last days), then runs the day. The design is in RealmForge's
[plan](https://github.com/Dragonsys/realmforge/blob/dev/docs/REALMFORGE_PLAN.md).

## Installing

1. Check that your RealmForge version is one the manifest's `engine` takes
   (`^0.7 || ^0.8 || ^0.9`: 0.7.x to 0.9.x).
2. Copy this folder to `rulesets/seventh/` on your server.
3. Install a new server with it, or switch to it on the admin panel's **Ruleset** page between rounds.

RealmForge's [RULESETS.md](https://github.com/Dragonsys/realmforge/blob/dev/docs/RULESETS.md) describes the package
format and every config section.

## Files

| File | What it holds |
|------|---------------|
| `ruleset.json` | The manifest: key, name, tagline, version, family, engine range, author, license, and its class |
| `config.php` | Every game number: the clock, the stores, the actions, the round, the two themes, the pictures, and the `seventh` section with the miracles' list and every number of the gods' own rules |
| `src/SeventhRuleset.php` | The rules of its own: resting, devising and forgetting, miracles, enemies and allies, working together, respect, banishing and ending, Hell, starting again, late joiners, the final battle, and a check of the `seventh` section |
| `src/SeventhStrategy.php` | How a computer god plays (computer gods are a RealmForge feature, and this ruleset needs 0.7 or later): devising, allies, enemies, respect, miracles, banishing and ending, never one that could end the round |
| `lang/en.php` | The game's wording, with the names of the 25 miracles |
| `views/empire/show.php` | The God page |
| `views/empire/actions-actions.php` | The Heavens page |
| `assets/` | The pictures: `logo.webp`, `banner.webp`, `favicon.png` and the three stores' icons |
| `README.md` | This page |

## License

[Creative Commons BY-NC-SA 4.0](https://creativecommons.org/licenses/by-nc-sa/4.0/) or any later version, like the
rest of this repository: free to share and adapt, not for commercial use. All names and text are new.
