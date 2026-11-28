<?php

namespace arnoson\KirbyStats;
use DateTimeImmutable;
use Kirby\Toolkit\Str;

class StatsView {
  public static function createIntervalView(
    Interval $interval,
    DateTimeImmutable $date,
    ?string $id = null,
  ) {
    $now = new DateTimeImmutable();
    $current = $interval->startOf($date);
    $last = $interval->startOfLast($date);
    $next = $interval->startOfNext($date);

    $hasLast = $last > KirbyStats::getFirstTime();
    $hasNext = $next < $now;
    $format = $interval === 'month' ? 'Y-m' : 'Y-m-d';

    $from = $current;
    $to = $interval->endOf($date);

    // Url params
    $pageParam = $id ? '/page/' . static::encodePageParam($id) : '';
    $intervalParam = $interval->name();
    $currentParam = $current->format($format);
    $lastParam = $last->format($format);
    $nextParam = $next->format($format);

    // Urls
    $urls = [
      ...static::urls($id),
      'withPage' => "stats/$intervalParam/$currentParam/page/{{slug}}",
      'withoutPage' => "stats/$intervalParam/$currentParam",
    ];
    if ($hasLast) {
      $urls['last'] = "stats/$intervalParam/{$lastParam}$pageParam";
    }
    if ($hasNext) {
      $urls['next'] = "stats/$intervalParam/{$nextParam}$pageParam";
    }

    // Labels
    $isToday =
      $interval === Interval::DAY &&
      $current == (new DateTimeImmutable())->setTime(0, 0);
    $labels = [
      'date' => $isToday
        ? t('arnoson.kirby-stats.today')
        : $interval->label($current),
    ];

    // Stats
    $dataInterval = match ($interval) {
      Interval::DAY => Interval::HOUR,
      Interval::YEAR => Interval::MONTH,
      default => Interval::DAY,
    };
    $stats = KirbyStats::data($from, $to, $dataInterval, $id);

    return [
      'component' => 'kirby-stats-main-view',
      'breadcrumb' => static::breadcrumb(
        $id,
        "stats/$intervalParam/{$currentParam}$pageParam",
      ),
      'props' => [
        'stats' => $stats,
        'totals' => KirbyStats::comparison($from, $to, $last, $id),
        'labels' => $labels,
        'urls' => $urls,
        'page' => static::pageProps($id),
        'multiLang' => kirby()->multilang(),
        'current' => $isToday ? 'today' : $interval->name(),
      ],
    ];
  }

  public static function createLatestView(string $range, ?string $id = null) {
    $to = (new DateTimeImmutable())->modify('tomorrow');
    [$modifier, $name, $interval] = match ($range) {
      'today' => ['-1 day', 'today', Interval::HOUR],
      '7-days' => ['-7 days', '7-days', Interval::DAY],
      '30-days' => ['-30 days', '30-days', Interval::DAY],
      '12-months' => ['-12 months', '12-months', Interval::MONTH],
    };
    $label = t("arnoson.kirby-stats.$name");
    // Whole entries of the interval: the running one counts, the oldest
    // partial one doesn't. The last 12 months end with the current month.
    $to = static::ceil($interval, $to);
    $from = static::ceil($interval, $to->modify($modifier));

    // For a single day view, users can navigate using prev/next buttons.
    // However, for ranges like "last 7 days" or "last 30 days", navigation
    // isn't possible since these are rolling windows rather than fixed intervals
    if ($range === 'today') {
      return static::createIntervalView(Interval::DAY, $from, $id);
    }

    $urls = [
      ...static::urls($id),
      'withPage' => "stats/$range/page/{{slug}}",
      'withoutPage' => "stats/$range",
    ];

    $stats = KirbyStats::data($from, $to, $interval, $id);
    $pageParam = $id ? '/page/' . static::encodePageParam($id) : '';

    return [
      'component' => 'kirby-stats-main-view',
      'breadcrumb' => static::breadcrumb($id, "stats/{$range}$pageParam"),
      'props' => [
        'stats' => $stats,
        'totals' => KirbyStats::comparison(
          $from,
          $to,
          $from->modify($modifier),
          $id,
        ),
        'labels' => ['date' => $label],
        'urls' => $urls,
        'page' => static::pageProps($id),
        'multiLang' => kirby()->multilang(),
        'current' => $range,
      ],
    ];
  }

  /**
   * Returns the date if it starts an entry of the interval, or the start of the
   * next entry.
   */
  protected static function ceil(
    Interval $interval,
    DateTimeImmutable $date,
  ): DateTimeImmutable {
    return $interval->startOf($date) == $date
      ? $date
      : $interval->startOfNext($date);
  }

  /**
   * Adds the filtered page to the breadcrumb after the area.
   */
  protected static function breadcrumb(?string $id, string $link): array {
    if (!$id) {
      return [];
    }

    return [['label' => Helpers::pathTitle($id), 'link' => $link]];
  }

  /**
   * The page filter with a link to the page in the Panel, if it exists.
   */
  protected static function pageProps(?string $id = null): ?array {
    if (!$id) {
      return null;
    }

    $page = page($id === '/home' ? option('home', 'home') : $id);

    return [
      'id' => $id,
      'title' => Helpers::pathTitle($id),
      'link' => $page?->panel()->url(true),
    ];
  }

  /**
   * The base urls needed for every view.
   */
  protected static function urls(?string $pageId = null) {
    $now = new DateTimeImmutable();
    $pageParam = $pageId ? static::encodePageParam($pageId) : '';

    $intervals = match (KirbyStats::interval()) {
      Interval::HOUR => [
        Interval::DAY,
        Interval::WEEK,
        Interval::MONTH,
        Interval::YEAR,
      ],
      Interval::DAY => [Interval::WEEK, Interval::MONTH, Interval::YEAR],
      Interval::WEEK => [Interval::MONTH, Interval::YEAR],
      Interval::MONTH => [Interval::YEAR],
    };

    $intervalUrls = [];
    foreach ($intervals as $interval) {
      $name = $interval->name();
      $param = $interval->slug($now);
      $intervalUrls[$name] = "stats/$name/$param";
      if ($pageParam) {
        $intervalUrls[$name] .= "/page/$pageParam";
      }
    }

    $ranges = match (KirbyStats::option('interval')) {
      'hour' => ['today', '7-days', '30-days', '12-months'],
      'day' => ['7-days', '30-days', '12-months'],
      'week' => ['30-days', '12-months'],
      'month' => ['12-months'],
    };
    $rangeUrls = [];
    foreach ($ranges as $name) {
      $rangeUrls[$name] = "stats/$name";
      if ($pageParam) {
        $rangeUrls[$name] .= "/page/$pageParam";
      }
    }

    return ['interval' => $intervalUrls, 'range' => $rangeUrls];
  }

  /**
   * Return the page id from the page url param.
   */
  public static function decodePageParam(string $path) {
    return Str::replace($path, '+', '/');
  }

  /**
   * Return the url param from a page's id.
   */
  public static function encodePageParam(string $path) {
    return Str::replace($path, '/', '+');
  }
}

return fn() => [
  'label' => 'arnoson.kirby-stats.title',
  'icon' => 'chart',
  'menu' => true,
  'link' => 'stats',
  'views' => [
    [
      'pattern' => 'stats',
      'action' => fn() => StatsView::createLatestView(
        match (KirbyStats::option('interval')) {
          'hour' => 'today',
          'day' => '7-days',
          'week' => '30-days',
          'month' => '12-months',
        },
      ),
    ],
    [
      'pattern' => 'stats/(:any)/page/(:any)',
      'action' => fn($range, $page) => StatsView::createLatestView(
        $range,
        StatsView::decodePageParam($page),
      ),
    ],
    [
      'pattern' => 'stats/(:any)',
      'action' => fn($range) => StatsView::createLatestView($range),
    ],
    [
      'pattern' => 'stats/(:any)/(:any)/page/(:any)',
      'action' => fn($interval, $date, $page) => StatsView::createIntervalView(
        Interval::fromName($interval),
        new DateTimeImmutable($date),
        StatsView::decodePageParam($page),
      ),
    ],
    [
      'pattern' => 'stats/(:any)/(:any)',
      'action' => fn($interval, $date) => StatsView::createIntervalView(
        Interval::fromName($interval),
        new DateTimeImmutable($date),
      ),
    ],
  ],
];
