<div>
    @if ($open)
        @php
            $reasonOptions = [];

            foreach ($reasons as $reasonKey => $reasonLabel) {
                $reasonOptions[] = ['value' => $reasonKey, 'label' => $reasonLabel];
            }
        @endphp
        <div
            wire:keydown.escape.window="closeFlag"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
        >
            <div
                wire:click="closeFlag"
                aria-hidden="true"
                class="fixed inset-0 bg-black/55 backdrop-blur-xs"
            ></div>

            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="blog-flag-dialog-title"
                data-blog-flag-dialog
                class="relative z-10 w-full max-w-md rounded-(--blog-radius-container) border border-(--blog-border) bg-(--blog-surface) p-5 sm:p-6 shadow-xl space-y-4"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="space-y-1">
                        <x-studeo::heading :level="2" size="lg" id="blog-flag-dialog-title">
                            {{ __('blog-livewire::blog.flag.title') }}
                        </x-studeo::heading>
                        <p class="text-xs text-(--blog-muted)">{{ __('blog-livewire::blog.flag.description') }}</p>
                    </div>
                    <x-studeo::button
                        type="button"
                        variant="ghost"
                        size="sm"
                        wire:click="closeFlag"
                        data-blog-flag-close
                        :aria-label="__('blog-livewire::blog.flag.close')"
                    >
                        ✕
                    </x-studeo::button>
                </div>

                @if ($formError !== null)
                    <x-studeo::alert variant="danger" data-blog-flag-error>{{ $formError }}</x-studeo::alert>
                @endif

                <form wire:submit="submitFlag" class="space-y-4">
                    <x-studeo::select
                        id="blog-flag-reason"
                        wire:model="reason"
                        data-blog-flag-reason
                        :label="__('blog-livewire::blog.flag.reason_label')"
                        :options="$reasonOptions"
                        :value="$reason"
                        :error="$errors->first('reason')"
                    />

                    <div class="space-y-1.5">
                        <label for="blog-flag-notes" class="block text-sm font-medium text-(--blog-text)">
                            {{ __('blog-livewire::blog.flag.notes_label') }}
                        </label>
                        <textarea
                            id="blog-flag-notes"
                            wire:model="notes"
                            rows="3"
                            data-blog-flag-notes
                            placeholder="{{ __('blog-livewire::blog.flag.notes_placeholder') }}"
                            class="w-full rounded-(--blog-radius-control) border border-(--blog-border) bg-(--blog-surface) p-2.5 text-sm text-(--blog-text) placeholder:text-(--blog-muted) focus:border-(--blog-accent) focus:outline-none"
                        ></textarea>
                        @error('notes')
                            <p class="text-xs font-medium text-(--blog-danger)">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-wrap justify-end gap-2 border-t border-(--blog-border) pt-3">
                        <x-studeo::button type="button" variant="secondary" size="sm" wire:click="closeFlag">
                            {{ __('blog-livewire::blog.flag.cancel') }}
                        </x-studeo::button>
                        <x-studeo::button type="submit" variant="danger" size="sm" data-blog-flag-submit>
                            {{ __('blog-livewire::blog.flag.submit') }}
                        </x-studeo::button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
