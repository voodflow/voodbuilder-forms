/**
 * Optional page-editor companion plugin — registers via the page-editor bridge
 * without patching voodbuilder core plugin-bridge.js.
 *
 * Managed forms are schema-driven HTML (FormRenderer), not editable Grapes layouts.
 * Children are locked so toggling Layers eye icons does nothing useful — change
 * fields/widths/visibility in Forms admin instead.
 */
(function (window) {
  'use strict';

  function lockDescendants(component) {
    if (!component || typeof component.components !== 'function') {
      return;
    }
    component.components().forEach(function (child) {
      child.set({
        selectable: false,
        hoverable: false,
        highlightable: false,
        editable: false,
        droppable: false,
        draggable: false,
        copyable: false,
        removable: false,
        layerable: false,
        locked: true,
      });
      lockDescendants(child);
    });
  }

  function registerManagedFormType(editor) {
    if (!editor || !editor.DomComponents || editor.DomComponents.getType('vforms-managed-form')) {
      return;
    }

    editor.DomComponents.addType('vforms-managed-form', {
      isComponent: function (el) {
        if (!el || el.nodeType !== 1) {
          return false;
        }
        return el.hasAttribute('data-vforms-managed-form')
          || el.hasAttribute('data-voodbuilder-managed-form')
          || el.classList.contains('vforms-managed-form-section')
          || el.classList.contains('vb-managed-form-section');
      },
      model: {
        defaults: {
          name: 'Managed form (schema)',
          tagName: 'section',
          droppable: false,
          stylable: true,
          highlightable: true,
          attributes: {
            'data-vforms-block': 'managed',
          },
        },
        init: function () {
          this.lockFormChildren();
          this.on('change:components', this.lockFormChildren);
        },
        /**
         * Lock schema markup, but keep the content-width container selectable
         * enough for the toolbar (width lives on that wrapper, not the section).
         */
        lockFormChildren: function () {
          var self = this;
          if (!self || typeof self.components !== 'function') {
            return;
          }
          self.components().forEach(function (child) {
            var attrs = child.getAttributes ? child.getAttributes() : {};
            var classes = child.getClasses ? child.getClasses() : [];
            var isContentShell = String(attrs['data-voodbuilder-role'] || '') === 'content'
              || classes.indexOf('voodbuilder-editor-container') !== -1
              || String(attrs['data-voodbuilder-layout'] || '') === 'container';

            if (isContentShell) {
              child.set({
                selectable: true,
                hoverable: true,
                highlightable: true,
                editable: false,
                droppable: false,
                draggable: false,
                copyable: false,
                removable: false,
                layerable: true,
                locked: false,
              });
              lockDescendants(child);
              return;
            }

            child.set({
              selectable: false,
              hoverable: false,
              highlightable: false,
              editable: false,
              droppable: false,
              draggable: false,
              copyable: false,
              removable: false,
              layerable: false,
              locked: true,
            });
            lockDescendants(child);
          });
        },
      },
    });
  }

  function mount(editor) {
    if (!editor) {
      return;
    }

    registerManagedFormType(editor);
    editor.trigger('vforms:mounted', {});
  }

  var plugin = { id: 'vforms', mount: mount };

  if (window.VoodbuilderEditor && typeof window.VoodbuilderEditor.registerPlugin === 'function') {
    window.VoodbuilderEditor.registerPlugin(plugin);
  } else {
    window.VformsEditorPlugin = plugin;
  }

  if (typeof module !== 'undefined' && module.exports) {
    module.exports = { register: function (registerPlugin) { registerPlugin(plugin); }, default: plugin };
  }
})(window);
