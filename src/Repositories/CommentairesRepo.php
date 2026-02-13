<?php
declare(strict_types=1);

require_once __DIR__ . '/../Config/mongo.php';

use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;

final class CommentairesRepo
{
    private MongoDB\Database $db;

    public function __construct() {
        $this->db = mongo_db();
    }

    /** @return array<int, array<string,mixed>> */
    public function listerParBonPlan(string $bonPlanId): array
    {
        if (!preg_match('/^[a-f0-9]{24}$/i', $bonPlanId)) {
            return [];
        }
        $bpId = new ObjectId($bonPlanId);

        $pipeline = [
            ['$match' => ['bon_plan_id' => $bpId]],
            ['$lookup' => [
                'from' => 'utilisateurs',
                'localField' => 'auteur_id',
                'foreignField' => '_id',
                'as' => 'auteur'
            ]],
            ['$unwind' => ['path' => '$auteur', 'preserveNullAndEmptyArrays' => true]],
            ['$sort' => ['date' => -1]],
        ];

        return iterator_to_array(
            $this->db->selectCollection('commentaires')->aggregate($pipeline),
            false
        );
    }

    public function ajouter(string $bonPlanId, string $auteurId, string $contenu): bool
    {
        $contenu = trim($contenu);

        if (!preg_match('/^[a-f0-9]{24}$/i', $bonPlanId)) return false;
        if (!preg_match('/^[a-f0-9]{24}$/i', $auteurId)) return false;
        if ($contenu === '' || mb_strlen($contenu) > 600) return false;

        $doc = [
            'bon_plan_id' => new ObjectId($bonPlanId),
            'auteur_id' => new ObjectId($auteurId),
            'contenu' => $contenu,
            'date' => new UTCDateTime((new DateTime())->getTimestamp() * 1000),
        ];

        $this->db->selectCollection('commentaires')->insertOne($doc);
        return true;
    }
}
