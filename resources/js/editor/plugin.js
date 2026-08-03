/**
 * Optional page-editor companion plugin — registers via the page-editor bridge
 * without patching voodbuilder core plugin-bridge.js.
 *
 * Path installs: add this package to core's plugin-bridge glob OR load this
 * file on the editor page so mount() runs. HTML blocks already work from PHP;
 * mount() adds a DomComponent type so managed forms stay selectable / locked.
 */
(function (window) {
  'use strict';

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
          name: 'Managed form',
          tagName: 'section',
          droppable: false,
          stylable: true,
          highlightable: true,
          attributes: {
            'data-vforms-block': 'managed',
          },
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

  // Spatie/path discovery export (when bundled via plugin-bridge glob).
  if (typeof module !== 'undefined' && module.exports) {
    module.exports = { register: function (registerPlugin) { registerPlugin(plugin); }, default: plugin };
  }
})(window);
