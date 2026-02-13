<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../src/Repositories/CommentairesRepo.php';

final class CommentaireTest extends TestCase
{
    public function testCommentaireVideRefuse(): void
    {
        $repo = new CommentairesRepo();

        $ok = $repo->ajouter(
            "64f000000000000000000000",
            "64f000000000000000000000",
            ""
        );

        $this->assertFalse($ok);
    }

    public function testCommentaireTropLongRefuse(): void
    {
        $repo = new CommentairesRepo();

        $txt = str_repeat("a", 700);

        $ok = $repo->ajouter(
            "64f000000000000000000000",
            "64f000000000000000000000",
            $txt
        );

        $this->assertFalse($ok);
    }
}
