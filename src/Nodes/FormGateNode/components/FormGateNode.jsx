import React, { useState, useEffect } from 'react';
import { Position, useReactFlow } from '@xyflow/react';
import {
    BaseNodeContainer,
    NodeHeader,
    NodeConfigReadOnlyNotice,
    NodeNonExecutableNotice,
    CollapsedView,
    NodeConfigFields,
    FieldLabel,
    TextInput,
    SelectInput,
    StandardHandle,
    NODE_CONFIG_DEBOUNCE_MS,
    useStandardNodeBehavior,
    useNodeAccessUi,
} from '../../../../../voodflow/resources/js/components/nodes';

/**
 * Form Gate — branch on form payload / resolved lookup meta.
 */
const FormGateNode = ({ id, data, selected }) => {
    const nodeColor = data.color || 'amber';
    const { configReadOnly, canShowDeleteButton } = useNodeAccessUi(data);
    const { ConfirmModal, SimpleAddButton, VoodflowLogo } = window.VoodflowCommon || {};
    const { setNodes, getEdges } = useReactFlow();

    const {
        isExpanded,
        toggleExpansion,
        isConnected,
        shouldShowLogo,
        hasConfiguration,
    } = useStandardNodeBehavior(id, { ...data, defaultLabel: 'Form Gate' }, getEdges, setNodes);

    const edges = getEdges();
    const isTrueOutputConnected = edges.some((e) => e.source === id && e.sourceHandle === 'true');
    const isFalseOutputConnected = edges.some((e) => e.source === id && e.sourceHandle === 'false');

    const [showDeleteModal, setShowDeleteModal] = useState(false);
    const [label, setLabel] = useState(data.label || 'Form Gate');
    const [description, setDescription] = useState(data.description || '');
    const [left, setLeft] = useState(data.left || '{{resolved.email.meta.access_level}}');
    const [operator, setOperator] = useState(data.operator || 'gte');
    const [right, setRight] = useState(data.right || '{{resolved.lab_id.meta.access_level}}');

    const operatorOptions = [
        { value: 'eq', label: 'Equals' },
        { value: 'neq', label: 'Not equals' },
        { value: 'gt', label: 'Greater than' },
        { value: 'gte', label: 'Greater or equal' },
        { value: 'lt', label: 'Less than' },
        { value: 'lte', label: 'Less or equal' },
        { value: 'contains', label: 'Contains' },
        { value: 'in', label: 'In list' },
        { value: 'is_empty', label: 'Is empty' },
        { value: 'is_not_empty', label: 'Is not empty' },
    ];

    useEffect(() => {
        if (configReadOnly) {
            return;
        }

        const hasChanged =
            label !== data.label
            || description !== data.description
            || left !== data.left
            || operator !== data.operator
            || right !== data.right;

        if (!hasChanged) {
            return;
        }

        const timeoutId = setTimeout(() => {
            window.Livewire?.find(data.livewireId)?.call('updateNodeConfig', {
                nodeId: id,
                label,
                description,
                left,
                operator,
                right,
            });

            setNodes((nds) => nds.map((node) => {
                if (node.id !== id) {
                    return node;
                }

                return {
                    ...node,
                    data: {
                        ...node.data,
                        label,
                        description,
                        left,
                        operator,
                        right,
                    },
                };
            }));
        }, NODE_CONFIG_DEBOUNCE_MS);

        return () => clearTimeout(timeoutId);
    }, [
        configReadOnly,
        label,
        description,
        left,
        operator,
        right,
        data.label,
        data.description,
        data.left,
        data.operator,
        data.right,
        data.livewireId,
        id,
        setNodes,
    ]);

    const handleDelete = () => {
        if (!canShowDeleteButton) {
            return;
        }
        window.Livewire?.find(data.livewireId)?.call('deleteNode', id);
    };

    const getBadgeText = () => (operator ? String(operator).toUpperCase() : null);

    const getCollapsedSummary = () => {
        if (!isConnected || !left) {
            return null;
        }

        return (
            <div className="text-xs text-slate-600 dark:text-slate-300 font-mono text-center truncate px-2">
                {left}
                <span className="mx-1 opacity-50">{operator}</span>
                {right || '—'}
            </div>
        );
    };

    return (
        <>
            {canShowDeleteButton && ConfirmModal && (
                <ConfirmModal
                    isOpen={showDeleteModal}
                    title="Delete Node"
                    message={`Remove "${label}"?`}
                    onConfirm={handleDelete}
                    onCancel={() => setShowDeleteModal(false)}
                />
            )}

            <BaseNodeContainer
                color={nodeColor}
                selected={selected}
                isExpanded={isExpanded}
                minWidth="340px"
                maxWidth="440px"
            >
                <StandardHandle type="target" position={Position.Left} color={nodeColor} />

                <NodeHeader
                    nodeData={data}
                    color={nodeColor}
                    title={label}
                    subtitle={data.display_name?.toUpperCase() || 'FORMS'}
                    badge={getBadgeText()}
                    isExpanded={isExpanded}
                    canExpand
                    onToggleExpand={toggleExpansion}
                    onDelete={canShowDeleteButton ? () => setShowDeleteModal(true) : undefined}
                />

                {isExpanded ? (
                    <div className="nodrag">
                        <NodeConfigReadOnlyNotice data={data} />
                        <NodeNonExecutableNotice data={data} />
                        <NodeConfigFields
                            label={label}
                            description={description}
                            onLabelChange={(e) => setLabel(e.target.value)}
                            onDescriptionChange={(e) => setDescription(e.target.value)}
                            color={nodeColor}
                            readOnly={configReadOnly}
                        />

                        <div className="px-4 pb-4 border-t border-slate-100 dark:border-slate-800 pt-4 space-y-3">
                            <div className="space-y-1">
                                <FieldLabel required>Left</FieldLabel>
                                <TextInput
                                    value={left}
                                    onChange={(e) => setLeft(e.target.value)}
                                    placeholder="{{resolved.email.meta.access_level}}"
                                    color={nodeColor}
                                    readOnly={configReadOnly}
                                    disabled={configReadOnly}
                                />
                            </div>

                            <div className="space-y-1">
                                <FieldLabel required>Operator</FieldLabel>
                                <SelectInput
                                    value={operator}
                                    onChange={(e) => setOperator(e.target.value)}
                                    options={operatorOptions}
                                    color={nodeColor}
                                    disabled={configReadOnly}
                                />
                            </div>

                            <div className="space-y-1">
                                <FieldLabel>Right</FieldLabel>
                                <TextInput
                                    value={right}
                                    onChange={(e) => setRight(e.target.value)}
                                    placeholder="{{resolved.lab_id.meta.access_level}}"
                                    color={nodeColor}
                                    readOnly={configReadOnly}
                                    disabled={configReadOnly}
                                />
                            </div>
                        </div>
                    </div>
                ) : (
                    <CollapsedView
                        shouldShowLogo={shouldShowLogo}
                        hasConfiguration={hasConfiguration}
                        description={description}
                        summary={getCollapsedSummary()}
                        VoodflowLogo={VoodflowLogo}
                    />
                )}

                <StandardHandle
                    id="true"
                    type="source"
                    position={Position.Right}
                    color="emerald"
                    top="30%"
                    isConnected={isTrueOutputConnected}
                />
                <StandardHandle
                    id="false"
                    type="source"
                    position={Position.Right}
                    color="red"
                    top="70%"
                    isConnected={isFalseOutputConnected}
                />

                {!isTrueOutputConnected && SimpleAddButton && !configReadOnly && (
                    <div className="absolute right-0 top-[30%] -translate-y-1/2 translate-x-1/2 z-10">
                        <SimpleAddButton
                            onAddNode={(nodeType, sourceId, position) => {
                                window.Livewire?.find(data.livewireId)?.call('createGenericNode', {
                                    type: nodeType,
                                    sourceNodeId: id,
                                    sourceHandle: 'true',
                                    position,
                                });
                            }}
                            sourceNodeId={id}
                            livewireId={data.livewireId}
                            availableNodes={data.availableNodes}
                            color="emerald"
                        />
                    </div>
                )}

                {!isFalseOutputConnected && SimpleAddButton && !configReadOnly && (
                    <div className="absolute right-0 top-[70%] -translate-y-1/2 translate-x-1/2 z-10">
                        <SimpleAddButton
                            onAddNode={(nodeType, sourceId, position) => {
                                window.Livewire?.find(data.livewireId)?.call('createGenericNode', {
                                    type: nodeType,
                                    sourceNodeId: id,
                                    sourceHandle: 'false',
                                    position,
                                });
                            }}
                            sourceNodeId={id}
                            livewireId={data.livewireId}
                            availableNodes={data.availableNodes}
                            color="red"
                        />
                    </div>
                )}
            </BaseNodeContainer>
        </>
    );
};

export default FormGateNode;
