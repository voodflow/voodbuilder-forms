import React from 'react'
import { Handle, Position } from '@xyflow/react'

const COLOR_HEX = {
  amber: '#f59e0b',
  yellow: '#eab308',
  blue: '#3b82f6',
  sky: '#0ea5e9',
  emerald: '#10b981',
  red: '#ef4444',
  orange: '#f97316',
  purple: '#a855f7',
  slate: '#64748b',
}

export function StandardHandle({
  type = 'target',
  position = Position.Left,
  color = 'slate',
  id = null,
  top = '50%',
  isConnected = null,
}) {
  const bg = COLOR_HEX[color] || COLOR_HEX.slate
  const opacity = isConnected === null ? 1 : isConnected ? 1 : 0.7

  return (
    <Handle
      id={id}
      type={type}
      position={position}
      style={{
        top,
        width: 14,
        height: 14,
        backgroundColor: bg,
        border: '2px solid #fff',
        opacity,
      }}
    />
  )
}

export function BaseNodeContainer({ color = 'slate', selected = false, children, style = {} }) {
  return (
    <div
      className={`vforms-cf-node${selected ? ' is-selected' : ''}`}
      style={{ '--node-accent': COLOR_HEX[color] || COLOR_HEX.slate, ...style }}
    >
      {children}
    </div>
  )
}

export function NodeHeader({ title, subtitle, badge }) {
  return (
    <div className="vforms-cf-node__header">
      <div>
        {subtitle ? <div className="vforms-cf-node__sub">{subtitle}</div> : null}
        <div className="vforms-cf-node__title">{title}</div>
      </div>
      {badge ? <span className="vforms-checks-flow__badge" style={{ background: 'var(--node-accent)' }}>{badge}</span> : null}
    </div>
  )
}

const OPERATORS = [
  { value: 'eq', label: '=' },
  { value: 'neq', label: '!=' },
  { value: 'gt', label: '>' },
  { value: 'gte', label: '>=' },
  { value: 'lt', label: '<' },
  { value: 'lte', label: '<=' },
  { value: 'gte_all', label: '≥ all' },
  { value: 'not_gte_all', label: 'not ≥ all' },
  { value: 'contains', label: 'contains' },
  { value: 'is_true', label: 'is true' },
  { value: 'is_false', label: 'is false' },
  { value: 'is_empty', label: 'empty' },
  { value: 'is_not_empty', label: 'not empty' },
  { value: 'is_null', label: 'is null' },
  { value: 'is_not_null', label: 'is not null' },
  { value: 'not_within_days', label: 'not within days' },
  { value: 'within_days', label: 'within days' },
]

export function ConditionRow({ condition, fields = [], onUpdate, onDelete }) {
  const noValue = ['is_true', 'is_false', 'is_empty', 'is_not_empty', 'is_null', 'is_not_null'].includes(
    condition.operator || '',
  )
  const column = condition.column || ''
  const fieldNames = new Set(fields.map((f) => f.name))
  const extraOption = column && !fieldNames.has(column) ? column : null

  return (
    <div className="vforms-cf-cond">
      <div className="vforms-cf-cond__row">
        <select
          value={column}
          onChange={(e) => onUpdate('column', e.target.value)}
          title="Field / token"
        >
          <option value="">Field…</option>
          {extraOption ? (
            <option value={extraOption}>{extraOption}</option>
          ) : null}
          {fields.map((f) => (
            <option key={f.name} value={f.name}>
              {f.label || f.name}
            </option>
          ))}
        </select>
        <select
          value={condition.operator || 'eq'}
          onChange={(e) => onUpdate('operator', e.target.value)}
        >
          {OPERATORS.map((op) => (
            <option key={op.value} value={op.value}>{op.label}</option>
          ))}
        </select>
        {noValue ? (
          <span style={{ color: 'var(--vf-cf-muted)', fontSize: '0.65rem' }}>—</span>
        ) : (
          <input
            value={condition.value ?? ''}
            onChange={(e) => onUpdate('value', e.target.value)}
            placeholder="Value"
          />
        )}
        <button type="button" className="vforms-cf-btn-xs" onClick={onDelete} title="Remove">×</button>
      </div>
    </div>
  )
}
