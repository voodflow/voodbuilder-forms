{{-- Admin UI tweaks for Forms Builder / Checks repeaters --}}
<style data-vforms-admin-tweaks>
    /*
     * Filament stacks expand + collapse icons (absolute + rotate + opacity).
     * In nested Builder/Repeater rows the expand chevron often ends up as a
     * 0×0 / opacity-0 hit area when collapsed. Keep Filament’s rotation model
     * but force a sized, visible active icon.
     */
    .fi-fo-repeater .fi-fo-repeater-item-header-collapsible-actions,
    .fi-fo-builder .fi-fo-builder-item-header-collapsible-actions {
        position: relative !important;
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        width: 2rem !important;
        height: 2rem !important;
        min-width: 2rem !important;
        min-height: 2rem !important;
    }

    /* Collapsed → show expand (down chevron via Filament rotate-180) */
    .fi-fo-repeater .fi-fo-repeater-item.fi-collapsed .fi-fo-repeater-item-header-collapse-action,
    .fi-fo-builder .fi-fo-builder-item.fi-collapsed .fi-fo-builder-item-header-collapse-action {
        opacity: 0 !important;
        pointer-events: none !important;
    }
    .fi-fo-repeater .fi-fo-repeater-item.fi-collapsed .fi-fo-repeater-item-header-expand-action,
    .fi-fo-builder .fi-fo-builder-item.fi-collapsed .fi-fo-builder-item-header-expand-action {
        opacity: 1 !important;
        pointer-events: auto !important;
        z-index: 2 !important;
    }

    /* Expanded → show collapse (up chevron) */
    .fi-fo-repeater .fi-fo-repeater-item:not(.fi-collapsed) .fi-fo-repeater-item-header-expand-action,
    .fi-fo-builder .fi-fo-builder-item:not(.fi-collapsed) .fi-fo-builder-item-header-expand-action {
        opacity: 0 !important;
        pointer-events: none !important;
    }
    .fi-fo-repeater .fi-fo-repeater-item:not(.fi-collapsed) .fi-fo-repeater-item-header-collapse-action,
    .fi-fo-builder .fi-fo-builder-item:not(.fi-collapsed) .fi-fo-builder-item-header-collapse-action {
        opacity: 1 !important;
        pointer-events: auto !important;
        z-index: 2 !important;
        position: relative !important;
    }

    .fi-fo-repeater .fi-fo-repeater-item-header-collapsible-actions .fi-icon-btn,
    .fi-fo-builder .fi-fo-builder-item-header-collapsible-actions .fi-icon-btn,
    .fi-fo-repeater .fi-fo-repeater-item-header-collapsible-actions svg,
    .fi-fo-builder .fi-fo-builder-item-header-collapsible-actions svg {
        color: rgb(107 114 128) !important;
        width: 1.25rem !important;
        height: 1.25rem !important;
    }
    .dark .fi-fo-repeater .fi-fo-repeater-item-header-collapsible-actions .fi-icon-btn,
    .dark .fi-fo-builder .fi-fo-builder-item-header-collapsible-actions .fi-icon-btn,
    .dark .fi-fo-repeater .fi-fo-repeater-item-header-collapsible-actions svg,
    .dark .fi-fo-builder .fi-fo-builder-item-header-collapsible-actions svg {
        color: rgb(209 213 219) !important;
    }

    /* Header overflow was clipping absolutely-positioned expand icons */
    .fi-fo-repeater .fi-fo-repeater-item-header,
    .fi-fo-builder .fi-fo-builder-item-header {
        overflow: visible !important;
    }
</style>
