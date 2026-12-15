// Filament's merge tag node is not draggable and TipTap offers no hook to change that, so a chip already in the
// text cannot be moved. This draws the chip itself as a draggable element and selects it when a drag starts, which
// lets ProseMirror move it like any other node. It reuses the editor's own TipTap copy.
const { Extension } = window.FilamentRichEditor.tiptap.core
const { NodeSelection, Plugin, PluginKey } = window.FilamentRichEditor.tiptap.pmState

export default Extension.create({
    name: 'draggableMergeTag',

    addProseMirrorPlugins() {
        const { editor } = this
        const labelOf = (id) =>
            editor.extensionManager.extensions.find((extension) => extension.name === 'mergeTag')?.options.mergeTags?.[id] ?? id

        return [
            new Plugin({
                key: new PluginKey('draggableMergeTag'),
                props: {
                    nodeViews: {
                        mergeTag: (node) => {
                            const dom = document.createElement('span')
                            dom.setAttribute('data-type', 'mergeTag')
                            dom.setAttribute('data-id', node.attrs.id)
                            dom.draggable = true
                            // Filament styles the chip inline-block, which sits 2px taller than the text and grows its line.
                            dom.style.display = 'inline'
                            dom.style.whiteSpace = 'nowrap'
                            dom.textContent = labelOf(node.attrs.id)

                            return { dom }
                        },
                    },
                    handleDOMEvents: {
                        dragstart: (view, event) => {
                            const chip = event.target instanceof Element ? event.target.closest('span[data-type="mergeTag"]') : null

                            if (!chip || !view.dom.contains(chip)) {
                                return false
                            }

                            const pos = view.posAtDOM(chip.parentNode, Array.prototype.indexOf.call(chip.parentNode.childNodes, chip))

                            view.dispatch(view.state.tr.setSelection(NodeSelection.create(view.state.doc, pos)))

                            return false
                        },
                    },
                },
            }),
        ]
    },
})
