# Crystal Wastes: images

What pictures the original games had, which RealmForge slots Crystal Wastes is likely to use, and prompts to generate
its own pictures. The ruleset is not built yet (`config.php` holds no game, though the Saga family has been in the
engine since RealmForge 0.8.0), so the prompts use provisional keys taken from its README and RealmForge's Saga plan.

## The original's pictures

**Operation: Overkill II** was an ANSI door game. The sources disagree on how much: one says only a startup splash,
a 1995 column says it had "formidable ansi graphics". A title screen exists. No per-screen list found, so everything
else is unverified.

**Land of Devastation** had ANSI-colour text menus and maps on the BBS. A separate client had a graphical interface
with maps and screens, music and sound. Which screens had pictures is unknown.

Sources:

- https://iamanangelchaser.blogspot.com/2007/10/operation-overkill-blast-from-past-part.html
- https://breakintochat.com/wiki/Operation_Overkill_II
- https://breakintochat.com/wiki/Land_of_Devastation

## Where RealmForge shows pictures

The ruleset has no keys yet, so the slots below are the ones I expect it to use. They are decided when it is built.
Since 0.8.0 the Saga family's pages show the logo, the banner and the favicon, but they have no slots yet for pictures
beside items, monsters, places or classes. The slots below are the empire family's, which fit best for now, and the Saga
ones may differ once its pages show pictures.

| Slot | Where the engine shows it | Keys |
|------|---------------------------|------|
| `logo` | In the header, before the game's name | none (one picture) |
| `banner` | Top of the front page and the Round page; plays the part of the startup splash and title screen | none |
| `terrain` | The map's terrain; plays the part of the wasteland maps | `ruins`, `crystal`, `flats`, `road`, `dunes`, `marsh`, `crater`, `oasis` |
| `buildings` | Buildings table and queue | the fortress: `vault`, `toll`, `sensor`, `wall`, `tower`; and the cities: `market`, `shelter`, `workshop` |
| `resources` | Stores, round pools, market goods | `food`, `water`, `parts`, `scrap` |
| `units` | Forces table, War page pickers | gang members `scavenger`, `brawler`, `marksman`, `mechanic`; foes `hound`, `crawler`, `biker` |

## Style

> Painted post-apocalyptic illustration, dusty and sun-bleached with bold shapes and visible grain. Palette: rust
> (#b5532a), sand (#d9b77a), crystal teal (#5ec7c0), dark brown (#3a2a22) and hazy sky ochre (#c98f6a). Light is low
> and hard from a setting sun on the left, with a teal glow from the crystals. Original artwork, no text or lettering,
> no logos or watermarks, no borders. Icons on a transparent background, centred, one subject, a clear silhouette that
> still reads at 32-64 px.

No palette is set in the README, so I chose this one to fit a crystal wasteland. Sizes: generate icons square
(1024 x 1024) and scale them down to 256 x 256; the logo square, scaled to 512; the banner 3:1 at the size it comes back (about 2172 x 724).
The engine's limits are 512 KB and 1024 px a side (2400 for the banner), at most 300 images.

## Prompts

The keys are provisional, and the file names follow the ruleset's keys once it is built.

### `logo.webp` — Logo (slot `logo`)

A cluster of jagged teal crystals rising from a cracked disc of dry earth, with a small round gear half-buried at its
base. One bold emblem, centred on a transparent background.

### `banner.webp` — Banner (slot `banner`)

A wide ruined plain at sunset: broken towers and rusted wrecks, glowing teal crystal spires in the distance, a walled
fortress with a lookout mast on the left, a lone traveller with a pack on a ridge. A calm hazy sky on the right leaves
room for the page's text. 3:1 landscape.

**The land**

### `terrain-ruins.webp` — Ruins (slot `terrain`, key `ruins`)

A square of broken city ground with a stub of a collapsed wall, rusted girders and a bent street lamp.

### `terrain-crystal.webp` — Crystal fields (slot `terrain`, key `crystal`)

A square of dark soil with jagged teal crystals growing in clusters and a faint teal glow on the ground.

### `terrain-flats.webp` — Dry flats (slot `terrain`, key `flats`)

A square of pale cracked mud baked hard, with a few dry tufts and a bleached bone.

### `terrain-road.webp` — Old road (slot `terrain`, key `road`)

A square of cracked asphalt with a faded broken line down it and sand drifting across.

### `terrain-dunes.webp` — Dunes (slot `terrain`, key `dunes`)

A square of rippled sand dunes in warm ochre with a half-buried rusted barrel.

### `terrain-marsh.webp` — Toxic marsh (slot `terrain`, key `marsh`)

A square of grey-green shallow water with dead reeds, a drifting bubble of yellow gas and a rusted drum.

### `terrain-crater.webp` — Crater (slot `terrain`, key `crater`)

A square of ground with a round bowl-shaped crater, glassy at its edge and dust on its rim.

### `terrain-oasis.webp` — Oasis (slot `terrain`, key `oasis`)

A square with a small pool of clear water, three green palms and a shaded patch of grass.

**Fortress and cities**

### `building-vault.webp` — Vault (slot `buildings`, key `vault`)

A squat concrete vault with a round steel door half open, and rows of crates in the dark within.

### `building-toll.webp` — Toll gate (slot `buildings`, key `toll`)

A pole barrier across a road with a small guard hut beside it and a rusty coin box on a post.

### `building-sensor.webp` — Sensor (slot `buildings`, key `sensor`)

A tall thin mast with a spinning dish and three small blinking lights on top, braced with guy wires.

### `building-wall.webp` — Fortress wall (slot `buildings`, key `wall`)

A stretch of wall made of stacked car doors, sheet metal and concrete with a spiked top and a heavy gate.

### `building-tower.webp` — Lookout tower (slot `buildings`, key `tower`)

A tall lookout of welded pipe and plates with a small cabin on top and a searchlight.

### `building-market.webp` — Bazaar (slot `buildings`, key `market`)

A cluster of patched tarpaulin stalls with hanging lamps, crates and a scale, and a banner of cloth.

### `building-shelter.webp` — Shelter (slot `buildings`, key `shelter`)

A low shelter dug into a hillside with a heavy round door, a chimney of pipe and a glowing lamp over the entrance.

### `building-workshop.webp` — Workshop (slot `buildings`, key `workshop`)

A big garage with its door up, a half-built machine on a bench, sparks of welding and a rack of tools.

**Survival and the long quest**

### `resource-food.webp` — Food (slot `resources`, key `food`)

A dented tin can with half its lid peeled back and a strip of dried meat beside it.

### `resource-water.webp` — Water (slot `resources`, key `water`)

A dented metal canteen with a strap and one clear drop falling from its open cap.

### `resource-parts.webp` — Machine parts (slot `resources`, key `parts`)

A pile of gears, a bright cog and a glowing teal core, as parts of some great machine.

### `resource-scrap.webp` — Scrap (slot `resources`, key `scrap`)

A small heap of bent metal bits, a broken wrench and a few glinting washers used as coins.

**Gangs and dangers**

### `unit-scavenger.webp` — Scavenger (slot `units`, key `scavenger`)

A scavenger with a goggled face, a heavy backpack stuffed with salvage and a long hooked pole.

### `unit-brawler.webp` — Brawler (slot `units`, key `brawler`)

A broad fighter in patched armour made of tyre rubber, with a thick pipe wrench in each fist.

### `unit-marksman.webp` — Marksman (slot `units`, key `marksman`)

A thin sniper in a long scarf lying on a rooftop edge with a long rifle on a stand.

### `unit-mechanic.webp` — Mechanic (slot `units`, key `mechanic`)

A mechanic in welding goggles with a bag of tools, holding a glowing teal part in one hand.

### `unit-hound.webp` — Wasteland hound (slot `units`, key `hound`)

A lean, mangy hound with a spiked collar, low and snarling, with glowing teal eyes.

### `unit-crawler.webp` — Rust crawler (slot `units`, key `crawler`)

A many-legged scuttling machine of rusted pipe with a cracked lamp for an eye.

### `unit-biker.webp` — Raider (slot `units`, key `biker`)

A raider on a patched-up motorbike with a ragged flag on a pole and goggles pushed up on their forehead.

**Scenes**

These pictures have no engine slot yet: they wait for a page that shows them. Generate them opaque (no transparent
background) at 3:2, 1536 x 1024, and put the Style block first. The file kind is `scene`.

### `scene-storm.webp` — A dust storm (scene)

A great wall of ochre dust rolling over a flat plain, a lone traveller with a scarf over their face bracing against
it.

### `scene-city.webp` — The city gate (scene)

A walled city of scrap towers with a glowing gate, a queue of travellers with packs and a guard checking a cart.

### `scene-trade.webp` — Trading (scene)

Two traders over a crate of tins and a canteen, haggling with raised hands under a patched tarpaulin awning.

### `scene-fortress.webp` — Defending the fortress (scene)

A fortress wall at dusk with a searchlight sweeping the plain, defenders on top and a distant cloud of dust from
raiders.

### `scene-machine.webp` — The great machine (scene)

A huge half-built machine of gears and glowing teal cores in a hangar, with a small crew of workers fitting the last
part.

### `scene-camp.webp` — A night camp (scene)

A small fire in the lee of a wrecked bus, three travellers sharing a meal and a sky full of stars with a teal glow on
the horizon.

## Later

Gang emblems, if the engine gets a slot for them.
