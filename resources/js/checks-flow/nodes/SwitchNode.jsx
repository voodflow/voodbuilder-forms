import React, { useEffect, useState } from 'react'
import { Position, useReactFlow, useUpdateNodeInternals } from '@xyflow/react'
import { BaseNodeContainer, NodeHeader, StandardHandle } from './shared'

/**
 * Switch node — simplified owned copy of voodflow SwitchNode patterns.
 */
export default function SwitchNode({ id, data, selected }) {
  const { setNodes, getEdges } = useReactFlow()
  const updateNodeInternals = useUpdateNodeInternals()
  const fields = Array.isArray(data.availableFields) ? data.availableFields : []

  const genId = () => `c${Date.now().toString(36)}${Math.random().toString(36).slice(2, 6)}`
  const [label, setLabel] = useState(data.label || 'Switch')
  const [field, setField] = useState(data.field || '')
  const [cases, setCases] = useState(() => {
    const raw = data.cases?.length ? data.cases : [{ value: '', operator: 'eq' }]
    return raw.map((c) => (c.id ? c : { ...c, id: genId(), operator: c.operator || 'eq' }))
  })

  const caseHandleId = (c) => `case_${String(c.id).replace(/[^a-zA-Z0-9_]/g, '_').slice(0, 40)}`

  useEffect(() => {
    const t = setTimeout(() => {
      setNodes((nds) => nds.map((n) => (
        n.id === id
          ? { ...n, data: { ...n.data, label, field, cases } }
          : n
      )))
      updateNodeInternals(id)
    }, 250)
    return () => clearTimeout(t)
  }, [label, field, cases, id, setNodes, updateNodeInternals])

  const edges = getEdges()

  return (
    <BaseNodeContainer color="purple" selected={selected} style={{ minWidth: 300, maxWidth: 360 }}>
      <NodeHeader title={label} subtitle="SWITCH" badge={`${cases.length} CASE`} />
      <div className="vforms-cf-node__body nodrag">
        <label>
          Label
          <input value={label} onChange={(e) => setLabel(e.target.value)} />
        </label>
        <label>
          Field
          <select value={field} onChange={(e) => setField(e.target.value)}>
            <option value="">Select field…</option>
            {fields.map((f) => (
              <option key={f.name} value={f.name}>{f.label || f.name}</option>
            ))}
          </select>
        </label>

        {cases.map((c, idx) => (
          <div key={c.id} className="vforms-cf-cond" style={{ position: 'relative' }}>
            <div className="vforms-cf-cond__row" style={{ gridTemplateColumns: '0.8fr 1fr auto' }}>
              <select
                value={c.operator || 'eq'}
                onChange={(e) => setCases((prev) => prev.map((x, i) => (i === idx ? { ...x, operator: e.target.value } : x)))}
              >
                <option value="eq">=</option>
                <option value="neq">!=</option>
                <option value="contains">contains</option>
                <option value="gt">&gt;</option>
                <option value="gte">&gt;=</option>
                <option value="lt">&lt;</option>
                <option value="lte">&lt;=</option>
              </select>
              <input
                value={c.value ?? ''}
                onChange={(e) => setCases((prev) => prev.map((x, i) => (i === idx ? { ...x, value: e.target.value } : x)))}
                placeholder="Value"
              />
              <button
                type="button"
                className="vforms-cf-btn-xs"
                onClick={() => setCases((prev) => prev.filter((_, i) => i !== idx))}
              >
                ×
              </button>
            </div>
            <StandardHandle
              id={caseHandleId(c)}
              type="source"
              position={Position.Right}
              color="purple"
              top="50%"
              isConnected={edges.some((e) => e.source === id && e.sourceHandle === caseHandleId(c))}
            />
          </div>
        ))}

        <button
          type="button"
          className="vforms-cf-btn-xs"
          onClick={() => setCases((prev) => [...prev, { id: genId(), value: '', operator: 'eq' }])}
        >
          + Case
        </button>

        <div className="vforms-cf-cond" style={{ position: 'relative' }}>
          <strong style={{ fontSize: '0.65rem' }}>Default</strong>
          <StandardHandle
            id="default"
            type="source"
            position={Position.Right}
            color="slate"
            top="50%"
            isConnected={edges.some((e) => e.source === id && e.sourceHandle === 'default')}
          />
        </div>
      </div>

      <StandardHandle type="target" position={Position.Left} color="purple" />
    </BaseNodeContainer>
  )
}
