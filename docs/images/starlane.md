# Starlane Traders: images

What pictures the originals had, which RealmForge slots Starlane Traders is likely to use, and prompts to generate its
own pictures. The ruleset is not built yet (`config.php` holds only its turn model, and the Traders family is not in
the engine), so only the logo and the banner have prompts. The rest are listed under "Later".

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
The traders family is not in the engine yet, so its slots may change when it is built.

| Slot | Where the engine shows it | Keys |
|------|---------------------------|------|
| `logo` | In the header, before the game's name | none (one picture) |
| `banner` | Top of the front page and the Round page; plays the part of the title screens | none |
| `units` | Forces table, War page pickers, market goods; plays the part of the ship pictures and the fighter and mine icons | the ship classes, fighters, mines (later) |
| `land_types` | Land table and settle form; plays the part of the planet pictures | the planet types (later) |
| `buildings` | Buildings table and queue; plays the part of the port station icon | ports and stations (later) |
| `resources` | Stores, round pools, market goods; plays the part of the cargo icons | ore, organics, goods, energy, colonists (later) |
| `terrain` | The map's terrain | sector kinds (later) |

## Style

> Painted cinematic space illustration with believable worn industrial materials, crisp shapes and subtle glows.
> Palette: deep navy (#0a1a33), cyan (#38c4d8), ochre (#d9a441), gunmetal (#7e8a99) and a warm rim light (#f2c27a).
> Cold starlight from the upper left with a faint warm rim on the opposite edge. Original artwork, no text or
> lettering, no logos or watermarks, no borders. Icons on a transparent background, centred, one subject, a clear
> silhouette that still reads at 32-64 px.

No palette is set in the README, so I chose this one to fit trading in deep space (it is close to the bnt-enhanced
look, on purpose). Sizes: generate icons square (1024 x 1024) and scale them down to 256 x 256; the logo square,
scaled to 512; the banner 3:1, scaled to 2400 x 800. The engine's limits are 512 KB and 1024 px a side (2400 for the
banner), at most 300 images.

## Prompts

### `logo.webp` — Logo (slot `logo`)

A stylised cargo container with a small star above it, set in a thin ring like an orbit. One bold emblem, centred on a
transparent background.

### `banner.webp` — Banner (slot `banner`)

A wide deep-space trade lane: a ring-shaped trading station with docking lights on the left, a bulky cargo hauler and
a slim courier flying away along a line of beacons, a distant ringed planet and blue-violet nebula wisps. A calm dark
star field on the right leaves room for the page's text. 3:1 landscape.

## Later

Prompt these once the ruleset has its keys:

- `units`: each ship class, plus fighters and mines.
- `land_types`: each planet type.
- `buildings`: ports and stations, the starbase.
- `resources`: ore, organics, goods, energy and colonists.
- `terrain`: sector kinds, if the engine shows terrain for this family.
- Factions (the law, pirates, guilds), if the engine gets a slot for them.
