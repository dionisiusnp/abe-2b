@extends('layouts.panel')

@section('title', $case->location)
@section('breadcrumb', __('cases.detail_heading'))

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

@section('content')
    <x-panel.page-header :title="$case->location" :description="__('cases.detail_heading')">
        <x-slot name="actions">
            <a href="{{ route('cases.index') }}" class="btn btn--secondary">
                <x-icon name="arrow-left" size="16" />
                {{ __('cases.back') }}
            </a>
        </x-slot>
    </x-panel.page-header>

    <div class="detail-grid">
        <div class="stack">
            {{-- Info kasus --}}
            <section class="card">
                <div class="card__body">
                    <div class="inline-row inline-row--between">
                        <div class="inline-row">
                            <x-ui.badge :status="$case->status" :label="__('cases.status.'.$case->status)" />
                            @foreach ($case->symptoms ?? [] as $symptom)
                                <span class="badge badge--neutral badge--plain">{{ __('cases.symptoms.'.$symptom) }}</span>
                            @endforeach
                        </div>
                    </div>

                    <dl class="meta-list space-top-md">
                        <div>
                            <dt>{{ __('cases.column_created') }}</dt>
                            <dd>
                                {{ \App\Support\Time::display($case->created_at) }}
                                @if ($case->creator)
                                    &middot; {{ $case->creator->name }}
                                @endif
                            </dd>
                        </div>

                        @if ($case->contractor_phone)
                            <div>
                                <dt>{{ __('cases.field_phone') }}</dt>
                                <dd>{{ $case->contractor_phone }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>
            </section>

            {{-- Foto lapangan --}}
            <section class="card">
                <div class="card__head">
                    <h2 class="card__title">{{ __('cases.photos_heading') }}</h2>
                </div>

                <div class="card__body inline-col inline-col--16">
                    @if ($photos->isEmpty())
                        <p class="card__desc">{{ __('cases.no_photos') }}</p>
                    @else
                        <div class="photo-grid">
                            @foreach ($photos as $photo)
                                <figure class="photo">
                                    <img src="{{ $photo->getUrl() }}" alt="{{ $case->location }}" class="photo__img" loading="lazy">

                                    @if ($editable)
                                        <x-ui.confirm-form
                                            :action="route('cases.photos.destroy', [$case, $photo])"
                                            method="DELETE"
                                            :title="__('cases.confirm_delete_photo_title')"
                                            :confirm-label="__('ui.actions.delete')"
                                            danger
                                            class="photo__action"
                                        >
                                            <button type="submit" class="btn btn--danger btn--sm">
                                                {{ __('cases.delete_photo') }}
                                            </button>
                                        </x-ui.confirm-form>
                                    @endif
                                </figure>
                            @endforeach
                        </div>
                    @endif

                    @if ($editable)
                        <form method="POST" action="{{ route('cases.photos.upload', $case) }}"
                              enctype="multipart/form-data" class="inline-row inline-row--gap12 inline-row--end">
                            @csrf

                            <div class="field field--grow">
                                <label for="case-upload" class="field__label">{{ __('cases.upload_heading') }}</label>
                                <input id="case-upload" name="photos[]" type="file" multiple
                                       accept="image/jpeg,image/png,image/webp"
                                       class="input input--file">
                                <p class="field__hint">
                                    {{ __('cases.field_photos_hint', [
                                        'count' => $maxPhotos,
                                        'size' => $maxPhotoKb,
                                        'upload' => $phpUploadLimit,
                                        'post' => $phpPostLimit,
                                    ]) }}
                                </p>

                                <x-ui.form-error name="photos" />
                                <x-ui.form-error name="photos.0" />
                            </div>

                            <button type="submit" class="btn btn--secondary">
                                <x-icon name="upload" size="16" />
                                {{ __('cases.upload_submit') }}
                            </button>
                        </form>
                    @endif
                </div>
            </section>

            {{-- Checklist --}}
            <section class="card">
                <div class="card__head">
                    <div>
                        <h2 class="card__title">{{ __('cases.checklist_heading') }}</h2>
                        <p class="card__desc">{{ __('cases.checklist_hint') }}</p>
                    </div>

                    @unless ($editable)
                        <x-ui.badge status="warning" :label="__('cases.checklist_locked')" />
                    @endunless
                </div>

                <div class="card__body">
                    @if ($groupedItems->isEmpty())
                        <p class="card__desc">{{ __('cases.checklist_empty_state') }}</p>
                    @else
                        <form method="POST" action="{{ route('cases.checklist', $case) }}">
                            @csrf

                            @foreach ($groupedItems as $symptom => $symptomItems)
                                <fieldset class="checklist__group">
                                    <legend class="checklist__legend">{{ __('cases.symptoms.'.$symptom) }}</legend>

                                    @foreach ($symptomItems as $item)
                                        @php $current = $answers->get($item->id)?->value; @endphp

                                        <div class="checklist__item">
                                            <p class="checklist__question">{{ $item->label() }}</p>

                                            <div class="checklist__answers">
                                                @foreach (config('cases.answers') as $answer)
                                                    <label class="check-row">
                                                        <input type="radio" name="answers[{{ $item->id }}]"
                                                               value="{{ $answer }}"
                                                               @checked($current === $answer)
                                                               @disabled(! $editable)>
                                                        <span>{{ __('cases.answers.'.$answer) }}</span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </fieldset>
                            @endforeach

                            @if ($editable)
                                <button type="submit" class="btn btn--primary">{{ __('cases.save_checklist') }}</button>
                            @endif
                        </form>
                    @endif
                </div>
            </section>
        </div>

        {{-- Kolom samping --}}
        <div class="stack">
            <section class="card">
                <div class="card__head">
                    <h2 class="card__title">{{ __('cases.rec_heading') }}</h2>

                    @if ($latest)
                        <div class="inline-row space-top-xs">
                            <x-ui.badge :status="$latest->status" :label="__('cases.rec_status.'.$latest->status)" />
                            @if ($latest->source === App\Models\Recommendation::SOURCE_AI)
                                <x-ui.badge status="info" :label="__('cases.ai.draft_badge')" />
                            @endif
                        </div>
                    @endif
                </div>

                <div class="card__body inline-col inline-col--16">
                    @if ($latest === null)
                        <p class="card__desc">{{ __('cases.rec_none') }}</p>
                    @endif

                    @if ($latest !== null && $latest->review_note)
                        <div class="alert alert--warning">
                            <x-icon name="info" size="18" />
                            <span>{{ __('cases.rec_review_note', ['note' => $latest->review_note]) }}</span>
                        </div>
                    @endif

                    @if ($latest !== null)
                        <dl class="meta-list">
                            @if ($latest->guideline)
                                <div>
                                    <dt>{{ __('cases.field_guideline') }}</dt>
                                    <dd>
                                        {{ $latest->guideline->title() }}
                                        @if ($latest->guidelineVersion)
                                            &middot; {{ __('cases.rec_guideline_version', [
                                                'title' => $latest->guideline->title(),
                                                'version' => $latest->guidelineVersion->version,
                                            ]) }}
                                        @else
                                            &middot; {{ __('cases.rec_no_version') }}
                                        @endif
                                    </dd>
                                </div>
                            @endif

                            @if ($latest->notes)
                                <div>
                                    <dt>{{ __('cases.rec_notes_label') }}</dt>
                                    <dd>{{ $latest->notes }}</dd>
                                </div>
                            @endif

                            <div>
                                <dt>{{ __('cases.column_created') }}</dt>
                                <dd>
                                    {{ __('cases.rec_submitted_by', [
                                        'name' => $latest->creator?->name ?? '–',
                                        'date' => \App\Support\Time::display($latest->created_at),
                                    ]) }}
                                </dd>
                            </div>

                            @if ($latest->approved_at)
                                <div>
                                    <dt>{{ __('cases.action_approve') }}</dt>
                                    <dd>
                                        {{ __('cases.rec_approved_by', [
                                            'name' => $latest->approver?->name ?? '–',
                                            'date' => \App\Support\Time::display($latest->approved_at),
                                        ]) }}
                                    </dd>
                                </div>
                            @endif

                            @if ($latest->sent_at)
                                <div>
                                    <dt>{{ __('cases.action_send') }}</dt>
                                    <dd>
                                        {{ __('cases.rec_sent_by', [
                                            'name' => $latest->sender?->name ?? '–',
                                            'date' => \App\Support\Time::display($latest->sent_at),
                                        ]) }}
                                    </dd>
                                </div>
                            @endif
                        </dl>

                        @if ($latest->status === App\Models\Recommendation::STATUS_PENDING)
                            <p class="field__hint">{{ __('cases.pending_hint') }}</p>
                        @endif

                        {{-- Snapshot checklist terkunci --}}
                        @if ($latest->checklist_snapshot)
                            <div>
                                <h3 class="card__title card__title--sm">{{ __('cases.snapshot_heading') }}</h3>
                                <p class="field__hint">{{ __('cases.snapshot_hint') }}</p>

                                <div class="table-wrap space-top-sm">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>{{ __('cases.column_symptoms') }}</th>
                                                <th>{{ __('cases.column_item') }}</th>
                                                <th>{{ __('cases.column_value') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($latest->checklist_snapshot['answers'] ?? [] as $row)
                                                <tr>
                                                    <td class="table__muted">{{ __('cases.symptoms.'.$row['symptom']) }}</td>
                                                    <td>{{ app()->getLocale() === 'en' ? $row['label_en'] : $row['label_id'] }}</td>
                                                    <td>{{ $row['value'] ? __('cases.answers.'.$row['value']) : '–' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif

                        {{-- Aksi pascapersetujuan --}}
                        <div class="inline-row">
                            @if ($canPdf)
                                <a href="{{ route('recommendations.pdf', [$case, $latest]) }}" class="btn btn--secondary">
                                    <x-icon name="document" size="16" />
                                    {{ __('cases.action_pdf') }}
                                </a>
                            @endif

                            @if ($showWa)
                                <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn btn--secondary">
                                    <x-icon name="chat" size="16" />
                                    {{ __('cases.action_whatsapp') }}
                                </a>
                            @endif

                            @if ($latest->status === App\Models\Recommendation::STATUS_SENT)
                                {{-- selesai --}}
                            @elseif ($canSend)
                                <x-ui.confirm-form
                                    :action="route('recommendations.send', [$case, $latest])"
                                    :title="__('cases.confirm_send_title')"
                                    :text="__('cases.confirm_send_text')"
                                    :confirm-label="__('cases.action_send')"
                                >
                                    <button type="submit" class="btn btn--primary">{{ __('cases.action_send') }}</button>
                                </x-ui.confirm-form>
                            @else
                                <button type="button" class="btn btn--secondary" disabled aria-disabled="true">
                                    {{ __('cases.action_send_disabled') }}
                                </button>
                            @endif
                        </div>

                        {{-- Approval admin teknis --}}
                        @if ($canApprove)
                            <x-ui.confirm-form
                                :action="route('recommendations.approve', [$case, $latest])"
                                :title="__('cases.confirm_approve_title')"
                                :text="__('cases.confirm_approve_text')"
                                :confirm-label="__('cases.action_approve')"
                            >
                                <button type="submit" class="btn btn--primary">{{ __('cases.action_approve') }}</button>
                            </x-ui.confirm-form>

                            <x-ui.confirm-form
                                :action="route('recommendations.reject', [$case, $latest])"
                                :title="__('cases.confirm_reject_title')"
                                :text="__('cases.confirm_reject_text')"
                                :confirm-label="__('cases.action_reject')"
                                danger
                                class="form-stack form-stack--tight"
                            >
                                <div class="field">
                                    <label for="review-note" class="field__label">{{ __('cases.rec_review_note_label') }}</label>
                                    <textarea id="review-note" name="review_note" rows="2"
                                              class="textarea"
                                              placeholder="{{ __('cases.rec_review_note_hint') }}"></textarea>
                                    <x-ui.form-error name="review_note" />
                                </div>

                                <button type="submit" class="btn btn--danger">{{ __('cases.action_reject') }}</button>
                            </x-ui.confirm-form>
                        @endif

                        {{-- Draft: ubah dan ajukan --}}
                        @if ($canEditRec)
                            <form method="POST" action="{{ route('recommendations.update', [$case, $latest]) }}"
                                  class="form-stack form-stack--divided">
                                @csrf
                                @method('PATCH')

                                <div class="field">
                                    <label for="rec-guideline-edit" class="field__label">{{ __('cases.field_guideline') }}</label>
                                    <select id="rec-guideline-edit" name="paint_guideline_id" class="select" required>
                                        @foreach ($activeGuidelines as $guideline)
                                            <option value="{{ $guideline->id }}" @selected($latest->paint_guideline_id === $guideline->id)>
                                                {{ $guideline->title() }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <x-ui.form-error name="paint_guideline_id" />
                                </div>

                                <div class="field">
                                    <label for="rec-notes-edit" class="field__label">{{ __('cases.field_notes') }}</label>
                                    <textarea id="rec-notes-edit" name="notes" rows="3" class="textarea"
                                              placeholder="{{ __('cases.field_notes_hint') }}">{{ old('notes', $latest->notes) }}</textarea>
                                    <x-ui.form-error name="notes" />
                                </div>

                                <button type="submit" class="btn btn--secondary">{{ __('cases.action_edit_draft') }}</button>
                            </form>

                            <x-ui.confirm-form
                                :action="route('recommendations.submit', [$case, $latest])"
                                :title="__('cases.confirm_submit_title')"
                                :text="__('cases.confirm_submit_text')"
                                :confirm-label="__('cases.action_submit')"
                            >
                                <button type="submit" class="btn btn--primary">{{ __('cases.action_submit') }}</button>
                            </x-ui.confirm-form>
                        @endif
                    @endif

                    {{-- Usulan AI: hasil selalu draft --}}
                    @can('create', App\Models\Recommendation::class)
                        @if ($aiAvailable && ($latest === null || $latest->status === App\Models\Recommendation::STATUS_SENT))
                            <div class="form-stack form-stack--divided">
                                <h3 class="card__title card__title--sm">{{ __('cases.ai.heading') }}</h3>
                                <p class="card__desc">{{ __('cases.ai.hint') }}</p>

                                <form method="POST" action="{{ route('recommendations.ai', $case) }}"
                                      data-pending-form="1" class="space-top-sm">
                                    @csrf
                                    <button type="submit" class="btn btn--secondary"
                                            data-pending-label="{{ __('ui.states.analyzing') }}">
                                        <x-icon name="sparkles" size="16" />
                                        {{ __('cases.ai.action') }}
                                    </button>
                                    <p class="field__hint space-top-xs">
                                        {{ __('cases.ai.action_hint', ['count' => config('llm.max_photos')]) }}
                                    </p>
                                </form>
                            </div>
                        @elseif (! $aiAvailable && auth()->user()->can('settings.manage'))
                            <p class="field__hint">
                                {{ __('cases.ai.unavailable_'.($aiReason ?? 'inactive')) }}
                            </p>
                        @endif
                    @endcan

                    {{-- Buat rekomendasi baru --}}
                    @if ($canCreateRec)
                        @if ($latest !== null && $latest->status === App\Models\Recommendation::STATUS_SENT)
                            <p class="field__hint">{{ __('cases.rec_locked_hint') }}</p>
                        @endif

                        <form method="POST" action="{{ route('recommendations.store', $case) }}"
                              class="form-stack form-stack--divided">
                            @csrf

                            <h3 class="card__title card__title--sm">{{ __('cases.rec_create_heading') }}</h3>

                            <div class="field">
                                <label for="rec-guideline" class="field__label">{{ __('cases.field_guideline') }}</label>
                                <select id="rec-guideline" name="paint_guideline_id" class="select" required>
                                    @if ($activeGuidelines->isEmpty())
                                        <option value="">{{ __('cases.field_guideline_empty') }}</option>
                                    @endif
                                    @foreach ($activeGuidelines as $guideline)
                                        <option value="{{ $guideline->id }}">{{ $guideline->title() }}</option>
                                    @endforeach
                                </select>
                                <x-ui.form-error name="paint_guideline_id" />
                            </div>

                            <div class="field">
                                <label for="rec-notes" class="field__label">{{ __('cases.field_notes') }}</label>
                                <textarea id="rec-notes" name="notes" rows="3" class="textarea"
                                          placeholder="{{ __('cases.field_notes_hint') }}">{{ old('notes') }}</textarea>
                                <x-ui.form-error name="notes" />
                            </div>

                            <button type="submit" class="btn btn--primary">{{ __('cases.action_save_draft') }}</button>
                        </form>
                    @endif

                    {{-- Riwayat rekomendasi --}}
                    @if ($recommendations->count() > 1)
                        <div class="form-stack form-stack--divided">
                            <h3 class="card__title card__title--sm">{{ __('cases.rec_heading') }}</h3>

                            <ul class="list-plain list-plain--gap6 space-top-sm">
                                @foreach ($recommendations as $rec)
                                    <li class="inline-row">
                                        <span class="table__muted">{{ \App\Support\Time::display($rec->created_at) }}</span>
                                        <x-ui.badge :status="$rec->status" :label="__('cases.rec_status.'.$rec->status)" />
                                        <span class="text-sm">{{ $rec->guideline?->title() ?? '–' }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </div>
@endsection
