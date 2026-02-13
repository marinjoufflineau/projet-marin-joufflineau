<?php
declare(strict_types=1);

require_once __DIR__ . '/../Config/mongo.php';

use MongoDB\BSON\ObjectId;
use MongoDB\BSON\Regex;

final class BonsPlansRepo
{
    private MongoDB\Database $db;

    public function __construct()
    {
        $this->db = mongo_db();
    }

    /** @return array<int, array<string,mixed>> */
    public function lister(array $filters = []): array
    {
        $q = trim((string)($filters['q'] ?? ''));
        $ville = trim((string)($filters['ville'] ?? ''));
        $categorieId = trim((string)($filters['categorie_id'] ?? ''));
        $statut = trim((string)($filters['statut'] ?? 'actif'));

        $match = [
            'statut' => $statut !== '' ? $statut : 'actif'
        ];

        if ($q !== '') {
            $rx = new Regex($q, 'i');
            $match['$or'] = [
                ['titre' => $rx],
                ['description' => $rx],
                ['tags' => $rx],
            ];
        }

        if ($categorieId !== '' && preg_match('/^[a-f0-9]{24}$/i', $categorieId)) {
            $match['categorie_id'] = new ObjectId($categorieId);
        }

        $pipeline = [];

        // Match de base
        $pipeline[] = ['$match' => $match];

        // Catégorie
        $pipeline[] = [
            '$lookup' => [
                'from' => 'categories',
                'localField' => 'categorie_id',
                'foreignField' => '_id',
                'as' => 'categorie'
            ]
        ];
        $pipeline[] = [
            '$unwind' => [
                'path' => '$categorie',
                'preserveNullAndEmptyArrays' => true
            ]
        ];

        // Lieu
        $pipeline[] = [
            '$lookup' => [
                'from' => 'lieux',
                'localField' => 'lieu_id',
                'foreignField' => '_id',
                'as' => 'lieu'
            ]
        ];
        $pipeline[] = [
            '$unwind' => [
                'path' => '$lieu',
                'preserveNullAndEmptyArrays' => true
            ]
        ];

        // Filtre ville (après lookup)
        if ($ville !== '') {
            $pipeline[] = ['$match' => ['lieu.ville' => $ville]];
        }

        // Auteur
        $pipeline[] = [
            '$lookup' => [
                'from' => 'utilisateurs',
                'localField' => 'auteur_id',
                'foreignField' => '_id',
                'as' => 'auteur'
            ]
        ];
        $pipeline[] = [
            '$unwind' => [
                'path' => '$auteur',
                'preserveNullAndEmptyArrays' => true
            ]
        ];

        // Votes / score
        $pipeline[] = [
            '$lookup' => [
                'from' => 'votes',
                'let' => ['bpId' => '$_id'],
                'pipeline' => [
                    [
                        '$match' => [
                            '$expr' => [
                                '$eq' => ['$bon_plan_id', '$$bpId']
                            ]
                        ]
                    ],
                    [
                        '$group' => [
                            '_id' => null,
                            'score' => ['$sum' => '$valeur']
                        ]
                    ]
                ],
                'as' => 'votes_calc'
            ]
        ];

        $pipeline[] = [
            '$addFields' => [
                'score' => [
                    '$ifNull' => [
                        ['$arrayElemAt' => ['$votes_calc.score', 0]],
                        0
                    ]
                ]
            ]
        ];

        // Tri + projection
        $pipeline[] = ['$sort' => ['date_publication' => -1]];
        $pipeline[] = [
            '$project' => [
                'titre' => 1,
                'description' => 1,
                'tags' => 1,
                'statut' => 1,
                'score' => 1,
                'categorie.nom' => 1,
                'categorie.icone' => 1,
                'lieu.nom' => 1,
                'lieu.ville' => 1,
                'auteur.pseudo' => 1
            ]
        ];

        $cursor = $this->db
            ->selectCollection('bons_plans')
            ->aggregate($pipeline);

        return iterator_to_array($cursor, false);
    }

    /** @return array<string,mixed>|null */
    public function trouver(string $id): ?array
    {
        if (!preg_match('/^[a-f0-9]{24}$/i', $id)) {
            return null;
        }

        $pipeline = [
            ['$match' => ['_id' => new ObjectId($id)]],

            [
                '$lookup' => [
                    'from' => 'categories',
                    'localField' => 'categorie_id',
                    'foreignField' => '_id',
                    'as' => 'categorie'
                ]
            ],
            [
                '$unwind' => [
                    'path' => '$categorie',
                    'preserveNullAndEmptyArrays' => true
                ]
            ],

            [
                '$lookup' => [
                    'from' => 'lieux',
                    'localField' => 'lieu_id',
                    'foreignField' => '_id',
                    'as' => 'lieu'
                ]
            ],
            [
                '$unwind' => [
                    'path' => '$lieu',
                    'preserveNullAndEmptyArrays' => true
                ]
            ],

            [
                '$lookup' => [
                    'from' => 'utilisateurs',
                    'localField' => 'auteur_id',
                    'foreignField' => '_id',
                    'as' => 'auteur'
                ]
            ],
            [
                '$unwind' => [
                    'path' => '$auteur',
                    'preserveNullAndEmptyArrays' => true
                ]
            ],

            [
                '$lookup' => [
                    'from' => 'votes',
                    'let' => ['bpId' => '$_id'],
                    'pipeline' => [
                        [
                            '$match' => [
                                '$expr' => [
                                    '$eq' => ['$bon_plan_id', '$$bpId']
                                ]
                            ]
                        ],
                        [
                            '$group' => [
                                '_id' => null,
                                'score' => ['$sum' => '$valeur']
                            ]
                        ]
                    ],
                    'as' => 'votes_calc'
                ]
            ],
            [
                '$addFields' => [
                    'score' => [
                        '$ifNull' => [
                            ['$arrayElemAt' => ['$votes_calc.score', 0]],
                            0
                        ]
                    ]
                ]
            ]
        ];

        $res = iterator_to_array(
            $this->db->selectCollection('bons_plans')->aggregate($pipeline),
            false
        );

        return $res[0] ?? null;
    }
}
