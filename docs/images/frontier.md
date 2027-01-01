# Frontier: images

What pictures the original had, which RealmForge slots Frontier is likely to use, and prompts to generate its own
pictures. The ruleset is not built yet (`config.php` holds only its turn model, and the Traders family is not in the
engine), so the prompts use provisional keys taken from its README and RealmForge's Traders plan.

## The original's pictures

**Planets: The Exploration of Space** added "new ANSI graphics" in version 2, according to a 1996 review. Two title
screens are shown on the wiki. No list of which screens had pictures was found, so everything beyond the title screens
is unverified.

Sources:

- https://breakintochat.com/wiki/Planets:_The_Exploration_of_Space

## Where RealmForge shows pictures

The ruleset has no keys yet, so the slots below are the ones I expect it to use. They are decided when it is built.
The traders family is not in the engine yet (RealmForge 0.9.0 is to bring it), so its slots may change when it
is built. Frontier may also become a game mode of Starlane Traders instead of a ruleset of its own, which would
move its pictures to that ruleset.

| Slot | Where the engine shows it | Keys |
|------|---------------------------|------|
| `logo` | In the header, before the game's name | none (one picture) |
| `banner` | Top of the front page and the Round page; plays the part of the title screens | none |
| `terrain` | The map's terrain | kinds of star system: `yellow`, `dwarf`, `binary`, `nebula`, `belt`, `dead` |
| `land_types` | Land table and settle form | the kinds of world a captain claims: `rock`, `ocean`, `ice`, `jungle`, `desert`, `giant` |
| `resources` | Stores, round pools, market goods | what a system yields: `ore`, `ice`, `crystal`, `fuel`, `data` |
| `units` | Forces table, War page pickers | the ships: `probe`, `skiff`, `explorer`, `freighter`, `cruiser` |

## Style

> Luminous painted space illustration with clean shapes and soft glows, adventurous and clear. Palette: deep navy
> (#0c1630), teal (#35c0c8), amber (#f0a944), nebula violet (#6a4ba0) and chart cream (#ece6d2). Light is a warm star
> on one side and a cold nebula glow on the other. Original artwork, no text or lettering, no logos or watermarks, no
> borders. Icons on a transparent background, centred, one subject, a clear silhouette that still reads at 32-64 px.

No palette is set in the README, so I chose this one to fit uncharted space. Sizes: generate icons square
(1024 x 1024) and scale them down to 256 x 256; the logo square, scaled to 512; the banner 3:1 at the size it comes back (about 2172 x 724).
The engine's limits are 512 KB and 1024 px a side (2400 for the banner), at most 300 images.

## Prompts

The keys are provisional, and the file names follow the ruleset's keys once it is built.

### `logo.webp` — Logo (slot `logo`)

A small round compass whose needle is a four-pointed star, with a thin ring orbiting it. One bold emblem, centred on a
transparent background.

### `banner.webp` — Banner (slot `banner`)

A wide view from a small survey ship's window of an uncharted star system: a ringed planet, two moons, a glowing teal
nebula, and a faint trail of survey markers leading away. A calm dark star field on the right leaves room for the
page's text. 3:1 landscape.

**Star systems**

### `terrain-yellow.webp` — Yellow star (slot `terrain`, key `yellow`)

A square of deep space with a single warm yellow star in its centre and two small planets on thin orbit lines.

### `terrain-dwarf.webp` — Red dwarf (slot `terrain`, key `dwarf`)

A square of deep space with a small dim red star and a tight ring of three tiny rocky worlds around it.

### `terrain-binary.webp` — Binary stars (slot `terrain`, key `binary`)

A square of deep space with two stars, one amber and one blue, circling each other with a faint ring of gas.

### `terrain-nebula.webp` — Nebula (slot `terrain`, key `nebula`)

A square of deep space filled with soft violet and teal gas clouds with a few bright stars glowing inside.

### `terrain-belt.webp` — Asteroid belt (slot `terrain`, key `belt`)

A square of deep space with a wide curved band of tumbling grey rocks around a small distant star.

### `terrain-dead.webp` — Dead star (slot `terrain`, key `dead`)

A square of dark space with a small cold white-grey star remnant and a few drifting rock fragments.

**Worlds to claim**

### `land-rock.webp` — Rocky world (slot `land_types`, key `rock`)

A small brown-grey cratered planet with a thin layer of cloud and a faint amber ring of light on its edge.

### `land-ocean.webp` — Ocean world (slot `land_types`, key `ocean`)

A blue planet covered in water with swirls of white cloud and a single tiny green island.

### `land-ice.webp` — Ice world (slot `land_types`, key `ice`)

A pale white-blue planet with cracked ice plains and a soft teal glow along one edge.

### `land-jungle.webp` — Jungle world (slot `land_types`, key `jungle`)

A deep-green planet with wrapped cloud bands, glints of rivers and a bright teal sea.

### `land-desert.webp` — Desert world (slot `land_types`, key `desert`)

An ochre and rust planet with long dark canyons, a pale polar cap and a thin amber haze.

### `land-giant.webp` — Gas giant (slot `land_types`, key `giant`)

A big banded planet in amber and cream with a great swirling storm eye and two small moons near it.

**What a system yields**

### `resource-ore.webp` — Ore (slot `resources`, key `ore`)

A rough dark lump of rock with bright amber metal veins and a small facet catching a star's light.

### `resource-ice.webp` — Ice (slot `resources`, key `ice`)

A chunk of pale blue ice with three sharp crystals and a bubble in its middle.

### `resource-crystal.webp` — Crystals (slot `resources`, key `crystal`)

A cluster of three teal crystals growing from a small base, glowing from inside.

### `resource-fuel.webp` — Fuel (slot `resources`, key `fuel`)

A sealed silver canister with a glowing amber core and a small valve on top.

### `resource-data.webp` — Data (slot `resources`, key `data`)

A small floating cube of cream light with fine lines of amber and teal circuits in it.

**Ships**

### `unit-probe.webp` — Survey probe (slot `units`, key `probe`)

A tiny round probe with four antennae and a single bright lens, trailing a small tail of light.

### `unit-skiff.webp` — Scout skiff (slot `units`, key `skiff`)

A narrow single-seat skiff with swept fins, a glowing teal engine and a bubble cockpit.

### `unit-explorer.webp` — Explorer (slot `units`, key `explorer`)

A sturdy mid-sized survey ship with a wide sensor dish, a round cabin and a pair of landing legs.

### `unit-freighter.webp` — Freighter (slot `units`, key `freighter`)

A bulky ship with stacked cargo pods along its spine, a small cabin forward and a wide engine glow.

### `unit-cruiser.webp` — Cruiser (slot `units`, key `cruiser`)

A long, lean deep-space cruiser with a ringed cabin, a dish on top and a pair of amber engines.

**Scenes**

These pictures have no engine slot yet: they wait for a page that shows them. Generate them opaque (no transparent
background) at 3:2, 1536 x 1024, and put the Style block first. The file kind is `scene`.

### `scene-arrive.webp` — Arriving in a new system (scene)

A small survey ship coming out of a flash of light into a new system, a bright star ahead and unknown planets spread
across the dark.

### `scene-claim.webp` — Claiming a world (scene)

A captain in a spacesuit planting a pole with a pennant on a rocky ridge, the survey ship parked behind and a ringed
sky above.

### `scene-derelict.webp` — A derelict (scene)

An old drifting ship with torn plates and a dark open hatch, a small explorer's ship closing in with a searchlight.

### `scene-anomaly.webp` — An anomaly (scene)

A glowing swirl of colour hanging in empty space, with thin lines of light bending around it and a small ship at its
edge.

### `scene-creature.webp` — A creature of the void (scene)

A huge, graceful, translucent sky-whale of glowing gas drifting past a small ship, with delicate fins and tiny lights
along its sides.

### `scene-ruins.webp` — Ancient ruins (scene)

Pale towers and arches on a barren world under a purple sky, half-buried in dust, with an explorer's tiny figure at
their foot.

### `scene-strangers.webp` — Strangers meet (scene)

A small ship and a slim, unfamiliar silvery vessel hovering together before a bright planet, with a soft beam of light
linking them.

## Later

Nothing is left over, except the charts of the sectors and a captain's log, if the engine gets a slot for them.
