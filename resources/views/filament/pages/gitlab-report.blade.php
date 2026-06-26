@extends('filament::page')

@section('content')
    <div class="space-y-6">
        <h1 class="text-2xl font-bold">GitLab Board Report</h1>
        @if(!empty($generatedImagePath))
            <div class="mb-4">
                <img src="{{ $generatedImagePath }}" alt="GitLab Board Report" class="rounded shadow-md" />
            </div>
        @endif
        <div class="grid grid-cols-1 gap-4">
            @foreach($boardReport as $list)
                <div class="border rounded p-4 shadow-sm">
                    <h2 class="text-xl font-semibold mb-2">{{ $list['list_name'] }}</h2>
                    @if(count($list['issues']))
                        <ul class="space-y-2">
                            @foreach($list['issues'] as $issue)
                                <li class="p-2 bg-gray-50 rounded">
                                    <a href="{{ $issue['web_url'] }}" target="_blank" class="font-medium text-blue-600">#{{ $issue['iid'] }} {{ $issue['title'] }}</a>
                                    <div class="text-sm text-gray-600">
                                        {{ $issue['state'] }} | {{ $issue['assignee'] ?? 'Unassigned' }}
                                    </div>
                                    @if(!empty($issue['labels']))
                                        <div class="mt-1">
                                            @foreach($issue['labels'] as $label)
                                                <span class="inline-block bg-blue-100 text-blue-800 text-xs px-2 py-0.5 rounded mr-1">{{ $label }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="text-gray-500">No issues in this column.</p>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
@endsection
