<script setup lang="ts">
import { computed } from 'vue'
import { Urls } from '../types'

const props = defineProps<{
  urls: Urls
  labels: Record<string, string>
  current?: string
}>()

const panel = window.panel

// Kirby translates these names itself.
const coreKeys = ['hour', 'day', 'month', 'year', 'today']
const label = (name: string) =>
  panel.t(coreKeys.includes(name) ? name : `arnoson.kirby-stats.${name}`)

const options = computed(() => {
  const option = ([name, url]: [string, string]) => ({
    text: label(name),
    link: url,
    current: name === props.current,
  })
  const ranges = Object.entries(props.urls.range ?? {}).map(option)
  const intervals = Object.entries(props.urls.interval ?? {}).map(option)
  return ranges.length && intervals.length
    ? [...ranges, '-', ...intervals]
    : [...ranges, ...intervals]
})

// Rolling ranges like "last 7 days" have no previous or next period.
const hasPrevNext = computed(() => Boolean(props.urls.last || props.urls.next))
</script>

<template>
  <k-view-button
    icon="calendar"
    :options="options"
    :text="labels.date"
    responsive="text"
  />
  <k-button-group v-if="hasPrevNext" layout="collapsed">
    <k-button
      icon="angle-left"
      :disabled="!urls.last"
      :link="urls.last"
      :title="panel.t('prev')"
      size="sm"
      variant="filled"
    />
    <k-button
      icon="angle-right"
      :disabled="!urls.next"
      :link="urls.next"
      :title="panel.t('next')"
      size="sm"
      variant="filled"
    />
  </k-button-group>
</template>
