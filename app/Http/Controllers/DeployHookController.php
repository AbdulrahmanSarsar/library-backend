<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Throwable;

/**
 * POST /api/_deploy — called by .github/workflows/deploy.yml right after the FTP upload.
 * Shared hosting has no SSH, so this runs the artisan steps a normal deploy would run.
 * Disabled (404) unless DEPLOY_TOKEN is set in the server's .env.
 */
class DeployHookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $token = (string) config('app.deploy_token');

        abort_if($token === '', 404);
        abort_unless(hash_equals($token, (string) $request->header('X-Deploy-Token')), 404);

        foreach (['framework/cache/data', 'framework/sessions', 'framework/views', 'app/public', 'logs'] as $dir) {
            @mkdir(storage_path($dir), 0775, true);
        }

        $steps = [];
        foreach ([['optimize:clear', []], ['migrate', ['--force' => true]], ['optimize', []], ['storage:link', []]] as [$command, $args]) {
            try {
                $code = Artisan::call($command, $args);
                $steps[$command] = $code === 0 ? 'ok' : trim(Artisan::output());
            } catch (Throwable $e) {
                // storage:link fails on hosts that block symlink(); everything else must succeed.
                if ($command !== 'storage:link') {
                    return response()->json(['success' => false, 'step' => $command, 'error' => $e->getMessage()], 500);
                }
                $steps[$command] = 'skipped: '.$e->getMessage();
            }
        }

        return response()->json(['success' => true, 'version' => config('app.version'), 'steps' => $steps]);
    }
}
