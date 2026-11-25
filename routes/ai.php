<?php

use App\Mcp\Servers\LanguageLearnerServer;
use Laravel\Mcp\Facades\Mcp;
use Laravel\Mcp\Server\Registrar;
use Laravel\Passport\Http\Middleware\CheckToken;

Mcp::oauthRoutes();

// A valid token alone isn't enough: it must have been granted the MCP scope.
Mcp::web('/mcp', LanguageLearnerServer::class)
    ->middleware(['auth:api', CheckToken::using(Registrar::OAUTH_SCOPE)]);
