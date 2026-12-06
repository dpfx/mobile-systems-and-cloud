<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Review R4 of step 5b: a failed query's error message, which ends up in the
 * log, shows the SQL without its values (mask_bindings_in_exception_messages).
 */
class DatabaseErrorTest extends TestCase
{
    public function test_a_failed_query_does_not_put_its_values_into_the_error_message(): void
    {
        // The table doesn't exist, so Postgres's own message doesn't quote the value.
        try {
            DB::select('select * from a_table_that_does_not_exist where title = ?', ['Secret report text']);
            $this->fail('The query should have failed.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('a_table_that_does_not_exist where title = ?', $e->getMessage());
            $this->assertStringNotContainsString('Secret report text', $e->getMessage());
        }
    }
}
