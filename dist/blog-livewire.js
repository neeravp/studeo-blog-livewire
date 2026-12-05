// resources/js/blog-livewire.ts
var TOOLBAR_SNIPPETS = {
	heading: {
		prefix: "## ",
		suffix: "",
		placeholder: "Section heading",
		block: true
	},
	bold: {
		prefix: "**",
		suffix: "**",
		placeholder: "bold text"
	},
	italic: {
		prefix: "*",
		suffix: "*",
		placeholder: "italic text"
	},
	underline: {
		prefix: "++",
		suffix: "++",
		placeholder: "underlined text"
	},
	strike: {
		prefix: "~~",
		suffix: "~~",
		placeholder: "strikethrough text"
	},
	code: {
		prefix: "`",
		suffix: "`",
		placeholder: "code"
	},
	"code-block": {
		prefix: "```php\n",
		suffix: "\n```",
		placeholder: "// code snippet",
		block: true
	},
	quote: {
		prefix: "> ",
		suffix: "",
		placeholder: "Quoted insight",
		block: true
	},
	ul: {
		prefix: "- ",
		suffix: "",
		placeholder: "List item",
		block: true
	},
	ol: {
		prefix: "1. ",
		suffix: "",
		placeholder: "Ordered item",
		block: true
	},
	table: {
		prefix: "| Column A | Column B |\n| --- | --- |\n| ",
		suffix: " | Value |",
		placeholder: "Item",
		block: true
	},
	link: {
		prefix: "[",
		suffix: "](https://example.com)",
		placeholder: "link text"
	}
};
function fallbackCopyText(text, source) {
	if (source instanceof HTMLInputElement || source instanceof HTMLTextAreaElement) {
		source.focus();
		source.select();
		try {
			if (document.execCommand("copy")) return true;
		} catch {}
	}
	const textarea = document.createElement("textarea");
	textarea.value = text;
	textarea.setAttribute("readonly", "");
	textarea.style.position = "fixed";
	textarea.style.top = "-9999px";
	textarea.style.opacity = "0";
	document.body.appendChild(textarea);
	textarea.select();
	let copied = false;
	try {
		copied = document.execCommand("copy");
	} catch {
		copied = false;
	} finally {
		document.body.removeChild(textarea);
	}
	if (!copied && (source instanceof HTMLInputElement || source instanceof HTMLTextAreaElement)) {
		source.focus();
		source.select();
	}
	return copied;
}
var copyTimers = /* @__PURE__ */ new WeakMap();
function markCopied(trigger) {
	const existingTimer = copyTimers.get(trigger);
	if (existingTimer !== void 0) window.clearTimeout(existingTimer);
	const copiedLabel = trigger.dataset.blogCopiedLabel;
	if (copiedLabel !== void 0 && copiedLabel !== "") {
		if (trigger.dataset.blogOriginalAriaLabel === void 0) trigger.dataset.blogOriginalAriaLabel = trigger.getAttribute("aria-label") ?? "";
		if (trigger.dataset.blogOriginalTitle === void 0) trigger.dataset.blogOriginalTitle = trigger.getAttribute("title") ?? "";
		trigger.setAttribute("aria-label", copiedLabel);
		trigger.setAttribute("title", copiedLabel);
	}
	trigger.setAttribute("data-blog-copied", "true");
	trigger.setAttribute("data-blog-copy-state", "copied");
	const timer = window.setTimeout(() => {
		trigger.removeAttribute("data-blog-copied");
		trigger.removeAttribute("data-blog-copy-state");
		if (trigger.dataset.blogOriginalAriaLabel !== void 0) trigger.setAttribute("aria-label", trigger.dataset.blogOriginalAriaLabel);
		if (trigger.dataset.blogOriginalTitle !== void 0) trigger.setAttribute("title", trigger.dataset.blogOriginalTitle);
		copyTimers.delete(trigger);
	}, 2e3);
	copyTimers.set(trigger, timer);
}
function markFallbackSelected(trigger) {
	trigger.setAttribute("data-blog-copy-state", "selected");
	window.setTimeout(() => {
		trigger.removeAttribute("data-blog-copy-state");
	}, 2e3);
}
function resolveCopySource(trigger) {
	const selector = trigger.dataset.blogCopy ?? "";
	return selector !== "" ? document.querySelector(selector) : null;
}
function resolveCopyText(trigger, source) {
	if (source instanceof HTMLInputElement || source instanceof HTMLTextAreaElement) return source.value.trim();
	return source?.textContent?.trim() ?? trigger.dataset.blogCopyValue ?? "";
}
function applySnippetToTextarea(textarea, spec) {
	const start = textarea.selectionStart ?? textarea.value.length;
	const end = textarea.selectionEnd ?? start;
	const selected = textarea.value.slice(start, end);
	const content = selected !== "" ? selected : spec.placeholder;
	const insertionPrefix = (spec.block === true && start > 0 && textarea.value[start - 1] !== "\n" ? "\n" : "") + spec.prefix;
	const nextValue = textarea.value.slice(0, start) + insertionPrefix + content + spec.suffix + textarea.value.slice(end);
	const cursorStart = start + insertionPrefix.length;
	const cursorEnd = cursorStart + content.length;
	textarea.value = nextValue;
	textarea.focus();
	textarea.setSelectionRange(cursorStart, cursorEnd);
	textarea.dispatchEvent(new Event("input", { bubbles: true }));
	textarea.dispatchEvent(new Event("change", { bubbles: true }));
}
function onCopyClick(event) {
	const target = event.target;
	if (!(target instanceof Element)) return;
	const trigger = target.closest("[data-blog-copy]");
	if (trigger === null) return;
	const source = resolveCopySource(trigger);
	const text = resolveCopyText(trigger, source);
	if (text === "") return;
	if (source instanceof HTMLInputElement || source instanceof HTMLTextAreaElement) {
		source.focus();
		source.select();
	}
	if (navigator.clipboard !== void 0 && typeof navigator.clipboard.writeText === "function") {
		navigator.clipboard.writeText(text).then(() => {
			markCopied(trigger);
		}, () => {
			if (fallbackCopyText(text, source)) markCopied(trigger);
			else markFallbackSelected(trigger);
		});
		return;
	}
	if (fallbackCopyText(text, source)) markCopied(trigger);
	else markFallbackSelected(trigger);
}
function onComposerActionClick(event) {
	const target = event.target;
	if (!(target instanceof Element)) return;
	const composer = target.closest("[data-blog-composer]");
	if (composer === null) return;
	if (target.closest("[data-composer-upload-trigger]") !== null) {
		composer.querySelector("[data-composer-file-input]")?.click();
		return;
	}
	const actionBtn = target.closest("[data-composer-action]");
	if (actionBtn === null) return;
	const spec = TOOLBAR_SNIPPETS[actionBtn.dataset.composerAction ?? ""];
	const textarea = composer.querySelector("[data-composer-textarea]");
	if (spec !== void 0 && textarea !== null) applySnippetToTextarea(textarea, spec);
}
function onConfirmToggleClick(event) {
	const target = event.target;
	if (!(target instanceof Element)) return;
	const group = target.closest("[data-blog-confirm-group]");
	if (group === null) return;
	const armButton = target.closest("[data-blog-confirm-arm]");
	const cancelButton = target.closest("[data-blog-confirm-cancel]");
	const panel = group.querySelector("[data-blog-confirm-panel]");
	const armTrigger = group.querySelector("[data-blog-confirm-arm]");
	if (armButton !== null && panel !== null) {
		panel.classList.remove("hidden");
		armTrigger?.classList.add("hidden");
	} else if (cancelButton !== null && panel !== null) {
		panel.classList.add("hidden");
		armTrigger?.classList.remove("hidden");
	}
}
function onComposerDragOver(event) {
	const target = event.target;
	if (!(target instanceof Element)) return;
	const zone = target.closest("[data-composer-dropzone]");
	if (zone === null || event.dataTransfer === null || !event.dataTransfer.types.includes("Files")) return;
	event.preventDefault();
	zone.setAttribute("data-composer-dragging", "true");
}
function onComposerDragLeave(event) {
	const target = event.target;
	if (!(target instanceof Element)) return;
	const zone = target.closest("[data-composer-dropzone]");
	if (zone !== null) zone.removeAttribute("data-composer-dragging");
}
function onComposerDrop(event) {
	const target = event.target;
	if (!(target instanceof Element)) return;
	const composer = target.closest("[data-blog-composer]");
	const zone = target.closest("[data-composer-dropzone]");
	if (composer === null || zone === null) return;
	zone.removeAttribute("data-composer-dragging");
	const files = event.dataTransfer?.files;
	if (files === void 0 || files.length === 0) return;
	event.preventDefault();
	const input = composer.querySelector("[data-composer-file-input]");
	if (input === null) return;
	const transfer = new DataTransfer();
	transfer.items.add(files[0]);
	input.files = transfer.files;
	input.dispatchEvent(new Event("change", { bubbles: true }));
}
if (document.documentElement.dataset.blogLivewireScript === void 0) {
	document.documentElement.dataset.blogLivewireScript = "ready";
	document.addEventListener("click", onCopyClick, true);
	document.addEventListener("click", onComposerActionClick, true);
	document.addEventListener("click", onConfirmToggleClick, true);
	document.addEventListener("dragover", onComposerDragOver);
	document.addEventListener("dragleave", onComposerDragLeave);
	document.addEventListener("drop", onComposerDrop);
}
