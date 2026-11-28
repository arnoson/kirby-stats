<?php

use Kirby\Data\Yaml;
use Kirby\Filesystem\Dir;
use Kirby\Filesystem\F;
use Kirby\Panel\Area;
use Kirby\Toolkit\A;
use Kirby\Toolkit\I18n;

it('names the area Statistics in the Panel language', function () {
  $definition = kirby()
    ->plugin('arnoson/kirby-stats')
    ->extends()
    ['areas']['stats']();
  $area = new Area('stats', ...$definition);

  $locale = I18n::$locale;
  I18n::$locale = 'de';
  expect($area->label())->toBe('Statistik');
  expect($area->title())->toBe('Statistik');
  I18n::$locale = 'en';
  expect($area->label())->toBe('Statistics');
  I18n::$locale = $locale;
});

it('translates every key for every Panel language', function () {
  $dir = dirname(__DIR__) . '/translations';
  $keys = array_keys(Yaml::read("$dir/en.yml"));
  $languages = A::map(
    Dir::files(dirname(__DIR__) . '/kirby/i18n/translations'),
    fn($file) => F::name($file),
  );

  expect(A::map(Dir::files($dir), fn($file) => F::name($file)))->toBe(
    $languages,
  );

  foreach ($languages as $language) {
    $translation = Yaml::read("$dir/$language.yml");
    expect(array_keys($translation))->toBe($keys, $language);
    expect(array_filter($translation))->toHaveCount(count($keys), $language);
    expect($translation['change'])->toContain('{change}');
  }
});
