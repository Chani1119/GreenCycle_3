<?php

namespace App\Console\Commands;

use App\Models\Tree;
use Illuminate\Console\Command;

class DecayTrees extends Command
{
    protected $signature = 'trees:decay';

    protected $description = 'Reduce la salud de los árboles con el paso del tiempo';

    public function handle(): int
    {
        $trees = Tree::where('status', 'ACTIVE')->get();

        foreach ($trees as $tree) {
            $now = now();

            if ($tree->last_decay_at && $tree->last_decay_at->gt($now->copy()->subMinute())) {
                continue;
            }

            // Comprobar si el árbol tiene protección activa.
            $protected = $tree->activeEffects()
                ->where('status', true)
                ->where(function ($query) use ($now) {
                    $query->whereNull('expires_at')
                        ->orWhere('expires_at', '>', $now);
                })
                ->whereHas('item', function ($query) {
                    $query->where('effect_type', 'protection');
                })
                ->exists();

            if ($protected) {
                $tree->last_decay_at = $now;
                $tree->save();

                continue;
            }

            // Aplicar deterioro.
            $tree->health = max(0, $tree->health - 20);
            $tree->last_decay_at = $now;

            if ($tree->health == 0) {
                $tree->status = 'DEAD';
            }

            $tree->save();
        }

        $this->info('Deterioro de árboles procesado correctamente.');

        return self::SUCCESS;
    }
}
