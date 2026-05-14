<?php

namespace App\Mcp\Tools;

use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;

#[Name('leave-user-find')]
#[Title('Find User By Staff Number')]
#[Description('Finds a user by staff number (format: K12345).')]
class LeaveUserFindTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'staff_number' => ['required', 'string', 'size:6', 'regex:/^K\\d{5}$/', 'exists:users,staff_number'],
        ], [
            'staff_number.regex' => 'staff_number must match format K12345 (K + 5 digits).',
        ]);

        $user = User::query()->where('staff_number', $validated['staff_number'])->first();

        if ($user === null) {
            return Response::error('User not found for that staff_number.');
        }

        return Response::structured([
            'found' => true,
            'user' => [
                'id' => $user->id,
                'staff_number' => $user->staff_number,
                'name' => $user->name,
                'email' => $user->email,
            ],
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'staff_number' => $schema->string()->description('Staff number. Example: K00001.')->required(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'found' => $schema->boolean()->required(),
            'user' => $schema->object()->required(),
        ];
    }
}

