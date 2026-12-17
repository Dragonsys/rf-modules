# Ashen Baronies: images

The original game had a title screen as its only documented picture. This file lists where RealmForge shows pictures
for Ashen Baronies and the prompts I use to generate its own pictures.

## The original's pictures

**Barren Realms Elite** was a DOS text-mode BBS door game. Its only documented picture screen is the title screen,
an ANSI title screen; one source counts 14 different ones across its versions (v0.601 to v0.988). Sysops could also
replace its ANSI screens with their own (a document called BRANSI.DOC covers this; I could not find it online, so
which screens could be replaced is unverified). Its menus used ANSI colour, but I did not confirm that for each
screen (unverified). I found no RIP, web or Windows bitmap version, and no pictures for regions, troops, spy
missions or attacks.

Sources:

- https://breakintochat.com/blog/2026/05/02/the-many-ansi-title-screens-of-barren-realms-elite/
- https://discmaster.textfiles.com/view/254/BBS%20Toolkit.iso/doors_1/bre00875.zip/SYSOP.DOC
- https://breakintochat.com/wiki/Barren_Realms_Elite

## Where RealmForge shows pictures

| Slot | Shown | Keys |
|------|-------|------|
| `logo` | In the header, before the game's name (plays the title screen's part, with `banner`) | one picture |
| `banner` | At the top of the front page and the Round page (the original's title screen) | one picture |
| `land_types` | In the land table and the settle form | `coast`, `ridge`, `desert`, `farm`, `river`, `foundry`, `city`, `lab` |
| `units` | In the forces table, the unit pickers of the War page and the market's goods | `infantry`, `jet`, `turret`, `tank`, `spy` |
| `ops` | In the War page's books, reports and outcomes | `scout`, `unrest`, `desertion`, `dread`, `sabotage` |
| `attack_types` | In the War page's reports, outcomes and outgoing attacks | `assault`, `strike`, `siege` |
| `resources` | In the stores, the round pools and the market's goods | `gold`, `food`, `tech` |

The ruleset has no `races`, `buildings` or `terrain` slots. Land is called regions in the game's pages.

## Style

Put this block in front of every prompt:

> Hand-painted digital concept art for a post-war fantasy strategy game: a wasteland of ash after a nuclear war, where
> barons rebuild. Gritty, weathered, slightly stylised shapes with visible brush texture. Palette from the game's
> Ember theme: soot black (#161412) and charcoal (#221e1b), ember orange (#d9622b) as the main accent, bone white
> (#e8e2da) and ash grey (#a39a90) for light surfaces, rust (#9c3b12) and amber (#e0a83a) for warm details, with a
> little muted green (#8fb36a) only where something lives. Low, warm light from one side, like embers or a fire out of
> frame, with a thin cool rim light and a haze of ash. Original artwork. No text or lettering of any kind, no logos,
> no watermarks, no borders or frames. Icons: transparent background, one subject centred with clear margins, a bold
> silhouette that still reads at 32-64 px, simple shapes and few small details.

Sizes: I generate icons square (1024 x 1024) and scale them down to 256 x 256, and the logo square, scaled to 512. The
banner is generated at 3:1, 2172 x 724, and used at that size. The engine's limits are 512 KB and 1024 px a side (2400
for the banner), at most 300 images. This ruleset needs 26 pictures: the banner and 25 square ones.

## Prompts

### `logo.webp` — Logo (slot `logo`)

A single heraldic emblem for a barony of the ash: a round, battered iron shield with a cracked rim, a tall tower
silhouette in its centre and an ember glowing in a crack below it. No lettering on the shield.

### `banner.webp` — Banner (slot `banner`)

A wide landscape at dusk: a grey, ash-covered wasteland under a smoky orange sky, with the ruins of a city skyline far
away and a small fortified barony of scrap-iron walls and torches in the middle distance, a torn banner on its tower.
Keep the left and right thirds quiet and dark so page text can sit over them. 3:1, opaque background.

### `land-coast.webp` — Salt coasts (slot `land_types`, key `coast`)

A small stretch of salt coast: a pale crust of salt on dark rock, a shallow grey sea with a line of low waves, and a
tilted wooden jetty with one lantern, as visitors' landing.

### `land-ridge.webp` — Ore ridges (slot `land_types`, key `ridge`)

A jagged ridge of dark rock with glinting veins of rust-red and amber ore, a few broken pick handles and a small
cart of ore at its foot.

### `land-desert.webp` — Sun flats (slot `land_types`, key `desert`)

A flat of cracked pale ground baked by a low orange sun, a row of tilted salvaged solar panels on short posts, and a
bleached skull-shaped rock beside them. No creatures.

### `land-farm.webp` — Farmland (slot `land_types`, key `farm`)

A small plot of tilled soil with rows of thin green shoots, a scarecrow made of scrap and a patched cloth, and a low
fence of bent metal rods. The only green in the picture.

### `land-river.webp` — River valleys (slot `land_types`, key `river`)

A narrow river winding between two dark slopes, its water grey-green with an amber glint, a few reeds on the bank and
a small wooden waterwheel at one side.

### `land-foundry.webp` — Foundries (slot `land_types`, key `foundry`)

A squat brick-and-iron foundry with a tall chimney, a glowing orange furnace door, and a stack of finished iron plates
beside it, thin smoke rising.

### `land-city.webp` — Cities (slot `land_types`, key `city`)

A cluster of tightly packed tall houses, patched with sheet metal, around a taller central tower, with warm lit windows
and a wall of scrap around the whole.

### `land-lab.webp` — Labs (slot `land_types`, key `lab`)

A small domed workshop with a round window, a copper coil on its roof giving off a faint amber spark, and a bench
visible in the doorway with a glass flask on it.

### `unit-infantry.webp` — Infantry (slot `units`, key `infantry`)

A lone foot soldier seen from the front, in patched plate and a dented iron helmet with a face wrap, holding a short
spear upright and a round shield on the other arm.

### `unit-jet.webp` — Jets (slot `units`, key `jet`)

A battered single-seat jet seen from above and slightly in front, swept wings with scorched panels, one engine glowing
ember orange at the rear. Flying, no ground.

### `unit-turret.webp` — Turrets (slot `units`, key `turret`)

A squat stone-and-iron gun turret on a round base, with one thick barrel pointing up and to the right, sandbags at its
foot and a rusted ladder on its side.

### `unit-tank.webp` — Tanks (slot `units`, key `tank`)

A heavy, slab-sided tank with scrap armour plates welded on, a short thick barrel, wide worn tracks and a faint ember
glow from its exhaust pipe, seen from the front and a little from the side.

### `unit-spy.webp` — Spies (slot `units`, key `spy`)

A hooded figure in a long ash-grey cloak, face hidden in shadow, one hand holding a small folded note and the other a
shuttered lantern, standing half turned away.

### `op-scout.webp` — Scout (slot `ops`, key `scout`)

A brass spyglass held in a gloved hand, aimed to the upper right, with a small glint of orange light at its lens.

### `op-unrest.webp` — Stir unrest (slot `ops`, key `unrest`)

A raised fist holding a flaming torch, with a few small flames drifting off it, and a cracked loaf of bread lying below.

### `op-desertion.webp` — Buy deserters (slot `ops`, key `desertion`)

A fat leather purse of gold coins, open, with a few coins falling, and beside it a dropped spear lying on the ground.

### `op-dread.webp` — Sow dread (slot `ops`, key `dread`)

A tall dark crow with its wings spread wide on a broken post, one glowing ember-orange eye, ash drifting around it.

### `op-sabotage.webp` — Sabotage the stores (slot `ops`, key `sabotage`)

A wooden storehouse crate with a lit fuse running from it, a thin curl of smoke at the fuse's end, and a spilled
handful of grain at its base.

### `attack-assault.webp` — Assault (slot `attack_types`, key `assault`)

A charging line of three iron spears pointing to the right over a torn banner, with dust thrown up behind them.

### `attack-strike.webp` — Lightning strike (slot `attack_types`, key `strike`)

A jagged fork of bright amber lightning striking down into a cracked shield, with sparks splitting off from the
impact.

### `attack-siege.webp` — Siege (slot `attack_types`, key `siege`)

A wooden battering ram with an iron ram's head, braced under a pitched roof of planks, on heavy wheels, in front of a
cracked stone wall.

### `resource-gold.webp` — Gold (slot `resources`, key `gold`)

A small stack of three thick worn gold coins, rough-edged and slightly tarnished, with a warm ember glint on the top
one. No markings on the coins.

### `resource-food.webp` — Rations (slot `resources`, key `food`)

A burlap sack tied at the neck, spilling a little grain, with a round loaf of dark bread and a wrapped cheese leaning
against it.

### `resource-tech.webp` — Tech points (slot `resources`, key `tech`)

A single toothed brass gear with a smaller gear meshing into it, a spark of amber light between the teeth, and a
circuit-like pattern of fine lines worn into its face.
