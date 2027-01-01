# Clanhold: images

What pictures the original had, which RealmForge slots Clanhold is likely to use, and prompts to generate its own
pictures. The ruleset is not built yet (`config.php` holds no game, though the Saga family has been in the engine since
RealmForge 0.8.0), so the prompts use provisional keys taken from its README and RealmForge's Saga plan.

## The original's pictures

**The Clans** had text-mode block and line-drawing art, checked in its published source.

- Title screens and a welcome banner.
- A Mines screen.
- The main menus.
- Art panels beside the Market, Mail and Church menus.
- Travel, help, training hall, town, empire, alliance, voting, wizard, pawn, donate and disbanded screens are plain
  text.
- The logo files in the distribution are for the documents, not screens of the game.

Sources:

- https://gitlab.synchro.net/main/sbbs (path `src/doors/clans-src`)
- https://breakintochat.com/wiki/The_Clans

## Where RealmForge shows pictures

The ruleset has no keys yet, so the slots below are the ones I expect it to use. They are decided when it is built.
Since 0.8.0 the Saga family's pages show the logo, the banner and the favicon, but they have no slots yet for pictures
beside items, monsters, places or classes. The slots below are the empire family's, which fit best for now, and the Saga
ones may differ once its pages show pictures.

| Slot | Where the engine shows it | Keys |
|------|---------------------------|------|
| `logo` | In the header, before the game's name | none (one picture) |
| `banner` | Top of the front page and the Round page; plays the part of the title screens and welcome banner | none |
| `buildings` | Buildings table and queue; plays the part of the Market, Church and Mines panels | `hall`, `market`, `shrine`, `mine`, `yard`, `smithy`, `granary`, `wall`, `tower`, `healer` |
| `units` | Forces table, War page pickers | `spear`, `bow`, `shield`, `scout`, `healer`, `fire` |
| `attack_types` | War page's reports, outcomes and outgoing attacks | `raid`, `siege` |
| `resources` | Stores, round pools, market goods | `gold`, `ore`, `food`, `timber`, `stone` |

## Style

> Warm painted illustration of a hearth-and-timber village, sturdy shapes and visible brush texture. Palette: pine
> green (#2f5a3e), bark brown (#6b4a2f), torch orange (#e08a2c), slate (#4a5560) and bone (#eadfc6). Light is low,
> from a torch or a late sun on the left. Original artwork, no text or lettering, no logos or watermarks, no
> borders. Icons on a transparent background, centred, one subject, a clear silhouette that still reads at 32-64 px.

No palette is set in the README, so I chose this one to fit a clan village. Sizes: generate icons square
(1024 x 1024) and scale them down to 256 x 256; the logo square, scaled to 512; the banner 3:1 at the size it comes back (about 2172 x 724).
The engine's limits are 512 KB and 1024 px a side (2400 for the banner), at most 300 images.

## Prompts

The keys are provisional, and the file names follow the ruleset's keys once it is built.

### `logo.webp` — Logo (slot `logo`)

A round wooden shield with a simple carved hold-fast gate on its face, crossed behind by two spears. One bold emblem,
centred on a transparent background.

### `banner.webp` — Banner (slot `banner`)

A wide hill village at dusk: timber longhouses with smoking roofs, a palisade, a market square with a few small
figures, banners on poles, pine forest behind. Torchlight on the left, a quiet dark sky on the right leaves room for the
page's text. 3:1 landscape.

**The village**

### `building-hall.webp` — Clan hall (slot `buildings`, key `hall`)

A big timber longhouse with a steep thatched roof, carved dragon-like beams at the gable ends and a banner on a pole
by the door.

### `building-market.webp` — Market (slot `buildings`, key `market`)

A small open market with two striped canopies, a table of baskets and sacks, and a hanging brass scale.

### `building-shrine.webp` — Shrine (slot `buildings`, key `shrine`)

A small stone shrine with a pointed roof and a bright flame in a bowl in front, and a few flowers laid by it.

### `building-mine.webp` — Mines (slot `buildings`, key `mine`)

A rough timber mouth of a mine in a hillside, with a rail of two tracks running out and a small cart of ore.

### `building-yard.webp` — Training yard (slot `buildings`, key `yard`)

A fenced training yard with a straw dummy on a post, a rack of wooden practice swords and a hanging round shield.

### `building-smithy.webp` — Smithy (slot `buildings`, key `smithy`)

A low stone smithy with a glowing forge, an anvil in front and a rack of new spearheads leaning on the wall.

### `building-granary.webp` — Granary (slot `buildings`, key `granary`)

A round timber granary on short stilts, with a thatched cone roof and a ladder to a small door, sacks of grain at its
foot.

### `building-wall.webp` — Palisade (slot `buildings`, key `wall`)

A stretch of sharpened log palisade with a heavy gate between two taller posts, and a torch on each post.

### `building-tower.webp` — Watchtower (slot `buildings`, key `tower`)

A tall wooden watchtower on four legs with a small roofed platform on top and a horn hanging by the ladder.

### `building-healer.webp` — Healer's hut (slot `buildings`, key `healer`)

A little round hut with a turf roof, herbs hanging to dry on a rail by the door and a steaming kettle.

**The clan's fighters**

### `unit-spear.webp` — Spear warden (slot `units`, key `spear`)

A fur-collared fighter seen from the front, holding a long spear upright, with a round shield on the other arm.

### `unit-bow.webp` — Bowman (slot `units`, key `bow`)

A fighter in a green hood drawing a long bow with an arrow aimed to the right, a quiver at their hip.

### `unit-shield.webp` — Shield-bearer (slot `units`, key `shield`)

A broad fighter in a mail shirt crouching behind a large oval shield with a plain boss at its centre.

### `unit-scout.webp` — Scout (slot `units`, key `scout`)

A lean fighter in a light cloak running with a short curved knife and a rolled map under one arm.

### `unit-healer.webp` — Healer (slot `units`, key `healer`)

A calm figure in a brown robe holding a bowl of glowing green herbs in one hand and a staff in the other.

### `unit-fire.webp` — Firecaller (slot `units`, key `fire`)

A figure in a hooded cloak with a bright ball of flame hovering over one open palm, the sleeves ruffled by the heat.

**Clan wars**

### `attack-raid.webp` — Raid (slot `attack_types`, key `raid`)

Two crossed torches thrown over a palisade, with a few sparks and a rope ladder hanging down.

### `attack-siege.webp` — Siege (slot `attack_types`, key `siege`)

A timber battering ram with a carved ram's head on wheels, rolling up to a log gate.

**Goods**

### `resource-gold.webp` — Gold (slot `resources`, key `gold`)

A small leather pouch with a drawstring, spilling a few thick gold coins stamped with a simple pattern.

### `resource-ore.webp` — Ore (slot `resources`, key `ore`)

A dark lump of rock shot through with bright veins of metal and a miner's small pick leaning on it.

### `resource-food.webp` — Food (slot `resources`, key `food`)

A basket of bread, a wheel of cheese and a smoked ham on a plank.

### `resource-timber.webp` — Timber (slot `resources`, key `timber`)

A bundle of cut logs tied with rope, one with a freshly cut face showing the rings.

### `resource-stone.webp` — Stone (slot `resources`, key `stone`)

A neat pile of cut grey stone blocks, one with chisel marks.

**Scenes**

These pictures have no engine slot yet: they wait for a page that shows them. Generate them opaque (no transparent
background) at 3:2, 1536 x 1024, and put the Style block first. The file kind is `scene`.

### `scene-village.webp` — The village at night (scene)

A hill village with a ring of longhouses around a bonfire, villagers sitting on logs around it and a starry sky above
the palisade.

### `scene-mines.webp` — In the mines (scene)

A low tunnel held up with timber props, two miners with lanterns and picks and a glittering seam of ore along one
wall.

### `scene-market.webp` — Market day (scene)

A bustling square of stalls with traders haggling, a child with a basket of apples and a big banner above the hall.

### `scene-church.webp` — A service at the shrine (scene)

A small gathering in front of a stone shrine at dusk, with candles in hands and a tall bright flame in its bowl.

### `scene-war.webp` — The clans at war (scene)

Two lines of fighters with shields and spears facing each other across a muddy field, banners in two colours and a
grey sky.

### `scene-alliance.webp` — An alliance (scene)

Two clan leaders clasping forearms in front of a long table in a hall, with the two banners hanging together on the
wall.

### `scene-training.webp` — The training yard (scene)

Two fighters sparring with wooden swords while a grizzled trainer watches with folded arms and a young recruit looks
on.

## Later

A war and alliance screen for each clan, if the engine gives them a slot. Races or classes, if the ruleset has them.
