<?php

namespace App\Mcp\Tools;

use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Title;
use Laravel\Mcp\Server\Tool;

#[Name('leave-user-register')]
#[Title('Register User (Leave)')]
#[Description('Registers a new user for leave applications. Requires a valid staff number (6 chars, format: K12345).')]
class LeaveRegisterUserTool extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $validated = $request->validate([
            'staff_number' => ['required', 'string', 'size:6', 'regex:/^K\\d{5}$/', 'unique:users,staff_number'],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['nullable', 'string', 'min:8', 'max:255'],
        ], [
            'staff_number.regex' => 'staff_number must match format K12345 (K + 5 digits).',
        ]);

        $password = $validated['password'] ?? Str::random(32);

        $user = User::query()->create([
            'staff_number' => $validated['staff_number'],
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($password),
        ]);

        return Response::structured([
            'registered' => true,
            'user' => [
                'id' => $user->id,
                'staff_number' => $user->staff_number,
                'name' => $user->name,
                'email' => $user->email,
                'created_at' => $user->created_at?->toISOString(),
            ],
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'staff_number' => $schema->string()->description('Staff number (6 chars). Example: K00001.')->required(),
            'name' => $schema->string()->description('Full name.')->required(),
            'email' => $schema->string()->description('Email (must be unique).')->required(),
            'password' => $schema->string()->description('Optional password (min 8). If omitted, a random password is generated.')->nullable(),
        ];
    }

    public function outputSchema(JsonSchema $schema): array
    {
        return [
            'registered' => $schema->boolean()->required(),
            'user' => $schema->object()->required(),
        ];
    }
}

