<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ActiveEffect;
use App\Models\IdempotencyKey;
use App\Models\Inventory;
use App\Models\Item;
use App\Models\Tree;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ItemController extends Controller
{
    public function use(Request $request, Tree $tree, Item $item)
    {
        $this->authorize('view', $tree);

        $key = $request->header('Idempotency-Key');

        if ($key !== null && (trim($key) === '' || strlen($key) > 100)) {
            return response()->json([
                'message' => 'La clave de idempotencia no es válida.',
            ], 422);
        }

        $requestHash = hash('sha256', json_encode([
            'action' => 'use_item',
            'tree_id' => $tree->id,
            'item_id' => $item->id,
            'data' => $request->all(),
        ]));

        return DB::transaction(function () use (
            $request,
            $tree,
            $item,
            $key,
            $requestHash
        ) {
            // Bloquear al usuario para coordinar sus solicitudes.
            $user = User::whereKey($request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Comprobar si la solicitud ya fue procesada.
            if ($key !== null) {
                $previous = IdempotencyKey::where('user_id', $user->id)
                    ->where('key', $key)
                    ->first();

                if ($previous) {
                    if (
                        $previous->action !== 'use_item' ||
                        $previous->request_hash !== $requestHash
                    ) {
                        return response()->json([
                            'message' => 'Esta clave ya fue utilizada para otra solicitud.',
                        ], 409);
                    }

                    return response()->json(
                        $previous->response,
                        $previous->status_code
                    );
                }
            }

            // Bloquear el árbol mientras se aplica el efecto.
            $tree = Tree::whereKey($tree->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Bloquear el inventario del usuario.
            $inventory = Inventory::where('user_id', $user->id)
                ->where('item_id', $item->id)
                ->lockForUpdate()
                ->first();

            if (! $inventory || $inventory->quantity < 1) {
                return response()->json([
                    'message' => 'No tienes este artículo en tu inventario.',
                ], 409);
            }

            if ($tree->status !== 'ACTIVE') {
                return response()->json([
                    'message' => 'Solo puedes utilizar artículos en árboles activos.',
                ], 409);
            }

            // Aplicar el efecto del artículo.
            switch ($item->effect_type) {
                case 'fertilizer':

                    $tree->load('seedType');

                    $careNeeded = $tree->seedType->cares_per_level ?? 5;

                    $tree->progress += 1;

                    if ($tree->progress >= $careNeeded) {
                        $tree->level += 1;
                        $tree->progress = 0;

                        if ($tree->level >= 10) {
                            $tree->status = 'MATURE';
                        }
                    }

                    $tree->save();

                    break;

                case 'water':

                    $tree->health = min(100, $tree->health + 20);
                    $tree->save();

                    break;

                case 'protection':

                    ActiveEffect::where('tree_id', $tree->id)
                        ->where('status', true)
                        ->update(['status' => false]);

                    ActiveEffect::create([
                        'tree_id' => $tree->id,
                        'item_id' => $item->id,
                        'starts_at' => now(),
                        'expires_at' => now()->addMinutes(
                            $item->duration_minutes ?? 1440
                        ),
                        'status' => true,
                    ]);

                    break;

                default:

                    return response()->json([
                        'message' => 'Este artículo no tiene un efecto válido.',
                    ], 422);
            }

            // Descontar una unidad del inventario.
            $inventory->quantity -= 1;
            $inventory->save();

            $response = [
                'message' => 'Artículo utilizado exitosamente.',
                'item' => $item->name,
                'effect_type' => $item->effect_type,
                'remaining_quantity' => $inventory->quantity,
                'tree' => [
                    'id' => $tree->id,
                    'level' => $tree->level,
                    'health' => $tree->health,
                    'progress' => $tree->progress,
                    'status' => $tree->status,
                ],
            ];

            // Registrar la solicitud procesada.
            if ($key !== null) {
                IdempotencyKey::create([
                    'user_id' => $user->id,
                    'key' => $key,
                    'action' => 'use_item',
                    'request_hash' => $requestHash,
                    'response' => $response,
                    'status_code' => 200,
                ]);
            }

            return response()->json($response);
        });
    }
}
