<?php

declare(strict_types=1);

namespace Tests\PHPUnit\Invoice\CategoryPrimary;

use App\Command\Invoice\HomeCareRunAreaBackfillCommand;
use App\Infrastructure\Persistence\CategoryPrimary\CategoryPrimary;
use App\Infrastructure\Persistence\CategorySecondary\CategorySecondary;
use App\Infrastructure\Persistence\HomeCareRunDay\HomeCareRunDay;
use App\Invoice\CategoryPrimary\CategoryPrimaryForm;
use App\Invoice\CategoryPrimary\CategoryPrimaryRepository;
use App\Invoice\CategoryPrimary\CategoryPrimaryService;
use App\Invoice\CategorySecondary\CategorySecondaryRepository;
use App\Invoice\HomeCareSchedule\HomeCareRunDayRepository;
use App\Invoice\HomeCareSchedule\HomeCareRunDayRepositoryInterface;
use App\Invoice\HomeCareSchedule\RunAreaBackfill;
use Cycle\ORM\Select;
use Cycle\ORM\Select\Repository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Yiisoft\Translator\TranslatorInterface;

/**
 * The run area's meeting point and calendar code, the run day's area, the back-fill and its command, and the two
 * repository queries they rely on.
 */
final class RunAreaTest extends TestCase
{
    public function testCategoryPrimaryKeepsItsPostcodeAndCalendarCode(): void
    {
        $area = new CategoryPrimary('Run area');
        $this->assertNull($area->getPostcode());
        $this->assertNull($area->getAbbreviatedNameCode());

        $area->setPostcode('ZZ1 1AA');
        $area->setAbbreviatedNameCode('NE');

        $this->assertSame('ZZ1 1AA', $area->getPostcode());
        $this->assertSame('NE', $area->getAbbreviatedNameCode());
    }

    public function testFormShowsThePostcodeAndCodeOfTheArea(): void
    {
        $area = new CategoryPrimary('Run area', 'ZZ1 1AA', 'NE');

        $form = CategoryPrimaryForm::show($area, $this->createStub(TranslatorInterface::class));

        $this->assertSame('Run area', $form->getName());
        $this->assertSame('ZZ1 1AA', $form->getPostcode());
        $this->assertSame('NE', $form->getAbbreviatedNameCode());
    }

    public function testCodeIsNormalisedToTwoUpperCaseLettersOrNull(): void
    {
        $this->assertSame('NE', CategoryPrimaryService::normaliseCode(' ne '));
        $this->assertNull(CategoryPrimaryService::normaliseCode('N1'));
        $this->assertNull(CategoryPrimaryService::normaliseCode('NEW'));
        $this->assertNull(CategoryPrimaryService::normaliseCode(''));
    }

    public function testRunDayAndSubAreaExposeTheirArea(): void
    {
        $day = new HomeCareRunDay('2026-11-02', 5);
        $this->assertNull($day->getCategoryPrimaryId());
        $day->setCategoryPrimaryId(3);
        $this->assertSame(3, $day->getCategoryPrimaryId());
        $day->setCategoryPrimaryId(null);
        $this->assertNull($day->getCategoryPrimaryId());

        $this->assertSame(3, (new CategorySecondary(5, 3, 'Sub area'))->getCategoryPrimaryId());
        $this->assertNull((new CategorySecondary(6, null, 'Loose sub area'))->getCategoryPrimaryId());
    }

    public function testBackfillGivesTheDayItsSubAreasArea(): void
    {
        $day = new HomeCareRunDay('2026-11-02', 5);
        $runDays = $this->createMock(HomeCareRunDayRepositoryInterface::class);
        $runDays->method('repoWithoutAreaquery')->willReturn([$day]);
        $runDays->expects($this->once())->method('save')->with($day);
        $secondaries = $this->createStub(CategorySecondaryRepository::class);
        $secondaries->method('repoCategorySecondaryQuery')->willReturn(new CategorySecondary(5, 3, 'Sub area'));

        $result = (new RunAreaBackfill($runDays, $secondaries))->run();

        $this->assertSame(3, $day->getCategoryPrimaryId());
        $this->assertSame(['filled' => 1, 'orphaned' => 0], $result);
    }

    public function testBackfillCountsASubAreaWithoutAnAreaAndLeavesTheDay(): void
    {
        $day = new HomeCareRunDay('2026-11-03', 6);
        $runDays = $this->createMock(HomeCareRunDayRepositoryInterface::class);
        $runDays->method('repoWithoutAreaquery')->willReturn([$day]);
        $runDays->expects($this->never())->method('save');
        $secondaries = $this->createStub(CategorySecondaryRepository::class);
        $secondaries->method('repoCategorySecondaryQuery')->willReturn(new CategorySecondary(6, null, 'Loose'));

        $result = (new RunAreaBackfill($runDays, $secondaries))->run();

        $this->assertNull($day->getCategoryPrimaryId());
        $this->assertSame(['filled' => 0, 'orphaned' => 1], $result);
    }

    public function testCommandReportsTheBackfill(): void
    {
        $runDays = $this->createStub(HomeCareRunDayRepositoryInterface::class);
        $runDays->method('repoWithoutAreaquery')->willReturn([]);
        $secondaries = $this->createStub(CategorySecondaryRepository::class);
        $command = new HomeCareRunAreaBackfillCommand(new RunAreaBackfill($runDays, $secondaries));

        $tester = new CommandTester($command);
        $exit = $tester->execute([]);

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('0 day(s) given a run area.', $tester->getDisplay());
        $this->assertNotSame('', $command->getDescription());
    }

    public function testCodeInUseLooksForAnotherAreaWithTheCode(): void
    {
        $select = $this->createMock(Select::class);
        $select->expects($this->once())->method('where')->with(['abbreviated_name_code' => 'NE'])->willReturnSelf();
        $select->method('fetchOne')->willReturn(new CategoryPrimary('Other'));

        $this->assertTrue($this->categoryPrimaryRepository($select)->repoCodeInUse('NE'));
    }

    public function testCodeInUseExcludesTheAreaBeingSaved(): void
    {
        $select = $this->createMock(Select::class);
        $calls = [];
        $select->expects($this->exactly(2))->method('where')->willReturnCallback(
            static function (mixed ...$arguments) use (&$calls, $select): Select {
                $calls[] = $arguments;
                return $select;
            },
        );
        $select->method('fetchOne')->willReturn(null);

        $this->assertFalse($this->categoryPrimaryRepository($select)->repoCodeInUse('NE', 8));
        $this->assertSame([[['abbreviated_name_code' => 'NE']], ['id', '!=', 8]], $calls);
    }

    public function testRunDaysWithoutAnAreaAreFetchedEarliestFirst(): void
    {
        $day = new HomeCareRunDay('2026-11-02', 5);
        $select = $this->createMock(Select::class);
        $select->expects($this->once())->method('where')->with(['category_primary_id' => null])->willReturnSelf();
        $select->expects($this->once())->method('orderBy')->with('run_date', 'ASC')->willReturnSelf();
        $select->method('fetchAll')->willReturn([$day]);
        $repository = (new \ReflectionClass(HomeCareRunDayRepository::class))->newInstanceWithoutConstructor();
        (new \ReflectionProperty(Repository::class, 'select'))->setValue($repository, $select);

        $this->assertSame([$day], $repository->repoWithoutAreaquery());
    }

    /** @param Select<object> $select */
    private function categoryPrimaryRepository(Select $select): CategoryPrimaryRepository
    {
        $repository = (new \ReflectionClass(CategoryPrimaryRepository::class))->newInstanceWithoutConstructor();
        (new \ReflectionProperty(Repository::class, 'select'))->setValue($repository, $select);

        return $repository;
    }
}
