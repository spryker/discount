<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\Discount\Business\Facade;

use ArrayObject;
use Codeception\Test\Unit;
use DateTime;
use Generated\Shared\Transfer\DiscountConfiguratorTransfer;
use Generated\Shared\Transfer\MoneyValueTransfer;
use Generated\Shared\Transfer\StoreTransfer;
use Orm\Zed\Discount\Persistence\SpyDiscountQuery;
use Orm\Zed\Discount\Persistence\SpyDiscountStore;
use Spryker\Zed\Discount\DiscountDependencyProvider;
use SprykerTest\Shared\Propel\Helper\InstancePoolingHelperTrait;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group Discount
 * @group Business
 * @group Facade
 * @group UpdateDiscountWithValidationTest
 * Add your own group annotations below this line
 */
class UpdateDiscountWithValidationTest extends Unit
{
    use InstancePoolingHelperTrait;

    protected const string STORE_NAME_DE = 'DE';

    protected const string CURRENCY_CODE_EUR = 'EUR';

    protected const string CURRENCY_CODE_CHF = 'CHF';

    /**
     * @uses \Spryker\Zed\Discount\Persistence\Propel\Mapper\DiscountMapper::DATE_TIME_FORMAT
     *
     * @var string
     */
    protected const DATE_TIME_FORMAT = 'Y-m-d H:i:s';

    /**
     * @uses \Spryker\Zed\Discount\DiscountDependencyProvider::PLUGIN_CALCULATOR_PERCENTAGE
     *
     * @var string
     */
    protected const PLUGIN_CALCULATOR_PERCENTAGE = 'PLUGIN_CALCULATOR_PERCENTAGE';

    /**
     * @var int
     */
    protected const FAKE_DISCOUNT_ID = 0;

    /**
     * @var \SprykerTest\Zed\Discount\DiscountBusinessTester
     */
    protected $tester;

    public function testWillUpdateExistingRecordWithNewData(): void
    {
        // Arrange
        $discountConfiguratorTransfer = $this->tester->createDiscountConfiguratorTransfer();
        $discountGeneralTransfer = $this->tester->haveDiscount($discountConfiguratorTransfer->toArray());

        $discountGeneralTransfer->setDisplayName('updated functional discount facade test');
        $discountGeneralTransfer->setDescription('Updated description');
        $discountGeneralTransfer->setIsActive(false);
        $discountGeneralTransfer->setIsExclusive(false);
        $discountGeneralTransfer->setValidFrom((new DateTime('1 year'))->format(static::DATE_TIME_FORMAT));
        $discountGeneralTransfer->setValidTo((new DateTime('+2 year'))->format(static::DATE_TIME_FORMAT));
        $discountConfiguratorTransfer->setDiscountGeneral($discountGeneralTransfer);

        $discountConfiguratorTransfer->getDiscountCalculator()
            ->setCalculatorPlugin(DiscountDependencyProvider::PLUGIN_CALCULATOR_FIXED)
            ->setAmount(5)
            ->setCollectorQueryString('sku = "new-sku"');

        $discountConfiguratorTransfer->getDiscountCondition()
            ->setDecisionRuleQueryString('sku = "new-decision-sku"');

        // Act
        $discountConfiguratorResponseTransfer = $this->tester->getFacade()->updateDiscountWithValidation($discountConfiguratorTransfer);

        // Assert
        $this->assertTrue($discountConfiguratorResponseTransfer->getIsSuccessful());
        $idDiscount = $discountConfiguratorResponseTransfer->getDiscountConfiguratorOrFail()
            ->getDiscountGeneralOrFail()
            ->getIdDiscountOrFail();

        $discountEntity = $this->tester->findDiscountEntityById($idDiscount);
        $this->assertNotNull($discountEntity);

        $this->assertSame($discountGeneralTransfer->getDisplayName(), $discountEntity->getDisplayName());
        $this->assertSame($discountGeneralTransfer->getIsActive(), $discountEntity->getIsActive());
        $this->assertSame($discountGeneralTransfer->getIsExclusive(), $discountEntity->getIsExclusive());
        $this->assertSame($discountGeneralTransfer->getDescription(), $discountEntity->getDescription());
        $this->assertSame($discountGeneralTransfer->getValidFrom(), $discountEntity->getValidFrom()->format(static::DATE_TIME_FORMAT));
        $this->assertSame($discountGeneralTransfer->getValidTo(), $discountEntity->getValidTo()->format(static::DATE_TIME_FORMAT));

        $discountCalculatorTransfer = $discountConfiguratorTransfer->getDiscountCalculator();
        $this->assertSame($discountCalculatorTransfer->getAmount(), $discountEntity->getAmount());
        $this->assertSame($discountCalculatorTransfer->getCalculatorPlugin(), $discountEntity->getCalculatorPlugin());
        $this->assertSame($discountCalculatorTransfer->getCollectorQueryString(), $discountEntity->getCollectorQueryString());

        $discountConditionTransfer = $discountConfiguratorTransfer->getDiscountCondition();
        $this->assertSame($discountConditionTransfer->getDecisionRuleQueryString(), $discountEntity->getDecisionRuleQueryString());
    }

    public function testUpdateDiscountShouldRemoveDiscountAmountWhenFixedDiscountTypeChangedToPercentageType(): void
    {
        // Arrange
        $currencyTransfer = $this->tester->haveCurrencyTransfer();
        $discountConfiguratorTransfer = $this->tester->createDiscountConfiguratorTransfer();
        $discountConfiguratorTransfer->getDiscountCalculator()
            ->addMoneyValue(
                (new MoneyValueTransfer())
                    ->setGrossAmount(50)
                    ->setFkCurrency($currencyTransfer->getIdCurrency()),
            );

        $discountGeneralTransfer = $this->tester->haveDiscount($discountConfiguratorTransfer->toArray());
        $idDiscount = $discountGeneralTransfer->getIdDiscount();

        $discountConfiguratorTransfer->getDiscountGeneral()->setIdDiscount($idDiscount);
        $discountConfiguratorTransfer->getDiscountCalculator()
            ->setCalculatorPlugin(static::PLUGIN_CALCULATOR_PERCENTAGE);

        // Act
        $discountConfiguratorResponseTransfer = $this->tester->getFacade()->updateDiscountWithValidation($discountConfiguratorTransfer);
        $discountEntity = SpyDiscountQuery::create()->leftJoinWithDiscountAmount()->findByIdDiscount($idDiscount)->getFirst();

        // Assert
        $this->assertTrue($discountConfiguratorResponseTransfer->getIsSuccessful());
        $this->assertCount(0, $discountEntity->getDiscountAmounts());
    }

    public function testUpdateDiscountShouldNotRemoveDiscountAmountWhenFixedDiscountTypeChangedToPluginWithCalculatorMoneyInputType(): void
    {
        // Arrange
        $discountConfiguratorTransfer = $this->tester->createDiscountConfiguratorTransfer();
        $discountGeneralTransfer = $this->tester->haveDiscount($discountConfiguratorTransfer->toArray());
        $currencyTransfer = $this->tester->haveCurrencyTransfer();
        $idDiscount = $discountGeneralTransfer->getIdDiscount();

        $discountConfiguratorTransfer->getDiscountGeneral()
            ->setDescription('test')
            ->setIdDiscount($idDiscount);
        $discountConfiguratorTransfer->getDiscountCalculator()
            ->addMoneyValue(
                (new MoneyValueTransfer())
                    ->setGrossAmount(50)
                    ->setFkCurrency($currencyTransfer->getIdCurrency()),
            );

        // Act
        $discountConfiguratorResponseTransfer = $this->tester->getFacade()->updateDiscountWithValidation($discountConfiguratorTransfer);
        $discountEntity = SpyDiscountQuery::create()->leftJoinWithDiscountAmount()->findByIdDiscount($idDiscount)->getFirst();

        // Assert
        $this->assertTrue($discountConfiguratorResponseTransfer->getIsSuccessful());
        $this->assertCount(1, $discountEntity->getDiscountAmounts());
    }

    public function testUpdateDiscountShouldRemoveDiscountAmountWhenFixedDiscountTypeChangedToPluginThatWasntFoundInStack(): void
    {
        // Arrange
        $discountConfiguratorTransfer = $this->tester->createDiscountConfiguratorTransfer();
        $discountGeneralTransfer = $this->tester->haveDiscount($discountConfiguratorTransfer->toArray());
        $currencyTransfer = $this->tester->haveCurrencyTransfer();
        $idDiscount = $discountGeneralTransfer->getIdDiscount();

        $discountConfiguratorTransfer->getDiscountGeneral()
            ->setDescription('test')
            ->setIdDiscount($idDiscount);
        $discountConfiguratorTransfer->getDiscountCalculator()
            ->setCalculatorPlugin('not_registered_plugin')
            ->addMoneyValue(
                (new MoneyValueTransfer())
                    ->setGrossAmount(50)
                    ->setFkCurrency($currencyTransfer->getIdCurrency()),
            );

        // Act
        $discountConfiguratorResponseTransfer = $this->tester->getFacade()->updateDiscountWithValidation($discountConfiguratorTransfer);
        $discountEntity = SpyDiscountQuery::create()->leftJoinWithDiscountAmount()->findByIdDiscount($idDiscount)->getFirst();

        // Assert
        $this->assertTrue($discountConfiguratorResponseTransfer->getIsSuccessful());
        $this->assertCount(0, $discountEntity->getDiscountAmounts());
    }

    public function testWillPersistsStoreRelation(): void
    {
        // Arrange
        $storeAtTransfer = $this->tester->haveStore([StoreTransfer::NAME => 'AT']);
        $storeDeTransfer = $this->tester->haveStore([StoreTransfer::NAME => 'DE']);

        $originalIdStores = [$storeDeTransfer->getIdStore()];
        $expectedIdStores = [$storeAtTransfer->getIdStore()];

        $discountConfiguratorTransfer = $this->tester->createDiscountConfiguratorTransfer($originalIdStores);
        $discountGeneralTransfer = $this->tester->haveDiscount($discountConfiguratorTransfer->toArray());
        $discountConfiguratorTransfer->setDiscountGeneral($discountGeneralTransfer);

        $discountConfiguratorTransfer
            ->getDiscountGeneral()
            ->getStoreRelation()
            ->setIdStores($expectedIdStores);

        // Act
        $discountConfiguratorResponseTransfer = $this->tester->getFacade()->updateDiscountWithValidation($discountConfiguratorTransfer);

        // Assert
        $this->assertTrue($discountConfiguratorResponseTransfer->getIsSuccessful());
        $idDiscount = $discountConfiguratorResponseTransfer->getDiscountConfiguratorOrFail()
            ->getDiscountGeneralOrFail()
            ->getIdDiscountOrFail();

        // Assert
        $discountStoreEntityCollection = $this->tester->getDiscountStoreEntityCollectionByIdDiscount($idDiscount);
        $this->assertCount(1, $discountStoreEntityCollection);

        $persistedStoreIds = $this->extractStoreIdsFromDiscountStoreEntityCollection($discountStoreEntityCollection);
        $this->assertSame($expectedIdStores, $persistedStoreIds);
    }

    public function testWillValidateDatesFormat(): void
    {
        // Arrange
        $discountConfiguratorTransfer = $this->tester->createDiscountConfiguratorTransfer();
        $discountGeneralTransfer = $this->tester->haveDiscount($discountConfiguratorTransfer->toArray());

        $discountGeneralTransfer
            ->setValidFrom('NOT_A_DATE')
            ->setValidTo('1234567890');
        $discountConfiguratorTransfer->setDiscountGeneral($discountGeneralTransfer);

        // Act
        $discountConfiguratorResponseTransfer = $this->tester->getFacade()->updateDiscountWithValidation($discountConfiguratorTransfer);

        // Assert
        $this->assertFalse($discountConfiguratorResponseTransfer->getIsSuccessful());
        $this->assertCount(2, $discountConfiguratorResponseTransfer->getMessages());
    }

    public function testWillValidateDatePeriod(): void
    {
        // Arrange
        $discountConfiguratorTransfer = $this->tester->createDiscountConfiguratorTransfer();
        $discountGeneral = $this->tester->haveDiscount($discountConfiguratorTransfer->toArray());

        $discountGeneral
            ->setValidFrom((new DateTime('+1 day'))->format(static::DATE_TIME_FORMAT))
            ->setValidTo((new DateTime('-1 day'))->format(static::DATE_TIME_FORMAT));
        $discountConfiguratorTransfer->setDiscountGeneral($discountGeneral);

        // Act
        $discountConfiguratorResponseTransfer = $this->tester->getFacade()->updateDiscountWithValidation($discountConfiguratorTransfer);

        // Assert
        $this->assertFalse($discountConfiguratorResponseTransfer->getIsSuccessful());
        $this->assertCount(1, $discountConfiguratorResponseTransfer->getMessages());

        /** @var \Generated\Shared\Transfer\MessageTransfer $messageTransfer */
        $messageTransfer = $discountConfiguratorResponseTransfer->getMessages()->offsetGet(0);
        $this->assertSame('The discount cannot end before the starting date.', $messageTransfer->getValue());
    }

    public function testWillValidateIfDiscountExists(): void
    {
        // Arrange
        $discountConfiguratorTransfer = $this->tester->createDiscountConfiguratorTransfer();
        $discountConfiguratorTransfer->getDiscountGeneral()->setIdDiscount(static::FAKE_DISCOUNT_ID);

        // Act
        $discountConfiguratorResponseTransfer = $this->tester->getFacade()->updateDiscountWithValidation($discountConfiguratorTransfer);

        // Assert
        $this->assertFalse($discountConfiguratorResponseTransfer->getIsSuccessful());
        $this->assertCount(1, $discountConfiguratorResponseTransfer->getMessages());

        /** @var \Generated\Shared\Transfer\MessageTransfer $messageTransfer */
        $messageTransfer = $discountConfiguratorResponseTransfer->getMessages()->offsetGet(0);
        $this->assertSame('Discount with id %s doesn\'t exist', $messageTransfer->getValue());
        $this->assertArrayHasKey('%s', $messageTransfer->getParameters());
        $this->assertSame(static::FAKE_DISCOUNT_ID, $messageTransfer->getParameters()['%s']);
    }

    /**
     * @param array<\Orm\Zed\Discount\Persistence\SpyDiscountStore> $discountStoreEntityCollection
     *
     * @return array<int>
     */
    protected function extractStoreIdsFromDiscountStoreEntityCollection(array $discountStoreEntityCollection): array
    {
        return array_map(function (SpyDiscountStore $discountStoreEntity) {
            return $discountStoreEntity->getFkStore();
        }, $discountStoreEntityCollection);
    }

    /**
     * @dataProvider updateFacadeMethodDataProvider
     */
    public function testGivenInstancePoolingWhenAnAmountIsAddedToAReadDiscountThenTheNextReadHasAllAmounts(string $updateFacadeMethod): void
    {
        // Arrange
        $isInstancePoolingEnabled = $this->enableInstancePooling();
        $idDiscount = $this->haveFixedAmountDiscount([static::CURRENCY_CODE_EUR]);
        $discountConfiguratorTransfer = $this->tester->getFacade()->findHydratedDiscountConfiguratorByIdDiscount($idDiscount);
        $discountConfiguratorTransfer->getDiscountCalculatorOrFail()->addMoneyValue($this->createMoneyValue(static::CURRENCY_CODE_CHF));

        try {
            // Act
            $this->tester->getFacade()->{$updateFacadeMethod}($discountConfiguratorTransfer);
            $discountConfiguratorTransfer = $this->tester->getFacade()->findHydratedDiscountConfiguratorByIdDiscount($idDiscount);
        } finally {
            if ($isInstancePoolingEnabled) {
                $this->disableInstancePooling();
            }
        }

        // Assert
        $this->assertEqualsCanonicalizing([static::CURRENCY_CODE_CHF, static::CURRENCY_CODE_EUR], $this->getCurrencyCodes($discountConfiguratorTransfer));
    }

    public function testGivenInstancePoolingWhenAnAmountIsRemovedFromAReadDiscountThenTheNextReadHasNoRemovedAmount(): void
    {
        // Arrange
        $isInstancePoolingEnabled = $this->enableInstancePooling();
        $idDiscount = $this->haveFixedAmountDiscount([static::CURRENCY_CODE_EUR, static::CURRENCY_CODE_CHF]);
        $discountConfiguratorTransfer = $this->tester->getFacade()->findHydratedDiscountConfiguratorByIdDiscount($idDiscount);
        $this->removeMoneyValuesExceptCurrency($discountConfiguratorTransfer, static::CURRENCY_CODE_EUR);

        try {
            // Act
            $this->tester->getFacade()->updateDiscountWithValidation($discountConfiguratorTransfer);
            $discountConfiguratorTransfer = $this->tester->getFacade()->findHydratedDiscountConfiguratorByIdDiscount($idDiscount);
        } finally {
            if ($isInstancePoolingEnabled) {
                $this->disableInstancePooling();
            }
        }

        // Assert
        $this->assertSame([static::CURRENCY_CODE_EUR], $this->getCurrencyCodes($discountConfiguratorTransfer));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function updateFacadeMethodDataProvider(): array
    {
        return [
            'update with validation' => ['updateDiscountWithValidation'],
            'update without validation' => ['updateDiscount'],
        ];
    }

    /**
     * @param array<string> $currencyCodes
     */
    protected function haveFixedAmountDiscount(array $currencyCodes): int
    {
        $idStore = $this->tester->haveStore([StoreTransfer::NAME => static::STORE_NAME_DE])->getIdStoreOrFail();
        $discountConfiguratorTransfer = $this->tester->createDiscountConfiguratorTransfer([$idStore]);

        foreach ($currencyCodes as $currencyCode) {
            $discountConfiguratorTransfer->getDiscountCalculatorOrFail()->addMoneyValue($this->createMoneyValue($currencyCode));
        }

        return $this->tester->getFacade()->createDiscount($discountConfiguratorTransfer)
            ->getDiscountConfiguratorOrFail()
            ->getDiscountGeneralOrFail()
            ->getIdDiscountOrFail();
    }

    protected function createMoneyValue(string $currencyCode): MoneyValueTransfer
    {
        $currencyTransfer = $this->tester->getLocator()->currency()->facade()->fromIsoCode($currencyCode);

        return (new MoneyValueTransfer())
            ->setCurrency($currencyTransfer)
            ->setFkCurrency($currencyTransfer->getIdCurrencyOrFail())
            ->setGrossAmount(500)
            ->setNetAmount(500);
    }

    protected function removeMoneyValuesExceptCurrency(DiscountConfiguratorTransfer $discountConfiguratorTransfer, string $currencyCode): void
    {
        $discountCalculatorTransfer = $discountConfiguratorTransfer->getDiscountCalculatorOrFail();
        $moneyValueTransfers = new ArrayObject();

        foreach ($discountCalculatorTransfer->getMoneyValueCollection() as $moneyValueTransfer) {
            if ($moneyValueTransfer->getCurrencyOrFail()->getCode() === $currencyCode) {
                $moneyValueTransfers->append($moneyValueTransfer);
            }
        }

        $discountCalculatorTransfer->setMoneyValueCollection($moneyValueTransfers);
    }

    /**
     * @return array<string>
     */
    protected function getCurrencyCodes(?DiscountConfiguratorTransfer $discountConfiguratorTransfer): array
    {
        $this->assertNotNull($discountConfiguratorTransfer);
        $currencyCodes = [];

        foreach ($discountConfiguratorTransfer->getDiscountCalculatorOrFail()->getMoneyValueCollection() as $moneyValueTransfer) {
            $currencyCodes[] = $moneyValueTransfer->getCurrencyOrFail()->getCodeOrFail();
        }

        return $currencyCodes;
    }
}
