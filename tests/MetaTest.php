<?php

use arnoson\KirbyStats\Interval;
use arnoson\KirbyStats\KirbyStats;

const META_DESKTOP = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:83.0) Gecko/20100101 Firefox/83.0';
const META_PHONE = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';
const META_TABLET = 'Mozilla/5.0 (iPad; CPU OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1';

beforeEach(function () {
  KirbyStats::mockOptions([]);
  KirbyStats::resetMockTime();
  $_SERVER = [
    'HTTP_USER_AGENT' => META_DESKTOP,
    'HTTP_HOST' => 'localhost:8888',
  ];
});

afterEach(function () {
  KirbyStats::clear();
  KirbyStats::resetMockTime();
});

/**
 * Sends one page view, as a new visit unless `$isVisit` is false, and
 * the source header unless `$source` is null.
 */
function metaView(
  string $id,
  DateTimeImmutable $date,
  bool $isVisit = true,
  ?string $source = null,
) {
  KirbyStats::mockTime($date);
  $_SERVER['HTTP_IF_MODIFIED_SINCE'] = $isVisit
    ? null
    : $date
      ->setTimezone(new DateTimeZone('UTC'))
      ->modify('-1 hour')
      ->format('D, d M Y H:i:s \G\M\T');

  if ($source === null) {
    unset($_SERVER['HTTP_KIRBY_STATS_SOURCE']);
  } else {
    $_SERVER['HTTP_KIRBY_STATS_SOURCE'] = $source;
  }

  KirbyStats::processRequest($id, $date);
}

function metaData(string $category, ?string $id = null): array {
  $now = new DateTimeImmutable();
  $data = KirbyStats::data(
    $now->modify('-1 month'),
    $now->modify('tomorrow'),
    Interval::DAY,
    $id,
  );
  return $data['meta'][$category];
}

it('groups visits by device type', function () {
  $now = new DateTimeImmutable();

  metaView('a', $now);
  $_SERVER['HTTP_USER_AGENT'] = META_PHONE;
  metaView('a', $now);
  metaView('b', $now);
  $_SERVER['HTTP_USER_AGENT'] = META_TABLET;
  metaView('a', $now);
  // Only visits collect meta data.
  metaView('a', $now, isVisit: false);

  expect(metaData('device'))->toBe([
    'desktop' => 1,
    'mobile' => 2,
    'tablet' => 1,
  ]);
  expect(metaData('device', 'b'))->toBe(['mobile' => 1]);
});

it('records the source of a visit', function () {
  $now = new DateTimeImmutable();

  metaView('a', $now, source: 'www.Example.com');
  metaView('a', $now, source: 'example.com');
  metaView('a', $now, source: rawurlencode('Newsletter Herbst'));
  metaView('b', $now, source: '');
  // Internal navigation sends no source.
  metaView('b', $now);
  // A source without a new visit doesn't count.
  metaView('b', $now, isVisit: false, source: 'example.com');

  expect(metaData('source'))->toBe([
    '' => 1,
    'example.com' => 2,
    'newsletter herbst' => 1,
  ]);
  expect(metaData('source', 'b'))->toBe(['' => 1]);
});

it('keeps only the host of a referrer url and drops the own host', function () {
  $_SERVER['HTTP_KIRBY_STATS_SOURCE'] = rawurlencode(
    'https://www.example.org/path?query=1',
  );
  expect(KirbyStats::source())->toBe('example.org');

  $_SERVER['HTTP_KIRBY_STATS_SOURCE'] = 'www.localhost';
  expect(KirbyStats::source())->toBeNull();

  $_SERVER['HTTP_HOST'] = 'www.example.net';
  $_SERVER['HTTP_KIRBY_STATS_SOURCE'] = 'example.net';
  expect(KirbyStats::source())->toBeNull();
  $_SERVER['HTTP_HOST'] = 'localhost:8888';

  $_SERVER['HTTP_KIRBY_STATS_SOURCE'] = str_repeat('a', 100);
  expect(KirbyStats::source())->toHaveLength(64);

  unset($_SERVER['HTTP_KIRBY_STATS_SOURCE']);
  expect(KirbyStats::source())->toBeNull();
});
