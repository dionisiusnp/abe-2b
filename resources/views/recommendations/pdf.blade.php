<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('cases.pdf.title') }} #{{ $case->id }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1f2937; margin: 24px; }
        h1 { font-size: 18px; margin: 0 0 2px; }
        h2 { font-size: 13px; margin: 18px 0 6px; border-bottom: 1px solid #d1d5db; padding-bottom: 3px; }
        .muted { color: #6b7280; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; margin-top: 4px; }
        th, td { border: 1px solid #d1d5db; padding: 5px 7px; text-align: left; vertical-align: top; }
        th { background: #f3f4f6; font-size: 11px; }
        .badge { display: inline-block; background: #e5e7eb; padding: 1px 6px; border-radius: 3px; font-size: 11px; }
        .photo { width: 46%; margin: 1%; border: 1px solid #d1d5db; }
        .footer { margin-top: 24px; font-size: 10px; color: #9ca3af; border-top: 1px solid #e5e7eb; padding-top: 6px; }
    </style>
</head>
<body>
    <h1>{{ __('cases.pdf.title') }}</h1>
    <div class="muted">
        {{ __('cases.pdf.case_label') }} #{{ $case->id }} —
        {{ __('cases.pdf.generated', ['date' => \App\Support\Time::display(now())]) }}
    </div>

    <h2>{{ __('cases.pdf.case_label') }}</h2>
    <table>
        <tr>
            <th style="width:22%">{{ __('cases.pdf.location') }}</th>
            <td>{{ $case->location }}</td>
        </tr>
        <tr>
            <th>{{ __('cases.pdf.created') }}</th>
            <td>{{ \App\Support\Time::display($case->created_at) }}</td>
        </tr>
        <tr>
            <th>{{ __('cases.pdf.phone') }}</th>
            <td>{{ $case->contractor_phone ?: '—' }}</td>
        </tr>
        <tr>
            <th>{{ __('cases.pdf.symptoms') }}</th>
            <td>
                @foreach ($case->symptoms ?? [] as $symptom)
                    <span class="badge">{{ __('cases.symptoms.'.$symptom) }}</span>
                @endforeach
            </td>
        </tr>
    </table>

    @if ($recommendation->notes)
        <h2>{{ __('cases.pdf.notes') }}</h2>
        <p>{{ $recommendation->notes }}</p>
    @endif

    <h2>{{ __('cases.pdf.checklist') }}</h2>
    @php $snapshot = $recommendation->checklist_snapshot ?? []; @endphp
    @if (empty($snapshot['answers']))
        <p class="muted">—</p>
    @else
        <table>
            <thead>
                <tr>
                    <th style="width:20%">{{ __('cases.pdf.symptoms') }}</th>
                    <th>{{ __('cases.column_item') }}</th>
                    <th style="width:18%">{{ __('cases.pdf.value') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($snapshot['answers'] as $row)
                    <tr>
                        <td>{{ __('cases.symptoms.'.$row['symptom']) }}</td>
                        <td>{{ app()->getLocale() === 'en' ? $row['label_en'] : $row['label_id'] }}</td>
                        <td>{{ $row['value'] ? __('cases.answers.'.$row['value']) : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>{{ __('cases.pdf.guideline') }}</h2>
    <p>
        <strong>{{ $guideline?->title() ?? '—' }}</strong>
        @if ($version)
            — {{ __('cases.pdf.version') }} {{ $version->version }}
        @endif
    </p>
    @if ($version)
        <p style="white-space: pre-wrap">{{ $version->body() }}</p>
    @endif

    @if ($photos->isNotEmpty())
        <h2>{{ __('cases.pdf.photos') }}</h2>
        <table>
            <tr>
                @foreach ($photos as $photo)
                    <td class="photo" style="width:46%">
                        <img src="data:image/{{ $photo->mime_type }};base64,{{ base64_encode($photo->getPath()) }}"
                             alt="" style="width:100%" />
                    </td>
                    @if ($loop->iteration % 2 === 0 && ! $loop->last)
                        </tr><tr>
                    @endif
                @endforeach
            </tr>
        </table>
    @endif

    <h2>{{ __('cases.pdf.approved') }}</h2>
    <table>
        <tr>
            <th style="width:22%">{{ __('cases.pdf.approved') }}</th>
            <td>
                @if ($recommendation->approved_at)
                    {{ $recommendation->approver?->name ?? '—' }} — {{ \App\Support\Time::display($recommendation->approved_at) }}
                @else
                    —
                @endif
            </td>
        </tr>
        <tr>
            <th>{{ __('cases.pdf.sent') }}</th>
            <td>
                @if ($recommendation->sent_at)
                    {{ $recommendation->sender?->name ?? '—' }} — {{ \App\Support\Time::display($recommendation->sent_at) }}
                @else
                    —
                @endif
            </td>
        </tr>
    </table>

    <div class="footer">{{ __('cases.pdf.footer') }}</div>
</body>
</html>
