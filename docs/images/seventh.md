# Seventh Day: images

What pictures the original had, which RealmForge slots Seventh Day is likely to use, and prompts to generate its own
pictures. The ruleset is not built yet (`config.php` holds only its turn model), so the prompts use provisional keys
taken from its README and RealmForge's plan, including the 25 miracles.

## The original's pictures

**On The Seventh Day** shows no evidence of pictures.

- The v1.23 package has no art files (program, documents, data and configuration files, and a numbered set of
  miracle files that I did not open and that are probably text).
- The documents name a bottom status bar, a help menu, a religions list and a Top Scores screen on quitting. None of
  these is a picture.
- Nothing verified beyond that.

Sources:

- https://discmaster.textfiles.com/view/254/BBS%20Toolkit.iso/doors_1/7d_123.zip/SYSOP.DOC

## Where RealmForge shows pictures

The ruleset has no keys yet, so the slots below are the ones I expect it to use. They are decided when it is built.

| Slot | Where the engine shows it | Keys |
|------|---------------------------|------|
| `logo` | In the header, before the game's name | none (one picture) |
| `banner` | Top of the front page and the Round page | none |
| `ops` | War page's books, reports and outcomes | the 25 miracles, `breeze` to `dawn` |
| `attack_types` | War page's reports, outcomes and outgoing attacks | `banish`, `end` |
| `resources` | Stores, round pools, market goods | `energy`, `followers`, `respect` |
| `units` | Forces table, War page pickers | `followers`, if they are shown as forces |

The original had no title picture to replace.

## Style

> Luminous painted illustration with soft glows and simple, bold shapes, mythic but friendly. Palette: deep violet
> (#1d1740), gold (#e8c15a), pale rose (#e9a6a0), sky blue (#7fb8e6) and ivory (#f6f0df). Light comes from a dawn glow
> behind the subject, with a gentle rim of gold. Original artwork, no text or lettering, no logos or watermarks, no
> borders. Icons on a transparent background, centred, one subject, a clear silhouette that still reads at 32-64 px.

No palette is set in the README, so I chose this one to fit young gods and a newly made world. Sizes: generate icons
square (1024 x 1024) and scale them down to 256 x 256; the logo square, scaled to 512; the banner 3:1, scaled to
2400 x 800. The engine's limits are 512 KB and 1024 px a side (2400 for the banner), at most 300 images.

## Prompts

The keys are provisional, and the file names follow the ruleset's keys once it is built.

### `logo.webp` — Logo (slot `logo`)

A small radiant sun-disc with seven rays, one of them longer and tipped with a tiny star. One bold emblem, centred on a
transparent background.

### `banner.webp` — Banner (slot `banner`)

A newly made world seen from above the clouds at dawn: a curved green horizon, soft gold light breaking over it, and
tiny glowing figures with raised hands gathered on a hilltop. A calm dark violet sky on the right leaves room for the
page's text. 3:1 landscape.

**Miracles (tiers 1 to 25, from the smallest wonder to the greatest)**

### `op-breeze.webp` — Gentle breeze (slot `ops`, key `breeze`)

A single soft swirl of wind with three small leaves riding it, pale blue and ivory.

### `op-dew.webp` — Morning dew (slot `ops`, key `dew`)

A curved blade of grass carrying three round drops of dew, each with a tiny sunrise in it.

### `op-sunbeam.webp` — Warm sunbeam (slot `ops`, key `sunbeam`)

A single golden shaft of light falling through a gap in a small cloud, with warm dust motes in it.

### `op-fireflies.webp` — Fireflies (slot `ops`, key `fireflies`)

A loose ring of seven glowing fireflies drawing a soft gold spiral in the dusk.

### `op-blossom.webp` — Blossoming (slot `ops`, key `blossom`)

A bare branch bursting into pale rose blossoms, a few petals drifting off it.

### `op-rain.webp` — Gentle rain (slot `ops`, key `rain`)

A small silver-blue cloud with soft slanting rain falling from it, and one small sprout below.

### `op-rainbow.webp` — Rainbow (slot `ops`, key `rainbow`)

A bright arc of rainbow with one end resting on a hilltop and a small cloud at the other.

### `op-spring.webp` — Clear spring (slot `ops`, key `spring`)

A burst of clear water rising from a mossy rock into a little pool, sparkling with gold light.

### `op-stones.webp` — Singing stones (slot `ops`, key `stones`)

Three smooth standing stones with faint gold ripples of sound flowing off them in rings.

### `op-harvest.webp` — Golden harvest (slot `ops`, key `harvest`)

A sheaf of ripe golden wheat tied with a ribbon, glowing slightly, and a few grains spilling.

### `op-thunder.webp` — Thunderclap (slot `ops`, key `thunder`)

A squat storm cloud with a bright yellow zig-zag bolt, cheerful rather than fearsome.

### `op-aurora.webp` — Northern lights (slot `ops`, key `aurora`)

Soft curtains of green and rose light hanging over a dark ridge, with a few stars.

### `op-stars.webp` — Shower of stars (slot `ops`, key `stars`)

Five bright shooting stars with long gold tails sweeping across a violet sky.

### `op-tide.webp` — Rising tide (slot `ops`, key `tide`)

A broad blue wave curling with a pale gold crest and a tiny shell riding it.

### `op-mist.webp` — Silver mist (slot `ops`, key `mist`)

A low bank of silver mist spilling over a small round hill, one tiny tree just visible.

### `op-quake.webp` — Shaking ground (slot `ops`, key `quake`)

A round patch of ground with a crack zigzagging through it, a few pebbles floating, a soft gold glow below.

### `op-bloom.webp` — Meadow of flowers (slot `ops`, key `bloom`)

A sudden circle of meadow in full bloom, red, white and blue flowers spreading outward in rings.

### `op-geyser.webp` — Fountain from below (slot `ops`, key `geyser`)

A tall fountain of glowing water leaping from a small crater, with a rainbow in the spray.

### `op-mountain.webp` — Rising mountain (slot `ops`, key `mountain`)

A snow-capped peak rising from a flat green plain, with little rocks flying off its sides and a gold glow at its foot.

### `op-comet.webp` — Comet (slot `ops`, key `comet`)

A fat bright comet with a long white-gold tail crossing a deep violet sky above a small hill.

### `op-eclipse.webp` — Eclipse (slot `ops`, key `eclipse`)

A dark disc covering the sun with a ring of gold fire around it and a few rose coloured flares.

### `op-tree.webp` — The great tree (slot `ops`, key `tree`)

An enormous ancient tree with a broad crown full of tiny glowing lights, and a small figure at its roots.

### `op-light.webp` — River of light (slot `ops`, key `light`)

A wide shining river of pale gold light pouring from the sky onto a meadow.

### `op-sky.webp` — The sky opens (slot `ops`, key `sky`)

A parting in violet clouds in the shape of a great eye or doorway, with a golden light and rays through it.

### `op-dawn.webp` — The new dawn (slot `ops`, key `dawn`)

A huge rising sun with seven long rays over a green horizon. The greatest miracle, more radiant than the rest.

**Banishing and ending**

### `attack-banish.webp` — Banish (slot `attack_types`, key `banish`)

A small figure being gently swept out of a golden ring by a gust of pale wind, shown as a plain silhouette.

### `attack-end.webp` — End a god (slot `attack_types`, key `end`)

A single candle flame being snuffed by a pinch of wind, with a thin thread of smoke rising from the wick.

**Energy, followers and respect**

### `resource-energy.webp` — Energy (slot `resources`, key `energy`)

A glowing gold orb of light with a small bolt in its centre and a halo.

### `resource-followers.webp` — Followers (slot `resources`, key `followers`)

A small group of three simple hooded figures with raised hands, each with a tiny gold glow.

### `resource-respect.webp` — Respect (slot `resources`, key `respect`)

A small bowing figure offering up a laurel wreath that glows rose.

### `unit-followers.webp` — A congregation (slot `units`, key `followers`)

A crowd of tiny figures gathered in a half ring, all facing one soft gold light.

**Scenes**

These pictures have no engine slot yet: they wait for a page that shows them. Generate them opaque (no transparent
background) at 3:2, 1536 x 1024, and put the Style block first. The file kind is `scene`.

### `scene-world.webp` — The world to win (scene)

A young world seen from far above, wrapped in cloud, with small glowing points on its surface where each god has
followers.

### `scene-rest.webp` — Let time pass (scene)

A lone young god sitting on a hilltop at twilight, eyes closed, a faint gold glow gathering into their open hands.

### `scene-ally.webp` — Working with an ally (scene)

Two gods on a hillside side by side, hands joined above a crowd, with a gold and a rose glow weaving into one light.

### `scene-enemy.webp` — Declaring an enemy (scene)

Two glowing silhouettes on opposite hilltops facing each other across a dark valley, one pointing, a thin line of
light between them.

### `scene-respect.webp` — Showing respect (scene)

A younger god kneeling before a taller, brighter god on a stair of clouds, with a wreath held up in both hands.

### `scene-miracle.webp` — A miracle at work (scene)

A god on a hill with arms raised and a great gold wonder rising behind them, a crowd below turning to watch.

### `scene-banished.webp` — The banished god (scene)

A tiny dim figure walking alone down a long path of cloud into a dusk with a closed gate of light behind them.

### `scene-final.webp` — The final battle (scene)

Two huge radiant gods facing each other across the whole world, each with a great crowd of followers in their light.

### `scene-throne.webp` — The one the world worships (scene)

One great god seated above a worshipping world at dawn with the other gone, a single warm shaft of light on them.
