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
 * Sends one page view, as a new visit unless `$isVisit` is false.
 */
function metaView(string $id, DateTimeImmutable $date, bool $isVisit = true) {
  KirbyStats::mockTime($date);
  $_SERVER['HTTP_IF_MODIFIED_SINCE'] = $isVisit
    ? null
    : $date
      ->setTimezone(new DateTimeZone('UTC'))
      ->modify('-1 hour')
      ->format('D, d M Y H:i:s \G\M\T');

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
