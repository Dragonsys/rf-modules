# Crystal Wastes: images

What pictures the original games had, which RealmForge slots Crystal Wastes is likely to use, and prompts to generate
its own pictures. The ruleset is not built yet (`config.php` holds only its turn model, and the Saga family is not in
the engine), so only the logo and the banner have prompts. The rest are listed under "Later".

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
The saga family is not in the engine yet, so its slots may change when it is built.

| Slot | Where the engine shows it | Keys |
|------|---------------------------|------|
| `logo` | In the header, before the game's name | none (one picture) |
| `banner` | Top of the front page and the Round page; plays the part of the startup splash and title screen | none |
| `terrain` | The map's terrain; plays the part of the wasteland maps | kinds of ruined land (later) |
| `buildings` | Buildings table and queue | the fortress's vaults, tolls and sensors (later) |
| `resources` | Stores, round pools, market goods | food, water, machine parts (later) |
| `units` | Forces table, War page pickers | gang members and wasteland foes (later) |

## Style

> Painted post-apocalyptic illustration, dusty and sun-bleached with bold shapes and visible grain. Palette: rust
> (#b5532a), sand (#d9b77a), crystal teal (#5ec7c0), dark brown (#3a2a22) and hazy sky ochre (#c98f6a). Light is low
> and hard from a setting sun on the left, with a teal glow from the crystals. Original artwork, no text or lettering,
> no logos or watermarks, no borders. Icons on a transparent background, centred, one subject, a clear silhouette that
> still reads at 32-64 px.

No palette is set in the README, so I chose this one to fit a crystal wasteland. Sizes: generate icons square
(1024 x 1024) and scale them down to 256 x 256; the logo square, scaled to 512; the banner 3:1, scaled to 2400 x 800.
The engine's limits are 512 KB and 1024 px a side (2400 for the banner), at most 300 images.

## Prompts

### `logo.webp` — Logo (slot `logo`)

A cluster of jagged teal crystals rising from a cracked disc of dry earth, with a small round gear half-buried at its
base. One bold emblem, centred on a transparent background.

### `banner.webp` — Banner (slot `banner`)

A wide ruined plain at sunset: broken towers and rusted wrecks, glowing teal crystal spires in the distance, a walled
fortress with a lookout mast on the left, a lone traveller with a pack on a ridge. A calm hazy sky on the right leaves
room for the page's text. 3:1 landscape.

## Later

Prompt these once the ruleset has its keys:

- `terrain`: each kind of land on the map (ruins, crystal fields, dry flats, roads and the like).
- `buildings`: the fortress's vaults, tolls, sensors and the cities' places.
- `resources`: food, water and the machine parts of the long quest.
- `units`: gang members and the dangers of the wastes.
- Gang emblems, if the engine gets a slot for them.
