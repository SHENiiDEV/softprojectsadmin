@php
    $inp = 'w-full px-4 py-2.5 bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800/80 rounded-xl text-sm text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500/20 focus:border-sky-500 transition-all duration-200';
    $lbl = 'block text-xs font-semibold uppercase tracking-wider text-slate-400 dark:text-slate-500 mb-2';
    $card = 'bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800/80 rounded-2xl p-6 shadow-sm space-y-5';
    $canPartners = config('features.partners') && auth()->user()->can('manage_partners');
    $sym = ['EUR' => '€', 'GBP' => '£'];
    $tabs = ['general' => 'General', 'clients' => 'Clients & terms', 'director' => 'Director & curator', 'contacts' => 'Contacts', 'banks' => 'Banks & notes'];
    $errorTabs = [];
    foreach ($errors->keys() as $k) {
        $errorTabs[] = match (true) {
            str_starts_with($k, 'links') || $k === 'client_id' => 'clients',
            in_array($k, ['director_name', 'director_fee_status', 'ubo', 'curator_monthly_fee', 'curator_user_id', 'curator_fee_start', 'company_country', 'director_country', 'billing_mode'], true) => 'director',
            in_array($k, ['phone_krisp', 'phone_zadarma', 'email_corporate', 'email_private'], true) => 'contacts',
            in_array($k, ['settlement_bank_1', 'settlement_bank_2', 'notes'], true) => 'banks',
            default => 'general',
        };
    }
    $errorTabs = array_unique($errorTabs);
@endphp
<div class="space-y-6" x-data="{ tab: 'general' }">
    <x-slot name="header">
        Edit Company: {{ $project->name }}
    </x-slot>

    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <div>
            <a href="{{ route('projects.show', $project->id) }}" wire:navigate class="text-xs font-semibold uppercase tracking-wider text-slate-400 hover:text-sky-600">← Back to company</a>
            <h1 class="font-outfit font-extrabold text-2xl text-slate-800 dark:text-white tracking-tight mt-1">{{ $project->name }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Each group of settings lives in its own section. Nothing is saved until you press Save.</p>
        </div>
    </div>

    <form wire:submit="save" class="space-y-6">
        <!-- Section navigation -->
        <div class="flex gap-1 overflow-x-auto border-b border-slate-200 dark:border-slate-800">
            @foreach($tabs as $key => $label)
                <button type="button" @click="tab = '{{ $key }}'"
                    :class="tab === '{{ $key }}' ? 'border-sky-500 text-sky-600 dark:text-sky-400' : 'border-transparent text-slate-500 hover:text-slate-700 dark:hover:text-slate-200'"
                    class="px-4 py-2.5 text-sm font-semibold border-b-2 whitespace-nowrap -mb-px transition-colors">
                    {{ $label }}
                    @if(in_array($key, $errorTabs, true))<span class="ml-1 inline-block w-2 h-2 rounded-full bg-rose-500 align-middle"></span>@endif
                </button>
            @endforeach
        </div>

        <!-- GENERAL -->
        <div x-show="tab === 'general'" class="{{ $card }}">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="md:col-span-2">
                    <label class="{{ $lbl }}">Company name <span class="text-rose-500">*</span></label>
                    <input type="text" wire:model="name" class="{{ $inp }}" placeholder="e.g. Alpha Technology Ltd">
                    @error('name') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="{{ $lbl }}">Website</label>
                    <input type="text" wire:model="website" class="{{ $inp }}" placeholder="https://example.com">
                    @error('website') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="{{ $lbl }}">MCC code (industry)</label>
                    <input type="text" wire:model="mcc" class="{{ $inp }}" placeholder="e.g. 5732">
                    @error('mcc') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="{{ $lbl }}">Status</label>
                    <select wire:model="status" class="{{ $inp }}">
                        <option value="onboarding">Onboarding</option>
                        <option value="active">Active</option>
                        <option value="suspended">Suspended</option>
                    </select>
                    @error('status') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="{{ $lbl }}">Integration status</label>
                    <select wire:model="integration_status" class="{{ $inp }}">
                        <option value="pending">Pending</option>
                        <option value="in_progress">In progress</option>
                        <option value="completed">Completed</option>
                    </select>
                    @error('integration_status') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="{{ $lbl }}">Assigned manager</label>
                    <select wire:model="manager_id" class="{{ $inp }}">
                        <option value="">Not assigned</option>
                        @foreach($managers as $manager)
                            <option value="{{ $manager->id }}">{{ $manager->name }}</option>
                        @endforeach
                    </select>
                    @error('manager_id') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <!-- CLIENTS & TERMS -->
        <div x-show="tab === 'clients'" x-cloak class="{{ $card }}">
            <div>
                <h2 class="font-outfit font-bold text-lg text-slate-800 dark:text-white">Clients</h2>
                <p class="text-xs text-slate-400 mt-0.5">Who this company works for, and on what partner terms.</p>
            </div>
            <div>
                            <div class="space-y-2">
                                @foreach($links as $i => $link)
                                    <div class="flex flex-wrap items-center gap-2 p-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800/80" wire:key="link-{{ $link['client_id'] }}">
                                        <span class="font-semibold text-sm text-slate-800 dark:text-slate-100 mr-auto">{{ $linkedClientNames[$link['client_id']] ?? '#'.$link['client_id'] }}</span>
                                        @if($client_id === $link['client_id'])
                                            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-sky-100 text-sky-700 dark:bg-sky-950/40 dark:text-sky-300" title="Billed for the company and the director">Main client</span>
                                        @else
                                            <button type="button" wire:click="makeMain({{ $link['client_id'] }})" class="text-[11px] font-semibold text-slate-400 hover:text-sky-600">Make main</button>
                                        @endif
                                        @if(config('features.partners') && auth()->user()->can('manage_partners'))
                                            <select wire:model.live="links.{{ $i }}.partner_model" class="px-3 py-1.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg text-xs">
                                                <option value="">Terms: client default</option>
                                                <option value="fixed">Fixed</option>
                                                <option value="percent">Percent</option>
                                            </select>
                                            @if(($links[$i]['partner_model'] ?? '') === 'percent')
                                                <span class="flex items-center gap-1">
                                                    <input type="number" step="0.001" min="0" max="100" wire:model="links.{{ $i }}.percent_rate" placeholder="0.4" class="w-20 px-2 py-1.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg text-xs">
                                                    <span class="text-xs text-slate-400">% of turnover</span>
                                                </span>
                                                @error('links.'.$i.'.percent_rate') <span class="text-[11px] text-rose-500">{{ $message }}</span> @enderror
                                            @endif
                                        @endif
                                        <button type="button" wire:click="removeLink({{ $link['client_id'] }})" class="text-slate-400 hover:text-rose-500" title="Remove client"><i class="fa-solid fa-xmark"></i></button>
                                    </div>
                                @endforeach
                            </div>
                            <div class="mt-2" wire:key="link-picker-{{ collect($links)->pluck('client_id')->implode('-') }}">
                                <x-client-select model="newLinkClient" :live="true" :exclude="collect($links)->pluck('client_id')->all()" :clients="$clients" placeholder="Add a client..." />
                            </div>
                            <p class="text-[11px] text-slate-400 mt-1.5">The same company can sit under several clients, each with its own partner terms. The main client pays for the company itself and the director.</p>
                            @error('links.*.client_id') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                        </div>
            @if($canPartners)
                <div class="pt-5 border-t border-slate-100 dark:border-slate-800/60 space-y-3">
                    <h3 class="font-outfit font-bold text-slate-800 dark:text-white">Billing</h3>
                    <div class="max-w-xs">
                        <label class="{{ $lbl }}">Billing mode</label>
                        <select wire:model="billing_mode" class="{{ $inp }}">
                            <option value="">Subscription (default)</option>
                            <option value="subscription">Subscription</option>
                            <option value="project_sale">Project sale</option>
                        </select>
                    </div>
                    @if($clientPrice && count($clientPrice['lines']))
                        <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-sm">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">Main client pays per month</p>
                            @foreach($clientPrice['lines'] as $line)
                                <div class="flex justify-between"><span>{{ $line['label'] }}</span><span class="tabular-nums">{{ $sym[$line['currency']] ?? $line['currency'] }}{{ number_format($line['amount'], 2) }}</span></div>
                            @endforeach
                            <div class="flex justify-between font-bold border-t border-slate-100 dark:border-slate-800 mt-2 pt-2">
                                <span>Total</span>
                                <span class="tabular-nums">{{ collect($clientPrice['totals'])->map(fn ($sum, $cur) => ($sym[$cur] ?? $cur).number_format($sum, 2))->implode(' + ') }}</span>
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </div>

        <!-- DIRECTOR & CURATOR -->
        <div x-show="tab === 'director'" x-cloak class="space-y-6">
            <div class="{{ $card }}">
                <h2 class="font-outfit font-bold text-lg text-slate-800 dark:text-white">Director</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <label class="{{ $lbl }}">Director full name <span class="text-rose-500">*</span></label>
                        <input type="text" wire:model="director_name" class="{{ $inp }}" placeholder="Director name">
                        @error('director_name') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="{{ $lbl }}">Fee paid status</label>
                        <select wire:model="director_fee_status" class="{{ $inp }}">
                            <option value="unpaid">Unpaid</option>
                            <option value="paid">Paid</option>
                            <option value="pending">Pending</option>
                        </select>
                        @error('director_fee_status') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    @if($canPartners)
                        <div>
                            <label class="{{ $lbl }}">Company country</label>
                            <select wire:model.live="company_country" class="{{ $inp }}">
                                <option value="">Not set</option>
                                @foreach(array_keys(config('partners.client_prices.company')) as $cc)<option value="{{ $cc }}">{{ $cc }}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label class="{{ $lbl }}">Director country</label>
                            <select wire:model.live="director_country" class="{{ $inp }}">
                                <option value="">Not set</option>
                                @foreach(array_keys(config('partners.client_prices.director')) as $dc)<option value="{{ $dc }}">{{ $dc }}</option>@endforeach
                            </select>
                        </div>
                    @endif
                </div>
            </div>

            <div class="{{ $card }}">
                <h2 class="font-outfit font-bold text-lg text-slate-800 dark:text-white">Director curator</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div class="md:col-span-2">
                        <label class="{{ $lbl }}">Curator (as written on the card)</label>
                        <input type="text" wire:model="ubo" class="{{ $inp }}" placeholder="e.g. David (SuperVerify)">
                        @error('ubo') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                    </div>
                    @if($canPartners)
                        <div class="md:col-span-2 grid grid-cols-1 sm:grid-cols-3 gap-4 p-4 rounded-xl bg-violet-50/60 dark:bg-violet-950/20 border border-violet-100 dark:border-violet-900/40">
                            <div>
                                <label class="{{ $lbl }}">Curator (user who is paid)</label>
                                <select wire:model="curator_user_id" class="{{ $inp }}">
                                    <option value="">Not linked</option>
                                    @foreach($curatorCandidates as $cu)<option value="{{ $cu->id }}">{{ $cu->name }}</option>@endforeach
                                </select>
                            </div>
                            <div>
                                <label class="{{ $lbl }}">Monthly fee (EUR)</label>
                                <input type="number" step="0.01" wire:model="curator_monthly_fee" class="{{ $inp }}">
                                @error('curator_monthly_fee') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="{{ $lbl }}">Fee starts</label>
                                <input type="date" wire:model="curator_fee_start" class="{{ $inp }}">
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- CONTACTS -->
        <div x-show="tab === 'contacts'" x-cloak class="{{ $card }}">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="{{ $lbl }}">Phone (Krisp)</label>
                    <input type="text" wire:model="phone_krisp" class="{{ $inp }}" placeholder="+123456789">
                    @error('phone_krisp') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="{{ $lbl }}">Phone (Zadarma)</label>
                    <input type="text" wire:model="phone_zadarma" class="{{ $inp }}" placeholder="+123456789">
                    @error('phone_zadarma') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="{{ $lbl }}">Email (corporate)</label>
                    <input type="email" wire:model="email_corporate" class="{{ $inp }}" placeholder="corp@company.com">
                    @error('email_corporate') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="{{ $lbl }}">Email (private)</label>
                    <input type="email" wire:model="email_private" class="{{ $inp }}" placeholder="owner@gmail.com">
                    @error('email_private') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <!-- BANKS & NOTES -->
        <div x-show="tab === 'banks'" x-cloak class="{{ $card }}">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="{{ $lbl }}">Settlement bank account 1</label>
                    <textarea wire:model="settlement_bank_1" rows="4" class="{{ $inp }}" placeholder="Bank name, IBAN, SWIFT"></textarea>
                    @error('settlement_bank_1') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="{{ $lbl }}">Settlement bank account 2</label>
                    <textarea wire:model="settlement_bank_2" rows="4" class="{{ $inp }}" placeholder="Bank name, IBAN, SWIFT"></textarea>
                    @error('settlement_bank_2') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>
                <div class="md:col-span-2">
                    <label class="{{ $lbl }}">Notes / comments</label>
                    <textarea wire:model="notes" rows="5" class="{{ $inp }}" placeholder="Any additional information about the company"></textarea>
                    @error('notes') <span class="text-xs text-rose-500 mt-1 block">{{ $message }}</span> @enderror
                </div>
            </div>
        </div>

        <!-- Sticky save bar -->
        <div class="sticky bottom-0 -mx-4 sm:mx-0 px-4 sm:px-5 py-3 flex items-center justify-between gap-3 bg-white/90 dark:bg-slate-900/90 backdrop-blur border-t sm:border sm:rounded-2xl border-slate-200 dark:border-slate-800 shadow-lg">
            <span class="text-xs text-slate-500 dark:text-slate-400">
                @if($errors->any())<span class="text-rose-500 font-semibold">Check the sections marked with a red dot.</span>@else Unsaved changes are kept only until you leave this page.@endif
            </span>
            <div class="flex items-center gap-2">
                <a href="{{ route('projects.show', $project->id) }}" wire:navigate class="px-4 py-2.5 text-sm font-semibold text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl">Cancel</a>
                <button type="submit" wire:loading.attr="disabled" class="px-5 py-2.5 text-sm font-semibold text-white bg-sky-600 hover:bg-sky-700 rounded-xl shadow-sm disabled:opacity-60">
                    <span wire:loading.remove wire:target="save">Save changes</span>
                    <span wire:loading wire:target="save">Saving…</span>
                </button>
            </div>
        </div>
    </form>
</div>
