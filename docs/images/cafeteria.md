# Cafeteria Chaos: images

What pictures the original had, which RealmForge slots Cafeteria Chaos is likely to use, and prompts to generate its own
pictures. The ruleset is not built yet (`config.php` holds no game, though the Saga family has been in the engine since
RealmForge 0.8.0), so the prompts use provisional keys taken from its README and RealmForge's Saga plan.

## The original's pictures

**Food Fight** had a few full-screen ANSI pictures.

- Version 2.2 added full-screen pictures, but only one was finished: a picture shown when a player is caught stealing.
  It appeared only with ANSI on; otherwise the older text screen showed.
- Sysops could replace display files, in colour with a monochrome fallback.
- A title screen exists in a WWIV version (screenshot).
- No RIP graphics found.

Sources:

- https://discmaster.textfiles.com/view/254/BBS%20Toolkit.iso/doors_1/ffight33.zip/FOODFITE.DOC
- https://breakintochat.com/wiki/Food_Fight

## Where RealmForge shows pictures

The ruleset has no keys yet, so the slots below are the ones I expect it to use. They are decided when it is built.
Since 0.8.0 the Saga family's pages show the logo, the banner and the favicon, but they have no slots yet for pictures
beside items, monsters, places or classes. The slots below are the empire family's, which fit best for now, and the Saga
ones may differ once its pages show pictures.

| Slot | Where the engine shows it | Keys |
|------|---------------------------|------|
| `logo` | In the header, before the game's name | none (one picture) |
| `banner` | Top of the front page and the Round page; plays the part of the original's title screen | none |
| `units` | Forces table, War page pickers, market goods | the foods you throw and the protective gear |
| `ops` | War page's books, reports and outcomes; the caught-stealing picture would be the outcome of a steal | `steal`, `spy` |
| `buildings` | Buildings table and queue, if the lottery and the loan desk are shown as places | `lottery`, `loans` |
| `resources` | Stores, round pools, market goods | `money`, `score` |

## Style

> Bright, bouncy cartoon illustration with thick soft outlines and glossy highlights, school-lunch silly. Palette: tray
> mint (#8fd3c0), ketchup red (#d6382e), mustard yellow (#f0c43c), cream (#fbf3dc) and tile blue (#3f78a8). Light is
> even and sunny, as from tall cafeteria windows. Original artwork, no text or lettering, no logos or watermarks, no
> borders. Icons on a transparent background, centred, one subject, a clear silhouette that still reads at 32-64 px.

No palette is set in the README, so I chose this one to fit a school cafeteria. Sizes: generate icons square
(1024 x 1024) and scale them down to 256 x 256; the logo square, scaled to 512; the banner 3:1 at the size it comes back (about 2172 x 724).
The engine's limits are 512 KB and 1024 px a side (2400 for the banner), at most 300 images.

## Prompts

The keys are provisional, and the file names follow the ruleset's keys once it is built.

### `logo.webp` — Logo (slot `logo`)

A lunch tray seen from the front with a splat of red sauce flying off it and a single flung cherry tomato above. One
bold emblem, centred on a transparent background.

### `banner.webp` — Banner (slot `banner`)

A wide school cafeteria in the middle of a food fight: long tables, a serving counter on the left, bread rolls, noodles
and fruit flying through the air, blurred students ducking behind trays. Clean cartoon light, a calm tiled wall on the
right leaves room for the page's text. 3:1 landscape.

**Foods to throw**

### `unit-pea.webp` — Peas (slot `units`, key `pea`)

A small handful of bright green peas, three of them mid-flight with tiny motion streaks.

### `unit-grape.webp` — Grape (slot `units`, key `grape`)

A single plump purple grape with a green stem and a glossy highlight.

### `unit-roll.webp` — Bread roll (slot `units`, key `roll`)

A round golden bread roll with a split on top and a light dusting of flour.

### `unit-apple.webp` — Apple (slot `units`, key `apple`)

A shiny red apple with a short stem and one green leaf, a single bite out of it.

### `unit-tomato.webp` — Tomato (slot `units`, key `tomato`)

A ripe red tomato with a green star on top, a drop of juice about to fall.

### `unit-meatball.webp` — Meatball (slot `units`, key `meatball`)

A round brown meatball with a little sauce on one side and a toothpick standing in it.

### `unit-spaghetti.webp` — Spaghetti (slot `units`, key `spaghetti`)

A small tangled fork-full of spaghetti with red sauce, in mid-swing and trailing a few strands.

### `unit-mash.webp` — Mashed potato (slot `units`, key `mash`)

A soft round scoop of mashed potato with a pat of butter melting on top, on a tilted ice-cream scoop.

### `unit-pudding.webp` — Pudding cup (slot `units`, key `pudding`)

A chocolate pudding cup with a wobbly top and a spoon stuck in it, tipping.

### `unit-pie.webp` — Cream pie (slot `units`, key `pie`)

A whole round pie with a thick swirl of white cream on top and a cherry in the middle, in a metal tin.

**Protective gear**

### `unit-tray.webp` — Lunch tray (slot `units`, key `tray`)

A flat plastic lunch tray with its compartments empty, held up edge-on like a shield, with a dent in it.

### `unit-lid.webp` — Pot lid (slot `units`, key `lid`)

A big round steel pot lid with a loop handle, with a bright splash of sauce on the front.

### `unit-bowl.webp` — Bowl helmet (slot `units`, key `bowl`)

A big steel mixing bowl worn upside down as a helmet, with a tiny spoon tucked in as a plume.

### `unit-apron.webp` — Cafeteria apron (slot `units`, key `apron`)

A long white cafeteria apron with a bib and two pockets, stained with a few colourful splashes.

### `unit-coat.webp` — Rain slicker (slot `units`, key `coat`)

A bright yellow rain slicker with a hood and a row of big buttons, hung on a hook.

### `unit-table.webp` — Table shield (slot `units`, key `table`)

A folded cafeteria table stood on its edge as a barricade, with its bench legs sticking out and a few food stains.

**Sneaky business**

### `op-steal.webp` — Steal lunch money (slot `ops`, key `steal`)

A student's hand with a striped sleeve slipping a coin out of a lunch bag, a little sparkle on the coin.

### `op-spy.webp` — Spy (slot `ops`, key `spy`)

A pair of paper-cup binoculars poking up over the edge of a lunch table, with one curious eye in each.

### `building-lottery.webp` — Lottery (slot `buildings`, key `lottery`)

A small cardboard ticket booth with a spinning drum of numbered balls on top and a striped awning.

### `building-loans.webp` — Loan desk (slot `buildings`, key `loans`)

A battered back-table with a big ledger book, a stack of coins and a tall chair with a coat over it.

**Lunch money and score**

### `resource-money.webp` — Lunch money (slot `resources`, key `money`)

A small paper bag with a handful of coins spilling from its top, and a folded dollar note beside it.

### `resource-score.webp` — Score (slot `resources`, key `score`)

A round gold star ribbon with a long tail, as a first-place rosette, with one splash of sauce on it.

**Scenes**

These pictures have no engine slot yet: they wait for a page that shows them. Generate them opaque (no transparent
background) at 3:2, 1536 x 1024, and put the Style block first. The file kind is `scene`.

### `scene-search.webp` — Looking for lunch money (scene)

A student on hands and knees under a cafeteria table with a flashlight, finding a glint of a coin among crumbs and a
lost sock.

### `scene-throw.webp` — A throw (scene)

A student mid-throw with a big arc of spaghetti flying across the cafeteria towards a rival ducking behind a tray.

### `scene-caught.webp` — Caught stealing (scene)

A tall lunch-lady with a ladle and a stern face catching a student whose hand is still inside another student's lunch
bag.

### `scene-lottery.webp` — The lottery draw (scene)

A tall glass drum of numbered balls on a table, a student in a paper crown pulling out the winning ball, and a
cheering crowd.

### `scene-loans.webp` — The lender (scene)

A big older student sitting at the back table with a ledger, a stack of coins and two nervous younger students
waiting.

### `scene-spies.webp` — The spies (scene)

A cafeteria seen from below the tables, with two spies' sneakers and the paper-cup binoculars of a third peeking
through.

### `scene-winner.webp` — The best aim in school (scene)

A student standing on a lunch table holding up a golden tray like a trophy, with food splatters on the walls and a
cheering room.

## Later

Nothing is left over.
