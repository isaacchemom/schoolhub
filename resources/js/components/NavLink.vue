'''<template>
  <Link
    :href="href"
    :class="[
      'px-3 py-2 rounded-md text-sm font-medium transition-colors',
      active
        ? 'bg-blue-500 text-white'
        : 'text-gray-700 hover:bg-gray-100'
    ]"
  >
    <slot />
  </Link>
</template>

<script setup>
import { Link } from '@inertiajs/vue3'

defineProps({
  href: {
    type: String,
    required: true,
  },
  active: {
    type: Boolean,
    default: false,
  },
})
</script>
'''
