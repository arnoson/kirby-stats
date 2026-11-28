<?php

use Kirby\Panel\Area;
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
