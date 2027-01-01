# Throne of Durunghin: images

What pictures the original had, which RealmForge slots Throne of Durunghin is likely to use, and prompts to generate its
own pictures. The ruleset is not built yet (`config.php` holds no game, though the Saga family has been in the engine
since RealmForge 0.8.0), so the prompts use provisional keys taken from its README and RealmForge's Saga plan.

## The original's pictures

**Usurper** had text-mode screen files, shown in colour with ANSI on and as plain text otherwise (24 pairs in the
open-source port). Verified in the port's source:

- A logo splash at startup (one picked at random).
- The main menu.
- The bank and the inn.
- The status screen (classic and extended).
- A picture when the player or a teammate dies to a monster.
- The final quest: a picture before the final doors, one of the supreme being before the last fight, and one when the
  game is completed.

Files for a crown, a heart, ice caves, an old man and a weapon shop exist, but their use is unverified (the weapon
shop one is commented out).

Sources:

- https://github.com/rickparrish/Usurper (folder `RELEASE/TEXT/`)
- https://breakintochat.com/wiki/Usurper

## Where RealmForge shows pictures

The ruleset has no keys yet, so the slots below are the ones I expect it to use. They are decided when it is built.
Since 0.8.0 the Saga family's pages show the logo, the banner and the favicon, but they have no slots yet for pictures
beside items, monsters, places or classes. The slots below are the empire family's, which fit best for now, and the Saga
ones may differ once its pages show pictures.

| Slot | Where the engine shows it | Keys |
|------|---------------------------|------|
| `logo` | In the header, before the game's name | none (one picture) |
| `banner` | Top of the front page and the Round page; plays the part of the startup splash and main menu | none |
| `buildings` | Buildings table and queue; plays the part of the bank and inn screens | `bank`, `inn`, `weapons`, `armour`, `magic`, `healer`, `temple`, `chapel`, `castle`, `gate` |
| `units` | Forces table, War page pickers | the dungeon's monsters by depth: `rat`, `bat`, `goblin`, `skeleton`, `ogre`, `troll`, `wraith`, `golem` |
| `races` | Founding form and the overview | `human`, `elf`, `dwarf`, `halfling`, `orc`, `gnome` |
| `terrain` | The map's terrain (one grid map per dungeon level) | `stone`, `flooded`, `crypt`, `fungus` |
| `resources` | Stores, round pools, market goods | `gold` |

The death and final-quest pictures have no slot; I generate them as scenes, which wait for a page that shows them.

## Style

> Painted dark-fantasy illustration with rough stone textures and strong contrast, heroic and a little grim, nothing
> gory. Palette: stone grey (#4b4f58), torch gold (#e3a63c), deep crimson (#8c1f2b), royal purple (#53347a) and
> parchment (#e8dcc0). Light comes from torches and braziers, warm on the left and cold in the shadows. Original
> artwork, no text or lettering, no logos or watermarks, no borders. Icons on a transparent background, centred, one
> subject, a clear silhouette that still reads at 32-64 px.

No palette is set in the README, so I chose this one to fit a dungeon and a throne. Sizes: generate icons square
(1024 x 1024) and scale them down to 256 x 256; the logo square, scaled to 512; the banner 3:1 at the size it comes back (about 2172 x 724).
The engine's limits are 512 KB and 1024 px a side (2400 for the banner), at most 300 images.

## Prompts

The keys are provisional, and the file names follow the ruleset's keys once it is built.

### `logo.webp` — Logo (slot `logo`)

An empty stone throne with a plain gold crown resting on its seat, framed by an archway of rough stone. One bold
emblem, centred on a transparent background.

### `banner.webp` — Banner (slot `banner`)

A wide view of a walled town on a hill above a dark cavern mouth: torch-lit streets and a castle with a tall keep on
the left, a stair of stone steps descending into the shadows on the right. A calm dark area on the right leaves room
for the page's text. 3:1 landscape.

**The town**

### `building-bank.webp` — Bank (slot `buildings`, key `bank`)

A squat stone bank with iron-banded doors, a heavy round vault door glimpsed inside and a pair of torches by the
steps.

### `building-inn.webp` — Inn (slot `buildings`, key `inn`)

A two-storey half-timbered inn with a lantern over the door, a wooden mug-shaped signboard (blank) and a warm lit
window.

### `building-weapons.webp` — Weapon shop (slot `buildings`, key `weapons`)

A shop front with racks of swords, axes and spears leaning outside, and a big anvil by the door.

### `building-armour.webp` — Armour shop (slot `buildings`, key `armour`)

A shop front with a suit of plate on a stand beside the door and a few shields hanging on the wall.

### `building-magic.webp` — Magic shop (slot `buildings`, key `magic`)

A crooked little tower shop with a round window, glowing potion bottles on its sills and a small star of light above
the door.

### `building-healer.webp` — Healer (slot `buildings`, key `healer`)

A small whitewashed house with a green cross over the door, bundles of herbs hanging and a steaming cauldron outside.

### `building-temple.webp` — Temple (slot `buildings`, key `temple`)

A tall stone temple with a round window, a flight of steps and a gold flame in a brazier at the top.

### `building-chapel.webp` — Wedding chapel (slot `buildings`, key `chapel`)

A small stone chapel decked with flowers and ribbons, with its door open and a pair of gold rings above the arch.

### `building-castle.webp` — The castle (slot `buildings`, key `castle`)

A great castle on a hill with a tall central keep, towers with banners and a lit gate at its foot.

### `building-gate.webp` — Dungeon gate (slot `buildings`, key `gate`)

A dark archway in a rock wall with a rusted portcullis half raised and a stair of worn steps leading down.

**Characters (races)**

### `race-human.webp` — Human (slot `races`, key `human`)

A human adventurer seen from the front in plain traveller's clothes with a short sword at their belt, a determined
face.

### `race-elf.webp` — Elf (slot `races`, key `elf`)

A slender elf with long pointed ears and a leaf-green cloak, holding a thin bow, a quiet calm smile.

### `race-dwarf.webp` — Dwarf (slot `races`, key `dwarf`)

A stocky dwarf with a braided beard and a round iron helmet, holding a double-headed axe.

### `race-halfling.webp` — Halfling (slot `races`, key `halfling`)

A small halfling with curly hair and bare feet, carrying a satchel and a sling, grinning.

### `race-orc.webp` — Orc (slot `races`, key `orc`)

A broad green-skinned orc with small tusks and a leather jerkin, holding a heavy club, a proud steady look.

### `race-gnome.webp` — Gnome (slot `races`, key `gnome`)

A little gnome with a pointed red cap, round spectacles and a tool belt full of small brass gadgets.

**Monsters of the deeps**

### `unit-rat.webp` — Giant rat (slot `units`, key `rat`)

A big grey rat with a long tail and pale whiskers, on its hind legs, bared little teeth.

### `unit-bat.webp` — Cave bat (slot `units`, key `bat`)

A large cave bat with spread leathery wings, small ears and glowing orange eyes.

### `unit-goblin.webp` — Goblin (slot `units`, key `goblin`)

A wiry green goblin with big ears and a rusty knife, a scrap helmet too big for it.

### `unit-skeleton.webp` — Skeleton (slot `units`, key `skeleton`)

A walking skeleton in a rusted helmet with a chipped sword and a round wooden shield, eerie but not gory.

### `unit-ogre.webp` — Ogre (slot `units`, key `ogre`)

A huge slouching ogre with a heavy club made of a tree trunk, tiny eyes and a patched hide kilt.

### `unit-troll.webp` — Troll (slot `units`, key `troll`)

A hunched grey-green troll with mossy shoulders, long arms and a boulder in one fist.

### `unit-wraith.webp` — Wraith (slot `units`, key `wraith`)

A tall ragged ghost in a hooded shroud with two cold blue lights for eyes, fading to wisps at its hem.

### `unit-golem.webp` — Stone golem (slot `units`, key `golem`)

A towering golem of stacked carved stone blocks with a glowing purple rune in its chest.

**Levels of the dungeon**

### `terrain-stone.webp` — Stone corridors (slot `terrain`, key `stone`)

A square of fitted grey flagstones with a small torch bracket in one corner and a bit of old straw.

### `terrain-flooded.webp` — Flooded caverns (slot `terrain`, key `flooded`)

A square of dark cave rock with shallow water across it, rippling around three stepping stones.

### `terrain-crypt.webp` — Crypts (slot `terrain`, key `crypt`)

A square of paving slabs with a carved stone coffin lid and two tall candles on iron stands.

### `terrain-fungus.webp` — Fungus grottos (slot `terrain`, key `fungus`)

A square of cave floor covered in softly glowing mushrooms in purple and teal, a few spores in the air.

**Gold**

### `resource-gold.webp` — Gold (slot `resources`, key `gold`)

A small heap of thick gold coins with a crown stamped on the top one, and a gem on the pile.

**Scenes**

These pictures have no engine slot yet: they wait for a page that shows them. Generate them opaque (no transparent
background) at 3:2, 1536 x 1024, and put the Style block first. The file kind is `scene`.

### `scene-death.webp` — Death in the dungeon (scene)

A fallen hero's sword stuck upright in the stone floor with a helmet on its hilt and a single candle lit beside it,
the corridor going on dark behind. Quiet, nothing gory.

### `scene-town.webp` — The town square (scene)

A busy torch-lit square with a fountain, townsfolk in conversation and a castle on the hill behind them.

### `scene-throne.webp` — The throne room (scene)

A long hall of stone pillars with banners, leading to an empty throne with a gold crown on its seat and a shaft of
light on it.

### `scene-wedding.webp` — The wedding (scene)

A couple standing under a flower arch in the chapel door, townsfolk throwing petals and a child holding the rings on a
cushion.

### `scene-team.webp` — A team's hall (scene)

A party of five adventurers round a fire in a stone hall, polishing gear and sharing a map, a banner of their team
behind them.

### `scene-doors.webp` — The final doors (scene)

A pair of enormous carved stone doors at the end of a deep stair, with a faint purple light shining through the crack.

### `scene-last.webp` — The last foe (scene)

A towering figure of dark crystal in a great round chamber, with a glowing purple core and a small heroic silhouette
before it.

### `scene-crown.webp` — The crowning (scene)

A new ruler kneeling on the castle steps as a golden crown is lowered, a crowd with raised torches around them.

## Later

Teams' emblems, if the engine gets a slot for them, and more monsters and terrain kinds for the deeper levels as the
ruleset names them.
