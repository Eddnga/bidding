<?php

namespace App\Console\Commands;

use App\Services\Workflow;
use Illuminate\Console\Command;

class TickWorkflows extends Command
{
    protected $signature = 'icon:tick';

    protected $description = 'Close expired redemption periods and unlock the next step on every active case';

    public function handle(Workflow $wf): int
    {
        $n = $wf->tickAll();
        $this->info("Checked $n active case(s).");

        return self::SUCCESS;
    }
}
