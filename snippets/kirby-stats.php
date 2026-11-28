<?php

/**
 * Loads the tracking script while tracking is enabled.
 *
 * @var array<string, mixed>|null $attrs Extra script attributes, like a CSP nonce
 */

use arnoson\KirbyStats\KirbyStats;

if (!KirbyStats::option('enabled', true)) {
  return;
}

$asset = kirby()->plugin('arnoson/kirby-stats')->asset('stats.js');

echo js($asset->url(), [
  'defer' => true,
  'data-endpoint' => url('kirby-stats'),
  ...$attrs ?? [],
]);
