# Wyrmhaven: images

What pictures the original had, which RealmForge slots Wyrmhaven is likely to use, and prompts to generate its own
pictures. The ruleset is not built yet (`config.php` holds no game, though the Saga family has been in the engine since
RealmForge 0.8.0), so the prompts use provisional keys taken from its README and RealmForge's Saga plan.

## The original's pictures

**Legend of the Green Dragon** was mostly text, with sparse images. In my archive of its releases
(Dragonsys/lotgd-archive):

- 0.9.0 to 0.9.4 ship four images named for a village, a forest, a dragon and a login dragon. Their use is inferred
  from the names (the village, forest and dragon pages, and the login page), not verified.
- From 0.9.4 there are also title or header and scroll graphics.
- From 0.9.5 the images are dropped.

My own LotGD Resurrection Enhanced is a related project; its art is not used here.

Sources:

- https://github.com/Dragonsys/lotgd-archive

## Where RealmForge shows pictures

The ruleset has no keys yet, so the slots below are the ones I expect it to use. They are decided when it is built.
Since 0.8.0 the Saga family's pages show the logo, the banner and the favicon, but they have no slots yet for pictures
beside items, monsters, places or classes. The slots below are the empire family's, which fit best for now, and the Saga
ones may differ once its pages show pictures.

| Slot | Where the engine shows it | Keys |
|------|---------------------------|------|
| `logo` | In the header, before the game's name | none (one picture) |
| `banner` | Top of the front page and the Round page; plays the part of the login and village images | none |
| `buildings` | Buildings table and queue; plays the part of the village page | `weapons`, `armour`, `healer`, `bank`, `inn`, `stables`, `fortune`, `gardens`, `veterans`, `lodge`, `hall`, `school` |
| `units` | Forces table, War page pickers | the forest: `beetle`, `boar`, `spider`, `wolf`, `bandit`, `goblin`, `troll`; `apprentice`, `grandmaster`, `wyrm`; mounts `pony`, `warhorse`; companions `hound`, `sellsword` |
| `terrain` | The map's terrain, if the ruleset gets a map | `forest`, `village`, `fields`, `shades` |
| `resources` | Stores, round pools, market goods | `gold`, `gems`, `marks` |

## Style

> Painted storybook fantasy illustration with soft edges and rich greens. Palette: forest green (#2e6b3f), dragon
> green (#4fb06a), parchment (#efe3c2), bark brown (#5a3b24) and ember orange (#e07a2b). Light is dappled sun
> through leaves from the upper left, with a warm ember glow on anything fiery. Original artwork, no text or lettering,
> no logos or watermarks, no borders. Icons on a transparent background, centred, one subject, a clear silhouette that
> still reads at 32-64 px.

No palette is set in the README, so I chose this one to fit a forest and a green wyrm. Sizes: generate icons square
(1024 x 1024) and scale them down to 256 x 256; the logo square, scaled to 512; the banner 3:1 at the size it comes back (about 2172 x 724).
The engine's limits are 512 KB and 1024 px a side (2400 for the banner), at most 300 images.

## Prompts

The keys are provisional, and the file names follow the ruleset's keys once it is built.

### `logo.webp` — Logo (slot `logo`)

A coiled green wyrm with folded wings and a single glinting eye, curled around a small round shield. One bold emblem,
centred on a transparent background.

### `banner.webp` — Banner (slot `banner`)

A wide village of timber cottages and a smoking forge at the edge of an old forest, a path leading into tall trees on
the left, and the faint shape of a great green wyrm resting on a far mountain at dusk. A calm dark treetop sky on the
right leaves room for the page's text. 3:1 landscape.

**The village**

### `building-weapons.webp` — Weaponsmith (slot `buildings`, key `weapons`)

A forge-front shop with swords, axes and a spear on a rack, a glowing furnace and an anvil.

### `building-armour.webp` — Armourer (slot `buildings`, key `armour`)

A shop with a chain-mail shirt on a stand, a round shield hung on the door and a leather helmet on the counter.

### `building-healer.webp` — Healer (slot `buildings`, key `healer`)

A small thatched cottage with a green cross over the door, bunches of herbs hanging and a steaming kettle.

### `building-bank.webp` — Bank (slot `buildings`, key `bank`)

A stout stone bank with a barred window, a heavy iron-bound door and a pair of scales carved above it.

### `building-inn.webp` — Inn (slot `buildings`, key `inn`)

A friendly two-storey inn with a thatched roof, a blank hanging signboard, a lantern and a warm lit window.

### `building-stables.webp` — Stables (slot `buildings`, key `stables`)

A timber stable with two half doors, a pony looking out and a saddle on a rail.

### `building-fortune.webp` — Fortune teller (slot `buildings`, key `fortune`)

A small striped tent with a crystal ball glowing on a table in its opening and stars on the tent's cloth.

### `building-gardens.webp` — Gardens (slot `buildings`, key `gardens`)

A walled garden with an arched gate, rose bushes, a little fountain and a stone bench.

### `building-veterans.webp` — Veterans' club (slot `buildings`, key `veterans`)

A dark timber lodge with a trophy of crossed swords over the door, a green banner and a fire glowing inside.

### `building-lodge.webp` — Hunters' lodge (slot `buildings`, key `lodge`)

A log lodge with antlers over the door, a stack of firewood and a lantern, in a pine clearing.

### `building-hall.webp` — Clan hall (slot `buildings`, key `hall`)

A big stone hall with a steep roof, a banner on a pole and a wide wooden door with iron studs.

### `building-school.webp` — Masters' hall (slot `buildings`, key `school`)

A round stone training hall with a practice yard, a straw dummy and a row of wooden swords on a rack.

**The forest and its creatures**

### `unit-beetle.webp` — Giant beetle (slot `units`, key `beetle`)

A big glossy green beetle with strong jaws and short legs, standing on a mossy log.

### `unit-boar.webp` — Wild boar (slot `units`, key `boar`)

A shaggy boar with two curved tusks and a bristly back, head down, ready to charge.

### `unit-spider.webp` — Forest spider (slot `units`, key `spider`)

A big hairy brown spider hanging from a single silk thread, with small eyes glinting.

### `unit-wolf.webp` — Grey wolf (slot `units`, key `wolf`)

A grey wolf in a half crouch with bared teeth and bristling fur, light between the trees behind.

### `unit-bandit.webp` — Outlaw (slot `units`, key `bandit`)

A hooded outlaw with a patched cloak and a cudgel, a purse at their belt.

### `unit-goblin.webp` — Goblin (slot `units`, key `goblin`)

A small green goblin with big ears, a leaf-shaped helmet and a stolen carving knife.

### `unit-troll.webp` — Bog troll (slot `units`, key `troll`)

A huge mossy troll rising from a swamp with weeds on its shoulders and a log club.

**Masters and the wyrm**

### `unit-apprentice.webp` — Apprentice master (slot `units`, key `apprentice`)

A friendly young trainer in a leather jerkin with a wooden practice sword and a small round shield, arms crossed.

### `unit-grandmaster.webp` — Grandmaster (slot `units`, key `grandmaster`)

A grey-bearded old master in worn plate, leaning on a long sword planted in front of him, with a calm and unbeaten
gaze.

### `unit-wyrm.webp` — The wyrm (slot `units`, key `wyrm`)

A huge coiled green wyrm with folded wings, glowing ember-orange eyes and a thin trail of smoke from its nostrils, in
a cavern lit by its own glow.

**Mounts and companions**

### `unit-pony.webp` — Pony (slot `units`, key `pony`)

A small shaggy brown pony with a simple saddle, ears forward and a bright eye.

### `unit-warhorse.webp` — Warhorse (slot `units`, key `warhorse`)

A tall white warhorse with a plumed head harness and a green and gold saddle cloth.

### `unit-hound.webp` — Hunting hound (slot `units`, key `hound`)

A lean hunting hound sitting alert with one ear up and a green collar.

### `unit-sellsword.webp` — Sellsword (slot `units`, key `sellsword`)

A seasoned mercenary in a battered breastplate with a broadsword over one shoulder, a half smile.

**Land and shades**

### `terrain-forest.webp` — Forest (slot `terrain`, key `forest`)

A square of dense woodland floor with a fern, a mossy stump and dappled light.

### `terrain-village.webp` — Village (slot `terrain`, key `village`)

A square of cobbled ground with a small well and the corner of a thatched cottage.

### `terrain-fields.webp` — Fields (slot `terrain`, key `fields`)

A square of green and gold fields with a low stone wall and a scarecrow.

### `terrain-shades.webp` — Land of shades (slot `terrain`, key `shades`)

A square of pale misty ground with a leaning gravestone, a faint blue wisp and bare branches.

**Gold, gems and marks**

### `resource-gold.webp` — Gold (slot `resources`, key `gold`)

A small heap of thick gold coins in front of a leather pouch, with one coin balanced upright.

### `resource-gems.webp` — Gems (slot `resources`, key `gems`)

Three faceted gems, one green, one blue and one red, on a scrap of velvet.

### `resource-marks.webp` — Wyrm marks (slot `resources`, key `marks`)

A single green scale the size of a shield, edged in ember-orange, with a tiny glow at its centre.

**Scenes**

These pictures have no engine slot yet: they wait for a page that shows them. Generate them opaque (no transparent
background) at 3:2, 1536 x 1024, and put the Style block first. The file kind is `scene`.

### `scene-village.webp` — The village (scene)

A cobbled village square with a well, a smithy, an inn and a healer's cottage, villagers about their day under a clear
blue sky.

### `scene-forest.webp` — A forest fight (scene)

A hero in leather armour with a sword facing a wild boar on a sunlit forest path between tall trees.

### `scene-shades.webp` — The land of shades (scene)

A misty graveyard under a pale moon with leaning stones, a faint blue wisp drifting and a ghostly figure with a
lantern.

### `scene-wyrm.webp` — The wyrm's lair (scene)

A wide cavern with a heap of gold and the great green wyrm rising above it, glowing ember eyes, a tiny hero with a
raised sword.

### `scene-night.webp` — A sleeping hero (scene)

A hero asleep in a room at the inn, a candle burning low and a sliver of moon at the window, the door slightly open.

### `scene-newday.webp` — A new day (scene)

A sunrise over the village rooftops, smoke rising from chimneys and a road leading to the forest with a hero setting
out.

## Later

Clan halls for each clan and the modules' own places, once the ruleset has them.
