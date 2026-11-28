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
}>()

const { t } = window.panel
const selectedType = ref<Type>('visitors')
const type = computed(() => {
  // Visitors can only be stored on the whole site, not per page.
  if (props.page && selectedType.value === 'visitors') return 'visits'
  return selectedType.value
})
const isSite = computed(() => !props.page)
const panel = window.panel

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
        <k-tag
          v-if="page"
          style="align-self: center"
          removable
          @remove="
            // @ts-ignore
            $go(props.urls.withoutPage)
          "
        >
          Page: <b>{{ page.title ?? page.id }}</b>
        </k-tag>
        <date-navigation :urls="urls" :labels="labels" />
      </template>
    </k-header>

    <div class="kirby-stats-tabs">
      <div class="k-tabs" style="margin-bottom: var(--spacing-6)">
        <div class="k-tabs-tab" v-if="!page">
          <k-button
            variant="dimmed"
            class="k-tabs-button"
            :current="type === 'visitors'"
            @click="selectedType = 'visitors'"
          >
            {{ panel.t('arnoson.kirby-stats.visitors') }}
          </k-button>
        </div>
        <div class="k-tabs-tab">
          <k-button
            variant="dimmed"
            class="k-tabs-button"
            :current="type === 'visits'"
            @click="selectedType = 'visits'"
          >
            {{ panel.t('arnoson.kirby-stats.visits') }}
          </k-button>
        </div>
        <div class="k-tabs-tab">
          <k-button
            variant="dimmed"
            class="k-tabs-button"
            :current="type === 'views'"
            @click="selectedType = 'views'"
          >
            {{ panel.t('arnoson.kirby-stats.views') }}
          </k-button>
        </div>
      </div>
      <div class="kirby-stats-total">
        <k-box
          v-if="isSite"
          theme="info"
          :data-show="type === 'visitors'"
          :text="
            panel.th('arnoson.kirby-stats.total-visitors', {
              visitors: total.visitors,
            })
          "
        />
        <k-box
          theme="info"
          :data-show="type === 'visits'"
          :text="
            panel.th('arnoson.kirby-stats.total-visits', {
              visits: total.visits,
            })
          "
        />
        <k-box
          theme="info"
          :data-show="type === 'views'"
          :text="
            panel.th('arnoson.kirby-stats.total-views', {
              views: total.views,
            })
          "
        />
      </div>
    </div>

    <chart-section :stats="stats" :page="page" :type="type" />

    <section class="kirby-stats-section">
      <k-grid style="gap: 1.5rem">
        <k-column width="1/2">
          <section class="kirby-stats-section" style="padding-bottom: 1.5rem">
            <header
              class="kirby-stats-section-header"
              style="min-height: var(--height-xs)"
            >
              <k-headline>{{ t('arnoson.kirby-stats.devices') }}</k-headline>
            </header>
            <browser-section :stats="stats" />
            <os-section :stats="stats" />
            <language-section v-if="multiLang" :stats="stats" />
          </section>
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
    </section>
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

  .k-header-buttons {
    max-width: 100%;
  }

  .k-tag {
    flex: 1;
    overflow: hidden;
  }

  .k-button[data-disabled] {
    opacity: 0.5;
    pointer-events: none;
    cursor: default;
  }

  .k-table {
    tr td:nth-child(2) {
      text-align: right;
    }

    tr th:nth-child(2) {
      text-align: center;
    }
  }
}

.kirby-stats-section {
  margin-bottom: var(--spacing-6);
}

.kirby-stats-section-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: var(--spacing-3);
}

.kirby-stats-tabs {
  display: flex;
  align-items: start;
  justify-content: space-between;
  gap: 1rem;
}

/* To prevent the boxes from jumping when changing the type, we stack them
all on top of each other and only hide them. This way each box takes up the
width of the largest box. */
.kirby-stats-total {
  display: grid;

  > * {
    grid-area: 1/1;
    justify-content: center;
  }

  > *:not([data-show='true']) {
    visibility: hidden;
  }
}
</style>
