<?php
declare(strict_types=1);

require_once __DIR__ . '/../Config/mongo.php';

use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;

final class VotesRepo
{
    private MongoDB\Database $db;

    public function __construct() {
        $this->db = mongo_db();
    }

    public function setVote(string $bonPlanId, string $utilisateurId, int $valeur): bool
    {
        if (!preg_match('/^[a-f0-9]{24}$/i', $bonPlanId)) return false;
        if (!preg_match('/^[a-f0-9]{24}$/i', $utilisateurId)) return false;
        if (!in_array($valeur, [-1, 1], true)) return false;

        $filter = [
            'bon_plan_id' => new ObjectId($bonPlanId),
            'utilisateur_id' => new ObjectId($utilisateurId),
        ];

        $update = [
            '$set' => [
                'valeur' => $valeur,
                'date' => new UTCDateTime((new DateTime())->getTimestamp() * 1000),
            ]
        ];

        $this->db->selectCollection('votes')->updateOne($filter, $update, ['upsert' => true]);
        return true;
    }

    public function supprimerVote(string $bonPlanId, string $utilisateurId): bool
    {
        if (!preg_match('/^[a-f0-9]{24}$/i', $bonPlanId)) return false;
        if (!preg_match('/^[a-f0-9]{24}$/i', $utilisateurId)) return false;

        $this->db->selectCollection('votes')->deleteOne([
            'bon_plan_id' => new ObjectId($bonPlanId),
            'utilisateur_id' => new ObjectId($utilisateurId),
        ]);

        return true;
    }

    public function getVoteUtilisateur(string $bonPlanId, string $utilisateurId): ?int
    {
        if (!preg_match('/^[a-f0-9]{24}$/i', $bonPlanId)) return null;
        if (!preg_match('/^[a-f0-9]{24}$/i', $utilisateurId)) return null;

        $v = $this->db->selectCollection('votes')->findOne([
            'bon_plan_id' => new ObjectId($bonPlanId),
            'utilisateur_id' => new ObjectId($utilisateurId),
        ]);

        if (!$v) return null;
        return (int)($v['valeur'] ?? 0);
    }
}
