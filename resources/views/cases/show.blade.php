<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('cases.detail_heading') }}
        </h2>
    </x-slot>

    @php
        $user = auth()->user();
        $editable = $canManage && $case->checklistEditable();
        $latest = $latestRecommendation;
        $canApprove = $latest !== null && $user->can('approve', $latest);
        $canSend = $latest !== null && $user->can('send', $latest);
        $canPdf = $latest !== null && $user->can('pdf', $latest);
        $canEditRec = $latest !== null && $user->can('update', $latest);
        $canCreateRec = $user->can('create', App\Models\Recommendation::class)
            && ($latest === null || $latest->status === App\Models\Recommendation::STATUS_SENT);
        $waNumber = preg_replace('/\D/', '', (string) $case->contractor_phone);
        $waUrl = $waNumber !== ''
            ? 'https://wa.me/'.$waNumber.'?text='.urlencode(__('cases.wa_message', ['location' => $case->location]))
            : null;
        $showWa = $waUrl !== null && $latest !== null
            && in_array($latest->status, [App\Models\Recommendation::STATUS_APPROVED, App\Models\Recommendation::STATUS_SENT], true);
        $groupedItems = $items->groupBy('symptom');
    @endphp

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="rounded-md bg-green-50 border border-green-200 p-4 text-sm text-green-800">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-md bg-red-50 border border-red-200 p-4 text-sm text-red-800">
                    <ul class="list-disc ms-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Info Kasus -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 space-y-3">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">{{ $case->location }}</h3>
                            <p class="text-sm text-gray-500">
                                {{ __('cases.column_created') }}: {{ \App\Support\Time::display($case->created_at) }}
                                @if ($case->creator)
                                    — {{ $case->creator->name }}
                                @endif
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="rounded px-2 py-0.5 text-xs
                                {{ $case->status === App\Models\DiagnosisCase::STATUS_COMPLETED ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700' }}">
                                {{ __('cases.status.'.$case->status) }}
                            </span>
                            <a href="{{ route('cases.index') }}" class="btn btn--ghost btn--sm">{{ __('cases.back') }}</a>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-1">
                        @foreach ($case->symptoms ?? [] as $symptom)
                            <span class="rounded bg-gray-100 px-2 py-0.5 text-xs text-gray-700">
                                {{ __('cases.symptoms.'.$symptom) }}
                            </span>
                        @endforeach
                    </div>

                    @if ($case->contractor_phone)
                        <p class="text-sm text-gray-600">
                            {{ __('cases.field_phone') }}: {{ $case->contractor_phone }}
                        </p>
                    @endif
                </div>
            </div>

            <!-- Foto -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 space-y-4">
                    <h3 class="text-lg font-semibold text-gray-900">{{ __('cases.photos_heading') }}</h3>

                    @if ($photos->isEmpty())
                        <p class="text-sm text-gray-600">{{ __('cases.no_photos') }}</p>
                    @else
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                            @foreach ($photos as $photo)
                                <figure class="relative">
                                    <img src="{{ $photo->getUrl() }}" alt="{{ $case->location }}"
                                         class="h-32 w-full rounded object-cover border border-gray-200" />
                                    @if ($editable)
                                        <form method="POST" action="{{ route('cases.photos.destroy', [$case, $photo]) }}"
                                              data-confirm="1"
                                              data-confirm-title="{{ __('cases.confirm_delete_photo_title') }}"
                                              class="absolute end-2 top-2">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn--danger btn--sm">{{ __('cases.delete_photo') }}</button>
                                        </form>
                                    @endif
                                </figure>
                            @endforeach
                        </div>
                    @endif

                    @if ($editable)
                        <div>
                            <h4 class="text-sm font-medium text-gray-700">{{ __('cases.upload_heading') }}</h4>
                            <form method="POST" action="{{ route('cases.photos.upload', $case) }}" enctype="multipart/form-data"
                                  class="mt-2 flex flex-col gap-3 sm:flex-row sm:items-end">
                                @csrf
                                <div class="flex-1">
                                    <input name="photos[]" type="file" multiple accept="image/jpeg,image/png,image/webp"
                                           class="block w-full text-sm text-gray-600 file:me-3 file:rounded file:border-0 file:bg-gray-100 file:px-4 file:py-2 file:text-sm file:font-medium file:text-gray-700 hover:file:bg-gray-200" />
                                    <p class="mt-1 text-xs text-gray-500">
                                        {{ __('cases.field_photos_hint', [
                                            'count' => $maxPhotos,
                                            'size' => $maxPhotoKb,
                                            'upload' => $phpUploadLimit,
                                            'post' => $phpPostLimit,
                                        ]) }}
                                    </p>
                                </div>
                                <button type="submit" class="btn btn--secondary">{{ __('cases.upload_submit') }}</button>
                            </form>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Checklist -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-lg font-semibold text-gray-900">{{ __('cases.checklist_heading') }}</h3>
                        @unless ($editable)
                            <span class="text-xs text-amber-700 bg-amber-50 rounded px-2 py-1">
                                {{ $canManage ? __('cases.checklist_locked') : __('cases.checklist_locked') }}
                            </span>
                        @endunless
                    </div>
                    <p class="text-sm text-gray-600">{{ __('cases.checklist_hint') }}</p>

                    @if ($groupedItems->isEmpty())
                        <p class="text-sm text-gray-600">{{ __('cases.checklist_empty_state') }}</p>
                    @else
                        <form method="POST" action="{{ route('cases.checklist', $case) }}">
                            @csrf

                            @foreach ($groupedItems as $symptom => $symptomItems)
                                <fieldset class="mb-4">
                                    <legend class="text-sm font-semibold text-gray-800">
                                        {{ __('cases.symptoms.'.$symptom) }}
                                    </legend>
                                    <div class="mt-2 space-y-2">
                                        @foreach ($symptomItems as $item)
                                            @php $current = $answers->get($item->id)?->value; @endphp
                                            <div class="rounded border border-gray-100 px-3 py-2">
                                                <div class="text-sm text-gray-700">{{ $item->label() }}</div>
                                                <div class="mt-1 flex gap-4">
                                                    @foreach (config('cases.answers') as $answer)
                                                        <label class="flex items-center gap-1.5 text-sm text-gray-600">
                                                            <input type="radio" name="answers[{{ $item->id }}]"
                                                                   value="{{ $answer }}"
                                                                   @checked($current === $answer)
                                                                   @disabled(! $editable)
                                                                   class="border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                                                            {{ __('cases.answers.'.$answer) }}
                                                        </label>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </fieldset>
                            @endforeach

                            @if ($editable)
                                <div class="flex items-center gap-3">
                                    <button type="submit" class="btn btn--primary">{{ __('cases.save_checklist') }}</button>
                                    <span class="text-xs text-gray-500">{{ __('cases.checklist_hint') }}</span>
                                </div>
                            @endif
                        </form>
                    @endif
                </div>
            </div>

            <!-- Rekomendasi -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-lg font-semibold text-gray-900">{{ __('cases.rec_heading') }}</h3>
                        @if ($latest)
                            <span class="rounded px-2 py-0.5 text-xs
                                @switch($latest->status)
                                    @case('approved') bg-green-100 text-green-800 @break
                                    @case('sent') bg-blue-100 text-blue-800 @break
                                    @case('pending_approval') bg-amber-100 text-amber-800 @break
                                    @default bg-gray-100 text-gray-700
                                @endswitch">
                                {{ __('cases.rec_status.'.$latest->status) }}
                            </span>
                            @if ($latest->source === App\Models\Recommendation::SOURCE_AI)
                                <span class="rounded bg-indigo-50 px-2 py-0.5 text-xs text-indigo-700">
                                    {{ __('cases.ai.draft_badge') }}
                                </span>
                            @endif
                        @endif
                    </div>

                    @if ($latest === null)
                        <p class="text-sm text-gray-600">{{ __('cases.rec_none') }}</p>
                    @endif

                    @if ($latest !== null && $latest->review_note)
                        <div class="rounded-md bg-amber-50 border border-amber-200 p-3 text-sm text-amber-800">
                            {{ __('cases.rec_review_note', ['note' => $latest->review_note]) }}
                        </div>
                    @endif

                    @if ($latest !== null)
                        <div class="rounded-md bg-gray-50 p-4 text-sm text-gray-700 space-y-1">
                            @if ($latest->guideline)
                                <div>
                                    <span class="font-medium">{{ __('cases.field_guideline') }}:</span>
                                    {{ $latest->guideline->title() }}
                                    @if ($latest->guidelineVersion)
                                        — {{ __('cases.rec_guideline_version', [
                                            'title' => $latest->guideline->title(),
                                            'version' => $latest->guidelineVersion->version,
                                        ]) }}
                                    @else
                                        — {{ __('cases.rec_no_version') }}
                                    @endif
                                </div>
                            @endif
                            @if ($latest->notes)
                                <div><span class="font-medium">{{ __('cases.rec_notes_label') }}:</span> {{ $latest->notes }}</div>
                            @endif
                            <div class="text-gray-500">
                                {{ __('cases.rec_submitted_by', [
                                    'name' => $latest->creator?->name ?? '—',
                                    'date' => \App\Support\Time::display($latest->created_at),
                                ]) }}
                            </div>
                            @if ($latest->approved_at)
                                <div class="text-green-700">
                                    {{ __('cases.rec_approved_by', [
                                        'name' => $latest->approver?->name ?? '—',
                                        'date' => \App\Support\Time::display($latest->approved_at),
                                    ]) }}
                                </div>
                            @endif
                            @if ($latest->sent_at)
                                <div class="text-blue-700">
                                    {{ __('cases.rec_sent_by', [
                                        'name' => $latest->sender?->name ?? '—',
                                        'date' => \App\Support\Time::display($latest->sent_at),
                                    ]) }}
                                </div>
                            @endif
                        </div>

                        @if ($latest->status === App\Models\Recommendation::STATUS_PENDING)
                            <p class="text-sm text-amber-700">{{ __('cases.pending_hint') }}</p>
                        @endif

                        <!-- Snapshot checklist terkunci -->
                        @if ($latest->checklist_snapshot)
                            <div>
                                <h4 class="text-sm font-semibold text-gray-800">{{ __('cases.snapshot_heading') }}</h4>
                                <p class="text-xs text-gray-500 mb-2">{{ __('cases.snapshot_hint') }}</p>
                                <div class="overflow-x-auto">
                                    <table class="w-full text-sm">
                                        <thead>
                                            <tr class="text-left text-gray-500 border-b">
                                                <th class="py-1 pe-4">{{ __('cases.column_symptoms') }}</th>
                                                <th class="py-1 pe-4">{{ __('cases.column_item') }}</th>
                                                <th class="py-1">{{ __('cases.column_value') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($latest->checklist_snapshot['answers'] ?? [] as $row)
                                                <tr class="border-b last:border-0">
                                                    <td class="py-1.5 pe-4 text-gray-500">
                                                        {{ __('cases.symptoms.'.$row['symptom']) }}
                                                    </td>
                                                    <td class="py-1.5 pe-4">
                                                        {{ app()->getLocale() === 'en' ? $row['label_en'] : $row['label_id'] }}
                                                    </td>
                                                    <td class="py-1.5">
                                                        {{ $row['value'] ? __('cases.answers.'.$row['value']) : '—' }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif

                        <!-- Aksi pascapersetujuan -->
                        <div class="flex flex-wrap items-center gap-3">
                            @if ($canPdf)
                                <a href="{{ route('recommendations.pdf', [$case, $latest]) }}" class="btn btn--secondary">
                                    {{ __('cases.action_pdf') }}
                                </a>
                            @endif
                            @if ($showWa)
                                <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn btn--secondary">
                                    {{ __('cases.action_whatsapp') }}
                                </a>
                            @endif
                            @if ($latest->status === App\Models\Recommendation::STATUS_SENT)
                                {{-- selesai --}}
                            @elseif ($canSend)
                                <form method="POST" action="{{ route('recommendations.send', [$case, $latest]) }}"
                                      data-confirm="1"
                                      data-confirm-title="{{ __('cases.confirm_send_title') }}"
                                      data-confirm-text="{{ __('cases.confirm_send_text') }}">
                                    @csrf
                                    <button type="submit" class="btn btn--primary">{{ __('cases.action_send') }}</button>
                                </form>
                            @else
                                <button type="button" class="btn" disabled aria-disabled="true">
                                    {{ __('cases.action_send_disabled') }}
                                </button>
                            @endif
                        </div>

                        <!-- Approval (admin teknis) -->
                        @if ($canApprove)
                            <div class="border-t border-gray-100 pt-4 space-y-3">
                                <div class="flex flex-wrap gap-3">
                                    <form method="POST" action="{{ route('recommendations.approve', [$case, $latest]) }}"
                                          data-confirm="1"
                                          data-confirm-title="{{ __('cases.confirm_approve_title') }}"
                                          data-confirm-text="{{ __('cases.confirm_approve_text') }}">
                                        @csrf
                                        <button type="submit" class="btn btn--primary">{{ __('cases.action_approve') }}</button>
                                    </form>
                                </div>
                                <form method="POST" action="{{ route('recommendations.reject', [$case, $latest]) }}" class="space-y-2"
                                      data-confirm="1"
                                      data-confirm-title="{{ __('cases.confirm_reject_title') }}"
                                      data-confirm-text="{{ __('cases.confirm_reject_text') }}"
                                      data-confirm-danger="1">
                                    @csrf
                                    <div>
                                        <x-input-label for="review-note" :value="__('cases.rec_review_note_label')" />
                                        <textarea id="review-note" name="review_note" rows="2"
                                                  class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm"
                                                  placeholder="{{ __('cases.rec_review_note_hint') }}"></textarea>
                                    </div>
                                    <button type="submit" class="btn btn--danger">
                                        {{ __('cases.action_reject') }}
                                    </button>
                                </form>
                            </div>
                        @endif

                        <!-- Draft: edit + ajukan -->
                        @if ($canEditRec)
                            <form method="POST" action="{{ route('recommendations.update', [$case, $latest]) }}" class="border-t border-gray-100 pt-4 space-y-3">
                                @csrf
                                @method('PATCH')
                                <div>
                                    <x-input-label for="rec-guideline-edit" :value="__('cases.field_guideline')" />
                                    <select id="rec-guideline-edit" name="paint_guideline_id" required
                                            class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                                        @foreach ($activeGuidelines as $guideline)
                                            <option value="{{ $guideline->id }}" @selected($latest->paint_guideline_id === $guideline->id)>
                                                {{ $guideline->title() }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <x-input-label for="rec-notes-edit" :value="__('cases.field_notes')" />
                                    <textarea id="rec-notes-edit" name="notes" rows="3"
                                              class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm"
                                              placeholder="{{ __('cases.field_notes_hint') }}">{{ old('notes', $latest->notes) }}</textarea>
                                    <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                                </div>
                                <div class="flex flex-wrap gap-3">
                                    <button type="submit" class="btn btn--secondary">{{ __('cases.action_edit_draft') }}</button>
                                </div>
                            </form>

                            <form method="POST" action="{{ route('recommendations.submit', [$case, $latest]) }}"
                                  data-confirm="1"
                                  data-confirm-title="{{ __('cases.confirm_submit_title') }}"
                                  data-confirm-text="{{ __('cases.confirm_submit_text') }}">
                                @csrf
                                <button type="submit" class="btn btn--primary">{{ __('cases.action_submit') }}</button>
                            </form>
                        @endif
                    @endif

                    <!-- Usulan AI (Fase 3) — hasil selalu draft -->
                    @can('create', App\Models\Recommendation::class)
                        @if ($aiAvailable && ($latest === null || $latest->status === App\Models\Recommendation::STATUS_SENT))
                            <div class="border-t border-gray-100 pt-4 space-y-2">
                                <h4 class="text-sm font-semibold text-gray-800">{{ __('cases.ai.heading') }}</h4>
                                <p class="text-sm text-gray-600">{{ __('cases.ai.hint') }}</p>
                                <form method="POST" action="{{ route('recommendations.ai', $case) }}"
                                      data-pending-form="1">
                                    @csrf
                                    <button type="submit" class="btn btn--secondary"
                                            data-pending-label="{{ __('ui.states.analyzing') }}">
                                        {{ __('cases.ai.action') }}
                                    </button>
                                    <p class="mt-1 text-xs text-gray-500">
                                        {{ __('cases.ai.action_hint', ['count' => config('llm.max_photos')]) }}
                                    </p>
                                </form>
                            </div>
                        @elseif (! $aiAvailable && auth()->user()->can('settings.manage'))
                            <p class="text-xs text-gray-500">
                                {{ __('cases.ai.unavailable_'.($aiReason ?? 'inactive')) }}
                            </p>
                        @endif
                    @endcan

                    <!-- Buat rekomendasi baru -->
                    @if ($canCreateRec)
                        @if ($latest !== null && $latest->status === App\Models\Recommendation::STATUS_SENT)
                            <p class="text-sm text-gray-600">{{ __('cases.rec_locked_hint') }}</p>
                        @endif
                        <form method="POST" action="{{ route('recommendations.store', $case) }}" class="border-t border-gray-100 pt-4 space-y-3">
                            @csrf
                            <h4 class="text-sm font-semibold text-gray-800">{{ __('cases.rec_create_heading') }}</h4>
                            <div>
                                <x-input-label for="rec-guideline" :value="__('cases.field_guideline')" />
                                <select id="rec-guideline" name="paint_guideline_id" required
                                        class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                                    @if ($activeGuidelines->isEmpty())
                                        <option value="">{{ __('cases.field_guideline_empty') }}</option>
                                    @endif
                                    @foreach ($activeGuidelines as $guideline)
                                        <option value="{{ $guideline->id }}">{{ $guideline->title() }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('paint_guideline_id')" class="mt-2" />
                            </div>
                            <div>
                                <x-input-label for="rec-notes" :value="__('cases.field_notes')" />
                                <textarea id="rec-notes" name="notes" rows="3"
                                          class="block mt-1 w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm"
                                          placeholder="{{ __('cases.field_notes_hint') }}">{{ old('notes') }}</textarea>
                                <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                            </div>
                            <button type="submit" class="btn btn--primary">{{ __('cases.action_save_draft') }}</button>
                        </form>
                    @endif

                    <!-- Riwayat -->
                    @if ($recommendations->count() > 1)
                        <div class="border-t border-gray-100 pt-4">
                            <h4 class="text-sm font-semibold text-gray-800 mb-2">{{ __('cases.rec_heading') }}</h4>
                            <ul class="space-y-1 text-sm text-gray-600">
                                @foreach ($recommendations as $rec)
                                    <li class="flex flex-wrap items-center gap-2">
                                        <span class="text-gray-500">{{ \App\Support\Time::display($rec->created_at) }}</span>
                                        <span class="rounded bg-gray-100 px-2 py-0.5 text-xs">{{ __('cases.rec_status.'.$rec->status) }}</span>
                                        <span>{{ $rec->guideline?->title() ?? '—' }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
