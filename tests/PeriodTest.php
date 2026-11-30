<?php

use arnoson\KirbyStats\Interval;
use arnoson\KirbyStats\KirbyStats;
use arnoson\KirbyStats\StatsView;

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

it('stores meta data per day for daily traffic', function () {
  KirbyStats::mockOptions(['interval' => 'day']);
  $today = new DateTimeImmutable('today');

  periodVisit(
    'a',
    $today->modify('-1 day 10:00'),
    'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_0) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Safari/605.1.15',
  );
  periodVisit(
    'a',
    $today->modify('10:00'),
    'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:83.0) Gecko/20100101 Firefox/83.0',
  );

  $data = KirbyStats::data($today, $today->modify('tomorrow'), Interval::DAY);

  expect($data['meta']['browser'])->toBe(['Firefox' => 1]);
});

it('ends the last 12 months with the current month', function () {
  periodVisit('a', new DateTimeImmutable());
  KirbyStats::resetMockTime();

  $view = StatsView::createLatestView('12-months');
  $traffic = $view['props']['stats']['traffic'];

  expect($traffic)->toHaveCount(12);
  expect(array_key_last($traffic))->toBe(
    Interval::MONTH->startOf(new DateTimeImmutable())->getTimestamp(),
  );
  expect($view['props']['totals']['current']['visits'])->toBe(1);
  expect($view['props']['stats']['totalTraffic']['a']['visits'])->toBe(1);
});
