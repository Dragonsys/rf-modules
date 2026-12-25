<?php

declare(strict_types=1);

/**
 * Checks for Once A Day Dynasty (rulesets/orders/dynasty) against a RealmForge checkout, while the game is being forged:
 * the package has no problems and joins the Orders family, its config is still identity only (no game sections, so a
 * server shows "being forged"), its two themes are whole and named, and its pictures are all there within the engine's
 * limits, the unused unit and terrain pictures included. The checks of the game itself come with the build.
 *
 *   php tests/orders/dynasty.php <path to realmforge> [<rulesets folder>, default rulesets/orders]
 */
$usage = "tests/orders/dynasty.php";
require dirname(__DIR__) . "/lib/check.php";
use RealmForge\Core\Images;
use RealmForge\Core\Rulesets;

if (!class_exists(\RealmForge\Orders\Rulesets\OrdersRulesetSchema::class)) {
    echo "skipped: this engine has no Orders family\n";
    finish();
}

check('package has no problems', Rulesets::problems($dir)['dynasty'] ?? [], []);
check('it is an Orders game', Rulesets::family('dynasty', $dir), 'orders');
$manifest = json_decode((string)file_get_contents("$dir/dynasty/ruleset.json"), true);
check('the manifest', [$manifest['key'], $manifest['name'], $manifest['engine']], ['dynasty', 'Once A Day Dynasty', '^0.7']);

$config = Rulesets::load('dynasty', $dir);
$schema = new \RealmForge\Orders\Rulesets\OrdersRulesetSchema();
check('the identity is whole', $schema->identity($config), []);
check('no game sections yet, so it shows "being forged"', $schema->identityOnly($config), true);

// The themes, read the way ConfigOrdersRuleset reads them
$look = new class ($config) {
    public function __construct(private array $config)
    {
    }

    public function theme(): array
    {
        $themes = [];
        foreach ($this->config['themes'] as $key => $def) {
            $themes[(string)$key] = \RealmForge\Core\Themes::definition($def);
        }
        return ['base' => \RealmForge\Core\Themes::definition($this->config['theme'] ?? null), 'themes' => $themes,
            'default' => $this->config['default_theme'] ?? null];
    }
};
check('the themes', themeProblems($look, "$dir/dynasty/lang/en.php", 'parchment:serif candlelight:serif / parchment'), []);

// The pictures: the three the config names now, and the unit and terrain pictures that wait in assets/ for the build
$images = Images::normalize($config['images']);
check('the logo, banner and favicon', [$images['logo'], $images['banner'], $images['favicon']], ['logo.webp', 'banner.webp', 'favicon.png']);
check('the named pictures are all there, within the limits', Images::warnings('dynasty', $config['images'], $dir), []);
$waiting = ['unit-banner', 'terrain-plain', 'terrain-forest', 'terrain-hill', 'terrain-marsh', 'terrain-mountain'];
$problems = [];
foreach ($waiting as $name) {
    $problems = [...$problems, ...Images::fileWarnings("$dir/dynasty/assets/$name.webp", "$name.webp", false)];
}
check('the unit and terrain pictures are there, within the limits', $problems, []);
check('nothing else in assets/', count(glob("$dir/dynasty/assets/*")), 3 + count($waiting));

finish();
