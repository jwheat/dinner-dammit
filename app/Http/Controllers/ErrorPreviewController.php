<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

/**
 * Local-only preview of the branded error pages.
 *
 * Design tooling: it renders each error view at its real status code so the
 * pages can be reviewed without breaking anything to trigger them. The routes
 * that point here are registered only when the environment is "local" (see
 * routes/web.php), so this controller is unreachable in production.
 */
class ErrorPreviewController extends Controller
{
    /**
     * Statuses with a branded view, in the order the preview gallery shows them.
     */
    private const STATUSES = [404, 500, 503, 419, 403, 429];

    public function index(): View
    {
        return view('dev.errors-preview', ['statuses' => self::STATUSES]);
    }

    public function show(int $status): Response
    {
        abort_unless(in_array($status, self::STATUSES, true), 404);

        return response()->view("errors.{$status}", [], $status);
    }
}
