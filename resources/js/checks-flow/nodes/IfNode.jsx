import React, { useEffect, useState, Fragment } from 'react'
import { Position, useReactFlow } from '@xyflow/react'
import { BaseNodeContainer, ConditionRow, NodeHeader, StandardHandle } from './shared'

/**
 * If node — visual language adapted from voodflow IfNode (owned copy in vforms).
 * true / false source handles on the right.
 */
export default function IfNode({ id, data, selected }) {
  const { setNodes, getEdges } = useReactFlow()
  const [label, setLabel] = useState(data.label || 'If')
  const [conditions, setConditions] = useState(data.conditions || [])
  const fields = Array.isArray(data.availableFields) ? data.availableFields : []

  const edges = getEdges()
  const trueConnected = edges.some((e) => e.source === id && e.sourceHandle === 'true')
  const falseConnected = edges.some((e) => e.source === id && e.sourceHandle === 'false')

  useEffect(() => {
    const t = setTimeout(() => {
      setNodes((nds) => nds.map((n) => (
        n.id === id
          ? { ...n, data: { ...n.data, label, conditions } }
          : n
      )))
    }, 250)
    return () => clearTimeout(t)
  }, [label, conditions, id, setNodes])

  const addCondition = (logic = 'AND') => {
    setConditions((prev) => [...prev, { column: '', operator: 'eq', value: '', logic }])
  }

  const updateCondition = (index, field, value) => {
    setConditions((prev) => {
      const next = [...prev]
      next[index] = { ...next[index], [field]: value }
      return next
    })
  }

  const removeCondition = (index) => {
    setConditions((prev) => prev.filter((_, i) => i !== index))
  }

  return (
    <BaseNodeContainer color="yellow" selected={selected} style={{ minWidth: 320, maxWidth: 380 }}>
      <NodeHeader
        title={label}
        subtitle="IF"
        badge={conditions.length ? `${conditions.length} COND` : null}
      />
      <div className="vforms-cf-node__body nodrag">
        <label>
          Label
          <input value={label} onChange={(e) => setLabel(e.target.value)} />
        </label>

        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
          <strong style={{ fontSize: '0.7rem' }}>Conditions</strong>
          <button type="button" className="vforms-cf-btn-xs" onClick={() => addCondition('AND')}>
            + Add
          </button>
        </div>

        {conditions.length === 0 ? (
          <button type="button" className="vforms-cf-btn-xs" onClick={() => addCondition('AND')}>
            Add first condition
          </button>
        ) : (
          conditions.map((condition, index) => (
            <Fragment key={index}>
              <ConditionRow
                condition={condition}
                fields={fields}
                onUpdate={(field, value) => updateCondition(index, field, value)}
                onDelete={() => removeCondition(index)}
              />
              {index < conditions.length - 1 ? (
                <div className="vforms-cf-logic">
                  <button
                    type="button"
                    className={(conditions[index + 1]?.logic || 'AND') === 'AND' ? 'is-on' : ''}
                    onClick={() => updateCondition(index + 1, 'logic', 'AND')}
                  >
                    AND
                  </button>
                  <button
                    type="button"
                    className={conditions[index + 1]?.logic === 'OR' ? 'is-on' : ''}
                    onClick={() => updateCondition(index + 1, 'logic', 'OR')}
                  >
                    OR
                  </button>
                </div>
              ) : null}
            </Fragment>
          ))
        )}
      </div>

      <StandardHandle type="target" position={Position.Left} color="yellow" />
      <span className="vforms-cf-handle-label vforms-cf-handle-label--true">TRUE</span>
      <StandardHandle
        id="true"
        type="source"
        position={Position.Right}
        color="emerald"
        top="30%"
        isConnected={trueConnected}
      />
      <span className="vforms-cf-handle-label vforms-cf-handle-label--false">FALSE</span>
      <StandardHandle
        id="false"
        type="source"
        position={Position.Right}
        color="red"
        top="70%"
        isConnected={falseConnected}
      />
    </BaseNodeContainer>
  )
}
