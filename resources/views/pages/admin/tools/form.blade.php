@php
    $faqRows = old('faqs', $tool->faqs ?? []);
    if (! is_array($faqRows) || $faqRows === []) {
        $faqRows = [['question' => '', 'answer' => '']];
    }
    $selectedServices = old('related_services', $tool->related_services ?? []);
    if (! is_array($selectedServices)) {
        $selectedServices = [];
    }
@endphp

<x-layouts::admin :title="$tool->name">
    <x-admin.header :title="$tool->name" :back="route('admin.tools.index')" :back-label="__('Tools')">
        @if (in_array($tool->slug, ['zimbabwe-vat-calculator', 'zimra-paye-nssa-calculator'], true))
            <x-ui.button variant="secondary" href="{{ route('admin.tools.tax-rates.edit') }}">
                <x-ui.icon name="percent" size="16px" />
                {{ __('Edit ZIMRA & NSSA Rates') }}
            </x-ui.button>
        @endif
        @if ($tool->is_published)
            <x-ui.button variant="quiet" href="{{ route('tools.show', $tool->slug) }}" target="_blank" rel="noopener">
                <x-ui.icon name="arrow-square-out" size="16px" />
                {{ __('View tool') }}
            </x-ui.button>
        @endif
    </x-admin.header>

    <form method="POST" action="{{ route('admin.tools.update', $tool) }}" class="mt-6">
        @csrf
        @method('PUT')

        <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_320px]">
            <div class="flex flex-col gap-4">
                {{-- Core details --}}
                <x-ui.card>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="card-title">{{ __('Tool details') }}</h2>
                        <span class="font-mono text-meta text-muted">/tools/{{ $tool->slug }}</span>
                    </div>

                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <x-ui.field :label="__('Tool name')" for="name" :error="$errors->first('name')" class="sm:col-span-2">
                            <x-ui.input id="name" name="name" :value="old('name', $tool->name)" required />
                        </x-ui.field>

                        <x-ui.field :label="__('Short name (breadcrumbs & cards)')" for="short_name" :error="$errors->first('short_name')">
                            <x-ui.input id="short_name" name="short_name" :value="old('short_name', $tool->short_name)" required />
                        </x-ui.field>

                        <x-ui.field :label="__('Category')" for="category" :error="$errors->first('category')">
                            <x-ui.input id="category" name="category" :value="old('category', $tool->category)" required />
                        </x-ui.field>

                        <x-ui.field :label="__('Eyebrow label')" for="eyebrow" :error="$errors->first('eyebrow')">
                            <x-ui.input id="eyebrow" name="eyebrow" :value="old('eyebrow', $tool->eyebrow)" placeholder="Interactive Tool · ..." />
                        </x-ui.field>

                        <x-ui.field :label="__('Last updated badge')" for="last_updated" :error="$errors->first('last_updated')">
                            <x-ui.input id="last_updated" name="last_updated" :value="old('last_updated', $tool->last_updated)" placeholder="December 2026" />
                        </x-ui.field>

                        <x-ui.field :label="__('Icon')" for="icon" :error="$errors->first('icon')">
                            <x-ui.select id="icon" name="icon">
                                @foreach ($iconOptions as $iconKey => $iconLabel)
                                    <option value="{{ $iconKey }}" @selected(old('icon', $tool->icon) === $iconKey)>{{ $iconLabel }} ({{ $iconKey }})</option>
                                @endforeach
                                @if (! array_key_exists(old('icon', $tool->icon), $iconOptions) && old('icon', $tool->icon))
                                    <option value="{{ old('icon', $tool->icon) }}" selected>{{ old('icon', $tool->icon) }}</option>
                                @endif
                            </x-ui.select>
                        </x-ui.field>

                        <x-ui.field :label="__('Header banner image')" for="image" :error="$errors->first('image')">
                            <x-ui.select id="image" name="image">
                                @foreach ($imageSubjects as $subjectKey => $subjectLabel)
                                    <option value="{{ $subjectKey }}" @selected(old('image', $tool->image ?: 'registration') === $subjectKey)>{{ $subjectLabel }}</option>
                                @endforeach
                            </x-ui.select>
                        </x-ui.field>

                        <x-ui.field :label="__('Lead description')" for="lead" :error="$errors->first('lead')" class="sm:col-span-2">
                            <x-ui.textarea id="lead" name="lead" rows="3" required>{{ old('lead', $tool->lead) }}</x-ui.textarea>
                        </x-ui.field>
                    </div>
                </x-ui.card>

                {{-- AEO Quick Answer & Disclaimer --}}
                <x-ui.card>
                    <h2 class="card-title">{{ __('AEO summary & disclaimer') }}</h2>
                    <p class="card-body mt-1">{{ __('The "How this tool works" summary appears directly under the hero and feeds AI answer engines. Keep it direct and factual.') }}</p>

                    <div class="mt-4 flex flex-col gap-4">
                        <x-ui.field :label="__('How this tool works (Quick answer)')" for="quick_answer" :error="$errors->first('quick_answer')">
                            <x-ui.textarea id="quick_answer" name="quick_answer" rows="4">{{ old('quick_answer', $tool->quick_answer) }}</x-ui.textarea>
                        </x-ui.field>

                        <x-ui.field :label="__('Indicative disclaimer')" for="disclaimer" :error="$errors->first('disclaimer')">
                            <x-ui.textarea id="disclaimer" name="disclaimer" rows="3">{{ old('disclaimer', $tool->disclaimer) }}</x-ui.textarea>
                        </x-ui.field>
                    </div>
                </x-ui.card>

                {{-- Cost Estimator Statutory Notes & Turnarounds (only for Cost Calculator) --}}
                @if ($isCostEstimator && is_array($costEstimator))
                    <x-ui.card>
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h2 class="card-title">{{ __('Cost Estimator statutory notes & turnarounds') }}</h2>
                                <p class="card-body mt-1">
                                    {{ __('ITM professional fees sync automatically from') }}
                                    <a href="{{ route('admin.services.index') }}" class="font-medium text-teal hover:underline">{{ __('Services') }}</a>.
                                    {{ __('Use these fields to update official statutory fee figures (leave blank if confirmed on quotation), statutory notes and estimated turnarounds.') }}
                                </p>
                            </div>
                            <x-ui.badge :variant="$hasCustomCostEstimator ? 'info' : 'neutral'">
                                {{ $hasCustomCostEstimator ? __('Custom overrides') : __('Default config') }}
                            </x-ui.badge>
                        </div>

                        <h3 class="mt-5 text-meta font-semibold uppercase tracking-wider text-teal">{{ __('Entity types') }}</h3>
                        <div class="mt-3 flex flex-col gap-3">
                            @foreach ($costEstimator['entities'] ?? [] as $entity)
                                @php $eid = $entity['id']; @endphp
                                <div class="rounded-control border border-line bg-page p-3.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="font-semibold text-navy">{{ $entity['label'] }}</p>
                                        <span class="font-mono text-[12px] text-muted">{{ $entity['service_slug'] }}</span>
                                    </div>
                                    <div class="mt-3 grid gap-3 sm:grid-cols-3">
                                        <x-ui.field :label="__('Statutory fee (USD)')" for="entity_fee_{{ $eid }}">
                                            <x-ui.input
                                                id="entity_fee_{{ $eid }}"
                                                name="estimator_entities[{{ $eid }}][statutory_fee_usd]"
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                placeholder="{{ __('Quoted separately') }}"
                                                :value="old('estimator_entities.'.$eid.'.statutory_fee_usd', $entity['statutory_fee_usd'])"
                                            />
                                        </x-ui.field>
                                        <x-ui.field :label="__('Estimated turnaround')" for="entity_turnaround_{{ $eid }}" class="sm:col-span-2">
                                            <x-ui.input
                                                id="entity_turnaround_{{ $eid }}"
                                                name="estimator_entities[{{ $eid }}][turnaround]"
                                                :value="old('estimator_entities.'.$eid.'.turnaround', $entity['turnaround'] ?? '')"
                                            />
                                        </x-ui.field>
                                        <x-ui.field :label="__('Statutory fee note')" for="entity_note_{{ $eid }}" class="sm:col-span-3">
                                            <x-ui.input
                                                id="entity_note_{{ $eid }}"
                                                name="estimator_entities[{{ $eid }}][statutory_note]"
                                                :value="old('estimator_entities.'.$eid.'.statutory_note', $entity['statutory_note'] ?? '')"
                                            />
                                        </x-ui.field>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <h3 class="mt-6 text-meta font-semibold uppercase tracking-wider text-teal">{{ __('Optional add-ons') }}</h3>
                        <div class="mt-3 flex flex-col gap-3">
                            @foreach ($costEstimator['addons'] ?? [] as $addon)
                                @php $aid = $addon['id']; @endphp
                                <div class="rounded-control border border-line bg-page p-3.5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="font-semibold text-navy">{{ $addon['label'] }}</p>
                                        <span class="font-mono text-[12px] text-muted">{{ $addon['service_slug'] }}</span>
                                    </div>
                                    <div class="mt-3 grid gap-3 sm:grid-cols-3">
                                        <x-ui.field :label="__('Statutory fee (USD)')" for="addon_fee_{{ $aid }}">
                                            <x-ui.input
                                                id="addon_fee_{{ $aid }}"
                                                name="estimator_addons[{{ $aid }}][statutory_fee_usd]"
                                                type="number"
                                                step="0.01"
                                                min="0"
                                                placeholder="{{ __('Quoted separately') }}"
                                                :value="old('estimator_addons.'.$aid.'.statutory_fee_usd', $addon['statutory_fee_usd'])"
                                            />
                                        </x-ui.field>
                                        <x-ui.field :label="__('Statutory fee note')" for="addon_note_{{ $aid }}" class="sm:col-span-2">
                                            <x-ui.input
                                                id="addon_note_{{ $aid }}"
                                                name="estimator_addons[{{ $aid }}][statutory_note]"
                                                :value="old('estimator_addons.'.$aid.'.statutory_note', $addon['statutory_note'] ?? '')"
                                            />
                                        </x-ui.field>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </x-ui.card>
                @endif

                {{-- Related services --}}
                <x-ui.card>
                    <h2 class="card-title">{{ __('Related services') }}</h2>
                    <p class="card-body mt-1">{{ __('Choose which ITM services appear in the "Let ITM handle the filing" card below this tool.') }}</p>

                    <div class="mt-4 grid gap-2 sm:grid-cols-2">
                        @foreach ($services as $service)
                            <x-ui.choice
                                type="checkbox"
                                name="related_services[]"
                                :value="$service->slug"
                                :checked="in_array($service->slug, $selectedServices, true)"
                            >
                                <span class="font-medium text-navy">{{ $service->name }}</span>
                                @unless ($service->is_published)
                                    <span class="ms-1 text-[12px] text-muted">({{ __('Draft') }})</span>
                                @endunless
                            </x-ui.choice>
                        @endforeach
                    </div>
                </x-ui.card>

                {{-- Repeatable FAQs --}}
                <x-ui.card
                    x-data="{
                        faqs: @js(array_values($faqRows)),
                        addFaq() {
                            if (this.faqs.length < 20) {
                                this.faqs.push({ question: '', answer: '' });
                            }
                        },
                        removeFaq(index) {
                            this.faqs.splice(index, 1);
                            if (this.faqs.length === 0) {
                                this.faqs.push({ question: '', answer: '' });
                            }
                        }
                    }"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="card-title">{{ __('Tool FAQs') }}</h2>
                            <p class="card-body mt-1">{{ __('Rendered in the tool FAQ accordion and output automatically as FAQPage JSON-LD structured data.') }}</p>
                        </div>
                        <x-ui.button type="button" variant="secondary" class="min-h-9 px-3 py-1.5 text-meta" @click="addFaq()">
                            <x-ui.icon name="plus" size="14px" />
                            {{ __('Add FAQ') }}
                        </x-ui.button>
                    </div>

                    <div class="mt-4 flex flex-col gap-3">
                        <template x-for="(faq, idx) in faqs" :key="idx">
                            <div class="rounded-control border border-line bg-page p-3.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-meta font-semibold text-navy" x-text="`FAQ #${idx + 1}`"></span>
                                    <button
                                        type="button"
                                        @click="removeFaq(idx)"
                                        class="inline-flex items-center gap-1 rounded-control px-2 py-1 text-[12px] font-medium text-muted transition-colors hover:bg-red-50 hover:text-red-700 dark:hover:bg-red-950/40 dark:hover:text-red-300"
                                    >
                                        <x-ui.icon name="trash" size="14px" />
                                        {{ __('Remove') }}
                                    </button>
                                </div>

                                <div class="mt-2.5 flex flex-col gap-3">
                                    <div>
                                        <label :for="`faq-q-${idx}`" class="field-label">{{ __('Question') }}</label>
                                        <input
                                            :id="`faq-q-${idx}`"
                                            type="text"
                                            :name="`faqs[${idx}][question]`"
                                            x-model="faq.question"
                                            class="input mt-1"
                                            placeholder="{{ __('Enter a common client question…') }}"
                                        >
                                    </div>
                                    <div>
                                        <label :for="`faq-a-${idx}`" class="field-label">{{ __('Answer') }}</label>
                                        <textarea
                                            :id="`faq-a-${idx}`"
                                            rows="3"
                                            :name="`faqs[${idx}][answer]`"
                                            x-model="faq.answer"
                                            class="input mt-1"
                                            placeholder="{{ __('Enter a clear, direct answer…') }}"
                                        ></textarea>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </x-ui.card>
            </div>

            {{-- Right sidebar --}}
            <aside class="flex flex-col gap-4">
                <x-ui.card class="elev-md">
                    <h2 class="card-title">{{ __('Visibility & ordering') }}</h2>
                    <div class="mt-4 flex flex-col gap-4">
                        <x-ui.field :label="__('Display order')" for="position" :hint="__('Lower numbers appear first. Top 3 published tools appear on the homepage.')" :error="$errors->first('position')">
                            <x-ui.input id="position" name="position" type="number" min="0" max="65535" :value="old('position', $tool->position)" required />
                        </x-ui.field>

                        <x-ui.choice type="checkbox" name="is_published" value="1" :checked="(bool) old('is_published', $tool->is_published)">
                            {{ __('Published on public site') }}
                        </x-ui.choice>

                        <x-ui.choice type="checkbox" name="is_indexable" value="1" :checked="(bool) old('is_indexable', $tool->is_indexable)">
                            {{ __('Allow search engines (sitemap & index)') }}
                        </x-ui.choice>

                        <x-ui.button type="submit" class="btn-block">{{ __('Save tool') }}</x-ui.button>
                    </div>
                </x-ui.card>

                <x-ui.card>
                    <h2 class="card-title">{{ __('Search engines (SEO)') }}</h2>
                    <div class="mt-4 flex flex-col gap-4">
                        <x-ui.field :label="__('SEO title')" for="seo_title" :error="$errors->first('seo_title')">
                            <x-ui.input id="seo_title" name="seo_title" :value="old('seo_title', $tool->seo_title)" />
                        </x-ui.field>
                        <x-ui.field :label="__('Meta description')" for="meta_description" :error="$errors->first('meta_description')">
                            <x-ui.textarea id="meta_description" name="meta_description" rows="4">{{ old('meta_description', $tool->meta_description) }}</x-ui.textarea>
                        </x-ui.field>
                    </div>
                </x-ui.card>

                @if ($isCostEstimator && $hasCustomCostEstimator)
                    <x-ui.card>
                        <h2 class="card-title">{{ __('Reset estimator notes') }}</h2>
                        <p class="card-body mt-1">{{ __('Restore bundled default statutory notes and turnarounds for the Cost Estimator.') }}</p>
                        <x-ui.button
                            type="submit"
                            form="reset-estimator-form"
                            variant="quiet"
                            class="btn-block mt-4"
                        >
                            {{ __('Reset statutory notes to defaults') }}
                        </x-ui.button>
                    </x-ui.card>
                @endif
            </aside>
        </div>
    </form>

    @if ($isCostEstimator && $hasCustomCostEstimator)
        <form id="reset-estimator-form" method="POST" action="{{ route('admin.tools.estimator.reset', $tool) }}" class="hidden">
            @csrf
        </form>
    @endif
</x-layouts::admin>
