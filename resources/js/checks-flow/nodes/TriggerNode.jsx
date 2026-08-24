import React, { useEffect, useState } from 'react'
import { Position, useReactFlow } from '@xyflow/react'
import { BaseNodeContainer, NodeHeader, StandardHandle } from './shared'

export default function TriggerNode({ id, data, selected }) {
  const { setNodes } = useReactFlow()
  const fields = Array.isArray(data.availableFields) ? data.availableFields : []
  const [when, setWhen] = useState(data.when || 'on_submit')
  const [triggerFields, setTriggerFields] = useState(
    Array.isArray(data.trigger_fields) ? data.trigger_fields : [],
  )

  useEffect(() => {
    const t = setTimeout(() => {
      setNodes((nds) => nds.map((n) => (
        n.id === id
          ? {
              ...n,
              data: {
                ...n.data,
                when,
                trigger_fields: triggerFields,
                label: when === 'on_change' ? 'On change' : 'On submit',
              },
            }
          : n
      )))
    }, 250)
    return () => clearTimeout(t)
  }, [when, triggerFields, id, setNodes])

  const toggleField = (name) => {
    setTriggerFields((prev) => (
      prev.includes(name) ? prev.filter((f) => f !== name) : [...prev, name]
    ))
  }

  return (
    <BaseNodeContainer color="emerald" selected={selected}>
      <NodeHeader
        title={when === 'on_change' ? 'On change' : 'On submit'}
        subtitle="TRIGGER"
      />
      <div className="vforms-cf-node__body nodrag">
        <label>
          When
          <select value={when} onChange={(e) => setWhen(e.target.value)}>
            <option value="on_submit">On submit</option>
            <option value="on_change">On field change</option>
          </select>
        </label>
        {when === 'on_change' ? (
          <div>
            <div style={{ fontSize: '0.65rem', color: 'var(--vf-cf-muted)', marginBottom: 4 }}>
              Trigger fields (optional)
            </div>
            <div style={{ display: 'flex', flexWrap: 'wrap', gap: 4 }}>
              {fields.map((f) => (
                <button
                  key={f.name}
                  type="button"
                  className="vforms-cf-btn-xs"
                  style={{
                    borderColor: triggerFields.includes(f.name) ? 'var(--vf-cf-trigger)' : undefined,
                    color: triggerFields.includes(f.name) ? 'var(--vf-cf-text)' : undefined,
                  }}
                  onClick={() => toggleField(f.name)}
                >
                  {f.label || f.name}
                </button>
              ))}
            </div>
          </div>
        ) : null}
      </div>
      <StandardHandle type="source" position={Position.Right} color="emerald" />
    </BaseNodeContainer>
  )
}
