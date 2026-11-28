<script setup lang="ts">
import { Label, LineChart } from 'chartist'
import 'chartist/dist/index.css'
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { Page, Stats, Type } from '../types'

const props = defineProps<{
  stats: Stats
  type: Type
  page?: Page
  label: string
  value: string
  info?: string
}>()

let chart: LineChart | undefined
const chartistContainer = ref(null)

const data = computed(() => {
  const traffic = Object.values(props.stats.traffic)
  const key = props.type

  const labels = traffic.map((v) => v.label)
  const data = traffic.map((v) => v[key])
  const lastEntry = traffic.at(-1)
  const isFinished =
    lastEntry && lastEntry[key] !== null && !lastEntry.unfinished
  if (isFinished) return { labels, series: [data] }

  const trimmedData = trimData(data)
  const finishedData = trimmedData.slice(0, -1)
  const unfinishedData = trimmedData.map((value, index) =>
    index < finishedData.length - 1 ? null : value,
  )

  return { labels, series: [finishedData, unfinishedData] }
})

const trimData = <T,>(data: Array<T | null>): Array<T | null> => {
  for (let i = data.length - 1; i >= 0; i--) {
    if (data[i] !== null) return data.slice(0, i + 1)
  }
  return data
}

const showMaxLabels = (max: number) => (label: Label, index: number) => {
  const { length } = data.value.labels
  if (length <= max) return label
  // Only show every n-th label/
  const n = Math.round(length / max)
  return index % n === 0 ? label : null
}

onMounted(() => {
  chart = new LineChart(
    chartistContainer.value,
    data.value,
    {
      low: 0,
      fullWidth: true,
      lineSmooth: false,
      showArea: true,
      showLine: true,
      chartPadding: { top: 0, left: 0, right: 0, bottom: 0 },
      axisX: {
        showGrid: false,
        labelInterpolationFnc: showMaxLabels(8),
      },
      axisY: {
        labelInterpolationFnc: (v, i) => (i === 0 ? '' : v),
        onlyInteger: true,
      },
    },
    [
      [
        'screen and (max-width: 800px)',
        {
          axisX: {
            labelInterpolationFnc: showMaxLabels(4),
          },
        },
      ],
    ],
  )
})

watch(data, (value) => chart?.update(value))
onBeforeUnmount(() => chart?.detach())
</script>

<template>
  <section class="kirby-stats-section">
    <div class="kirby-stats-chart k-stat">
      <dl class="kirby-stats-chart-total">
        <dt class="k-stat-label">{{ label }}</dt>
        <dd class="k-stat-value">{{ value }}</dd>
        <dd v-if="info" class="k-stat-info">{{ info }}</dd>
      </dl>
      <div class="kirby-stats-chartist-container" ref="chartistContainer"></div>
    </div>
  </section>
</template>

<style>
.kirby-stats-chart {
  overflow: hidden;
  padding: var(--spacing-3) 3rem 0.3rem 0.7rem;

  svg {
    overflow: visible;
  }

  .ct-point {
    stroke-width: 6px;
    stroke: var(--kirby-stats-color-chart);
  }

  .ct-line {
    stroke-width: 4px;
    stroke-linejoin: round;
    stroke-linecap: round;
    stroke: var(--kirby-stats-color-chart);
  }

  .ct-label {
    color: var(--color-text-dimmed);
  }

  .ct-grid {
    stroke: var(--color-border);
  }

  .ct-series-b .ct-line {
    stroke-dasharray: 6;
  }

  .ct-area {
    fill: var(--kirby-stats-color-chart);
    fill-opacity: 0.29;
  }

  .ct-label.ct-vertical.ct-start,
  .ct-label.ct-vertical.ct-end {
    transform: translateY(50%);
    align-items: center;
  }

  .ct-label.ct-horizontal.ct-start,
  .ct-label.ct-horizontal.ct-end {
    white-space: nowrap;
    transform: translateX(-50%);
    justify-content: center;
  }

  .ct-label.ct-horizontal {
    margin-top: 0.2rem;
  }
}

.kirby-stats-chart-total {
  display: flex;
  flex-direction: column;
  padding-inline-start: var(--spacing-3);
}

.kirby-stats-chartist-container {
  padding-top: var(--spacing-6);
  height: 400px;
}
</style>
