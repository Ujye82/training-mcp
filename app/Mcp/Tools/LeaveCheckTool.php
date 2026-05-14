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

#[Name('leave-check')]
#[Title('Check Leave')]
#[Description('Checks leave balance and lists leave applications for a user in a given year (annual: 25 days, emergency: 10 days).')]
class LeaveCheckTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'staff_number' => ['nullable', 'string', 'size:6', 'regex:/^K\\d{5}$/', 'exists:users,staff_number', 'required_without_all:user_id,email'],
            'user_id' => ['nullable', 'integer', 'exists:users,id', 'required_without_all:staff_number,email'],
            'email' => ['nullable', 'email', 'exists:users,email', 'required_without_all:staff_number,user_id'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ], [
            'staff_number.required_without_all' => 'Provide staff_number, user_id, or email.',
            'staff_number.regex' => 'staff_number must match format K12345 (K + 5 digits).',
            'user_id.required_without_all' => 'Provide staff_number, user_id, or email.',
            'email.required_without_all' => 'Provide staff_number, user_id, or email.',
        ]);

        $user = $this->resolveUser($validated);

        $year = (int) ($validated['year'] ?? now()->year);
        $limit = (int) ($validated['limit'] ?? 50);

        $annualUsed = (int) LeaveApplication::query()
            ->where('user_id', $user->id)
            ->where('type', 'annual')
            ->whereYear('start_date', $year)
            ->sum('days');

        $emergencyUsed = (int) LeaveApplication::query()
            ->where('user_id', $user->id)
            ->where('type', 'emergency')
            ->whereYear('start_date', $year)
            ->sum('days');

        $annualLimit = 25;
        $emergencyLimit = 10;

        $applications = LeaveApplication::query()
            ->where('user_id', $user->id)
            ->whereYear('start_date', $year)
            ->orderByDesc('start_date')
            ->limit($limit)
            ->get()
            ->map(fn (LeaveApplication $a) => $a->toArray())
            ->all();

        return Response::structured([
            'user' => [
                'id' => $user->id,
                'staff_number' => $user->staff_number,
                'name' => $user->name,
                'email' => $user->email,
            ],
            'year' => $year,
            'limits' => [
                'annual' => $annualLimit,
                'emergency' => $emergencyLimit,
            ],
            'used' => [
                'annual' => $annualUsed,
                'emergency' => $emergencyUsed,
            ],
            'remaining' => [
                'annual' => max(0, $annualLimit - $annualUsed),
                'emergency' => max(0, $emergencyLimit - $emergencyUsed),
            ],
            'applications' => $applications,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'staff_number' => $schema->string()->description('Staff number. Example: K00001.')->nullable(),
            'user_id' => $schema->integer()->description('User ID.')->nullable(),
            'email' => $schema->string()->description('User email.')->nullable(),
            'year' => $schema->integer()->description('Calendar year to check (default: current year).')->nullable(),
            'limit' => $schema->integer()->description('Max number of applications to return (default: 50).')->nullable(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'user' => $schema->object()->required(),
            'year' => $schema->integer()->required(),
            'limits' => $schema->object()->required(),
            'used' => $schema->object()->required(),
            'remaining' => $schema->object()->required(),
            'applications' => $schema->array()->required(),
        ];
    }

    private function resolveUser(array $validated): User
    {
        if (array_key_exists('staff_number', $validated) && $validated['staff_number'] !== null) {
            return User::query()->where('staff_number', $validated['staff_number'])->firstOrFail();
        }

        if (array_key_exists('user_id', $validated) && $validated['user_id'] !== null) {
            return User::query()->findOrFail((int) $validated['user_id']);
        }

        return User::query()->where('email', $validated['email'])->firstOrFail();
    }
}
