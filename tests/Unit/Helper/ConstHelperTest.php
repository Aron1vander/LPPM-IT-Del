<?php

namespace Tests\Unit\Helper;

use App\Helper\ConstHelper;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ConstHelperTest extends TestCase
{
    #[Test]
    public function get_option_roles_returns_sorted_roles()
    {
        $expectedRoles = [
            'Admin',
            'Dosen',
            'Kaprodi',
            'Keuangan',
            'LPPM',
            'Reviewer',
        ];

        $result = ConstHelper::getOptionRoles();

        $this->assertEquals($expectedRoles, $result);
        $this->assertIsArray($result);
        $this->assertContainsOnly('string', $result);
        $this->assertCount(6, $result);
    }

    #[Test]
    public function option_roles_constant_contains_correct_values()
    {
        $expectedRoles = [
            'Admin',
            'Dosen',
            'Kaprodi',
            'Keuangan',
            'LPPM',
            'Reviewer',
        ];

        $constantValue = ConstHelper::OPTION_ROLES;

        $sorted = $constantValue;
        sort($sorted);

        $this->assertEquals($expectedRoles, $sorted);
        $this->assertCount(6, $constantValue);
    }

    #[Test]
    public function get_option_roles_always_returns_consistent_result()
    {
        $firstCall = ConstHelper::getOptionRoles();
        $secondCall = ConstHelper::getOptionRoles();

        $this->assertEquals($firstCall, $secondCall);
    }
}
