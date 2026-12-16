# Corner Kings: images

What pictures the original had, which RealmForge slots Corner Kings is likely to use, and prompts to generate its own
pictures. The ruleset is not built yet (`config.php` holds only its turn model), so the prompts use provisional keys
taken from its README and RealmForge's plan.

## The original's pictures

**PimpWars** was a DOS text-mode door game.

- A title screen with art, credited in the v1.51 documentation to a named artist.
- A text-mode main menu (screenshot of v1.52).
- Whether it used ANSI art on other screens is unverified: the sources conflict.
- No RIP graphics found. Nothing found on PimpWars II or the later versions.

Sources:

- https://discmaster.textfiles.com/view/29207/synchro.net.tar/synchro.net/main/BBS/PW_151AL.ZIP/pimpwars.doc
- https://breakintochat.com/wiki/PimpWars

## Where RealmForge shows pictures

The ruleset has no keys yet, so the slots below are the ones I expect it to use. They are decided when it is built.

| Slot | Where the engine shows it | Keys |
|------|---------------------------|------|
| `logo` | In the header, before the game's name | none (one picture) |
| `banner` | Top of the front page and the Round page; plays the part of the original's title screen | none |
| `buildings` | Buildings table and queue | `stand`, `diner`, `casino` |
| `units` | Forces table, War page pickers, market goods | `cook` |
| `ops` | War page's books, reports and outcomes | `bribe`, `poach`, `steal`, `tipoff`, `sabotage` |
| `resources` | Stores, round pools, market goods | `cash`, `permit`, and the ten style items `apron`, `hat`, `knives`, `pot`, `bell`, `awning`, `lights`, `sign`, `cart`, `ladle` |

## Style

> Warm painted illustration with soft shapes and clean outlines, family friendly and a little cheeky. Palette: dusk
> indigo (#2a2540), lantern amber (#f2a93b), chili red (#c8402f), mint steam (#8fd4b4) and cream (#f5ead6). Light from
> a warm string-lamp glow on the left, cool evening blue behind. Original artwork, no text or lettering, no logos or
> watermarks, no borders. Icons on a transparent background, centred, one subject, a clear silhouette that still reads
> at 32-64 px.

No palette is set in the README, so I chose this one to fit an evening street-food market. Sizes: generate icons square
(1024 x 1024) and scale them down to 256 x 256; the logo square, scaled to 512; the banner 3:1, scaled to 2400 x 800.
The engine's limits are 512 KB and 1024 px a side (2400 for the banner), at most 300 images.

## Prompts

The keys are provisional, and the file names follow the ruleset's keys once it is built.

### `logo.webp` — Logo (slot `logo`)

A round-topped food-cart awning with a crown resting on its peak, above a steaming pot. One bold emblem, flat shapes,
centred on a transparent background.

### `banner.webp` — Banner (slot `banner`)

A wide evening city street with a row of street-food stands under strings of lamps: steaming grills, paper lanterns, a
rolling cart with a striped awning. Cooks and customers as small silhouettes. Warm glow on the left, a quiet dark area
on the right for the page's text. 3:1 landscape.

**Places**

### `building-stand.webp` — Street stand (slot `buildings`, key `stand`)

A small street-food stand on a corner: a striped awning, a wooden counter with a few steaming pots, a hanging paper
lantern and a blank signboard.

### `building-diner.webp` — The famous diner (slot `buildings`, key `diner`)

A grand old roadside diner with a curved chrome front, a big round window, a glowing blank sign on a pole and a row of
red stools visible inside. The goal of the whole game, so make it look special.

### `building-casino.webp` — Casino (slot `buildings`, key `casino`)

A cheerful back-street casino front: a velvet-red door under a bulb-lit arch, a stack of giant playing chips as a
pillar on each side, and a spinning wheel above the door.

**Cooks**

### `unit-cook.webp` — Cook (slot `units`, key `cook`)

A friendly street cook seen from the front in a white apron and a paper hat, holding a sizzling pan in one hand and a
ladle in the other, smiling.

**Dirty tricks (kept cartoonish and family friendly)**

### `op-bribe.webp` — Bribe the inspector (slot `ops`, key `bribe`)

A health inspector's clipboard with a tick on it, and a small envelope with a coin peeking out of it tucked under the
clipboard's clip.

### `op-poach.webp` — Poach a cook (slot `ops`, key `poach`)

A paper chef's hat lifted off a stand's counter by a long fishing hook on a line, with a little curl of delicious
steam following it.

### `op-steal.webp` — Steal cash (slot `ops`, key `steal`)

A tip jar with a hand in a striped glove reaching in from the side and pulling out one fat coin, a few coins spilling.

### `op-tipoff.webp` — Tip off the police (slot `ops`, key `tipoff`)

A black telephone handset with a small police badge floating beside it and two question-mark sparks, as a tip-off.

### `op-sabotage.webp` — Sabotage a stand (slot `ops`, key `sabotage`)

A street-food stand's umbrella and awning gently toppling sideways, with a spilled pot and a puff of flour, played as
a silly mishap and not a disaster.

**Cash, permits and style**

### `resource-cash.webp` — Cash (slot `resources`, key `cash`)

A neat stack of banknotes tied with a bit of string, with three bright coins in front.

### `resource-permit.webp` — Health permit (slot `resources`, key `permit`)

A small cream certificate card with a green tick and a wax-like round seal, a corner curling.

### `resource-apron.webp` — Apron (slot `resources`, key `apron`)

A plain cream cook's apron with one pocket and a mustard stain, folded neatly. The first style item, the most modest.

### `resource-hat.webp` — Chef's hat (slot `resources`, key `hat`)

A tall white chef's hat with soft pleats, slightly tilted.

### `resource-knives.webp` — Knife roll (slot `resources`, key `knives`)

A canvas knife roll half unrolled to show three bright kitchen knives in their slots, tied with a leather strap.

### `resource-pot.webp` — Copper pot (slot `resources`, key `pot`)

A polished copper stockpot with a lid, two handles and steam curling from under the lid.

### `resource-bell.webp` — Brass bell (slot `resources`, key `bell`)

A shiny brass service bell on a small wooden base with a round button on top, one bright gleam.

### `resource-awning.webp` — Striped awning (slot `resources`, key `awning`)

A curved scalloped awning in chili red and cream stripes, shown on its own with two thin poles.

### `resource-lights.webp` — String lights (slot `resources`, key `lights`)

A loop of warm bulbs on a sagging string, each with a soft amber glow, and a little bow where the string ends.

### `resource-sign.webp` — Neon sign (slot `resources`, key `sign`)

A glowing neon outline of a steaming bowl, in mint and pink tubes, on a dark backing plate. No letters.

### `resource-cart.webp` — Silver cart (slot `resources`, key `cart`)

A gleaming silver food cart on two spoked wheels with a glass front, a little awning and a hanging lantern.

### `resource-ladle.webp` — Golden ladle (slot `resources`, key `ladle`)

A single golden ladle with a long curved handle, a jewel set at its tip, and a soft halo of light. The top style item.

**Scenes**

These pictures have no engine slot yet: they wait for a page that shows them. Generate them opaque (no transparent
background) at 3:2, 1536 x 1024, and put the Style block first. The file kind is `scene`.

### `scene-street.webp` — The evening street (scene)

A busy city street at the start of the evening: stands lighting their lamps, cooks laying out ingredients, a few early
customers, the sky going from gold to indigo.

### `scene-morning.webp` — The morning report (scene)

A quiet dawn at a closed stand: a pile of counted coins and notes on the counter, a paper report pinned to a post, and
sleepy cooks stretching in the background.

### `scene-inspector.webp` — The inspector's visit (scene)

A stern health inspector with a clipboard and a round hat peering into a stand's pot while a worried cook holds up a
small permit card.

### `scene-tipoff.webp` — The police arrive (scene)

A friendly-looking town police officer with a notebook at a stand's counter, a vendor shrugging with open hands, and a
crowd of curious onlookers behind.

### `scene-nightfall.webp` — Nightfall (scene)

The same corner late at night: lanterns going out one by one, a cook pulling down the awning and a last bright coin on
the counter. Quiet and warm.

### `scene-win.webp` — The diner is yours (scene)

The owner of the grand diner handing over a large brass key to a vendor in a golden apron, with cooks and rivals
clapping and string lights overhead.

### `scene-blackjack.webp` — Blackjack (scene)

A round green card table seen at a slight angle with two hands of cards, a stack of chips and a smiling dealer in a
waistcoat.

### `scene-dice21.webp` — Dice blackjack (scene)

A felt table with five white dice mid-tumble, a few already showing high numbers, and chips stacked beside a small
tally card.

### `scene-craps.webp` — Craps (scene)

A long padded dice table with a pair of dice in the air, chips on the lines, and excited onlookers leaning in from
both sides.

### `scene-roulette.webp` — Roulette (scene)

A roulette wheel spinning in warm light, a small white ball blurring along its rim, and chips on the table in front.

### `scene-slots.webp` — Slot machines (scene)

A row of three bright slot machines with lit symbols of cherries, bells and stars, and a spill of coins below one.

### `scene-duel.webp` — The dice duel (scene)

Two vendors facing each other across a small table, each with a cup of dice, with a tall tower of chips between them
and tense grins.

## Later

Nothing is left over, except upgrades of the stand if the ruleset gives them their own keys.
