<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\IdempotencyKey;
use App\Models\Inventory;
use App\Models\Item;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShopController extends Controller
{
    public function index()
    {
        $items = Item::all();

        return response()->json([
            'items' => $items,
        ]);
    }

    public function purchase(Request $request, Item $item)
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $key = $request->header('Idempotency-Key');

        if ($key !== null && (trim($key) === '' || strlen($key) > 100)) {
            return response()->json([
                'message' => 'La clave de idempotencia no es válida.',
            ], 422);
        }

        $requestHash = hash('sha256', json_encode([
            'action' => 'purchase',
            'item_id' => $item->id,
            'quantity' => $validated['quantity'],
        ]));

        return DB::transaction(function () use (
            $request,
            $item,
            $validated,
            $key,
            $requestHash
        ) {
            // Bloquear al usuario para evitar operaciones simultáneas.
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
                        $previous->action !== 'purchase' ||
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

            // Obtener el artículo y su precio desde el servidor.
            $item = Item::whereKey($item->id)
                ->lockForUpdate()
                ->firstOrFail();

            $quantity = $validated['quantity'];
            $totalPrice = $item->price * $quantity;

            // Comprobar si el usuario tiene suficientes monedas.
            if ($user->coins < $totalPrice) {
                return response()->json([
                    'message' => 'No tienes suficientes monedas.',
                    'coins' => $user->coins,
                    'total_price' => $totalPrice,
                ], 409);
            }

            // Descontar las monedas.
            $user->coins -= $totalPrice;
            $user->save();

            // Registrar la compra.
            Purchase::create([
                'user_id' => $user->id,
                'item_id' => $item->id,
                'quantity' => $quantity,
                'unit_price' => $item->price,
                'total_price' => $totalPrice,
            ]);

            // Agregar los artículos al inventario.
            $inventory = Inventory::firstOrNew([
                'user_id' => $user->id,
                'item_id' => $item->id,
            ]);

            $inventory->quantity = ($inventory->quantity ?? 0) + $quantity;
            $inventory->save();

            $response = [
                'message' => 'Compra realizada exitosamente.',
                'item' => $item->name,
                'quantity' => $quantity,
                'unit_price' => $item->price,
                'total_price' => $totalPrice,
                'coins' => $user->fresh()->coins,
                'inventory_quantity' => $inventory->quantity,
            ];

            // Registrar la solicitud procesada.
            if ($key !== null) {
                IdempotencyKey::create([
                    'user_id' => $user->id,
                    'key' => $key,
                    'action' => 'purchase',
                    'request_hash' => $requestHash,
                    'response' => $response,
                    'status_code' => 201,
                ]);
            }

            return response()->json($response, 201);
        });
    }

    public function inventory(Request $request)
    {
        $inventory = Inventory::where('user_id', $request->user()->id)
            ->with('item')
            ->get();

        return response()->json([
            'inventory' => $inventory,
        ]);
    }
}
