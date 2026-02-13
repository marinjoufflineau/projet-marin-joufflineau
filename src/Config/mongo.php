<?php
declare(strict_types=1);

require_once __DIR__ . '/../../vendor/autoload.php';

use MongoDB\Client;

function mongo_client(): Client {
    return new Client('mongodb://localhost:27017');
}

function mongo_db_name(): string {
    return 'local_bon_plan';
}

function mongo_db(): MongoDB\Database {
    return mongo_client()->selectDatabase(mongo_db_name());
}
