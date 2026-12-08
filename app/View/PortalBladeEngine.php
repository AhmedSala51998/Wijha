<?php

namespace App\View;

use Illuminate\View\Engines\CompilerEngine;
use Throwable;

final class PortalBladeEngine extends CompilerEngine
{
    protected function evaluatePath($path, $data): string
    {
        // Inline labels and table fragments can begin with meaningful whitespace.
        $level = ob_get_level();
        ob_start();
        try {
            $this->files->getRequire($path, $data);

            return ob_get_clean();
        } catch (Throwable $exception) {
            $this->handleViewException($exception, $level);
        }
    }
}
