import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import {
  ReactFlow,
  ReactFlowProvider,
  Background,
  Controls,
  MiniMap,
  addEdge,
  useEdgesState,
  useNodesState,
  useReactFlow,
} from '@xyflow/react'

import IfNode from './nodes/IfNode'
import SwitchNode from './nodes/SwitchNode'
import OutcomeNode from './nodes/OutcomeNode'
import TriggerNode from './nodes/TriggerNode'

const nodeTypes = {
  if: IfNode,
  switch: SwitchNode,
  outcome: OutcomeNode,
  trigger: TriggerNode,
}

const COL_TRIGGER = 40
const COL_IF = 320
const COL_OUTCOME = 720
const ROW_GAP = 240

function uid(prefix) {
  return `${prefix}_${Date.now().toString(36)}_${Math.random().toString(36).slice(2, 7)}`
}

/** Drop Field nodes; keep logic-only graph. Refresh availableFields on remaining nodes. */
function prepareNodes(fields, existingNodes) {
  return (existingNodes || [])
    .filter((n) => n.type !== 'field')
    .map((n) => ({
      ...n,
      data: { ...n.data, availableFields: fields },
    }))
}

function relayoutLogicChains(nodes, edges) {
  const byId = Object.fromEntries(nodes.map((n) => [n.id, { ...n }]))
  const ifNodes = nodes.filter((n) => n.type === 'if')
  const placed = new Set()
  let row = 0

  ifNodes.forEach((ifNode) => {
    const y = 40 + row * ROW_GAP
    const inEdge = edges.find((e) => e.target === ifNode.id)
    const triggerId = inEdge?.source
    if (triggerId && byId[triggerId]?.type === 'trigger') {
      byId[triggerId] = {
        ...byId[triggerId],
        position: { x: COL_TRIGGER, y },
      }
      placed.add(triggerId)
    }

    byId[ifNode.id] = {
      ...byId[ifNode.id],
      position: { x: COL_IF, y },
    }
    placed.add(ifNode.id)

    const outEdge = edges.find(
      (e) => e.source === ifNode.id && e.sourceHandle === 'false',
    )
    const outcomeId = outEdge?.target
    if (outcomeId && byId[outcomeId]?.type === 'outcome') {
      byId[outcomeId] = {
        ...byId[outcomeId],
        position: { x: COL_OUTCOME, y: y + 40 },
      }
      placed.add(outcomeId)
    }
    row += 1
  })

  Object.keys(byId).forEach((id) => {
    if (placed.has(id)) return
    byId[id] = {
      ...byId[id],
      position: { x: COL_IF, y: 40 + row * ROW_GAP },
    }
    row += 1
  })

  return Object.values(byId)
}

function sanitizeForSave(nodes, edges, viewport) {
  return {
    version: 1,
    nodes: nodes
      .filter((n) => n.type !== 'field')
      .map((n) => ({
        id: n.id,
        type: n.type,
        position: n.position,
        data: {
          ...n.data,
          availableFields: undefined,
        },
      })),
    edges: edges.map((e) => ({
      id: e.id,
      source: e.source,
      target: e.target,
      sourceHandle: e.sourceHandle ?? null,
      targetHandle: e.targetHandle ?? null,
    })),
    viewport: viewport || { x: 0, y: 0, zoom: 1 },
  }
}

function ChecksFlowCanvasInner({ fields, initialCanvas, livewireId, i18n }) {
  const { fitView, getViewport, screenToFlowPosition } = useReactFlow()
  const persistTimer = useRef(null)
  const [syncNote, setSyncNote] = useState(initialCanvas?.sync_note || '')

  const seeded = useMemo(() => {
    const baseNodes = Array.isArray(initialCanvas?.nodes) ? initialCanvas.nodes : []
    const baseEdges = Array.isArray(initialCanvas?.edges) ? initialCanvas.edges : []
    const cleaned = prepareNodes(fields, baseNodes)
    const ids = new Set(cleaned.map((n) => n.id))
    const edges = baseEdges.filter((e) => ids.has(e.source) && ids.has(e.target))
    return { nodes: cleaned, edges }
  }, []) // eslint-disable-line react-hooks/exhaustive-deps -- mount once from server

  const [nodes, setNodes, onNodesChange] = useNodesState(seeded.nodes)
  const [edges, setEdges, onEdgesChange] = useEdgesState(seeded.edges)

  useEffect(() => {
    setNodes((nds) => prepareNodes(fields, nds))
  }, [fields, setNodes])

  const persist = useCallback((nextNodes, nextEdges) => {
    const payload = sanitizeForSave(nextNodes, nextEdges, getViewport())
    if (typeof window === 'undefined' || !window.Livewire || !livewireId) {
      return
    }
    try {
      const component = window.Livewire.find(livewireId)
      if (!component) return
      if (typeof component.call === 'function') {
        component.call('persistChecksFlowCanvas', payload).then?.((note) => {
          if (typeof note === 'string' && note) setSyncNote(note)
        }).catch?.(() => {
          component.set?.('data.schema.meta.checks_flow', payload)
        })
      } else {
        component.set?.('data.schema.meta.checks_flow', payload)
      }
    } catch (e) {
      console.warn('[vforms checks-flow] persist failed', e)
    }
  }, [getViewport, livewireId])

  const schedulePersist = useCallback((nextNodes, nextEdges) => {
    if (persistTimer.current) clearTimeout(persistTimer.current)
    persistTimer.current = setTimeout(() => persist(nextNodes, nextEdges), 600)
  }, [persist])

  const onConnect = useCallback((connection) => {
    setEdges((eds) => {
      const next = addEdge({ ...connection, id: uid('e') }, eds)
      schedulePersist(nodes, next)
      return next
    })
  }, [nodes, schedulePersist, setEdges])

  const onNodesChangeWrapped = useCallback((changes) => {
    onNodesChange(changes)
  }, [onNodesChange])

  const onEdgesChangeWrapped = useCallback((changes) => {
    onEdgesChange(changes)
  }, [onEdgesChange])

  useEffect(() => {
    schedulePersist(nodes, edges)
  }, [nodes, edges, schedulePersist])

  const addNode = useCallback((type) => {
    const pos = screenToFlowPosition({
      x: window.innerWidth / 2,
      y: window.innerHeight / 3,
    })
    const defaults = {
      if: { label: 'If', conditions: [] },
      switch: { label: 'Switch', field: '', cases: [{ id: uid('c'), value: '', operator: 'eq' }] },
      outcome: { on_fail: 'block', message: '', label: 'Block' },
      trigger: { when: 'on_change', trigger_fields: [], label: 'On change' },
    }
    const node = {
      id: uid(type),
      type,
      position: { x: pos.x + Math.random() * 40, y: pos.y + Math.random() * 40 },
      data: { ...(defaults[type] || {}), availableFields: fields },
    }
    setNodes((nds) => [...nds, node])
  }, [fields, screenToFlowPosition, setNodes])

  const relayout = useCallback(() => {
    setNodes((nds) => {
      const next = relayoutLogicChains(prepareNodes(fields, nds), edges)
      schedulePersist(next, edges)
      return next
    })
    setTimeout(() => fitView({ padding: 0.2, duration: 300 }), 50)
  }, [edges, fields, fitView, schedulePersist, setNodes])

  return (
    <div className="vforms-checks-flow">
      <div className="vforms-checks-flow__banner">
        <span className="vforms-checks-flow__badge">{i18n.badge || 'Experimental'}</span>
        <span>{i18n.banner || 'Map of form rules: Trigger → If → Outcome. No field nodes — fields live in the Builder.'}</span>
      </div>

      <div className="vforms-checks-flow__toolbar">
        <button type="button" onClick={() => addNode('trigger')}>{i18n.add_trigger || '+ Trigger'}</button>
        <button type="button" onClick={() => addNode('if')}>{i18n.add_if || '+ If'}</button>
        <button type="button" onClick={() => addNode('outcome')}>{i18n.add_outcome || '+ Outcome'}</button>
        <button type="button" className="is-muted" onClick={relayout}>
          {i18n.relayout || i18n.relayout_fields || 'Auto-layout'}
        </button>
        <button
          type="button"
          className="is-muted"
          onClick={() => {
            persist(nodes, edges)
            fitView({ padding: 0.2, duration: 300 })
          }}
        >
          {i18n.save_now || 'Save canvas'}
        </button>
      </div>

      <div className="vforms-checks-flow__canvas-wrap">
        <ReactFlow
          nodes={nodes}
          edges={edges}
          onNodesChange={onNodesChangeWrapped}
          onEdgesChange={onEdgesChangeWrapped}
          onConnect={onConnect}
          nodeTypes={nodeTypes}
          fitView
          deleteKeyCode={['Backspace', 'Delete']}
          proOptions={{ hideAttribution: true }}
        >
          <Background gap={18} size={1} />
          <Controls />
          <MiniMap pannable zoomable />
        </ReactFlow>
      </div>

      {syncNote ? <div className="vforms-checks-flow__hint">{syncNote}</div> : null}
      <div className="vforms-checks-flow__hint">
        {i18n.hint || 'Tip: Trigger → If → FALSE → Outcome syncs into schema.checks on form save.'}
      </div>
    </div>
  )
}

export default function ChecksFlowEditor(props) {
  return (
    <ReactFlowProvider>
      <ChecksFlowCanvasInner {...props} />
    </ReactFlowProvider>
  )
}
