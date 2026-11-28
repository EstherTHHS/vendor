<?php

declare(strict_types=1);

use App\Core\Request;

// Front controller: every request (web + /api) enters here.
[$kernel] = (require dirname(__DIR__) . '/config/bootstrap.php')();

$response = $kernel->handle(Request::fromGlobals());
$response->send();
