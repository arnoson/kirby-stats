<script setup lang="ts">
import { computed, ref, watch } from 'vue'

const props = defineProps<{
  data: Record<string, number>
  label: string
  name?: (key: string) => string
}>()

const { t } = window.panel
const limit = 10
const page = ref(1)

type Row = { name: string; visits: number; percent: number }
const rows = computed<Row[]>(() => {
  const total = Object.values(props.data).reduce((sum, v) => sum + v, 0)
  return Object.entries(props.data)
    .map(([key, visits]) => ({
      name: props.name?.(key) ?? key,
      visits,
      percent: Math.round(total ? (visits / total) * 100 : 0),
    }))
    .sort((a, b) => b.visits - a.visits)
})

const paginatedRows = computed(() =>
  rows.value.slice((page.value - 1) * limit, page.value * limit),
)

watch(
  () => props.data,
  () => (page.value = 1),
)
</script>

<template>
  <section class="kirby-stats-section">
    <k-table
      :index="false"
      :columns="{
        name: { label, type: 'kirby-stats-percent', mobile: true },
        visits: {
          label: t('arnoson.kirby-stats.visits'),
          align: 'right',
          width: '8em',
          mobile: true,
        },
      }"
      :rows="paginatedRows"
      :pagination="
        rows.length > limit
          ? { page, limit, details: true, total: rows.length }
          : false
      "
      :empty="t('arnoson.kirby-stats.no-data')"
      @paginate="page = $event.page"
    />
  </section>
</template>
