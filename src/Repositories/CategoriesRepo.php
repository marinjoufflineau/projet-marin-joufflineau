<?php
declare(strict_types=1);

require_once __DIR__ . '/../Config/mongo.php';

final class CategoriesRepo
{
    private MongoDB\Database $db;

    public function __construct() {
        $this->db = mongo_db();
    }

    /** @return array<int, array<string,mixed>> */
    public function lister(): array
    {
        $cursor = $this->db->selectCollection('categories')->find([], ['sort' => ['nom' => 1]]);
        return iterator_to_array($cursor, false);
    }
}
