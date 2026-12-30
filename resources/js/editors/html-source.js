import CodeMirror from 'codemirror';
import 'codemirror/lib/codemirror.css';
import 'codemirror/mode/htmlmixed/htmlmixed';
import 'codemirror/addon/display/placeholder';

function newline(editor) {
    const cursor = editor.getCursor();
    const line = editor.getLine(cursor.line);
    // Make room for the child when Enter is pressed between adjacent tags.
    const closing = line.slice(cursor.ch).match(/^<\/([\w:-]+)\s*>/);
    const opening = closing && line.slice(0, cursor.ch).match(/<([\w:-]+)(?:\s[^<>]*)?>$/);
    if (opening && opening[1].toLowerCase() === closing[1].toLowerCase()
        && editor.listSelections().length === 1 && !editor.somethingSelected()) {
        editor.replaceRange('\n\n', cursor, cursor, '+input');
        editor.indentLine(cursor.line + 1, 'smart', true);
        editor.indentLine(cursor.line + 2, 'smart');
        editor.setCursor(cursor.line + 1, editor.getLine(cursor.line + 1).length);
    } else {
        editor.execCommand('newlineAndIndent');
    }
}

export function mountSource(source, changed) {
    const focused = document.activeElement === source;
    const editor = CodeMirror(source.parentElement, {
        value: source.value,
        mode: 'htmlmixed',
        theme: 'curator',
        screenReaderLabel: 'HTML source. Press Escape then Tab to leave the editor.',
        placeholder: source.placeholder,
        lineNumbers: true,
        lineWrapping: true,
        indentUnit: 2,
        tabSize: 2,
        extraKeys: {
            Enter: newline,
            Tab: cm => cm.execCommand(cm.somethingSelected() ? 'indentMore' : 'insertSoftTab'),
            'Shift-Tab': 'indentLess',
        },
    });
    source.style.display = 'none';
    if (focused) {
        editor.setSelection(editor.posFromIndex(source.selectionStart), editor.posFromIndex(source.selectionEnd));
        editor.focus();
    }

    let escape = false;
    editor.on('keydown', (_, event) => {
        if (escape && event.key === 'Tab') event.codemirrorIgnore = true;
        if (event.key !== 'Shift') escape = event.key === 'Escape';
    });
    editor.on('changes', (_, edits) => {
        if (edits.some(edit => edit.origin !== 'setValue')) changed();
    });
    const resize = new ResizeObserver(() => editor.refresh());
    resize.observe(editor.getWrapperElement());
    return editor;
}
