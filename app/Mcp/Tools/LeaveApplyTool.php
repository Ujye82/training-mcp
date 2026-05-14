<?php

namespace App\Mcp\Tools;

use App\Models\LeaveApplication;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;

#[Name('leave-apply')]
#[Title('Apply Leave')]
#[Description('Applies for annual or emergency leave, enforcing yearly limits (annual: 25 days, emergency: 10 days).')]
class LeaveApplyTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'staff_number' => ['required', 'string', 'size:6', 'regex:/^K\\d{5}$/', 'exists:users,staff_number'],
            'type' => ['required', 'in:annual,emergency'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'days' => ['nullable', 'integer', 'min:1', 'max:366'],
            'reason' => ['nullable', 'string', 'max:2000'],
        ], [
            'staff_number.regex' => 'staff_number must match format K12345 (K + 5 digits).',
            'type.in' => 'type must be either "annual" or "emergency".',
            'start_date.date_format' => 'start_date must be in YYYY-MM-DD format.',
            'end_date.date_format' => 'end_date must be in YYYY-MM-DD format.',
        ]);

        $user = User::query()->where('staff_number', $validated['staff_number'])->first();

        if ($user === null) {
            return Response::error('User not found for that staff_number. Register first using leave-user-register.');
        }

        $type = $validated['type'];
        $start = CarbonImmutable::createFromFormat('Y-m-d', $validated['start_date'])->startOfDay();
        $end = CarbonImmutable::createFromFormat('Y-m-d', $validated['end_date'])->startOfDay();

        if ($start->year !== $end->year) {
            return Response::error('Leave requests must be within a single calendar year.');
        }

        $days = array_key_exists('days', $validated) && $validated['days'] !== null
            ? (int) $validated['days']
            : $start->diffInDays($end) + 1;

        if ($days <= 0) {
            return Response::error('Days must be at least 1.');
        }

        $year = $start->year;
        $limit = $type === 'emergency' ? 10 : 25;

        $result = DB::transaction(function () use ($user, $type, $start, $end, $days, $year, $limit, $validated) {
            $used = (int) LeaveApplication::query()
                ->where('user_id', $user->id)
                ->where('type', $type)
                ->whereYear('start_date', $year)
                ->sum('days');

            $remaining = $limit - $used;

            if ($days > $remaining) {
                return [
                    'ok' => false,
                    'used' => $used,
                    'remaining' => $remaining,
                ];
            }

            $application = LeaveApplication::query()->create([
                'user_id' => $user->id,
                'type' => $type,
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
                'days' => $days,
                'reason' => $validated['reason'] ?? null,
                'status' => 'pending',
            ]);

            $usedAfter = $used + $days;

            return [
                'ok' => true,
                'application' => $application->fresh()->toArray(),
                'used' => $usedAfter,
                'remaining' => $limit - $usedAfter,
            ];
        });

        if (! $result['ok']) {
            $label = $type === 'emergency' ? 'emergency' : 'annual';

            return Response::error("Insufficient {$label} leave balance for {$year}. Remaining: {$result['remaining']} day(s). Requested: {$days} day(s).");
        }

        return Response::structured([
            'applied' => true,
            'year' => $year,
            'type' => $type,
            'limit' => $limit,
            'used' => $result['used'],
            'remaining' => $result['remaining'],
            'application' => $result['application'],
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'staff_number' => $schema->string()->description('Staff number (required). Example: K00001.')->required(),
            'type' => $schema->string()->enum(['annual', 'emergency'])->description('Leave type.')->required(),
            'start_date' => $schema->string()->description('Start date (YYYY-MM-DD).')->required(),
            'end_date' => $schema->string()->description('End date (YYYY-MM-DD).')->required(),
            'days' => $schema->integer()->description('Optional override for total days (default: inclusive date range).')->nullable(),
            'reason' => $schema->string()->description('Optional reason for the leave.')->nullable(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'applied' => $schema->boolean()->required(),
            'year' => $schema->integer()->required(),
            'type' => $schema->string()->enum(['annual', 'emergency'])->required(),
            'limit' => $schema->integer()->required(),
            'used' => $schema->integer()->required(),
            'remaining' => $schema->integer()->required(),
            'application' => $schema->object()->required(),
        ];
    }
}
