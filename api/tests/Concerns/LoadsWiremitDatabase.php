<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * Rebuilds the test database from the same schema.sql and seed.sql
 * that Docker uses, so tests always run against the real schema.
 */
trait LoadsWiremitDatabase
{
    protected function loadWiremitDatabase(): void
    {
        DB::unprepared(file_get_contents(base_path('../db/schema.sql')));
        DB::unprepared(file_get_contents(base_path('../db/seed.sql')));
    }
}
