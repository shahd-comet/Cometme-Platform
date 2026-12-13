<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Logs "replace all linked rows" saves (delete the old links, insert the new ones)
 * as ONE readable change on the parent record, e.g.
 *   "Ahmad updated vending point X · Served communities: Al-Jib, Susya → Al-Jib, Susya, Um al-Kheir"
 * and only when the list really changed.
 *
 * While it runs, the automatic logging of the given linked models is paused,
 * so re-saving the same links does not fill the log with "added …" lines.
 *
 * Usage:
 *   $related = RelatedChangeTracker::start($parent, 'Donors', fn () => [...names], [LinkModel::class]);
 *   ...existing delete / insert code...
 *   $related->finish();
 */
class RelatedChangeTracker
{
    /** @var array<string, int> model class => how many trackers pause it */
    private static array $paused = [];

    private Model $parent;
    private string $label;
    /** @var callable */
    private $snapshot;
    private array $quiet;
    private array $before;
    private bool $open = true;

    private function __construct(Model $parent, string $label, callable $snapshot, array $quiet)
    {
        $this->parent = $parent;
        $this->label = $label;
        $this->snapshot = $snapshot;
        $this->quiet = $quiet;
        $this->before = $this->take();
        foreach ($quiet as $class) {
            self::$paused[$class] = (self::$paused[$class] ?? 0) + 1;
        }
    }

    /**
     * @param  string[]  $quiet  linked model classes whose own add/delete logging is paused meanwhile
     */
    public static function start(Model $parent, string $label, callable $snapshot, array $quiet = []): self
    {
        return new self($parent, $label, $snapshot, $quiet);
    }

    /** True while rows of this model are being replaced by a tracker. */
    public static function paused(string $class): bool
    {
        return (self::$paused[$class] ?? 0) > 0;
    }

    public function finish(): void
    {
        if (!$this->open) {
            return;
        }
        $this->close();

        $after = $this->take();
        if ($after === $this->before) {
            return;
        }

        app(ActivityLogger::class)->related(
            $this->parent,
            $this->label,
            $this->before ? implode(', ', $this->before) : null,
            $after ? implode(', ', $after) : null
        );
    }

    /**
     * Readable names of the rows in $table whose $foreignKey = $id,
     * looked up in $nameTable.$nameColumn through $nameKey (e.g. donor_id → donors.donor_name).
     */
    public static function names(string $table, string $foreignKey, $id, string $nameKey, string $nameTable, string $nameColumn): array
    {
        $ids = DB::table($table)->where($foreignKey, $id)->pluck($nameKey)->filter()->all();
        if (!$ids) {
            return [];
        }
        $names = DB::table($nameTable)->whereIn('id', array_unique($ids))->pluck($nameColumn, 'id');

        return array_map(function ($linkedId) use ($names) {
            return trim((string) ($names[$linkedId] ?? '#' . $linkedId));
        }, $ids);
    }

    private function take(): array
    {
        try {
            $list = array_values(array_map('strval', (array) ($this->snapshot)()));
            sort($list, SORT_NATURAL | SORT_FLAG_CASE);
            return $list;
        } catch (Throwable $e) {
            return [];
        }
    }

    private function close(): void
    {
        if (!$this->open) {
            return;
        }
        $this->open = false;
        foreach ($this->quiet as $class) {
            self::$paused[$class]--;
        }
    }

    // If the save fails before finish(), resume normal logging and write nothing.
    public function __destruct()
    {
        $this->close();
    }
}
