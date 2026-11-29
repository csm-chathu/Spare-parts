<template>
  <div class="rounded-2xl p-5 text-center shadow-lg relative overflow-hidden" :class="bgGradient">
    <!-- decorative circle -->
    <div class="absolute -top-4 -right-4 w-20 h-20 rounded-full opacity-20 bg-white"></div>
    <div class="absolute -bottom-6 -left-4 w-24 h-24 rounded-full opacity-10 bg-white"></div>
    <p class="text-[11px] font-bold uppercase tracking-widest text-white/75 relative">{{ label }}</p>
    <div class="mt-3 flex items-center justify-center gap-2 relative">
      <span class="text-3xl drop-shadow">{{ icon }}</span>
      <p class="text-3xl font-black text-white drop-shadow">{{ value }}</p>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'
const props = defineProps({
  label: String,
  value: [String, Number],
  color: { type: String, default: 'blue' },
  icon:  String,
})

const bgGradient = computed(() => ({
  blue:   'bg-gradient-to-br from-blue-800 via-blue-900 to-indigo-950',
  purple: 'bg-gradient-to-br from-purple-800 via-purple-900 to-violet-950',
  red:    'bg-gradient-to-br from-red-800 via-red-900 to-rose-950',
  green:  'bg-gradient-to-br from-emerald-800 via-teal-900 to-cyan-950',
}[props.color] ?? 'bg-gradient-to-br from-gray-800 to-gray-950'))
</script>
