<script setup lang="ts">
import { computed, ref } from 'vue'
import chartSection from '../components/chart-section.vue'
import dateNavigation from '../components/date-navigation.vue'
import metaTable from '../components/meta-table.vue'
import pagesSection from '../components/pages-section.vue'
import { Counts, Page, Stats, Totals, Type, Urls } from '../types'

const props = defineProps<{
  stats: Stats
  totals: Totals
  urls: Urls
  labels: Record<string, string>
  page: Page
  multiLang: boolean
  current?: string
}>()

const { t } = window.panel
const selectedType = ref<Type>('visitors')
const type = computed(() => {
  // Visitors can only be stored on the whole site, not per page.
  if (props.page && selectedType.value === 'visitors') return 'visits'
  return selectedType.value
})
const isSite = computed(() => !props.page)

// Visitors are only stored for the whole site, so a page has two tabs.
const tabs = computed(() =>
  (['visitors', 'visits', 'views'] as Type[])
    .filter((name) => isSite.value || name !== 'visitors')
    .map((name) => ({
      name,
      label: t(`arnoson.kirby-stats.${name}`),
      click: () => (selectedType.value = name),
    })),
)

// Kirby translation codes like `pt_BR` or `sr@latin` become locale tags.
const locale = (() => {
  const code = String(window.panel.translation?.code ?? 'en')
    .replace('@latin', '-Latn')
    .replace('_', '-')
  try {
    return Intl.getCanonicalLocales(code)[0] ?? 'en'
  } catch {
    return 'en'
  }
})()

// We could use the user locale here, but some languages don't support compact
// number representation. E.g. in german 1300 is still 1300 instead of 1.3k.
// Other analytic tools use the english compact notation even in the german
// translation so we'll do the same.
const compactNumber = (n: number) =>
  new Intl.NumberFormat('en', {
    notation: 'compact',
    maximumFractionDigits: 1,
  }).format(n)

const ratio = new Intl.NumberFormat(locale, {
  minimumFractionDigits: 1,
  maximumFractionDigits: 1,
})

const percent = new Intl.NumberFormat(locale, {
  style: 'percent',
  signDisplay: 'exceptZero',
  maximumFractionDigits: 0,
})

type Metric = Type | 'views-per-visit'

const count = (counts: Counts | null, metric: Metric): number | null => {
  if (!counts) return null
  if (metric !== 'views-per-visit') return counts[metric]
  return counts.visits ? counts.views / counts.visits : null
}

// The change of the finished part of the period against the same part of the
// previous period, or `null` without a previous value.
const change = (metric: Metric): number | null => {
  const current = count(props.totals.compared, metric)
  const previous = count(props.totals.previous, metric)
  if (current === null || !previous) return null
  return (current - previous) / previous
}

// The overview shows every metric of the period. Visitors are only stored for
// the whole site.
const reports = computed(() => {
  const metrics: Metric[] = isSite.value
    ? ['visitors', 'visits', 'views', 'views-per-visit']
    : ['visits', 'views', 'views-per-visit']

  return metrics.map((metric) => {
    const value = count(props.totals.current, metric)
    const diff = change(metric)
    const rounded = diff === null ? 0 : Math.round(diff * 100)

    return {
      label: t(`arnoson.kirby-stats.${metric}`),
      value:
        metric === 'views-per-visit'
          ? value === null
            ? '–'
            : ratio.format(value)
          : compactNumber(value ?? 0),
      info:
        diff === null
          ? undefined
          : t('arnoson.kirby-stats.change', { change: percent.format(diff) }),
      theme: rounded === 0 ? undefined : rounded > 0 ? 'positive' : 'negative',
    }
  })
})

const sourceName = (key: string) =>
  key === '' ? t('arnoson.kirby-stats.direct') : key

const deviceName = (key: string) =>
  t(`arnoson.kirby-stats.device.${key}`, null, key)
</script>

<template>
  <k-panel-inside class="kirby-stats-main-view">
    <k-header>
      {{ t('arnoson.kirby-stats.title') }}
      <template #buttons>
        <k-button-group v-if="page" layout="collapsed">
          <k-button
            icon="page"
            :link="page.link"
            :text="page.title ?? page.id"
            class="kirby-stats-page-button"
            size="sm"
            variant="filled"
          />
          <k-button
            icon="cancel-small"
            :link="urls.withoutPage"
            :title="t('remove')"
            size="sm"
            variant="filled"
          />
        </k-button-group>
        <date-navigation :urls="urls" :labels="labels" :current="current" />
      </template>
    </k-header>

    <k-tabs :tab="type" :tabs="tabs" />

    <k-section :label="t('arnoson.kirby-stats.overview')">
      <k-stats :reports="reports" />
    </k-section>

    <k-section :label="t(`arnoson.kirby-stats.${type}`)">
      <chart-section :stats="stats" :type="type" />
    </k-section>

    <k-grid class="kirby-stats-columns">
      <k-column width="1/2">
        <pages-section
          :stats="stats"
          :urls="urls"
          :type="type"
          :page="page"
          :labels="labels"
        />
      </k-column>
      <k-column width="1/2">
        <k-section :label="t('arnoson.kirby-stats.sources')">
          <meta-table
            :data="stats.meta.source"
            :label="t('arnoson.kirby-stats.source')"
            :name="sourceName"
          />
        </k-section>
        <k-section :label="t('arnoson.kirby-stats.devices')">
          <meta-table
            :data="stats.meta.device"
            :label="t('arnoson.kirby-stats.device')"
            :name="deviceName"
          />
          <meta-table
            :data="stats.meta.browser"
            :label="t('arnoson.kirby-stats.browser')"
          />
          <meta-table
            :data="stats.meta.os"
            :label="t('arnoson.kirby-stats.os')"
          />
          <meta-table
            v-if="multiLang"
            :data="stats.meta.language"
            :label="t('arnoson.kirby-stats.language')"
          />
        </k-section>
      </k-column>
    </k-grid>
  </k-panel-inside>
</template>

<style>
/* Kirby 6 does not pass the scope attribute to the view root, so these
   styles stay global and are namespaced instead. */
.kirby-stats-main-view {
  /* Kirby 6 dropped the --color-blue shortcut, which was blue-600. */
  --kirby-stats-color-chart: light-dark(
    var(--color-blue-600),
    var(--color-blue-650)
  );
}

.kirby-stats-main-view .kirby-stats-columns {
  gap: var(--spacing-6);
}

/* Sections with and without filter buttons keep their tables aligned. */
.kirby-stats-main-view .k-section-header {
  min-height: var(--height-xs);
}

.kirby-stats-main-view .kirby-stats-page-button {
  max-width: 20rem;
}

.kirby-stats-section {
  margin-bottom: var(--spacing-6);
}
</style>
