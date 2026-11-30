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

it(
  'injects the tracking script before the head end while enabled',
  function () {
    $html = '<html><head><title>A</title></head><body></body></html>';
    $apply = fn(string $contentType, string $html) => kirby()->apply(
      'page.render:after',
      [
        'contentType' => $contentType,
        'data' => [],
        'html' => $html,
        'page' => page('a'),
      ],
      'html',
    );

    expect($apply('html', $html))->toBe($html);

    KirbyStats::mockOptions(['inject' => true]);
    $script = snippet('kirby-stats', [], true);
    $injected = $apply('html', $html);

    expect($injected)->toBe(
      '<html><head><title>A</title>' . $script . '</head><body></body></html>',
    );
    expect($apply('html', $injected))->toBe($injected);
    expect($apply('json', $html))->toBe($html);

    // Minifiers may drop the optional `</head>`.
    $minified = '<html><title>A</title><body class=a><p>A';
    expect($apply('html', $minified))->toBe(
      '<html><title>A</title>' . $script . '<body class=a><p>A',
    );
    expect($apply('html', '<p>A</p>'))->toBe('<p>A</p>');

    KirbyStats::mockOptions(['inject' => true, 'enabled' => false]);
    expect($apply('html', $html))->toBe($html);
  },
);
