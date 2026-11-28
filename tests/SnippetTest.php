<?php

use arnoson\KirbyStats\KirbyStats;

afterEach(function () {
  KirbyStats::mockOptions([]);
});

it('loads the tracking script with the endpoint', function () {
  $html = snippet('kirby-stats', [], true);
  $asset = kirby()->plugin('arnoson/kirby-stats')->asset('stats.js');

  expect($html)
    ->toContain('src="' . $asset->url() . '"')
    ->toContain('defer')
    ->toContain('data-endpoint="' . url('kirby-stats') . '"');
});

it('passes extra script attributes', function () {
  $html = snippet('kirby-stats', ['attrs' => ['nonce' => 'abc123']], true);

  expect($html)->toContain('nonce="abc123"');
});

it('outputs nothing while tracking is disabled', function () {
  KirbyStats::mockOptions(['enabled' => false]);

  expect(snippet('kirby-stats', [], true))->toBe('');
});

it('serves only the tracking script as a public asset', function () {
  $assets = kirby()->plugin('arnoson/kirby-stats')->assets();

  expect($assets->keys())->toBe(['stats.js']);
});
