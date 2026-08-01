/**
 * Optional GrapesJS companion plugin — registers via VoodbuilderEditor bridge
 * without patching voodbuilder core plugin-bridge.js.
 *
 * Path installs: add this package to core's plugin-bridge glob OR load this
 * file on the editor page so mount() runs. HTML blocks already work from PHP;
 * mount() adds a DomComponent type so managed forms stay selectable / locked.
 */
(function (window) {
  'use strict';

  function registerManagedFormType(editor) {
    if (!editor || !editor.DomComponents || editor.DomComponents.getType('vb-managed-form')) {
      return;
    }

    editor.DomComponents.addType('vb-managed-form', {
      isComponent: function (el) {
        if (!el || el.nodeType !== 1) {
          return false;
        }
        return el.hasAttribute('data-voodbuilder-managed-form')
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
            'data-voodbuilder-forms-block': 'managed',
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
    editor.trigger('voodbuilder-forms:mounted', {});
  }

  var plugin = { id: 'voodbuilder-forms', mount: mount };

  if (window.VoodbuilderEditor && typeof window.VoodbuilderEditor.registerPlugin === 'function') {
    window.VoodbuilderEditor.registerPlugin(plugin);
  } else {
    window.VoodbuilderFormsEditorPlugin = plugin;
  }

  // Spatie/path discovery export (when bundled via plugin-bridge glob).
  if (typeof module !== 'undefined' && module.exports) {
    module.exports = { register: function (registerPlugin) { registerPlugin(plugin); }, default: plugin };
  }
})(window);
