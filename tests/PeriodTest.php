<?php

use arnoson\KirbyStats\Interval;
use arnoson\KirbyStats\KirbyStats;

beforeEach(function () {
  KirbyStats::mockOptions([]);
  KirbyStats::resetMockTime();
  $_SERVER = [
    'HTTP_USER_AGENT' =>
      'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:83.0) Gecko/20100101 Firefox/83.0',
    'HTTP_HOST' => 'localhost:8888',
  ];
});

afterEach(function () {
  KirbyStats::clear();
  KirbyStats::resetMockTime();
});

function periodVisit(string $id, DateTimeImmutable $date, string $agent = '') {
  KirbyStats::mockTime($date);
  $_SERVER['HTTP_IF_MODIFIED_SINCE'] = null;
  if ($agent) {
    $_SERVER['HTTP_USER_AGENT'] = $agent;
  }
  KirbyStats::processRequest($id, $date);
}

it('ends a period before the next one starts', function () {
  KirbyStats::mockOptions(['interval' => 'day']);
  $monday = new DateTimeImmutable('monday last week');

  periodVisit('a', $monday->modify('10:00'));
  periodVisit('a', $monday->modify('+7 days 10:00'));

  $data = KirbyStats::data(
    $monday,
    Interval::WEEK->endOf($monday),
    Interval::DAY,
  );

  expect($data['totalTraffic']['a']['visits'])->toBe(1);
  expect(array_sum($data['meta']['browser']))->toBe(1);
});
