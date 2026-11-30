<?php

use arnoson\KirbyStats\Interval;
use arnoson\KirbyStats\KirbyStats;
use arnoson\KirbyStats\StatsView;

beforeEach(function () {
  KirbyStats::mockOptions([]);
  KirbyStats::resetMockTime();
});

afterEach(function () {
  KirbyStats::clear();
});

it('adds the filtered page to the breadcrumb', function () {
  $link = 'stats/7-days/page/a';
  expect(StatsView::createLatestView('7-days', 'a')['breadcrumb'])->toBe([
    ['label' => page('a')->title()->value(), 'link' => $link],
  ]);
  expect(StatsView::createLatestView('7-days')['breadcrumb'])->toBe([]);

  $week = StatsView::createIntervalView(
    Interval::WEEK,
    new DateTimeImmutable('2026-11-23'),
    'a',
  );
  expect($week['breadcrumb'][0]['link'])->toBe('stats/week/2026-11-23/page/a');
});
