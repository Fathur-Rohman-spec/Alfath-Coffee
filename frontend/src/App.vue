<script setup lang="ts">
import { onBeforeUnmount, onMounted } from 'vue'
import PwaStatus from './components/PwaStatus.vue'

let revealObserver: IntersectionObserver | null = null
let mutationObserver: MutationObserver | null = null

function observeRevealElements() {
  document.querySelectorAll<HTMLElement>('[data-reveal]').forEach((element) => {
    if (element.dataset.revealObserved) return
    element.dataset.revealObserved = 'true'

    if (!('IntersectionObserver' in window)) {
      element.classList.add('is-revealed')
      return
    }

    revealObserver?.observe(element)
  })
}

onMounted(() => {
  if ('IntersectionObserver' in window) revealObserver = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return
        entry.target.classList.add('is-revealed')
        revealObserver?.unobserve(entry.target)
      })
    },
    { threshold: 0.08, rootMargin: '0px 0px -30px' },
  )

  observeRevealElements()
  mutationObserver = new MutationObserver(observeRevealElements)
  mutationObserver.observe(document.body, { childList: true, subtree: true })
})

onBeforeUnmount(() => {
  revealObserver?.disconnect()
  mutationObserver?.disconnect()
})
</script>

<template>
  <RouterView />
  <PwaStatus />
</template>
