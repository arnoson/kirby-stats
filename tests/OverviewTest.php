<?php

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

/**
 * Sends one page view, as a new visit unless `$isVisit` is false.
 */
function overviewView(
  string $id,
  DateTimeImmutable $date,
  bool $isVisit = true,
) {
  KirbyStats::mockTime($date);
  $_SERVER['HTTP_IF_MODIFIED_SINCE'] = $isVisit
    ? null
    : $date
      ->setTimezone(new DateTimeZone('UTC'))
      ->modify('-1 hour')
      ->format('D, d M Y H:i:s \G\M\T');

  KirbyStats::processRequest($id, $date);
}

it('compares a running day with the same hours of the day before', function () {
  $today = new DateTimeImmutable('today');

  overviewView('a', $today->modify('-3 days 10:00'));
  overviewView('a', $today->modify('-1 day 08:00'));
  overviewView('a', $today->modify('-1 day 18:00'));
  overviewView('a', $today->modify('09:00'));
  overviewView('a', $today->modify('10:00'), isVisit: false);
  KirbyStats::mockTime($today->modify('12:00'));

  $totals = KirbyStats::comparison(
    $today,
    $today->modify('tomorrow'),
    $today->modify('yesterday'),
  );

  expect($totals['current'])->toBe([
    'views' => 2,
    'visits' => 1,
    'visitors' => 0,
  ]);
  expect($totals['compared'])->toBe($totals['current']);
  expect($totals['previous'])->toBe([
    'views' => 1,
    'visits' => 1,
    'visitors' => 0,
  ]);
});

it('compares only finished days of a running range', function () {
  KirbyStats::mockOptions(['interval' => 'day']);
  $today = new DateTimeImmutable('today');
  $from = $today->modify('-2 days');

  overviewView('a', $from->modify('-10 days 10:00'));
  overviewView('a', $from->modify('-3 days 10:00'));
  overviewView('a', $from->modify('-1 day 10:00'));
  overviewView('a', $today->modify('-1 day 10:00'));
  overviewView('a', $today->modify('09:00'));
  KirbyStats::mockTime($today->modify('12:00'));

  $totals = KirbyStats::comparison(
    $from,
    $today->modify('tomorrow'),
    $from->modify('-3 days'),
  );

  expect($totals['current']['visits'])->toBe(2);
  expect($totals['compared']['visits'])->toBe(1);
  expect($totals['previous']['visits'])->toBe(1);

  // Nothing has finished on the first day of a period.
  $totals = KirbyStats::comparison(
    $today,
    $today->modify('tomorrow'),
    $today->modify('yesterday'),
  );
  expect($totals['current']['visits'])->toBe(1);
  expect($totals['compared'])->toBeNull();
});

it('skips the comparison when tracking started later', function () {
  $today = new DateTimeImmutable('today');

  overviewView('a', $today->modify('-1 day 08:00'));
  overviewView('a', $today->modify('09:00'));
  KirbyStats::mockTime($today->modify('12:00'));

  $totals = KirbyStats::comparison(
    $today,
    $today->modify('tomorrow'),
    $today->modify('-2 days'),
  );

  expect($totals['current']['views'])->toBe(1);
  expect($totals['compared'])->toBeNull();
  expect($totals['previous'])->toBeNull();
});

it('passes the totals to the view', function () {
  $now = new DateTimeImmutable();

  overviewView('a', $now->modify('-20 days'));
  overviewView('a', $now->modify('-10 days'));
  overviewView('a', $now);
  KirbyStats::resetMockTime();

  $view = StatsView::createLatestView('7-days', 'a');

  expect($view['props']['totals']['current']['views'])->toBe(1);
  expect($view['props']['totals']['previous']['views'])->toBe(1);
});
