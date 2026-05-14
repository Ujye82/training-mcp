<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\LeaveApproveApplicationTool;
use App\Mcp\Tools\LeaveApprovalsListTool;
use App\Mcp\Tools\LeaveApproverRegisterTool;
use App\Mcp\Tools\LeaveApplyTool;
use App\Mcp\Tools\LeaveCheckTool;
use App\Mcp\Tools\LeaveRegisterUserTool;
use App\Mcp\Tools\LeaveUserFindTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Leave Server')]
#[Version('0.1.0')]
#[Instructions('Apply for leave and check leave balances (annual leave max 25 days/year, emergency leave max 10 days/year).')]
class LeaveServer extends Server
{
    protected array $supportedProtocolVersion = [
        '2026-01-26',
        '2025-11-25',
        '2025-06-18',
        '2025-03-26',
        '2024-11-05',
    ];

    protected array $tools = [
        LeaveRegisterUserTool::class,
        LeaveApproverRegisterTool::class,
        LeaveUserFindTool::class,
        LeaveApplyTool::class,
        LeaveCheckTool::class,
        LeaveApprovalsListTool::class,
        LeaveApproveApplicationTool::class,
    ];

    protected array $resources = [
        //
    ];

    protected array $prompts = [
        //
    ];
}
