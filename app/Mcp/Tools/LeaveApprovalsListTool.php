<?php

namespace App\Mcp\Tools;

use App\Models\LeaveApplication;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;

#[Name('leave-approvals-list')]
#[Title('List Leave Applications (Approver)')]
#[Description('Lists leave applications for approvers. Defaults to pending applications for the current year.')]
class LeaveApprovalsListTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'approver_staff_number' => ['required', 'string', 'size:6', 'regex:/^K\\d{5}$/', 'exists:users,staff_number'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'status' => ['nullable', 'in:pending,approved,rejected'],
            'staff_number' => ['nullable', 'string', 'size:6', 'regex:/^K\\d{5}$/'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ], [
            'approver_staff_number.regex' => 'approver_staff_number must match format K12345 (K + 5 digits).',
            'staff_number.regex' => 'staff_number must match format K12345 (K + 5 digits).',
        ]);

        $approver = User::query()->where('staff_number', $validated['approver_staff_number'])->first();

        if ($approver === null) {
            return Response::error('Approver not found.');
        }

        if (! (bool) $approver->is_approver) {
            return Response::error('This user is not authorized as an approver.');
        }

        $year = (int) ($validated['year'] ?? now()->year);
        $status = $validated['status'] ?? 'pending';
        $limit = (int) ($validated['limit'] ?? 50);

        $query = LeaveApplication::query()
            ->whereYear('start_date', $year)
            ->where('status', $status)
            ->orderBy('start_date')
            ->limit($limit);

        if (array_key_exists('staff_number', $validated) && $validated['staff_number'] !== null) {
            $user = User::query()->where('staff_number', $validated['staff_number'])->first();

            if ($user === null) {
                return Response::structured([
                    'year' => $year,
                    'status' => $status,
                    'applications' => [],
                ]);
            }

            $query->where('user_id', $user->id);
        }

        $applications = $query->get()->map(fn (LeaveApplication $a) => $a->toArray())->all();

        return Response::structured([
            'year' => $year,
            'status' => $status,
            'applications' => $applications,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'approver_staff_number' => $schema->string()->description('Approver staff number (must be an approver).')->required(),
            'year' => $schema->integer()->description('Calendar year filter (default: current year).')->nullable(),
            'status' => $schema->string()->enum(['pending', 'approved', 'rejected'])->description('Status filter (default: pending).')->nullable(),
            'staff_number' => $schema->string()->description('Optional applicant staff number filter.')->nullable(),
            'limit' => $schema->integer()->description('Max results (default: 50).')->nullable(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'year' => $schema->integer()->required(),
            'status' => $schema->string()->required(),
            'applications' => $schema->array()->required(),
        ];
    }
}

