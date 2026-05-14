<?php

namespace App\Mcp\Tools;

use App\Models\LeaveApplication;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\DB;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;

#[Name('leave-application-approve')]
#[Title('Approve / Reject Leave Application')]
#[Description('Approves or rejects a leave application by ID. The approver must be a registered user with approver authority.')]
class LeaveApproveApplicationTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'approver_staff_number' => ['required', 'string', 'size:6', 'regex:/^K\\d{5}$/', 'exists:users,staff_number'],
            'application_id' => ['required', 'integer', 'exists:leave_applications,id'],
            'decision' => ['required', 'in:approved,rejected'],
            'note' => ['nullable', 'string', 'max:2000'],
        ], [
            'approver_staff_number.regex' => 'approver_staff_number must match format K12345 (K + 5 digits).',
        ]);

        $approver = User::query()->where('staff_number', $validated['approver_staff_number'])->first();

        if ($approver === null) {
            return Response::error('Approver not found.');
        }

        if (! (bool) $approver->is_approver) {
            return Response::error('This user is not authorized as an approver.');
        }

        $applicationId = (int) $validated['application_id'];

        $updated = DB::transaction(function () use ($applicationId, $approver, $validated) {
            $application = LeaveApplication::query()->lockForUpdate()->find($applicationId);

            if ($application === null) {
                return null;
            }

            if ($application->status !== 'pending') {
                return [
                    'ok' => false,
                    'application' => $application->toArray(),
                ];
            }

            $application->status = $validated['decision'];
            $application->approved_by_user_id = $approver->id;
            $application->approved_at = now();
            $application->decision_note = $validated['note'] ?? null;
            $application->save();

            return [
                'ok' => true,
                'application' => $application->fresh()->toArray(),
            ];
        });

        if ($updated === null) {
            return Response::error('Leave application not found.');
        }

        if (! $updated['ok']) {
            return Response::error('This leave application is already processed and cannot be approved/rejected again.');
        }

        return Response::structured([
            'updated' => true,
            'application' => $updated['application'],
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'approver_staff_number' => $schema->string()->description('Approver staff number (must be an approver). Example: K00002.')->required(),
            'application_id' => $schema->integer()->description('Leave application ID to approve/reject.')->required(),
            'decision' => $schema->string()->enum(['approved', 'rejected'])->description('Decision.')->required(),
            'note' => $schema->string()->description('Optional decision note.')->nullable(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'updated' => $schema->boolean()->required(),
            'application' => $schema->object()->required(),
        ];
    }
}

