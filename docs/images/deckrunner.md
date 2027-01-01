# Deckrunner: images

What pictures the original had, which RealmForge slots Deckrunner is likely to use, and prompts to generate its own
pictures. The ruleset is not built yet (`config.php` holds no game, though the Saga family has been in the engine since
RealmForge 0.8.0), so the prompts use provisional keys taken from its README and RealmForge's Saga plan.

## The original's pictures

**NetRunner**: nothing is verified. It lives on as a web port written in Perl, and what the original screens showed is
unknown. Treat it as having no known pictures.

Sources:

- None with detail on its screens.

## Where RealmForge shows pictures

The ruleset has no keys yet, so the slots below are the ones I expect it to use. They are decided when it is built.
Since 0.8.0 the Saga family's pages show the logo, the banner and the favicon, but they have no slots yet for pictures
beside items, monsters, places or classes. The slots below are the empire family's, which fit best for now, and the Saga
ones may differ once its pages show pictures.

| Slot | Where the engine shows it | Keys |
|------|---------------------------|------|
| `logo` | In the header, before the game's name | none (one picture) |
| `banner` | Top of the front page and the Round page | none |
| `units` | Forces table, War page pickers, market goods | the programs a runner carries |
| `ops` | War page's books, reports and outcomes | the guarding ICE, viruses and mines |
| `buildings` | Buildings table and queue | the places: `broker`, `tech`, `board` |
| `terrain` | The map's terrain | the kinds of system on the grid |
| `resources` | Stores, round pools, market goods | `credits` and the stats `int`, `ref`, `body`, `luck` |

## Style

> Sleek digital illustration with glowing lines on dark glass, crisp and geometric. Palette: near-black blue
> (#0b0f1a), neon cyan (#29e0e6), magenta (#e0369a), lime (#9be15d) and steel grey (#5a6a80). Light comes from the
> glow of the subject itself, with a soft bloom. Original artwork, no text or lettering, no logos or watermarks, no
> borders. Icons on a transparent background, centred, one subject, a clear silhouette that still reads at 32-64 px.

No palette is set in the README, so I chose this one to fit a cyberpunk grid. Sizes: generate icons square
(1024 x 1024) and scale them down to 256 x 256; the logo square, scaled to 512; the banner 3:1 at the size it comes back (about 2172 x 724).
The engine's limits are 512 KB and 1024 px a side (2400 for the banner), at most 300 images.

## Prompts

The keys are provisional, and the file names follow the ruleset's keys once it is built.

### `logo.webp` — Logo (slot `logo`)

A glowing cyan hexagon with a small open padlock at its centre, and a thin magenta line running through it. One bold
emblem, centred on a transparent background.

### `banner.webp` — Banner (slot `banner`)

A wide night-city skyline of towers seen through a grid of glowing nodes and connecting lines, with a few bright nodes
ringed by red guard marks and a thin path of cyan light running between them. A calm dark area on the right leaves room
for the page's text. 3:1 landscape.

**Programs**

### `unit-breaker.webp` — Icebreaker (slot `units`, key `breaker`)

A glowing cyan key shaped like a jagged lightning bolt, half-turned in a faint hexagonal lock.

### `unit-spike.webp` — Spike (slot `units`, key `spike`)

A thin cyan needle of light, long and straight, with a bright magenta spark at its tip.

### `unit-wall.webp` — Firewall (slot `units`, key `wall`)

A short wall of glowing cyan hexagon tiles, with one tile cracked and shining brighter.

### `unit-shell.webp` — Shell (slot `units`, key `shell`)

A dome of translucent steel-grey plates with a faint cyan seam around it and a small lime light on top.

### `unit-cloak.webp` — Cloak (slot `units`, key `cloak`)

A hooded outline of a figure fading to nothing at its edges, a faint cyan trace only along its shoulders.

### `unit-scanner.webp` — Scanner (slot `units`, key `scanner`)

A round radar dish with a sweeping lime beam and three little blips on it.

### `unit-decoy.webp` — Decoy (slot `units`, key `decoy`)

Three overlapping copies of a small figure, two faded in magenta and one solid in cyan.

### `unit-patch.webp` — Patch (slot `units`, key `patch`)

A small bandage-like square of glowing lime, held in place by four tiny rivets, with a plus sign made of light.

### `unit-booster.webp` — Booster (slot `units`, key `booster`)

A glowing cyan chevron arrow pointing right, with three streaks of speed behind it and a thin magenta ring.

**ICE, viruses and mines**

### `op-gate.webp` — Gatekeeper ICE (slot `ops`, key `gate`)

A tall glowing cyan portcullis made of thin lines with a round red eye at its centre.

### `op-tracer.webp` — Tracer ICE (slot `ops`, key `tracer`)

A thin dotted magenta line chasing a small cyan diamond, ending in a ringed red target mark.

### `op-sentry.webp` — Sentry ICE (slot `ops`, key `sentry`)

A floating cyan sphere with a single red ring and three short antennae, hovering over a small plate.

### `op-hound.webp` — Hound ICE (slot `ops`, key `hound`)

A low lean wireframe hound made of cyan lines with two red eyes, mid-stride, with a little glow at its paws.

### `op-maze.webp` — Maze ICE (slot `ops`, key `maze`)

A square tangle of glowing cyan corridors with a single red marker in its centre.

### `op-black.webp` — Black ICE (slot `ops`, key `black`)

A solid black hexagon with a thin red outline and a faint white crack running across it. The most dangerous, so it
looks the coldest.

### `op-worm.webp` — Worm virus (slot `ops`, key `worm`)

A segmented lime-green worm of glowing cells wriggling in an S shape, with a magenta head.

### `op-leech.webp` — Leech virus (slot `ops`, key `leech`)

A small lime blob with a round mouth, clamped on to a cyan coin and with a few drained sparkles falling away.

### `op-bomb.webp` — Logic bomb (slot `ops`, key `bomb`)

A round dark sphere with a tiny red digital clock face, three thin cyan wires coming out of its top.

### `op-mine.webp` — Net mine (slot `ops`, key `mine`)

A flat round plate lying on a grid line, with four tiny spikes and a single blinking red light.

**Places**

### `building-broker.webp` — Program broker (slot `buildings`, key `broker`)

A small neon-lit shop front on a rainy street, with shelves of glowing chips behind a dark glass window.

### `building-tech.webp` — Tech workshop (slot `buildings`, key `tech`)

A cluttered back-room bench with an open deck, a soldering tool, a stack of cables and a single hanging lamp.

### `building-board.webp` — Message board (slot `buildings`, key `board`)

A big glowing grid screen with a handful of small messages pinned on it, each a different colour of light.

**Systems on the grid**

### `terrain-bank.webp` — Bank system (slot `terrain`, key `bank`)

A tall glass tower with a vault door at its base and rings of cyan light stacked up its side.

### `terrain-corp.webp` — Corporate system (slot `terrain`, key `corp`)

A set of three sleek towers joined by bridges, with a glowing ring on the tallest.

### `terrain-gov.webp` — Government system (slot `terrain`, key `gov`)

A broad flat-roofed building with a row of pillars and a small dome, all lit in steel grey and cyan.

### `terrain-lab.webp` — Research system (slot `terrain`, key `lab`)

A round dome crowded with antennas and sensor rods, with a glowing lime window and a thin beam of light at its tip.

### `terrain-relay.webp` — Public relay (slot `terrain`, key `relay`)

A thin pole with several dishes and a gentle cyan pulse, standing in an open lit plaza.

**Credits and stats**

### `resource-credits.webp` — Credits (slot `resources`, key `credits`)

A glowing cyan coin with a hexagon at its centre and a faint stack of two more behind it.

### `resource-int.webp` — Intelligence (slot `resources`, key `int`)

A cyan outline of a head in profile with a bright geometric brain-like pattern of hexagons in it.

### `resource-ref.webp` — Reflexes (slot `resources`, key `ref`)

A lime lightning bolt crossing a circle, with a faint trail of afterimages.

### `resource-body.webp` — Body (slot `resources`, key `body`)

A steel-grey fist with cyan seams running along its knuckles.

### `resource-luck.webp` — Luck (slot `resources`, key `luck`)

A magenta die showing five lit pips with a small clover leaf of light above it.

**Scenes**

These pictures have no engine slot yet: they wait for a page that shows them. Generate them opaque (no transparent
background) at 3:2, 1536 x 1024, and put the Style block first. The file kind is `scene`.

### `scene-jack.webp` — Jacking in (scene)

A runner in a dark room with a cable running from a neck port to a deck, their face lit cyan by a floating grid of
light.

### `scene-ice.webp` — Facing ICE (scene)

A lone cyan runner figure facing a great red-eyed wall of hexagons inside a dark corridor of glowing lines.

### `scene-grid.webp` — The grid of systems (scene)

A wide view of a luminous grid of glowing nodes joined by lines, with a few bright towers rising from it and a
runner's path in cyan.

### `scene-crash.webp` — Dumped from the net (scene)

A runner thrown back from a deck in a dark room, a shower of sparks and a cracked, dimmed screen. Dramatic but not
violent.

### `scene-payday.webp` — A good run (scene)

A smiling runner in a small room counting a stack of glowing credits from a lit deck, with rain on the window behind.

## Later

Nothing is left over, except the node graphs of each system, if the engine gets a slot for them.
