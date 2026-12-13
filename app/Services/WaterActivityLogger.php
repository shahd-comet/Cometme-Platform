<?php

namespace App\Services;

use App\Models\AllWaterHolder;
use App\Models\Community;
use App\Models\EmployeeActivity;
use App\Models\GridPublicStructure;
use App\Models\GridUser;
use App\Models\H2oPublicStructure;
use App\Models\H2oUser;
use App\Models\Household;
use App\Models\PublicStructure;
use App\Models\WaterNetworkUser;
use App\Models\WaterRequestSystem;
use App\Models\WaterSystemType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class WaterActivityLogger
{
    public function record(Model $record, string $action, array $oldValues, array $newValues): EmployeeActivity
    {
        $labels = [
            AllWaterHolder::class => 'Water beneficiary',
            H2oUser::class => 'H2O',
            H2oPublicStructure::class => 'H2O (public structure)',
            GridUser::class => 'Grid Integration',
            GridPublicStructure::class => 'Grid Integration (public structure)',
            WaterNetworkUser::class => 'Water Network',
            WaterRequestSystem::class => 'Water request',
        ];
        $verbs = ['create' => 'created', 'update' => 'updated', 'archive' => 'archived',
            'restore' => 'unarchived', 'delete' => 'permanently deleted'];
        $class = get_class($record);
        if (!isset($labels[$class], $verbs[$action])) {
            throw new InvalidArgumentException('Unsupported water activity.');
        }

        $source = WaterActivityContext::source();
        $user = null;
        if (app()->runningInConsole()) {
            $source = $source ?? 'console';
        } else {
            $request = request();
            $source = $source ?? ($request->is('api', 'api/*') ? 'api' : 'web');
            if (WaterActivityContext::source() === null
                && $request->attributes->get('employee_activity_source') === 'import') {
                $source = 'import';
            }
            if ($source !== 'automatic' && $request->hasSession()) {
                $candidate = Auth::guard('user')->user();
                if ($candidate
                    && (string) $request->session()->get('user_2fa', '') === (string) $candidate->id) {
                    $user = $candidate;
                }
            }
        }

        $attributes = $record->getAttributes();
        $connection = $record->getConnectionName();
        $label = $labels[$class];
        if ($record instanceof WaterRequestSystem && !empty($attributes['water_system_type_id'])) {
            $type = (new WaterSystemType())->setConnection($connection)->newQuery()
                ->find($attributes['water_system_type_id']);
            $typeName = $type ? ($type->getAttributes()['type'] ?? null) : null;
            if ($typeName) $label .= ' / ' . $typeName;
        }

        $holderName = null;
        if (!empty($attributes['household_id'])) {
            $holderName = $this->name(Household::class, $attributes['household_id'], $connection);
        }
        // Preserve the supplied H2oPublicStructure field spelling; support either raw key.
        $publicId = $attributes['public_structure_id'] ?? $attributes['public_Structure_id'] ?? null;
        if (!$holderName && $publicId) {
            $holderName = $this->name(PublicStructure::class, $publicId, $connection);
        }
        if (!$holderName && !empty($attributes['community_id'])) {
            $holderName = $this->name(Community::class, $attributes['community_id'], $connection);
        }
        $holderName = $holderName ?: 'Record #' . $record->getKey();
        $description = $label . ' ' . $verbs[$action] . '.';
        if ($source === 'automatic') $description = 'Automatic change. ' . $description;

        $activity = new EmployeeActivity();
        $activity->setConnection($connection);
        $activity->fill([
            'user_id' => $user ? $user->id : null,
            'employee_name' => $user ? mb_substr($user->name ?: ($user->fname ?: $user->email), 0, 255) : null,
            'action' => $action,
            'section' => 'water',
            'description' => mb_substr($description, 0, 255),
            'subject_type' => $class,
            'subject_id' => (string) $record->getKey(),
            'subject_name' => mb_substr($label . ' — ' . $holderName, 0, 255),
            'old_values' => $oldValues ?: null,
            'new_values' => $newValues ?: null,
            // Automatic syncs are stored as System activities.
            'source' => $source === 'automatic' ? 'system' : $source,
            'created_at' => now(),
        ]);
        \App\Support\ActivityRecorder::save($activity);
        return $activity;
    }

    private function name(string $class, $id, ?string $connection): ?string
    {
        $holder = (new $class())->setConnection($connection)->newQuery()->find($id);
        if (!$holder) return null;
        $attributes = $holder->getAttributes();
        return ($attributes['english_name'] ?? null) ?: ($attributes['arabic_name'] ?? null);
    }
}
