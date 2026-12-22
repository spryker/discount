<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types=1);

namespace SprykerTest\Zed\Discount\Communication\Form\DataProvider;

use Codeception\Test\Unit;
use Generated\Shared\DataBuilder\DiscountConfiguratorBuilder;
use Generated\Shared\Transfer\DiscountCalculatorTransfer;
use Generated\Shared\Transfer\DiscountConditionTransfer;
use Generated\Shared\Transfer\DiscountConfiguratorTransfer;
use Generated\Shared\Transfer\DiscountGeneralTransfer;
use Generated\Shared\Transfer\MoneyValueTransfer;
use Generated\Shared\Transfer\StoreRelationTransfer;
use Generated\Shared\Transfer\StoreTransfer;
use Spryker\Shared\Discount\DiscountConstants;
use Spryker\Zed\Discount\DiscountDependencyProvider;
use SprykerTest\Shared\Propel\Helper\InstancePoolingHelperTrait;
use SprykerTest\Zed\Discount\DiscountCommunicationTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group Discount
 * @group Communication
 * @group Form
 * @group DataProvider
 * @group DiscountFormDataProviderTest
 * Add your own group annotations below this line
 */
class DiscountFormDataProviderTest extends Unit
{
    use InstancePoolingHelperTrait;

    protected const string STORE_NAME_DE = 'DE';

    protected const string CURRENCY_CODE_EUR = 'EUR';

    protected const string CURRENCY_CODE_CHF = 'CHF';

    protected const string QUERY_STRING = 'sku = "123"';

    protected DiscountCommunicationTester $tester;

    public function testGivenInstancePoolingWhenADiscountGotANewAmountInTheSameProcessThenTheFormDataHasAllAmounts(): void
    {
        // Arrange
        $isInstancePoolingEnabled = $this->enableInstancePooling();
        $idDiscount = $this->haveFixedAmountDiscount();

        try {
            $this->addAmountToDiscount($idDiscount, static::CURRENCY_CODE_CHF);

            // Act
            $discountConfiguratorTransfer = $this->tester->getFactory()->createDiscountFormDataProvider()->getData($idDiscount);
        } finally {
            if ($isInstancePoolingEnabled) {
                $this->disableInstancePooling();
            }
        }

        // Assert
        $this->assertEqualsCanonicalizing([static::CURRENCY_CODE_CHF, static::CURRENCY_CODE_EUR], $this->getCurrencyCodes($discountConfiguratorTransfer));
    }

    protected function haveFixedAmountDiscount(): int
    {
        $idStore = $this->tester->haveStore([StoreTransfer::NAME => static::STORE_NAME_DE])->getIdStoreOrFail();
        $discountConfiguratorTransfer = (new DiscountConfiguratorBuilder())->withDiscountGeneral([
            DiscountGeneralTransfer::DISCOUNT_TYPE => DiscountConstants::TYPE_CART_RULE,
            DiscountGeneralTransfer::STORE_RELATION => (new StoreRelationTransfer())->setIdStores([$idStore]),
        ])->withDiscountCondition([
            DiscountConditionTransfer::MINIMUM_ITEM_AMOUNT => 1,
            DiscountConditionTransfer::DECISION_RULE_QUERY_STRING => static::QUERY_STRING,
        ])->withDiscountCalculator([
            DiscountCalculatorTransfer::COLLECTOR_STRATEGY_TYPE => DiscountConstants::DISCOUNT_COLLECTOR_STRATEGY_QUERY_STRING,
            DiscountCalculatorTransfer::CALCULATOR_PLUGIN => DiscountDependencyProvider::PLUGIN_CALCULATOR_FIXED,
            DiscountCalculatorTransfer::COLLECTOR_QUERY_STRING => static::QUERY_STRING,
        ])->build();
        $discountConfiguratorTransfer->getDiscountCalculatorOrFail()->addMoneyValue($this->createMoneyValue(static::CURRENCY_CODE_EUR));

        return $this->tester->getLocator()->discount()->facade()->createDiscount($discountConfiguratorTransfer)
            ->getDiscountConfiguratorOrFail()
            ->getDiscountGeneralOrFail()
            ->getIdDiscountOrFail();
    }

    protected function addAmountToDiscount(int $idDiscount, string $currencyCode): void
    {
        $discountFacade = $this->tester->getLocator()->discount()->facade();
        $discountConfiguratorTransfer = $discountFacade->findHydratedDiscountConfiguratorByIdDiscount($idDiscount);
        $discountConfiguratorTransfer->getDiscountCalculatorOrFail()->addMoneyValue($this->createMoneyValue($currencyCode));

        $this->assertTrue($discountFacade->updateDiscountWithValidation($discountConfiguratorTransfer)->getIsSuccessful());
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
