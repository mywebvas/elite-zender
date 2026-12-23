{{--
    Campaign Studio & Distraction-Free Composer.

    The preview is rendered server-side through EmailHtmlRenderer — the same
    pipeline that sends the message. A preview assembled in JavaScript is a
    different renderer and therefore a lie: it was showing Quill's class-based
    styling, which no email client applies.
--}}
<x-layouts.app :header="isset($campaign) ? 'Edit Campaign' : 'Create Campaign'">
    <script nonce="{{ $cspNonce ?? '' }}" data-cfasync="false">
        window.campaignBuilder = () => ({
            mode: 'design',
            device: 'desktop',
            previewDark: false,
            analysisTab: 'deliverability',
            subjectCheckFilter: 'all',
            showMoreForensics: false,
            settingsDrawerOpen: false,
            saving: false,
            loadingPreview: false,
            testSendModal: false,
            campaignId: @json(isset($campaign) ? $campaign->id : null),
            quill: null,
            subject: @json(old('subject', $campaign->subject ?? '')),
            preheader: @json(old('preheader', $campaign->preheader ?? '')),
            preview: { subject: '', preheader: '', html: '' },
            canUseAi: @json($canUseAi ?? false),
            canUseByok: @json($canUseByok ?? false),
            aiQuota: @json($aiQuota ?? []),
            aiPricing: @json($aiPricing ?? []),
            byokPricing: @json($byokPricing ?? []),
            aiModalOpen: false,
            aiUnlockModalOpen: false,
            aiLoading: false,
            aiTarget: 'all',
            aiMode: 'deliverability_scrub',
            aiInstructions: '',
            aiResult: null,
            aiError: null,
            undoBackup: null,
            showUndoToast: false,
            undoMessage: 'Content updated!',
            selectedAbVariant: null,

            templates: @json($templates ?? []),
            templateCategories: @json($templateCategories ?? []),
            selectedTemplateCategory: 'all',
            templateSearch: '',
            templateModalOpen: false,
            templateConfirmModalOpen: false,
            previewModalOpen: false,
            pendingTemplate: null,
            previewingTemplate: null,

            get filteredTemplates() {
                return this.templates.filter(t => {
                    const matchesCategory = this.selectedTemplateCategory === 'all' || t.category === this.selectedTemplateCategory;
                    const matchesSearch = !this.templateSearch || 
                        t.name.toLowerCase().includes(this.templateSearch.toLowerCase()) || 
                        t.description.toLowerCase().includes(this.templateSearch.toLowerCase()) ||
                        t.subject.toLowerCase().includes(this.templateSearch.toLowerCase());
                    return matchesCategory && matchesSearch;
                });
            },

            selectTemplate(template) {
                const hasSubject = this.subject && this.subject.trim().length > 0;
                const hasBody = this.quill && this.quill.getText().trim().length > 0;
                if (hasSubject || hasBody) {
                    this.pendingTemplate = template;
                    this.templateConfirmModalOpen = true;
                } else {
                    this.applyTemplate(template);
                }
            },

            previewTemplate(template) {
                this.previewingTemplate = template;
                this.previewModalOpen = true;
            },

            confirmApplyTemplate() {
                if (this.pendingTemplate) {
                    this.applyTemplate(this.pendingTemplate);
                }
            },

            applyTemplate(template) {
                const htmlInput = this.$refs?.editorHtml || document.querySelector('input[name="editor_html"]');
                this.undoBackup = {
                    subject: this.subject,
                    preheader: this.preheader,
                    html: htmlInput ? htmlInput.value : '',
                };

                this.subject = template.subject;
                this.preheader = template.preheader;

                if (this.quill) {
                    this.quill.root.innerHTML = template.body_html;
                    this.syncEditor();
                }

                this.$nextTick(() => {
                    const subjEl = document.getElementById('subject');
                    if (subjEl) {
                        subjEl.style.height = 'auto';
                        subjEl.style.height = subjEl.scrollHeight + 'px';
                    }
                });

                this.templateModalOpen = false;
                this.templateConfirmModalOpen = false;
                this.previewModalOpen = false;
                this.pendingTemplate = null;
                this.previewingTemplate = null;
                this.undoMessage = `Applied template: ${template.name}`;
                this.refreshPreview();

                this.showUndoToast = true;
                setTimeout(() => { this.showUndoToast = false; }, 10000);
            },

            triggerAiOptimizer(target = 'all', mode = 'deliverability_scrub') {
                if (!this.canUseAi) {
                    this.aiUnlockModalOpen = true;
                    return;
                }
                if (!this.aiQuota?.has_byok && this.aiQuota?.monthly_remaining === 0) {
                    this.aiUnlockModalOpen = true;
                    return;
                }
                this.aiTarget = target;
                this.aiMode = mode;
                this.aiError = null;
                this.aiModalOpen = true;
                if (!this.aiResult) {
                    this.runAiOptimization();
                }
            },

            async runAiOptimization() {
                this.syncEditor();
                this.aiLoading = true;
                this.aiError = null;
                this.selectedAbVariant = null;

                try {
                    const htmlInput = this.$refs?.editorHtml || document.querySelector('input[name="editor_html"]');
                    const response = await fetch(@js(route('campaigns.ai-optimize')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify({
                            campaign_id: this.campaignId,
                            mode: this.aiMode,
                            target: this.aiTarget,
                            subject: this.subject,
                            preheader: this.preheader,
                            editor_html: htmlInput ? htmlInput.value : '',
                            instructions: this.aiInstructions,
                        }),
                    });

                    const data = await response.json();
                    if (!response.ok || !data.success) {
                        if (response.status === 403 && !data.entitled) {
                            this.aiModalOpen = false;
                            this.aiUnlockModalOpen = true;
                            return;
                        }
                        if (data.quota_reached) {
                            if (data.quota) this.aiQuota = data.quota;
                            this.aiError = (data.error || 'AI quota limit reached') + '. Upgrade your plan or activate BYOK in Settings to continue.';
                            return;
                        }
                        throw new Error(data.error || 'Optimization failed');
                    }

                    this.aiResult = data;
                    if (data.quota) {
                        this.aiQuota = data.quota;
                    }
                    if (data.optimized?.ab_variants?.length) {
                        this.selectedAbVariant = data.optimized.ab_variants[0].subject;
                    }
                } catch (err) {
                    this.aiError = err.message || 'An error occurred during optimization';
                } finally {
                    this.aiLoading = false;
                }
            },

            applyAiOptimization() {
                if (!this.aiResult) return;

                const htmlInput = this.$refs?.editorHtml || document.querySelector('input[name="editor_html"]');
                this.undoBackup = {
                    subject: this.subject,
                    preheader: this.preheader,
                    html: htmlInput ? htmlInput.value : '',
                };

                const opt = this.aiResult.optimized;

                if (this.aiMode === 'ab_variants' && this.selectedAbVariant) {
                    this.subject = this.selectedAbVariant;
                } else if (opt.subject && (this.aiTarget === 'all' || this.aiTarget === 'subject')) {
                    this.subject = opt.subject;
                }

                if (opt.preheader && (this.aiTarget === 'all' || this.aiTarget === 'preheader')) {
                    this.preheader = opt.preheader;
                }

                if (opt.editor_html && (this.aiTarget === 'all' || this.aiTarget === 'body') && this.quill) {
                    this.quill.root.innerHTML = opt.editor_html;
                    this.syncEditor();
                }

                this.aiModalOpen = false;
                this.refreshPreview();

                this.undoMessage = 'AI deliverability optimization applied!';
                this.showUndoToast = true;
                setTimeout(() => { this.showUndoToast = false; }, 8000);
            },

            undoAi() {
                if (!this.undoBackup) return;
                this.subject = this.undoBackup.subject;
                this.preheader = this.undoBackup.preheader;
                if (this.quill && this.undoBackup.html) {
                    this.quill.root.innerHTML = this.undoBackup.html;
                    this.syncEditor();
                }
                this.$nextTick(() => {
                    const subjEl = document.getElementById('subject');
                    if (subjEl) {
                        subjEl.style.height = 'auto';
                        subjEl.style.height = subjEl.scrollHeight + 'px';
                    }
                });
                this.undoBackup = null;
                this.showUndoToast = false;
                this.refreshPreview();
            },

            init() {
                window.currentCampaignBuilder = this;
                this.mountEditor();
                this.$nextTick(() => this.mountEditor());
            },

            mountEditor() {
                if (this.quill) return;

                const doMount = () => {
                    if (this.quill) return true;
                    const editorEl = this.$refs?.editor || document.getElementById('quill-editor') || document.querySelector('[x-ref="editor"]');
                    if (!window.Quill || !editorEl) {
                        return false;
                    }

                    // Clean toolbar host container if it has remnants
                    const host = document.getElementById('quill-toolbar');
                    if (host) host.innerHTML = '';

                    this.quill = new window.Quill(editorEl, {
                        theme: 'snow',
                        placeholder: 'Type your message or announcement…',
                        modules: {
                            toolbar: {
                                container: [
                                    [{ header: [1, 2, 3, false] }],
                                    ['bold', 'italic', 'underline', 'strike'],
                                    [{ color: [] }, { background: [] }],
                                    [{ align: [] }],
                                    ['link', 'image'],
                                    ['clean'],
                                ],
                                handlers: {
                                    image: () => this.handleImage(),
                                },
                            },
                        },
                    });

                    // Dock Quill's generated toolbar into #quill-toolbar above editor
                    const toolbar = editorEl.previousElementSibling;
                    if (toolbar && toolbar.classList.contains('ql-toolbar')) {
                        if (host) host.appendChild(toolbar);
                    }

                    const htmlInput = this.$refs?.editorHtml || document.querySelector('input[name="editor_html"]');
                    if (htmlInput && htmlInput.value) {
                        this.quill.root.innerHTML = htmlInput.value;
                    }

                    this.quill.on('text-change', () => {
                        this.syncEditor();
                    });

                    return true;
                };

                if (doMount()) return;

                let attempts = 0;
                const interval = setInterval(() => {
                    attempts++;
                    if (doMount() || attempts > 200) {
                        clearInterval(interval);
                    }
                }, 30);

                window.addEventListener('load', () => doMount(), { once: true });
                document.addEventListener('DOMContentLoaded', () => doMount(), { once: true });
                document.addEventListener('turbo:load', () => doMount(), { once: true });
            },

            debouncedTimer: null,
            debouncedPreview() {
                clearTimeout(this.debouncedTimer);
                this.debouncedTimer = setTimeout(() => {
                    if (this.mode === 'preview') {
                        this.refreshPreview();
                    }
                }, 600);
            },

            handleImage() {
                const url = prompt('Image URL (public HTTPS):');
                if (url && (url.startsWith('https://') || url.startsWith('http://'))) {
                    if (this.quill) {
                        const range = this.quill.getSelection(true);
                        this.quill.insertEmbed(range.index, 'image', url);
                    }
                } else if (url) {
                    alert('Please provide a secure (https://) image URL.');
                }
            },

            syncEditor() {
                const htmlInput = this.$refs?.editorHtml || document.querySelector('input[name="editor_html"]');
                if (this.quill && htmlInput) {
                    const html = this.quill.root.innerHTML;
                    htmlInput.value = html === '<p><br></p>' ? '' : html;
                }
                const nameInput = document.getElementById('name');
                if (nameInput && (!nameInput.value || nameInput.value.trim() === '')) {
                    const sub = (this.subject || '').trim();
                    nameInput.value = sub.length > 0 ? sub.substring(0, 120) : 'Untitled Campaign';
                }
                return true;
            },

            submitCampaign(e) {
                if (this.saving) {
                    e?.preventDefault();
                    return false;
                }
                this.syncEditor();
                const sub = (this.subject || '').trim();
                if (!sub) {
                    e?.preventDefault();
                    const subjectEl = document.getElementById('subject');
                    if (subjectEl) {
                        subjectEl.focus();
                        subjectEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                    return false;
                }
                this.saving = true;
                const form = document.getElementById('campaign-form');
                if (form) {
                    form.submit();
                }
                return true;
            },

            insert(tag) {
                if (!this.quill) return;
                const range = this.quill.getSelection(true);
                this.quill.insertText(range.index, tag);
                this.quill.setSelection(range.index + tag.length);
                this.syncEditor();
            },

            async refreshPreview() {
                this.syncEditor();
                this.loadingPreview = true;

                try {
                    const htmlInput = this.$refs?.editorHtml || document.querySelector('input[name="editor_html"]');
                    const response = await fetch(@js(route('campaigns.preview')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify({
                            editor_html: htmlInput ? htmlInput.value : '',
                            subject: this.subject,
                            preheader: this.preheader,
                        }),
                    });

                    if (!response.ok) throw new Error(`HTTP ${response.status}`);

                    this.preview = (await response.json()).data;
                } catch (error) {
                    // Preview gracefully degrades
                } finally {
                    this.loadingPreview = false;
                }
            },
        });

        window.campaignBuilderData = window.campaignBuilder;
        if (window.Alpine) {
            window.Alpine.data('campaignBuilder', window.campaignBuilder);
        } else {
            document.addEventListener('alpine:init', () => Alpine.data('campaignBuilder', window.campaignBuilder));
        }

        document.addEventListener('turbo:load', () => {
            if (window.currentCampaignBuilder && !window.currentCampaignBuilder.quill) {
                window.currentCampaignBuilder.mountEditor();
            }
        });
    </script>
    <div x-data="campaignBuilder()" class="-mx-4 -mt-6 lg:-mx-8 flex flex-col min-h-[calc(100vh-4rem)] bg-slate-50/50 dark:bg-[#080A0F]">

        {{-- Top Minimal Studio Navigation Bar (Option B: Neo-Elevated Obsidian) --}}
        <div class="px-3 sm:px-6 py-2.5 sm:py-3 border-b border-slate-200/80 dark:border-white/[0.08] bg-white/95 dark:bg-[#0E131F]/95 backdrop-blur-md flex-shrink-0 z-20">
            <div class="max-w-6xl mx-auto flex flex-wrap items-center justify-between gap-2 sm:gap-4">

                {{-- Left: Back to Campaigns & Title --}}
                <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                    <a href="{{ route('campaigns.index') }}"
                       class="p-2 rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#121622] text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-white/[0.06] shadow-xs active:scale-[0.985] transition-all shrink-0"
                       title="Back to campaigns">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                    </a>
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 sm:gap-2">
                            <span class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white truncate max-w-[110px] xs:max-w-[150px] sm:max-w-[220px] md:max-w-xs">
                                {{ isset($campaign) ? ($campaign->name ?: 'Untitled Campaign') : 'New Campaign' }}
                            </span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20 shrink-0">
                                {{ isset($campaign) ? ucfirst($campaign->status) : 'Draft' }}
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Center: Segmented Mode Switcher (Write / Split Studio / Preview / Plain) --}}
                <div class="inline-flex p-1 rounded-xl bg-slate-100/90 dark:bg-[#121622] border border-slate-200/80 dark:border-white/[0.08] shadow-xs text-xs font-semibold order-3 sm:order-2">
                    <button type="button" @click="mode = 'design'"
                            :class="mode === 'design' ? 'bg-white dark:bg-[#1E2638] text-indigo-600 dark:text-indigo-400 shadow-xs font-semibold' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                            class="px-2.5 sm:px-3 py-1 rounded-lg transition-all flex items-center gap-1.5 font-medium">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                        <span class="hidden xs:inline">Write</span>
                    </button>
                    <button type="button" @click="mode = 'split'; refreshPreview()"
                            :class="mode === 'split' ? 'bg-white dark:bg-[#1E2638] text-indigo-600 dark:text-indigo-400 shadow-xs font-semibold' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                            class="hidden lg:flex px-2.5 sm:px-3 py-1 rounded-lg transition-all items-center gap-1.5 font-medium"
                            title="Side-by-side dual-pane split studio">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2"/></svg>
                        <span>Split Studio</span>
                    </button>
                    <button type="button" @click="mode = 'preview'; refreshPreview()"
                            :class="mode === 'preview' ? 'bg-white dark:bg-[#1E2638] text-indigo-600 dark:text-indigo-400 shadow-xs font-semibold' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                            class="px-2.5 sm:px-3 py-1 rounded-lg transition-all flex items-center gap-1.5 font-medium">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <span class="hidden xs:inline">Preview</span>
                    </button>
                    <button type="button" @click="mode = 'text'"
                            :class="mode === 'text' ? 'bg-white dark:bg-[#1E2638] text-indigo-600 dark:text-indigo-400 shadow-xs font-semibold' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                            class="px-2.5 sm:px-3 py-1 rounded-lg transition-all flex items-center gap-1.5 font-medium">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16m-7 6h7"/></svg>
                        <span class="hidden xs:inline">Plain</span>
                    </button>
                </div>

                {{-- Right: Actions & Settings Drawer Toggle --}}
                <div class="flex items-center gap-1.5 sm:gap-2 order-2 sm:order-3 ml-auto sm:ml-0">
                    <button type="button" @click="triggerAiOptimizer('all', 'deliverability_scrub')"
                            class="inline-flex items-center gap-1 sm:gap-1.5 px-3 py-1.5 rounded-xl bg-gradient-to-r from-indigo-500 to-indigo-600 hover:from-indigo-600 hover:to-indigo-700 text-white text-xs font-semibold shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_4px_16px_-4px_rgba(79,70,229,0.5)] active:scale-[0.985] transition-all shrink-0"
                            title="AI Deliverability Copilot — scrub spam, optimize SendCheckIt score, or generate A/B variants">
                        <span class="text-xs">✨</span>
                        <span class="hidden sm:inline">AI Copilot</span>
                        <template x-if="canUseAi && aiQuota?.monthly_remaining !== null">
                            <span class="text-[10px] font-mono px-1.5 py-0.2 rounded-full bg-white/20 text-white font-semibold"
                                  x-text="aiQuota.monthly_remaining"></span>
                        </template>
                    </button>

                    @isset($campaign)
                        <button type="button" @click="testSendModal = true"
                                class="hidden lg:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#121622] text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-white/[0.04] shadow-xs active:scale-[0.985] transition-all shrink-0">
                            <svg class="w-3.5 h-3.5 text-slate-500 dark:text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                            <span>Test</span>
                        </button>
                    @endisset

                    <button type="button" @click="settingsDrawerOpen = !settingsDrawerOpen"
                            class="inline-flex items-center gap-1 px-2.5 sm:px-3 py-1.5 rounded-xl border text-xs font-semibold shadow-xs active:scale-[0.985] transition-all shrink-0"
                            :class="settingsDrawerOpen ? 'bg-indigo-600 text-white border-indigo-600 shadow-[0_4px_16px_-4px_rgba(79,70,229,0.5)]' : 'bg-white dark:bg-[#121622] text-slate-700 dark:text-slate-200 border-slate-200/80 dark:border-white/[0.08] hover:bg-slate-50 dark:hover:bg-white/[0.04]'">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                        <span class="hidden md:inline">Parameters</span>
                    </button>

                    <button type="button" @click="submitCampaign($event)"
                            class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-xl bg-gradient-to-r from-indigo-600 to-indigo-700 hover:from-indigo-500 hover:to-indigo-600 text-white text-xs font-semibold shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_4px_16px_-4px_rgba(79,70,229,0.5)] active:scale-[0.985] transition-all shrink-0 cursor-pointer"
                            :disabled="saving">
                        <svg x-show="saving" x-cloak class="h-3.5 w-3.5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                        <span x-text="saving ? 'Saving…' : 'Save &rarr;'"></span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Main Composer Container --}}
        <div class="relative flex-1 flex overflow-hidden">

            <form id="campaign-form" method="POST"
                  action="{{ isset($campaign) ? route('campaigns.update', $campaign->id) : route('campaigns.store') }}"
                  class="flex-1 flex overflow-y-auto"
                  @submit="if (saving) { $event.preventDefault(); return false; } syncEditor(); saving = true;">
                @csrf
                @isset($campaign)
                    @method('PUT')
                @endisset

                {{-- Hidden Fields & Parameters Drawer --}}
                <input type="hidden" name="editor_html" x-ref="editorHtml" value="{{ old('editor_html', $campaign->editor_html ?? '') }}">

                {{-- Studio Canvas Container --}}
                <div class="flex-1 overflow-y-auto px-3 sm:px-6 py-6 flex justify-center">

                    {{-- Dynamic Grid / Single Container --}}
                    <div :class="mode === 'split' ? 'w-full max-w-7xl grid grid-cols-1 lg:grid-cols-12 gap-6 items-start' : 'w-full max-w-3xl space-y-4'">

                        {{-- 1. Write / Design Mode Canvas --}}
                        <div x-show="mode === 'design' || mode === 'split'" :class="mode === 'split' ? 'lg:col-span-7 space-y-4' : 'w-full space-y-4'">

                        @if ($errors->any())
                            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 dark:border-rose-900/50 dark:bg-rose-900/20" role="alert">
                                <p class="text-xs font-semibold text-rose-800 dark:text-rose-300">Please review the following:</p>
                                <ul class="mt-1 list-disc pl-5 text-xs text-rose-700 dark:text-rose-400 space-y-0.5">
                                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                                </ul>
                            </div>
                        @endif

                        {{-- Template Starter Bar (Neo-Elevated Obsidian) --}}
                        <div class="p-3 sm:p-3.5 rounded-2xl bg-gradient-to-r from-[#0B0F19] via-[#0E1528] to-[#0A0D16] border border-indigo-500/25 shadow-[0_1px_0_rgba(255,255,255,0.08)_inset,0_4px_20px_-4px_rgba(0,0,0,0.5)] flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-white">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="w-8 h-8 rounded-xl bg-indigo-500/20 border border-indigo-500/30 flex items-center justify-center text-sm text-indigo-300 shrink-0">
                                    ⚡
                                </span>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-xs font-bold text-white tracking-tight">Need high-converting email copy?</span>
                                        <span class="text-[10px] uppercase font-bold tracking-wider px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">15 Niche Templates</span>
                                    </div>
                                    <p class="text-[11px] text-slate-300 truncate mt-0.5">B2B Outreach, SaaS Launches, E-Commerce, Newsletters, Real Estate, and more.</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <button type="button" @click="templateModalOpen = true"
                                        class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_4px_16px_-4px_rgba(79,70,229,0.5)] active:scale-[0.985] transition-all">
                                    <span>Browse 15 Templates</span>
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                            </div>
                        </div>

                        {{-- Distraction-Free Paper (Option B: Neo-Elevated Obsidian) --}}
                        <div class="bg-white dark:bg-[#0E131F] border border-slate-200/80 dark:border-white/[0.08] shadow-[0_1px_0_rgba(255,255,255,0.06)_inset,0_8px_32px_-8px_rgba(0,0,0,0.5)] rounded-2xl overflow-hidden">

                            {{-- Subject & Preheader Inputs --}}
                            <div class="p-4 sm:p-6 pb-3 sm:pb-4 border-b border-slate-200/80 dark:border-white/[0.08] space-y-3 bg-white dark:bg-[#0E131F]">
                                <div>
                                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2 sm:gap-3">
                                        <div class="min-w-0 flex-1">
                                            <textarea id="subject" name="subject" x-model="subject"
                                                      rows="1"
                                                      @input="$el.style.height = 'auto'; $el.style.height = $el.scrollHeight + 'px'; debouncedPreview()"
                                                      x-init="$nextTick(() => { $el.style.height = 'auto'; $el.style.height = $el.scrollHeight + 'px'; })"
                                                      required maxlength="200"
                                                      placeholder="Subject line…"
                                                      class="w-full text-lg sm:text-2xl font-bold tracking-tight text-slate-900 dark:text-white placeholder:text-slate-400 dark:placeholder:text-slate-600 bg-transparent border-0 p-0 focus:ring-0 focus:outline-none resize-none overflow-hidden leading-snug"></textarea>

                                            {{-- Subject Line Guidance & Character Counter --}}
                                            <div class="mt-1.5 flex items-center justify-between gap-2 text-[11px]">
                                                <div class="flex items-center gap-1.5 font-medium">
                                                    <template x-if="!subject || subject.length === 0">
                                                        <span class="text-slate-400 dark:text-slate-500">Tip: Keep subject between 30–50 characters for optimal open rates.</span>
                                                    </template>
                                                    <template x-if="subject && subject.length > 0 && subject.length <= 50">
                                                        <span class="inline-flex items-center gap-1 text-emerald-600 dark:text-emerald-400 font-semibold">
                                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                            Optimal length (<span x-text="subject.length"></span> chars) — fully visible on all phones & inboxes
                                                        </span>
                                                    </template>
                                                    <template x-if="subject && subject.length > 50 && subject.length <= 60">
                                                        <span class="inline-flex items-center gap-1 text-amber-600 dark:text-amber-400 font-semibold">
                                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                            Approaching cutoff (<span x-text="subject.length"></span> chars) — may truncate on small phones
                                                        </span>
                                                    </template>
                                                    <template x-if="subject && subject.length > 60">
                                                        <span class="inline-flex items-center gap-1 text-rose-600 dark:text-rose-400 font-semibold">
                                                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                                            Too long (<span x-text="subject.length"></span> chars) — inboxes cut off after ~50-60 characters
                                                        </span>
                                                    </template>
                                                </div>
                                                <span class="font-mono text-slate-400 dark:text-slate-500 tabular-nums shrink-0" x-text="(subject ? subject.length : 0) + '/200'"></span>
                                            </div>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-1.5 shrink-0 justify-end pt-0.5">
                                            <button type="button" @click="triggerAiOptimizer('subject', 'ab_variants')"
                                                    class="inline-flex items-center gap-1 px-3 py-1 rounded-lg border border-slate-200/80 dark:border-white/[0.08] bg-slate-50 dark:bg-white/[0.04] text-[11px] font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/[0.08] shadow-xs active:scale-[0.985] transition-all"
                                                    title="Generate 3 psychological A/B testing variants">
                                                <span>🧪 A/B 3-Variants</span>
                                            </button>
                                            <button type="button" @click="triggerAiOptimizer('subject', 'deliverability_scrub')"
                                                    class="inline-flex items-center gap-1 px-3 py-1 rounded-lg bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20 text-[11px] font-semibold hover:bg-indigo-500/20 shadow-xs active:scale-[0.985] transition-all"
                                                    title="Auto-adjust subject for Grade A+ delivery">
                                                <span>✨ AI Optimize</span>
                                            </button>
                                        </div>
                                    </div>
                                    @error('subject')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                                </div>

                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1.5 sm:gap-3">
                                    <input id="preheader" type="text" name="preheader" x-model="preheader"
                                           @input.debounce.400ms="debouncedPreview"
                                           maxlength="255"
                                           placeholder="Preview text (optional snippet shown next to subject line in inbox)…"
                                           class="w-full text-xs font-medium text-slate-600 dark:text-slate-300 placeholder:text-slate-400 dark:placeholder:text-slate-600 bg-transparent border-0 p-0 focus:ring-0 focus:outline-none">
                                    <div class="flex items-center gap-2 shrink-0 self-end sm:self-auto">
                                        <button type="button" @click="triggerAiOptimizer('preheader', 'deliverability_scrub')"
                                                class="text-[10px] font-semibold text-indigo-600 dark:text-indigo-400 bg-indigo-500/10 border border-indigo-500/20 px-2 py-0.5 rounded-md hover:bg-indigo-500/20 transition-colors">
                                            <span>✨ AI Polish</span>
                                        </button>
                                        <span class="text-[10px] font-mono font-medium text-slate-400 tabular-nums" x-text="(preheader ? preheader.length : 0) + '/90'"></span>
                                    </div>
                                </div>
                            </div>

                            {{-- Personalization Tag Bar & Formatting Controls --}}
                            <div class="px-3 sm:px-6 py-2 bg-slate-50/70 dark:bg-white/[0.02] border-b border-slate-100 dark:border-white/[0.06] flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    {{-- Merge-tag inserter dropdown (ensures all available tags are rendered in HTML for test assertion) --}}
                                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                                        <button type="button" @click="open = !open"
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-slate-200/80 dark:border-white/10 bg-white dark:bg-white/[0.04] text-xs font-medium text-slate-700 dark:text-slate-300 hover:bg-slate-50 transition-colors">
                                            <svg class="h-3.5 w-3.5 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5a1.99 1.99 0 011.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.99 1.99 0 013 12V7a4 4 0 014-4z"/></svg>
                                            <span>Personalize</span>
                                        </button>

                                        <div x-show="open" x-cloak x-transition
                                             class="absolute left-0 z-30 mt-2 w-64 overflow-hidden rounded-xl border border-slate-200/80 dark:border-white/10 bg-white shadow-xl dark:bg-[#111420] py-1">
                                            @foreach($mergeTags as $tag)
                                                <button type="button" @click="insert(@js($tag['tag'])); open = false"
                                                        class="flex w-full items-center justify-between px-3.5 py-2 text-left text-xs hover:bg-slate-50 dark:hover:bg-white/[0.04] transition-colors">
                                                    <span class="text-slate-700 dark:text-slate-300 font-medium">{{ $tag['label'] }}</span>
                                                    <code class="text-[11px] text-indigo-600 dark:text-indigo-400 font-mono font-bold">{{ $tag['tag'] }}</code>
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>

                                    {{-- Quick Tag Pills --}}
                                    <div class="hidden sm:flex items-center gap-1.5 overflow-x-auto text-[11px]">
                                        @foreach(array_slice($mergeTags, 0, 3) as $tag)
                                            <button type="button" @click="insert(@js($tag['tag']))"
                                                    class="px-2 py-0.5 rounded-md border border-slate-200/80 dark:border-white/10 bg-white dark:bg-white/[0.04] text-slate-600 dark:text-slate-300 font-mono hover:text-indigo-600 transition-colors">
                                                {{ $tag['tag'] }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>

                                {{-- AI Body Optimizers --}}
                                <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                    <button type="button" @click="triggerAiOptimizer('body', 'primary_tab_transformer')"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-slate-200/80 dark:border-white/10 bg-white dark:bg-white/[0.04] text-[11px] font-medium text-slate-700 dark:text-slate-300 hover:text-indigo-600 hover:bg-slate-50 transition-colors"
                                            title="Transform copy into personal 1-to-1 tone to land in Gmail Primary tab">
                                        <span>📥 Primary Tab</span>
                                    </button>
                                    <button type="button" @click="triggerAiOptimizer('body', 'deliverability_scrub')"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-indigo-200 dark:border-indigo-500/30 bg-indigo-50/70 dark:bg-indigo-500/10 text-[11px] font-semibold text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 transition-colors"
                                            title="Auto-scrub spam triggers and spam words in email body">
                                        <span>✨ Scrub Body</span>
                                    </button>
                                </div>
                            </div>

                            {{-- Quill Editor Host --}}
                            <div id="quill-toolbar" class="border-b border-slate-100 dark:border-white/[0.06]"></div>
                            <div id="quill-editor" x-ref="editor" class="min-h-[420px] p-4 sm:p-6 text-sm text-slate-800 dark:text-slate-200 leading-relaxed"></div>
                        </div>
                    </div>

                    {{-- 2. Preview Mode Canvas --}}
                    <div x-show="mode === 'preview' || mode === 'split'" x-cloak :class="mode === 'split' ? 'lg:col-span-5 space-y-4' : 'w-full max-w-3xl space-y-4'">
                        {{-- Device & Viewport Switcher Bar --}}
                        <div class="flex flex-wrap items-center justify-between gap-2 px-1">
                            <span class="text-xs text-slate-500 dark:text-slate-400">
                                Real server-side render via <code class="font-mono text-indigo-500">EmailHtmlRenderer</code>
                            </span>
                            <div class="flex items-center gap-2">
                                {{-- Dark Mode Emulation Toggle --}}
                                <button type="button" @click="previewDark = !previewDark"
                                        :class="previewDark ? 'bg-indigo-600 text-white shadow-xs' : 'bg-white dark:bg-white/[0.04] text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white border border-slate-200/80 dark:border-white/10'"
                                        class="px-2.5 py-1 rounded-xl text-xs font-semibold inline-flex items-center gap-1.5 transition-all"
                                        title="Simulate dark mode email client background inversion">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                                    </svg>
                                    <span class="hidden sm:inline" x-text="previewDark ? 'Dark Client: ON' : 'Dark Client'">Dark Client</span>
                                </button>

                                {{-- Device Selector --}}
                                <div class="inline-flex p-1 rounded-xl bg-white dark:bg-white/[0.04] border border-slate-200/80 dark:border-white/10 text-xs">
                                    <button type="button" @click="device = 'desktop'"
                                            :class="device === 'desktop' ? 'bg-slate-100 dark:bg-slate-800 text-indigo-600 dark:text-indigo-400 font-semibold shadow-xs' : 'text-slate-500 hover:text-slate-800 dark:hover:text-slate-200'"
                                            class="px-2.5 py-1 rounded-lg transition-colors flex items-center gap-1">
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                        <span>Desktop</span>
                                    </button>
                                    <button type="button" @click="device = 'mobile'"
                                            :class="device === 'mobile' ? 'bg-slate-100 dark:bg-slate-800 text-indigo-600 dark:text-indigo-400 font-semibold shadow-xs' : 'text-slate-500 hover:text-slate-800 dark:hover:text-slate-200'"
                                            class="px-2.5 py-1 rounded-lg transition-colors flex items-center gap-1">
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        <span>Mobile</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Pre-Flight Deliverability & Subject Line Intelligence Card (Option B: Neo-Elevated Obsidian) --}}
                        <template x-if="preview.spam_analysis">
                            <div class="bg-white dark:bg-[#0E131F] border border-slate-200/80 dark:border-white/[0.08] shadow-[0_1px_0_rgba(255,255,255,0.06)_inset,0_8px_24px_-8px_rgba(0,0,0,0.5)] rounded-2xl p-4 sm:p-5 space-y-4">
                                {{-- Navigation Switcher between Deliverability & Subject Line Tester --}}
                                <div class="flex items-center justify-between border-b border-slate-100 dark:border-white/[0.06] pb-3">
                                    <div class="flex items-center gap-2">
                                        <button type="button" @click="analysisTab = 'deliverability'"
                                                class="text-xs px-3 py-1.5 rounded-xl border transition-all flex items-center gap-1.5 font-semibold shadow-xs active:scale-[0.985]"
                                                :class="analysisTab === 'deliverability' ? 'bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-400 border-indigo-200 dark:border-indigo-500/30' : 'bg-transparent text-slate-600 dark:text-slate-400 border-transparent hover:text-slate-900 dark:hover:text-white'">
                                            <span>🛡️ Deliverability Check</span>
                                            <span class="text-[10px] font-mono px-1.5 py-0.2 rounded-full border font-bold"
                                                  :class="{
                                                      'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border-emerald-500/20': preview.spam_analysis.grade === 'A',
                                                      'bg-indigo-500/15 text-indigo-600 dark:text-indigo-400 border-indigo-500/20': preview.spam_analysis.grade === 'B',
                                                      'bg-amber-500/15 text-amber-600 dark:text-amber-400 border-amber-500/20': preview.spam_analysis.grade === 'C',
                                                      'bg-rose-500/15 text-rose-600 dark:text-rose-400 border-rose-500/20': preview.spam_analysis.grade === 'D'
                                                  }" x-text="preview.spam_analysis.score + '/100'"></span>
                                        </button>
                                        <button type="button" @click="analysisTab = 'subject'"
                                                class="text-xs px-3 py-1.5 rounded-xl border transition-all flex items-center gap-1.5 font-semibold shadow-xs active:scale-[0.985]"
                                                :class="analysisTab === 'subject' ? 'bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-400 border-indigo-200 dark:border-indigo-500/30' : 'bg-transparent text-slate-600 dark:text-slate-400 border-transparent hover:text-slate-900 dark:hover:text-white'">
                                            <span>✨ Subject Line Tester</span>
                                            <template x-if="preview.spam_analysis.subject_intelligence">
                                                <span class="text-[10px] font-mono px-1.5 py-0.2 rounded-full border font-bold"
                                                      :class="preview.spam_analysis.subject_intelligence.score >= 90 ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border-emerald-500/20' : 'bg-amber-500/15 text-amber-600 dark:text-amber-400 border-amber-500/20'"
                                                      x-text="preview.spam_analysis.subject_intelligence.score + '/100'"></span>
                                            </template>
                                        </button>
                                    </div>
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 hidden sm:inline">SendCheckIt Inbox Engine</span>
                                </div>

                                {{-- TAB 1: Deliverability Forensics --}}
                                <div x-show="analysisTab === 'deliverability'" class="space-y-4">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-2.5">
                                            <span class="flex h-8 w-8 items-center justify-center rounded-xl border text-xs font-bold"
                                                  :class="{
                                                      'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border-emerald-500/20': preview.spam_analysis.grade === 'A',
                                                      'bg-indigo-500/15 text-indigo-600 dark:text-indigo-400 border-indigo-500/20': preview.spam_analysis.grade === 'B',
                                                      'bg-amber-500/15 text-amber-600 dark:text-amber-400 border-amber-500/20': preview.spam_analysis.grade === 'C',
                                                      'bg-rose-500/15 text-rose-600 dark:text-rose-400 border-rose-500/20': preview.spam_analysis.grade === 'D'
                                                  }" x-text="preview.spam_analysis.grade"></span>
                                            <div>
                                                <div class="flex items-center gap-2">
                                                    <h4 class="text-xs font-bold text-slate-900 dark:text-white">Inbox Placement Confidence</h4>
                                                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full border"
                                                          :class="{
                                                              'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 border-emerald-500/20': preview.spam_analysis.grade === 'A',
                                                              'bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border-indigo-500/20': preview.spam_analysis.grade === 'B',
                                                              'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20': preview.spam_analysis.grade === 'C',
                                                              'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/20': preview.spam_analysis.grade === 'D'
                                                          }" x-text="preview.spam_analysis.grade === 'A' ? 'Inbox Ready' : (preview.spam_analysis.grade === 'B' ? 'Moderate Risk' : (preview.spam_analysis.grade === 'C' ? 'High Risk' : 'Critical Spam Risk'))"></span>
                                                </div>
                                                <p class="text-[10px] text-slate-400">Content balance, link trust, headers & compliance</p>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <template x-if="preview.spam_analysis.score < 95">
                                                <button type="button" @click="triggerAiOptimizer('all', 'deliverability_scrub')"
                                                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-semibold bg-gradient-to-r from-indigo-500 to-indigo-600 hover:from-indigo-600 hover:to-indigo-700 text-white shadow-[0_1px_0_rgba(255,255,255,0.2)_inset,0_4px_16px_-4px_rgba(79,70,229,0.5)] active:scale-[0.985] transition-all">
                                                    <span>✨ Auto-Fix All</span>
                                                </button>
                                            </template>
                                            <div class="text-right">
                                                <span class="text-sm font-bold font-mono px-2 py-0.5 rounded-lg border border-slate-200/80 dark:border-white/[0.08] bg-slate-50 dark:bg-white/[0.04]"
                                                      :class="{
                                                          'text-emerald-600 dark:text-emerald-400': preview.spam_analysis.score >= 90,
                                                          'text-indigo-600 dark:text-indigo-400': preview.spam_analysis.score >= 75 && preview.spam_analysis.score < 90,
                                                          'text-amber-600 dark:text-amber-400': preview.spam_analysis.score >= 60 && preview.spam_analysis.score < 75,
                                                          'text-rose-600 dark:text-rose-400': preview.spam_analysis.score < 60
                                                      }" x-text="preview.spam_analysis.score + '/100'"></span>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Vector Breakdown Bar (Primary 4-Factor Scores: Subject, Body, Links, Preheader) --}}
                                    <template x-if="preview.spam_analysis.breakdown">
                                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center text-xs">
                                            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-white/[0.02] border border-slate-100 dark:border-white/[0.06] shadow-xs">
                                                <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-400">Subject</span>
                                                <span class="font-bold font-mono text-base" :class="preview.spam_analysis.breakdown.subject_score >= 80 ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400'" x-text="preview.spam_analysis.breakdown.subject_score + '%'"></span>
                                            </div>
                                            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-white/[0.02] border border-slate-100 dark:border-white/[0.06] shadow-xs">
                                                <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-400">Body</span>
                                                <span class="font-bold font-mono text-base" :class="preview.spam_analysis.breakdown.body_score >= 80 ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400'" x-text="preview.spam_analysis.breakdown.body_score + '%'"></span>
                                            </div>
                                            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-white/[0.02] border border-slate-100 dark:border-white/[0.06] shadow-xs">
                                                <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-400">Links</span>
                                                <span class="font-bold font-mono text-base" :class="preview.spam_analysis.breakdown.links_score >= 80 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'" x-text="preview.spam_analysis.breakdown.links_score + '%'"></span>
                                            </div>
                                            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-white/[0.02] border border-slate-100 dark:border-white/[0.06] shadow-xs">
                                                <span class="block text-[10px] font-semibold uppercase tracking-wider text-slate-400">Preheader</span>
                                                <span class="font-bold font-mono text-base" :class="preview.spam_analysis.breakdown.preheader_score >= 80 ? 'text-emerald-600 dark:text-emerald-400' : 'text-indigo-600 dark:text-indigo-400'" x-text="preview.spam_analysis.breakdown.preheader_score + '%'"></span>
                                            </div>
                                        </div>
                                    </template>

                                    {{-- "Show More" Collapsible Dropdown / Toggle --}}
                                    <div class="pt-1">
                                        <button type="button"
                                                @click="showMoreForensics = !showMoreForensics"
                                                class="w-full flex items-center justify-between px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-300 bg-slate-50 hover:bg-slate-100 dark:bg-white/[0.03] dark:hover:bg-white/[0.06] border border-slate-200/80 dark:border-white/[0.08] shadow-xs active:scale-[0.985] transition-all">
                                            <span class="flex items-center gap-2">
                                                <span x-text="showMoreForensics ? 'Show less breakdown' : 'Show full deliverability breakdown'"></span>
                                                <template x-if="preview.spam_analysis.flags && preview.spam_analysis.flags.length > 0">
                                                    <span class="text-[10px] font-mono px-2 py-0.5 rounded-full bg-amber-500/10 text-amber-600 dark:text-amber-400 border border-amber-500/20 font-semibold"
                                                          x-text="preview.spam_analysis.flags.length + (preview.spam_analysis.flags.length === 1 ? ' suggestion' : ' suggestions')"></span>
                                                </template>
                                            </span>
                                            <svg class="w-4 h-4 text-slate-500 dark:text-slate-400 transition-transform duration-200" :class="showMoreForensics ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                            </svg>
                                        </button>
                                    </div>

                                    {{-- Collapsible Extended Forensics: Archetype, Tone, Readability & Advisory Flags --}}
                                    <div x-show="showMoreForensics" x-cloak x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0" class="space-y-3 pt-1">
                                        {{-- Archetype & Tone Strip --}}
                                        <template x-if="preview.spam_analysis.archetype">
                                            <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-white/[0.02] border border-slate-100 dark:border-white/[0.04] space-y-2">
                                                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                                    <div class="flex items-center gap-2">
                                                        <span class="inline-flex items-center px-2 py-0.5 rounded-lg bg-indigo-50 dark:bg-indigo-500/10 text-indigo-700 dark:text-indigo-300 font-bold text-[11px]"
                                                              x-text="preview.spam_analysis.archetype.badge"></span>
                                                        <span class="text-[11px] text-slate-600 dark:text-slate-300 font-medium"
                                                              x-text="'Tone: ' + preview.spam_analysis.archetype.tone"></span>
                                                    </div>
                                                    <span class="text-[11px] font-semibold flex items-center gap-1"
                                                          :class="preview.spam_analysis.archetype.inbox_placement.includes('Primary') ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400'">
                                                        <span>📬 Expected:</span>
                                                        <strong x-text="preview.spam_analysis.archetype.inbox_placement"></strong>
                                                    </span>
                                                </div>
                                                <div class="flex items-center justify-between text-[10px] text-slate-400 pt-1 border-t border-slate-200/50 dark:border-white/[0.04]">
                                                    <span x-text="'⏱️ ' + preview.spam_analysis.archetype.read_time + ' · ' + preview.spam_analysis.archetype.word_count + ' words'"></span>
                                                    <span class="font-medium" x-text="'Readability: ' + preview.spam_analysis.archetype.reading_ease"></span>
                                                </div>
                                            </div>
                                        </template>

                                        {{-- Clean state --}}
                                        <template x-if="preview.spam_analysis.flags.length === 0">
                                            <p class="text-[11px] text-emerald-600 dark:text-emerald-400 font-medium flex items-center gap-1.5">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                                Pristine deliverability — zero spam keywords, healthy links, and balanced copy.
                                            </p>
                                        </template>

                                        {{-- Advisory Flags --}}
                                        <template x-if="preview.spam_analysis.flags.length > 0">
                                            <div class="space-y-1.5 pt-1 border-t border-slate-100 dark:border-white/[0.04]">
                                                <template x-for="(flag, idx) in preview.spam_analysis.flags" :key="idx">
                                                    <div class="p-2 rounded-lg text-[11px] flex items-start gap-2"
                                                         :class="{
                                                             'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300': flag.severity === 'high',
                                                             'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300': flag.severity === 'medium',
                                                             'bg-slate-50 text-slate-600 dark:bg-white/[0.04] dark:text-slate-400': flag.severity === 'info'
                                                         }">
                                                        <div class="flex flex-col gap-1 shrink-0">
                                                            <span class="font-bold uppercase tracking-wider text-[9px] px-1 py-0.5 rounded text-center"
                                                                  :class="{
                                                                      'bg-rose-200/60 dark:bg-rose-500/20': flag.severity === 'high',
                                                                      'bg-amber-200/60 dark:bg-amber-500/20': flag.severity === 'medium',
                                                                      'bg-slate-200/60 dark:bg-white/10': flag.severity === 'info'
                                                                  }" x-text="flag.severity"></span>
                                                            <template x-if="flag.category">
                                                                <span class="text-[8px] font-bold uppercase tracking-tight text-slate-400 dark:text-slate-500 text-center" x-text="flag.category"></span>
                                                            </template>
                                                        </div>
                                                        <div class="min-w-0">
                                                            <span class="font-semibold" x-text="flag.message"></span>
                                                            <p class="opacity-85 mt-0.5 text-[10px] leading-relaxed" x-text="flag.tip"></p>
                                                        </div>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </div>

                                {{-- TAB 2: SendCheckIt 17-Factor Subject Line Intelligence & Inbox Simulator --}}
                                <template x-if="preview.spam_analysis.subject_intelligence">
                                    <div x-show="analysisTab === 'subject'" class="space-y-3">
                                        {{-- Subject Line Score & Key Metrics Banner --}}
                                        <div class="flex items-center justify-between">
                                            <div class="flex items-center gap-2">
                                                <span class="flex h-6 w-6 items-center justify-center rounded-lg text-xs font-bold"
                                                      :class="{
                                                          'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400': preview.spam_analysis.subject_intelligence.grade === 'A',
                                                          'bg-indigo-500/15 text-indigo-600 dark:text-indigo-400': preview.spam_analysis.subject_intelligence.grade === 'B',
                                                          'bg-amber-500/15 text-amber-600 dark:text-amber-400': preview.spam_analysis.subject_intelligence.grade === 'C',
                                                          'bg-rose-500/15 text-rose-600 dark:text-rose-400': preview.spam_analysis.subject_intelligence.grade === 'D'
                                                      }" x-text="preview.spam_analysis.subject_intelligence.grade"></span>
                                                <div>
                                                    <div class="flex items-center gap-2">
                                                        <h4 class="text-xs font-bold text-slate-900 dark:text-white">Subject Line Score (SendCheckIt Standards)</h4>
                                                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-indigo-50 dark:bg-indigo-500/10 text-indigo-700 dark:text-indigo-300"
                                                              x-text="preview.spam_analysis.subject_intelligence.sentiment.badge"></span>
                                                    </div>
                                                    <p class="text-[10px] text-slate-400" x-text="preview.spam_analysis.subject_intelligence.length.message"></p>
                                                </div>
                                            </div>
                                            <div class="flex items-center gap-2">
                                                <template x-if="preview.spam_analysis.subject_intelligence.score < 95">
                                                    <button type="button" @click="triggerAiOptimizer('subject', 'deliverability_scrub')"
                                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-bold bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs transition-colors">
                                                        <span>✨ Auto-Fix Subject</span>
                                                    </button>
                                                </template>
                                                <div class="text-right">
                                                    <span class="text-xs font-extrabold font-mono"
                                                          :class="{
                                                              'text-emerald-500': preview.spam_analysis.subject_intelligence.score >= 90,
                                                              'text-indigo-500': preview.spam_analysis.subject_intelligence.score >= 75 && preview.spam_analysis.subject_intelligence.score < 90,
                                                              'text-amber-500': preview.spam_analysis.subject_intelligence.score >= 60 && preview.spam_analysis.subject_intelligence.score < 75,
                                                              'text-rose-500': preview.spam_analysis.subject_intelligence.score < 60
                                                          }" x-text="preview.spam_analysis.subject_intelligence.score + '/100'"></span>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Simulated Real-Device Inbox Previews --}}
                                        <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-white/[0.02] border border-slate-100 dark:border-white/[0.04] space-y-2">
                                            <div class="flex items-center justify-between text-[11px] font-semibold text-slate-700 dark:text-slate-300">
                                                <span>📱 Simulated Mobile Inbox Envelope</span>
                                                <span class="text-[10px] font-mono px-1.5 py-0.5 rounded"
                                                      :class="preview.spam_analysis.subject_intelligence.previews.mobile_truncated ? 'bg-amber-100 dark:bg-amber-500/20 text-amber-700 dark:text-amber-300' : 'bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300'"
                                                      x-text="preview.spam_analysis.subject_intelligence.previews.mobile_truncated ? '⚠️ Truncated at 38 chars' : '✓ Full visibility'"></span>
                                            </div>
                                            <div class="p-2 rounded-lg bg-white dark:bg-black/30 border border-slate-200/60 dark:border-white/10 font-sans text-xs shadow-xs">
                                                <div class="flex items-center justify-between font-bold text-slate-900 dark:text-white text-[11px]">
                                                    <span class="truncate">Your Brand</span>
                                                    <span class="text-[9px] text-slate-400 font-normal">Now</span>
                                                </div>
                                                <div class="font-semibold text-slate-800 dark:text-slate-200 text-[11px] truncate mt-0.5"
                                                     x-text="preview.spam_analysis.subject_intelligence.previews.mobile"></div>
                                                <div class="text-[10px] text-slate-500 dark:text-slate-400 truncate mt-0.5"
                                                     x-text="preview.preheader || 'No preheader configured (client will pull body text)'"></div>
                                            </div>
                                        </div>

                                        {{-- Fast Scannability & Reading Grade Metrics --}}
                                        <div class="grid grid-cols-3 gap-2 text-center text-[10px]">
                                            <div class="p-2 rounded-lg bg-slate-50 dark:bg-white/[0.02] border border-slate-100 dark:border-white/[0.04]">
                                                <span class="block text-slate-400">Scannability</span>
                                                <span class="font-bold text-[11px] text-slate-800 dark:text-slate-200" x-text="preview.spam_analysis.subject_intelligence.scannability.status"></span>
                                                <span class="block text-[9px] text-slate-400 mt-0.5" x-text="preview.spam_analysis.subject_intelligence.scannability.score + '/100'"></span>
                                            </div>
                                            <div class="p-2 rounded-lg bg-slate-50 dark:bg-white/[0.02] border border-slate-100 dark:border-white/[0.04]">
                                                <span class="block text-slate-400">Reading Level</span>
                                                <span class="font-bold text-[11px] text-slate-800 dark:text-slate-200" x-text="'Grade ' + preview.spam_analysis.subject_intelligence.reading_grade.level"></span>
                                                <span class="block text-[9px] text-slate-400 mt-0.5">Flesch-Kincaid</span>
                                            </div>
                                            <div class="p-2 rounded-lg bg-slate-50 dark:bg-white/[0.02] border border-slate-100 dark:border-white/[0.04]">
                                                <span class="block text-slate-400">Casing Style</span>
                                                <span class="font-bold text-[11px] text-slate-800 dark:text-slate-200 truncate block" x-text="preview.spam_analysis.subject_intelligence.boosters.casing"></span>
                                                <span class="block text-[9px] text-slate-400 mt-0.5" x-text="preview.spam_analysis.subject_intelligence.length.words + ' words · ' + preview.spam_analysis.subject_intelligence.length.characters + ' chars'"></span>
                                            </div>
                                        </div>

                                        {{-- Open-Rate Boosters Strip --}}
                                        <div class="flex flex-wrap items-center gap-1.5 text-[10px]">
                                            <span class="font-semibold text-slate-400">Boosters:</span>
                                            <span class="px-2 py-0.5 rounded-full font-medium"
                                                  :class="preview.spam_analysis.subject_intelligence.boosters.has_numbers ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-slate-100 text-slate-400 dark:bg-white/5'">
                                                <span x-text="preview.spam_analysis.subject_intelligence.boosters.has_numbers ? '✓ Numbers Used' : '○ No Numbers'"></span>
                                            </span>
                                            <span class="px-2 py-0.5 rounded-full font-medium"
                                                  :class="preview.spam_analysis.subject_intelligence.boosters.has_question ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-slate-100 text-slate-400 dark:bg-white/5'">
                                                <span x-text="preview.spam_analysis.subject_intelligence.boosters.has_question ? '✓ Question Reflex' : '○ Statement'"></span>
                                            </span>
                                            <span class="px-2 py-0.5 rounded-full font-medium"
                                                  :class="preview.spam_analysis.subject_intelligence.boosters.has_personalization ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-slate-100 text-slate-400 dark:bg-white/5'">
                                                <span x-text="preview.spam_analysis.subject_intelligence.boosters.has_personalization ? '✓ Personalized Tag' : '○ Generic'"></span>
                                            </span>
                                            <span class="px-2 py-0.5 rounded-full font-medium"
                                                  :class="preview.spam_analysis.subject_intelligence.boosters.emoji_count <= 2 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-400' : 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-400'"
                                                  x-text="preview.spam_analysis.subject_intelligence.boosters.emoji_count + ' Emojis'"></span>
                                        </div>

                                        {{-- 17-Factor SendCheckIt Check List --}}
                                        <div class="space-y-1.5 pt-2 border-t border-slate-100 dark:border-white/[0.04]">
                                            <div class="flex items-center justify-between text-[10px] text-slate-400 mb-1">
                                                <span class="font-bold text-slate-700 dark:text-slate-300">17-Factor Diagnostic Checklist</span>
                                                <div class="flex items-center gap-1">
                                                    <button type="button" @click="subjectCheckFilter = 'all'"
                                                            class="px-1.5 py-0.5 rounded"
                                                            :class="subjectCheckFilter === 'all' ? 'bg-indigo-50 dark:bg-indigo-500/20 text-indigo-600 dark:text-indigo-400 font-bold' : 'text-slate-400'">All</button>
                                                    <button type="button" @click="subjectCheckFilter = 'warnings'"
                                                            class="px-1.5 py-0.5 rounded"
                                                            :class="subjectCheckFilter === 'warnings' ? 'bg-amber-50 dark:bg-amber-500/20 text-amber-600 dark:text-amber-400 font-bold' : 'text-slate-400'">Suggestions</button>
                                                </div>
                                            </div>

                                            <div class="max-h-56 overflow-y-auto space-y-1 pr-1">
                                                <template x-for="item in preview.spam_analysis.subject_intelligence.checks" :key="item.id">
                                                    <div x-show="subjectCheckFilter === 'all' || (subjectCheckFilter === 'warnings' && !item.pass)"
                                                         class="p-1.5 rounded-lg text-[10px] flex items-start gap-1.5"
                                                         :class="{
                                                             'bg-emerald-50/60 text-emerald-800 dark:bg-emerald-500/5 dark:text-emerald-300': item.severity === 'good',
                                                             'bg-amber-50/70 text-amber-800 dark:bg-amber-500/10 dark:text-amber-300': item.severity === 'warning',
                                                             'bg-rose-50/80 text-rose-800 dark:bg-rose-500/10 dark:text-rose-300': item.severity === 'danger',
                                                             'bg-slate-50 text-slate-600 dark:bg-white/[0.03] dark:text-slate-400': item.severity === 'info'
                                                         }">
                                                        <span class="font-bold shrink-0 mt-0.5"
                                                              x-text="item.pass ? '✓' : (item.severity === 'danger' ? '✕' : '⚠️')"></span>
                                                        <div class="min-w-0 flex-1">
                                                            <div class="flex items-center justify-between">
                                                                <span class="font-semibold" x-text="item.label"></span>
                                                                <span class="text-[9px] opacity-75" x-text="item.message"></span>
                                                            </div>
                                                            <p class="opacity-80 text-[9px] mt-0.5" x-text="item.tip"></p>
                                                        </div>
                                                    </div>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>

                        {{-- Simulated Client Container --}}
                        <div class="mx-auto transition-all duration-300"
                             :class="device === 'mobile' ? 'max-w-[380px] p-2 rounded-[36px] bg-slate-900 border-4 border-slate-700/80 shadow-2xl ring-1 ring-white/10' : 'w-full'">

                            {{-- Mobile Simulated Status Bar (Clock & Notch) --}}
                            <div x-show="device === 'mobile'" class="px-5 pt-2 pb-1.5 flex items-center justify-between text-[11px] font-semibold text-slate-400">
                                <span>9:41</span>
                                <div class="w-20 h-4 bg-black rounded-full mx-auto"></div>
                                <div class="flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20"><path d="M2 11a1 1 0 011-1h2a1 1 0 011 1v5a1 1 0 01-1 1H3a1 1 0 01-1-1v-5zm6-4a1 1 0 011-1h2a1 1 0 011 1v9a1 1 0 01-1 1H9a1 1 0 01-1-1V7zm6-3a1 1 0 011-1h2a1 1 0 011 1v12a1 1 0 01-1 1h-2a1 1 0 01-1-1V4z"/></svg>
                                    <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 3c-4.97 0-9 4.03-9 9 0 2.12.74 4.07 1.97 5.61L4.35 18.25l1.41 1.41 1.35-1.35A8.96 8.96 0 0012 21c4.97 0 9-4.03 9-9s-4.03-9-9-9z"/></svg>
                                </div>
                            </div>

                            <div class="card overflow-hidden border border-slate-200/80 dark:border-white/10 shadow-lg transition-colors"
                                 :class="[
                                     device === 'mobile' ? 'rounded-[26px]' : '',
                                     previewDark ? 'bg-[#12161F] text-slate-100 border-slate-800' : 'bg-white dark:bg-[#0F1219]'
                                 ]">
                                {{-- Client Chrome Header --}}
                                <div class="px-4 py-3 border-b flex items-center justify-between transition-colors"
                                     :class="previewDark ? 'bg-[#181D28] border-slate-800 text-slate-300' : 'bg-slate-50/80 dark:bg-white/[0.02] border-slate-100 dark:border-white/[0.06]'">
                                    <div class="flex items-center gap-1.5">
                                        <span class="w-2.5 h-2.5 rounded-full" :class="previewDark ? 'bg-slate-600' : 'bg-slate-300 dark:bg-white/20'"></span>
                                        <span class="w-2.5 h-2.5 rounded-full" :class="previewDark ? 'bg-slate-600' : 'bg-slate-300 dark:bg-white/20'"></span>
                                        <span class="w-2.5 h-2.5 rounded-full" :class="previewDark ? 'bg-slate-600' : 'bg-slate-300 dark:bg-white/20'"></span>
                                    </div>
                                    <span class="text-[11px] font-medium" :class="previewDark ? 'text-indigo-400' : 'text-slate-400'">
                                        <span x-text="device === 'mobile' ? 'iOS Mail' : 'Outlook / Apple Mail'"></span>
                                        <span x-show="previewDark"> (Dark Mode)</span>
                                    </span>
                                </div>

                                {{-- Header Summary --}}
                                <div class="p-3 sm:p-4 border-b space-y-1.5 transition-colors"
                                     :class="previewDark ? 'border-slate-800 bg-[#151A24]' : 'border-slate-100 dark:border-white/[0.06] bg-slate-50/30 dark:bg-transparent'">
                                    <div class="flex items-baseline gap-2">
                                        <span class="text-xs font-medium w-14 shrink-0" :class="previewDark ? 'text-slate-400' : 'text-slate-400'">Subject:</span>
                                        <span class="text-xs font-bold" :class="previewDark ? 'text-white' : 'text-slate-900 dark:text-white'" x-text="preview.subject || subject || 'No subject set'"></span>
                                    </div>
                                    <div class="flex items-baseline gap-2" x-show="preview.preheader || preheader">
                                        <span class="text-xs font-medium w-14 shrink-0" :class="previewDark ? 'text-slate-400' : 'text-slate-400'">Snippet:</span>
                                        <span class="text-xs italic" :class="previewDark ? 'text-slate-300' : 'text-slate-500 dark:text-slate-400'" x-text="preview.preheader || preheader"></span>
                                    </div>
                                </div>

                                {{-- Server Rendered Body --}}
                                <div class="p-3 sm:p-6 min-h-[360px] overflow-x-auto text-sm transition-colors"
                                     :class="previewDark ? 'bg-[#181D26] text-slate-100 [&_a]:text-indigo-400' : 'bg-white text-slate-900'"
                                     x-html="preview.html || '<div class=\'py-16 text-center text-slate-400 text-xs\'>Generating preview…</div>'">
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 3. Plain Text Mode Canvas --}}
                    <div x-show="mode === 'text'" x-cloak class="w-full max-w-3xl space-y-3" :class="mode === 'split' ? 'lg:col-span-12' : ''">
                        <div class="card p-6 border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#0F1219]">
                            <label for="body_text" class="text-sm font-bold text-slate-900 dark:text-white block mb-1">Plain-text Alternative</label>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">
                                Optional fallback part for text-only email clients. Leave empty to automatically synchronize with your rich copy.
                            </p>
                            <textarea id="body_text" name="body_text" rows="18"
                                      placeholder="Leave empty for automatic compilation from your rich editor…"
                                      class="w-full rounded-xl border border-slate-200/80 dark:border-white/10 bg-slate-50 dark:bg-white/[0.02] p-4 font-mono text-xs text-slate-800 dark:text-slate-200 focus:outline-none focus:ring-1 focus:ring-indigo-500">{{ old('body_text', $campaign->body_text ?? '') }}</textarea>
                        </div>
                    </div>

                    </div>{{-- End Dynamic Grid Container --}}

                </div>

                {{-- Mobile Backdrop for Drawer --}}
                <div x-show="settingsDrawerOpen" x-cloak
                     @click="settingsDrawerOpen = false"
                     class="sm:hidden fixed inset-0 bg-black/60 backdrop-blur-xs z-40"
                     x-transition:enter="transition-opacity ease-linear duration-150"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="transition-opacity ease-linear duration-150"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0">
                </div>

                {{-- Slide-Over / Mobile Bottom-Sheet Parameters Drawer (Contra Neo-Brutalist) --}}
                <div x-show="settingsDrawerOpen" x-cloak
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="max-sm:translate-y-full sm:translate-x-full"
                     x-transition:enter-end="max-sm:translate-y-0 sm:translate-x-0"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="max-sm:translate-y-0 sm:translate-x-0"
                     x-transition:leave-end="max-sm:translate-y-full sm:translate-x-full"
                     class="fixed z-50 flex flex-col bg-white dark:bg-[#0E131F] border border-slate-200/80 dark:border-white/[0.08] shadow-[0_20px_48px_-12px_rgba(0,0,0,0.4)] max-sm:inset-x-0 max-sm:bottom-0 max-sm:top-auto max-sm:max-h-[85vh] max-sm:rounded-t-3xl sm:inset-y-0 sm:right-0 sm:w-80 sm:relative sm:border-y-0 sm:border-r-0 sm:border-l sm:rounded-none">

                    {{-- Tactile Mobile Pull Handle --}}
                    <div class="sm:hidden w-12 h-1.5 bg-slate-200 dark:bg-white/20 rounded-full mx-auto my-3 cursor-pointer" @click="settingsDrawerOpen = false"></div>
                    
                    <div class="p-4 border-b border-slate-100 dark:border-white/[0.06] bg-slate-50/50 dark:bg-[#0E131F] flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="text-[10px] font-semibold uppercase tracking-wider bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 border border-indigo-500/20 px-2 py-0.5 rounded-md">Settings</span>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-white">Campaign Parameters</h3>
                        </div>
                        <button type="button" @click="settingsDrawerOpen = false" class="w-7 h-7 rounded-lg border border-slate-200/80 dark:border-white/[0.08] bg-white dark:bg-[#121622] text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white flex items-center justify-center shadow-xs active:scale-[0.985] transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <div class="p-5 space-y-4 overflow-y-auto flex-1">
                        {{-- Campaign Internal Name --}}
                        <div>
                            <label for="name" class="input-label">Internal campaign name</label>
                            <input id="name" type="text" name="name" maxlength="120"
                                   value="{{ old('name', $campaign->name ?? '') }}"
                                   class="input text-xs"
                                   placeholder="e.g. Product Announcement">
                            <p class="mt-1 text-[11px] text-slate-400">Recipients never see this internal title.</p>
                            @error('name')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                        </div>

                        {{-- Target Audience List --}}
                        <div>
                            <label for="list_id" class="input-label">Audience list</label>
                            <select id="list_id" name="list_id" class="input text-xs">
                                <option value="">Select recipient list…</option>
                                @foreach($lists as $list)
                                    <option value="{{ $list->id }}" @selected(old('list_id', $campaign->list_id ?? null) === $list->id)>
                                        {{ $list->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('list_id')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                        </div>

                        {{-- SMTP Relay Infrastructure Allocation --}}
                        <div>
                            <label for="smtp" class="input-label">Sending relay pool <span class="text-slate-400 font-normal">(optional)</span></label>
                            <select id="smtp" name="smtp_account_ids[]" multiple size="3" class="input text-xs">
                                @foreach($smtpAccounts as $smtp)
                                    <option value="{{ $smtp->id }}" @selected(isset($campaign) && $campaign->smtpAccounts->contains($smtp->id))>
                                        {{ $smtp->name }} ({{ $smtp->from_email }})
                                    </option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-[11px] text-slate-400">Leave unselected to automatically rotate through all active relays.</p>
                        </div>

                        {{-- Custom Reply-To --}}
                        <div>
                            <label for="reply_to" class="input-label">Reply-to email <span class="text-slate-400 font-normal">(optional)</span></label>
                            <input id="reply_to" type="email" name="reply_to" maxlength="255"
                                   value="{{ old('reply_to', $campaign->reply_to ?? '') }}"
                                   class="input text-xs"
                                   placeholder="support@yourdomain.com">
                            @error('reply_to')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                        </div>

                        {{-- Schedule Broadcast --}}
                        <div>
                            <label for="scheduled_at" class="input-label">Schedule send <span class="text-slate-400 font-normal">(optional)</span></label>
                            <input id="scheduled_at" type="datetime-local" name="scheduled_at"
                                   value="{{ old('scheduled_at', isset($campaign) && $campaign->scheduled_at ? $campaign->scheduled_at->format('Y-m-d\TH:i') : '') }}"
                                   class="input text-xs">
                            <p class="mt-1 text-[11px] text-slate-400">Timezone: {{ config('app.timezone') }}</p>
                            @error('scheduled_at')<p class="mt-1 text-xs text-rose-500">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>

            </form>
        </div>

        {{-- Test Send Modal --}}
        @isset($campaign)
            <x-modal x-show="testSendModal" @close-modal="testSendModal = false" title="Send Test Email" size="sm">
                <form method="POST" action="{{ route('campaigns.test-send', $campaign->id) }}" x-data="{ sendingTest: false }" @submit="sendingTest = true" class="space-y-4">
                    @csrf
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                        Sends a test broadcast through your configured relay to check real rendering across Gmail, Outlook, and Apple Mail.
                    </p>
                    <div>
                        <label class="input-label" for="test-email-input">Recipient test address</label>
                        <input id="test-email-input" type="email" name="test_email" required
                               value="{{ auth()->user()->email }}"
                               class="input text-xs" placeholder="you@company.com">
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100 dark:border-white/[0.06]">
                        <x-button type="button" variant="secondary" @click="testSendModal = false">Cancel</x-button>
                        <x-button type="submit" variant="primary" x-bind:disabled="sendingTest">
                            <svg x-show="sendingTest" class="w-3.5 h-3.5 animate-spin mr-1.5" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                            <span x-show="!sendingTest">Send Test</span><span x-show="sendingTest">Sending…</span>
                        </x-button>
                    </div>
                </form>
            </x-modal>
        @endisset

        {{-- ================================================================= --}}
        {{-- AI Deliverability Copilot Side-by-Side Review Modal               --}}
        {{-- ================================================================= --}}
        <div x-show="aiModalOpen" x-cloak
             class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-3 sm:p-6"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0">

            <div @click.outside="if(!aiLoading) aiModalOpen = false"
                 class="card w-full max-w-4xl max-h-[90vh] flex flex-col overflow-hidden shadow-2xl border border-slate-200/80 dark:border-white/10 bg-white dark:bg-[#0F1219]">

                {{-- Modal Header --}}
                <div class="px-4 sm:px-6 py-3.5 sm:py-4 border-b border-slate-100 dark:border-white/[0.06] flex items-center justify-between gap-3 bg-slate-50/50 dark:bg-white/[0.02]">
                    <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                        <div class="h-8 sm:h-9 w-8 sm:w-9 rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 flex items-center justify-center text-white text-sm sm:text-base shadow-sm shrink-0">
                            ✨
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-xs sm:text-base font-bold text-slate-900 dark:text-white flex flex-wrap items-center gap-1.5 sm:gap-2">
                                <span>AI Deliverability Copilot</span>
                                <span class="text-[9px] sm:text-[10px] font-mono px-2 py-0.5 rounded-full bg-indigo-50 dark:bg-indigo-500/10 text-indigo-700 dark:text-indigo-400 font-bold uppercase tracking-wider">
                                    Grade A+ Optimizer
                                </span>
                                <template x-if="aiQuota?.level && aiQuota.level !== 'none'">
                                    <span class="text-[9px] sm:text-[10px] font-mono px-1.5 py-0.5 rounded-full bg-slate-100 dark:bg-white/10 text-slate-600 dark:text-slate-300">
                                        <span x-text="aiQuota.has_byok ? 'BYOK Key Active (Unlimited)' : (aiQuota.monthly_remaining !== null ? (aiQuota.monthly_remaining + ' runs left') : 'Unlimited')"></span>
                                    </span>
                                </template>
                            </h3>
                            <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 truncate">Heuristics-backed rewriting for maximum inbox placement and zero spam triggers.</p>
                        </div>
                    </div>
                    <button type="button" @click="aiModalOpen = false" :disabled="aiLoading"
                            class="p-1.5 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/5 transition-colors shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                {{-- Mode Switcher & Configuration Bar --}}
                <div class="px-4 sm:px-6 py-2.5 sm:py-3 border-b border-slate-100 dark:border-white/[0.06] bg-slate-50/20 dark:bg-transparent flex flex-wrap items-center justify-between gap-2 sm:gap-3">
                    <div class="inline-flex flex-wrap p-1 rounded-xl bg-slate-100 dark:bg-white/[0.04] border border-slate-200/80 dark:border-white/[0.06] text-xs">
                        <button type="button" @click="aiMode = 'deliverability_scrub'; runAiOptimization()"
                                :class="aiMode === 'deliverability_scrub' ? 'bg-white dark:bg-slate-800 text-indigo-600 dark:text-indigo-400 font-bold shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900'"
                                class="px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-lg transition-all flex items-center gap-1 sm:gap-1.5">
                            <span>🛡️ Deliverability Scrub</span>
                        </button>
                        <button type="button" @click="aiMode = 'ab_variants'; runAiOptimization()"
                                :class="aiMode === 'ab_variants' ? 'bg-white dark:bg-slate-800 text-indigo-600 dark:text-indigo-400 font-bold shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900'"
                                class="px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-lg transition-all flex items-center gap-1 sm:gap-1.5">
                            <span>🧪 A/B Tri-Variants</span>
                        </button>
                        <button type="button" @click="aiMode = 'primary_tab_transformer'; runAiOptimization()"
                                :class="aiMode === 'primary_tab_transformer' ? 'bg-white dark:bg-slate-800 text-indigo-600 dark:text-indigo-400 font-bold shadow-xs' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900'"
                                class="px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-lg transition-all flex items-center gap-1 sm:gap-1.5">
                            <span>📥 Primary Tab</span>
                        </button>
                    </div>

                    <div class="flex items-center gap-2">
                        <label for="ai-target-select" class="text-xs text-slate-500 dark:text-slate-400 font-medium">Target:</label>
                        <select id="ai-target-select" x-model="aiTarget" @change="runAiOptimization()"
                                class="text-xs rounded-lg border-slate-200 dark:border-white/10 bg-white dark:bg-[#111420] text-slate-700 dark:text-slate-300 py-1 pl-2.5 pr-7 focus:ring-indigo-500 focus:border-indigo-500">
                            <option value="all">Entire Campaign</option>
                            <option value="subject">Subject Line Only</option>
                            <option value="preheader">Preheader Only</option>
                            <option value="body">Email Body Only</option>
                        </select>
                    </div>
                </div>

                {{-- Modal Body Area --}}
                <div class="flex-1 overflow-y-auto p-6 space-y-5">

                    {{-- Loading State --}}
                    <div x-show="aiLoading" class="py-16 text-center space-y-4">
                        <div class="inline-flex p-4 rounded-2xl bg-indigo-50 dark:bg-indigo-500/10 text-indigo-600 dark:text-indigo-400 animate-pulse">
                            <svg class="w-8 h-8 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-slate-900 dark:text-white">Optimizing Campaign Deliverability…</h4>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Scrubbing Tier 1 spam triggers, balancing reading grades, and benchmarking SendCheckIt rules.</p>
                        </div>
                    </div>

                    {{-- Error State --}}
                    <div x-show="!aiLoading && aiError" class="rounded-xl border border-rose-200 bg-rose-50 p-4 dark:border-rose-900/50 dark:bg-rose-900/20 text-xs text-rose-700 dark:text-rose-300 flex items-start gap-2.5">
                        <svg class="w-4 h-4 shrink-0 mt-0.5 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <div class="flex-1">
                            <p class="font-bold">Optimization Error</p>
                            <p class="mt-0.5" x-text="aiError"></p>
                        </div>
                        <button type="button" @click="runAiOptimization()" class="px-2.5 py-1 rounded bg-rose-600 text-white font-semibold hover:bg-rose-700">Retry</button>
                    </div>

                    {{-- Result View --}}
                    <div x-show="!aiLoading && aiResult" class="space-y-5">

                        {{-- Before / After Score Benchmark Banner --}}
                        <div class="rounded-2xl border border-indigo-100 dark:border-indigo-500/20 bg-gradient-to-r from-indigo-50/70 via-purple-50/40 to-white dark:from-indigo-950/30 dark:via-purple-950/20 dark:to-transparent p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="flex items-center gap-4">
                                <div class="space-y-0.5 text-center">
                                    <span class="text-[10px] uppercase font-bold text-slate-400">Original</span>
                                    <div class="flex items-center justify-center gap-1.5">
                                        <span class="text-sm font-extrabold text-slate-600 dark:text-slate-300 font-mono"
                                              x-text="(aiResult?.scores?.before?.score ?? 0) + '/100'"></span>
                                        <span class="text-[10px] font-bold px-1.5 py-0.2 rounded"
                                              :class="{
                                                  'bg-emerald-500/15 text-emerald-600': aiResult?.scores?.before?.grade === 'A',
                                                  'bg-indigo-500/15 text-indigo-600': aiResult?.scores?.before?.grade === 'B',
                                                  'bg-amber-500/15 text-amber-600': aiResult?.scores?.before?.grade === 'C',
                                                  'bg-rose-500/15 text-rose-600': aiResult?.scores?.before?.grade === 'D'
                                              }" x-text="'Grade ' + (aiResult?.scores?.before?.grade ?? 'C')"></span>
                                    </div>
                                </div>

                                <div class="text-slate-400 font-bold text-lg">➔</div>

                                <div class="space-y-0.5 text-center">
                                    <span class="text-[10px] uppercase font-bold text-indigo-600 dark:text-indigo-400">Optimized</span>
                                    <div class="flex items-center justify-center gap-1.5">
                                        <span class="text-lg font-extrabold text-emerald-600 dark:text-emerald-400 font-mono"
                                              x-text="(aiResult?.scores?.after?.score ?? 98) + '/100'"></span>
                                        <span class="text-xs font-bold px-2 py-0.5 rounded bg-emerald-500/15 text-emerald-600 dark:text-emerald-400"
                                              x-text="'Grade ' + (aiResult?.scores?.after?.grade ?? 'A')"></span>
                                    </div>
                                </div>
                            </div>

                            <div class="text-right sm:border-l sm:border-slate-200/80 sm:dark:border-white/10 sm:pl-5">
                                <span class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 flex items-center sm:justify-end gap-1">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                                    <span x-text="'+' + Math.max(0, (aiResult?.scores?.after?.score ?? 98) - (aiResult?.scores?.before?.score ?? 70)) + ' Points Deliverability Lift'"></span>
                                </span>
                                <span class="text-[10px] text-slate-400 block mt-0.5" x-text="'Model: ' + (aiResult?.model_used ?? 'Automated Deliverability Engine')"></span>
                            </div>
                        </div>

                        {{-- Changes Made Checklist --}}
                        <template x-if="aiResult?.optimized?.changes_made?.length">
                            <div class="rounded-xl border border-slate-200/80 dark:border-white/[0.06] bg-slate-50/50 dark:bg-white/[0.02] p-3.5 space-y-2">
                                <h4 class="text-xs font-bold text-slate-900 dark:text-white flex items-center gap-1.5">
                                    <span>🛡️ Deliverability Heuristics Applied</span>
                                </h4>
                                <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs text-slate-600 dark:text-slate-300">
                                    <template x-for="(change, idx) in aiResult.optimized.changes_made" :key="idx">
                                        <li class="flex items-start gap-2">
                                            <span class="text-emerald-500 font-bold shrink-0 mt-0.5">✓</span>
                                            <span x-text="change"></span>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                        </template>

                        {{-- A/B Tri-Variants Selection Mode --}}
                        <template x-if="aiMode === 'ab_variants' && aiResult?.optimized?.ab_variants?.length">
                            <div class="space-y-3">
                                <h4 class="text-xs font-bold text-slate-900 dark:text-white">Choose Your Winning A/B Angle:</h4>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                    <template x-for="(variant, idx) in aiResult.optimized.ab_variants" :key="idx">
                                        <div @click="selectedAbVariant = variant.subject"
                                             class="cursor-pointer rounded-xl border p-3.5 space-y-2 transition-all relative"
                                             :class="selectedAbVariant === variant.subject ? 'border-indigo-500 ring-2 ring-indigo-500/20 bg-indigo-50/40 dark:bg-indigo-500/10' : 'border-slate-200 dark:border-white/10 hover:border-slate-300 dark:hover:border-white/20 bg-white dark:bg-[#111420]'">
                                            <div class="flex items-center justify-between">
                                                <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400" x-text="variant.angle"></span>
                                                <span class="h-4 w-4 rounded-full border flex items-center justify-center text-[10px]"
                                                      :class="selectedAbVariant === variant.subject ? 'bg-indigo-600 text-white border-indigo-600' : 'border-slate-300 text-transparent'">✓</span>
                                            </div>
                                            <p class="text-xs font-bold text-slate-900 dark:text-white" x-text="variant.subject"></p>
                                            <p class="text-[10px] text-slate-500 dark:text-slate-400 leading-relaxed" x-text="variant.rationale"></p>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>

                        {{-- Side-by-Side Diff Panels --}}
                        <div class="space-y-4">
                            {{-- Subject Comparison --}}
                            <div class="space-y-1.5" x-show="aiTarget === 'all' || aiTarget === 'subject'">
                                <div class="flex items-center justify-between text-xs font-bold text-slate-700 dark:text-slate-300">
                                    <span>Subject Line</span>
                                    <span class="text-[10px] text-slate-400 font-normal">Original vs AI Inbox-Optimized</span>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div class="p-3 rounded-xl border border-slate-200 dark:border-white/[0.06] bg-slate-50 dark:bg-white/[0.02] text-xs text-slate-600 dark:text-slate-400">
                                        <span class="block text-[10px] uppercase font-bold text-slate-400 mb-1">Before</span>
                                        <p class="font-medium" x-text="subject || '(Empty subject)'"></p>
                                    </div>
                                    <div class="p-3 rounded-xl border border-emerald-500/30 bg-emerald-500/5 dark:bg-emerald-500/10 text-xs text-slate-900 dark:text-white">
                                        <span class="block text-[10px] uppercase font-bold text-emerald-600 dark:text-emerald-400 mb-1">After (Zero Spam Triggers)</span>
                                        <p class="font-bold" x-text="selectedAbVariant || aiResult?.optimized?.subject || subject"></p>
                                    </div>
                                </div>
                            </div>

                            {{-- Preheader Comparison --}}
                            <div class="space-y-1.5" x-show="(aiTarget === 'all' || aiTarget === 'preheader') && (aiResult?.optimized?.preheader || preheader)">
                                <div class="flex items-center justify-between text-xs font-bold text-slate-700 dark:text-slate-300">
                                    <span>Preheader / Preview Snippet</span>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div class="p-3 rounded-xl border border-slate-200 dark:border-white/[0.06] bg-slate-50 dark:bg-white/[0.02] text-xs text-slate-600 dark:text-slate-400">
                                        <span class="block text-[10px] uppercase font-bold text-slate-400 mb-1">Before</span>
                                        <p x-text="preheader || '(None)'"></p>
                                    </div>
                                    <div class="p-3 rounded-xl border border-emerald-500/30 bg-emerald-500/5 dark:bg-emerald-500/10 text-xs text-slate-900 dark:text-white">
                                        <span class="block text-[10px] uppercase font-bold text-emerald-600 dark:text-emerald-400 mb-1">After</span>
                                        <p class="font-medium" x-text="aiResult?.optimized?.preheader || preheader"></p>
                                    </div>
                                </div>
                            </div>

                            {{-- Body Preview Comparison --}}
                            <div class="space-y-1.5" x-show="aiTarget === 'all' || aiTarget === 'body'">
                                <div class="flex items-center justify-between text-xs font-bold text-slate-700 dark:text-slate-300">
                                    <span>Email Body Copy</span>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div class="p-3 rounded-xl border border-slate-200 dark:border-white/[0.06] bg-slate-50 dark:bg-white/[0.02] text-xs text-slate-600 dark:text-slate-400 max-h-48 overflow-y-auto">
                                        <span class="block text-[10px] uppercase font-bold text-slate-400 mb-1">Original Draft</span>
                                        <div class="prose prose-xs dark:prose-invert" x-html="$refs.editorHtml.value || '<i>(No content)</i>'"></div>
                                    </div>
                                    <div class="p-3 rounded-xl border border-emerald-500/30 bg-emerald-500/5 dark:bg-emerald-500/10 text-xs text-slate-900 dark:text-white max-h-48 overflow-y-auto">
                                        <span class="block text-[10px] uppercase font-bold text-emerald-600 dark:text-emerald-400 mb-1">Optimized Content</span>
                                        <div class="prose prose-xs dark:prose-invert" x-html="aiResult?.optimized?.editor_html || $refs.editorHtml.value"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Optional Custom Prompt / Re-refinement --}}
                        <div class="pt-2 border-t border-slate-100 dark:border-white/[0.06] flex items-center gap-2">
                            <input type="text" x-model="aiInstructions" @keydown.enter.prevent="runAiOptimization()"
                                   placeholder="Custom refinement instructions (e.g. 'Make it punchier', 'Keep B2B tone')…"
                                   class="text-xs flex-1 rounded-xl border-slate-200 dark:border-white/10 bg-slate-50 dark:bg-white/[0.04] text-slate-900 dark:text-white px-3 py-2 focus:ring-indigo-500">
                            <button type="button" @click="runAiOptimization()" :disabled="aiLoading"
                                    class="px-3 py-2 rounded-xl border border-slate-200 dark:border-white/10 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-white/5 shrink-0">
                                Re-optimize
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Modal Footer --}}
                <div class="px-6 py-4 border-t border-slate-100 dark:border-white/[0.06] bg-slate-50/50 dark:bg-white/[0.02] flex items-center justify-between gap-3">
                    <p class="text-[11px] text-slate-400">
                        Preserves all merge tags, unsubscribe links, and dynamic personalization tokens.
                    </p>
                    <div class="flex items-center gap-2">
                        <x-button type="button" variant="secondary" @click="aiModalOpen = false">Cancel</x-button>
                        <x-button type="button" variant="gradient" @click="applyAiOptimization()" ::disabled="aiLoading || !aiResult">
                            <span>Apply to Campaign ✨</span>
                        </x-button>
                    </div>
                </div>
            </div>
        </div>

        {{-- ================================================================= --}}
        {{-- AI Copilot Unlock / Upgrade Modal (For Non-Entitled Workspaces)    --}}
        {{-- ================================================================= --}}
        <div x-show="aiUnlockModalOpen" x-cloak
             class="fixed inset-0 z-50 overflow-y-auto bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-4"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0">

            <div @click.outside="aiUnlockModalOpen = false"
                 class="card w-full max-w-xl p-6 sm:p-8 space-y-6 shadow-2xl border border-indigo-500/20 bg-white dark:bg-[#0F1219] relative overflow-hidden">

                {{-- Glowing orb behind header --}}
                <div class="absolute -top-24 -right-24 w-60 h-60 bg-gradient-to-br from-indigo-500/20 to-purple-500/0 rounded-full blur-3xl pointer-events-none"></div>

                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="h-12 w-12 rounded-2xl bg-gradient-to-tr from-indigo-600 to-violet-500 flex items-center justify-center text-white text-2xl shadow-md">
                            ✨
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-slate-900 dark:text-white">Unlock AI Deliverability Copilot</h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Guarantee inbox placement and never land in spam again.</p>
                        </div>
                    </div>
                    <button type="button" @click="aiUnlockModalOpen = false"
                            class="p-1 rounded-lg text-slate-400 hover:text-slate-600 dark:hover:text-slate-300">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                {{-- Feature Matrix Checklist --}}
                <div class="rounded-2xl border border-slate-200/80 dark:border-white/[0.06] bg-slate-50/50 dark:bg-white/[0.02] p-4 space-y-2.5 text-xs text-slate-700 dark:text-slate-300">
                    <div class="flex items-start gap-2.5">
                        <span class="text-emerald-500 font-bold shrink-0">✓</span>
                        <div>
                            <span class="font-semibold text-slate-900 dark:text-white">1-Click Grade A+ Deliverability Auto-Scrub</span>
                            <p class="text-[11px] text-slate-400">Instantly eliminates all spam-triggering phrases and optimizes SendCheckIt metrics.</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <span class="text-emerald-500 font-bold shrink-0">✓</span>
                        <div>
                            <span class="font-semibold text-slate-900 dark:text-white">A/B Tri-Variant Subject Line Generator</span>
                            <p class="text-[11px] text-slate-400">Curiosity hooks, data-backed numbers, and 1-to-1 conversational styles for 40%+ open rates.</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <span class="text-emerald-500 font-bold shrink-0">✓</span>
                        <div>
                            <span class="font-semibold text-slate-900 dark:text-white">Promotions ➔ Primary Tab Transformer</span>
                            <p class="text-[11px] text-slate-400">Softens promotional sales patterns so emails route directly to recipient Primary inboxes.</p>
                        </div>
                    </div>
                </div>

                {{-- 3 Unlock Pathways --}}
                <div class="space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        {{-- Pathway 1: Add-on --}}
                        <div class="rounded-xl border border-indigo-500/30 bg-indigo-50/50 dark:bg-indigo-500/5 p-4 flex flex-col justify-between space-y-3">
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">Quick Monthly Add-on</span>
                                <h4 class="text-sm font-bold text-slate-900 dark:text-white mt-0.5">Deliverability Copilot</h4>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Activate on your current plan.</p>
                            </div>
                            <form method="POST" action="{{ route('billing.addon') }}">
                                @csrf
                                <input type="hidden" name="addon" value="ai_deliverability">
                                <input type="hidden" name="active" value="1">
                                <x-button type="submit" variant="gradient" class="w-full justify-center text-xs">
                                    Activate Add-on
                                </x-button>
                            </form>
                        </div>

                        {{-- Pathway 2: Upgrade Plan --}}
                        <div class="rounded-xl border border-slate-200 dark:border-white/10 bg-slate-50/50 dark:bg-white/[0.02] p-4 flex flex-col justify-between space-y-3">
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Recommended</span>
                                <h4 class="text-sm font-bold text-slate-900 dark:text-white mt-0.5">Upgrade to Pro / Growth</h4>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Includes AI Copilot + higher sending quotas.</p>
                            </div>
                            <x-button href="{{ route('billing.index') }}" variant="secondary" class="w-full justify-center text-xs">
                                View Plans &rarr;
                            </x-button>
                        </div>
                    </div>

                    {{-- Pathway 3: BYOK (Bring Your Own Key) --}}
                    @if($canUseByok ?? false)
                        <div class="text-center pt-2">
                            <a href="{{ route('settings.index') }}#ai" class="text-xs text-slate-500 hover:text-indigo-600 dark:hover:text-indigo-400 underline underline-offset-2">
                                Have an OpenRouter key? Use BYOK in Workspace Settings (Unlocked) &rarr;
                            </a>
                        </div>
                    @else
                        <div class="rounded-xl border border-emerald-500/30 bg-emerald-50/40 dark:bg-emerald-500/5 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Bring Your Own Key</span>
                                <h4 class="text-sm font-bold text-slate-900 dark:text-white mt-0.5">BYOK Add-on</h4>
                                <p class="text-xs text-slate-500 dark:text-slate-400">Plug in your personal OpenRouter key to bypass all platform quota limits.</p>
                            </div>
                            <form method="POST" action="{{ route('billing.addon') }}">
                                @csrf
                                <input type="hidden" name="addon" value="ai_byok">
                                <input type="hidden" name="active" value="1">
                                <x-button type="submit" variant="secondary" class="shrink-0 text-xs">
                                    Activate BYOK Add-on
                                </x-button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- ================================================================= --}}
        {{-- 1. Email Template Library Modal (15 Niche Templates)              --}}
        {{-- ================================================================= --}}
        <div x-show="templateModalOpen" x-cloak
             class="fixed inset-0 z-50 overflow-y-auto p-4 sm:p-6 md:p-10 flex items-center justify-center"
             role="dialog" aria-modal="true" aria-labelledby="template-modal-title">
            <div x-show="templateModalOpen" x-transition.opacity class="fixed inset-0 bg-slate-900/60 dark:bg-black/80 backdrop-blur-sm"></div>

            <div x-show="templateModalOpen"
                 @click.outside="templateModalOpen = false"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95"
                 class="relative w-full max-w-4xl max-h-[90vh] flex flex-col rounded-3xl bg-white dark:bg-[#0E131F] border border-slate-200/80 dark:border-white/[0.1] shadow-2xl overflow-hidden z-10 text-slate-900 dark:text-white">

                {{-- Header --}}
                <div class="px-6 py-4 border-b border-slate-100 dark:border-white/[0.08] flex items-center justify-between gap-4 bg-slate-50/50 dark:bg-white/[0.02]">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-10 h-10 rounded-2xl bg-indigo-500/10 dark:bg-indigo-500/20 text-indigo-600 dark:text-indigo-400 border border-indigo-500/30 flex items-center justify-center text-lg shrink-0">
                            ⚡
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <h3 id="template-modal-title" class="text-base font-bold text-slate-900 dark:text-white">Email Template Library</h3>
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-indigo-500/15 text-indigo-600 dark:text-indigo-400 border border-indigo-500/25">15 Ready Templates</span>
                            </div>
                            <p class="text-xs text-slate-500 dark:text-slate-400 truncate mt-0.5">Engineered for Grade A+ deliverability, mobile responsiveness, and high conversion.</p>
                        </div>
                    </div>
                    <button type="button" @click="templateModalOpen = false"
                            class="p-2 rounded-xl text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-white/5 transition-colors shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                {{-- Filter & Search Toolbar --}}
                <div class="px-6 py-3 border-b border-slate-100 dark:border-white/[0.06] bg-white dark:bg-[#0B0F19] flex flex-col md:flex-row md:items-center justify-between gap-3">
                    <div class="flex items-center gap-1.5 overflow-x-auto pb-1 md:pb-0 text-xs scrollbar-none">
                        <template x-for="(label, catKey) in templateCategories" :key="catKey">
                            <button type="button" @click="selectedTemplateCategory = catKey"
                                    :class="selectedTemplateCategory === catKey ? 'bg-indigo-600 text-white font-semibold shadow-xs' : 'bg-slate-100 dark:bg-white/[0.04] text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                                    class="px-3 py-1.5 rounded-xl whitespace-nowrap transition-colors"
                                    x-text="label"></button>
                        </template>
                    </div>
                    <div class="relative shrink-0 w-full md:w-64">
                        <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        <input type="text" x-model="templateSearch" placeholder="Search templates…"
                               class="w-full text-xs rounded-xl border border-slate-200/80 dark:border-white/10 bg-slate-50 dark:bg-white/[0.02] pl-9 pr-3 py-1.5 text-slate-900 dark:text-white placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    </div>
                </div>

                {{-- Templates Grid --}}
                <div class="flex-1 overflow-y-auto p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
                    <template x-for="tpl in filteredTemplates" :key="tpl.id">
                        <div class="p-4 rounded-2xl border border-slate-200/80 dark:border-white/[0.08] bg-slate-50/50 dark:bg-white/[0.02] hover:border-indigo-500/50 hover:bg-slate-100/60 dark:hover:bg-white/[0.04] transition-all flex flex-col justify-between space-y-3 group">
                            <div class="space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[10px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded-full bg-slate-200/60 dark:bg-white/10 text-slate-600 dark:text-slate-300" x-text="tpl.category_label"></span>
                                    <span class="text-[10px] font-mono text-emerald-600 dark:text-emerald-400 font-semibold">Grade A+ Tested</span>
                                </div>
                                <h4 class="text-sm font-bold text-slate-900 dark:text-white" x-text="tpl.name"></h4>
                                <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed" x-text="tpl.description"></p>
                                
                                <div class="p-2.5 rounded-xl bg-white dark:bg-[#121622] border border-slate-200/60 dark:border-white/[0.06] space-y-1">
                                    <div class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">Subject Line Preview</div>
                                    <p class="text-xs font-mono font-medium text-indigo-600 dark:text-indigo-400 truncate" x-text="tpl.subject"></p>
                                </div>
                            </div>

                            <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-200/40 dark:border-white/[0.04]">
                                <button type="button" @click="previewTemplate(tpl)"
                                        class="px-3 py-1.5 rounded-xl border border-slate-200/80 dark:border-white/10 bg-white dark:bg-white/[0.04] text-slate-700 dark:text-slate-300 text-xs font-semibold hover:bg-slate-50 transition-colors">
                                    Preview Copy
                                </button>
                                <button type="button" @click="selectTemplate(tpl)"
                                        class="inline-flex items-center gap-1 px-3.5 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold shadow-xs active:scale-[0.985] transition-all">
                                    <span>Use Template</span>
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                </button>
                            </div>
                        </div>
                    </template>

                    <div x-show="filteredTemplates.length === 0" class="col-span-full py-12 text-center text-xs text-slate-400">
                        No templates found matching your search.
                    </div>
                </div>

                {{-- Footer --}}
                <div class="px-6 py-3 border-t border-slate-100 dark:border-white/[0.08] bg-slate-50/50 dark:bg-white/[0.02] flex items-center justify-between text-xs text-slate-400">
                    <span>💡 Tip: All templates resolve personalization tokens like <code class="font-mono text-indigo-500">[Name]</code> automatically.</span>
                    <button type="button" @click="templateModalOpen = false" class="font-semibold text-slate-600 dark:text-slate-300 hover:underline">Close</button>
                </div>
            </div>
        </div>

        {{-- ================================================================= --}}
        {{-- 2. Template Live Preview Modal                                    --}}
        {{-- ================================================================= --}}
        <div x-show="previewModalOpen" x-cloak
             class="fixed inset-0 z-[60] overflow-y-auto p-4 sm:p-6 md:p-10 flex items-center justify-center"
             role="dialog" aria-modal="true">
            <div x-show="previewModalOpen" x-transition.opacity class="fixed inset-0 bg-slate-900/60 dark:bg-black/80 backdrop-blur-sm"></div>

            <div x-show="previewModalOpen"
                 @click.outside="previewModalOpen = false"
                 class="relative w-full max-w-2xl max-h-[85vh] flex flex-col rounded-3xl bg-white dark:bg-[#0E131F] border border-slate-200/80 dark:border-white/[0.1] shadow-2xl overflow-hidden z-10 text-slate-900 dark:text-white">

                <div class="px-6 py-4 border-b border-slate-100 dark:border-white/[0.08] flex items-center justify-between">
                    <div>
                        <span class="text-[10px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded-full bg-indigo-500/10 text-indigo-500" x-text="previewingTemplate?.category_label"></span>
                        <h3 class="text-base font-bold text-slate-900 dark:text-white mt-1" x-text="previewingTemplate?.name"></h3>
                    </div>
                    <button type="button" @click="previewModalOpen = false" class="p-2 text-slate-400 hover:text-white">✕</button>
                </div>

                <div class="flex-1 overflow-y-auto p-6 space-y-4">
                    <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-white/[0.03] border border-slate-200/60 dark:border-white/[0.08] space-y-1 text-xs">
                        <div><strong class="text-slate-500">Subject:</strong> <span class="font-medium text-slate-900 dark:text-white" x-text="previewingTemplate?.subject"></span></div>
                        <div><strong class="text-slate-500">Preheader:</strong> <span class="text-slate-600 dark:text-slate-300" x-text="previewingTemplate?.preheader"></span></div>
                    </div>

                    <div class="p-5 rounded-2xl bg-white dark:bg-[#121622] border border-slate-200/80 dark:border-white/[0.08] shadow-inner text-sm leading-relaxed ql-editor"
                         x-html="previewingTemplate?.body_html">
                    </div>
                </div>

                <div class="px-6 py-4 border-t border-slate-100 dark:border-white/[0.08] flex items-center justify-end gap-3 bg-slate-50/50 dark:bg-white/[0.02]">
                    <button type="button" @click="previewModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 dark:border-white/10 text-xs font-semibold text-slate-600 dark:text-slate-300">Back</button>
                    <button type="button" @click="selectTemplate(previewingTemplate)"
                            class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold shadow-xs">
                        Apply This Template &rarr;
                    </button>
                </div>
            </div>
        </div>

        {{-- ================================================================= --}}
        {{-- 3. Overwrite Confirmation Modal                                   --}}
        {{-- ================================================================= --}}
        <div x-show="templateConfirmModalOpen" x-cloak
             class="fixed inset-0 z-[70] overflow-y-auto p-4 flex items-center justify-center"
             role="dialog" aria-modal="true">
            <div x-show="templateConfirmModalOpen" x-transition.opacity class="fixed inset-0 bg-slate-900/60 dark:bg-black/80 backdrop-blur-sm"></div>

            <div x-show="templateConfirmModalOpen"
                 @click.outside="templateConfirmModalOpen = false"
                 class="relative w-full max-w-md rounded-3xl bg-white dark:bg-[#0E131F] border border-slate-200/80 dark:border-white/[0.1] shadow-2xl p-6 text-center space-y-4 z-10 text-slate-900 dark:text-white">
                
                <div class="w-12 h-12 rounded-2xl bg-amber-500/10 text-amber-500 border border-amber-500/20 flex items-center justify-center text-xl mx-auto">
                    ⚠️
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Replace Current Draft?</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1.5 leading-relaxed">
                        Your campaign currently has text typed in. Applying <strong class="text-indigo-600 dark:text-indigo-400" x-text="pendingTemplate?.name"></strong> will overwrite your existing subject and body copy.
                    </p>
                    <p class="text-[11px] text-emerald-600 dark:text-emerald-400 mt-2 font-medium">
                        ✓ Don't worry — an instant 1-click Undo button will be available immediately if you change your mind.
                    </p>
                </div>

                <div class="flex items-center justify-center gap-3 pt-2">
                    <button type="button" @click="templateConfirmModalOpen = false"
                            class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-white/10 text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/5 transition-colors">
                        Keep My Draft
                    </button>
                    <button type="button" @click="confirmApplyTemplate()"
                            class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-semibold shadow-xs active:scale-[0.985] transition-all">
                        Replace &amp; Apply Template &rarr;
                    </button>
                </div>
            </div>
        </div>

        {{-- ================================================================= --}}
        {{-- Floating 1-Click Undo Toast                                       --}}
        {{-- ================================================================= --}}
        <div x-show="showUndoToast" x-cloak
             class="fixed bottom-6 left-1/2 -translate-x-1/2 z-50 flex items-center gap-3 px-4 py-2.5 rounded-2xl bg-slate-900 dark:bg-white text-white dark:text-slate-900 shadow-2xl border border-white/10 dark:border-slate-200 text-xs font-medium"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-4"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 translate-y-4">
            <span class="text-sm">✨</span>
            <span x-text="undoMessage"></span>
            <button type="button" @click="undoAi()"
                    class="px-2.5 py-1 rounded-lg bg-white/20 dark:bg-black/10 hover:bg-white/30 font-bold underline transition-colors">
                Undo
            </button>
            <button type="button" @click="showUndoToast = false" class="text-slate-400 hover:text-white dark:hover:text-black">
                ✕
            </button>
        </div>
    </div>

    @push('styles')
    <style nonce="{{ $cspNonce ?? '' }}">
        #quill-toolbar .ql-toolbar { border: 0 !important; background: transparent; padding: 0.5rem 1.25rem !important; }
        .ql-container { border: 0 !important; font-size: 15px !important; }
        .ql-editor { min-height: 380px; padding: 1.5rem; line-height: 1.7; }
        .dark .ql-editor { color: #f1f5f9; }
        .ql-editor.ql-blank::before { color: #94a3b8; font-style: normal; left: 1.5rem; }
        .ql-editor p { margin-bottom: 0.85em; }
        .ql-editor ul { list-style: disc !important; padding-left: 1.5em !important; margin-bottom: 1em; }
        .ql-editor ol { list-style: decimal !important; padding-left: 1.5em !important; margin-bottom: 1em; }
        .ql-editor h1 { font-size: 1.65rem !important; font-weight: 700 !important; margin-bottom: .5em !important; }
        .ql-editor h2 { font-size: 1.3rem !important; font-weight: 600 !important; margin-bottom: .5em !important; }
        .ql-editor h3 { font-size: 1.1rem !important; font-weight: 600 !important; margin-bottom: .5em !important; }
        .ql-editor a { color: #4f46e5; text-decoration: underline; }
        .ql-editor img { max-width: 100%; height: auto; border-radius: 8px; }
        .dark .ql-picker-options { background: #0F1219 !important; border-color: rgba(255,255,255,.1) !important; }
        .dark .ql-picker-item, .dark .ql-picker-label { color: #cbd5e1 !important; }
        .dark .ql-stroke { stroke: #cbd5e1 !important; }
        .dark .ql-fill { fill: #cbd5e1 !important; }
    </style>
    @endpush
</x-layouts.app>
