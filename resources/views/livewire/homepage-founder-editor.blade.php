<div>
    <x-filament::section>
        <x-slot name="heading">About Elena · Founder section</x-slot>
        <x-slot name="description">Edit directly in the preview. Switch languages to edit each translation, then publish all changes together.</x-slot>

        <div x-data="{
            uploading: false, saving: false, progress: 0, message: '', failed: false,
            async request(url, method, body = null, retry = false) {
                for (let attempt = 0; ; attempt++) {
                    try {
                        const headers = { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content };
                        if (body && !(body instanceof FormData)) { headers['Content-Type'] = 'application/json'; body = JSON.stringify(body); }
                        const response = await fetch(url, { method, headers, body, credentials: 'same-origin' });
                        const result = await response.json().catch(() => ({}));
                        if (response.ok) return result;
                        const error = new Error(result.message || 'Upload failed (' + response.status + ').');
                        error.retryable = response.status >= 500 || response.status === 429;
                        throw error;
                    } catch (error) {
                        if (!retry || attempt >= 2 || !(error.retryable || error instanceof TypeError)) throw error;
                        await new Promise(resolve => setTimeout(resolve, 600 * (attempt + 1)));
                    }
                }
            },
            async upload(file) {
                if (!file || this.uploading || this.saving) return;
                this.failed = false; this.message = ''; this.progress = 0;
                if (file.size < 1 || file.size > 10485760) { this.failed = true; this.message = 'Choose a photo up to 10 MB.'; return; }
                this.uploading = true;
                const base = this.$el.dataset.uploadUrl.replace(/\/$/, '');
                let id = null;
                try {
                    const state = await this.request(base, 'POST', { name: file.name, size: file.size });
                    id = state.id;
                    let received = 0;
                    while (received < file.size) {
                        const chunk = file.slice(received, received + state.chunk_size);
                        const digest = await crypto.subtle.digest('SHA-256', await chunk.arrayBuffer());
                        const hash = Array.from(new Uint8Array(digest), b => b.toString(16).padStart(2, '0')).join('');
                        const body = new FormData();
                        body.append('chunk', chunk, 'part');
                        body.append('offset', String(received));
                        body.append('sha256', hash);
                        const next = await this.request(base + '/' + id + '/chunk', 'POST', body, true);
                        if (next.received !== received + chunk.size) throw new Error('Invalid upload response. Please retry.');
                        received = next.received;
                        this.progress = Math.round(received / file.size * 100);
                    }
                    this.message = 'Optimizing photo…';
                    const done = await this.request(base + '/' + id + '/complete', 'POST', null, true);
                    await this.$wire.selectPhoto(done.media_id);
                    this.message = 'Photo ready. Publish the section to update the website.';
                } catch (error) {
                    this.failed = true; this.message = error.message || 'Upload failed. Please try again.';
                    if (id) await this.request(base + '/' + id, 'DELETE').catch(() => {});
                } finally {
                    this.uploading = false;
                    this.$refs.photoInput.value = '';
                }
            },
            async publish() {
                if (this.uploading || this.saving) return;
                this.saving = true;
                try { await this.$wire.publish(); } finally { this.saving = false; }
            }
        }" data-upload-url="{{ route('homepage.founder-upload.start') }}" class="founder-editor-shell space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="flex min-w-0 items-center gap-2 text-sm text-gray-500 dark:text-gray-400"><x-lucide-pencil-line class="h-4 w-4 shrink-0" /> Click the text to edit it. Select words to format them.</p>
                <x-filament::button type="button" icon="lucide-check" x-on:click="publish()" x-bind:disabled="uploading || saving" wire:loading.attr="disabled" wire:target="publish">Publish founder section</x-filament::button>
            </div>

            <div class="founder-preview">
                <div class="founder-photo">
                    <img src="{{ $image['url'] }}" alt="Elena Smirnova" wire:key="founder-photo-{{ $photoId ?? 'default' }}">
                    <input type="file" accept="image/jpeg,image/png,image/webp" class="hidden" x-ref="photoInput" x-on:change="upload($event.target.files[0])" aria-label="Choose founder photo">
                    <div class="founder-photo-actions">
                        <button type="button" class="founder-photo-button" x-on:click="$refs.photoInput.click()" x-bind:disabled="uploading || saving">
                            <x-lucide-camera class="h-5 w-5" /> Replace photo
                        </button>
                        @if ($photoId !== null)
                            <button type="button" wire:click="restorePhoto" wire:loading.attr="disabled" x-bind:disabled="uploading || saving" class="founder-photo-button" title="Use the original photo">
                                <x-lucide-rotate-ccw class="h-4 w-4" /> Original
                            </button>
                        @endif
                    </div>
                    <div x-show="uploading" x-cloak class="founder-photo-progress" role="status">
                        <span x-text="progress < 100 ? 'Uploading… ' + progress + '%' : 'Optimizing photo…'"></span>
                        <progress max="100" x-bind:value="progress" class="w-full"></progress>
                    </div>
                </div>

                <div class="founder-copy">
                    <div x-on:paste.capture="if ($event.target.closest('.tiptap')) { $event.preventDefault(); $event.stopPropagation(); document.execCommand('insertText', false, $event.clipboardData.getData('text/plain').slice(0, 900)); } else if ($event.target.closest('.founder-heading')) { $event.preventDefault(); document.execCommand('insertText', false, $event.clipboardData.getData('text/plain').replace(/\s+/g, ' ').slice(0, Math.max(0, 75 - $event.target.value.length + ($event.target.selectionEnd - $event.target.selectionStart)))); }"
                         x-on:drop.capture="if ($event.target.closest('.tiptap')) { $event.preventDefault(); $event.stopPropagation(); }">
                        {{ $this->form }}
                    </div>
                 </div>
            </div>

            <div class="founder-preview-meta">
                <span><x-lucide-image class="h-3.5 w-3.5" /> One photo for all languages</span>
                <span><x-lucide-lock class="h-3.5 w-3.5" /> Story link · Page #6</span>
            </div>

            @if ($errors->any())
                <div role="alert" class="rounded-lg bg-danger-50 p-3 text-sm text-danger-700 dark:bg-danger-950 dark:text-danger-300">{{ $errors->first() }}</div>
            @endif
            <p x-show="message" x-cloak x-text="message" x-bind:class="failed ? 'text-danger-600 dark:text-danger-400' : 'text-gray-500 dark:text-gray-400'" class="text-sm" role="status"></p>
        </div>
    </x-filament::section>
    <x-filament-actions::modals />
</div>
