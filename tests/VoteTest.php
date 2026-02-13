<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../src/Repositories/VotesRepo.php';

final class VoteTest extends TestCase
{
    public function testVoteInvalideRefuse(): void
    {
        $repo = new VotesRepo();

        $ok = $repo->setVote(
            "64f000000000000000000000",
            "64f000000000000000000000",
            5
        );

        $this->assertFalse($ok);
    }
}
