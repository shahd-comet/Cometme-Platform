<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\InternetSystem;
use App\Models\InternetSystemCommunity;
use App\Models\InternetSystemReturn;
use App\Models\InternetSystemReturnItem;
use App\Models\Community;
use App\Models\ReturnedSystemReason;
use App\Models\Repository;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Auth;

class InternetReturnController extends Controller
{


  /**
   * Map numeric component_type codes to model short names.
   */
  protected $componentTypeMap = [
    0 => 'Router',
    1 => 'Switche',
    2 => 'InternetPtp',
    3 => 'InternetUisp',
    4 => 'InternetAp',
    5 => 'InternetConnector',
    6 => 'NetworkCabinet',
    7 => 'InternetElectrician',
    8 => 'InternetSystemCable',
  ];

  /**
   * If component_id refers to a pivot table row, map type -> pivot table info
   * table: pivot table name
   * fk: foreign key column in pivot that points to the actual component model id
   * model: fully-qualified model class name
   */
  protected $componentPivotMap = [
    'Router' => [
      'table' => 'router_internet_systems',
      'fk' => 'router_id',
      'model' => \App\Models\Router::class,
    ],
    'Switche' => [
      'table' => 'switch_internet_systems',
      'fk' => 'switch_id',
      'model' => \App\Models\Switche::class,
    ],
    'InternetPtp' => [
      'table' => 'ptp_internet_systems',
      'fk' => 'internet_ptp_id',
      'model' => \App\Models\InternetPtp::class,
    ],
    'InternetUisp' => [
      'table' => 'uisp_internet_systems',
      'fk' => 'internet_uisp_id',
      'model' => \App\Models\InternetUisp::class,
    ],
    'InternetAp' => [
      'table' => 'ap_internet_systems',
      'fk' => 'internet_ap_id',
      'model' => \App\Models\InternetAp::class,
    ],
    'InternetConnector' => [
      'table' => 'connector_internet_systems',
      'fk' => 'internet_connector_id',
      'model' => \App\Models\InternetConnector::class,
    ],
    'InternetElectrician' => [
      'table' => 'electrician_internet_systems',
      'fk' => 'internet_electrician_id',
      'model' => \App\Models\InternetElectrician::class,
    ],
    'NetworkCabinet' => [
      'table' => 'network_cabinet_internet_systems',
      'fk' => 'network_cabinet_id',
      'model' => \App\Models\NetworkCabinet::class,
    ],
  ];

  /**
   * Resolve a human-friendly name for a return item component.
   */
  protected function resolveComponentNameFromItem($it)
  {
    // try morph relation first
    try {
      $comp = $it->component;
      if ($comp) {
        return $comp->name ??
          ($comp->model ?? ($comp->english_name ?? '#' . $it->component_id));
      }
    } catch (\Throwable $e) {
      // continue to fallback
    }

    // inspect stored component_type
    $ctype = $it->component_type;
    $ctype = $it->component_type;

// Internet cables special case
if (
    $ctype === 'internet_system_cables' ||
    $ctype === 'InternetSystemCable' ||
    $ctype === \App\Models\InternetSystemCable::class ||
    (is_numeric($ctype) && (int) $ctype === 8)
) {
    $cable = \App\Models\InternetSystemCable::find($it->component_id);

    if ($cable) {
        return $cable->name
            ?? $cable->model
            ?? $cable->english_name
            ?? $cable->cable_type
            ?? $cable->type
            ?? 'Internet Cables';
    }

    return 'Internet Cables';
}
    // if numeric map to short name
    if (is_numeric($ctype)) {
      $ctype = $this->componentTypeMap[(int) $ctype] ?? null;
    }

    // If stored value looks like a table name (contains underscore or ends with 's'),
    // try to map it back to a model class by checking known component models.
    if (
      is_string($ctype) &&
      (str_contains($ctype, '_') || str_ends_with($ctype, 's'))
    ) {
      // try each mapped model in componentTypeMap
      foreach ($this->componentTypeMap as $map) {
        $fq = 'App\\Models\\' . $map;
        if (class_exists($fq)) {
          try {
            $inst = new $fq();
            if (
              method_exists($inst, 'getTable') &&
              $inst->getTable() === $ctype
            ) {
              $ctype = $map; // use short model name for downstream lookup
              break;
            }
          } catch (\Throwable $e) {
            // ignore
          }
        }
      }
    }

    if ($ctype) {
      $candidates = [$ctype, 'App\\Models\\' . $ctype];
      foreach ($candidates as $cls) {
        if (class_exists($cls)) {
          try {
            $model = $cls::find($it->component_id);
            if ($model) {
              return $model->name 
                    ?? $model->model
                    ?? $model->english_name
                    ?? $model->cable_type
                    ?? $model->type
                    ?? class_basename($model);
            }
          } catch (\Throwable $e) {
            // ignore
          }
        }
      }

      // If not found, maybe the stored component_id is a pivot row id. Try pivot map.
      $typeKey = $ctype;
      if (is_numeric($typeKey)) {
        $typeKey = $this->componentTypeMap[(int) $typeKey] ?? $typeKey;
      }
      if (isset($this->componentPivotMap[$typeKey])) {
        $p = $this->componentPivotMap[$typeKey];
        try {
          $pivot = DB::table($p['table'])
            ->where('id', $it->component_id)
            ->first();
          if ($pivot && isset($pivot->{$p['fk']})) {
            $realId = $pivot->{$p['fk']};
            $mcls = $p['model'];
            if (class_exists($mcls)) {
              $model = $mcls::find($realId);
              if ($model) {
                return $model->name ??
                  ($model->model ?? ($model->english_name ?? '#' . $realId));
              }
            }
          }
        } catch (\Throwable $e) {
          // ignore
        }
      }
    }

    if (!empty($it->notes)) {
      return $it->notes;
    }
    return '#' . $it->component_id;
  }

  /**
   * Resolve the DB table name for a submitted component type value.
   * Accepts numeric codes, model short names, FQCNs or already table names.
   */
  protected function componentTableName($ctype)
  {
    if (empty($ctype)) {
      return null;
    }

    // if already looks like a table name (contains underscore or ends with 's'), return as-is
    if (
      is_string($ctype) &&
      (str_contains($ctype, '_') || str_ends_with($ctype, 's'))
    ) {
      return $ctype;
    }

    // numeric codes -> model short name
    if (is_numeric($ctype)) {
      $ctype = $this->componentTypeMap[(int) $ctype] ?? $ctype;
    }

    // if FQCN provided, try that
    if (is_string($ctype) && str_contains($ctype, '\\')) {
      $cls = $ctype;
      if (class_exists($cls)) {
        try {
          return (new $cls())->getTable();
        } catch (\Throwable $e) {
        }
      }
    }

    // try App\Models\{Name}
    $fq = 'App\\Models\\' . $ctype;
    if (class_exists($fq)) {
      try {
        return (new $fq())->getTable();
      } catch (\Throwable $e) {
      }
    }

    // try class basename as model
    if (class_exists($ctype)) {
      try {
        return (new $ctype())->getTable();
      } catch (\Throwable $e) {
      }
    }

    // fall back: convert CamelCase name to snake plural
    if (is_string($ctype)) {
      $snake = strtolower(preg_replace('/([a-z0-9])([A-Z])/', '$1_$2', $ctype));
      return $snake . 's';
    }

    return null;
  }
  public function create()
  {
    $systems = InternetSystem::all();
    $reasons = ReturnedSystemReason::where('is_archived', 0)
      ->orderBy('english_name')
      ->get();
    $communities = Community::where('is_archived', 0)
      ->where('internet_service', 'YES')
      ->orderBy('english_name')
      ->get();
    $users = User::where('is_archived', 0)->get();
    $repositories = Repository::all();
    

    // preload internet systems for each community from internet_system_communities
    $links = InternetSystemCommunity::with('InternetSystem')
      ->whereIn('community_id', $communities->pluck('id')->all())
      ->get();

    $systemsByCommunity = [];
    foreach ($links as $link) {
      if (!$link->InternetSystem) {
        continue;
      }
      $cid = $link->community_id;
      $systemsByCommunity[$cid][] = [
        'id' => $link->InternetSystem->id,
        'label' =>
          $link->InternetSystem->system_name ??
          ($link->InternetSystem->name ??
            'System ' . $link->InternetSystem->id),
      ];
    }

    return view(
      'system.internet.returns.create',
      compact(
        'systems',
        'communities',
        'users',
        'reasons',
        'systemsByCommunity',
        'repositories'
      )
    );
  }
  private function validationRules(bool $isStore = true): array
{
    $rules = [
        'community_id' => 'required|exists:communities,id',
        'internet_system_id' => 'required|exists:internet_systems,id',
        'repository_id' => 'nullable|exists:repositories,id',
        'return_date' => 'required|date',
        'notes' => 'nullable|string',
        'reason_id' => 'nullable',
        'items' => 'required|array|min:1',
        'items.*.component_id' => 'nullable|integer|min:1',
        'items.*.component_type' => 'nullable|string',
        'items.*.system_component_pivot_id' => 'nullable|integer|min:1',
        'items.*.cabinet_pivot_id' => 'nullable|integer|min:1',
        'items.*.unit_cost' => 'nullable|numeric',
        'items.*.units' => 'nullable|integer|min:1',
        'items.*.quantity' => 'nullable|integer|min:0',
        'items.*.retrieved_by_us' => 'nullable|integer|min:0',
        'items.*.taken_by_residents' => 'nullable|integer|min:0',
        'items.*.damaged' => 'nullable|integer|min:0',
        'items.*.status' => 'nullable|in:0,1,2,3,4',
        'items.*.component_serial' => 'nullable|string',
    ];

    if ($isStore) {
        $rules['user_id'] = 'nullable|exists:users,id';
    }

    return $rules;
}

private function validationMessages(): array
{
    return [
        'community_id.required' => 'Please choose a community for this return.',
        'internet_system_id.required' => 'Please choose the internet system being returned.',
        'return_date.required' => 'Please provide the return date.',
        'items.required' => 'Please add at least one returned component.',
        'items.array' => 'Returned components are invalid.',
        'items.min' => 'Please add at least one returned component.',
        'items.*.component_id.integer' => 'Component id must be a number.',
        'items.*.component_id.min' => 'Component id must be at least 1.',
        'items.*.quantity.integer' => 'Quantity must be a number.',
        'items.*.quantity.min' => 'Quantity must be at least 0.',
        'items.*.cabinet_pivot_id.integer' => 'Selected cabinet instance is invalid.',
        'items.*.system_component_pivot_id.integer' => 'Selected system component instance is invalid.',
        'items.*.status.in' => 'Invalid status selected for an item.',
    ];
}

private function validationAttributes(): array
{
    return [
        'community_id' => 'Community',
        'internet_system_id' => 'Internet System',
        'return_date' => 'Return Date',
        'items' => 'Returned Components',
        'items.*.component_id' => 'Component ID',
        'items.*.component_type' => 'Component Type',
        'items.*.system_component_pivot_id' => 'System Component Instance',
        'items.*.cabinet_pivot_id' => 'Cabinet Instance',
        'items.*.status' => 'Item Status',
        'items.*.quantity' => 'Quantity',
        'items.*.component_serial' => 'Serial / Notes',
    ];
}

private function validateReturnRequest(Request $request, bool $isStore = true)
{
    $validator = Validator::make(
        $request->all(),
        $this->validationRules($isStore),
        $this->validationMessages(),
        $this->validationAttributes()
    );

    $validator->after(function ($v) use ($request) {
        $items = $request->input('items') ?? [];

        if (!is_array($items) || count($items) === 0) {
            $v->errors()->add('items', 'Please add at least one returned component.');
            return;
        }

        foreach ($items as $idx => $it) {
            $cid = isset($it['component_id']) ? (int) $it['component_id'] : null;
            $ctype = isset($it['component_type']) ? trim((string) $it['component_type']) : '';

            if (($cid === null || $cid <= 0) && $ctype === '') {
                $num = $idx + 1;
                $v->errors()->add(
                    "items.{$idx}.component",
                    "Item #{$num}: must include a component ID or component type."
                );
            }
        }
    });

    return $validator;
}

private function getItemsInput(array $validated, Request $request): array
{
    return !empty($validated['items']) && is_array($validated['items'])
        ? $validated['items']
        : ($request->input('items') ?? []);
}

private function duplicateItemKeys(array $items): array
{
    $seen = [];
    $duplicates = [];

    foreach ($items as $it) {
        $cid = isset($it['component_id']) ? (int) $it['component_id'] : null;
        $ct = isset($it['component_type']) ? (string) $it['component_type'] : '';
        $systemPivot = $it['system_component_pivot_id'] ?? '';
        $cabinetPivot = $it['cabinet_pivot_id'] ?? '';

        if (($cid === null || $cid <= 0) && $ct === '') {
            continue;
        }

        $key = $ct . '|' . ($cid ?? '') . '|' . $systemPivot . '|' . $cabinetPivot;

        if (isset($seen[$key])) {
            $duplicates[] = $key;
        }

        $seen[$key] = true;
    }

    return $duplicates;
}

private function buildReturnItemData(array $it, int $returnId): array
{
    $componentType = $it['component_type'] ?? null;
    $tableName = $this->componentTableName($componentType);

    $retrieved = isset($it['retrieved_by_us']) ? (int) $it['retrieved_by_us'] : 0;
    $taken = isset($it['taken_by_residents']) ? (int) $it['taken_by_residents'] : 0;
    $damaged = isset($it['damaged']) ? (int) $it['damaged'] : 0;

    $quantity = isset($it['quantity'])
        ? (int) $it['quantity']
        : ($retrieved + $taken + $damaged);

    return [
        'internet_system_return_id' => $returnId,
        'component_type' => $tableName,
        'component_id' => isset($it['component_id']) ? (int) $it['component_id'] : null,
        'system_component_pivot_id' => isset($it['system_component_pivot_id'])
            ? (int) $it['system_component_pivot_id']
            : null,
        'cabinet_pivot_id' => isset($it['cabinet_pivot_id'])
            ? (int) $it['cabinet_pivot_id']
            : null,
        'quantity' => $quantity,
        'units' => isset($it['units']) ? (int) $it['units'] : max($quantity, 1),
        'unit_cost' => isset($it['unit_cost']) ? (float) $it['unit_cost'] : null,
        'notes' => $it['component_serial'] ?? ($it['notes'] ?? null),
        'number_of_retrieved_by_us' => $retrieved,
        'number_of_taken_by_residents' => $taken,
        'number_of_damaged' => $damaged,
        'status' => $it['status'] ?? 0,
    ];
}

private function saveReturnItems(InternetSystemReturn $ret, array $items): void
{
    foreach ($items as $it) {
        $hasId = isset($it['component_id']) && is_numeric($it['component_id']) && (int) $it['component_id'] > 0;
        $hasType = isset($it['component_type']) && $it['component_type'] !== '' && $it['component_type'] !== null;

        if (!$hasId && !$hasType) {
            continue;
        }

        InternetSystemReturnItem::create(
            $this->buildReturnItemData($it, $ret->id)
        );
    }
}
public function store(Request $request)
{
    $loggedInUserId = Auth::guard('user')->id();

    if (!$loggedInUserId) {
        return redirect()
            ->back()
            ->withErrors([
                'user_id' => 'No logged-in user was found.',
            ])
            ->withInput();
    }

    $request->merge([
        'user_id' => $loggedInUserId,
    ]);

    $validator = $this->validateReturnRequest($request, true);

    if ($validator->fails()) {
        return redirect()
            ->back()
            ->withErrors($validator)
            ->withInput();
    }

    $validated = $validator->validated();
    $itemsInput = $this->getItemsInput($validated, $request);

    $duplicates = $this->duplicateItemKeys($itemsInput);

    if (!empty($duplicates)) {
        return redirect()
            ->back()
            ->withErrors([
                'items' => 'Duplicate components selected — remove duplicates before submitting.',
            ])
            ->withInput();
    }

    DB::beginTransaction();

    try {
        $link = InternetSystemCommunity::where(
            'community_id',
            $validated['community_id']
        )
            ->where(
                'internet_system_id',
                $validated['internet_system_id']
            )
            ->first();

        $ret = InternetSystemReturn::create([
            'internet_system_community_id' => $link?->id,
            'internet_system_id'           => $validated['internet_system_id'],
            'repository_id'                => $validated['repository_id'] ?? null,
            'user_id'                      => $loggedInUserId,
            'return_date'                  => $validated['return_date'],
            'notes'                        => $validated['notes'] ?? '',
            'reason_id'                    => $validated['reason_id'] ?? null,
        ]);

        $this->saveReturnItems($ret, $itemsInput);

        DB::commit();

        return redirect('/internet-system')->with(
            'message',
            'Internet system return created successfully.'
        );
    } catch (\Throwable $e) {
        DB::rollBack();

        Log::error('InternetReturnController@store failed', [
            'error' => $e->getMessage(),
            'user_id' => $loggedInUserId,
            'payload' => $request->except([
                '_token',
            ]),
        ]);

        return redirect()
            ->back()
            ->withErrors([
                'error' => 'Failed to save return: ' . $e->getMessage(),
            ])
            ->withInput();
    }
}


  /**
   * API: return components for given type and optional system
   */
  public function components(Request $request)
  {
    $type = $request->query('type');
    $systemId = $request->query('internet_system_id');

    if (!$type) {
      return response()->json([]);
    }

    $base = class_basename($type);

    try {
      // Cabinet special case
      if ($base === 'NetworkCabinet') {
        $cabinetPivotId = $request->query('cabinet_pivot_id');

        if ($cabinetPivotId) {
          $pivot = \App\Models\NetworkCabinetInternetSystem::find(
            $cabinetPivotId
          );

          if (!$pivot) {
            return response()->json([]);
          }

          $cabinet = $pivot->networkCabinet ?? null;
          $cabinetName = $cabinet
            ? $cabinet->name ??
              ($cabinet->model ??
                ($cabinet->english_name ?? 'Cabinet #' . $cabinet->id))
            : null;

          $items = $pivot
            ->components()
            ->get()
            ->map(function ($comp) use ($cabinetName, $pivot) {
              $under = null;
              try {
                $under = $comp->component;
              } catch (\Throwable $e) {}

              $label = $under
                ? ($under->model ?? $under->name ?? $under->english_name ?? null)
                : null;

              if (! $label) {
                $label = $comp->model ?? $comp->name ?? ('#' . $comp->id);
              }

              if ($cabinetName) {
                $label = $cabinetName . ' - ' . $label;
              }

              // first try cabinet component row
              $unit = $comp->unit
                ?? $comp->units
                ?? $comp->quantity
                ?? null;

              $cost = $comp->cost
                ?? $comp->unit_cost
                ?? $comp->price
                ?? null;

              // then try underlying component row
              if ($under) {
                $unit = $unit
                  ?? $under->unit
                  ?? $under->units
                  ?? $under->quantity
                  ?? 1;

                $cost = $cost
                  ?? $under->cost
                  ?? $under->unit_cost
                  ?? $under->price
                  ?? 0;
              }

              $unit = $unit ?? 1;
              $cost = $cost ?? 0;

              return [
                'id' => $comp->id,
                'label' => $label,
                'type' => 'NetworkCabinetComponent',
                'component_type' => $comp->component_type ?? null,
                'component_id' => $comp->component_id ?? null,
                'unit' => $unit,
                'cost' => $cost,
                'total' => ((float) $unit) * ((float) $cost),
                'pivot_id' => $pivot->id,
              ];
            })
            ->values()
            ->all();

          return response()->json($items);
        }

        // Return all cabinet components (flattened) for the system so the
        // UI can show components alongside other types without requiring
        // the user to first pick a cabinet.
        $pivots = \App\Models\NetworkCabinetInternetSystem::where('internet_system_id', $systemId)->get();
        $all = collect([]);
        foreach ($pivots as $pv) {
          try {
            $cabinet = $pv->networkCabinet ?? null;
            $cabinetName = $cabinet
              ? $cabinet->name ?? ($cabinet->model ?? ($cabinet->english_name ?? 'Cabinet #' . $cabinet->id))
              : null;

            $comps = $pv->components()->get()->map(function ($comp) use ($cabinetName, $pv) {
              $under = null;
              try {
                $under = $comp->component;
              } catch (\Throwable $e) {}

              $label = $under
                ? ($under->model ?? $under->name ?? $under->english_name ?? null)
                : null;

              if (! $label) {
                $label = $comp->model ?? $comp->name ?? ('#' . $comp->id);
              }

              if ($cabinetName) {
                $label = $cabinetName . ' - ' . $label;
              }

              // first try cabinet component row
              $unit = $comp->unit ?? $comp->units ?? $comp->quantity ?? null;
              $cost = $comp->cost ?? $comp->unit_cost ?? $comp->price ?? null;

              // then try underlying component row
              if ($under) {
                $unit = $unit ?? $under->unit ?? $under->units ?? $under->quantity ?? 1;
                $cost = $cost ?? $under->cost ?? $under->unit_cost ?? $under->price ?? 0;
              }

              $unit = $unit ?? 1;
              $cost = $cost ?? 0;

              return [
                'id' => $comp->id,
                'label' => $label,
                'type' => 'NetworkCabinetComponent',
                'component_type' => $comp->component_type ?? null,
                'component_id' => $comp->component_id ?? null,
                'unit' => $unit,
                'cost' => $cost,
                'total' => ((float) $unit) * ((float) $cost),
                'pivot_id' => $pv->id,
              ];
            })->values();

            if ($comps && $comps->count()) {
              $all = $all->merge($comps);
            }
          } catch (\Throwable $e) {
            // ignore per-pivot failures
          }
        }

        $items = $all->values()->all();
        return response()->json($items);
      }

      // Cables special case: hasMany, not pivot
      if ($base === 'InternetSystemCable') {
        $items = \App\Models\InternetSystemCable::where(
          'internet_system_id',
          $systemId
        )
          ->get()
          ->map(function ($m) {
            $unit = $m->unit ?? ($m->units ?? ($m->quantity ?? 1));
            $cost = $m->cost ?? ($m->unit_cost ?? ($m->price ?? 0));

            return [
              'id' => $m->id,
              'label' =>
                $m->name ??
                ($m->model ?? ($m->english_name ?? 'Internet Cables' )),
              'type' => 'InternetSystemCable',
              'unit' => $unit,
              'cost' => $cost,
              'total' => ((float) $unit) * ((float) $cost),
            ];
          })
          ->values();

        return response()->json($items);
      }

      // Normal pivot-based components
      $pivotMap = [
        'Router' => [
          'table' => 'router_internet_systems',
          'fk' => 'router_id',
          'cost' => 'router_costs',
          'model' => \App\Models\Router::class,
        ],
        'Switche' => [
          'table' => 'switch_internet_systems',
          'fk' => 'switch_id',
          'cost' => 'switch_costs',
          'model' => \App\Models\Switche::class,
        ],
        'InternetPtp' => [
          'table' => 'ptp_internet_systems',
          'fk' => 'internet_ptp_id',
          'cost' => 'ptp_costs',
          'model' => \App\Models\InternetPtp::class,
        ],
        'InternetUisp' => [
          'table' => 'uisp_internet_systems',
          'fk' => 'internet_uisp_id',
          'cost' => 'uisp_costs',
          'model' => \App\Models\InternetUisp::class,
        ],
        'InternetAp' => [
          'table' => 'ap_internet_systems',
          'fk' => 'internet_ap_id',
          'cost' => 'ap_costs',
          'model' => \App\Models\InternetAp::class,
        ],
        'InternetApLite' => [
          'table' => 'ap_lite_internet_systems',
          'fk' => 'internet_ap_id',
          'cost' => 'ap_lite_costs',
          'model' => \App\Models\InternetAp::class,
        ],
        'InternetController' => [
          'table' => 'controller_internet_systems',
          'fk' => 'internet_controller_id',
          'cost' => 'controller_costs',
          'model' => \App\Models\InternetController::class,
        ],
        'InternetConnector' => [
          'table' => 'connector_internet_systems',
          'fk' => 'internet_connector_id',
          'cost' => 'connector_costs',
          'model' => \App\Models\InternetConnector::class,
        ],
        'InternetElectrician' => [
          'table' => 'electrician_internet_systems',
          'fk' => 'internet_electrician_id',
          'cost' => 'electrician_costs',
          'model' => \App\Models\InternetElectrician::class,
        ],
      ];

      if (!isset($pivotMap[$base])) {
        return response()->json([]);
      }

      $info = $pivotMap[$base];
      $model = new $info['model']();
      $modelTable = $model->getTable();

      $selects = [
        'p.id as pivot_id',
        'p.' . $info['fk'] . ' as component_id',
        'p.' . $info['cost'] . ' as pivot_cost',
        'm.*',
      ];

      $rows = DB::table($info['table'] . ' as p')
        ->join($modelTable . ' as m', 'p.' . $info['fk'], '=', 'm.id')
        ->where('p.internet_system_id', $systemId)
        ->select($selects)
        ->get();

      $pivotUnitColumns = collect(Schema::getColumnListing($info['table']))
        ->filter(function ($col) {
          $c = strtolower($col);

          return (str_contains($c, 'unit') ||
            str_contains($c, 'qty') ||
            str_contains($c, 'quantity')) &&
            !str_contains($c, 'cost') &&
            !str_contains($c, 'price');
        })
        ->values()
        ->all();

      $modelUnitColumns = collect(Schema::getColumnListing($modelTable))
        ->filter(function ($col) {
          $c = strtolower($col);

          return (str_contains($c, 'unit') ||
            str_contains($c, 'qty') ||
            str_contains($c, 'quantity')) &&
            !str_contains($c, 'cost') &&
            !str_contains($c, 'price');
        })
        ->values()
        ->all();
      $items = $rows
        ->map(function ($row) use (
          $base,
          $info,
          $modelTable,
          $pivotUnitColumns,
          $modelUnitColumns
        ) {
          $unit = 1;

          $pivotRow = DB::table($info['table'])
            ->where('id', $row->pivot_id)
            ->first();

          foreach ($pivotUnitColumns as $col) {
            if (
              $pivotRow &&
              property_exists($pivotRow, $col) &&
              $pivotRow->{$col} !== null &&
              $pivotRow->{$col} !== ''
            ) {
              $unit = $pivotRow->{$col};
              break;
            }
          }

          if ($unit == 1) {
            foreach ($modelUnitColumns as $col) {
              if (
                property_exists($row, $col) &&
                $row->{$col} !== null &&
                $row->{$col} !== ''
              ) {
                $unit = $row->{$col};
                break;
              }
            }
          }

          $cost =
            $row->pivot_cost ??
            ($row->cost ?? ($row->unit_cost ?? ($row->price ?? 0)));

          return [
            'id' => $row->component_id,
            'label' =>
              $row->name ??
              ($row->model ?? ($row->english_name ?? '#' . $row->component_id)),
            'type' => $base,
            'unit' => $unit,
            'cost' => $cost,
            'total' => ((float) $unit) * ((float) $cost),
            'pivot_id' => $row->pivot_id,
          ];
        })
        ->values();

      return response()->json($items);
    } catch (\Throwable $e) {
      Log::error('components.error', [
        'type' => $type,
        'internet_system_id' => $systemId,
        'error' => $e->getMessage(),
      ]);

      return response()->json([]);
    }
  }

  /**
   * List all returned internet systems
   */
  public function index(Request $request)
  {
    $returns = InternetSystemReturn::with([
      'internetSystem',
      'internetSystemCommunity',
      'user',
      'items',
    ])
    
      ->orderBy('created_at', 'asc')
      ->paginate(25);

    return view('system.internet.returns.index', compact('returns'));
  }

  /**
   * Show a single returned internet system record
   */
  public function show($id)
  {
    $ret = InternetSystemReturn::with([
      'internetSystem',
      'internetSystemCommunity',
      'user',
      'items',
      'repository',
      'reason',
    ])->findOrFail($id);
    return view('system.internet.returns.show', compact('ret'));
  }

  /**
   * Edit form for an existing returned internet system
   */
  public function edit($id)
  {
    $ret = InternetSystemReturn::with([
      'internetSystem',
      'internetSystemCommunity',
      'user',
      'items',
    ])->findOrFail($id);

    $systems = InternetSystem::all();
    $communities = Community::where('is_archived', 0)
      ->where('internet_service', 'YES')
      ->orderBy('english_name')
      ->get();
    $users = User::where('is_archived', 0)->get();
    $reasons = ReturnedSystemReason::where('is_archived', 0)
      ->orderBy('english_name')
      ->get();
    $repositories = Repository::all();

    // preload internet systems for each community from internet_system_communities
    $links = InternetSystemCommunity::with('InternetSystem')
      ->whereIn('community_id', $communities->pluck('id')->all())
      ->get();

    $systemsByCommunity = [];
    foreach ($links as $link) {
      if (!$link->InternetSystem) {
        continue;
      }
      $cid = $link->community_id;
      $systemsByCommunity[$cid][] = [
        'id' => $link->InternetSystem->id,
        'label' =>
          $link->InternetSystem->system_name ??
          ($link->InternetSystem->name ??
            'System ' . $link->InternetSystem->id),
      ];
    }
    $returnedItemIds = collect($ret->items)->pluck('internet_system_return_id')->toArray();
    return view(
      'system.internet.returns.edit',
      compact(
        'systems',
        'communities',
        'users',
        'reasons',
        'systemsByCommunity',
        'ret',
        'repositories',
        'returnedItemIds'
      )
    );
  }

  /**
   * Update an existing returned internet system
   */
public function update(Request $request, $id)
{
    if (auth()->check() && !$request->input('user_id')) {
        $request->merge(['user_id' => auth()->id()]);
    }

    $validator = $this->validateReturnRequest($request, false);

    if ($validator->fails()) {
        return redirect()
            ->back()
            ->withErrors($validator)
            ->withInput();
    }

    $validated = $validator->validated();
    $itemsInput = $this->getItemsInput($validated, $request);

    $duplicates = $this->duplicateItemKeys($itemsInput);

    if (!empty($duplicates)) {
        return redirect()
            ->back()
            ->withErrors([
                'items' => 'Duplicate components selected — remove duplicates before submitting.',
            ])
            ->withInput();
    }

    DB::beginTransaction();

    try {
        $ret = InternetSystemReturn::findOrFail($id);

        $link = InternetSystemCommunity::where('community_id', $validated['community_id'])
            ->where('internet_system_id', $validated['internet_system_id'])
            ->first();

        $ret->update([
            'internet_system_community_id' => $link ? $link->id : null,
            'internet_system_id' => $validated['internet_system_id'],
            'repository_id' => $validated['repository_id'] ?? null,
            'return_date' => $validated['return_date'],
            'notes' => $validated['notes'] ?? '',
            'reason_id' => $validated['reason_id'] ?? null,
        ]);

        // Employee Activities: log the returned items change as one line.
        $itemsTracker = \App\Services\RelatedChangeTracker::start($ret, 'Returned items', function () use ($ret) {
            return InternetSystemReturnItem::where('internet_system_return_id', $ret->id)->get()
                ->map(function ($item) {
                    $type = \Illuminate\Support\Str::headline(\Illuminate\Support\Str::singular((string) $item->component_type));
                    return trim($type . ' #' . $item->component_id) . ' × ' . (int) $item->quantity;
                })->all();
        }, [InternetSystemReturnItem::class]);

        InternetSystemReturnItem::where('internet_system_return_id', $ret->id)->delete();

        $this->saveReturnItems($ret, $itemsInput);
        $itemsTracker->finish();

        DB::commit();

        return redirect('/internet-system')->with(
            'message',
            'Internet system return updated successfully.'
        );
    } catch (\Throwable $e) {
        DB::rollBack();

        Log::error('InternetReturnController@update failed', [
            'id' => $id,
            'error' => $e->getMessage(),
            'payload' => $request->all(),
        ]);

        return redirect()
            ->back()
            ->withErrors(['error' => 'Failed to update return: ' . $e->getMessage()])
            ->withInput();
    }
}

  /**
   * API: return JSON list of returns for listing in index page
   */
  public function returnsList(Request $request)
  {
    // Accept optional filters from the client
    $communityFilter = $request->query('community_id');
    $energyTypeFilter = $request->query('energy_type_id');
    $yearFilter = $request->query('year_from');

    // Build base query for returns. We'll apply optional filters and then fetch rows.
    $baseQuery = DB::table('internet_system_returns as r')
      ->leftJoin('internet_systems as s', 'r.internet_system_id', '=', 's.id')
      ->leftJoin(
        'internet_system_communities as sc',
        'r.internet_system_community_id',
        '=',
        'sc.id'
      )
      ->leftJoin('communities as c', 'sc.community_id', '=', 'c.id')
      // include system types via the linking table (may be multiple)
      ->leftJoin('internet_system_community_types as ict', function($join){
          $join->on('ict.internet_system_id', '=', 's.id')
               ->where('ict.is_archived', 0);
      })
      ->leftJoin('internet_system_types as ist', 'ict.internet_system_type_id', '=', 'ist.id')
      ->select(
        'r.id',
        's.system_name as system',
        'c.english_name as community',
        'r.return_date as date',
        'r.notes',
        'r.is_archived as is_archived',
        DB::raw("GROUP_CONCAT(DISTINCT ist.name SEPARATOR ', ') as system_types")
      )
      ->where('r.is_archived', 0)
      ->groupBy('r.id')
      ->orderBy('r.return_date', 'desc');

    // apply community filter if provided
    if (!empty($communityFilter)) {
      $baseQuery->where('sc.community_id', $communityFilter);
    }

    // apply energy/system type filter if provided - use exists since types are many-to-many
    if (!empty($energyTypeFilter)) {
      $baseQuery->whereExists(function($q) use ($energyTypeFilter) {
        $q->select(DB::raw(1))
          ->from('internet_system_community_types as ict2')
          ->whereRaw('ict2.internet_system_id = r.internet_system_id')
          ->where('ict2.internet_system_type_id', $energyTypeFilter)
          ->where('ict2.is_archived', 0);
      });
    }

    // apply year filter if provided (match return_date year)
    if (!empty($yearFilter)) {
      $baseQuery->whereRaw('YEAR(r.return_date) = ?', [$yearFilter]);
    }

    $baseRows = $baseQuery->get();

    $result = $baseRows
      ->map(function ($r) {
        $items = InternetSystemReturnItem::where(
          'internet_system_return_id',
          $r->id
        )->get();
        $components = $items
          ->map(function ($it) {
            // determine a readable type label for this item
            $ctype = $it->component_type;
            if (is_numeric($ctype)) {
              $typeLabel =
                $this->componentTypeMap[(int) $ctype] ?? 'Type#' . $ctype;
            } else {
              if (
                is_string($ctype) &&
                (str_contains($ctype, '_') || str_ends_with($ctype, 's'))
              ) {
                // try to map table name back to model short name
                $found = null;
                foreach ($this->componentTypeMap as $map) {
                  $fq = 'App\\Models\\' . $map;
                  if (class_exists($fq)) {
                    try {
                      $inst = new $fq();
                      if (
                        method_exists($inst, 'getTable') &&
                        $inst->getTable() === $ctype
                      ) {
                        $found = $map;
                        break;
                      }
                    } catch (\Throwable $e) {
                    }
                  }
                }
                $typeLabel = $found ?? $ctype;
              } else {
                $typeLabel = is_null($ctype)
                  ? null
                  : (str_contains($ctype, '\\')
                    ? class_basename($ctype)
                    : $ctype);
              }
            }
            // normalize cabinet-related labels to a friendly name
            if (
              is_string($typeLabel) &&
              str_contains(strtolower($typeLabel), 'cabinet')
            ) {
              $typeLabel = 'Network Cabinet';
            }

            return ['type' => $typeLabel];
          })
          ->filter()
          ->values()
          ->all();

        // unique type labels for concise display
        $typeLabels = array_values(
          array_unique(
            array_map(function ($c) {
              return $c['type'];
            }, $components)
          )
        );
        $r->components = implode(', ', $typeLabels);
        $r->components_list = array_map(function ($t) {
          return ['type' => $t];
        }, $typeLabels);
        return $r;
      })
      ->values();

      return response()->json($result);
  }

  /**
   * API: return internet systems for a given community
   */
  public function systems(Request $request)
  {
    $communityId = $request->query('community_id');
    if (!$communityId) {
      return response()->json([]);
    }

    $links = InternetSystemCommunity::with('InternetSystem')
      ->where('community_id', $communityId)
      ->get();

    $systems = $links
      ->map(function ($link) {
        $sys = $link->InternetSystem;
        if (!$sys) {
          return null;
        }
        return [
          'id' => $sys->id,
          'label' => $sys->system_name ?? ($sys->name ?? 'System ' . $sys->id),
        ];
      })
      ->filter()
      ->values()
      ->all();

    return response()->json($systems);
  }

  /**
   * API: return details for a single returned internet system
   */
  public function returnDetails($id)
  {
    $r = InternetSystemReturn::with([
        'internetSystem',
        'internetSystemCommunity.community',
        'items',
        'repository',
        'reason',
    ])->find($id);
    if (!$r) {
      return response()->json(['error' => 'Not found'], 404);
    }

    $items = collect($r->items)
      ->map(function ($it) {
        // build a readable label for type
        $ctype = $it->component_type;
        if (is_numeric($ctype)) {
          $ctypeLabel =
            $this->componentTypeMap[(int) $ctype] ?? 'Type#' . $ctype;
        } else {
          // if stored as a table name, try to map back to model short name
          if (
            is_string($ctype) &&
            (str_contains($ctype, '_') || str_ends_with($ctype, 's'))
          ) {
            $found = null;
            foreach ($this->componentTypeMap as $map) {
              $fq = 'App\\Models\\' . $map;
              if (class_exists($fq)) {
                try {
                  $inst = new $fq();
                  if (
                    method_exists($inst, 'getTable') &&
                    $inst->getTable() === $ctype
                  ) {
                    $found = $map;
                    break;
                  }
                } catch (\Throwable $e) {
                }
              }
            }
            $ctypeLabel = $found ?? $ctype;
          } else {
            $ctypeLabel = is_null($ctype)
              ? null
              : (str_contains($ctype, '\\')
                ? class_basename($ctype)
                : $ctype);
          }
          // normalize cabinet-related labels to a friendly name
          if (
            is_string($ctypeLabel) &&
            str_contains(strtolower($ctypeLabel), 'cabinet')
          ) {
            $ctypeLabel = 'Network Cabinet';
          }
        }

        // Prefer explicit NetworkCabinetComponent label when applicable
        $compName = null;
        try {
          $ctLower = is_string($it->component_type)
            ? strtolower($it->component_type)
            : '';
          if (
            class_exists(\App\Models\NetworkCabinetComponent::class) &&
            (str_contains($ctLower, 'network_cabinet_component') ||
              $it->component_type === 'NetworkCabinetComponent' ||
              $it->component_type ===
                \App\Models\NetworkCabinetComponent::class)
          ) {
            $ncc = \App\Models\NetworkCabinetComponent::find($it->component_id);
            if ($ncc) {
              // prefer stored label, then underlying component's name/model
              $compName =
                $ncc->label ??
                (optional($ncc->component)->name ??
                  (optional($ncc->component)->model ?? '#' . $ncc->id));
            }
          }
        } catch (\Throwable $e) {
          $compName = null;
        }

        // include status and a readable label for the item's status
        $status = $it->status ?? null;
        $statusLabel = null;
        if ($status !== null) {
          $statusMap = [
            0 => 'To Comet',
            1 => 'To Community',
            2 => 'N/A',
          ];
          $statusLabel = isset($statusMap[$status])
            ? $statusMap[$status]
            : (string) $status;
        }

        return [
          'id' => $it->id,
          'component_id' => $it->component_id,
          'component_type' => $it->component_type,
          'system_component_pivot_id' => $it->system_component_pivot_id,
          'cabinet_pivot_id' => $it->cabinet_pivot_id,
          'component_type_label' => $ctypeLabel,
          'component_name' =>
            $compName ?? $this->resolveComponentNameFromItem($it),
          'quantity' => $it->quantity,
          'units' => $it->units ?? null,
          'unit' => $it->units ?? null,
          'unit_cost' => $it->unit_cost ?? null,
          'notes' => $it->notes,
          'number_of_retrieved_by_us' => $it->number_of_retrieved_by_us ?? null,
          'number_of_taken_by_residents' => $it->number_of_taken_by_residents ?? null,
          'number_of_damaged' => $it->number_of_damaged ?? null,
          'status' => $status,
          'status_label' => $statusLabel,
        ];
      })
      ->values();

    $payload = [
    'id' => $r->id,

    'system' =>
        $r->internetSystem->system_name
        ?? '#' . $r->internet_system_id,

    'community' =>
        optional(
            optional($r->internetSystemCommunity)->community
        )->english_name ?? null,

    'date' => $r->return_date,

    'notes' => $r->notes ?? '',

    'reason' =>
        $r->reason->english_name
        ?? $r->reason->name
        ?? '',

    'repository' =>
        $r->repository->name
        ?? $r->repository->english_name
        ?? '',

    'items' => $items,
];

return response()->json($payload);

  }

  /**
   * Return server-rendered HTML fragment for the preview modal.
   * This renders a blade partial with the same payload used by returnDetails
   */
  public function returnHtml($id)
  {
    $r = InternetSystemReturn::with(['internetSystem', 'internetSystemCommunity', 'items'])->find($id);
    if (!$r) {
      return response('Not found', 404);
    }

    $items = collect($r->items)
      ->map(function ($it) {
        $ctype = $it->component_type;
        if (is_numeric($ctype)) {
          $ctypeLabel = $this->componentTypeMap[(int) $ctype] ?? 'Type#' . $ctype;
        } else {
          if (is_string($ctype) && (str_contains($ctype, '_') || str_ends_with($ctype, 's'))) {
            $found = null;
            foreach ($this->componentTypeMap as $map) {
              $fq = 'App\\Models\\' . $map;
              if (class_exists($fq)) {
                try {
                  $inst = new $fq();
                  if (method_exists($inst, 'getTable') && $inst->getTable() === $ctype) {
                    $found = $map;
                    break;
                  }
                } catch (\Throwable $e) {}
              }
            }
            $ctypeLabel = $found ?? $ctype;
          } else {
            $ctypeLabel = is_null($ctype) ? null : (str_contains($ctype, '\\') ? class_basename($ctype) : $ctype);
          }
          if (is_string($ctypeLabel) && str_contains(strtolower($ctypeLabel), 'cabinet')) {
            $ctypeLabel = 'Network Cabinet';
          }
        }

        $compName = null;
        try {
          $ctLower = is_string($it->component_type) ? strtolower($it->component_type) : '';
          if (class_exists(\App\Models\NetworkCabinetComponent::class) && (str_contains($ctLower, 'network_cabinet_component') || $it->component_type === 'NetworkCabinetComponent' || $it->component_type === \App\Models\NetworkCabinetComponent::class)) {
            $ncc = \App\Models\NetworkCabinetComponent::find($it->component_id);
            if ($ncc) {
              $compName = $ncc->label ?? (optional($ncc->component)->name ?? (optional($ncc->component)->model ?? '#' . $ncc->id));
            }
          }
        } catch (\Throwable $e) { $compName = null; }

        $status = $it->status ?? null;
        $statusLabel = null;
        if ($status !== null) {
          $statusMap = [0 => 'To Comet', 1 => 'To Community', 2 => 'N/A'];
          $statusLabel = isset($statusMap[$status]) ? $statusMap[$status] : (string) $status;
        }

        return [
          'id' => $it->id,
          'component_id' => $it->component_id,
          'component_type' => $it->component_type,
          'component_type_label' => $ctypeLabel,
          'component_name' => $compName ?? $this->resolveComponentNameFromItem($it),
          'quantity' => $it->quantity,
          'units' => $it->units ?? null,
          'unit' => $it->units ?? null,
          'unit_cost' => $it->unit_cost ?? null,
          'notes' => $it->notes,
          'number_of_retrieved_by_us' => $it->number_of_retrieved_by_us ?? null,
          'number_of_taken_by_residents' => $it->number_of_taken_by_residents ?? null,
          'number_of_damaged' => $it->number_of_damaged ?? null,
          'status' => $status,
          'status_label' => $statusLabel,
        ];
      })
      ->values();

    $payload = [
      'id' => $r->id,
      'system' => $r->internetSystem->system_name ?? '#' . $r->internet_system_id,
      'community' => optional($r->internetSystem->Community)->english_name ?? null,
      'date' => $r->return_date,
      'notes' => $r->notes,
      'items' => $items,
    ];

    // Render blade partial and return HTML
    $html = view('system.internet.returns._preview_modal', compact('payload'))->render();
    return response($html, 200)->header('Content-Type', 'text/html');
  }

  /**
   * Soft-delete (archive) a returned internet system record.
   */
  public function destroy($id)
  {
    try {
      $r = InternetSystemReturn::findOrFail($id);
      $r->is_archived = 1;
      $r->save();
      return response()->json(['success' => true, 'message' => 'Return archived']);
    } catch (\Throwable $e) {
      Log::error('InternetReturnController@destroy failed', ['id' => $id, 'error' => $e->getMessage()]);
      return response()->json(['success' => false, 'message' => 'Failed to archive'], 500);
    }
  }
}
