import React from 'react'
import { Position } from '@xyflow/react'
import { BaseNodeContainer, NodeHeader, StandardHandle } from './shared'

export default function FieldNode({ data, selected }) {
  return (
    <BaseNodeContainer color="sky" selected={selected}>
      <NodeHeader
        title={data.label || data.name || 'Field'}
        subtitle="FIELD"
        badge={data.fieldType || 'text'}
      />
      <div className="vforms-cf-node__body">
        <div style={{ color: 'var(--vf-cf-muted)' }}>
          <code style={{ fontSize: '0.7rem' }}>{data.name}</code>
        </div>
        <p style={{ margin: 0, color: 'var(--vf-cf-muted)', fontSize: '0.65rem' }}>
          Connect into an If / Trigger to scope on_change checks.
        </p>
      </div>
      <StandardHandle type="source" position={Position.Right} color="sky" />
      <StandardHandle type="target" position={Position.Left} color="sky" />
    </BaseNodeContainer>
  )
}
