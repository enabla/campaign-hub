@extends('layouts.public')

@section('title', (app()->getLocale() === 'sw' ? 'Toa Maoni Yako' : 'Share Your Views') . ' — ' . $settings->candidate_name)

@section('content')
    <div class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:px-8">
        <h1 class="text-3xl font-extrabold tracking-tight text-stone-900">
            {{ app()->getLocale() === 'sw' ? 'Toa Maoni na Mahitaji Yako' : 'Share Your Views & Priorities' }}
        </h1>
        <p class="mt-2 text-sm text-stone-600">
            {{ app()->getLocale() === 'sw'
        ? 'Sauti yako inasaidia kuunda vipaumbele vyetu katika kila wadi na kijiji.'
        : 'Your voice shapes how we prioritize projects and services across every ward and village.' }}
        </p>

        @if (session('status'))
            <div class="mt-6 rounded-xl border border-emerald-300 bg-emerald-50 p-4 text-sm font-medium text-emerald-900">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mt-6 rounded-xl border border-red-300 bg-red-50 p-4 text-sm text-red-900">
                <ul class="list-disc space-y-1 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @php
            $initialWardId = (string) old('ward_id', '');
            $initialVillageId = (string) old('village_id', '');
            $initialConstituencyId = (string) ($wards->firstWhere('id', (int) old('ward_id', 0))?->constituency_id ?? '');
            $initialSectorId = (string) old('sector_id', '');
        @endphp

        <form method="POST" action="{{ route('share-views.store') }}" x-data="{
                      wardId: '{{ $initialWardId }}',
                      constituencyId: '{{ $initialConstituencyId }}',
                      constituencies: @js($constituencies),
                      allWards: @js($wardList),
                      get currentWards() {
                          if (this.constituencies.length <= 1) { return this.allWards; }
                          return this.constituencyId ? this.allWards.filter(w => w.constituency_id === this.constituencyId) : [];
                      },
                      villageId: '{{ $initialVillageId }}',
                      sectorId: '{{ $initialSectorId }}',
                      villagesByWard: @js($villagesByWard),
                      get currentVillages() {
                          return this.wardId ? (this.villagesByWard[this.wardId] ?? []) : [];
                      }
                  }" class="mt-8 space-y-6 rounded-2xl border border-stone-200 bg-white p-6 shadow-sm sm:p-8">
            @csrf

            {{-- Honeypot field (hidden from humans) --}}
            <div class="hidden" aria-hidden="true">
                <label for="website_hp">Website</label>
                <input type="text" id="website_hp" name="website_hp" tabindex="-1" autocomplete="off">
            </div>

            <div class="grid gap-6 sm:grid-cols-2">
                <div x-show="constituencies.length > 1" x-cloak>
                    <label for="constituency_pick" class="block text-sm font-semibold text-stone-800">
                        {{ app()->getLocale() === 'sw' ? 'Jimbo *' : 'Constituency *' }}
                    </label>
                    {{-- No name attribute: this only narrows the ward list and is not submitted. --}}
                    <select id="constituency_pick" x-model="constituencyId" @change="wardId = ''; villageId = ''"
                        class="mt-1.5 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2.5 text-sm">
                        <option value="">{{ app()->getLocale() === 'sw' ? 'Chagua Jimbo...' : 'Select Constituency...' }}</option>
                        <template x-for="c in constituencies" :key="c.id">
                            <option :value="c.id" x-text="c.name" :selected="c.id === constituencyId"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label for="ward_id" class="block text-sm font-semibold text-stone-800">
                        {{ app()->getLocale() === 'sw' ? 'Wadi *' : 'Ward *' }}
                    </label>
                    <select id="ward_id" name="ward_id" x-model="wardId" @change="villageId = ''" required
                        :disabled="constituencies.length > 1 && !constituencyId"
                        class="mt-1.5 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2.5 text-sm">
                        <option value="">{{ app()->getLocale() === 'sw' ? 'Chagua Wadi...' : 'Select Ward...' }}</option>
                        <template x-for="w in currentWards" :key="w.id">
                            <option :value="w.id" x-text="w.name" :selected="w.id === wardId"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label for="village_id" class="block text-sm font-semibold text-stone-800">
                        {{ app()->getLocale() === 'sw' ? 'Kijiji (Hiari)' : 'Village (Optional)' }}
                    </label>
                    <select id="village_id" name="village_id" x-model="villageId"
                        class="mt-1.5 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2.5 text-sm">
                        <option value="">{{ app()->getLocale() === 'sw' ? 'Chagua Kijiji...' : 'Select Village...' }}
                        </option>
                        <template x-for="v in currentVillages" :key="v.id">
                            <option :value="String(v.id)" x-text="v.name"></option>
                        </template>
                    </select>
                </div>
            </div>

            <div>
                <label for="custom_village_name" class="block text-sm font-semibold text-stone-800">
                    {{ app()->getLocale() === 'sw' ? 'Kijiji Chako Hakipo Kwenye Orodha? Kiandike Hapa' : 'Village Not Listed? Enter Custom Village Name' }}
                </label>
                <input type="text" id="custom_village_name" name="custom_village_name"
                    value="{{ old('custom_village_name') }}"
                    class="mt-1.5 block w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
            </div>

            <div class="grid gap-6 sm:grid-cols-2">
                <div>
                    <label for="sector_id" class="block text-sm font-semibold text-stone-800">
                        {{ app()->getLocale() === 'sw' ? 'Sekta / Mada' : 'Sector / Topic' }}
                    </label>
                    <select id="sector_id" name="sector_id" x-model="sectorId"
                        class="mt-1.5 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2.5 text-sm">
                        <option value="">
                            {{ app()->getLocale() === 'sw' ? 'Nyingine (Andika Mada)' : 'Other (Specify Topic)' }}</option>
                        @foreach ($sectors as $sector)
                            <option value="{{ $sector->id }}">{{ $sector->trans('title') }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="sentiment" class="block text-sm font-semibold text-stone-800">
                        {{ app()->getLocale() === 'sw' ? 'Aina ya Maoni' : 'Feedback Type' }}
                    </label>
                    <select id="sentiment" name="sentiment"
                        class="mt-1.5 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2.5 text-sm">
                        <option value="suggestion" @selected(old('sentiment', 'suggestion') === 'suggestion')>
                            {{ app()->getLocale() === 'sw' ? 'Pendekezo' : 'Suggestion' }}
                        </option>
                        <option value="concern" @selected(old('sentiment') === 'concern')>
                            {{ app()->getLocale() === 'sw' ? 'Hoja / Changamoto' : 'Concern' }}
                        </option>
                        <option value="urgent" @selected(old('sentiment') === 'urgent')>
                            {{ app()->getLocale() === 'sw' ? 'Haraka / Dharura' : 'Urgent' }}
                        </option>
                        <option value="appreciation" @selected(old('sentiment') === 'appreciation')>
                            {{ app()->getLocale() === 'sw' ? 'Shukrani' : 'Appreciation' }}
                        </option>
                    </select>
                </div>
            </div>

            <div x-show="sectorId === ''" x-cloak>
                <label for="raw_custom_topic" class="block text-sm font-semibold text-stone-800">
                    {{ app()->getLocale() === 'sw' ? 'Mada Nyingine *' : 'Custom Topic *' }}
                </label>
                <input type="text" id="raw_custom_topic" name="raw_custom_topic" value="{{ old('raw_custom_topic') }}"
                    class="mt-1.5 block w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label for="message" class="block text-sm font-semibold text-stone-800">
                    {{ app()->getLocale() === 'sw' ? 'Ujumbe / Maoni Yako *' : 'Your Message / Feedback *' }}
                </label>
                <textarea id="message" name="message" rows="4" required
                    class="mt-1.5 block w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">{{ old('message') }}</textarea>
            </div>

            <div class="grid gap-6 sm:grid-cols-2">
                <div>
                    <label for="citizen_name" class="block text-sm font-semibold text-stone-800">
                        {{ app()->getLocale() === 'sw' ? 'Jina Lako (Hiari)' : 'Your Name (Optional)' }}
                    </label>
                    <input type="text" id="citizen_name" name="citizen_name" value="{{ old('citizen_name') }}"
                        class="mt-1.5 block w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                </div>

                <div>
                    <label for="phone" class="block text-sm font-semibold text-stone-800">
                        {{ app()->getLocale() === 'sw' ? 'Nambari ya Simu (Hiari)' : 'Phone Number (Optional)' }}
                    </label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone') }}" placeholder="2547XXXXXXXX"
                        class="mt-1.5 block w-full rounded-lg border border-stone-300 px-3 py-2 text-sm">
                </div>
            </div>

            <div class="rounded-xl bg-stone-50 p-4 text-xs text-stone-600">
                @if ($settings->trans('privacy_notice'))
                    <p class="mb-3">{{ $settings->trans('privacy_notice') }}</p>
                @endif
                <label class="inline-flex items-start gap-2.5 font-medium text-stone-800">
                    <input type="checkbox" name="consent_given" value="1" required @checked(old('consent_given'))
                        class="mt-0.5 rounded border-stone-300">
                    <span>
                        {{ app()->getLocale() === 'sw'
        ? 'Ninakubali maoni haya yatumiwe na sekretarieti ya kampeni kwa madhumuni ya ufuatiliaji wa maendeleo.'
        : 'I consent to the campaign secretariat processing this submission for constituency/community issue tracking.' }}
                    </span>
                </label>
            </div>

            <button type="submit" class="rounded-lg px-6 py-3 text-sm font-semibold text-white shadow"
                style="background-color: var(--brand-primary)">
                {{ app()->getLocale() === 'sw' ? 'Tuma Maoni' : 'Submit Feedback' }}
            </button>
        </form>
    </div>
@endsection