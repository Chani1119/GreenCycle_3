<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreTreeRequest; // s importa el modelo del arbol
use App\Http\Requests\Api\V1\UpdateTreeRequest; // importa la clase request para manejar los mensajes de HTTP
use App\Http\Resources\TreeResource; // importa las repuestas del resource
use App\Models\Tree;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TreeController extends Controller
{
    // Constructor con autorización (Registra automáticamente la autorización
    //  para los métodos del controlador)
    /*public function __construct()
    {
        // Tree::class :modelo a autorizar
        //'tree': nombre del parametro en las rutas
        $this->authorizeResource(Tree::class, 'tree');
    }*/

    // GET /api/trees - para listar los árboles del usuario
    public function index(Request $request)
    {
        // se obtiene el usuario autenticado desde el token,
        $trees = $request->user()
            ->trees() // accede a la relación trees() del usuario
            ->with('seedType') // carga la relación seedType para evitar N+1 queries
            ->get(); // hace la consulta

        // devuelve la respuesta  con los arboles del usuario
        return response()->json([
            'data' => TreeResource::collection($trees),
            'message' => 'Árboles obtenidos exitosamente',
        ]);
    }

    // GET /api/trees/{tree} - para ver los detalles de un árbol propio
    // aqui el show recibe el parámetro {tree} de la ruta y lo convierte automáticamente en un objeto Tree
    public function show(Request $request, Tree $tree)
    {
        // esto carga la relación seedType después de obtener el árbol
        $this->authorize('view', $tree);
        $tree->load('seedType');

        return response()->json([
            'data' => new TreeResource($tree),
            'message' => 'Detalle del árbol obtenido exitosamente',
        ]);
    }

    // POST /api/trees - para lantar un nuevo árbol

    public function store(StoreTreeRequest $request)
    {
        // validamos los datos del cleinte
        $validated = $request->validated();

        // El servidor establece los valores internos por defecto (level=0, health=100, progress=0, status=ACTIVE)
        // se crea un nuevo árbol
        $tree = new Tree;
        // recibe los datos del usuario
        $tree->user_id = $request->user()->id;
        // recibe los datos del tipo de la semilla
        $tree->seed_type_id = $validated['seed_type_id'];
        // recibe el nombre del árbol
        $tree->name = $validated['name'];
        // guarda el árbol en la base de datos
        $tree->save();

        // carga la relación
        // Actualiza el modelo con los valores guardados en la base de datos y carga la relación.
        $tree->refresh()->load('seedType');

        // retorna un mensaje de que se creó el árbol
        return response()->json([
            'data' => new TreeResource($tree),
            'message' => 'Árbol plantado exitosamente',
        ], 201);
    }

    public function update(UpdateTreeRequest $request, Tree $tree)
    {
        $this->authorize('update', $tree);

        $validated = $request->validated();

        $tree->update($validated);

        $tree->load('seedType');

        return response()->json([
            'data' => new TreeResource($tree),
            'message' => 'Árbol actualizado exitosamente',
        ]);
    }

    public function care(Tree $tree)
    {
        $this->authorize('care', $tree);

        if ($tree->status !== 'ACTIVE') {
            return response()->json([
                'error' => 'Este árbol no puede recibir más cuidados.',
            ], 409);
        }

        if ($tree->next_care_at && now()->lt($tree->next_care_at)) {
            return response()->json([
                'error' => 'El árbol se encuentra en período de enfriamiento.',
                'next_care_at' => $tree->next_care_at?->toISOString(),
            ], 409);

        }
        // aumentar progreso del árbol
        $tree->progress += 1;
        // aumentar salud del árbol sin sobrepasar el límite de 100
        $tree->health = min(100, $tree->health + 20);
        // obtener cuidados necesarios para subir de nivel
        $tree->load('seedType');
        $careNeeded = $tree->seedType->cares_per_level ?? 5;
        // lógica de subir de nivel
        if ($tree->progress >= $careNeeded) {
            $tree->level += 1;
            $tree->progress = 0;
            if ($tree->level >= 10) {
                $tree->status = 'MATURE';
            }
        }
        // agregar cooldown
        $tree->next_care_at = now()->addMinutes(60);
        // actualizar ultimo cuidado
        $tree->last_cared_at = now();

        $tree->save();

        return response()->json([
            'message' => 'Cuidado aplicado con éxito',
            'tree' => new TreeResource($tree),
        ], 200);
    }

    public function harvest(Request $request, Tree $tree)
    {
        $this->authorize('harvest', $tree);

        return DB::transaction(function () use ($request, $tree) {

            // Bloquear el árbol mientras se procesa la cosecha.
            $tree = Tree::whereKey($tree->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Solo se pueden cosechar árboles maduros.
            if ($tree->status !== 'MATURE') {
                return response()->json([
                    'error' => 'Este árbol no está listo para cosechar.',
                ], 409);
            }

            $tree->load('seedType');

            // Obtener la recompensa definida para el tipo de semilla.
            $reward = $tree->seedType->harvest_reward;

            // Entregar las monedas al usuario.
            $request->user()->increment('coins', $reward);

            // Marcar el árbol como cosechado.
            $tree->status = 'HARVESTED';
            $tree->harvested_at = now();
            $tree->save();

            return response()->json([
                'message' => 'Árbol cosechado exitosamente.',
                'reward' => $reward,
                'coins' => $request->user()->fresh()->coins,
                'tree' => new TreeResource($tree),
            ]);
        });
    }
}
