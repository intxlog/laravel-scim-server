<?php

namespace ArieTimmerman\Laravel\SCIMServer\Tests;

use ArieTimmerman\Laravel\SCIMServer\Helper;
use ArieTimmerman\Laravel\SCIMServer\Parser\Path;
use ArieTimmerman\Laravel\SCIMServer\ResourceType;
use ArieTimmerman\Laravel\SCIMServer\Tests\Model\User;
use ReflectionClass;
use Tmilos\ScimFilterParser\Mode;
use Tmilos\ScimFilterParser\Parser;

class FilterQueryTest extends TestCase
{
    public function testOrFilterDoesNotBypassScopedBaseQuery(): void
    {
        $inScopeUser = factory(User::class)->create([
            'name' => 'in-scope-user',
            'active' => true,
        ]);

        $outOfScopeUser = factory(User::class)->create([
            'name' => 'out-of-scope-user',
            'active' => false,
        ]);

        $query = User::where('active', true);

        $filter = sprintf('userName eq "%s" or userName eq "%s"', $inScopeUser->name, $outOfScopeUser->name);

        Helper::scimFilterToLaravelQuery(ResourceType::user(), $query, $this->disjunctionPath($filter));

        $ids = $query->pluck('id');

        $this->assertTrue($ids->contains($inScopeUser->id));
        $this->assertFalse($ids->contains($outOfScopeUser->id));
    }

    private function disjunctionPath(string $filter): Path
    {
        $path = (new ReflectionClass(Path::class))->newInstanceWithoutConstructor();
        $path->node = (new Parser(Mode::FILTER()))->parse($filter);
        $path->text = $filter;

        return $path;
    }
}
