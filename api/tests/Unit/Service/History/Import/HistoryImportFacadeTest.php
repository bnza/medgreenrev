<?php

namespace App\Tests\Unit\Service\History\Import;

use App\Dto\Input\GenericImportInputDto;
use App\Dto\Output\ImportResultDto;
use App\Entity\Auth\User;
use App\Service\History\Import\HistoryImportFacade;
use App\Service\Import\GenericImportFacadeInterface;
use App\Service\Import\Progress\ImportProgressReporterInterface;
use PHPUnit\Framework\TestCase;

class HistoryImportFacadeTest extends TestCase
{
    public function testImportDelegatesToGenericImportFacade(): void
    {
        $genericFacade = $this->createMock(GenericImportFacadeInterface::class);
        $facade = new HistoryImportFacade($genericFacade);

        $input = new GenericImportInputDto(filePath: 'test.csv', type: 'animal', user: new User());
        $reporter = $this->createStub(ImportProgressReporterInterface::class);
        $expectedResult = new ImportResultDto(success: true, totalRows: 5, importedCount: 5);

        $genericFacade->expects($this->once())
            ->method('import')
            ->with($input, $reporter)
            ->willReturn($expectedResult);

        $result = $facade->import($input, $reporter);

        $this->assertSame($expectedResult, $result);
    }
}
