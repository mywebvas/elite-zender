@extends('components.layouts.admin')

@section('title', 'Reputation & TLS Metrics Dashboard')

@section('content')
<div class="container mx-auto px-4 py-8">
    <h1 class="text-3xl font-bold mb-6">Reputation & TLS Metrics Dashboard</h1>

    @if(session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-4">
            {{ session('success') }}
        </div>
    @endif

    <!-- Overview Stats -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-sm font-medium text-gray-500">Total Relays</h3>
            <p class="mt-1 text-3xl font-semibold text-gray-900">{{ $reputationStats['total_relays'] }}</p>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-sm font-medium text-gray-500">Average Reputation</h3>
            <p class="mt-1 text-3xl font-semibold text-gray-900">
                {{ number_format($reputationStats['avg_reputation'], 1) }}/100
            </p>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-sm font-medium text-gray-500">Paused Relays</h3>
            <p class="mt-1 text-3xl font-semibold text-red-600">{{ $reputationStats['paused_relays'] }}</p>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-sm font-medium text-gray-500">Warning Relays</h3>
            <p class="mt-1 text-3xl font-semibold text-yellow-600">{{ $reputationStats['warning_relays'] }}</p>
        </div>
    </div>

    <!-- TLS Stats -->
    <div class="bg-white rounded-lg shadow p-6 mb-8">
        <h2 class="text-xl font-bold mb-4">TLS Reporting</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <p class="text-sm text-gray-500">Total Failures (24h)</p>
                <p class="text-2xl font-semibold">{{ $tlsStats['total_failures'] }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Relays with Issues</p>
                <p class="text-2xl font-semibold">{{ $tlsStats['relays_with_issues'] }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Total Relays</p>
                <p class="text-2xl font-semibold">{{ $tlsStats['total_relays'] }}</p>
            </div>
        </div>
    </div>

    <!-- Relay Details -->
    <div class="bg-white rounded-lg shadow overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200">
            <h2 class="text-xl font-bold">Relay Reputation & TLS Status</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Relay
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Status
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Reputation Score
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Bounce Rate
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Complaint Rate
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Open Rate
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            TLS Failures
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                            Actions
                        </th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($relayMetrics as $metric)
                        @php
                            $relay = $metric['relay'];
                            $metrics = $metric['metrics'];
                            $tlsFailures = $metric['tls_failures'];
                            $shouldPause = $metric['should_pause'];
                        @endphp
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">{{ $relay->name }}</div>
                                <div class="text-sm text-gray-500">{{ $relay->host }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($relay->status === 'active')
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                        Active
                                    </span>
                                @elseif($relay->status === 'paused')
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                        Paused
                                    </span>
                                @else
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">
                                        {{ ucfirst($relay->status) }}
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-semibold
                                    @if($metrics['reputation_score'] >= 80) text-green-600
                                    @elseif($metrics['reputation_score'] >= 70) text-yellow-600
                                    @else text-red-600
                                    @endif">
                                    {{ number_format($metrics['reputation_score'], 1) }}/100
                                </div>
                                <div class="text-xs text-gray-500">
                                    Sample: {{ $metrics['sample_size'] }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm {{ $metrics['bounce_rate'] > 0.05 ? 'text-red-600' : 'text-gray-900' }}">
                                    {{ number_format($metrics['bounce_rate'] * 100, 2) }}%
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm {{ $metrics['complaint_rate'] > 0.01 ? 'text-red-600' : 'text-gray-900' }}">
                                    {{ number_format($metrics['complaint_rate'] * 100, 2) }}%
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">
                                    {{ number_format($metrics['open_rate'] * 100, 2) }}%
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm {{ $tlsFailures > 10 ? 'text-red-600' : 'text-gray-900' }}">
                                    {{ $tlsFailures }}
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                @if($shouldPause)
                                    <span class="text-red-600 font-semibold">⚠️ Should Pause</span>
                                @endif
                                <div class="mt-2 space-x-2">
                                    <form method="POST" action="{{ route('admin.reputation.reset-metrics', $relay) }}" class="inline">
                                        @csrf
                                        <button type="submit"
                                                class="text-indigo-600 hover:text-indigo-900"
                                                onclick="return confirm('Reset reputation metrics for {{ $relay->name }}?')">
                                            Reset Metrics
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.reputation.clear-tls', $relay) }}" class="inline">
                                        @csrf
                                        <button type="submit"
                                                class="text-red-600 hover:text-red-900"
                                                onclick="return confirm('Clear TLS reports for {{ $relay->name }}?')">
                                            Clear TLS
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Legend -->
    <div class="mt-8 bg-blue-50 border border-blue-200 rounded-lg p-6">
        <h3 class="text-lg font-semibold text-blue-900 mb-2">Legend</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            <div>
                <p class="font-semibold text-green-700">Reputation Score ≥ 80</p>
                <p class="text-gray-600">Good reputation, safe to send</p>
            </div>
            <div>
                <p class="font-semibold text-yellow-700">Reputation Score 70-79</p>
                <p class="text-gray-600">Warning level, monitor closely</p>
            </div>
            <div>
                <p class="font-semibold text-red-700">Reputation Score &lt; 70</p>
                <p class="text-gray-600">Critical level, may be auto-paused</p>
            </div>
            <div>
                <p class="font-semibold text-gray-700">TLS Failures &gt; 10</p>
                <p class="text-gray-600">Alert threshold exceeded, investigate</p>
            </div>
        </div>
    </div>
</div>
@endsection