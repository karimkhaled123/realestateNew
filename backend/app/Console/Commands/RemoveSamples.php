<?php

namespace App\Console\Commands;

use App\Models\Shop;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('site:remove-samples')]
#[Description('Delete the invented sample shops')]
class RemoveSamples extends Command
{
    public function handle(): int
    {
        $this->info(Shop::query()->where('is_sample', true)->delete().' sample shops deleted.');

        return self::SUCCESS;
    }
}
