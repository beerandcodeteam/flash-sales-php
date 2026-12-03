<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('events schema', function () {
    expect(Schema::hasColumns('events', [
        'id', 'name', 'price', 'total_tickets', 'remaining_tickets', 'created_at', 'updated_at',
    ]))->toBeTrue();

    $table = DB::selectOne(
        'select engine, table_collation from information_schema.tables where table_schema = database() and table_name = ?',
        ['events'],
    );

    expect($table->engine ?? $table->ENGINE)->toBe('InnoDB')
        ->and($table->table_collation ?? $table->TABLE_COLLATION)->toStartWith('utf8mb4');
});

test('events remaining tickets rejects negative values', function () {
    DB::table('events')->insert([
        'name' => 'Beer and Code Fest',
        'price' => 15000,
        'total_tickets' => 100,
        'remaining_tickets' => -1,
    ]);
})->throws(QueryException::class);
