<?php

namespace App\Tests\Functional\Api\Resource\Filter;

use ApiPlatform\Test\Client;
use App\Tests\Functional\AbstractApiTestCase;

class AuthParameterFilterTest extends AbstractApiTestCase
{
    public function testUserCollectionSearchAndRequestedSortParameters(): void
    {
        $client = self::createClient();
        $token = $this->getUserToken($client, 'user_admin');
        $path = '/api/admin/users';
        $users = $this->getCollectionMembers($client, $path, [], $token);
        $this->assertNotEmpty($users);

        $needle = $this->findDistinctEmailFragment($users);
        $expectedSearch = array_values(array_filter(
            $users,
            static fn (array $user): bool => false !== stripos($user['email'], $needle),
        ));
        $this->assertNotEmpty($expectedSearch);
        $this->assertSame(
            $this->ids($expectedSearch),
            $this->ids($this->getCollectionMembers($client, $path, ['search' => strtoupper($needle)], $token)),
        );

        foreach (['%', '_'] as $literal) {
            $expectedLiteralSearch = array_values(array_filter(
                $users,
                static fn (array $user): bool => false !== stripos($user['email'], $literal),
            ));
            $this->assertSame(
                $this->ids($expectedLiteralSearch),
                $this->ids($this->getCollectionMembers($client, $path, ['search' => $literal], $token)),
                sprintf('Expected %s to be treated as a literal search character.', $literal),
            );
        }

        foreach ([
            ['enabled' => 'asc', 'id' => 'desc'],
            ['email' => 'desc'],
            ['id' => 'asc'],
        ] as $sort) {
            $query = [];
            foreach ($sort as $property => $direction) {
                $query['order['.$property.']'] = $direction;
            }
            $expected = $this->sortedIds($users, $sort);
            $this->assertSame(
                $expected,
                $this->ids($this->getCollectionMembers($client, $path, $query, $token)),
                http_build_query($query),
            );
        }

        $precedenceQueries = [
            ['enabled' => 'asc', 'email' => 'desc'],
            ['email' => 'asc', 'enabled' => 'asc'],
        ];
        $precedenceResults = [];
        foreach ($precedenceQueries as $sort) {
            $query = [];
            foreach ($sort as $property => $direction) {
                $query['order['.$property.']'] = $direction;
            }
            $members = $this->getCollectionMembers($client, $path, $query, $token);
            $this->assertSame($this->sortedIds($users, $sort), $this->ids($members));
            $precedenceResults[] = $this->ids($members);
        }
        $this->assertNotSame($precedenceResults[0], $precedenceResults[1]);

        $invalidSortQuery = ['order[enabled]' => 'invalid', 'order[email]' => 'asc'];
        $this->assertSame(
            $this->sortedIds($users, ['email' => 'asc']),
            $this->ids($this->getCollectionMembers($client, $path, $invalidSortQuery, $token)),
        );

        $expectedCombined = array_values(array_filter(
            $users,
            static fn (array $user): bool => false !== stripos($user['email'], $needle),
        ));
        $query = ['search' => strtoupper($needle), 'order[email]' => 'desc'];
        $this->assertSame(
            $this->sortedIds($expectedCombined, ['email' => 'desc']),
            $this->ids($this->getCollectionMembers($client, $path, $query, $token)),
        );

        $defaultOrder = $this->ids($users);
        $unknownOrder = $this->ids($this->getCollectionMembers($client, $path, ['order[unknown]' => 'asc'], $token));
        $this->assertSame($defaultOrder, $unknownOrder);
    }

    public function testSiteUserPrivilegeSortParametersPreserveCollectionScopes(): void
    {
        $client = self::createClient();
        $adminToken = $this->getUserToken($client, 'user_admin');
        $collectionPath = '/api/admin/site_user_privileges';
        $privileges = $this->getCollectionMembers($client, $collectionPath, [], $adminToken);
        $this->assertNotEmpty($privileges);

        foreach ([
            ['id' => 'asc'],
            ['site.code' => 'asc', 'id' => 'asc'],
            ['user.email' => 'desc', 'id' => 'asc'],
            ['privilege' => 'desc', 'id' => 'asc'],
        ] as $sort) {
            $query = [];
            foreach ($sort as $property => $direction) {
                $query['order['.$property.']'] = $direction;
            }
            $this->assertSame(
                $this->sortedIds($privileges, $sort),
                $this->ids($this->getCollectionMembers($client, $collectionPath, $query, $adminToken)),
                http_build_query($query),
            );
        }

        $sample = $privileges[0];
        $siteId = $sample['site']['id'];
        $sitePath = '/api/admin/archaeological_sites/'.$siteId.'/site_user_privileges';
        $sitePrivileges = array_values(array_filter(
            $privileges,
            static fn (array $privilege): bool => $privilege['site']['id'] === $siteId,
        ));
        $this->assertSame(
            $this->sortedIds($sitePrivileges, ['user.email' => 'asc', 'id' => 'asc']),
            $this->ids($this->getCollectionMembers($client, $sitePath, ['order[user.email]' => 'asc', 'order[id]' => 'asc'], $adminToken)),
        );

        $userId = $sample['user']['id'];
        $userPath = '/api/admin/users/'.$userId.'/site_user_privileges';
        $userPrivileges = array_values(array_filter(
            $privileges,
            static fn (array $privilege): bool => $privilege['user']['id'] === $userId,
        ));
        $this->assertSame(
            $this->sortedIds($userPrivileges, ['site.code' => 'desc', 'id' => 'asc']),
            $this->ids($this->getCollectionMembers($client, $userPath, ['order[site.code]' => 'desc', 'order[id]' => 'asc'], $adminToken)),
        );

        $baseToken = $this->getUserToken($client, 'user_base');
        $currentUserPath = '/api/admin/users/me/site_user_privileges';
        $currentUserPrivileges = $this->getCollectionMembers($client, $currentUserPath, [], $baseToken);
        $this->assertNotEmpty($currentUserPrivileges);
        foreach ($currentUserPrivileges as $privilege) {
            $this->assertSame('user_base@example.com', $privilege['user']['userIdentifier']);
        }
        $this->assertSame(
            $this->sortedIds($currentUserPrivileges, ['privilege' => 'desc', 'id' => 'asc']),
            $this->ids($this->getCollectionMembers($client, $currentUserPath, ['order[privilege]' => 'desc', 'order[id]' => 'asc'], $baseToken)),
        );
    }

    public function testAuthFilterParametersAreDocumentedOnlyOnCollectionOperations(): void
    {
        $client = self::createClient();
        $response = $client->request('GET', '/api/docs.jsonopenapi', [
            'headers' => ['Accept' => 'application/vnd.openapi+json'],
        ]);
        $this->assertSame(200, $response->getStatusCode(), $response->getContent(false));
        $paths = $response->toArray()['paths'];

        $this->assertDocumentedParameters($paths, '/api/admin/users', ['search', 'order[id]', 'order[email]', 'order[enabled]']);

        $privilegeParameters = ['order[id]', 'order[site.code]', 'order[user.email]', 'order[privilege]'];
        foreach ([
            '/api/admin/site_user_privileges',
            '/api/admin/archaeological_sites/{parentId}/site_user_privileges',
            '/api/admin/users/{parentId}/site_user_privileges',
            '/api/admin/users/me/site_user_privileges',
        ] as $path) {
            $this->assertDocumentedParameters($paths, $path, $privilegeParameters);
        }

        foreach ([
            '/api/admin/users/{id}',
            '/api/admin/site_user_privileges/{id}',
            '/api/admin/archaeological_sites/{parentId}/site_user_privileges/{id}',
            '/api/admin/users/{parentId}/site_user_privileges/{id}',
        ] as $path) {
            $parameters = array_column($paths[$path]['get']['parameters'] ?? [], 'name');
            foreach (['search', 'order[id]', 'order[email]', 'order[enabled]', ...$privilegeParameters] as $name) {
                $this->assertNotContains($name, $parameters, sprintf('Unexpected collection filter %s on item operation %s.', $name, $path));
            }
        }
    }

    private function assertDocumentedParameters(array $paths, string $path, array $expectedNames): void
    {
        $this->assertArrayHasKey($path, $paths);
        $parameters = $paths[$path]['get']['parameters'] ?? [];
        $names = array_column($parameters, 'name');
        foreach ($expectedNames as $name) {
            $this->assertSame(1, count(array_keys($names, $name, true)), sprintf('Expected one %s parameter on %s.', $name, $path));
            $parameter = current(array_filter($parameters, static fn (array $item): bool => $item['name'] === $name));
            $this->assertSame('query', $parameter['in']);
            $this->assertSame('string', $parameter['schema']['type'] ?? null, sprintf('Unexpected schema for %s on %s.', $name, $path));
        }
    }

    private function getCollectionMembers(Client $client, string $path, array $query = [], ?string $token = null): array
    {
        $members = [];
        $page = 1;
        $totalItems = null;

        do {
            $parameters = array_merge($query, ['itemsPerPage' => 100, 'page' => $page]);
            $url = $path.'?'.http_build_query($parameters);
            $response = $this->apiRequest($client, 'GET', $url, null === $token ? [] : ['token' => $token]);
            $this->assertSame(200, $response->getStatusCode(), $url.' '.$response->getContent(false));
            $data = $response->toArray();
            $totalItems ??= (int) $data['totalItems'];
            $members = array_merge($members, $data['member']);
            ++$page;
        } while (count($members) < $totalItems);

        $this->assertCount($totalItems, $members);

        return $members;
    }

    private function findDistinctEmailFragment(array $users): string
    {
        foreach ($users as $user) {
            $email = $user['email'];
            $length = strlen($email);
            for ($offset = 0; $offset < $length; ++$offset) {
                $fragment = substr($email, $offset, min(5, $length - $offset));
                if ('' === $fragment) {
                    continue;
                }

                $matches = array_filter($users, static fn (array $candidate): bool => false !== stripos($candidate['email'], $fragment));
                if (count($matches) < count($users)) {
                    return $fragment;
                }
            }
        }

        return $users[0]['email'];
    }

    private function sortedIds(array $members, array $sort): array
    {
        $sorted = $members;
        usort($sorted, function (array $left, array $right) use ($sort): int {
            foreach ($sort as $property => $direction) {
                $leftValue = $this->sortValue($left, $property);
                $rightValue = $this->sortValue($right, $property);
                $comparison = is_string($leftValue) && is_string($rightValue)
                    ? strcmp($leftValue, $rightValue)
                    : ($leftValue <=> $rightValue);
                if (0 !== $comparison) {
                    return 'desc' === strtolower($direction) ? -$comparison : $comparison;
                }
            }

            return 0;
        });

        return $this->ids($sorted);
    }

    private function sortValue(array $member, string $property): mixed
    {
        return match ($property) {
            'site.code' => $member['site']['code'],
            'user.email' => $member['user']['userIdentifier'],
            default => $member[$property],
        };
    }

    private function ids(array $members): array
    {
        return array_column($members, 'id');
    }
}