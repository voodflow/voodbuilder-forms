import React, { useEffect, useState } from 'react'
import { Position, useReactFlow } from '@xyflow/react'
import { BaseNodeContainer, NodeHeader, StandardHandle } from './shared'

export default function OutcomeNode({ id, data, selected }) {
  const { setNodes } = useReactFlow()
  const [onFail, setOnFail] = useState(data.on_fail || 'block')
  const [message, setMessage] = useState(data.message || '')

  useEffect(() => {
    const t = setTimeout(() => {
      setNodes((nds) => nds.map((n) => (
        n.id === id
          ? { ...n, data: { ...n.data, on_fail: onFail, message, label: onFail === 'warn' ? 'Warn' : 'Block' } }
          : n
      )))
    }, 250)
    return () => clearTimeout(t)
  }, [onFail, message, id, setNodes])

  const color = onFail === 'warn' ? 'orange' : 'red'

  return (
    <BaseNodeContainer color={color} selected={selected}>
      <NodeHeader
        title={onFail === 'warn' ? 'Warn' : 'Block'}
        subtitle="OUTCOME"
        badge={onFail.toUpperCase()}
      />
      <div className="vforms-cf-node__body nodrag">
        <label>
          On fail
          <select value={onFail} onChange={(e) => setOnFail(e.target.value)}>
            <option value="block">Block</option>
            <option value="warn">Warn</option>
          </select>
        </label>
        <label>
          Message
          <input
            value={message}
            onChange={(e) => setMessage(e.target.value)}
            placeholder="Shown when the check fails"
          />
        </label>
        <p style={{ margin: 0, color: 'var(--vf-cf-muted)', fontSize: '0.65rem' }}>
          Wire from If → FALSE for a syncable simple check.
        </p>
      </div>
      <StandardHandle type="target" position={Position.Left} color={color} />
    </BaseNodeContainer>
  )
}
