<?php

namespace App\Tests\Functional\Api\Resource\Filter;

use ApiPlatform\Test\Client;
use App\Tests\Functional\AbstractApiTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class AnalysisJoinParameterFilterTest extends AbstractApiTestCase
{
    public static function yearResults(): iterable
    {
        $main = '/api/data/analyses/zoo/bones';
        $subject = '/api/data/zoo/bones/63/analyses';
        $analysis = '/api/data/analyses/36/zoo/bones';

        yield 'main unfiltered' => [$main, '', [7, 8, 9, 10, 11, 12, 13]];
        yield 'main scalar' => [$main, 'analysis.year=2025', [7, 8, 9, 10, 11]];
        yield 'main bounded range' => [$main, 'analysis.year%5Bgte%5D=2024&analysis.year%5Blte%5D=2024', [12, 13]];
        yield 'main between' => [$main, 'analysis.year%5Bbetween%5D=2025..2025', [7, 8, 9, 10, 11]];
        yield 'subject unfiltered' => [$subject, '', [7, 9, 10, 12]];
        yield 'subject scalar' => [$subject, 'analysis.year=2025', [7, 9, 10]];
        yield 'subject range' => [$subject, 'analysis.year%5Blt%5D=2025', [12]];
        yield 'analysis unfiltered' => [$analysis, '', [10, 11]];
        yield 'analysis scalar match' => [$analysis, 'analysis.year=2025', [10, 11]];
        yield 'analysis range excludes parent' => [$analysis, 'analysis.year%5Blt%5D=2025', []];
    }

    #[DataProvider('yearResults')]
    public function testAnalysisYearOnMainAndNestedCollections(string $path, string $query, array $expected): void
    {
        $client = self::createClient();
        $this->assertSame($expected, $this->getJoinIds($client, $path, $query));
    }

    public static function invalidYears(): iterable
    {
        foreach (['/api/data/analyses/zoo/bones', '/api/data/zoo/bones/63/analyses', '/api/data/analyses/36/zoo/bones'] as $path) {
            yield $path.' scalar' => [$path, 'analysis.year=invalid'];
            yield $path.' range' => [$path, 'analysis.year%5Bgte%5D=invalid'];
        }
    }

    #[DataProvider('invalidYears')]
    public function testInvalidAnalysisYearIsRejected(string $path, string $query): void
    {
        $client = self::createClient();
        $response = $this->apiRequest($client, 'GET', $path.'?'.$query);
        $this->assertSame(422, $response->getStatusCode(), $path.'?'.$query.' '.$response->getContent(false));
    }

    public static function typeIriResults(): iterable
    {
        $type = 'analysis.type=%2Fapi%2Fvocabulary%2Fanalysis%2Ftypes%2F101';
        yield 'main' => ['/api/data/analyses/zoo/bones', $type, [10, 11, 12, 13]];
        yield 'subject' => ['/api/data/zoo/bones/63/analyses', $type, [10, 12]];
        yield 'analysis' => ['/api/data/analyses/36/zoo/bones', $type, [10, 11]];
    }

    #[DataProvider('typeIriResults')]
    public function testAnalysisTypeIriOnMainAndNestedCollections(string $path, string $query, array $expected): void
    {
        $client = self::createClient();
        $this->assertSame($expected, $this->getJoinIds($client, $path, $query));
    }

    #[DataProvider('typeIriResults')]
    public function testWrongResourceIriIsRejected(string $path, string $query, array $expected): void
    {
        $client = self::createClient();
        $response = $this->apiRequest($client, 'GET', $path.'?analysis.type=%2Fapi%2Fdata%2Fanalyses%2F3');
        $this->assertSame(422, $response->getStatusCode(), $path.' '.$response->getContent(false));
    }

    public function testCharcoalSubjectNotesRemainAccentInsensitive(): void
    {
        $client = self::createClient();
        $connection = self::getContainer()->get('doctrine')->getConnection();
        $this->assertSame(1, $connection->executeStatement('UPDATE botany_charcoals SET notes = ? WHERE id = ?', ['Baseline café marker', 49]));

        $path = '/api/data/botany/charcoals/49/analyses';
        $this->assertSame([148], $this->getJoinIds($client, $path, 'subject.notes=Baseline%20cafe%20marker'));
        $this->assertSame([148], $this->getJoinIds($client, $path, 'subject.notes=Baseline%20caf%C3%A9%20marker'));
        $this->assertSame([], $this->getJoinIds($client, $path, 'subject.notes=not-found'));
    }

    public function testAnalysisSummaryIsAccentInsensitiveOnMainAndNestedCollections(): void
    {
        $client = self::createClient();
        $connection = self::getContainer()->get('doctrine')->getConnection();
        $this->assertSame(1, $connection->executeStatement('UPDATE analyses SET summary = ? WHERE id = ?', ['Unique Baseline Café Marker', 36]));

        foreach ([
            '/api/data/analyses/zoo/bones' => [10, 11],
            '/api/data/zoo/bones/63/analyses' => [10],
            '/api/data/analyses/36/zoo/bones' => [10, 11],
        ] as $path => $expected) {
            $this->assertSame($expected, $this->getJoinIds($client, $path, 'analysis.summary=Unique%20Baseline%20Caf%C3%A9%20Marker'));
            $this->assertSame($expected, $this->getJoinIds($client, $path, 'analysis.summary=baseline%20CAFE'));
            $this->assertSame($expected, $this->getJoinIds($client, $path, 'analysis.summary=baseline%25caf_'));
            $this->assertSame([], $this->getJoinIds($client, $path, 'analysis.summary=not-a-matching-summary'));
        }
    }

    public function testPotteryNotesUseAccentInsensitiveLike(): void
    {
        $client = self::createClient();
        $connection = self::getContainer()->get('doctrine')->getConnection();
        $this->assertSame(1, $connection->executeStatement('UPDATE potteries SET notes = ? WHERE id = ?', ['Unique Baseline Café Marker', 1]));

        foreach (['/api/data/analyses/potteries', '/api/data/potteries/1/analyses'] as $path) {
            $this->assertSame([80, 82, 85, 89], $this->getJoinIds($client, $path, 'subject.notes=baseline%20CAFE'));
            $this->assertSame([80, 82, 85, 89], $this->getJoinIds($client, $path, 'subject.notes=baseline%25caf_'));
            $this->assertSame([], $this->getJoinIds($client, $path, 'subject.notes=not-a-matching-note'));
        }
    }

    public static function bitmapResults(): iterable
    {
        $main = '/api/data/analyses/zoo/bones';
        $subject = '/api/data/zoo/bones/63/analyses';
        yield 'and both bits' => [$main, 'subject.endsPreserved%5Band%5D=3', [7, 9, 10, 12]];
        yield 'and missing bit' => [$main, 'subject.endsPreserved%5Band%5D=5', []];
        yield 'any one of two bits' => [$main, 'subject.endsPreserved%5Bany%5D=5', [7, 9, 10, 12]];
        yield 'scalar defaults to and' => [$main, 'subject.endsPreserved=1', [7, 9, 10, 12]];
        yield 'scalar requires all bits' => [$main, 'subject.endsPreserved=5', []];
        yield 'any accepts vocabulary IRI' => [$main, 'subject.endsPreserved%5Bany%5D=%2Fapi%2Fvocabulary%2Fzoo%2Fbone_end_preserved%2F1', [7, 9, 10, 12]];
        yield 'subject nested and' => [$subject, 'subject.endsPreserved%5Band%5D=3', [7, 9, 10, 12]];
        yield 'analysis nested any' => ['/api/data/analyses/36/zoo/bones', 'subject.endsPreserved%5Bany%5D=5', [10]];
        yield 'bitmap combined with year' => [$main, 'subject.endsPreserved%5Bany%5D=5&analysis.year=2024', [12]];
    }

    #[DataProvider('bitmapResults')]
    public function testBitmapStrategies(string $path, string $query, array $expected): void
    {
        $client = self::createClient();
        $this->assertSame($expected, $this->getJoinIds($client, $path, $query));
    }

    public static function botanyCollections(): iterable
    {
        yield 'charcoal' => ['/api/data/analyses/botany/charcoals', range(142, 161), [143, 147, 148, 154, 155, 156]];
        yield 'seed' => ['/api/data/analyses/botany/seeds', range(122, 141), [128, 129, 130, 141]];
    }

    #[DataProvider('botanyCollections')]
    public function testGrantedForAnonymousAdminAndRegularUser(string $path, array $all, array $regular): void
    {
        $client = self::createClient();
        $this->assertSame($all, $this->getJoinIds($client, $path));
        $this->assertSame([], $this->getJoinIds($client, $path, 'granted=true'));
        $this->assertSame($all, $this->getJoinIds($client, $path, 'granted=false'));

        $admin = $this->getUserToken($client, 'user_admin');
        $this->assertSame($all, $this->getJoinIds($client, $path, 'granted=true', $admin));

        $user = $this->getUserToken($client, 'user_base');
        $this->assertSame($regular, $this->getJoinIds($client, $path, 'granted=true', $user));
        $this->assertSame($all, $this->getJoinIds($client, $path, 'granted=false', $user));
    }

    public static function grantedNestedResults(): iterable
    {
        yield 'charcoal analysis 2025' => ['/api/data/analyses/28/botany/charcoals', 'granted=true&analysis.year=2025', [148]];
        yield 'charcoal analysis wrong year' => ['/api/data/analyses/28/botany/charcoals', 'granted=true&analysis.year=2024', []];
        yield 'seed analysis 2025' => ['/api/data/analyses/25/botany/seeds', 'granted=true&analysis.year=2025', [130]];
        yield 'charcoal allowed subject' => ['/api/data/botany/charcoals/49/analyses', 'granted=true', [148]];
        yield 'charcoal denied subject' => ['/api/data/botany/charcoals/44/analyses', 'granted=true', []];
        yield 'seed allowed subject' => ['/api/data/botany/seeds/18/analyses', 'granted=true', [128]];
        yield 'seed denied subject' => ['/api/data/botany/seeds/3/analyses', 'granted=true', []];
    }

    #[DataProvider('grantedNestedResults')]
    public function testGrantedOnNestedCollections(string $path, string $query, array $expected): void
    {
        $client = self::createClient();
        $user = $this->getUserToken($client, 'user_base');
        $this->assertSame($expected, $this->getJoinIds($client, $path, $query, $user));
    }

    public static function microstratigraphyResults(): iterable
    {
        $me = '/api/data/stratigraphic_units/2/analyses/samples/microstratigraphy';
        $to = '/api/data/stratigraphic_units/13/analyses/samples/microstratigraphy';
        yield 'ME unfiltered' => [$me, '', [21, 23]];
        yield 'ME matching year' => [$me, 'analysis.year=2025', [21, 23]];
        yield 'ME excluded year' => [$me, 'analysis.year=2024', []];
        yield 'TO matching range' => [$to, 'analysis.year%5Blt%5D=2025', [22]];
        yield 'TO excluded range' => [$to, 'analysis.year%5Bgte%5D=2025', []];
    }

    #[DataProvider('microstratigraphyResults')]
    public function testMicrostratigraphyCustomCollection(string $path, string $query, array $expected): void
    {
        $client = self::createClient();
        $this->assertSame($expected, $this->getJoinIds($client, $path, $query));
    }

    private function getJoinIds(Client $client, string $path, string $query = '', ?string $token = null): array
    {
        $url = $path.'?itemsPerPage=100'.('' === $query ? '' : '&'.$query);
        $response = $this->apiRequest($client, 'GET', $url, null === $token ? [] : ['token' => $token]);
        $this->assertSame(200, $response->getStatusCode(), $url.' '.$response->getContent(false));
        $data = $response->toArray();
        $this->assertSame($data['totalItems'], count($data['member']), $url);
        $ids = array_column($data['member'], 'id');
        sort($ids);

        return $ids;
    }
}
