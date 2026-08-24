import React from 'react'
import { createRoot } from 'react-dom/client'
import ChecksFlowEditor from './ChecksFlowEditor'
import './styles/checks-flow.css'

const roots = new WeakMap()

function parseJsonAttr(el, name, fallback) {
  const raw = el.getAttribute(name)
  if (!raw) return fallback
  try {
    return JSON.parse(raw)
  } catch {
    return fallback
  }
}

export function mountVformsChecksFlow(container) {
  if (!container) return null

  const fields = parseJsonAttr(container, 'data-fields', [])
  const canvas = parseJsonAttr(container, 'data-canvas', { version: 1, nodes: [], edges: [] })
  const i18n = parseJsonAttr(container, 'data-i18n', {})
  const livewireId = container.getAttribute('data-livewire-id') || null

  let root = roots.get(container)
  if (!root) {
    root = createRoot(container)
    roots.set(container, root)
  }

  root.render(
    <ChecksFlowEditor
      fields={Array.isArray(fields) ? fields : []}
      initialCanvas={canvas && typeof canvas === 'object' ? canvas : { version: 1, nodes: [], edges: [] }}
      livewireId={livewireId}
      i18n={i18n && typeof i18n === 'object' ? i18n : {}}
    />,
  )

  return root
}

export function unmountVformsChecksFlow(container) {
  const root = roots.get(container)
  if (root) {
    root.unmount()
    roots.delete(container)
  }
}

window.mountVformsChecksFlow = mountVformsChecksFlow
window.unmountVformsChecksFlow = unmountVformsChecksFlow

function boot() {
  document.querySelectorAll('[data-vforms-checks-flow]').forEach((el) => {
    if (el.dataset.vformsChecksFlowMounted === '1') return
    el.dataset.vformsChecksFlowMounted = '1'
    mountVformsChecksFlow(el)
  })
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', boot)
} else {
  boot()
}

document.addEventListener('livewire:navigated', () => {
  document.querySelectorAll('[data-vforms-checks-flow]').forEach((el) => {
    delete el.dataset.vformsChecksFlowMounted
  })
  boot()
})
