<?php

use App\Mcp\Servers\CocoaExportsServer;
use App\Mcp\Servers\FuelPriceServer;
use App\Mcp\Servers\KokoSsoServer;
use App\Mcp\Servers\LeaveServer;
use App\Mcp\Servers\WeatherServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp/weather', WeatherServer::class);
Mcp::web('/mcp/cocoa-exports', CocoaExportsServer::class);
Mcp::web('/mcp/fuelprice', FuelPriceServer::class);
Mcp::web('/mcp/koko-sso', KokoSsoServer::class);
Mcp::web('/mcp/leave', LeaveServer::class);
