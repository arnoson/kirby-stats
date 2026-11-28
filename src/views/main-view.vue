<script setup lang="ts">
import { computed, ref } from 'vue'
import browserSection from '../components/browser-section.vue'
import chartSection from '../components/chart-section.vue'
import dateNavigation from '../components/date-navigation.vue'
import osSection from '../components/os-section.vue'
import pagesSection from '../components/pages-section.vue'
import { Page, Stats, Type, Urls } from '../types'
import LanguageSection from '../components/language-section.vue'

const props = defineProps<{
  stats: Stats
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

// We could use the user locale here, but some languages don't support compact
// number representation. E.g. in german 1300 is still 1300 instead of 1.3k.
// Other analytic tools use the english compact notation even in the german
// translation so we'll do the same.
const compactNumber = (n: number) =>
  new Intl.NumberFormat('en', {
    notation: 'compact',
    maximumFractionDigits: 1,
  }).format(n)

const total = computed(() => {
  const id = props.page?.id ?? 'site://'

  if (id === 'site://') {
    // For site view, aggregate views and visits from all pages.
    const allEntries = Object.values(props.stats.totalTraffic)
    const totalViews = allEntries.reduce((sum, entry) => sum + entry.views, 0)
    const totalVisits = allEntries.reduce((sum, entry) => sum + entry.visits, 0)

    // Visitors are tracked at site level.
    const siteEntry = props.stats.totalTraffic['site://']
    const totalVisitors = siteEntry?.visitors ?? 0
    return {
      views: compactNumber(totalViews),
      visits: compactNumber(totalVisits),
      visitors: compactNumber(totalVisitors),
    }
  } else {
    // For page view, use the specific page's traffic data
    const traffic = props.stats.totalTraffic[id]
    return {
      views: compactNumber(traffic?.views ?? 0),
      visits: compactNumber(traffic?.visits ?? 0),
      visitors: compactNumber(traffic?.visitors ?? 0),
    }
  }
})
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

    <chart-section
      :stats="stats"
      :page="page"
      :type="type"
      :label="t(`arnoson.kirby-stats.${type}`)"
      :value="total[type]"
      :info="labels.date"
    />

    <k-grid class="kirby-stats-columns">
      <k-column width="1/2">
        <k-section :label="t('arnoson.kirby-stats.devices')">
          <browser-section :stats="stats" />
          <os-section :stats="stats" />
          <language-section v-if="multiLang" :stats="stats" />
        </k-section>
      </k-column>
      <k-column width="1/2">
        <pages-section
          :stats="stats"
          :urls="urls"
          :type="type"
          :page="page"
          :labels="labels"
        />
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
