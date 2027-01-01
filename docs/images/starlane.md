# Starlane Traders: images

What pictures the originals had, which RealmForge slots Starlane Traders is likely to use, and prompts to generate its
own pictures. The ruleset is not built yet (its `config.php` is empty, because the turn model comes with the
Traders family, which is not in the engine), so the prompts use provisional keys taken from its README and
RealmForge's Traders plan.

My own bnt-enhanced already has a generated art set, listed in its `docs/ARTWORK.md` (ships, stations, planets and
space backdrops). It is a related set only. The prompts below are written for Starlane on its own.

## The original's pictures

**Trade Wars 2002** had ANSI graphics. From its documentation:

- A picture of each ship (top and front view) on the shipyard's ship specs, for ANSI users only.
- A picture of each planet type on the computer's planetary specs.
- Settings to turn ANSI graphics and animation off.
- ANSI animation movies at the StarDock cinema.
- Title, StarDock, Terra and derelict screenshots exist. Art at port docking or in the home sector is unverified.

**BlackNova Traders** had image files, verified in its sector view:

- Ship and planet icons in five sizes by tech level.
- A port station icon.
- Fighter and mine icons.
- Small cargo icons for ore, organics, goods, energy and colonists.
- Port-type images and space backdrops also exist, but their use is unverified.

Sources:

- https://discmaster.textfiles.com/file/7505/ftp.wwiv.com.zip/ftp.wwiv.com/pub/DOOR/2002V305.ZIP/TWINSTR.DOC
- https://breakintochat.com/wiki/TradeWars_2002
- https://github.com/Kambyses/BlackNova-Traders

## Where RealmForge shows pictures

The ruleset has no keys yet, so the slots below are the ones I expect it to use. They are decided when it is built.
The traders family is not in the engine yet (RealmForge 0.9.0 is to bring it), so its slots may change when it is built.

| Slot | Where the engine shows it | Keys |
|------|---------------------------|------|
| `logo` | In the header, before the game's name | none (one picture) |
| `banner` | Top of the front page and the Round page; plays the part of the title screens | none |
| `units` | Forces table, War page pickers, market goods; plays the part of the ship pictures and the fighter and mine icons | the ship classes `scout`, `merchant`, `warship`, `balanced`, `stealth`, `sensor`; `fighter`, `mine` |
| `land_types` | Land table and settle form; plays the part of the planet pictures | the planet types `rock`, `ocean`, `ice`, `desert`, `jungle` |
| `buildings` | Buildings table and queue; plays the part of the port station icon | `port`, `starbase`, `shipyard` |
| `resources` | Stores, round pools, market goods; plays the part of the cargo icons | `ore`, `organics`, `goods`, `energy`, `colonists`, `credits` |
| `terrain` | The map's terrain | sector kinds `void`, `nebula`, `belt`, `wrecks`, `protected` |
| `attack_types` | War page's reports, outcomes and outgoing attacks | `ship`, `planet` |

## Style

> Painted cinematic space illustration with believable worn industrial materials, crisp shapes and subtle glows.
> Palette: deep navy (#0a1a33), cyan (#38c4d8), ochre (#d9a441), gunmetal (#7e8a99) and a warm rim light (#f2c27a).
> Cold starlight from the upper left with a faint warm rim on the opposite edge. Original artwork, no text or
> lettering, no logos or watermarks, no borders. Icons on a transparent background, centred, one subject, a clear
> silhouette that still reads at 32-64 px.

No palette is set in the README, so I chose this one to fit trading in deep space (it is close to the bnt-enhanced
look, on purpose). Sizes: generate icons square (1024 x 1024) and scale them down to 256 x 256; the logo square,
scaled to 512; the banner 3:1 at the size it comes back (about 2172 x 724). The engine's limits are 512 KB and 1024 px a side (2400 for the
banner), at most 300 images.

## Prompts

The keys are provisional, and the file names follow the ruleset's keys once it is built.

### `logo.webp` — Logo (slot `logo`)

A stylised cargo container with a small star above it, set in a thin ring like an orbit. One bold emblem, centred on a
transparent background.

### `banner.webp` — Banner (slot `banner`)

A wide deep-space trade lane: a ring-shaped trading station with docking lights on the left, a bulky cargo hauler and
a slim courier flying away along a line of beacons, a distant ringed planet and blue-violet nebula wisps. A calm dark
star field on the right leaves room for the page's text. 3:1 landscape.

**Ships**

### `unit-scout.webp` — Scout (slot `units`, key `scout`)

A small, fast ship with swept-back fins, a long thin nose, a single cyan engine glow and a tiny cockpit bubble.

### `unit-merchant.webp` — Merchant (slot `units`, key `merchant`)

A wide, boxy cargo ship with stacked containers along its back, a small cabin forward and three dim engines.

### `unit-warship.webp` — Warship (slot `units`, key `warship`)

A broad armoured gunship with twin forward cannons, plated flanks and an amber glow from its engines.

### `unit-balanced.webp` — Frigate (slot `units`, key `balanced`)

A well-rounded mid-sized ship with a short cargo bay, one turret and a neat engine ring.

### `unit-stealth.webp` — Stealth ship (slot `units`, key `stealth`)

A matte dark ship shaped like a flat arrowhead with almost no lights, edged in a faint cold rim light.

### `unit-sensor.webp` — Sensor ship (slot `units`, key `sensor`)

A slim ship with a huge round dish and a forest of small antennas, a faint cyan scan wave leaving it.

### `unit-fighter.webp` — Fighter (slot `units`, key `fighter`)

A small single-seat fighter craft seen from above with swept wings and a bright dot of engine light, one small cannon.

### `unit-mine.webp` — Space mine (slot `units`, key `mine`)

A round dark mine with eight short spikes and a single ringed amber light, drifting.

**Planets**

### `land-rock.webp` — Rocky planet (slot `land_types`, key `rock`)

A small grey-brown cratered planet with a thin edge of warm rim light and a little base with one dome.

### `land-ocean.webp` — Ocean planet (slot `land_types`, key `ocean`)

A blue planet covered in water, wrapped in swirls of cloud, with a floating platform city on it.

### `land-ice.webp` — Ice planet (slot `land_types`, key `ice`)

A white and pale blue planet with cracks across the ice and a dim cyan glow, a small research dome visible.

### `land-desert.webp` — Desert planet (slot `land_types`, key `desert`)

An ochre planet with dark canyon scars and a thin haze, and a pair of tall wind-turbine towers on its limb.

### `land-jungle.webp` — Jungle planet (slot `land_types`, key `jungle`)

A deep green planet with cloud bands, a glinting river system and a small landing pad lit in cyan.

**Ports and stations**

### `building-port.webp` — Trading port (slot `buildings`, key `port`)

A ring-shaped trading station with docking arms, a row of lit bays and a small ship parked at one.

### `building-starbase.webp` — Starbase (slot `buildings`, key `starbase`)

A large station with a tall central spire, wide solar fins and a ring of lights, with a patrol ship in orbit.

### `building-shipyard.webp` — Shipyard (slot `buildings`, key `shipyard`)

An open scaffold frame in space holding the half-built hull of a ship, with tiny lit robot arms around it.

**Cargo and credits**

### `resource-ore.webp` — Ore (slot `resources`, key `ore`)

A cut stack of dull grey ingots with a warm amber edge light on the top one.

### `resource-organics.webp` — Organics (slot `resources`, key `organics`)

A sealed glass crate holding bright green sprouts and a small yellow fruit.

### `resource-goods.webp` — Goods (slot `resources`, key `goods`)

A neat stack of three cargo boxes with straps, one open to show shiny machine parts inside.

### `resource-energy.webp` — Energy (slot `resources`, key `energy`)

A glowing cyan cell with a bright amber bolt at its centre, in a simple casing.

### `resource-colonists.webp` — Colonists (slot `resources`, key `colonists`)

A small group of three figures in simple spacesuits and a child, carrying bags and looking ahead.

### `resource-credits.webp` — Credits (slot `resources`, key `credits`)

A round gunmetal chip with a ringed star on its face and a small stack of two more behind.

**Sectors**

### `terrain-void.webp` — Empty space (slot `terrain`, key `void`)

A square of deep navy space with a few quiet white stars and a faint line of travel in cyan.

### `terrain-nebula.webp` — Nebula (slot `terrain`, key `nebula`)

A square of space filled with blue-violet gas clouds and a few warm points of light inside.

### `terrain-belt.webp` — Asteroid field (slot `terrain`, key `belt`)

A square of space with tumbling grey rocks of every size and a few glints of ore.

### `terrain-wrecks.webp` — Wreck field (slot `terrain`, key `wrecks`)

A square of space with a drifting broken hull, loose plates and a dim blinking beacon.

### `terrain-protected.webp` — Protected space (slot `terrain`, key `protected`)

A square of space with a ring of small marker beacons in cyan around a calm patrol ship.

**Combat**

### `attack-ship.webp` — Ship combat (slot `attack_types`, key `ship`)

Two small ships exchanging beams of cyan and amber light across a gap, with a small flash.

### `attack-planet.webp` — Planet assault (slot `attack_types`, key `planet`)

A ship firing a bright beam at a planet's dome, which answers with a ringed shield flash.

**Factions**

The factions' emblems have no engine slot yet and wait for one. They are icons like the others: square, 1024 x 1024 on
a transparent background.

### `emblem-traders.webp` — Trading guild (no slot yet, key `traders`)

A round gold-rimmed badge with a single stylised cargo container and a star above it.

### `emblem-police.webp` — System police (no slot yet, key `police`)

A shield-shaped steel-blue badge with a bright star in its centre and two small wings.

### `emblem-raiders.webp` — Raiders (no slot yet, key `raiders`)

A black round badge with a jagged red-orange crescent and a crossed pair of wrenches.

### `emblem-free.webp` — Free captains (no slot yet, key `free`)

A teal round badge with a small open ring and a single wing over it.

**Scenes**

These pictures have no engine slot yet: they wait for a page that shows them. Generate them opaque (no transparent
background) at 3:2, 1536 x 1024, and put the Style block first. The file kind is `scene`.

### `scene-port.webp` — Docking at a port (scene)

A cargo ship gliding into a lit bay on a ring station, with small service drones and a ramp of cyan light.

### `scene-customs.webp` — A customs scan (scene)

A patrol ship sweeping a scan beam across a cargo hauler while the captain waits behind the glass.

### `scene-ambush.webp` — A raider ambush (scene)

A lone merchant ship in a dark lane with three small raider ships swooping out of an asteroid field, beams crossing.

### `scene-settle.webp` — Settling a planet (scene)

A small shuttle descending towards a new colony dome on a green-blue planet, with a handful of colonists waving at the
window.

### `scene-bounty.webp` — The bounty board (scene)

A glowing wall panel of wanted portraits in a station concourse, with captains in coats reading it and a hooded figure
watching.

### `scene-meteors.webp` — A meteor swarm (scene)

A shower of bright rocks sweeping across a lane, a small ship dodging between them and a distant ringed planet.

## Later

Nothing is left over, except the NPC factions' ships, if they get their own keys.
