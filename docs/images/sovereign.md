# Sovereign Stars: images

This file lists which screens of the original game had pictures, and the prompts I use to generate Sovereign Stars'
own pictures for RealmForge.

## The original's pictures

**Solar Realms Elite** was a DOS text-mode door game. I found no RIP, web or Windows bitmap version.

- Title screen: plain text in every official release. ANSI title art came only from replacements that sysops made
  themselves, not from the game's own files.
- Menus and reports: ANSI colour only, no pictures. A 1991 review said the game had no graphics or animation.
- Any other screen with a picture: none found. Per-screen detail beyond the title screen is unverified.

Sources:

- https://breakintochat.com/blog/2026/06/14/the-mystery-of-the-solar-realms-elite-title-screen/
- https://breakintochat.com/wiki/Solar_Realms_Elite
- https://breakintochat.com/blog/2013/02/18/amit-patel-creator-of-solar-realms-elite/

## Where RealmForge shows pictures

The ruleset has no races, buildings or terrain, so those slots stay empty. Its land is called planets (`term.land`).

| Slot | Where the engine shows it | Keys |
|------|---------------------------|------|
| `logo` | In the header, before the game's name. Plays the part of the original's title screen, with `banner` | - |
| `favicon` | The icon in the browser's tab: the logo, scaled to a 256 px PNG | - |
| `banner` | At the top of the front page and the Round page. Plays the part of the original's title screen | - |
| `land_types` | In the land table and the settle form | `ore`, `tourism`, `petroleum`, `food`, `urban`, `education`, `research`, `government`, `supply`, `antipollution`, `ruin` |
| `units` | In the forces table, the unit pickers of the War page and the market's goods | `soldier`, `fighter`, `station`, `general`, `carrier`, `heavy`, `light`, `mothership`, `agent` |
| `ops` | In the War page's books, reports and outcomes | `spy`, `treaties`, `insurgents`, `dissension`, `demoralize`, `bribe`, `bombing`, `hostages`, `scout_pirates` |
| `attack_types` | In the War page's reports, outcomes and outgoing attacks | `invasion`, `ambush`, `hunt`, `nova`, `toxin`, `psionic` |
| `resources` | In the stores, the round pools and the market's goods | `credits`, `food`, `command`, `deposits`, `nova_bomb`, `toxin_bomb`, `psionic_bomb` |

## Style

Put this block in front of every prompt:

> Original stylized digital painting for a space strategy game, with a refined, cinematic, softly rendered look and
> crisp clean shapes. Palette from the game's Deep space theme: near-black navy (#070b14) and dark slate blue (#0f1626),
> cold off-white (#dbe4f2) for highlights, one bright cyan accent (#4fd1e0), with small touches of warm gold (#f5c451),
> green (#5fd38d) and red (#ff6b6b) only where the subject needs them. Cold starlight from the upper left, a faint
> warm rim light from the lower right, a thin luminous edge where a surface meets space. Original artwork, no text or
> lettering, no logos or watermarks, no borders or frames. Icons: a transparent background, one subject centred with
> generous margins, a clear silhouette that still reads at 32-64 px, no stars or scenery behind it.

The game's second theme, Bridge, uses amber (#ffb347) on near-black brown. I do not generate a second set; the
pictures use the Deep space palette and sit on both themes' dark backgrounds.

Sizes: I generate icons square (1024 x 1024) and scale them down to 256 x 256, the logo square and scaled to 512, and
the banner 3:1, scaled to 2172 x 724. The engine's limits are 512 KB and 1024 px a side (2400 for the banner), at
most 300 images. This set is 44 pictures, and the favicon is the logo scaled to a 256 px PNG.

## Prompts

### `logo.webp` — Logo (slot `logo`, and `favicon.png`)

A compact emblem: a small ringed star-world seen from space, with a thin cyan orbit line crossing it and a single
gold point of light on the orbit. Simple, bold shapes that read at 32 px. Square, centred, on a transparent background.

### `banner.webp` — Banner (slot `banner`)

A wide 3:1 panorama of a star empire: a distant sun low at the left edge, several worlds of different colours strung
across a dark galaxy, and a small fleet of ships far off at the right. A deep navy sky with fine sparse stars and
quiet empty space in the middle for the page's text. This one has an opaque background.

### `land-ore.webp` — Mining world (slot `land_types`, key `ore`)

A whole rocky planet seen from space, its crust split by huge open-pit mines and scarred with glowing orange veins of
ore. Grey-brown rock with pinpoints of metal light on the dark side.

### `land-tourism.webp` — Resort world (slot `land_types`, key `tourism`)

A whole tropical planet seen from space: turquoise seas, pale sand islands, a ring of bright white resort domes
along one coast and a small shuttle trail leaving the surface. Warm, welcoming light.

### `land-petroleum.webp` — Fuel world (slot `land_types`, key `petroleum`)

A whole planet seen from space, covered in black oil seas and dotted with refinery towers whose flares burn orange.
A thin dark smog hangs in its upper atmosphere.

### `land-food.webp` — Farm world (slot `land_types`, key `food`)

A whole planet seen from space, its land a patchwork of green and gold fields in huge round irrigation circles,
with blue lakes and soft clouds. A gentle, fertile look.

### `land-urban.webp` — City world (slot `land_types`, key `urban`)

A whole planet seen from space whose land is one dense metropolis, its night side glowing with a web of warm
gold city lights and bright road lines running to the horizon.

### `land-education.webp` — Academy world (slot `land_types`, key `education`)

A whole planet seen from space with a great campus of pale stone towers and domes around a central open square on
its day side. A single cyan beacon rises from the tallest tower, and the sea is calm and blue.

### `land-research.webp` — Laboratory world (slot `land_types`, key `research`)

A whole planet seen from space, sheathed in smooth white and silver laboratory complexes, with a large glass dome
and a ring of antennas glowing cyan on its night side. Clean, precise and cool.

### `land-government.webp` — Capitol world (slot `land_types`, key `government`)

A whole planet seen from space with one grand domed capitol complex on a plateau, ringed by wide boulevards and
tall columns, lit gold on the day side. A small honour fleet orbits above it.

### `land-supply.webp` — Shipyard world (slot `land_types`, key `supply`)

A whole planet seen from space with great industrial slipways and gantries along its coast, and the half-built
hulls of ships rising from them. A scatter of small tugs and welding sparks glow in the air above.

### `land-antipollution.webp` — Scrubber world (slot `land_types`, key `antipollution`)

A whole planet seen from space, studded with rows of tall white scrubber towers breathing clean pale-green vapour into
a hazy sky. Where the vapour passes, the air clears to bright blue.

### `land-ruin.webp` — Ruined world (slot `land_types`, key `ruin`)

A whole planet seen from space whose crust is a broken, charred shell of grey and black, split by long dull red cracks
and pocked with craters where cities stood. No lights on its night side, and a thin ring of drifting dust around it.

### `unit-soldier.webp` — Marines (slot `units`, key `soldier`)

One armoured marine in a sealed space helmet, seen to the waist, with a rifle held across the chest and a steady
stance. Dull steel armour with a cyan visor.

### `unit-fighter.webp` — Strikecraft (slot `units`, key `fighter`)

One sleek single-seat strike craft, swept wings and twin glowing engines, in a banking three-quarter view with the
nose pointing to the upper left.

### `unit-station.webp` — Orbital forts (slot `units`, key `station`)

One armoured orbital fortress: a broad ring of thick plating with gun turrets and missile pods along it, around a
squat central core. Heavy and solid, with a few cyan lights.

### `unit-general.webp` — Commanders (slot `units`, key `general`)

One fleet commander in a dress uniform with a high collar and a gold-braided shoulder cape, seen to the chest, with a
firm gaze and a small gold insignia. Calm and authoritative.

### `unit-carrier.webp` — Tenders (slot `units`, key `carrier`)

One long support ship with an open hangar bay along its flank holding small strike craft in neat rows. A broad,
boxy hull with a bridge tower at the stern.

### `unit-heavy.webp` — Battlecruisers (slot `units`, key `heavy`)

One large battlecruiser, angular and layered, with a broad prow, rows of heavy turrets down its back and big engines
glowing cyan, in a three-quarter view with the nose pointing to the lower left.

### `unit-light.webp` — Frigates (slot `units`, key `light`)

One slim frigate, a narrow hull with a sharp prow, two small gun mounts and a trio of engines. Lighter and faster
looking than a battlecruiser, nose pointing to the upper left.

### `unit-agent.webp` — Operatives (slot `units`, key `agent`)

One hooded operative in a dark cloak, shown as a half-lit figure with the face in shadow and one cyan eye-glint,
holding a small data slate. Quiet and watchful.

### `unit-mothership.webp` — Mothership (slot `units`, key `mothership`)

One colossal mothership, a long, broad-winged hull far larger and more ornate than a battlecruiser, with a vast hangar
mouth glowing cyan at the bow, rows of tiny craft docked along its flanks and a tall command spire crowned with a gold
light. A three-quarter view with the nose pointing to the upper left.

### `op-spy.webp` — Gather intelligence (slot `ops`, key `spy`)

A small spy probe, a round drone with one large glowing cyan lens, sending a thin scanning beam down over a tiny
world below.

### `op-insurgents.webp` — Arm the rebels (slot `ops`, key `insurgents`)

A crate of rifles with its lid open on a tilted pallet, a few rifles leaning out and a torn red banner draped over
one corner.

### `op-dissension.webp` — Sow desertion (slot `ops`, key `dissension`)

A lone marine helmet resting on the ground beside an abandoned rifle, with a trail of footprints leading away from
it into the dark.

### `op-demoralize.webp` — Break their spirit (slot `ops`, key `demoralize`)

A soldier's helmet sagging forward over a slumped shoulder, with a cracked, drooping banner behind it. A cold, grey
and weary mood.

### `op-bombing.webp` — Burn the food stores (slot `ops`, key `bombing`)

A tall silo with a split dome, bursting into orange flame, with sacks of grain spilling from its base and thin smoke
rising.

### `op-hostages.webp` — Seize hostages (slot `ops`, key `hostages`)

A small glowing cyan energy cage, with a seated figure inside and a gold ring-lock on its door, lit from beneath.

### `op-treaties.webp` — Read their accords (slot `ops`, key `treaties`)

A folded, softly glowing document held open, with two gold ring-shaped seals pressed side by side at its foot and a
thin cyan scanning line sliding across it. The page itself is blank.

### `op-bribe.webp` — Bribe their staff (slot `ops`, key `bribe`)

A gloved hand passing a small sealed pouch to another hand over the edge of a console, with two gold coins slipping
out of the pouch and catching the light.

### `op-scout-pirates.webp` — Spy on a pirate band (slot `ops`, key `scout_pirates`)

A small round spy probe with one cyan lens peering out from behind a drifting rock at a jagged, patched pirate raider
with a tattered dark flag, a thin cyan beam running between them.

### `attack-invasion.webp` — Invasion (slot `attack_types`, key `invasion`)

A landing craft descending toward a planet with its engines flaring, a line of drop pods streaking down ahead of it
and a flag planted on the planet's rim.

### `attack-ambush.webp` — Raid by marines (slot `attack_types`, key `ambush`)

Three marines with shouldered rifles leaping from the open ramp of a small dropship in a sharp raiding rush, seen
from the side, with a rising streak of red tracer fire.

### `attack-hunt.webp` — Hunt a pirate band (slot `attack_types`, key `hunt`)

Two strikecraft closing in on a jagged, scrap-patched pirate raider with a tattered dark pennant, a cyan targeting
ring locked around it and a streak of tracer fire between them.

### `attack-nova.webp` — Nova strike (slot `attack_types`, key `nova`)

A single bomb casing falling toward a small planet, and on the planet's surface a blinding gold-white burst with a
ring of fire spreading outward and the crust cracking around it.

### `attack-toxin.webp` — Toxin strike (slot `attack_types`, key `toxin`)

A small bomb casing bursting open above a planet and releasing a spreading veil of sickly pale-green vapour that drifts
down over its surface, the land beneath it faded and wilted.

### `attack-psionic.webp` — Mind strike (slot `attack_types`, key `psionic`)

A small bomb casing sending out concentric rings of cyan light that ripple across a pale marine helmet in front of it,
the visor beginning to crack along fine lines.

### `resource-credits.webp` — Credits (slot `resources`, key `credits`)

A small stack of round gold coins with a ring-shaped mark on the face of the top one, and one coin tipped on its
edge beside the stack.

### `resource-food.webp` — Food (slot `resources`, key `food`)

A sealed supply crate with a sheaf of golden grain and a green leaf on its side, and a spilled handful of grain at
its foot.

### `resource-command.webp` — Flagship (slot `resources`, key `command`)

The unfinished flagship: a grand capital ship with its front half complete and polished, and the rear half still a
skeleton of glowing cyan scaffold lines in a building cradle.

### `resource-deposits.webp` — Bank deposits (slot `resources`, key `deposits`)

A round steel vault door standing slightly open, with warm gold light spilling from the gap and a small stack of gold
coins just inside. A ring of rivets around the door.

### `resource-nova-bomb.webp` — Nova bombs (slot `resources`, key `nova_bomb`)

One heavy bomb resting on a small cradle, its dark casing split along a seam to show a blinding gold-white core, with
a faint glow around the seam.

### `resource-toxin-bomb.webp` — Toxin bombs (slot `resources`, key `toxin_bomb`)

One heavy bomb resting on a small cradle, with a round glass window in its side showing swirling pale-green vapour
inside, and a band of the same green round its middle.

### `resource-psionic-bomb.webp` — Mind bombs (slot `resources`, key `psionic_bomb`)

One heavy bomb resting on a small cradle, with a band of glowing cyan round its middle and three thin cyan rings
rippling outward from its nose.
