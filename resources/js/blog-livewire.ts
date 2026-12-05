interface SnippetSpec {
    prefix: string;
    suffix: string;
    placeholder: string;
    block?: boolean;
}

const TOOLBAR_SNIPPETS: Record<string, SnippetSpec> = {
    heading: { prefix: '## ', suffix: '', placeholder: 'Section heading', block: true },
    bold: { prefix: '**', suffix: '**', placeholder: 'bold text' },
    italic: { prefix: '*', suffix: '*', placeholder: 'italic text' },
    underline: { prefix: '++', suffix: '++', placeholder: 'underlined text' },
    strike: { prefix: '~~', suffix: '~~', placeholder: 'strikethrough text' },
    code: { prefix: '`', suffix: '`', placeholder: 'code' },
    'code-block': { prefix: '```php\n', suffix: '\n```', placeholder: '// code snippet', block: true },
    quote: { prefix: '> ', suffix: '', placeholder: 'Quoted insight', block: true },
    ul: { prefix: '- ', suffix: '', placeholder: 'List item', block: true },
    ol: { prefix: '1. ', suffix: '', placeholder: 'Ordered item', block: true },
    table: { prefix: '| Column A | Column B |\n| --- | --- |\n| ', suffix: ' | Value |', placeholder: 'Item', block: true },
    link: { prefix: '[', suffix: '](https://example.com)', placeholder: 'link text' },
};

function fallbackCopyText(text: string, source: HTMLElement | null): boolean {
    if (source instanceof HTMLInputElement || source instanceof HTMLTextAreaElement) {
        source.focus();
        source.select();

        try {
            if (document.execCommand('copy')) {
                return true;
            }
        } catch {
            // Fall through to temporary textarea attempt.
        }
    }

    const textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.setAttribute('readonly', '');
    textarea.style.position = 'fixed';
    textarea.style.top = '-9999px';
    textarea.style.opacity = '0';
    document.body.appendChild(textarea);
    textarea.select();

    let copied = false;

    try {
        copied = document.execCommand('copy');
    } catch {
        copied = false;
    } finally {
        document.body.removeChild(textarea);
    }

    if (! copied && (source instanceof HTMLInputElement || source instanceof HTMLTextAreaElement)) {
        source.focus();
        source.select();
    }

    return copied;
}

const copyTimers = new WeakMap<HTMLElement, number>();

function markCopied(trigger: HTMLElement): void {
    const existingTimer = copyTimers.get(trigger);

    if (existingTimer !== undefined) {
        window.clearTimeout(existingTimer);
    }

    const copiedLabel = trigger.dataset.blogCopiedLabel;

    if (copiedLabel !== undefined && copiedLabel !== '') {
        if (trigger.dataset.blogOriginalAriaLabel === undefined) {
            trigger.dataset.blogOriginalAriaLabel = trigger.getAttribute('aria-label') ?? '';
        }

        if (trigger.dataset.blogOriginalTitle === undefined) {
            trigger.dataset.blogOriginalTitle = trigger.getAttribute('title') ?? '';
        }

        trigger.setAttribute('aria-label', copiedLabel);
        trigger.setAttribute('title', copiedLabel);
    }

    trigger.setAttribute('data-blog-copied', 'true');
    trigger.setAttribute('data-blog-copy-state', 'copied');

    const timer = window.setTimeout(() => {
        trigger.removeAttribute('data-blog-copied');
        trigger.removeAttribute('data-blog-copy-state');

        if (trigger.dataset.blogOriginalAriaLabel !== undefined) {
            trigger.setAttribute('aria-label', trigger.dataset.blogOriginalAriaLabel);
        }

        if (trigger.dataset.blogOriginalTitle !== undefined) {
            trigger.setAttribute('title', trigger.dataset.blogOriginalTitle);
        }

        copyTimers.delete(trigger);
    }, 2000);

    copyTimers.set(trigger, timer);
}

function markFallbackSelected(trigger: HTMLElement): void {
    trigger.setAttribute('data-blog-copy-state', 'selected');
    window.setTimeout(() => {
        trigger.removeAttribute('data-blog-copy-state');
    }, 2000);
}

function resolveCopySource(trigger: HTMLElement): HTMLElement | null {
    const selector = trigger.dataset.blogCopy ?? '';

    return selector !== '' ? document.querySelector<HTMLElement>(selector) : null;
}

function resolveCopyText(trigger: HTMLElement, source: HTMLElement | null): string {
    if (source instanceof HTMLInputElement || source instanceof HTMLTextAreaElement) {
        return source.value.trim();
    }

    return source?.textContent?.trim() ?? trigger.dataset.blogCopyValue ?? '';
}

function applySnippetToTextarea(textarea: HTMLTextAreaElement, spec: SnippetSpec): void {
    const start = textarea.selectionStart ?? textarea.value.length;
    const end = textarea.selectionEnd ?? start;
    const selected = textarea.value.slice(start, end);
    const content = selected !== '' ? selected : spec.placeholder;
    const needsLeadingNewline = spec.block === true && start > 0 && textarea.value[start - 1] !== '\n';
    const insertionPrefix = (needsLeadingNewline ? '\n' : '') + spec.prefix;
    const nextValue = textarea.value.slice(0, start) + insertionPrefix + content + spec.suffix + textarea.value.slice(end);
    const cursorStart = start + insertionPrefix.length;
    const cursorEnd = cursorStart + content.length;

    textarea.value = nextValue;
    textarea.focus();
    textarea.setSelectionRange(cursorStart, cursorEnd);
    textarea.dispatchEvent(new Event('input', { bubbles: true }));
    textarea.dispatchEvent(new Event('change', { bubbles: true }));
}

function onCopyClick(event: Event): void {
    const target = event.target;

    if (! (target instanceof Element)) {
        return;
    }

    const trigger = target.closest<HTMLElement>('[data-blog-copy]');

    if (trigger === null) {
        return;
    }

    const source = resolveCopySource(trigger);
    const text = resolveCopyText(trigger, source);

    if (text === '') {
        return;
    }

    if (source instanceof HTMLInputElement || source instanceof HTMLTextAreaElement) {
        source.focus();
        source.select();
    }

    if (navigator.clipboard !== undefined && typeof navigator.clipboard.writeText === 'function') {
        void navigator.clipboard.writeText(text).then(
            () => {
                markCopied(trigger);
            },
            () => {
                if (fallbackCopyText(text, source)) {
                    markCopied(trigger);
                } else {
                    markFallbackSelected(trigger);
                }
            },
        );

        return;
    }

    if (fallbackCopyText(text, source)) {
        markCopied(trigger);
    } else {
        markFallbackSelected(trigger);
    }
}

function onComposerActionClick(event: Event): void {
    const target = event.target;

    if (! (target instanceof Element)) {
        return;
    }

    const composer = target.closest<HTMLElement>('[data-blog-composer]');

    if (composer === null) {
        return;
    }

    const uploadTrigger = target.closest<HTMLElement>('[data-composer-upload-trigger]');

    if (uploadTrigger !== null) {
        composer.querySelector<HTMLInputElement>('[data-composer-file-input]')?.click();

        return;
    }

    const actionBtn = target.closest<HTMLElement>('[data-composer-action]');

    if (actionBtn === null) {
        return;
    }

    const key = actionBtn.dataset.composerAction ?? '';
    const spec = TOOLBAR_SNIPPETS[key];
    const textarea = composer.querySelector<HTMLTextAreaElement>('[data-composer-textarea]');

    if (spec !== undefined && textarea !== null) {
        applySnippetToTextarea(textarea, spec);
    }
}

function onConfirmToggleClick(event: Event): void {
    const target = event.target;

    if (! (target instanceof Element)) {
        return;
    }

    const group = target.closest<HTMLElement>('[data-blog-confirm-group]');

    if (group === null) {
        return;
    }

    const armButton = target.closest<HTMLElement>('[data-blog-confirm-arm]');
    const cancelButton = target.closest<HTMLElement>('[data-blog-confirm-cancel]');
    const panel = group.querySelector<HTMLElement>('[data-blog-confirm-panel]');
    const armTrigger = group.querySelector<HTMLElement>('[data-blog-confirm-arm]');

    if (armButton !== null && panel !== null) {
        panel.classList.remove('hidden');
        armTrigger?.classList.add('hidden');
    } else if (cancelButton !== null && panel !== null) {
        panel.classList.add('hidden');
        armTrigger?.classList.remove('hidden');
    }
}

function onComposerDragOver(event: DragEvent): void {
    const target = event.target;

    if (! (target instanceof Element)) {
        return;
    }

    const zone = target.closest<HTMLElement>('[data-composer-dropzone]');

    if (zone === null || event.dataTransfer === null || ! event.dataTransfer.types.includes('Files')) {
        return;
    }

    event.preventDefault();
    zone.setAttribute('data-composer-dragging', 'true');
}

function onComposerDragLeave(event: DragEvent): void {
    const target = event.target;

    if (! (target instanceof Element)) {
        return;
    }

    const zone = target.closest<HTMLElement>('[data-composer-dropzone]');

    if (zone !== null) {
        zone.removeAttribute('data-composer-dragging');
    }
}

function onComposerDrop(event: DragEvent): void {
    const target = event.target;

    if (! (target instanceof Element)) {
        return;
    }

    const composer = target.closest<HTMLElement>('[data-blog-composer]');
    const zone = target.closest<HTMLElement>('[data-composer-dropzone]');

    if (composer === null || zone === null) {
        return;
    }

    zone.removeAttribute('data-composer-dragging');
    const files = event.dataTransfer?.files;

    if (files === undefined || files.length === 0) {
        return;
    }

    event.preventDefault();
    const input = composer.querySelector<HTMLInputElement>('[data-composer-file-input]');

    if (input === null) {
        return;
    }

    const transfer = new DataTransfer();
    transfer.items.add(files[0]);
    input.files = transfer.files;
    input.dispatchEvent(new Event('change', { bubbles: true }));
}

if (document.documentElement.dataset.blogLivewireScript === undefined) {
    document.documentElement.dataset.blogLivewireScript = 'ready';
    document.addEventListener('click', onCopyClick, true);
    document.addEventListener('click', onComposerActionClick, true);
    document.addEventListener('click', onConfirmToggleClick, true);
    document.addEventListener('dragover', onComposerDragOver);
    document.addEventListener('dragleave', onComposerDragLeave);
    document.addEventListener('drop', onComposerDrop);
}

export {};
