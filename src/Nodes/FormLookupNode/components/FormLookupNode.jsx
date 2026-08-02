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
    StandardHandle,
    NODE_CONFIG_DEBOUNCE_MS,
    useStandardNodeBehavior,
    useNodeAccessUi,
} from '../../../../../voodflow/resources/js/components/nodes';

/**
 * Form Lookup — resolve options/records via a Forms data source.
 */
const FormLookupNode = ({ id, data, selected }) => {
    const nodeColor = data.color || 'sky';
    const { configReadOnly, canShowDeleteButton } = useNodeAccessUi(data);
    const { ConfirmModal, SimpleAddButton, VoodflowLogo } = window.VoodflowCommon || {};
    const { setNodes, getEdges } = useReactFlow();

    const {
        isExpanded,
        toggleExpansion,
        isConnected,
        isOutputConnected,
        shouldShowLogo,
        hasConfiguration,
    } = useStandardNodeBehavior(id, { ...data, defaultLabel: 'Form Lookup' }, getEdges, setNodes);

    const [showDeleteModal, setShowDeleteModal] = useState(false);
    const [label, setLabel] = useState(data.label || 'Form Lookup');
    const [description, setDescription] = useState(data.description || '');
    const [dataSource, setDataSource] = useState(data.data_source || '');
    const [query, setQuery] = useState(data.query || '{{email}}');
    const [value, setValue] = useState(data.value || '');
    const [limit, setLimit] = useState(String(data.limit ?? 10));
    const [outputKey, setOutputKey] = useState(data.output_key || 'lookup');

    useEffect(() => {
        if (configReadOnly) {
            return;
        }

        const limitNum = Number(limit) || 10;
        const hasChanged =
            label !== data.label
            || description !== data.description
            || dataSource !== data.data_source
            || query !== data.query
            || value !== data.value
            || limitNum !== Number(data.limit ?? 10)
            || outputKey !== data.output_key;

        if (!hasChanged) {
            return;
        }

        const timeoutId = setTimeout(() => {
            window.Livewire?.find(data.livewireId)?.call('updateNodeConfig', {
                nodeId: id,
                label,
                description,
                data_source: dataSource,
                query,
                value,
                limit: limitNum,
                output_key: outputKey,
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
                        data_source: dataSource,
                        query,
                        value,
                        limit: limitNum,
                        output_key: outputKey,
                    },
                };
            }));
        }, NODE_CONFIG_DEBOUNCE_MS);

        return () => clearTimeout(timeoutId);
    }, [
        configReadOnly,
        label,
        description,
        dataSource,
        query,
        value,
        limit,
        outputKey,
        data.label,
        data.description,
        data.data_source,
        data.query,
        data.value,
        data.limit,
        data.output_key,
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

    const getBadgeText = () => (dataSource ? String(dataSource).slice(0, 18) : null);

    const getCollapsedSummary = () => {
        if (!isConnected || !dataSource) {
            return null;
        }

        return (
            <div className="text-xs text-slate-600 dark:text-slate-300 font-mono text-center truncate px-2">
                <span className="opacity-70">src</span> {dataSource}
                {query ? (
                    <>
                        <span className="mx-1 opacity-50">·</span>
                        {query}
                    </>
                ) : null}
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
                minWidth="320px"
                maxWidth="420px"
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
                                <FieldLabel required>Data source slug or id</FieldLabel>
                                <TextInput
                                    value={dataSource}
                                    onChange={(e) => setDataSource(e.target.value)}
                                    placeholder="users-by-email"
                                    color={nodeColor}
                                    readOnly={configReadOnly}
                                    disabled={configReadOnly}
                                />
                            </div>
                            <div className="space-y-1">
                                <FieldLabel>Query</FieldLabel>
                                <TextInput
                                    value={query}
                                    onChange={(e) => setQuery(e.target.value)}
                                    placeholder="{{email}}"
                                    color={nodeColor}
                                    readOnly={configReadOnly}
                                    disabled={configReadOnly}
                                />
                            </div>
                            <div className="space-y-1">
                                <FieldLabel>Exact value</FieldLabel>
                                <TextInput
                                    value={value}
                                    onChange={(e) => setValue(e.target.value)}
                                    placeholder="{{lab_id}}"
                                    color={nodeColor}
                                    readOnly={configReadOnly}
                                    disabled={configReadOnly}
                                />
                            </div>
                            <div className="grid grid-cols-2 gap-2">
                                <div className="space-y-1">
                                    <FieldLabel>Limit</FieldLabel>
                                    <TextInput
                                        type="number"
                                        min="1"
                                        max="100"
                                        value={limit}
                                        onChange={(e) => setLimit(e.target.value)}
                                        color={nodeColor}
                                        readOnly={configReadOnly}
                                        disabled={configReadOnly}
                                    />
                                </div>
                                <div className="space-y-1">
                                    <FieldLabel>Output key</FieldLabel>
                                    <TextInput
                                        value={outputKey}
                                        onChange={(e) => setOutputKey(e.target.value)}
                                        placeholder="lookup"
                                        color={nodeColor}
                                        readOnly={configReadOnly}
                                        disabled={configReadOnly}
                                    />
                                </div>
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
                    type="source"
                    position={Position.Right}
                    color={nodeColor}
                    isConnected={isOutputConnected}
                />

                {!isOutputConnected && SimpleAddButton && !configReadOnly && (
                    <div className="absolute right-0 top-1/2 translate-x-1/2 -translate-y-1/2 z-10">
                        <SimpleAddButton
                            onAddNode={(type, sourceId, position) => {
                                window.Livewire?.find(data.livewireId)?.call('createGenericNode', {
                                    type,
                                    sourceNodeId: sourceId,
                                    position,
                                });
                            }}
                            sourceNodeId={id}
                            livewireId={data.livewireId}
                            availableNodes={data.availableNodes}
                            color={nodeColor}
                        />
                    </div>
                )}
            </BaseNodeContainer>
        </>
    );
};

export default FormLookupNode;
