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
 * Save Form Submission — create or update a Forms submission record.
 */
const FormSaveSubmissionNode = ({ id, data, selected }) => {
    const nodeColor = data.color || 'emerald';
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
    } = useStandardNodeBehavior(id, { ...data, defaultLabel: 'Save Form Submission' }, getEdges, setNodes);

    const [showDeleteModal, setShowDeleteModal] = useState(false);
    const [label, setLabel] = useState(data.label || 'Save Form Submission');
    const [description, setDescription] = useState(data.description || '');
    const [formId, setFormId] = useState(data.form_id || '{{form_id}}');
    const [submissionId, setSubmissionId] = useState(data.submission_id || '{{submission_id}}');
    const [status, setStatus] = useState(data.status || 'processed');

    const statusOptions = [
        { value: 'received', label: 'Received' },
        { value: 'passed', label: 'Passed' },
        { value: 'blocked', label: 'Blocked' },
        { value: 'processed', label: 'Processed' },
        { value: 'failed', label: 'Failed' },
    ];

    useEffect(() => {
        if (configReadOnly) {
            return;
        }

        const hasChanged =
            label !== data.label
            || description !== data.description
            || formId !== data.form_id
            || submissionId !== data.submission_id
            || status !== data.status;

        if (!hasChanged) {
            return;
        }

        const timeoutId = setTimeout(() => {
            window.Livewire?.find(data.livewireId)?.call('updateNodeConfig', {
                nodeId: id,
                label,
                description,
                form_id: formId,
                submission_id: submissionId,
                status,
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
                        form_id: formId,
                        submission_id: submissionId,
                        status,
                    },
                };
            }));
        }, NODE_CONFIG_DEBOUNCE_MS);

        return () => clearTimeout(timeoutId);
    }, [
        configReadOnly,
        label,
        description,
        formId,
        submissionId,
        status,
        data.label,
        data.description,
        data.form_id,
        data.submission_id,
        data.status,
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

    const getBadgeText = () => (status ? String(status).toUpperCase() : null);

    const getCollapsedSummary = () => {
        if (!isConnected) {
            return null;
        }

        return (
            <div className="text-xs text-slate-600 dark:text-slate-300 font-mono text-center truncate px-2">
                {submissionId || formId || '—'}
                <span className="mx-1 opacity-50">→</span>
                <span className="font-bold uppercase">{status}</span>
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
                                <FieldLabel>Form ID</FieldLabel>
                                <TextInput
                                    value={formId}
                                    onChange={(e) => setFormId(e.target.value)}
                                    placeholder="{{form_id}}"
                                    color={nodeColor}
                                    readOnly={configReadOnly}
                                    disabled={configReadOnly}
                                />
                            </div>
                            <div className="space-y-1">
                                <FieldLabel>Submission ID (update)</FieldLabel>
                                <TextInput
                                    value={submissionId}
                                    onChange={(e) => setSubmissionId(e.target.value)}
                                    placeholder="{{submission_id}}"
                                    color={nodeColor}
                                    readOnly={configReadOnly}
                                    disabled={configReadOnly}
                                />
                            </div>
                            <div className="space-y-1">
                                <FieldLabel required>Status</FieldLabel>
                                <SelectInput
                                    value={status}
                                    onChange={(e) => setStatus(e.target.value)}
                                    options={statusOptions}
                                    color={nodeColor}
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

export default FormSaveSubmissionNode;
