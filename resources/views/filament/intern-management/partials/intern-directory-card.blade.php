@php
    $isSelected = in_array($intern->id, $selectedInterns);
    $internCode = $intern->intern_code ?: ('INT-' . str_pad($intern->id, 3, '0', STR_PAD_LEFT));
    $displayName = $intern->name ?: ($intern->offerletter?->name ?? 'Unknown Intern');
    $roleName = $intern->internship_role ?: ($intern->offerletter?->internship_role ?? $intern->domain ?? 'Intern');
    
    $rawBatch = $intern->batch?->batch_name ?? $intern->offerletter?->batch_name;
    $hasBatch = filled($rawBatch);
    $batchDisplay = $hasBatch ? $rawBatch : 'Batch';

    $rawProject = $intern->project_name ?? $intern->team?->team_name;
    $hasProject = filled($rawProject);
    $projectDisplay = $hasProject ? $rawProject : 'Project';

    // Mentor name
    $mentorName = $intern->team?->mentor_name ?: 'Mentor not assigned';

    // Attendance status resolution for TODAY
    $status = $intern->today_status;

    // Status colors and styling matching Stitch Dark Theme & Reference Image
    $statusMap = [
        'present'   => ['bg' => 'rgba(16, 185, 129, 0.12)', 'text' => '#34d399', 'dot' => '#34d399', 'border' => 'rgba(16, 185, 129, 0.4)', 'label' => 'Present'],
        'wfh'       => ['bg' => 'rgba(59, 130, 246, 0.12)', 'text' => '#60a5fa', 'dot' => '#60a5fa', 'border' => 'rgba(59, 130, 246, 0.4)', 'label' => 'WFH'],
        'late'      => ['bg' => 'rgba(245, 158, 11, 0.12)', 'text' => '#fbbf24', 'dot' => '#fbbf24', 'border' => 'rgba(245, 158, 11, 0.4)', 'label' => 'Late'],
        'leave'     => ['bg' => 'rgba(168, 85, 247, 0.12)', 'text' => '#c084fc', 'dot' => '#c084fc', 'border' => 'rgba(168, 85, 247, 0.4)', 'label' => 'Leave'],
        'holiday'   => ['bg' => 'rgba(147, 51, 234, 0.12)', 'text' => '#d8b4fe', 'dot' => '#d8b4fe', 'border' => 'rgba(147, 51, 234, 0.4)', 'label' => 'Holiday'],
        'absent'    => ['bg' => 'rgba(239, 68, 68, 0.12)', 'text' => '#f87171', 'dot' => '#f87171', 'border' => 'rgba(239, 68, 68, 0.4)', 'label' => 'Absent'],
        'unmarked'  => ['bg' => 'rgba(148, 163, 184, 0.12)', 'text' => '#94a3b8', 'dot' => '#94a3b8', 'border' => 'rgba(148, 163, 184, 0.3)', 'label' => 'Unmarked'],
        'week-off'  => ['bg' => 'rgba(139, 92, 246, 0.12)', 'text' => '#a78bfa', 'dot' => '#a78bfa', 'border' => 'rgba(139, 92, 246, 0.3)', 'label' => 'Week-Off'],
        'completed' => ['bg' => 'rgba(59, 130, 246, 0.12)', 'text' => '#60a5fa', 'dot' => '#60a5fa', 'border' => 'rgba(59, 130, 246, 0.4)', 'label' => 'Completed'],
    ];
    $statusInfo = $statusMap[strtolower($status)] ?? $statusMap['unmarked'];

    // Attendance stats
    $attendances = $intern->attendances ?? collect();
    $totDays = $attendances->count();
    $presDays = $attendances->whereIn('status', ['present', 'wfh', 'late'])->count();
    if ($totDays > 0) {
        $attRate = round(($presDays / $totDays) * 100);
        $attRateString = "{$attRate}% ({$presDays}/{$totDays}d)";
    } else {
        $attRateString = "0% (0d)";
    }

    // Task status resolution
    $allTasks = $activeTasks ?? null;
    $allAssignments = $activeAssignments ?? null;
    $taskStats = $intern->getTaskStats($allTasks, $allAssignments);
    $totalAssigned = $taskStats['total'];
    $completedCount = $taskStats['completed'];
    $pendingTasksCount = $taskStats['pending'];
    $overdueCount = $taskStats['overdue'];

    // Initials for avatar fallback
    $words = explode(' ', trim($displayName));
    $initials = strtoupper(substr($words[0] ?? 'I', 0, 1) . substr($words[1] ?? '', 0, 1));
    if (empty($initials)) $initials = 'SD';

    $profileUrl = \App\Filament\Resources\InternManagement\InternResource::getUrl('view', ['record' => $intern]);
@endphp

<div
    wire:key="intern-card-{{ $intern->id }}-{{ $isSelected ? 'selected' : 'unselected' }}-login-{{ $intern->is_login_enabled ? '1' : '0' }}"
    style="background-color: #0b1326; border-radius: 16px; border: 1.5px solid {{ $isSelected ? '#3b82f6' : '#1c2638' }}; box-shadow: {{ $isSelected ? '0 0 0 1px #3b82f6, 0 4px 16px rgba(59, 130, 246, 0.25)' : '0 4px 16px rgba(0,0,0,0.25)' }}; padding: 18px; display: flex; flex-direction: column; gap: 14px; transition: all 0.2s ease;">

    {{-- Top Row: Checkbox + Code (Left) | Login Toggle & Status Pill (Right) --}}
    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
        <div style="display: flex; align-items: center; gap: 10px;">
            <input
                type="checkbox"
                value="{{ $intern->id }}"
                wire:click="toggleSelectIntern({{ $intern->id }})"
                {{ $isSelected ? 'checked' : '' }}
                style="width: 18px; height: 18px; border-radius: 4px; cursor: pointer; accent-color: #3b82f6; background-color: #172235; border: 1.5px solid #334155;"
            />
            <span style="font-size: 15px; font-weight: 800; color: #ffffff; letter-spacing: -0.01em;">
                {{ $internCode }}
            </span>
        </div>

        <div style="display: flex; align-items: center; gap: 8px;">
            {{-- Interactive Dashboard Login Toggle Button --}}
            <button
                type="button"
                wire:click.stop="toggleLoginAccess({{ $intern->id }})"
                title="{{ $intern->is_login_enabled ? 'Click to Disable Dashboard Login' : 'Click to Enable Dashboard Login' }}"
                style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px 4px 6px; border-radius: 9999px; font-size: 11px; font-weight: 700; cursor: pointer; transition: all 0.2s ease; border: 1px solid {{ $intern->is_login_enabled ? 'rgba(16, 185, 129, 0.45)' : 'rgba(239, 68, 68, 0.45)' }}; background-color: {{ $intern->is_login_enabled ? 'rgba(16, 185, 129, 0.15)' : 'rgba(239, 68, 68, 0.15)' }}; color: {{ $intern->is_login_enabled ? '#34d399' : '#f87171' }}; outline: none;"
                onmouseover="this.style.transform='scale(1.05)';"
                onmouseout="this.style.transform='scale(1)';"
            >
                <span style="position: relative; display: inline-block; width: 26px; height: 15px; background-color: {{ $intern->is_login_enabled ? '#10b981' : '#334155' }}; border-radius: 9999px; transition: all 0.2s ease; flex-shrink: 0;">
                    <span style="position: absolute; top: 1.5px; left: {{ $intern->is_login_enabled ? '12.5px' : '1.5px' }}; width: 12px; height: 12px; background-color: #ffffff; border-radius: 50%; transition: all 0.2s ease; box-shadow: 0 1px 2px rgba(0,0,0,0.4);"></span>
                </span>
                <span>{{ $intern->is_login_enabled ? 'Login ON' : 'Login OFF' }}</span>
            </button>

            <div style="background-color: {{ $statusInfo['bg'] }}; color: {{ $statusInfo['text'] }}; border: 1px solid {{ $statusInfo['border'] }}; font-size: 13px; font-weight: 600; padding: 3px 12px; border-radius: 9999px; display: inline-flex; align-items: center; gap: 6px;">
                <span style="width: 7px; height: 7px; border-radius: 50%; background-color: {{ $statusInfo['dot'] }};"></span>
                {{ $statusInfo['label'] }}
            </div>
        </div>
    </div>

    {{-- Middle Profile Row: Circular Avatar + Name & Role --}}
    <a
        href="{{ $profileUrl }}"
        style="text-decoration: none; color: inherit; display: flex; align-items: center; gap: 12px; cursor: pointer;">
        <div style="width: 46px; height: 46px; border-radius: 50%; overflow: hidden; flex-shrink: 0; background-color: #172235; color: #38bdf8; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 15px; border: 1px solid #233149;">
            @if ($intern->intern_image)
                <img src="{{ asset('storage/' . $intern->intern_image) }}" alt="{{ $displayName }}" style="width: 100%; height: 100%; object-fit: cover;" />
            @else
                {{ $initials }}
            @endif
        </div>

        <div style="min-width: 0; flex-grow: 1;">
            <div style="font-size: 16px; font-weight: 800; color: #ffffff; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; line-height: 1.25;">
                {{ $displayName }}
            </div>
            <div style="font-size: 13px; color: #60a5fa; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 3px; font-weight: 500;">
                {{ $roleName }}
            </div>
        </div>
    </a>

    {{-- Badges Row: Batch Pill + Project Pill --}}
    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: nowrap; overflow: hidden;">
        <div style="background-color: #0c1c38; color: #60a5fa; border: 1px solid #1d4ed8; font-size: 12px; font-weight: 600; padding: 5px 11px; border-radius: 8px; display: inline-flex; align-items: center; gap: 5px; flex-shrink: 1; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
            <span style="font-size: 13px;">🗓️</span>
            <span style="overflow: hidden; text-overflow: ellipsis;">Batch: {{ $batchDisplay }}</span>
        </div>

        <div style="background-color: #210f36; color: #c084fc; border: 1px solid #7c3aed; font-size: 12px; font-weight: 600; padding: 5px 11px; border-radius: 8px; display: inline-flex; align-items: center; gap: 5px; flex-shrink: 1; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="Project: {{ $projectDisplay }}@if($intern->assigned_module) • Module: {{ $intern->assigned_module }}@endif">
            <span style="font-size: 13px;">🚀</span>
            <span style="overflow: hidden; text-overflow: ellipsis;">Project: {{ $projectDisplay }}@if($intern->assigned_module) <span style="color: #e9d5ff; font-weight: 700;">({{ $intern->assigned_module }})</span>@endif</span>
        </div>
    </div>

    {{-- First Day Welcome Card Button & Document Badges --}}
    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap;">
        <a
            href="{{ route('intern.welcome-card.download', ['id' => $intern->id]) }}"
            target="_blank"
            title="Download First-Day Welcome Card PDF"
            style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 8px; font-size: 11px; font-weight: 700; background-color: rgba(245, 158, 11, 0.12); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.35); text-decoration: none; transition: all 0.15s ease;"
            onmouseover="this.style.backgroundColor='rgba(245, 158, 11, 0.22)'; this.style.borderColor='rgba(245, 158, 11, 0.6)';"
            onmouseout="this.style.backgroundColor='rgba(245, 158, 11, 0.12)'; this.style.borderColor='rgba(245, 158, 11, 0.35)';"
        >
            <svg style="width: 13px; height: 13px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" />
            </svg>
            <span>Welcome Card</span>
        </a>

        @if ($intern->cert_ref_id || $intern->letter_ref_id)
            <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                @if ($intern->cert_ref_id)
                    <span style="background-color: rgba(245, 158, 11, 0.12); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.35); font-size: 11px; font-weight: 700; padding: 3px 8px; border-radius: 6px; font-family: ui-monospace, monospace;">
                        🏅 {{ $intern->cert_ref_id }}
                    </span>
                @endif
                @if ($intern->letter_ref_id)
                    <span style="background-color: rgba(16, 185, 129, 0.12); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.35); font-size: 11px; font-weight: 700; padding: 3px 8px; border-radius: 6px; font-family: ui-monospace, monospace;">
                        📄 {{ $intern->letter_ref_id }}
                    </span>
                @endif
            </div>
        @endif
    </div>

    {{-- Mentor & Attendance Stats Row --}}
    <div style="display: flex; align-items: center; justify-content: space-between; gap: 8px;">
        <div style="font-size: 13px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
            <span style="color: #ffffff; font-weight: 700;">Mentor:</span>
            <span style="color: #94a3b8; font-weight: 500; margin-left: 3px;">{{ $mentorName }}</span>
        </div>
        <div style="display: inline-flex; align-items: center; gap: 5px; color: #34d399; font-size: 13px; font-weight: 700; white-space: nowrap; flex-shrink: 0;">
            <span style="width: 6px; height: 6px; border-radius: 50%; background-color: #34d399;"></span>
            <span>{{ $attRateString }}</span>
        </div>
    </div>

    {{-- Bottom Banner: Tasks status --}}
    <div>
        @if ($overdueCount > 0)
            <div style="width: 100%; background-color: rgba(239, 68, 68, 0.12); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.35); font-size: 13px; font-weight: 600; padding: 8px 12px; border-radius: 10px; display: flex; align-items: center; justify-content: center; gap: 6px; text-align: center;">
                <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
                <span>{{ $pendingTasksCount }} {{ \Illuminate\Support\Str::plural('task', $pendingTasksCount) }} assigned ({{ $overdueCount }} overdue)</span>
            </div>
        @elseif ($pendingTasksCount > 0)
            <div style="width: 100%; background-color: rgba(245, 158, 11, 0.12); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.35); font-size: 13px; font-weight: 600; padding: 8px 12px; border-radius: 10px; display: flex; align-items: center; justify-content: center; gap: 6px; text-align: center;">
                <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                </svg>
                <span>{{ $pendingTasksCount }} {{ \Illuminate\Support\Str::plural('task', $pendingTasksCount) }} assigned</span>
            </div>
        @elseif ($totalAssigned > 0)
            <div style="width: 100%; background-color: rgba(16, 185, 129, 0.12); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.35); font-size: 13px; font-weight: 600; padding: 8px 12px; border-radius: 10px; display: flex; align-items: center; justify-content: center; gap: 6px; text-align: center;">
                <span style="font-size: 14px; font-weight: 800;">✓</span>
                <span>All tasks completed</span>
            </div>
        @else
            <div style="width: 100%; background-color: rgba(148, 163, 184, 0.08); color: #94a3b8; border: 1px solid rgba(148, 163, 184, 0.2); font-size: 13px; font-weight: 600; padding: 8px 12px; border-radius: 10px; display: flex; align-items: center; justify-content: center; gap: 6px; text-align: center;">
                <svg style="width: 15px; height: 15px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4" />
                </svg>
                <span>No tasks assigned</span>
            </div>
        @endif
    </div>

</div>
