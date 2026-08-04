{{-- Admin UI tweaks for Forms Builder / Checks repeaters --}}
<style data-vforms-admin-tweaks>
    /*
     * Filament stacks expand/collapse icons with opacity + rotate; in nested
     * Builder field rows the expand chevron often looks missing when collapsed.
     * Force a single, always-visible chevron.
     */
    .fi-fo-repeater .fi-fo-repeater-item-header-collapsible-actions {
        rotate: none !important;
        min-width: 2rem;
        min-height: 2rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .fi-fo-repeater .fi-fo-repeater-item.fi-collapsed .fi-fo-repeater-item-header-collapse-action {
        display: none !important;
    }
    .fi-fo-repeater .fi-fo-repeater-item:not(.fi-collapsed) .fi-fo-repeater-item-header-expand-action {
        display: none !important;
    }
    .fi-fo-repeater .fi-fo-repeater-item.fi-collapsed .fi-fo-repeater-item-header-expand-action,
    .fi-fo-repeater .fi-fo-repeater-item:not(.fi-collapsed) .fi-fo-repeater-item-header-collapse-action {
        position: static !important;
        inset: auto !important;
        opacity: 1 !important;
        pointer-events: auto !important;
        rotate: none !important;
    }
    .fi-fo-repeater .fi-fo-repeater-item-header-collapsible-actions .fi-icon-btn,
    .fi-fo-repeater .fi-fo-repeater-item-header-collapsible-actions svg {
        color: rgb(156 163 175);
    }
    .dark .fi-fo-repeater .fi-fo-repeater-item-header-collapsible-actions .fi-icon-btn,
    .dark .fi-fo-repeater .fi-fo-repeater-item-header-collapsible-actions svg {
        color: rgb(209 213 219);
    }
</style>
