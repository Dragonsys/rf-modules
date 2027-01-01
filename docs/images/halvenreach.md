# Houses of Halvenreach: images

What pictures the original had, which RealmForge slots Houses of Halvenreach is likely to use, and prompts to generate
its own pictures. The ruleset is not built yet (`config.php` holds no game, though the Saga family has been in the
engine since RealmForge 0.8.0), so the prompts use provisional keys taken from its README and RealmForge's Saga plan.

## The original's pictures

**Falcon's Honor** was a DOS text-mode door game.

- A title screen.
- One gameplay screenshot, which I did not identify by screen.
- Nothing else is verified; no RIP or web version found.

Sources:

- https://breakintochat.com/wiki/Falcon%27s_Honor

## Where RealmForge shows pictures

The ruleset has no keys yet, so the slots below are the ones I expect it to use. They are decided when it is built.
Since 0.8.0 the Saga family's pages show the logo, the banner and the favicon, but they have no slots yet for pictures
beside items, monsters, places or classes. The slots below are the empire family's, which fit best for now, and the Saga
ones may differ once its pages show pictures.

| Slot | Where the engine shows it | Keys |
|------|---------------------------|------|
| `logo` | In the header, before the game's name | none (one picture) |
| `banner` | Top of the front page and the Round page; plays the part of the title screen | none |
| `buildings` | Buildings table and queue | `tavern`, `smithy`, `market`, `chapel`, `bank`, `hall`, `lists`, `stables`, `castle` |
| `races` | Founding form and the overview | the character classes `knight`, `ranger`, `mage`, `rogue`, `cleric`, `bard`, if the engine lets classes use this slot |
| `units` | Forces table, War page pickers | the encounters outside the walls: `wolf`, `boar`, `bandit`, `goblin`, `witch`, `troll`, `wyvern` |
| `resources` | Stores, round pools, market goods | `gold`, `renown` |

## Style

> Painted heraldic illustration with flat bold colour areas and fine linework, like a manuscript made lively.
> Palette: deep blue (#23406b), gold (#d6a93a), house red (#a3282f), forest green (#3b6b46) and stone cream (#eadfc4).
> Light is clear morning sun from the upper left. Original artwork, no text or lettering, no logos or watermarks, no
> borders. Icons on a transparent background, centred, one subject, a clear silhouette that still reads at 32-64 px.

No palette is set in the README, so I chose this one to fit noble houses. Sizes: generate icons square (1024 x 1024)
and scale them down to 256 x 256; the logo square, scaled to 512; the banner 3:1 at the size it comes back (about 2172 x 724). The engine's
limits are 512 KB and 1024 px a side (2400 for the banner), at most 300 images.

## Prompts

The keys are provisional, and the file names follow the ruleset's keys once it is built.

### `logo.webp` — Logo (slot `logo`)

A heraldic shield split in two colours with a rearing stag above a simple tower. One bold emblem,
centred on a transparent background.

### `banner.webp` — Banner (slot `banner`)

A wide hill town with a stone wall, a castle and rows of house banners in blue, red and green, a road winding out
through the gate to open country and woods. Sun on the left, a calm pale sky on the right leaves room for the page's
text. 3:1 landscape.

**The town**

### `building-tavern.webp` — Tavern (slot `buildings`, key `tavern`)

A cosy stone-and-timber tavern with a wide door, a lantern, a blank hanging signboard and a barrel by the wall.

### `building-smithy.webp` — Smithy (slot `buildings`, key `smithy`)

An open-fronted smithy with a glowing forge, an anvil with a hot blade on it and a rack of horseshoes.

### `building-market.webp` — Market (slot `buildings`, key `market`)

A small market square with striped awnings in blue and red, a table of fruit and cloth and a well in the middle.

### `building-chapel.webp` — Chapel (slot `buildings`, key `chapel`)

A small stone chapel with a slim bell tower, a round window and a path edged with flowers.

### `building-bank.webp` — Counting house (slot `buildings`, key `bank`)

A narrow tall merchant's counting house with a grilled window, a heavy oak door and a pair of scales above it.

### `building-hall.webp` — Great house hall (slot `buildings`, key `hall`)

A noble hall with a tall gable, a row of three coloured banners over the door and a stone stair up to it.

### `building-lists.webp` — Tournament lists (slot `buildings`, key `lists`)

A fenced tourney field with a striped pavilion at one end, a pair of lances crossed on a rack and pennants on posts.

### `building-stables.webp` — Stables (slot `buildings`, key `stables`)

A long timber stable with half doors, two horses looking out and a hayloft with a pitchfork.

### `building-castle.webp` — The castle (slot `buildings`, key `castle`)

A castle on a rise with tall towers, a lowered drawbridge and a blue banner in the wind.

**Classes**

### `race-knight.webp` — Knight (slot `races`, key `knight`)

A knight in polished plate with a plumed helm held under one arm and a long sword planted tip-down before them.

### `race-ranger.webp` — Ranger (slot `races`, key `ranger`)

A ranger in a green cloak and hood with a long bow and a quiver, a small hawk on one shoulder.

### `race-mage.webp` — Mage (slot `races`, key `mage`)

A mage in a blue robe holding a staff topped with a glowing crystal, a small book floating at their side.

### `race-rogue.webp` — Rogue (slot `races`, key `rogue`)

A rogue in a dark hood with a short dagger and a ring of keys, one eyebrow raised.

### `race-cleric.webp` — Cleric (slot `races`, key `cleric`)

A cleric in a white and gold robe holding up a round holy symbol that glows, a mace at their belt.

### `race-bard.webp` — Bard (slot `races`, key `bard`)

A bard with a feathered cap strumming a small lute, a rolled scroll under one arm and a wide grin.

**Beyond the walls**

### `unit-wolf.webp` — Wolf (slot `units`, key `wolf`)

A grey wolf in a half-crouch with its teeth bared and fur bristling.

### `unit-boar.webp` — Wild boar (slot `units`, key `boar`)

A bristly wild boar with two pale tusks, head down, in mid-charge.

### `unit-bandit.webp` — Highway bandit (slot `units`, key `bandit`)

A bandit in a scarf mask and a patched cloak with a cudgel and a belt of stolen purses.

### `unit-goblin.webp` — Goblin raider (slot `units`, key `goblin`)

A small green goblin in a mismatched helmet with a rusty axe and a sack over one shoulder.

### `unit-witch.webp` — Hedge witch (slot `units`, key `witch`)

A bent old woman in a pointed hat with a gnarled staff and a bubbling little cauldron hanging from it.

### `unit-troll.webp` — Bridge troll (slot `units`, key `troll`)

A broad grey troll in a mossy cloak, sitting on the stone span of a bridge with a club across its knees.

### `unit-wyvern.webp` — Wyvern (slot `units`, key `wyvern`)

A lean green wyvern with a long barbed tail and wide wings, a single sharp talon outstretched.

**Gold and renown**

### `resource-gold.webp` — Gold (slot `resources`, key `gold`)

A small stack of thick gold coins with a plain crown stamped on the top one, in front of a tiny pouch.

### `resource-renown.webp` — Renown (slot `resources`, key `renown`)

A blue ribbon rosette with a gold medal in its centre and two long ribbons.

**The great houses**

The great houses' crests have no engine slot yet and wait for one. They are icons like the others: square, 1024 x 1024
on a transparent background. The house names are not set; the keys are the beasts and things on their shields.

### `crest-stag.webp` — House of the Stag (no slot yet, key `stag`)

A blue heraldic shield with a gold stag's head with antlers, facing forward.

### `crest-heron.webp` — House of the Heron (no slot yet, key `heron`)

A deep-red heraldic shield with a tall white heron standing on one leg.

### `crest-oak.webp` — House of the Oak (no slot yet, key `oak`)

A green heraldic shield with a gold oak tree and three acorns.

### `crest-tower.webp` — House of the Tower (no slot yet, key `tower`)

A grey heraldic shield with a single tall tower in white and a gold band behind.

### `crest-bell.webp` — House of the Bell (no slot yet, key `bell`)

A gold heraldic shield with a deep-blue bell and two crossed keys behind it.

**Scenes**

These pictures have no engine slot yet: they wait for a page that shows them. Generate them opaque (no transparent
background) at 3:2, 1536 x 1024, and put the Style block first. The file kind is `scene`.

### `scene-quest.webp` — A house gives a quest (scene)

A lord of a great house in a long hall handing a sealed scroll to a young adventurer, with banners behind and a hound
at his feet.

### `scene-tourney.webp` — The tournament (scene)

Two knights charging with lances on a bright field, the crowd in the stands under blue and red banners.

### `scene-road.webp` — The road outside the walls (scene)

A dirt road leading from a stone gate through green meadows into a dark wood, with a lone traveller and a signpost
(blank) at a fork.

### `scene-ambush.webp` — An ambush (scene)

A traveller on a forest road surprised by bandits stepping out from behind trees, a startled horse rearing.

### `scene-feast.webp` — The feast (scene)

A great house's banquet hall with long tables, minstrels, candles and a roast on a platter, guests raising cups.

## Later

The crests can become a slot of their own; the quests the houses hand out could have pictures too.
